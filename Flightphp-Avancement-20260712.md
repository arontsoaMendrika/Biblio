# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) |  RAKOTONDRATSIMA Mendrika Arontsoa |
| ETU 1 (numéro étudiant du membre 1) | ETU004081 |
| Membre 2 (nom, prénom) | RANOMENJANAHARY Mandresy Ally |
| ETU 2 (numéro étudiant du membre 2) | ETU004342 |
| Contexte choisi (gargote, papeterie, autre) | bibliothèque universitaire |
| Nom du projet | Biblio |
| Adresse du dépôt Git | https://github.com/arontsoaMendrika/Biblio |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé  | 07/12/2026 |
| 2 | Environnement installé | Terminé | 07/12/2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 07/12/2026 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 07/12/2026 |
| 5 | Modèle de données et base SQLite | Terminé | 07/12/2026 |
| 6 | Première entité de bout en bout (clients) | En cours | 07/12/2026 |
| 7 | Authentification et rôles | En cours | 07/12/2026 |
| 8 | Maquettes et retours visuels | En cours | 07/12/2026 |
| 9 | Jalon de fin de séance | En cours | 07/12/2026 |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** répartition selon les fonctionnalités

**Difficultés rencontrées :** on n'a pas encore commencé mais au niveau de la distribution des taches 

---

## Étape 2 : Environnement

- [x] PHP installé (version :  8.4.1)
- [x] Composer installé (version :  2.9.8)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** sur le pc de Mandresy, `php` etait pas dans le PATH et le php de WAMP charge xdebug qui plante en ligne de commande (les scripts s'arretaient avant meme de commencer). Solution : appeler le `php.exe` de WAMP avec son chemin complet et l'option `-n` (sans php.ini), en rajoutant juste les extensions utiles avec `-d extension=pdo_sqlite` (+ `mbstring`, `openssl`, et `curl` pour les tests). C'est note dans le README.

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : minimal / ~~squelette~~ (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**
1. Le navigateur envoie une requête (par exemple GET /livre/5) au serveur PHP
2. Le serveur exécute public/index.php ; Flight compare l'URL aux routes déclarées avec Flight::route()
3. La fonction de la route correspondante s'exécute (ici avec @id = 5) et sa sortie est renvoyée au navigateur comme réponse

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Consulter et rechercher le catalogue | Oui | Oui | Oui | Oui |
| Voir le détail d'un livre | Oui | Oui | Oui | Oui |
| S'inscrire / se connecter | Oui | Non(deja connecte) | Non | Non |
| Voir ses propres emprunts | Non | Oui | Oui | Oui |
| Réserver un livre | Non | Oui | Oui | Oui |
| Ajouter / modifier un livre | Non | Non | Oui | Oui |
| Supprimer un livre | Non | Non | Non | Oui |
| Enregistrer un emprunt ou un retour | Non | Non | Oui | Oui |
| Gérer les adhérents (liste, création, modification) | Non | Non | Oui | Oui |
| Supprimer un adhérent | Non | Non | Non | Oui |
| Gérer les comptes et les rôles| Non | Non | Non | Oui |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Comment Flight associe-t-il une URL à une fonction (routage) ? | `Flight::route('/livre/@id', fonction)` déclare un modèle d'URL. Quand une requête arrive, Flight compare l'URL et la méthode HTTP aux routes dans l'ordre de déclaration et exécute la première qui correspond. Les parties comme `@id` sont passées en paramètres à la fonction. Si aucune route ne correspond, Flight déclenche une erreur 404. `Flight::start()` lance ce traitement. | Documentation officielle FlightPHP : https://docs.flightphp.com |
| Quelle différence entre GET et POST, et comment lire les données envoyées ? | GET place les paramètres dans l'URL ; il sert à lire et à consulter (liste, détail, recherche). POST envoie les données dans le corps de la requête ; il sert à créer, modifier ou supprimer. Avec Flight, on lit les données par `Flight::request()->query` pour GET et `Flight::request()->data` pour POST. On ne modifie jamais la base avec une requête GET. | Documentation FlightPHP (section Requests) : https://docs.flightphp.com ; MDN, méthodes HTTP : https://developer.mozilla.org |
| Comment accéder à SQLite avec PDO ? | On crée `new PDO('sqlite:database.sqlite')` et on active les exceptions avec `PDO::ATTR_ERRMODE`. Il faut exécuter `PRAGMA foreign_keys = ON` à chaque connexion, car SQLite ne vérifie pas les clés étrangères par défaut. On exécute les requêtes avec `prepare()` puis `execute()`, et on récupère les résultats avec `fetch()` ou `fetchAll()`. | Manuel PHP, PDO : https://www.php.net/manual/fr/book.pdo.php ; SQLite, clés étrangères : https://www.sqlite.org/foreignkeys.html |
| Comment se protéger de l'injection SQL ? | Ne jamais concaténer une valeur utilisateur dans une requête. On écrit une requête préparée avec des paramètres (`WHERE id = :id`) et on passe les valeurs à `execute()`. Le moteur traite alors les valeurs comme des données et jamais comme du code SQL. Cela vaut aussi pour `LIMIT` et `OFFSET` de la pagination, qu'on convertit en entiers. | Manuel PHP, requêtes préparées : https://www.php.net/manual/fr/pdo.prepared-statements.php |
| Comment stocker et vérifier un mot de passe de façon sûre ? | On ne stocke jamais le mot de passe en clair. `password_hash($mdp, PASSWORD_DEFAULT)` produit un hachage avec sel intégré, qu'on enregistre en base. À la connexion, `password_verify($saisi, $hash)` compare sans jamais retrouver le mot de passe d'origine. Ces fonctions choisissent l'algorithme à jour, ce qui évite d'écrire son propre hachage. | Manuel PHP, `password_hash` : https://www.php.net/manual/fr/function.password-hash.php |
| Comment gérer une session de connexion et les rôles ? | Après la connexion, on appelle `session_start()` et on enregistre l'identifiant et le rôle dans `$_SESSION`. À chaque route protégée, on vérifie que l'utilisateur est connecté et que son rôle suffit, sinon on redirige vers la connexion (401) ou on répond 403. À la déconnexion, on vide `$_SESSION` et on détruit la session. On régénère l'identifiant de session à la connexion avec `session_regenerate_id(true)`. | Manuel PHP, sessions : https://www.php.net/manual/fr/book.session.php |
| Comment éviter les failles XSS dans les pages affichées ? | Toute donnée venant d'un utilisateur ou de la base doit être échappée avant d'être affichée en HTML, avec `htmlspecialchars($texte, ENT_QUOTES, 'UTF-8')`. Sans cela, un titre contenant `<script>` pourrait s'exécuter chez les autres visiteurs. On valide aussi les entrées côté serveur, car la validation du navigateur se contourne facilement. | Manuel PHP, `htmlspecialchars` : https://www.php.net/manual/fr/function.htmlspecialchars.php ; OWASP : https://owasp.org |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**
Six entités : `auteurs`, `categories`, `livres`, `adherents`, `utilisateurs`, `emprunts`. Les « clients » du cahier des charges correspondent aux `adherents` de la bibliothèque. Le schéma est dans `docs/modele.md`.

- **Clés primaires** : un `id INTEGER PRIMARY KEY AUTOINCREMENT` dans chaque table.
- **Clés étrangères** : `livres` référence `auteurs` et `categories` ; `emprunts` référence `adherents` et `livres` ; `utilisateurs` référence `adherents` (facultatif). `PRAGMA foreign_keys = ON` est exécuté à chaque connexion PDO, car SQLite ne vérifie pas les clés étrangères par défaut.
- **Unicité** : `numero_carte` et `email` (adherents), `email` (utilisateurs), `nom` (categories).
- **Contraintes `CHECK`** : le rôle vaut `utilisateur`, `gestionnaire` ou `administrateur` ; `actif` vaut 0 ou 1.
- **Suppression logique pour les adhérents** (colonne `actif`) : une suppression physique casserait l'historique de leurs emprunts. Les livres et les emprunts référencés ne peuvent pas être supprimés, car la clé étrangère le refuse.
- **Disponibilité d'un livre non stockée** : elle se calcule (exemplaires moins emprunts non rendus, c'est-à-dire `date_retour_effective IS NULL`), pour éviter qu'un compteur et les emprunts se contredisent.
- **Dates** : stockées en texte au format `AAAA-MM-JJ`.
- **Mots de passe** : stockés uniquement sous forme de hachage (`password_hash`), jamais en clair.
- **Création de la base** : par script (`php database/init.php`), qui supprime et recrée `database.sqlite` à partir de `schema.sql` et `seed.sql`. La base n'est pas versionnée (`.gitignore`).
- **Ajouts pendant les besoins 1 a 10 (Mandresy)** : `livres.isbn` unique + nombre d'`exemplaires` (Mendrika les a ajoutes aussi de son cote, a la fusion on a garde son ordre de colonnes et ses noms d'index) + `ajoute_le` ; dans `utilisateurs` les colonnes `email_verifie`, `email_en_attente`, `langue`, `par_page`, `notif_rappel`, `notif_retard` ; trois tables techniques `tentatives_connexion` (limite d'essais), `jetons` (liens de mot de passe oublie et de verification, stockes hashes) et `journal_actions` (qui a supprime quoi). Des index sur `emprunts` et `livres` pour que le catalogue et le tableau de bord restent rapide avec 1000 livres. Un script `database/gros_jeu.php` remplit la base avec beaucoup de donnees pour tester.


**Difficultés rencontrées :** le fichier `database/init.php` était vide au départ, donc le script ne produisait aucun message ; nous avons compris qu'il fallait y coller le code et l'enregistrer. Ensuite, l'erreur `FOREIGN KEY constraint failed` est apparue : une ligne de `seed.sql` référençait un identifiant inexistant dans la table parente. Elle prouvait que `PRAGMA foreign_keys = ON` fonctionnait. Nous avons localisé la ligne avec `PRAGMA foreign_key_check` puis corrigé les identifiants dans seed.sql

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 07/12/2026 | ETU 1 (`AdherentController::liste`) |
| Pagination | [x] | 07/12/2026 | ETU 1 (10 par page) |
| Détail | [x] | 07/12/2026 | ETU 1 (fiche + historique des emprunts) ; ETU 2 a ajoute le controle des droits |
| Page 404 pour un identifiant inexistant | [x] | 07/12/2026 | ETU 1 (`introuvable()` du BaseController, sert aussi pour les adresses inconnues mais la elle repond encore avec le code 200, a corriger) |
| Formulaire de création avec validation côté serveur | [x] | 08/12/2026 | ETU 1 (`Validation::adherent`, erreurs sous les champs, 422, jeton csrf) |
| Modification | [x] | 08/12/2026 | ETU 1 |
| Suppression avec confirmation | [x] | 08/12/2026 | ETU 1 (suppression logique, refusee si livres pas rendus) ; ETU 2 l'a reservee a l'admin et notee dans le journal |

A la fusion du 08/12, Mandresy avait aussi une fiche adherent et une desactivation : on a garde les pages de Mendrika et enleve les doublons (voir `docs/journal.md`). Les pages de prets (liste, detail, nouveau pret, retour) sont aussi celles de Mendrika depuis la fusion de `feature/emprunts` (08/12) : meme principe que le formulaire adherent (erreurs sous chaque champ, saisie gardee, code 422). Mandresy a ajoute les droits dans `EmpruntController` et garde "Mes emprunts" pour les etudiants.

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

- **Organisation** : deux facons qui cohabitent depuis la fusion. Mendrika a pris la structure du squelette Flight (`app/config/` pour le demarrage, `AdherentController` + `AdherentModel` + `Validation`). Mandresy a des fonctions rangees par sujet : `app/*.php` = les requetes et les regles (ex : `app/emprunts.php` contient `valider_pret()`), `app/routes/*.php` = les routes d'une partie. Le demarrage de Mendrika charge le code de Mandresy, et toutes les pages partagent `app/views/` et le meme layout. Une route ou une methode de controller fait 3 choses : verifier le droit, appeler le modele / les fonctions, rendre la vue.
- **Acces a la base** : toujours des requetes preparees via `requete()` / `une_ligne()` / `toutes_lignes()` dans `app/db.php`. Les entiers (LIMIT, OFFSET, id) sont lies en `PDO::PARAM_INT`.
- **Erreurs** : la page 404 est celle de Mendrika (`introuvable()`, branchee sur `Flight::map('notFound')`). Dans les pages de Mandresy, `page_introuvable()` affiche cette page avec le code 404 et `page_erreur()` fait les pages 403 et 410 (lien expire), jamais de trace ou de SQL. Un pret d'un autre etudiant repond 404 aussi (pas 403) pour pas dire qu'il existe.
- **Validation** : toujours cote serveur (le html `required` et le js c'est en plus, pour le confort). Les erreurs sont rangees par champ et affichees sous le champ avec `aria-invalid` / `aria-describedby`, la saisie est gardee. Jeton CSRF sur tout les POST, et un jeton a usage unique par formulaire pour qu'un double clic cree pas deux prets.
- **Fusion du 08/12** : 8 conflits (schema, seed, init, index.php, app.js, .htaccess, .gitignore, db.php) resolus en gardant les deux codes. Une seule connexion (`Flight::db()` = `db()`), une seule session, un seul layout, e() et flash() communs dans `app/helpers.php`. Detail dans `docs/journal.md`.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [ ] | … | ETU 1 (prevu) |
| Connexion avec mot de passe haché | [ ] | … | ETU 1 (a faire). ETU 2 a fait la limite de tentatives, le mot de passe oublie et la verification d'email, prets a etre appeles par sa page (mode d'emploi en haut de `app/routes/auth.php`) |
| Déconnexion | [ ] | … | ETU 1 (a faire) |
| Protection des pages selon le rôle | [x] | 07/12/2026 | ETU 2 (`exiger_connexion()`, menu selon le role) |
| Contrôle des droits sur chaque route | [x] | 07/12/2026 | ETU 2 (`exiger_droit()` + `peut()` dans `app/autorisation.php`, tableau route / role dans `docs/journal.md`) |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

- Connecte comme Hery (etudiant), on ouvre `/emprunts/2` (pret de Lalaina) -> **403**, et la page contient ni le nom de Lalaina ni le titre du livre. Depuis le 08/12 le detail d'un pret est une page du bibliothecaire (celle de Mendrika), l'etudiant voit ses prets dans "Mes emprunts" et seulement les siens.
- Toutes les pages protegees ouvertes sans etre connecte -> redirection vers `/connexion`, et l'adresse demandee est gardee en session pour y revenir apres la connexion (le retour lui meme sera fait par la connexion de Mendrika).
- Chaque role essaie les pages au dessus de son niveau (etudiant sur `/emprunts`, gestionnaire sur `/journal` ou `/livres/2/supprimer`...) -> **403** a chaque fois, meme en tapant l'adresse ou en envoyant le formulaire POST directement.
- Un champ `role=administrateur` ajoute dans la requete des parametres -> ignore, le role en base change pas.
- Limite de tentatives : apres 5 echecs, `minutes_blocage()` bloque ce compte depuis cette ip pendant 15 minutes (et 20 essais max par adresse ip tout comptes confondus). Teste en appelant les fonctions directement, la page de connexion de Mendrika devra les appeler.
- Ces tests sont automatiques (`tests/test_01_auth.php`, `tests/test_02_autorisation.php`) et passent, sauf 3 marques « attente » qui ont besoin de la page de connexion.

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

Pas encore de maquettes dans le depot : on a code directement a partir du plan du site (`docs/plan-du-site.md`). A rajouter (photos des croquis papier ou captures) dans `docs/`.

**Décisions de design prises (couleurs, polices, composants) :**

- **Couleurs** : un bleu fonce `#1d4e89` pour les liens et boutons, fond gris tres clair, texte presque noir. Vert / rouge / orange seulement pour les etats (succes, erreur, retard), et jamais tout seuls : toujours un mot ecrit ("Succès :", "Erreur :", "En retard").
- **Police** : celle du systeme (`system-ui`, Segoe UI, Roboto), rien a telecharger, la page s'affiche tout de suite.
- **Composants communs** (`app/views/partials/`) : message (`flash.php`, celui de Mendrika), etat vide (une phrase + un lien pour la suite), pagination, page de confirmation pour les actions dangereuses (bouton rouge avec le nom de ce qu'on supprime).
- **Graphiques du tableau de bord** en SVG fait cote serveur, sans librairie js : courbe pour l'evolution dans le temps, barres horizontales pour comparer les categories. Palette bleu `#257de0` / orange `#f47230` verifiee pour le daltonisme, legende + nom au bout de chaque courbe, et un tableau des chiffres sous chaque graphique.
- **Retour apres action** : boutons desactives avec "Envoi en cours..." pendant l'envoi, indicateur de chargement si la page met plus de 0,4 s, et message "le serveur ne repond pas" + Reessayer si il est coupe.

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

La liste des adherents (clients) de Mendrika est dans `dev` depuis la fusion du 08/12 (menu "Adherents" pour le bibliothecaire et l'admin).

Historique : une branche par fonctionnalite au format `feature/...` comme celles de Mendrika (`feature/mdp-oublie-tentatives`, `feature/tableau-de-bord`, `feature/retour-utilisateur`...), chaque branche = un commit qui commence par ce qui a ete fait ("Ajout de ...", "Modification de ..."), fusionnee dans `dev` avec `--no-ff` pour qu'on voit bien les besoins dans `git log --graph`.

**Adresse du dernier commit :** https://github.com/arontsoaMendrika/Biblio/commit/5ca5dacf11b4677d3b5963b474915012238f5c98 (fusion des prets de Mendrika, dernier commit de code sur `dev`). Avant : https://github.com/arontsoaMendrika/Biblio/commit/66827ea146c4560b9793b4f0b00e8dbf67cdf7ca (retrait des taches de Mendrika faites en version simple). Avant : https://github.com/arontsoaMendrika/Biblio/commit/2753cf924e0fb3efca604e7a95477bcee4419b6f (fusion du travail de Mendrika et de Mandresy).

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 07/12/2026 | (a remplir) | Organisation, depot GitHub, FlightPHP installe, cadrage + choix techniques + droits par role, modele de donnees, `schema.sql` / `seed.sql` / `init.php` (Mendrika). Liste paginee, detail et 404 des adherents sur `feature/adherents-crud` (Mendrika) | Fusionner la branche adherents dans `dev` | Erreur `FOREIGN KEY constraint failed` dans le seed (corrigee), structure du code differente entre nos deux branches |
| 07/12/2026 | (a remplir) | Mandresy : besoins 1 a 10 (ses parties) chacun sur sa branche : mot de passe oublie + verification d'email + limite de tentatives, droits par route et propriete des prets, menu / fil d'ariane / 404 / plan du site, recherche et filtres, fiche livre avec historique, regles du pret et du retour, suppression avec confirmation + journal, tableau de bord avec graphiques, page parametres, chargement / etats vides / messages. 82 tests automatiques qui passent | Parties de Mendrika : inscription, tri du catalogue, formulaire d'ouvrage, archivage, infos perso et mot de passe, page 500. Maquettes. Revue croisee de chaque besoin | xdebug de WAMP qui plante en ligne de commande (lance avec `php -n`), le code 419 refuse par Flight (on a mis 403) |
| 08/12/2026 | (a remplir) | Mandresy : fusion de `feature/emprunts` (Mendrika) dans `dev`, 3 conflits (routes, detail, menu.php) resolus avec la version de Mendrika, doublons de Mandresy enleves, droits ajoutes dans `EmpruntController`. Tests : 78 ok, 8 en attente | Mendrika : corriger le retour (`/rendre` -> `retour()`, bouton sur `/retour`) | - |
| 08/12/2026 | (a remplir) | Mandresy : retrait des taches de Mendrika faites avant en version simple (connexion / deconnexion, accueil, 404, liste paginee du catalogue, infos de la fiche livre, calculs du tableau de bord, composant des messages). Ses parties a lui sont gardees en fonctions + morceaux de vue a appeler depuis les pages de Mendrika. On remet l'accueil, la 404 et le flash de Mendrika. Tests : 82 ok, 7 en attente de ses pages | Mendrika : connexion, catalogue, fiche, requetes du tableau de bord (voir la ligne du journal du 08/12). Corriger la 404 qui repond 200 | Sans page de connexion on peut plus tester a la main, seulement avec les tests |
| 08/12/2026 | (a remplir) | Mendrika : passage a la structure du squelette Flight, `vendor/` retire de git, session + messages flash + csrf + BaseController, creation / modification / suppression des adherents, isbn + exemplaires + index + donnees de test (PR 1 a 6). Mandresy : fusion des deux codes dans `dev`, droits et journal sur les pages adherents, tests adaptes au nouveau seed + test d'integration (88 tests ok) | Garder une seule facon de verifier le csrf. Parties de Mendrika toujours a faire (voir ligne du dessus) | 8 conflits a la fusion, deux organisations du code differentes |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | Mendrika (ETU004081) : creation du depot et installation de Flight, modele de donnees et base SQLite (`schema.sql`, `seed.sql`, `init.php`, `docs/modele.md`), connexion PDO, structure du squelette Flight (config, controllers, models), session + flash + csrf (BaseController), crud complet des adherents (liste paginee, fiche, 404, creation, modification, suppression logique), pages des prets (liste par statut, detail, nouveau pret avec ses regles, retour), isbn / exemplaires / index et un seed plus complet, nettoyage du depot (`vendor/` hors de git). Pilote des besoins 1, 4, 6, 9 et 10 : reste a faire l'inscription, la connexion / deconnexion, l'accueil, la liste paginee et le tri du catalogue, la fiche livre (infos, exemplaires, dispo), les requetes d'agregation du tableau de bord, le formulaire d'ouvrage, l'archivage / corbeille, les infos perso et le mot de passe dans Parametres, la gestion centrale des erreurs (404 des adresses inconnues qui repond 200, page 500) |
| Membre 2 | Mandresy (ETU004342) : mot de passe oublie, verification d'email, limite de tentatives (besoin 1) ; controle des droits sur chaque route, propriete des prets, tests de refus d'acces (2) ; menu selon le role, fil d'Ariane, plan du site, test des liens morts (3) ; recherche titre/auteur/ISBN, filtres, etat vide, conservation des filtres (4) ; historique des prets et actions selon le role pour la fiche livre (5) ; validation dans le navigateur et regles du pret dans sa premiere version, remplacee par celle de Mendrika le 08/12 (6) ; suppression confirmee, desactivation d'adherent, journal des actions (7) ; affichage du tableau de bord : 3 chiffres, selecteur de periode, graphiques, alertes et raccourcis (8) ; preferences, langue, notifications, changement d'email (9) ; chargement, etats vides, messages accessibles (10). Plus les tests automatiques (`tests/`), le README, et la fusion des deux codes dans `dev` (08/12) |

---

## Bilan du binôme

**Points réussis :**
- Chaque besoin a sa branche et son commit, on voit bien qui a fait quoi dans l'historique.
- Les droits sont verifies cote serveur sur chaque route, pas juste en cachant les liens, et c'est teste automatiquement pour chaque role.
- La definition de "en retard" est a un seul endroit (`SQL_STATUT_EMPRUNT`, utilisee par la liste des prets), les requetes du tableau de bord de Mendrika devront s'en servir pour que les totaux collent.
- 82 tests qui tournent en moins de 20 secondes avec `php tests/run.php` (+ 7 en attente des pages de Mendrika), ca nous a evite plusieurs regressions quand on touchait au layout, et ca a permis de verifier la fusion des deux codes.

**Difficultés principales du projet :**
- Se coordonner sur l'organisation du code : on a commence chacun de notre cote avec une structure differente (squelette avec controllers d'un cote, fonctions + `app/routes/` de l'autre). La fusion a donne 8 conflits et des pages en double (fiche et suppression d'un adherent). On aurait du fixer la structure ensemble avant de coder.
- Certaines parties de Mandresy dependaient de parties pas encore faites par Mendrika (connexion, catalogue, fiche, calculs du tableau de bord). Mandresy les avait faites en version simple pour avancer, puis on les a enlevees le 08/12 pour que chacun fasse ses propres taches : il a fallu decouper ses parties en fonctions et morceaux de vue, et les tester sans les pages.
- Les petits details qui prennent du temps : un message qui part trop vite, un chargement qui tourne sans fin, une couleur seule pour dire "erreur", les accents dans la recherche (on a ajoute une fonction `sans_accents` a SQLite).

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :**
- Une route = une methode HTTP + une adresse. GET pour lire (on peut rafraichir, partager l'adresse), POST pour modifier, puis une redirection (303) pour qu'un F5 renvoie pas le formulaire.
- Les donnees envoyees par le navigateur sont jamais fiables : on revalide tout cote serveur, on ignore les champs pas prevus (ex : `role`), on verifie le jeton CSRF, et on echappe tout a l'affichage avec `e()`.
- Les codes HTTP ont un sens : 401/403/404/409/410/422/429, et le bon code aide pour les tests.
- Acces a la base : requetes preparees partout, une seule requete avec des jointures plutot qu'une requete par ligne (on compte les requetes par page avec l'entete `X-Nb-Requetes`), des index quand la liste devient grosse, et des transactions pour qu'un livre soit pas prete deux fois en meme temps.

**Points à reprendre avec l'enseignant :**
- Est-ce grave d'avoir deux organisations dans le meme projet (controllers pour les adherents, fonctions pour le reste) ou il faut tout passer en controllers ?
- Pour la suppression : on refuse de supprimer un livre qui a un historique de prets (on garde l'historique). Est-ce que l'archivage suffit dans ce cas ou il faut aussi une vraie suppression ?
- Les mails sont ecrits dans un fichier (`storage/mails.log`) au lieu d'etre envoyes : est-ce acceptable pour le rendu ?
