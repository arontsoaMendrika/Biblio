# Biblio : gestion d'une bibliotheque universitaire

Projet en binome (Mendrika et Mandresy) base sur le cours « Les besoins fondamentaux d'une application » (Rojo RABENANAHARY, ITUniversity). L'appli couvre les 10 besoins du cours : connexion, droits par role, navigation, catalogue avec recherche, fiche d'un livre, prets et retours, suppression, tableau de bord, parametres, retour utilisateur.

Fait avec **PHP 8.4 + FlightPHP 3 + SQLite** (PDO), sans framework front : du HTML rendu cote serveur, un peu de CSS et un fichier js.

**Etat au 11/12/2026 :** niveau 3 partie 2 (confort et robustesse) terminee — corbeille et
restauration, alertes du tableau de bord, preferences par compte avec traduction, et reprise apres
une coupure de reseau. 122 tests passent, 0 echec, 7 en attente de pages pas encore ecrites. Ce qui
reste a faire est liste plus bas, section « Fonctions non terminees ».

## Ce qu'il faut

- PHP 8.1 ou plus (on a teste seulement avec 8.4) avec les extensions `pdo_sqlite`, `mbstring` et `openssl` (et `curl` pour lancer les tests)
- Composer : le dossier `vendor/` est pas dans git, il faut le creer avec `composer install`

Verifier les extensions : `php -m` doit lister `pdo_sqlite`.

## Installer

```bash
git clone https://github.com/arontsoaMendrika/Biblio.git
cd Biblio
composer install                                        # cree vendor/ (Flight, + Tracy pour debugger)
cp app/config/config_sample.php app/config/config.php   # config de Flight, pas dans git
cp .env.example .env                                    # optionnel, les valeurs par defaut marchent
php database/init.php                                   # cree database.sqlite depuis database/schema.sql + database/seed.sql
```

Sans `app/config/config.php` le site repond "Config file not found" (c'est voulu, voir `app/config/bootstrap.php`). Les tests le creent tout seul si il manque.

Le seed contient 25 livres, 15 adherents (dont 1 desactive) et 13 prets autour du 08/12/2026, plus les comptes de demo ci dessous.

`init.php` supprime et recree la base a chaque fois, donc on peut le relancer pour repartir de zero. La base est pas versionnee (elle est dans `.gitignore`).

Pour mettre a niveau une base existante sans perdre ses donnees (par exemple apres une mise a jour du projet), lancer `php database/migrate.php`.

Pour tester avec beaucoup de donnees (1000 livres, ~400 adherents, ~3500 prets) :

```bash
php database/init.php && php database/gros_jeu.php
```

## Lancer

```bash
php -S localhost:8000 -t public public/index.php
```

Puis ouvrir http://localhost:8000. Avec WAMP on peut aussi pointer un virtual host sur le dossier `public/` (le `.htaccess` renvoie tout vers `index.php`).

> Etat au 08/12 : les pages de connexion et de deconnexion sont en place. L'accueil, le catalogue, la fiche livre, la page 404 et les calculs du tableau de bord restent a terminer. Les pages de Mandresy (prets, tableau de bord, parametres...) se testent avec `php tests/run.php` (voir Tests).

> Tracy (la barre de debug en bas de page, en local) est dans les dependances de dev : si on fait `composer install --no-dev` le site marche quand meme, juste sans la barre.

> Chez nous le php de WAMP charge xdebug qui plante en ligne de commande. Si ca arrive, lancer avec `php -n -d extension=pdo_sqlite -d extension=mbstring -d extension=openssl ...` (avec `-d extension_dir=...` qui pointe vers le dossier `ext` de php).

### Comptes de demo

Mot de passe pour tous : `Biblio2026!`

| Email | Role | Remarque |
|---|---|---|
| `admin@biblio.example` | administrateur | peut supprimer un livre, supprimer (desactiver) un adherent, voir le journal |
| `gestion@biblio.example` | gestionnaire (bibliothecaire) | prets, retours, adherents (liste, ajout, modif), tableau de bord |
| `hery@univ.example` | utilisateur (etudiant) | a un pret en cours |
| `lalaina@univ.example` | utilisateur (etudiant) | a un pret en retard |
| `fanja@univ.example` | utilisateur (etudiant) | email pas encore verifie : la connexion (Mendrika) doit lui renvoyer un lien |

### Les mails

Il y a pas de vrai serveur mail : tout les mails (mot de passe oublie, verification d'adresse, rappels) sont ecrits dans `storage/mails.log`. On copie le lien depuis ce fichier.

### Rappels de retour

```bash
php scripts/rappels.php
```

Envoie un rappel 2 jours avant la date de retour et une alerte le lendemain d'un retard (selon les cases cochees dans Parametres). A lancer une fois par jour avec le planificateur de taches.

## Configuration

Deux fichiers, pas dans git :

- `app/config/config.php` (copie de `config_sample.php`) : reglages de Flight (dossier des vues, fuseau, nonce CSP) et chemin de la base
- `.env` (copie de `.env.example`) : les variables ci dessous. `BIBLIO_DB` passe avant le chemin de `config.php`

| Variable | Role | Par defaut |
|---|---|---|
| `BIBLIO_DB` | chemin de la base SQLite | `database.sqlite` a la racine |
| `BIBLIO_MAIL_LOG` | fichier ou on ecrit les mails | `storage/mails.log` |
| `BIBLIO_DEBUG` | `1` = ajoute l'entete `X-Nb-Requetes` (nombre de requetes SQL par page) | `0` |
| `BIBLIO_URL` | adresse du site, pour les liens dans les mails | vide = on prend l'adresse de la requete |

## API JSON (v1 et v2)

Le site a aussi une API JSON, avec deux versions qui tournent en meme temps : la **v1**, qui
est **depreciee** (retrait annonce au 30/06/2027, l'en-tete `Sunset` le dit a chaque reponse),
et la **v2**, celle a utiliser maintenant. Les deux lisent la meme base avec les memes
requetes : ce qui change, c'est la forme de la reponse, pas la facon de lire les donnees.

```bash
curl -i http://localhost:8000/api/v1/emprunts            # v1 : tableau a plat
curl -s 'http://localhost:8000/api/v2/emprunts?statut=retard&limite=5' | jq   # v2 : data + meta
```

**Tout est dans [`docs/API.md`](docs/API.md)** : les 20 routes avec leurs codes, un `curl` et
sa vraie reponse pour chacune, le tableau des differences v1 / v2 avec ce qui est cassant ou
pas, le calendrier de retrait, et comment migrer en 5 lignes.

## Tests

```bash
php tests/run.php            # tout
php tests/run.php prets      # seulement les fichiers dont le nom contient "prets"
```

Le script lance un serveur php sur un port libre avec une base de test a part (la vraie base est pas touchee), la remet a zero avant chaque fichier, puis joue les scenarios avec un petit navigateur en curl (cookies + jeton csrf). Il y a un fichier de test par besoin dans `tests/`, plus `test_11_integration.php` pour les pages adherents de Mendrika (layout commun, droits, csrf, CSP).

L'API a ses propres scripts, en `curl`, parce qu'elle se teste de l'exterieur comme n'importe quel client :

```bash
php database/init.php                                    # base fraiche
php -S localhost:8000 -t public public/index.php         # dans un autre terminal
./tests/v1.sh          # 11 verifications sur la v1
./tests/v1.sh ref      # enregistre les reponses dans tests/ref_v1/ comme reference
./tests/v1.sh diff     # compare a cette reference : sert a prouver que la v1 n'a pas bouge
./tests/v2.sh          # 14 verifications sur la v2 (adherents et prets)
```

Deux choses ne peuvent pas etre testees comme ca, parce qu'il n'y a pas de navigateur et donc pas de JavaScript : la coupure de reseau pendant un envoi, et la mise en page sur telephone. Elles ont leurs propres scripts, qui pilotent Chrome par son protocole DevTools, sans rien a installer : voir `tests/navigateur/LISEZ-MOI.md`.

En attendant les pages de Mendrika :
- les tests se connectent en ouvrant la session directement (`Navigateur::connecter()` ecrit un fichier de session avec `utilisateur_id`, comme le fera sa connexion) ;
- les morceaux de Mandresy que ses pages vont appeler (limite de tentatives, filtres du catalogue, historique de la fiche, affichage du tableau de bord) sont testes en les appelant directement avec `executer_app()` ;
- les tests qui ont vraiment besoin de ses pages sont affiches « attente » avec la raison, ils sont ni ok ni en echec.

## Fonctions non terminees

Etat au 11/12/2026, a la fin du niveau 3 partie 2. On prefere une liste honnete a des cases
cochees trop vite.

| Fonction | Etat | Ce qui manque exactement |
|---|---|---|
| Ajout et modification d'un livre | **a faire** | Il n'y a aucun ecran pour creer ou modifier un ouvrage : on les ajoute dans `database/seed.sql`. Consequence directe : le seuil d'alerte de stock bas (`livres.seuil_alerte`) se change seulement en SQL. |
| Tri du catalogue | **a faire** | La recherche et les filtres marchent, mais on ne peut pas trier par titre, par annee ou par disponibilite. Le tri est fixe (titre croissant). |
| Chiffres et graphiques du tableau de bord | **partiel** | La page, la periode, les alertes et les raccourcis marchent. Les trois requetes d'agregation (`indicateurs()`, `evolution()`, `prets_par_categorie()`) ne sont pas ecrites : a la place la page affiche un encadre qui dit ce qui manque. Le reste de la page fonctionne. |
| Page 404 | **partiel** | Elle s'affiche bien, mais avec le code 200 au lieu de 404 (`BaseController::introuvable()` affiche la page sans arreter la reponse). |
| Limite des demandes de mot de passe oublie | **a faire** | La limite de tentatives existe sur la connexion (5 echecs par email + ip en 15 min), pas sur la demande de reinitialisation. |
| Filtres du journal | **a faire** | `/journal` est bien reserve a l'administrateur et pagine, mais sans filtre par action, par utilisateur ni par date. |
| Echecs de connexion dans le journal | **a faire** | Ils sont comptes dans `tentatives_connexion` mais pas recopies dans `journal_actions`, donc l'administrateur ne les voit pas dans `/journal`. |
| Traduction du site | **partiel** | Les libelles principaux (menu, titres, boutons, entetes de tableaux, labels) sont en francais et en anglais. Le texte de detail des pages, les messages flash et les textes d'aide restent en francais. C'est ecrit sur la page Parametres. |
| Purge automatique de la corbeille | **choix assume** | Pas faite expres, avec les raisons dans `Avancement_binome_niveau3_partie2.md` (etape 1). Les elements de plus de 90 jours sont signales, l'administrateur decide. |

## Arborescence

```
Biblio/
├── app/
│   ├── config/              <- (Mendrika) bootstrap.php = demarrage, config_sample.php, services.php, routes.php
│   ├── controllers/, models/, utils/, middlewares/   <- (Mendrika) adherents : controller, model, validation, entetes CSP
│   ├── helpers.php          <- e(), flash(), csrf : communs a tout le code
│   ├── bootstrap.php        <- (Mandresy) charge les fonctions par sujet et les routes ci dessous
│   ├── config.php, db.php   <- .env et connexion PDO (compte les requetes), aussi utilisee par Flight::db()
│   ├── vue.php              <- rendu avec le layout, erreurs 403/410 (la 404 est celle de Mendrika), csrf, erreurs de formulaire
│   ├── auth.php, autorisation.php, navigation.php
│   ├── livres.php, emprunts.php, journal.php, stats.php, graphiques.php, ...
│   ├── routes/              <- (Mandresy) un fichier de routes par partie (mot de passe oublie, prets, suppression, tableau de bord...)
│   └── views/               <- toutes les pages (layout.php commun + un dossier par partie + partials/).
│                               views/livres/_*.php = morceaux de Mandresy pour le catalogue et la fiche de Mendrika
│   ├── api/                 <- l'API JSON : Reponse.php, DeprecationMiddleware.php,
│   │                           v1/ (controleurs + presentateurs) et v2/ (idem + Erreur, Pagination)
├── public/                  <- index.php, css/ (app.css + style.css), js/ (seul dossier expose)
├── database/                <- schema.sql, seed.sql, init.php, gros_jeu.php
├── scripts/rappels.php
├── storage/                 <- mails.log (pas versionne)
├── tests/                   <- run.php, lib.php, test_XX_*.php, v1.sh, v2.sh, ref_v1/
│   └── navigateur/          <- scripts qui pilotent Chrome (coupure reseau, largeur des ecrans)
├── docs/                    <- cadrage, choix techniques, journal, modele, plan du site
└── etapes/                  <- les fiches du cours, cochees au fur et a mesure
```

## Documentation

- `docs/00-cadrage.md` : perimetre, roles, organisation
- `docs/choix-techniques.md` : pourquoi Flight, SQLite, sessions, etc.
- `docs/journal.md` : les decisions prises, besoin par besoin, + tableau route / role et tableau action / retour
- `docs/plan-du-site.md` : toutes les adresses et qui peut y aller
- `docs/modele.md` : le modele de donnees
- `docs/API.md` : l'API JSON, v1 et v2 (routes, exemples reels, differences, calendrier de retrait)
- `Flightphp-Avancement-20260712.md` : suivi d'avancement du binome
- `Avancement_binome_niveau3_partie1 (1).md` et `Avancement_binome_niveau3_partie2.md` : les suivis a rendre, avec les choix justifies

## Comment on travaille

1. Une branche par fonctionnalite (`feature/...`, ex `feature/catalogue-recherche`), fusionnee dans `dev` avec `--no-ff`. `main` recoit `dev` a la fin.
   Messages de commit : une phrase qui dit ce qui a ete fait ("Ajout de ...", "Modification de ...", "Correction de ...").
2. Les fiches `etapes/01` a `10` dans l'ordre : on coche les cases dans le depot et on note les decisions dans `docs/journal.md`.
3. On termine par `etapes/11-verification-finale.md`.

**Regle d'or :** un besoin est « fait » seulement quand ses elements sont realises **et** que chaque piege a ete verifie (pas juste evite en theorie).
