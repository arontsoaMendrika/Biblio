# Journal de projet

Une ligne par décision ou par réponse aux questions du cours.

| Date | Besoin | Qui | Décision ou réponse |
|---|---|---|---|
| 07/12/2026 | 0 | les deux | Contexte : bibliotheque universitaire, nom du projet Biblio. Mendrika pilote les besoins 1, 4, 6, 9, 10 et Mandresy les besoins 2, 3, 5, 7, 8 |
| 07/12/2026 | 0 | les deux | Pile : PHP 8 + FlightPHP + SQLite (PDO). Le code va dans `app/` (pas `src/`) parce que Mendrika a deja commencer comme ca avec `app/db.php` |
| 07/12/2026 | 0 | les deux | Branches : `dev` pour integrer, une branche `feature/...` par fonctionalite (comme celles de Mendrika), on fusionne dans `dev` avec `--no-ff` pour garder la trace. Messages de commit qui commencent par ce qu'on a fait : "Ajout ...", "Modification ...", "Correction ..." |
| 07/12/2026 | 0 | les deux | Emprunts dans le perimetre : c'est le bibliothecaire qui enregistre pret et retour, 14 jours par defaut, 3 prets max par adherent, pas de nouveau pret si un retard. Reservations reportees (voir cadrage) |
| 07/12/2026 | 5 (modele) | Mendrika | Schema SQLite : auteurs, categories, livres, adherents, utilisateurs, emprunts. Suppression logique pour les adherents (colonne `actif`), disponibilite calculee et pas stockee |
| 07/12/2026 | 3 | les deux | Question du cours : un visiteur qui tape une adresse qui existe pas voit notre page 404 (avec le menu, le fil d'ariane et un lien vers l'accueil et le catalogue), pas la page blanche de Flight |
| 07/12/2026 | 3 | Mandresy | Menu calculer cote serveur selon le role (`app/navigation.php`), le role est relu en base a chaque requete. Entree active marquee avec `aria-current="page"` |
| 07/12/2026 | 3 | Mandresy | Fil d'ariane passe a chaque page (`'ariane' => [...]`), 3 niveaux max (Accueil > liste > fiche > confirmation). Plan du site dans `docs/plan-du-site.md` |
| 07/12/2026 | 3 | Mandresy | Les adresses du menu qui sont pas encore codees ont une page "bientot" (`app/routes/provisoire.php`) pour eviter les liens morts, chaque besoin enleve sa ligne |
| 07/12/2026 | 3 | Mandresy | J'ai fait l'accueil et la 404 en version simple pour pouvoir tester le menu (c'etait a Mendrika), Mendrika peut les reprendre si besoin |
| 07/12/2026 | 1 | les deux | Question du cours : on stocke jamais un mot de passe en clair parce que si la base fuite (copie du fichier sqlite, sauvegarde...) tout les comptes sont pris, et en plus les gens reutilisent leur mot de passe ailleurs. Avec `password_hash` meme nous on peut pas le relire |
| 07/12/2026 | 1 | Mandresy | Limite : 5 echecs en 15 min pour un meme email depuis la meme ip, et 20 echecs par ip. Pas juste par email sinon quelqu'un peut bloquer le compte d'un autre expres. Table `tentatives_connexion` |
| 07/12/2026 | 1 | Mandresy | Message unique "Email ou mot de passe incorrect." et on fait un `password_verify` meme si l'email existe pas (sinon on devine au temps de reponse) |
| 07/12/2026 | 1 | Mandresy | Mot de passe oublie : meme message que le compte existe ou non, jeton aleatoire de 64 caracteres, stocke en sha256, valable 1h, une seule utilisation |
| 07/12/2026 | 1 | Mandresy | Verification email : lien 24h qui ouvre une page avec un bouton (POST) pour pas modifier la base sur un GET. Un compte pas verifie peut pas se connecter, un nouveau lien est renvoyer |
| 07/12/2026 | 1 | Mandresy | Pas de SMTP en local : les mails sont ecrits dans `storage/mails.log`. Session php qui expire apres 2h sans activite, id de session regenere a la connexion |
| 07/12/2026 | 1 | Mandresy | Tests en scripts php maison (`php tests/run.php`) : ils lancent le serveur integre sur une base de test et envoient des vraies requetes |
| 07/12/2026 | 2 | les deux | Question du cours : non, masquer un bouton suffit pas, n'importe qui peut taper l'adresse ou envoyer le formulaire avec curl. Chaque route verifie le droit cote serveur, le bouton cache c'est juste du confort |
| 07/12/2026 | 2 | Mandresy | Droits centralises dans `peut()` (app/autorisation.php), visiteur pas connecte -> redirection vers /connexion puis retour sur la page demandee, connecte sans le droit -> 403 |
| 07/12/2026 | 2 | Mandresy | Propriete : un etudiant qui change l'id d'un pret dans l'adresse a une 404 (on dit meme pas que le pret existe). Le bibliothecaire voit tout |
| 07/12/2026 | 2 | Mandresy | Les pages "bientot" du menu verifient deja le droit, sinon on risque d'oublier quand la vraie page arrive |
| 07/12/2026 | 4 | les deux | Question du cours : avec 100 000 lignes, si on charge tout la page met des secondes et le navigateur rame. Donc pagination cote serveur (LIMIT/OFFSET + un COUNT), filtres et recherche dans le WHERE, jamais dans le php ou le js |
| 07/12/2026 | 4 | Mandresy | Ajout dans `livres` : `isbn` (unique), `exemplaires`, `ajoute_le` + index sur les emprunts. Disponibilite = exemplaires - prets pas rendus, calculee dans la requete |
| 07/12/2026 | 4 | Mandresy | Recherche insensible aux accents avec une fonction sqlite `sans_accents` declaree en php. Les `%` et `_` tapes par l'utilisateur sont echapper dans le LIKE |
| 07/12/2026 | 4 | Mandresy | Filtres dans l'adresse (rafraichir ou partager garde tout) + copie en session pour le bouton retour de la fiche. Recherche en direct avec debounce 350 ms qui remplace juste la zone des resultats |
| 07/12/2026 | 5 | les deux | Question du cours : sur la fiche on affiche le livre, sa dispo, le prochain retour et les 10 derniers prets. Pas toute la liste des prets (ca grossit avec le temps), et tout est recupere en 2 requetes avec des jointures, pas une requete par pret |
| 07/12/2026 | 5 | Mandresy | Historique anonyme pour les etudiants : les colonnes de l'adherent sont meme pas dans le SELECT, comme ca pas de risque de les afficher par erreur |
| 07/12/2026 | 5 | Mandresy | PDO qui compte les requetes (`PdoCompteur` dans app/db.php) + entete `X-Nb-Requetes` en mode debug pour verifier le N+1 dans les tests |
| 07/12/2026 | 5 | Mandresy | Le fil d'ariane et le bouton retour de la fiche reprennent les filtres du catalogue gardes en session |
| 07/12/2026 | 6 | les deux | Question du cours : c'est le serveur qui valide en dernier. La validation du navigateur c'est pour aider l'utilisateur (message tout de suite) mais elle se contourne avec curl ou les outils du navigateur, donc tout est reverifier dans la route |
| 07/12/2026 | 6 | Mandresy | Regles du pret : exemplaire libre, carte active, aucun retard, 3 prets max, pas 2 fois le meme livre, retour entre demain et +30 jours (14 par defaut). Verif + insert dans une transaction BEGIN IMMEDIATE |
| 07/12/2026 | 6 | Mandresy | Double envoi : bouton desactiver en js + jeton unique par affichage du formulaire garde en session. Le 2e envoi avec le meme jeton redirige vers le pret deja cree au lieu d'en creer un autre |
| 07/12/2026 | 6 | Mandresy | Messages d'erreur sous chaque champ (`aria-invalid` + `aria-describedby`) + un resume en haut qui prend le focus. Meme rendu pour les erreurs js et serveur |
| 07/12/2026 | 7 | les deux | Question du cours, decision par type de donnee : adherent = suppression logique (`actif = 0`, reactivable, historique garde). Livre = archivage logique (Mendrika) et suppression definitive seulement si jamais prete. Emprunt = jamais supprime (c'est l'historique). Compte utilisateur = pas de suppression dans cette version |
| 07/12/2026 | 7 | Mandresy | Suppression definitive reservee a l'administrateur, page de confirmation qui nomme le livre et dit ce qui disparait, bouton Annuler qui a le focus par defaut |
| 07/12/2026 | 7 | Mandresy | Journal `journal_actions` : qui (id + email recopie), quoi (action, type, id, libelle recopie), quand. On recopie le libelle pour que la ligne reste lisible apres la suppression |
| 07/12/2026 | 7 | Mandresy | Desactivation d'un adherent refusee tant qu'il a des livres pas rendus |
| 07/12/2026 | 8 | les deux | Question du cours : les 3 chiffres que le directeur veut voir d'abord = prets en cours, prets en retard, nombre d'ouvrages (+ combien sont indisponibles). Decider avant de coder |
| 07/12/2026 | 8 | Mandresy | Une seule definition de "en cours" / "en retard" partagee entre le tableau de bord et la liste des prets, sinon les totaux se contredisent. Teste automatiquement |
| 07/12/2026 | 8 | Mandresy | Colonne `ajoute_le` sur les livres pour que le nombre d'ouvrages suive aussi la periode choisie |
| 07/12/2026 | 8 | Mandresy | Graphiques en SVG cote serveur (pas de lib js) : courbe pour l'evolution, barres pour la comparaison par categorie, palette bleu/orange verifiee avec un outil de contraste/daltonisme. Un tableau des donnees sous chaque graphique |
| 07/12/2026 | 8 | Mandresy | Pas de cache : la page prend ~10 ms avec 1000 livres et 3500 prets grace aux index sur `emprunts` |
| 07/12/2026 | 9 | les deux | Question du cours, ce qui demande de retaper le mot de passe : changer d'email, changer de mot de passe (l'ancien), et plus tard supprimer son compte. Pas besoin pour la langue, le nombre de lignes ou les notifications |
| 07/12/2026 | 9 | Mandresy | Preferences dans la table utilisateurs, pas en cookie ni en session, pour les retrouver sur un autre ordi ou apres deconnexion |
| 07/12/2026 | 9 | Mandresy | Changement d'email en 2 temps : `email_en_attente` puis confirmation par lien. Message "adresse deja utilisee" affiche seulement a un utilisateur connecte qui a retape son mot de passe (risque faible de deviner les comptes) |
| 07/12/2026 | 9 | Mandresy | Notifications envoyees par `scripts/rappels.php` (J-2 et J+1), une fois par pret car on vise un jour precis |
| 07/12/2026 | 3 | Mandresy | Toutes les pages du menu existent maintenant, les routes provisoires sont supprimees |
| 07/12/2026 | 10 | les deux | Question du cours : l'utilisateur sait qu'une action a reussi parce qu'il voit un message qui dit ce qui a ete fait (le titre du livre, la date de retour...) ET qu'il voit le resultat sur la page ou il arrive (le pret apparait dans la liste). Un "OK" tout seul ca suffit pas |
| 07/12/2026 | 10 | Mandresy | Indicateur de chargement seulement apres 0,4 s, sinon il clignote a chaque clic. Ping du serveur avant de quitter la page pour pas tomber sur un ecran blanc si il est coupe |
| 07/12/2026 | 10 | Mandresy | Messages jamais caches automatiquement (on peut les fermer avec la croix) : un message qui part apres 3 s, on a pas le temps de le lire |
| 07/12/2026 | 10 | Mandresy | Un seul composant pour les etats vides, utilise par toutes les listes, avec une phrase + un lien pour la suite |
| 07/12/2026 | 3 | Mandresy | Test automatique qui suit tout les liens du site pour chaque role (`tests/test_03_liens.php`), plus simple que de cliquer partout a chaque changement |
| 08/12/2026 | 0 | Mandresy | Branches renommees en `feature/...` pour faire comme Mendrika (`feature/adherents-crud`, `feature/schema-bdd`...) et messages de commit reecrits au meme format ("Ajout de ...", "Modification de ..."). Avant c'etait `besoin-0X-...` et `besoin-0X : ...` |
| 08/12/2026 | integration | Mandresy | Fusion avec le `dev` de Mendrika (squelette Flight + crud adherents). On garde son demarrage (`app/config/bootstrap.php`) comme point d'entree et il charge le code de Mandresy (`app/bootstrap.php` + `app/routes/`). Pas de reecriture en controllers de tout le code : ca marche, c'est teste, et on peut migrer partie par partie plus tard |
| 08/12/2026 | integration | Mandresy | Adherents : on garde les pages de Mendrika (liste, fiche, ajout, modif, suppression logique). Les pages de Mandresy qui faisaient la meme chose (fiche, desactiver/reactiver) sont enlevees. Mandresy a juste ajoute dans le controller les droits (gestionnaire, admin pour supprimer) et la ligne de journal |
| 08/12/2026 | integration | Mandresy | Une seule connexion SQLite : `Flight::db()` renvoie `db()` de `app/db.php` (compte les requetes, prend `BIBLIO_DB` pour les tests, sinon le chemin de `config.php`). Une seule session, un seul layout dans `app/views/layout.php` (le script a le nonce de la politique CSP de Mendrika) |
| 08/12/2026 | integration | Mandresy | Seed : on garde les donnees de Mendrika (25 livres, 15 adherents, 13 prets) et on rajoute les comptes de demo. Le compte pas verifie devient `fanja@univ.example` (adherent 3). Les tests ont ete adaptes a ces donnees |
| 08/12/2026 | integration | Mandresy | Tracy (require-dev) charge seulement si il est installe, et pas pendant les tests (`BIBLIO_TESTS=1`) car la barre change le html a chaque requete |
| 08/12/2026 | integration | a voir ensemble | Deux facons de verifier le csrf restent : `csrfOk()` de Mendrika (champ `csrf`, jeton a usage unique) et `verifier_csrf()` de Mandresy (champ `_csrf`, jeton de session). Meme jeton en session donc ca marche, mais ce serait mieux d'en garder une seule |
| 08/12/2026 | 1, 3, 4, 5, 8, 10 | Mandresy | On enleve les taches de Mendrika que Mandresy avait codees en version simple pour pouvoir avancer : connexion / deconnexion (et l'expiration de session), liste paginee du catalogue, infos et dispo de la fiche livre, page d'accueil, page 404, requetes d'agregation du tableau de bord, composant des messages. C'est Mendrika qui s'en occupe. On remet ce qu'il avait deja : son accueil (`/` renvoie vers `/adherents`), sa 404 (`introuvable()`) et son `partials/flash.php` |
| 08/12/2026 | 1, 4, 5, 8 | Mandresy | Ce qui est a Mandresy dans ces pages reste, sous forme de fonctions et de morceaux de vue que les pages de Mendrika appellent. Connexion : `minutes_blocage()`, `noter_echec()`, `effacer_echecs()`, `envoyer_verification_email()` (mode d'emploi en haut de `app/routes/auth.php`). Catalogue : `filtres_catalogue()`, `conditions_catalogue()`, `memoriser_filtres_catalogue()`, vues `livres/_filtres` et `livres/_vide`. Fiche : `historique_livre()`, vues `livres/_actions` et `livres/_historique`. Tableau de bord : la page appelle `indicateurs()`, `evolution()` et `prets_par_categorie()` des qu'elles existent (formes attendues en haut de `app/stats.php`), en attendant elle affiche un message, les alertes et les raccourcis |
| 08/12/2026 | 1 a 10 | Mandresy | Tests : sans page de connexion, les tests ouvrent la session directement (fichier de session + cookie, ce que la connexion de Mendrika mettra dans `$_SESSION['utilisateur_id']`). Les morceaux de Mandresy utilises par les pages pas encore faites sont testes en les appelant directement (`executer_app()` dans `tests/run.php`). Les 7 tests qui ont vraiment besoin des pages de Mendrika sont marques « attente » au lieu d'etre comptes ok : 82 ok, 0 echec, 7 en attente |
| 08/12/2026 | 3, 10 | a voir avec Mendrika | En remettant ses pages on a vu 3 choses : sa 404 repond avec le code 200 (`introuvable()` affiche la page mais la reponse part avant le `status(404)`, un `Flight::halt(404, ...)` regle ca ; les pages de Mandresy passent par `page_introuvable()` qui renvoie bien 404), son accueil renvoie tout le monde vers `/adherents` donc un etudiant a un 403 en cliquant sur Accueil, et `partials/flash.php` affiche les messages de type `info` (utilises par Mandresy, ex « Connectez-vous pour acceder a cette page. ») avec le mot « Erreur » |
| 08/12/2026 | 6, 2 | Mandresy | Fusion de la branche `feature/emprunts` de Mendrika (liste, detail, nouveau pret, retour : `EmpruntController`, `EmpruntModel`, `Validation::emprunt`). 3 conflits (`app/config/routes.php`, `app/views/emprunts/detail.php`, `app/views/partials/menu.php`) : on prend la version de Mendrika pour les trois, c'est sa partie. Les pages de prets de Mandresy qui faisaient la meme chose sont enlevees (liste, detail, formulaire avec jeton anti double envoi, retour), il reste `/mes-emprunts`. Mandresy a juste ajoute les droits dans `EmpruntController` (`exiger_droit('gerer_prets')`) |
| 08/12/2026 | 2 | Mandresy | Le detail d'un pret (`/emprunts/{id}`) devient une page du bibliothecaire : la page de Mendrika a des liens vers la liste des prets et la fiche adherent, interdits a un etudiant. Un etudiant suit ses prets dans "Mes emprunts" (seulement les siens) et a un 403 sur n'importe quel `/emprunts/{id}`, donc toujours aucune info sur le pret d'un autre |
| 08/12/2026 | 6 | a voir avec Mendrika | Le retour d'un livre marche pas dans sa version : la route `POST /emprunts/{id}/rendre` appelle `rendre()` mais la methode du controller s'appelle `retour()` (exception "Invalid callback specified" affichee avec la trace), et le bouton du detail envoie sur `/emprunts/{id}/retour` qui existe pas. Aussi : son formulaire a pas `data-valider` (validation dans le navigateur de Mandresy) ni de jeton anti double envoi cote serveur, seulement le bouton desactive par `app.js` |
| 11/12/2026 | n3p2 etape 1 | Mandresy | Suppression logique partout : colonne `supprime_le` sur `livres` et `adherents`, `NULL` = visible. Supprimer = mettre a la corbeille. **Pas de cascade** : on ne cache que la ligne, jamais ses prets, sinon les chiffres du tableau de bord bougeraient tout seuls et la restauration devrait retenir quelles lignes la cascade avait cachees. Du coup la regle de refus change : on ne refuse plus un livre deja prete une fois, seulement un livre avec un pret **en cours** |
| 11/12/2026 | n3p2 etape 1 | Mandresy | Purge de la corbeille **pas automatique** : les elements de plus de 90 jours sont signales (classe `.vieux`), l'administrateur decide. Pas de cron garanti sur la machine de la salle, et une purge automatique devrait refaire les memes controles donc ne supprimerait presque rien. Le vidage definitif refait le controle **dans** la transaction (`BEGIN IMMEDIATE`) : entre l'affichage de la page et le clic, un pret a pu etre cree |
| 11/12/2026 | n3p2 etape 1 | Mandresy | Le journal pointait vers la fiche d'un element parti a la corbeille → lien mort en 404. `journal_page()` calcule maintenant `cible_visible` et la vue ne met un lien que si la cible existe encore, sinon elle affiche « (dans la corbeille) » |
| 11/12/2026 | n3p2 etape 2 | Mandresy | Alertes du tableau de bord calculees chacune en **une** requete, total compris (`COUNT(*) OVER ()`), et le filtre de la liste reutilise la meme condition : le nombre de l'alerte ne peut pas se separer de celui de la liste qu'elle ouvre. Seuil de stock bas general a 0 exemplaire + un seuil par ouvrage (`livres.seuil_alerte`) : avec un seuil general a 1 on alertait sur 21 ouvrages sur 25, parce que presque tous n'ont qu'un exemplaire. Pictogramme **et** texte, jamais la couleur seule (WCAG 1.4.1) |
| 11/12/2026 | n3p2 etape 3 | Mandresy | Les preferences sortent de `utilisateurs` et vont dans `preferences_utilisateur` (une ligne par compte, `utilisateur_id` en cle primaire, ecrite en `INSERT ... ON CONFLICT DO UPDATE`). `utilisateurs` ne garde que ce qui sert a se connecter et aux droits : la requete des preferences ne touche plus la table des comptes, donc on ne peut pas approcher du role en trafiquant le formulaire. Un compte **sans** ligne marche, avec les valeurs par defaut (`LEFT JOIN` + `COALESCE`) |
| 11/12/2026 | n3p2 etape 3 | Mandresy | Textes traduits : un fichier par langue dans `app/langues/`, **cle = le texte francais**. Un libelle oublie retombe sur du francais lisible au lieu d'afficher un code comme `menu.trash`. `app/langue.php` ne contient plus que le mecanisme |
| 11/12/2026 | n3p2 etape 4 | Mandresy | Etat du reseau : `navigator.onLine` **et** une route `GET /ping` qui repond 204. MDN previent lui meme que `navigator.onLine` dit seulement si la machine a une connexion : avec un wifi branche mais sans internet il repond « en ligne » |
| 11/12/2026 | n3p2 etape 4 | Mandresy | Anti doublon : cle tiree au hasard par formulaire (champ cache `_envoi`) + table `envois_formulaire` qui garde la cle et l'adresse de redirection. Verifiee **avant** le jeton csrf : le csrf de Mendrika est a usage unique, donc le verifier d'abord ferait echouer un nouvel essai legitime en 403 « formulaire expire », sans dire a l'utilisateur si son pret est enregistre |
| 11/12/2026 | n3p2 etape 4 | Mandresy | Bug trouve par le test navigateur : apres un envoi reussi en `fetch`, on faisait `window.location.href = rep.url`, mais `fetch` suit les redirections **lui meme**, donc il avait deja consomme le message flash (`flash_lire()` l'efface) et « Pret enregistre » n'apparaissait jamais. Corrige : on lit le html de la reponse et on l'ecrit dans la page, sans deuxieme requete |
| 11/12/2026 | n3p2 etape 5 | Mandresy | Les droits sur les 38 routes deviennent un **test** (`tests/test_15_droits_routes.php`) et pas une case cochee : une case se perime au prochain ajout de route. Le dernier test relit les routes dans le code et echoue si une route n'est pas dans la liste (il nous a signale 4 routes oubliees). On verifie aussi qu'un bouton cache n'est pas une protection : adresse tapee a la main → 403 quand meme |
| 11/12/2026 | n3p2 etape 5 | Mandresy | Deux choses ne peuvent pas etre testees en curl, faute de navigateur et donc de JavaScript : la coupure de reseau et la mise en page sur telephone. Elles ont leurs scripts dans `tests/navigateur/`, qui pilotent Chrome par son protocole DevTools, **sans rien a installer** (`WebSocket` et `fetch` sont dans node). `npm install puppeteer-core` ne passait pas, pas de reseau sur la machine |
| 11/12/2026 | n3p2 etape 6 | Mandresy | Le scenario de demonstration devient un test (`tests/test_16_demo_niveau3.php`) : les 8 etapes **a la suite sur la meme base**, pas une base remise a zero entre chaque, parce que c'est comme ca le jour de la demo et que c'est la qu'on voit si une etape casse la suivante |
| 11/12/2026 | 6 | Mandresy | Le retour d'un livre marche : plus de route `POST /emprunts/{id}/rendre`, c'est `POST /emprunts/{id}/retour` qui est branchee sur `EmpruntController::retour()`. Le test qui etait « en attente » pour cette raison est devenu un vrai test |
| 11/12/2026 | n3p2 | Mandresy | Fin de la partie 2 : `feature/jalon-niveau3` fusionnee dans `dev`, puis `dev` dans `main`. Une branche par etape, fusionnee avec `--no-ff`, et un commit par reponse du suivi d'avancement (le code et la reponse ensemble, pas un gros commit « doc » a la fin) |
<!-- nouvelles lignes au dessus -->

## Tableau route / role autorise (besoin 2)

V = visiteur, U = utilisateur (etudiant), G = gestionnaire, A = administrateur. "propre" = seulement ses propres donnees. Toutes les routes POST demandent aussi le jeton csrf.

| Methode | Route | V | U | G | A | Verifie par |
|---|---|---|---|---|---|---|
| GET | `/` (Mendrika) | oui | oui | oui | oui | - (renvoie vers `/adherents` pour l'instant) |
| GET/POST | `/connexion` (Mendrika, a faire) | oui | (redirige) | (redirige) | (redirige) | - |
| POST | `/deconnexion` (Mendrika, a faire) | - | oui | oui | oui | csrf |
| GET/POST | `/mot-de-passe-oublie`, `/reinitialiser/{jeton}` | oui | oui | oui | oui | jeton valide |
| GET/POST | `/verifier-email/{jeton}` | oui | oui | oui | oui | jeton valide |
| GET | `/livres`, `/livres/{id}` (Mendrika, a faire) | oui | oui | oui | oui | - |
| GET | `/mes-emprunts` | non | propre | oui | oui | `exiger_droit('voir_ses_emprunts')` |
| GET | `/emprunts`, `/emprunts/nouveau`, `/emprunts/{id}` (Mendrika) | non | non | oui | oui | `exiger_droit('gerer_prets')` dans `EmpruntController` |
| POST | `/emprunts`, `/emprunts/{id}/retour` (Mendrika) | non | non | oui | oui | `exiger_droit('gerer_prets')` dans `EmpruntController` |
| GET | `/adherents`, `/adherents/{id}` (Mendrika) | non | non | oui | oui | `exiger_droit('voir_adherents')` dans `AdherentController` |
| GET/POST | `/adherents/nouveau`, `POST /adherents`, `/adherents/{id}/modifier` (Mendrika) | non | non | oui | oui | `exiger_droit('gerer_adherents')` |
| GET/POST | `/adherents/{id}/supprimer` (Mendrika) | non | non | non | oui | `exiger_droit('desactiver_adherent')` + bouton cache pour les autres |
| GET/POST | `/livres/{id}/supprimer` (= mise a la corbeille) | non | non | non | oui | `exiger_droit('supprimer_livre')` |
| GET | `/tableau-de-bord` | non | non | oui | oui | `exiger_droit('voir_tableau_de_bord')` |
| GET | `/journal` | non | non | non | oui | `exiger_droit('voir_journal')` |
| GET/POST | `/parametres`, `/parametres/*` | non | propre | propre | propre | `exiger_connexion()`, on modifie que son propre compte |
| GET | `/corbeille` | non | non | oui | oui | `exiger_droit('voir_corbeille')` |
| POST | `/corbeille/{type}/{id}/restaurer` | non | non | oui | oui | `exiger_droit('restaurer')` + csrf |
| GET/POST | `/corbeille/{type}/{id}/supprimer` (vidage definitif) | non | non | non | oui | `exiger_droit('purger_corbeille')` + bouton cache pour les autres + controle refait dans la transaction |
| GET | `/ping` | oui | oui | oui | oui | - (repond 204, sert a savoir si le serveur repond) |

Les 38 routes sont listees avec leur role minimum dans `tests/test_15_droits_routes.php`, et le
dernier test du fichier echoue si une route du code n'y est pas : ce tableau ne peut plus se
perimer en silence.

## Tableau action / retour affiche (besoin 10)

Pour chaque action : ce que l'utilisateur voit si ca marche, et si ca marche pas. Les messages passent par le composant de Mendrika (`partials/flash.php`) qui ecrit un mot ("Succès :", "Erreur :") et pas que la couleur. Les lignes (Mendrika) sont a remplir par lui quand ses pages seront faites.

| Action | Si ca marche | Si ca marche pas |
|---|---|---|
| Se connecter (Mendrika) | Redirection vers la page demandee (`$_SESSION['apres_connexion']`) | Trop d'essais : `minutes_blocage()` de Mandresy donne le nombre de minutes a afficher (429). Compte pas verifie : `envoyer_verification_email()` renvoie un lien |
| Se deconnecter (Mendrika) | a remplir par Mendrika | - |
| Page protegee sans etre connecte | - | Page connexion + "Connectez-vous pour acceder a cette page.", puis retour sur la page voulue |
| Page interdite pour le role | - | Page "Acces refuse" (403) avec lien vers l'accueil |
| Mot de passe oublie | Meme message dans tous les cas "Si un compte existe avec l'adresse..." | Champ vide ou mal ecrit : erreur sous le champ (422) |
| Nouveau mot de passe | Page connexion + "Votre mot de passe a ete change." | Lien expire ou deja utilise : page "Lien expire" (410). Mot de passe trop court / pas identique : erreur sous le champ |
| Confirmer son email | "Merci, votre adresse email est confirmee." | Lien expire : page "Lien expire" (410) |
| Rechercher / filtrer le catalogue (page de Mendrika) | Resultats mis a jour (sans recharger si sa page gere `?partiel=1`) | Aucun resultat : etat vide `livres/_vide` avec des liens (enlever le filtre dispo, toutes les categories, tout le catalogue). Serveur lent (> 8 s) ou coupe : "Erreur : le serveur met trop de temps a repondre." + Reessayer |
| Enregistrer un pret (Mendrika) | Page du pret cree + "Pret enregistre : « titre » pour Prenom Nom, a rendre le ..." | Erreurs sous chaque champ (livre pas dispo, adherent desactive, 3 prets deja, date...). Double clic : "Ce pret a deja ete enregistre." Formulaire perime : "Le formulaire a expire..." (409) |
| Enregistrer un retour (Mendrika, marche pas encore) | Retour sur la page d'avant + "Retour enregistre pour « titre », dans les temps." ou "avec N jours de retard." | Deja rendu : "Ce livre a deja ete rendu le ..., rien n'a ete change." |
| Supprimer un livre | Catalogue + "Le livre « titre » a ete supprime definitivement." + ligne dans le journal | Refus avec la raison (pret en cours, historique a garder) |
| Creer un adherent (Mendrika) | Fiche du nouvel adherent + "Adhérent créé avec succès." | Erreurs sous chaque champ + resume en haut (422), saisie gardee |
| Modifier un adherent (Mendrika) | Fiche + "Adhérent modifié avec succès." | Erreurs sous chaque champ (422) |
| Supprimer un adherent (Mendrika, logique) | Liste + "Adhérent supprimé. Son historique d'emprunts est conservé." + ligne dans le journal | Livres pas rendus : la page de confirmation le dit, et si on force : "Suppression impossible : cet adhérent a encore des livres à rendre." |
| Changer la periode du tableau de bord | Chiffres et graphiques recalcules, periode ecrite en toutes lettres | Dates invalides : "Erreur : ..." et retour a 30 jours |
| Enregistrer ses preferences | "Preferences enregistrees." + page dans la nouvelle langue | Valeur pas autorisee : erreur sous le champ (422) |
| Enregistrer ses notifications | "Notifications enregistrees." | - |
| Changer son email | "Un lien de confirmation a ete envoye a ..." | Mauvais mot de passe, adresse invalide ou deja prise : erreur sous le champ (422) |
| Envoyer un formulaire (tous) | Bouton desactive + "Envoi en cours..." | Formulaire CSRF perime : page "Formulaire expire" (403) |
| Cliquer quand le serveur est coupe | - | Indicateur de chargement puis "Le serveur ne repond pas" + Reessayer / Annuler, la page reste utilisable |
| Perdre le reseau | - | Bandeau "Vous etes hors ligne" en haut, il part quand le reseau revient |
| Mettre un livre ou un adherent a la corbeille | Liste + "... a ete mis a la corbeille." + ligne dans le journal | Pret en cours : la page de confirmation le dit, et si on force : "Suppression refusee : ..." |
| Restaurer depuis la corbeille | Corbeille + "... a ete restaure." + ligne dans le journal | Deja restaure entre temps : "Cet element n'est plus dans la corbeille." |
| Vider definitivement (admin) | Corbeille + "... a ete supprime definitivement." + ligne dans le journal | Lignes liees : "Vidage impossible : ..." ecrit dans la page, et le bouton n'est pas la pour un gestionnaire (403 si l'adresse est tapee) |
| Voir le tableau de bord avec des alertes | Bandeau avec un pictogramme **et** le texte "Alerte : N ...", la regle en clair, et un lien vers la liste filtree | Aucune alerte : pas de bandeau du tout |
| Changer sa langue | "Preferences enregistrees." + la page dans la nouvelle langue, gardee a la reconnexion | Langue pas connue : erreur sous le champ (422) |
| Envoyer un formulaire avec le reseau coupe | - | La page ne bouge pas (la saisie reste), bandeau "Envoi impossible : ..." + bouton Reessayer |
| Reessayer un envoi qui etait deja arrive | Le resultat du premier envoi, avec "C'etait deja enregistre : votre premier envoi est bien arrive, malgre la coupure. Rien n'a ete fait en double." | - |
| Adresse qui existe pas (Mendrika) | - | Page 404 "Page introuvable" de Mendrika (code 200 pour l'instant, voir le journal) |

A rajouter par Mendrika quand ce sera fait : inscription, ajout/modif d'ouvrage, archivage, infos perso et mot de passe, page 500.

## Derniere question du cours (etape 11)

> Quel besoin est le plus souvent oublie ? Quel piege avez-vous deja rencontre dans vos projets ?

**Mandresy :** le besoin que j'oubliais le plus c'est le retour utilisateur (besoin 10). Dans mes anciens projets je faisais le formulaire, la requete, et c'est tout : pas de message apres l'enregistrement, pas de phrase quand la liste est vide, juste un tableau avec les entetes et rien dessous. On croit que c'est un detail mais l'utilisateur sait pas si ca a marche et il reclique. Le piege que j'ai rencontre ici c'est le chargement sans fin : la premiere version de la recherche en direct attendait la reponse du serveur sans limite quand il etait lent, et si il etait coupe on tombait sur la page d'erreur du navigateur. Maintenant il y a un delai maximum puis un message et un bouton Reessayer, pareil pour les changements de page. Un autre piege qu'on a vu venir de justesse : avoir deux facons de calculer "en retard" (dans la liste des prets et dans le tableau de bord) qui donnent pas les meme totaux. La definition est a un seul endroit (`SQL_STATUT_EMPRUNT`) et un test comparera les deux quand les requetes du tableau de bord de Mendrika seront la (il est en « attente » pour l'instant).

**Mendrika :** (a ecrire)
