# Choix techniques

| Domaine | Choix | Raison |
|---|---|---|
| Langage | PHP 8.4 (fonctionne aussi en 8.1+) | c'est ce qu'on a avec WAMP et ce qu'on voit en cours |
| Framework | FlightPHP 3.19 (version minimale, pas le squelette) | tres leger, on comprend tout ce qui se passe : une route = une fonction |
| Base de données | SQLite via PDO | un seul fichier, rien a installer, cree par script (`php database/init.php`) |
| Hachage des mots de passe | `password_hash` / `password_verify` (bcrypt par defaut) | algo a jour avec sel integrer, on ecrit pas notre propre hachage |
| Session ou jeton | session PHP (cookie httponly, samesite=Lax), expiration apres 2h d'inactivite | application avec des pages serveur, pas besoin de JWT. Les jetons de mot de passe oublie et de verification email sont stocker haches (sha256) avec une date d'expiration |
| Outil de test | petits scripts PHP maison (`php tests/run.php`) qui lancent le serveur integre et envoient de vraies requetes HTTP avec curl | pas besoin d'installer PHPUnit, et on teste vraiment les routes (codes 403, 404...) |
| Hébergement local (comment lancer) | `php database/init.php` puis `php -S localhost:8000 -t public public/index.php` (ou WAMP en pointant sur `public/`, il y a un `.htaccess`) | marche chez nous deux de la meme facon |

## Variables de configuration (jamais de valeurs dans le dépôt)

| Nom | Rôle |
|---|---|
| `BIBLIO_DB` | chemin du fichier SQLite (par defaut `database.sqlite` a la racine) |
| `BIBLIO_MAIL_LOG` | fichier ou on ecrit les mails simules (par defaut `storage/mails.log`) |
| `BIBLIO_DEBUG` | `1` pour afficher les erreurs et l'entete `X-Nb-Requetes`, `0` en "production" |
| `BIBLIO_URL` | adresse de base utilisee dans les liens des mails (ex `http://localhost:8000`) |

Les valeurs réelles vont dans un fichier `.env` ignoré par Git.

Un exemple sans valeur sensible est dans `.env.example` : on le copie en `.env` et on adapte.
