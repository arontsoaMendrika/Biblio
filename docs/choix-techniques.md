# Choix techniques

| Domaine | Choix | Raison |
|---|---|---|
| Langage | PHP 8.4 (fonctionne aussi en 8.1+) | c'est ce qu'on a avec WAMP et ce qu'on voit en cours |
| Framework | FlightPHP 3.19, avec l'organisation du squelette mise en place par Mendrika (`app/config`, controllers, models, `app/views`) | tres leger, on comprend tout ce qui se passe. Le code de Mandresy (fonctions par sujet + `Flight::route`) est charge dans ce demarrage, les deux facons cohabitent |
| Base de données | SQLite via PDO | un seul fichier, rien a installer, cree par script (`php database/init.php`) |
| Hachage des mots de passe | `password_hash` / `password_verify` (bcrypt par defaut) | algo a jour avec sel integrer, on ecrit pas notre propre hachage |
| Session ou jeton | session PHP (cookie httponly, samesite=Lax) ouverte par le demarrage de Mendrika. La connexion met juste `utilisateur_id` dans la session, le role est relu en base a chaque requete. L'expiration (prevue a 2h d'inactivite) est a faire avec la connexion (Mendrika) | application avec des pages serveur, pas besoin de JWT. Les jetons de mot de passe oublie et de verification email sont stocker haches (sha256) avec une date d'expiration |
| Outil de test | petits scripts PHP maison (`php tests/run.php`) qui lancent le serveur integre et envoient de vraies requetes HTTP avec curl, + `executer_app()` pour appeler directement une fonction de l'appli | pas besoin d'installer PHPUnit, et on teste vraiment les routes (codes 403, 404...). `executer_app()` sert pour les morceaux qui attendent une page de Mendrika |
| Hébergement local (comment lancer) | `composer install`, copier `app/config/config_sample.php` en `config.php`, `php database/init.php` puis `php -S localhost:8000 -t public public/index.php` (ou WAMP en pointant sur `public/`, il y a un `.htaccess`) | marche chez nous deux de la meme facon |
| Front (html, css, js) | HTML rendu par le serveur, un seul `public/css/style.css` et un seul `public/js/app.js` en js simple, sans librairie | tout marche meme sans js (le js ajoute la recherche en direct, la validation avant envoi, l'indicateur de chargement) |
| Recherche dans le catalogue | `LIKE` sur titre, auteur et ISBN avec une fonction `sans_accents()` ajoutee a SQLite depuis PHP | "eleve" trouve aussi les titres ecrits avec des accents, pas besoin d'un moteur de recherche |
| Graphiques du tableau de bord | SVG fabrique en PHP (`app/graphiques.php`) | pas de librairie js a charger, le graphique s'affiche meme sans js et on met un tableau des chiffres en dessous |
| Debug | Tracy (require-dev, ajoute par Mendrika), seulement si il est installe | barre de debug en local ; le site marche aussi sans |
| Securite des entetes | `SecurityHeadersMiddleware` de Mendrika (CSP avec nonce, X-Frame-Options...) sur les pages adherents | le script du layout porte le nonce, sinon le navigateur le bloque |
| Mails | ecrits dans `storage/mails.log` au lieu d'etre envoyes | pas de serveur mail en local, on recupere les liens dans le fichier (pareil dans les tests) |
| Taches planifiees | `php scripts/rappels.php` une fois par jour | rappels avant la date de retour et alerte de retard sans cron dans l'appli |

## Variables de configuration (jamais de valeurs dans le dépôt)

| Nom | Rôle |
|---|---|
| `BIBLIO_DB` | chemin du fichier SQLite (par defaut `database.sqlite` a la racine) |
| `BIBLIO_MAIL_LOG` | fichier ou on ecrit les mails simules (par defaut `storage/mails.log`) |
| `BIBLIO_DEBUG` | `1` pour afficher les erreurs et l'entete `X-Nb-Requetes`, `0` en "production" |
| `BIBLIO_URL` | adresse de base utilisee dans les liens des mails (ex `http://localhost:8000`) |

Les valeurs réelles vont dans un fichier `.env` ignoré par Git.

Un exemple sans valeur sensible est dans `.env.example` : on le copie en `.env` et on adapte.

## Choix du niveau 3, partie 2

| Domaine | Choix | Raison |
|---|---|---|
| Suppression | suppression logique : colonne `supprime_le` sur `livres` et `adherents`, `NULL` = visible. La suppression definitive est reservee a l'administrateur, depuis `/corbeille` | on ne perd rien par erreur, et l'historique des prets des adherents reste entier. La suppression definitive est refusee des qu'il y a une ligne liee |
| Donnees liees | **pas de cascade** : supprimer un adherent ou un livre ne cache que sa ligne, jamais ses prets | sinon les chiffres du tableau de bord bougeraient tout seuls, et la restauration devrait retenir quelles lignes avaient ete cachees par la cascade et lesquelles l'etaient deja (une colonne de plus juste pour ca) |
| Purge de la corbeille | **pas automatique** : les elements de plus de 90 jours sont signales, l'administrateur decide | pas de cron garanti sur la machine de la salle, et une purge automatique devrait refaire les memes controles donc ne supprimerait presque rien |
| Seuil de stock bas | seuil general a 0 exemplaire disponible (`SEUIL_STOCK_BAS_DEFAUT`) + un seuil par ouvrage (`livres.seuil_alerte`) | avec un seuil general a 1 on alertait sur 21 ouvrages sur 25, parce que la plupart n'ont qu'un exemplaire. Le seuil par ouvrage sert aux livres de cours, tres demandes |
| Calcul des alertes | une seule requete SQL par alerte, total compris (`COUNT(*) OVER ()`) | rien n'est compte ni filtre en PHP, et le filtre de la liste reutilise la meme condition : le nombre de l'alerte ne peut pas se separer de celui de la liste qu'elle ouvre |
| Preferences | table `preferences_utilisateur` (une ligne par compte, `utilisateur_id` en cle primaire), ecrite en `INSERT ... ON CONFLICT DO UPDATE` | `utilisateurs` garde ce qui sert a se connecter et aux droits. Effet secondaire utile : la requete des preferences ne touche pas la table des comptes, donc on ne peut pas approcher du role en trafiquant le formulaire. Un compte sans ligne marche, avec les valeurs par defaut |
| Textes traduits | un fichier par langue dans `app/langues/`, cle = le texte francais | un libelle oublie retombe sur le francais lisible au lieu d'afficher un code comme `menu.trash`. Ajouter une langue = ajouter un fichier |
| Etat du reseau | `navigator.onLine` **et** une route `/ping` qui repond 204 | `navigator.onLine` dit seulement si la machine a une connexion : avec un wifi branche mais sans internet il repond « en ligne » |
| Envoi qui resiste a la coupure | les formulaires marques `data-garde-saisie` partent en `fetch` ; en cas d'echec la page ne bouge pas, donc la saisie reste, et on affiche un message + un bouton Reessayer | un envoi normal remplace la page par l'erreur du navigateur et la saisie est perdue. Sans JavaScript ils partent normalement : le site marche quand meme |
| Anti doublon | cle tiree au hasard par formulaire (champ cache `_envoi`) + table `envois_formulaire`, verifiee **avant** le jeton CSRF | le CSRF repond a une autre question, et comme il est a usage unique, le verifier d'abord ferait echouer un nouvel essai legitime en 403 au lieu de montrer le resultat du premier envoi |

## Sources

Ce qu'on a lu pour prendre les decisions ci-dessus. On a volontairement garde surtout de la
documentation officielle : elle reste a jour, contrairement aux reponses de forum.

**PHP**

- Manuel PHP, `password_hash` et `password_verify` : <https://www.php.net/manual/fr/function.password-hash.php>
  (pourquoi on ne choisit pas l'algorithme nous memes, et pourquoi le sel est deja dans le hash)
- Manuel PHP, `hash_equals` : <https://www.php.net/manual/fr/function.hash-equals.php>
  (comparaison de jetons sans fuite par le temps de reponse — on s'en sert pour le CSRF)
- Manuel PHP, `random_bytes` : <https://www.php.net/manual/fr/function.random-bytes.php>
  (generateur utilisable pour de la securite, pour les jetons et les cles d'envoi)
- Manuel PHP, `session_set_cookie_params` : <https://www.php.net/manual/fr/function.session-set-cookie-params.php>
  (`httponly` et `samesite`)

**SQLite**

- Window functions : <https://sqlite.org/windowfunctions.html>
  (`COUNT(*) OVER ()` pour avoir le total **et** les lignes en une requete, calcule avant le `LIMIT`)
- UPSERT (`INSERT ... ON CONFLICT DO UPDATE`) : <https://sqlite.org/lang_upsert.html>
  (une seule ligne de preferences par compte, creee ou mise a jour)
- `PRAGMA foreign_keys` et `PRAGMA foreign_key_check` : <https://sqlite.org/pragma.html>
  (les cles etrangeres ne sont pas actives par defaut : on les active a chaque connexion)
- Partial / expression indexes et `COLLATE NOCASE` : <https://sqlite.org/lang_createindex.html>

**Le navigateur (MDN)**

- `navigator.onLine` : <https://developer.mozilla.org/fr/docs/Web/API/Navigator/onLine>
  (c'est MDN lui meme qui previent que la valeur n'est pas fiable pour savoir si un serveur repond)
- Evenements `online` / `offline` : <https://developer.mozilla.org/en-US/docs/Web/API/Window/online_event>
- `fetch()` et l'option `redirect` : <https://developer.mozilla.org/fr/docs/Web/API/Window/fetch>
  (c'est en lisant que `fetch` suit les redirections tout seul qu'on a compris pourquoi notre
  message « Pret enregistre » disparaissait)
- `History.replaceState()` : <https://developer.mozilla.org/fr/docs/Web/API/History/replaceState>
- `FormData` : <https://developer.mozilla.org/fr/docs/Web/API/FormData>

**HTTP**

- RFC 9110, *HTTP Semantics*, section 9.2.2 « Idempotent Methods » : <https://www.rfc-editor.org/rfc/rfc9110#section-9.2.2>
  (POST n'est pas idempotent : c'est a l'application de rendre un nouvel essai sans danger,
  ce qui est exactement notre champ `_envoi`)
- MDN, `303 See Other` : <https://developer.mozilla.org/fr/docs/Web/HTTP/Status/303>
  (on repond 303 apres un POST pour qu'un rafraichissement ne renvoie pas le formulaire)

**Accessibilite**

- WCAG 2.1, critere 1.4.1 « Use of Color » : <https://www.w3.org/WAI/WCAG21/Understanding/use-of-color.html>
  (c'est de la que vient la regle « un pictogramme et un texte, jamais la couleur seule » de nos alertes)
- WCAG 2.1, critere 3.3.1 « Error Identification » : <https://www.w3.org/WAI/WCAG21/Understanding/error-identification.html>
  (le message d'erreur doit dire ce qui s'est passe, pas juste colorer le champ)
- MDN, `aria-live` et `role="status"` / `role="alert"` : <https://developer.mozilla.org/fr/docs/Web/Accessibility/ARIA/Attributes/aria-live>

**Outils**

- Chrome DevTools Protocol, domaine `Network` (`emulateNetworkConditions`) : <https://chromedevtools.github.io/devtools-protocol/tot/Network/>
  (c'est ce que fait le bouton « Hors ligne » des outils du navigateur ; on s'en sert dans
  `tests/navigateur/hors-ligne.mjs` pour couper le reseau en script)
- Documentation FlightPHP : <https://docs.flightphp.com/>
  (routes avec parametres, middlewares, `Flight::halt()`)
