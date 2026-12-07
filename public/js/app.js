// Biblio - petits scripts cote navigateur (le site marche aussi sans js)
(function () {
    'use strict';

    // ---------- recherche "en direct" du catalogue (besoin 4) ----------
    // on attend 350 ms apres la derniere touche avant d'envoyer (debounce),
    // et on annule la requete precedente si elle est pas finie.
    var DELAI_FRAPPE = 350;

    document.querySelectorAll('form[data-recherche-live]').forEach(function (form) {
        var cible = document.getElementById(form.dataset.cible);
        if (!cible || !window.fetch) {
            return;
        }
        var minuteur = null;
        var enCours = null;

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
            enCours = new AbortController();
            cible.setAttribute('aria-busy', 'true');
            fetch(url + (url.indexOf('?') === -1 ? '?' : '&') + 'partiel=1', { signal: enCours.signal, credentials: 'same-origin' })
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
                })
                .catch(function (err) {
                    if (err.name !== 'AbortError') {
                        form.submit(); // en cas de souci on retombe sur le fonctionnement normal
                    }
                })
                .finally(function () {
                    cible.removeAttribute('aria-busy');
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

    document.addEventListener('submit', function (ev) {
        var form = ev.target;
        if (form.hasAttribute('data-recherche-live')) {
            return;
        }
        if (form.hasAttribute('data-valider') && !validerFormulaire(form)) {
            ev.preventDefault();
            return;
        }
        if (form.hasAttribute('data-envoi-unique')) {
            if (form.dataset.envoye === '1') {
                ev.preventDefault();
                return;
            }
            form.dataset.envoye = '1';
            form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (b) {
                b.disabled = true;
                b.dataset.texte = b.textContent;
                b.textContent = 'Envoi en cours...';
            });
        }
    });

    // si on revient sur la page avec le bouton "precedent", on reactive les boutons
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('form[data-envoi-unique]').forEach(function (form) {
            form.dataset.envoye = '';
            form.querySelectorAll('button[disabled]').forEach(function (b) {
                b.disabled = false;
                if (b.dataset.texte) {
                    b.textContent = b.dataset.texte;
                }
            });
        });
    });

    // le resume d'erreurs du serveur prend le focus pour etre lu tout de suite
    var resume = document.getElementById('resume-erreurs');
    if (resume) {
        resume.focus();
    }
})();
