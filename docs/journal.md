# Journal de projet

Une ligne par décision ou par réponse aux questions du cours.

| Date | Besoin | Qui | Décision ou réponse |
|---|---|---|---|
| 07/12/2026 | 0 | les deux | Contexte : bibliotheque universitaire, nom du projet Biblio. Mendrika pilote les besoins 1, 4, 6, 9, 10 et Mandresy les besoins 2, 3, 5, 7, 8 |
| 07/12/2026 | 0 | les deux | Pile : PHP 8 + FlightPHP + SQLite (PDO). Le code va dans `app/` (pas `src/`) parce que Mendrika a deja commencer comme ca avec `app/db.php` |
| 07/12/2026 | 0 | les deux | Branches : `dev` pour integrer, une branche `besoin-0X-...` par fonctionalite, on fusionne dans `dev` avec `--no-ff` pour garder la trace. Commits au format `besoin-0X : ...` |
| 07/12/2026 | 0 | les deux | Emprunts dans le perimetre : c'est le bibliothecaire qui enregistre pret et retour, 14 jours par defaut, 3 prets max par adherent, pas de nouveau pret si un retard. Reservations reportees (voir cadrage) |
| 07/12/2026 | 5 (modele) | Mendrika | Schema SQLite : auteurs, categories, livres, adherents, utilisateurs, emprunts. Suppression logique pour les adherents (colonne `actif`), disponibilite calculee et pas stockee |
| 07/12/2026 | 3 | les deux | Question du cours : un visiteur qui tape une adresse qui existe pas voit notre page 404 (avec le menu, le fil d'ariane et un lien vers l'accueil et le catalogue), pas la page blanche de Flight |
| 07/12/2026 | 3 | Mandresy | Menu calculer cote serveur selon le role (`app/navigation.php`), le role est relu en base a chaque requete. Entree active marquee avec `aria-current="page"` |
| 07/12/2026 | 3 | Mandresy | Fil d'ariane passe a chaque page (`'ariane' => [...]`), 3 niveaux max (Accueil > liste > fiche > confirmation). Plan du site dans `docs/plan-du-site.md` |
| 07/12/2026 | 3 | Mandresy | Les adresses du menu qui sont pas encore codees ont une page "bientot" (`app/routes/provisoire.php`) pour eviter les liens morts, chaque besoin enleve sa ligne |
| 07/12/2026 | 3 | Mandresy | J'ai fait l'accueil et la 404 en version simple pour pouvoir tester le menu (c'etait a Mendrika), elle peut les reprendre si elle veut |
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
<!-- nouvelles lignes au dessus -->

## Tableau route / role autorise (besoin 2)

V = visiteur, U = utilisateur (etudiant), G = gestionnaire, A = administrateur. "propre" = seulement ses propres donnees. Toutes les routes POST demandent aussi le jeton csrf.

| Methode | Route | V | U | G | A | Verifie par |
|---|---|---|---|---|---|---|
| GET | `/` | oui | oui | oui | oui | - |
| GET/POST | `/connexion` | oui | (redirige) | (redirige) | (redirige) | - |
| POST | `/deconnexion` | - | oui | oui | oui | csrf |
| GET/POST | `/mot-de-passe-oublie`, `/reinitialiser/{jeton}` | oui | oui | oui | oui | jeton valide |
| GET/POST | `/verifier-email/{jeton}` | oui | oui | oui | oui | jeton valide |
| GET | `/livres`, `/livres/{id}` | oui | oui | oui | oui | - |
| GET | `/mes-emprunts` | non | propre | oui | oui | `exiger_droit('voir_ses_emprunts')` |
| GET | `/emprunts/{id}` | non | propre | oui | oui | `exiger_connexion()` + test proprietaire |
| GET | `/emprunts`, `/emprunts/nouveau` | non | non | oui | oui | `exiger_droit('gerer_prets')` |
| POST | `/emprunts`, `/emprunts/{id}/retour` | non | non | oui | oui | `exiger_droit('gerer_prets')` |
| GET | `/adherents/{id}` | non | non | oui | oui | `exiger_droit('voir_adherents')` |
| GET/POST | `/adherents/{id}/desactiver`, `POST /adherents/{id}/reactiver` | non | non | non | oui | `exiger_droit('desactiver_adherent')` |
| GET/POST | `/livres/{id}/supprimer` | non | non | non | oui | `exiger_droit('supprimer_livre')` |
| GET | `/tableau-de-bord` | non | non | oui | oui | `exiger_droit('voir_tableau_de_bord')` |
| GET | `/journal` | non | non | non | oui | `exiger_droit('voir_journal')` |
| GET/POST | `/parametres`, `/parametres/*` | non | propre | propre | propre | `exiger_connexion()`, on modifie que son propre compte |
