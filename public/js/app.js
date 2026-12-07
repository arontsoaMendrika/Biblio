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
})();
