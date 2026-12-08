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
