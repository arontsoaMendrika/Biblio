# Biblio : gestion d'une bibliotheque universitaire

Projet en binome (Mendrika et Mandresy) base sur le cours « Les besoins fondamentaux d'une application » (Rojo RABENANAHARY, ITUniversity). L'appli couvre les 10 besoins du cours : connexion, droits par role, navigation, catalogue avec recherche, fiche d'un livre, prets et retours, suppression, tableau de bord, parametres, retour utilisateur.

Fait avec **PHP 8.4 + FlightPHP 3 + SQLite** (PDO), sans framework front : du HTML rendu cote serveur, un peu de CSS et un fichier js.

## Ce qu'il faut

- PHP 8.1 ou plus (on a teste seulement avec 8.4) avec les extensions `pdo_sqlite`, `mbstring` et `openssl` (et `curl` pour lancer les tests)
- Composer (seulement si le dossier `vendor/` est pas la)

Verifier les extensions : `php -m` doit lister `pdo_sqlite`.

## Installer

```bash
git clone https://github.com/arontsoaMendrika/Biblio.git
cd Biblio
composer install            # si vendor/ manque
cp .env.example .env        # optionnel, les valeurs par defaut marchent
php database/init.php       # cree database.sqlite depuis database/schema.sql + database/seed.sql
```

`init.php` supprime et recree la base a chaque fois, donc on peut le relancer pour repartir de zero. La base est pas versionnee (elle est dans `.gitignore`).

Pour tester avec beaucoup de donnees (1000 livres, ~400 adherents, ~3500 prets) :

```bash
php database/init.php && php database/gros_jeu.php
```

## Lancer

```bash
php -S localhost:8000 -t public public/index.php
```

Puis ouvrir http://localhost:8000. Avec WAMP on peut aussi pointer un virtual host sur le dossier `public/` (le `.htaccess` renvoie tout vers `index.php`).

> Chez nous le php de WAMP charge xdebug qui plante en ligne de commande. Si ca arrive, lancer avec `php -n -d extension=pdo_sqlite -d extension=mbstring -d extension=openssl ...` (avec `-d extension_dir=...` qui pointe vers le dossier `ext` de php).

### Comptes de demo

Mot de passe pour tous : `Biblio2026!`

| Email | Role | Remarque |
|---|---|---|
| `admin@biblio.example` | administrateur | peut supprimer un livre, desactiver un adherent, voir le journal |
| `gestion@biblio.example` | gestionnaire (bibliothecaire) | prets, retours, tableau de bord |
| `hery@univ.example` | utilisateur (etudiant) | a un pret en cours |
| `lalaina@univ.example` | utilisateur (etudiant) | a un pret en retard |
| `fara@univ.example` | utilisateur (etudiant) | email pas encore verifie, la connexion renvoie un lien |

### Les mails

Il y a pas de vrai serveur mail : tout les mails (mot de passe oublie, verification d'adresse, rappels) sont ecrits dans `storage/mails.log`. On copie le lien depuis ce fichier.

### Rappels de retour

```bash
php scripts/rappels.php
```

Envoie un rappel 2 jours avant la date de retour et une alerte le lendemain d'un retard (selon les cases cochees dans Parametres). A lancer une fois par jour avec le planificateur de taches.

## Configuration (`.env`)

| Variable | Role | Par defaut |
|---|---|---|
| `BIBLIO_DB` | chemin de la base SQLite | `database.sqlite` a la racine |
| `BIBLIO_MAIL_LOG` | fichier ou on ecrit les mails | `storage/mails.log` |
| `BIBLIO_DEBUG` | `1` = ajoute l'entete `X-Nb-Requetes` (nombre de requetes SQL par page) | `0` |
| `BIBLIO_URL` | adresse du site, pour les liens dans les mails | vide = on prend l'adresse de la requete |

## Tests

```bash
php tests/run.php            # tout
php tests/run.php prets      # seulement les fichiers dont le nom contient "prets"
```

Le script lance un serveur php sur un port libre avec une base de test a part (la vraie base est pas touchee), la remet a zero avant chaque fichier, puis joue les scenarios avec un petit navigateur en curl (cookies + jeton csrf). Il y a un fichier de test par besoin dans `tests/`.

## Arborescence

```
Biblio/
├── app/
│   ├── bootstrap.php        <- charge tout, regle la session et Flight
│   ├── config.php, db.php   <- .env et connexion PDO (compte les requetes)
│   ├── vue.php              <- rendu, echappement e(), csrf, messages flash, erreurs
│   ├── auth.php, autorisation.php, navigation.php
│   ├── livres.php, emprunts.php, adherents.php, stats.php, graphiques.php, ...
│   └── routes/              <- un fichier de routes par partie (auth, livres, emprunts...)
├── views/                   <- les pages (layout.php + un dossier par partie + partials/)
├── public/                  <- index.php, css/, js/ (seul dossier expose)
├── database/                <- schema.sql, seed.sql, init.php, gros_jeu.php
├── scripts/rappels.php
├── storage/                 <- mails.log (pas versionne)
├── tests/                   <- run.php, lib.php, test_XX_*.php
├── docs/                    <- cadrage, choix techniques, journal, modele, plan du site
└── etapes/                  <- les fiches du cours, cochees au fur et a mesure
```

## Documentation

- `docs/00-cadrage.md` : perimetre, roles, organisation
- `docs/choix-techniques.md` : pourquoi Flight, SQLite, sessions, etc.
- `docs/journal.md` : les decisions prises, besoin par besoin, + tableau route / role et tableau action / retour
- `docs/plan-du-site.md` : toutes les adresses et qui peut y aller
- `docs/modele.md` : le modele de donnees
- `Flightphp-Avancement-20260712.md` : suivi d'avancement du binome

## Comment on travaille

1. Une branche par fonctionnalite (`feature/...`, ex `feature/catalogue-recherche`), fusionnee dans `dev` avec `--no-ff`. `main` recoit `dev` a la fin.
   Messages de commit : une phrase qui dit ce qui a ete fait ("Ajout de ...", "Modification de ...", "Correction de ...").
2. Les fiches `etapes/01` a `10` dans l'ordre : on coche les cases dans le depot et on note les decisions dans `docs/journal.md`.
3. On termine par `etapes/11-verification-finale.md`.

**Regle d'or :** un besoin est « fait » seulement quand ses elements sont realises **et** que chaque piege a ete verifie (pas juste evite en theorie).
