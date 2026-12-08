// Biblio - petits scripts cote navigateur (le site marche aussi sans js)
(function () {
    'use strict';

    // ---------- recherche "en direct" du catalogue (besoin 4) ----------
    // on attend 350 ms apres la derniere touche avant d'envoyer (debounce),
    // et on annule la requete precedente si elle est pas finie.
    var DELAI_FRAPPE = 350;
    var DELAI_MAX_RECHERCHE = 8000;

    document.querySelectorAll('form[data-recherche-live]').forEach(function (form) {
        var cible = document.getElementById(form.dataset.cible);
        if (!cible || !window.fetch) {
            return;
        }
        var minuteur = null;
        var enCours = null;

        // petit texte "Recherche en cours..." lu par les lecteurs d'ecran
        var etat = document.createElement('p');
        etat.className = 'etat-recherche';
        etat.setAttribute('role', 'status');
        form.appendChild(etat);
        function afficherEtatRecherche(texte) {
            etat.textContent = texte;
        }

        // bouton "Reessayer" affiche dans la zone en cas d'erreur
        cible.addEventListener('click', function (ev) {
            if (ev.target.hasAttribute('data-relancer')) {
                charger();
            }
        });

        function adresse() {
            var params = new URLSearchParams(new FormData(form));
            // on enleve les champs vides pour avoir une adresse propre
            Array.from(params.keys()).forEach(function (cle) {
                if (params.get(cle) === '') {
                    params.delete(cle);
                }
            });
            var qs = params.toString();
            return form.getAttribute('action') + (qs ? '?' + qs : '');
        }

        function charger() {
            var url = adresse();
            if (enCours) {
                enCours.abort();
            }
            var controleur = new AbortController();
            enCours = controleur;
            // delai maximum : apres 8 s on abandonne et on le dit (pas de chargement sans fin)
            var tropLong = setTimeout(function () {
                controleur.tropLong = true;
                controleur.abort();
            }, DELAI_MAX_RECHERCHE);
            cible.setAttribute('aria-busy', 'true');
            afficherEtatRecherche('Recherche en cours...');
            fetch(url + (url.indexOf('?') === -1 ? '?' : '&') + 'partiel=1', { signal: controleur.signal, credentials: 'same-origin' })
                .then(function (rep) {
                    if (!rep.ok) {
                        throw new Error('HTTP ' + rep.status);
                    }
                    return rep.text();
                })
                .then(function (html) {
                    cible.innerHTML = html;
                    // l'adresse suit les filtres : rafraichir ou partager la page garde tout
                    history.replaceState(null, '', url);
                    afficherEtatRecherche('');
                })
                .catch(function (err) {
                    if (err.name === 'AbortError' && !controleur.tropLong) {
                        return; // remplacee par une recherche plus recente
                    }
                    cible.innerHTML = '<div class="flash flash-erreur" role="alert">'
                        + '<span class="flash-icone" aria-hidden="true">&#10006;</span>'
                        + '<p class="flash-texte"><strong>Erreur :</strong> '
                        + (controleur.tropLong ? 'le serveur met trop de temps a repondre.' : 'impossible de charger les resultats (serveur injoignable ou connexion coupee).')
                        + '</p><button type="button" class="bouton petit" data-relancer>Reessayer</button></div>';
                    afficherEtatRecherche('');
                })
                .finally(function () {
                    clearTimeout(tropLong);
                    if (enCours === controleur) {
                        cible.removeAttribute('aria-busy');
                    }
                });
        }

        form.addEventListener('input', function (ev) {
            if (ev.target.type === 'search' || ev.target.type === 'text') {
                clearTimeout(minuteur);
                minuteur = setTimeout(charger, DELAI_FRAPPE);
            }
        });
        form.addEventListener('change', function (ev) {
            if (ev.target.tagName === 'SELECT' || ev.target.type === 'checkbox') {
                clearTimeout(minuteur);
                charger();
            }
        });
        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            clearTimeout(minuteur);
            charger();
        });
    });

    // ---------- validation cote navigateur (besoin 6) ----------
    // C'est juste pour aider : le serveur reverifie tout (on peut contourner le js).
    // Les messages viennent des attributs data-message-* du champ, et s'affichent
    // dans le <p class="erreur-champ" id="err-NOM"> juste en dessous, comme ceux du serveur.

    function messageErreur(champ) {
        var v = champ.value.trim();
        var d = champ.dataset;
        if (champ.required && v === '') {
            return d.messageRequis || 'Ce champ est obligatoire.';
        }
        if (v === '') {
            return '';
        }
        if (champ.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) {
            return d.messageFormat || 'Adresse email invalide.';
        }
        if (champ.pattern && !new RegExp('^(?:' + champ.pattern + ')$').test(v)) {
            return d.messageFormat || 'Format invalide.';
        }
        if (champ.minLength > 0 && v.length < champ.minLength) {
            return d.messageCourt || ('Au moins ' + champ.minLength + ' caracteres.');
        }
        if (champ.type === 'date' || champ.type === 'number') {
            if (champ.min && v < champ.min) {
                return d.messageMin || 'Valeur trop petite.';
            }
            if (champ.max && v > champ.max) {
                return d.messageMax || 'Valeur trop grande.';
            }
        }
        if (d.identiqueA) {
            var autre = document.getElementById(d.identiqueA);
            if (autre && autre.value !== champ.value) {
                return d.messageIdentique || 'Les deux valeurs sont differentes.';
            }
        }
        return '';
    }

    function afficherErreur(champ, message) {
        var zone = document.getElementById('err-' + champ.name);
        if (!zone) {
            zone = document.createElement('p');
            zone.className = 'erreur-champ';
            zone.id = 'err-' + champ.name;
            champ.insertAdjacentElement('afterend', zone);
        }
        zone.textContent = message;
        zone.hidden = message === '';
        if (message) {
            champ.setAttribute('aria-invalid', 'true');
            champ.setAttribute('aria-describedby', zone.id);
        } else {
            champ.removeAttribute('aria-invalid');
        }
    }

    function champsDe(form) {
        return Array.from(form.querySelectorAll('input, select, textarea')).filter(function (c) {
            return c.type !== 'hidden' && c.type !== 'submit' && c.name;
        });
    }

    function validerFormulaire(form) {
        var premier = null;
        champsDe(form).forEach(function (champ) {
            var msg = messageErreur(champ);
            afficherErreur(champ, msg);
            if (msg && !premier) {
                premier = champ;
            }
        });
        if (premier) {
            premier.focus();
        }
        return premier === null;
    }

    document.querySelectorAll('form[data-valider]').forEach(function (form) {
        // apres une premiere erreur, on reverifie le champ des qu'on le quitte
        champsDe(form).forEach(function (champ) {
            champ.addEventListener('blur', function () {
                if (champ.getAttribute('aria-invalid') === 'true') {
                    afficherErreur(champ, messageErreur(champ));
                }
            });
        });
    });

    // ---------- un seul envoi par formulaire (besoin 6) ----------
    // le bouton est desactive pendant l'envoi : un double clic ne cree pas deux lignes
    // (le serveur a aussi un jeton par formulaire au cas ou)

    function reactiverFormulaires() {
        document.querySelectorAll('form[data-envoi-unique]').forEach(function (form) {
            form.dataset.envoye = '';
            form.querySelectorAll('button[disabled]').forEach(function (b) {
                b.disabled = false;
                if (b.dataset.texte) {
                    b.textContent = b.dataset.texte;
                }
            });
        });
    }

    // ---------- indicateur de chargement (besoin 10) ----------
    // - il apparait seulement si ca dure plus de 400 ms (sinon ca clignote pour rien)
    // - avant de quitter la page on verifie que le serveur repond (/ping) : si il est
    //   coupe on reste sur la page avec un message clair et un bouton Reessayer
    // - delai maximum de 10 s, ensuite message + Reessayer (pas de chargement sans fin)
    var DELAI_AFFICHAGE = 400;
    var DELAI_MAX_PAGE = 10000;
    var DELAI_PING = 4000;
    var zone = document.getElementById('chargement');
    var texteZone = zone ? zone.querySelector('.chargement-texte') : null;
    var minuteurAffichage = null;
    var minuteurMax = null;
    var actionEnCours = null;

    function boutonsZone(visibles) {
        zone.querySelectorAll('[data-reessayer], [data-annuler-chargement]').forEach(function (b) {
            b.hidden = !visibles;
        });
    }

    function montrerChargement(action) {
        actionEnCours = action;
        clearTimeout(minuteurAffichage);
        clearTimeout(minuteurMax);
        minuteurAffichage = setTimeout(function () {
            zone.hidden = false;
            zone.classList.remove('en-erreur');
            texteZone.textContent = 'Chargement...';
            boutonsZone(false);
        }, DELAI_AFFICHAGE);
        minuteurMax = setTimeout(function () {
            probleme('Le serveur met trop de temps a repondre.');
        }, DELAI_MAX_PAGE);
    }

    function cacherChargement() {
        clearTimeout(minuteurAffichage);
        clearTimeout(minuteurMax);
        if (zone) {
            zone.hidden = true;
        }
    }

    function probleme(message) {
        clearTimeout(minuteurAffichage);
        clearTimeout(minuteurMax);
        zone.hidden = false;
        zone.classList.add('en-erreur');
        texteZone.textContent = '✖ Erreur : ' + message + ' Verifiez votre connexion puis cliquez sur Reessayer.';
        boutonsZone(true);
        reactiverFormulaires();
        zone.querySelector('[data-reessayer]').focus();
    }

    function verifierServeur() {
        var controleur = new AbortController();
        var minuteur = setTimeout(function () { controleur.abort(); }, DELAI_PING);
        return fetch(zone.dataset.ping, { cache: 'no-store', credentials: 'same-origin', signal: controleur.signal })
            .then(function (rep) { return rep.status === 204 || rep.ok; })
            .catch(function () { return false; })
            .finally(function () { clearTimeout(minuteur); });
    }

    function lancer(action) {
        montrerChargement(action);
        verifierServeur().then(function (ok) {
            if (ok) {
                action();
            } else {
                probleme('le serveur ne repond pas (il est peut-etre arrete, ou la connexion est coupee).');
            }
        });
    }

    var chargementActif = zone && window.fetch && window.AbortController && zone.dataset.ping;

    if (chargementActif) {
        zone.querySelector('[data-reessayer]').addEventListener('click', function () {
            if (actionEnCours) {
                lancer(actionEnCours);
            }
        });
        zone.querySelector('[data-annuler-chargement]').addEventListener('click', cacherChargement);

        // liens internes
        document.addEventListener('click', function (ev) {
            var a = ev.target.closest ? ev.target.closest('a[href]') : null;
            if (!a || ev.defaultPrevented || ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) {
                return;
            }
            if ((a.target && a.target !== '_self') || a.hasAttribute('download') || a.origin !== location.origin) {
                return;
            }
            if (a.hash && a.pathname === location.pathname && a.search === location.search) {
                return; // simple ancre dans la page
            }
            ev.preventDefault();
            lancer(function () { location.href = a.href; });
        });
    }

    window.addEventListener('pageshow', function () {
        // retour avec le bouton "precedent" : on enleve le chargement et on reactive les boutons
        cacherChargement();
        reactiverFormulaires();
    });

    // ---------- un seul envoi par formulaire (besoin 6) + chargement (besoin 10) ----------
    document.addEventListener('submit', function (ev) {
        var form = ev.target;
        if (form.hasAttribute('data-recherche-live')) {
            return;
        }
        if (form.hasAttribute('data-valider') && !validerFormulaire(form)) {
            ev.preventDefault();
            return;
        }
        // data-envoi-unique sur le form (Mandresy) ou data-chargement="texte" sur le bouton (formulaires de Mendrika)
        if (form.hasAttribute('data-envoi-unique') || form.querySelector('[data-chargement]')) {
            if (form.dataset.envoye === '1') {
                ev.preventDefault();
                return;
            }
            form.dataset.envoye = '1';
            form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (b) {
                b.dataset.texte = b.textContent;
                b.textContent = b.getAttribute('data-chargement') || 'Envoi en cours...';
                // desactive juste apres, pour que le navigateur envoie quand meme le formulaire
                setTimeout(function () { b.disabled = true; }, 0);
            });
        }
        if (chargementActif) {
            ev.preventDefault();
            lancer(function () {
                HTMLFormElement.prototype.submit.call(form); // ne redeclenche pas l'evenement submit
            });
        }
    });

    // ---------- hors ligne (besoin 10) ----------
    var bandeau = document.getElementById('hors-ligne');
    if (bandeau) {
        var majHorsLigne = function () {
            bandeau.hidden = navigator.onLine !== false;
        };
        window.addEventListener('online', majHorsLigne);
        window.addEventListener('offline', majHorsLigne);
        majHorsLigne();
    }

    // ---------- messages : ils restent jusqu'a ce qu'on les ferme (besoin 10) ----------
    document.querySelectorAll('[data-fermer]').forEach(function (bouton) {
        bouton.hidden = false;
        bouton.addEventListener('click', function () {
            var message = bouton.closest('.flash');
            if (message) {
                message.remove();
            }
            var main = document.getElementById('contenu');
            if (main) {
                main.focus();
            }
        });
    });

    // le resume d'erreurs du serveur prend le focus pour etre lu tout de suite
    var resume = document.getElementById('resume-erreurs');
    if (resume) {
        resume.focus();
    }
})();
