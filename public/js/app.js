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

    window.addEventListener('pageshow', function () {
        // le bouton precedent restaure les boutons des formulaires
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
    });

    // ---------- perte de connexion (besoin 10 + niveau 3 partie 2, etape 4) ----------
    // Le but : quand le reseau coupe pendant un envoi, l'utilisateur doit (1) comprendre ce
    // qui s'est passe, (2) retrouver ce qu'il avait tape, (3) pouvoir reessayer, (4) ne pas
    // creer de doublon s'il reessaie. Les points 1 a 3 sont ici, le 4 est cote serveur
    // (champ cache _envoi + table envois_formulaire, voir app/envois.php) : le js ne peut
    // pas savoir si sa demande est arrivee avant la coupure, seul le serveur le sait.

    // on relit les elements a chaque fois : apres un envoi on remplace le contenu de la page
    function zoneReseau() { return document.getElementById('chargement'); }
    function bandeauHorsLigne() { return document.getElementById('hors-ligne'); }

    function afficherReseau(message, avecReessai) {
        var zone = zoneReseau();
        if (!zone) { return; }
        var texte = document.getElementById('chargement-texte');
        var bouton = zone.querySelector('[data-reessayer]');
        if (texte) { texte.textContent = message; }
        if (bouton) { bouton.hidden = !avecReessai; }
        zone.hidden = false;
        if (avecReessai && bouton) { bouton.focus(); }
    }

    function cacherReseau() {
        var zone = zoneReseau();
        if (zone) { zone.hidden = true; }
    }

    function majHorsLigne() {
        var bandeau = bandeauHorsLigne();
        if (bandeau) { bandeau.hidden = navigator.onLine !== false; }
    }

    // navigator.onLine dit juste si la machine a une connexion : avec un wifi branche mais
    // sans internet il repond "en ligne". Pour savoir si le SERVEUR repond, on l'interroge.
    function serveurRepond() {
        var zone = zoneReseau();
        var adresse = zone && zone.dataset.ping;
        if (!adresse || !window.fetch) { return Promise.resolve(true); }
        return fetch(adresse, { method: 'GET', cache: 'no-store', credentials: 'same-origin' })
            .then(function (rep) { return rep.ok || rep.status === 204; })
            .catch(function () { return false; });
    }

    window.addEventListener('offline', function () {
        majHorsLigne();
    });
    window.addEventListener('online', function () {
        // de retour en ligne : on verifie que le serveur repond avant de dire que tout va bien
        serveurRepond().then(function (ok) {
            majHorsLigne();
            if (ok) {
                var zone = zoneReseau();
                var bouton = zone && zone.querySelector('[data-reessayer]');
                if (bouton && !bouton.hidden) {
                    afficherReseau('La connexion est revenue. Vous pouvez reessayer.', true);
                }
            }
        });
    });
    majHorsLigne();

    // ---------- envoi qui resiste a la coupure ----------
    // Les formulaires marques data-garde-saisie partent en fetch au lieu de faire naviguer
    // le navigateur : si ca echoue, la page ne bouge pas, donc la saisie est toujours la.
    // Sans js (ou si fetch manque) ils partent normalement : le site marche quand meme,
    // on perd juste la saisie en cas de coupure.
    var dernierFormulaire = null;

    function envoyer(form) {
        dernierFormulaire = form;
        if (navigator.onLine === false) {
            afficherReseau("Vous etes hors ligne : l'envoi n'est pas parti. Ce que vous avez tape est garde, reessayez quand la connexion est revenue.", true);
            reactiverFormulaires();
            return;
        }
        afficherReseau('Envoi en cours...', false);
        fetch(form.getAttribute('action') || window.location.href, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            redirect: 'follow'
        })
            .then(function (rep) {
                if (rep.status >= 500) {
                    throw new Error('HTTP ' + rep.status);
                }
                // fetch a suivi la redirection lui meme, donc c'est DEJA la page d'arrivee
                // qu'on a dans les mains. Il faut l'afficher telle quelle : si on refaisait
                // un window.location.href = rep.url, le serveur renverrait la meme page mais
                // sans le message flash, qui a ete lu (et efface) par ce fetch la.
                // On corrige juste l'adresse affichee, pour qu'un rafraichissement reparte
                // sur un GET de la page d'arrivee et pas sur le POST.
                return rep.text().then(function (html) {
                    if (rep.url && rep.url !== window.location.href) {
                        history.replaceState(null, '', rep.url);
                    }
                    document.open();
                    document.write(html);
                    document.close();
                });
            })
            .catch(function () {
                afficherReseau("La demande n'est pas partie : serveur injoignable ou connexion coupee. Rien n'est perdu, ce que vous avez tape est toujours a l'ecran. Reessayez : s'il etait quand meme arrive, il ne sera pas enregistre deux fois.", true);
                reactiverFormulaires();
            });
    }

    document.addEventListener('submit', function (ev) {
        var form = ev.target;
        if (!form.hasAttribute('data-garde-saisie') || !window.fetch) {
            return;
        }
        if (form.hasAttribute('data-valider') && !validerFormulaire(form)) {
            return; // deja arrete par le gestionnaire du dessus
        }
        ev.preventDefault();
        envoyer(form);
    });

    document.addEventListener('click', function (ev) {
        if (!ev.target.hasAttribute || !ev.target.hasAttribute('data-reessayer')) {
            return;
        }
        if (dernierFormulaire) {
            // meme formulaire, donc meme champ cache _envoi : le serveur reconnaitra
            // l'envoi s'il etait deja arrive et ne le fera pas deux fois
            envoyer(dernierFormulaire);
        } else {
            cacherReseau();
            window.location.reload();
        }
    });

    // le resume d'erreurs du serveur prend le focus pour etre lu tout de suite
    var resume = document.getElementById('resume-erreurs');
    if (resume) {
        resume.focus();
    }
})();
