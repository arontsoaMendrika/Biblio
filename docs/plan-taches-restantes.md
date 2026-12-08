# Biblio — tâches restantes et répartition du binôme

**Mise à jour :** 7 décembre 2026
**Projet :** application web de gestion d'une bibliothèque universitaire avec FlightPHP, PHP et SQLite.

**Mise à jour de comparaison :** les 12 fiches d'étape fournies ne comportent actuellement aucune case `[x]`. Les statuts « déjà présent » ci-dessous proviennent donc du code du dépôt et du fichier d'avancement, pas d'une tâche cochée dans ces fiches.

## 1. État de départ vérifié

Le dépôt contient déjà le squelette FlightPHP, la connexion PDO/SQLite, les scripts SQL, le modèle Mermaid, une mise en page et les écrans de liste/détail des adhérents. Les routes actuelles comprennent aussi une page 404 et une pagination, mais la taille de page est réglée à `1` dans `public/index.php`.

| Domaine | État observé | Reste principal |
|---|---|---|
| Environnement et FlightPHP | Présents selon le suivi d'avancement | Garder les instructions d'installation à jour |
| Modèle et base SQLite | `schema.sql`, `seed.sql`, `init.php` et PDO présents | Compléter les champs du catalogue, valider la cohérence du modèle et tester la recréation de la base |
| Adhérents | Liste paginée, détail, échappement HTML et 404 présents | Créer, modifier, supprimer avec confirmation; améliorer la liste |
| Authentification et rôles | Tables prévues, aucune route/fonction d'authentification observée | Inscription, connexion, déconnexion, sessions et contrôle des droits |
| Livres et emprunts | Tables prévues, aucune interface métier observée | Catalogue, disponibilité, emprunt et retour |
| Besoins d'interface | Layout simple et état vide de la liste présents | Navigation par rôle, formulaires, retours d'action et états des écrans |
| Livrables | `docs/modele.md` présent | README, maquettes, note de recherche complète et démonstration vérifiée |

**À corriger dans le suivi d'avancement :** l'étape 5 est marquée « À faire » dans la vue d'ensemble alors que ses cases sont cochées; l'étape 6 est aussi « À faire » alors que liste/détail/404 sont déjà codés. Mettre les statuts en accord avec ce qui est réellement testé. Ne marquer une tâche terminée qu'après vérification.

## 2. Périmètre métier et besoins fondamentaux

Le cahier des charges est général; le projet l'adapte au contexte d'une bibliothèque :

| Cahier des charges générique | Adaptation Biblio |
|---|---|
| `Customer` / client | `adherent` |
| `Product` / produit | `livre` (avec auteur, catégorie et nombre d'exemplaires) |
| `Order` / commande | Opération d'emprunt |
| `OrderLine` / ligne de commande | Livre emprunté dans une opération |
| `User` | Compte de connexion, éventuellement associé à un adhérent |

Le modèle actuel possède `emprunts(adherent_id, livre_id, ...)`, donc un emprunt représente actuellement un livre. **Décision à prendre ensemble avant d'étendre le schéma :** conserver ce modèle simple, ou séparer l'opération d'emprunt (`emprunts`) de ses livres (`lignes_emprunt`) si un adhérent peut emprunter plusieurs livres dans une même opération. Documenter le choix et ses conséquences dans `docs/modele.md`.

Les dix besoins du PDF doivent guider chaque écran et chaque route, pas devenir dix modules indépendants :

1. **Authentification** — inscription, connexion et déconnexion; mots de passe hachés; sessions protégées. Le cahier mentionne aussi la réinitialisation du mot de passe, alors que son niveau 3 la classe avancée : la conserver dans la liste des besoins et confirmer avec le professeur si elle est exigée pour la démo ou reportée.
2. **Autorisation** — visiteur non connecté, utilisateur, gestionnaire et administrateur. Vérifier les droits côté serveur sur chaque route et action; le rôle ne doit jamais être choisi ou modifié par le formulaire public.
3. **Navigation** — une route par écran, menu cohérent avec le rôle, retour vers la liste et vraie réponse 404.
4. **Listes** — adhérents, livres et emprunts avec pagination, tri, recherche et filtres adaptés; conserver ces critères dans l'URL pour les retours/rafraîchissements.
5. **Détails** — fiche d'un adhérent, d'un livre ou d'un emprunt avec données liées pertinentes; gérer les identifiants absents et éviter les requêtes répétées inutiles.
6. **Formulaires** — création et modification avec validation côté serveur, erreurs compréhensibles, valeurs saisies conservées et protection contre les doubles soumissions.
7. **Suppression** — confirmation et contrôle de droits. Garder l'historique des adhérents/emprunts; privilégier la désactivation logique d'un adhérent déjà référencée plutôt qu'une suppression physique qui casse l'historique.
8. **Tableau de bord** — quelques indicateurs utiles à la bibliothèque (par exemple emprunts en cours, retards et livres disponibles) et un graphique lisible; définir les calculs avec les mêmes règles que les listes.
9. **Profil et paramètres** — consulter/modifier son profil et changer son mot de passe après vérification de l'ancien; seul l'administrateur gère les rôles.
10. **Retour utilisateur** — succès, erreur non technique, liste vide et indication d'attente si nécessaire; chaque action doit donner un résultat visible.

## 3. Modifications de structure recommandées

Rester sur une architecture FlightPHP légère : le squelette `exemplaire.zip` contient beaucoup de dossiers de démonstration et d'outils qui ne sont pas nécessaires à cette application. Ne pas recopier `vendor/`, `.git/`, les fichiers de configuration d'exemple ou la base SQLite depuis les ZIP.

Faire évoluer progressivement le dépôt vers cette organisation (sans créer tous les fichiers d'un coup) :

```text
Biblio/
├── public/
│   ├── index.php                 # point d'entrée HTTP, bootstrap minimal
│   └── assets/                   # CSS/JS/images réellement utilisés
├── app/
│   ├── db.php                    # connexion PDO existante
│   ├── helpers.php               # échappement et helpers partagés
│   ├── middleware/               # session, authentification, autorisation
│   ├── routes/                   # routes Flight regroupées par fonctionnalité
│   ├── controllers/              # traitement des requêtes HTTP
│   ├── repositories/             # requêtes PDO et accès aux données
│   └── views/
│       ├── adherents/
│       ├── livres/
│       ├── emprunts/
│       ├── auth/
│       ├── dashboard/
│       └── profil/
├── database/
│   ├── schema.sql
│   ├── seed.sql
│   └── init.php
├── docs/
│   ├── modele.md
│   ├── recherche.md
│   └── maquettes/                # exports ou liens vers les maquettes
├── .env.example                  # noms des paramètres, aucune valeur secrète
├── .gitignore
├── composer.json
├── composer.lock
└── README.md
```

### Changements concrets à faire

- Déplacer progressivement les closures de routes de `public/index.php` vers `app/routes/`; garder `public/index.php` comme point d'entrée plutôt que d'y laisser toute la logique applicative.
- Séparer les routes, le traitement HTTP et les requêtes SQL. Déplacer les fonctions de données actuelles de `app/adherents.php` vers un dépôt adhérents lorsqu'on ajoute les formulaires; éviter une refonte générale avant le besoin.
- Ajouter les modules seulement quand leur fonctionnalité commence : authentification, adhérents, catalogue (auteurs/catégories/livres), emprunts, tableau de bord et profil.
- Étendre `livres` avec les champs nécessaires à la gestion réelle du fonds (au minimum ISBN facultatif/unique si retenu et nombre d'exemplaires avec contrainte non négative). Le `schema.sql` actuel ne contient ni ISBN ni exemplaires, alors que le guide de mise en place les prévoit. Adapter aussi `seed.sql`, `docs/modele.md` et les calculs de disponibilité.
- Confirmer que `database/init.php` recrée la base attendue par `app/db.php`; éviter de confondre `database.sqlite` à la racine avec `database/database.sqlite`. La base locale doit être recréable depuis les scripts, et non être la source de vérité.
- `vendor/` est déjà suivi par Git même si `.gitignore` contient `vendor/`. Dans une tâche dédiée, cesser de le suivre sans effacer les fichiers locaux (`git rm -r --cached vendor`), conserver `composer.lock`, puis vérifier qu'une installation par Composer fonctionne.
- Garder les secrets hors du dépôt; `.env.example` ne contient que des noms/valeurs fictives. Ne pas introduire de secret JWT : une session PHP est suffisante pour l'application rendue en pages Flight.

## 4. Ordre de réalisation et critères de fin

### Priorité 0 — clarifier et stabiliser le socle

- [ ] **P0.1** Valider ensemble la matrice des droits des quatre profils et l'adaptation commande/ligne → emprunt/livre emprunté.
- [ ] **P0.2** Résoudre le statut des étapes 5–6 dans `Flightphp-Avancement-20260712.md`; vérifier les versions des scripts et le chemin de la base avant toute évolution.
- [ ] **P0.3** Mettre à jour `schema.sql`, `seed.sql` et le schéma Mermaid pour les champs/catalogue et la règle d'emprunt décidée; vérifier clés étrangères, unicités, contraintes et suppression logique.
- [ ] **P0.4** Créer une base neuve à partir de `database/init.php` et vérifier qu'elle contient les données de démonstration attendues.
- [ ] **P0.5** Retirer `vendor/` de l'index Git sans supprimer la copie locale; vérifier `.gitignore` et `composer install`.

**Critère de passage :** le modèle correspond au métier de bibliothèque, les scripts sont la source de vérité et l'application se lance sur une base recréée.

### Priorité 1 — niveau 1 du cahier des charges (socle obligatoire)

- [ ] **P1.1** Terminer les adhérents : création, modification et désactivation/suppression avec confirmation, validation serveur, unicité des coordonnées et messages d'erreur/succès.
- [ ] **P1.2** Construire inscription, connexion, déconnexion et sessions; hacher/vérifier les mots de passe avec les fonctions PHP appropriées; régénérer l'identifiant de session à la connexion.
- [ ] **P1.3** Appliquer les droits côté serveur aux pages et actions; tests avec visiteur/utilisateur/gestionnaire/administrateur, y compris accès direct à une URL interdite.
- [ ] **P1.4** Compléter la navigation : accueil pertinent, menu par rôle, fil d'Ariane, plan du site et vérification des liens. Les routes de base et une page 404 existent déjà; vérifier et tester leur code HTTP.
- [ ] **P1.5** Ajouter les écrans de formulaire, erreurs de validation, état vide et retours après chaque action.
- [ ] **P1.6** Écrire des tests manuels reproductibles pour inscription/connexion, CRUD adhérent, droits, identifiant absent, suppression confirmée et base réinitialisée.

**Critère de passage :** la démonstration peut s'inscrire/se connecter, créer et gérer un adhérent, refuser une action interdite et expliquer le résultat à l'utilisateur.

### Priorité 2 — niveau 2, application métier complète

- [ ] **P2.1** Gérer auteurs, catégories et livres (liste, détail, création, modification, validation et règles de disponibilité).
- [ ] **P2.2** Gérer les emprunts et retours en respectant les clés étrangères, le stock disponible et le modèle retenu.
- [ ] **P2.3** Ajouter recherche, filtres, tri et pagination côté serveur sur les listes pertinentes; garder les critères dans les liens.
- [ ] **P2.4** Créer un tableau de bord avec quelques indicateurs documentés, période/source des chiffres et données cohérentes avec les listes.
- [ ] **P2.5** Ajouter le profil et le changement de mot de passe avec vérification de l'ancien mot de passe; empêcher la modification du rôle par l'utilisateur.
- [ ] **P2.6** Vérifier les détails liés, les états vides/erreurs et l'absence de fuite de données personnelles ou de mots de passe.

**Critère de passage :** le scénario complet de démonstration du cahier des charges fonctionne : créer une commande (emprunt), filtrer une liste, tenter une action interdite, supprimer avec confirmation et consulter le tableau de bord.

### Priorité 3 — niveau 3 et livrables

- [ ] **P3.1** Réinitialisation du mot de passe par e-mail, si le temps et la décision du professeur le permettent; protéger le mécanisme par jeton à durée limitée et ne pas révéler si l'adresse est inscrite.
- [ ] **P3.2** Ajouter, selon le temps, l'historique, une corbeille/restauration et un journal des actions (`AuditLog`).
- [ ] **P3.3** Produire les maquettes principales et noter les décisions d'accessibilité/design avec leurs sources.
- [ ] **P3.4** Compléter `docs/recherche.md` : répondre à chaque piste du cahier en 3–5 lignes, avec au moins une source réellement consultée; justifier les choix d'outils et les valeurs chiffrées.
- [ ] **P3.5** Rédiger `README.md` (prérequis, installation, initialisation SQLite, démarrage, comptes de démo, fonctionnalités et limites).
- [ ] **P3.6** Répéter la démonstration à deux; chacun doit pouvoir expliquer l'ensemble, les choix et les limites ouvertes.

## 5. Répartition proposée

Les noms et numéros ETU ci-dessous reprennent le fichier d'avancement. Les deux membres participent à la recherche, à la conception, à la revue et à la démonstration; la répartition ne dispense pas de comprendre le reste du projet.

### Membre 1 — RAKOTONDRATSIMA Mendrika Arontsoa (ETU004081)

- [ ] Piloter l'authentification : inscription, connexion/déconnexion, hachage et sécurisation de session. Coordonner avec Mandresy les tests de mot de passe oublié, vérification e-mail et limitation des tentatives.
- [ ] Piloter la liste du catalogue : requête paginée, tri et affichage; prendre en charge avec Mandresy la recherche, les filtres et la conservation des critères.
- [ ] Piloter les formulaires de création/modification des ouvrages et leur validation serveur; coordonner les règles métier des prêts.
- [ ] Piloter profil et paramètres : informations personnelles, changement de mot de passe et protection du rôle; répartir préférences, langue, notifications et changement d'e-mail avec Mandresy.
- [ ] Piloter les retours utilisateur : messages, notifications et gestion centrale des erreurs; coordonner avec Mandresy les chargements, états vides et vérifications d'accessibilité.

### Membre 2 — RANOMENJANAHARY Mandresy Ally (ETU004342)

- [ ] Piloter l'autorisation : matrice route/rôle, protections des pages/actions, propriété des prêts et tests de refus d'accès.
- [ ] Piloter la navigation : menu par rôle, routes des prêts/tableau de bord, fil d'Ariane, plan du site et vérification des liens.
- [ ] Piloter les détails des ouvrages : disponibilité et données liées; coordonner l'historique, les droits d'affichage, les identifiants absents et le nombre de requêtes.
- [ ] Piloter archivage/suppression des ouvrages : confirmation, corbeille/restauration, journal et contrôle des prêts associés.
- [ ] Piloter le tableau de bord : indicateurs prioritaires, graphiques, période, alertes et raccourcis; coordonner les agrégations avec Mendrika.

### À faire ensemble

- [ ] Valider la matrice des rôles et le modèle des emprunts avant le codage dépendant.
- [ ] Compléter `docs/00-cadrage.md`, `docs/choix-techniques.md`, `docs/journal.md` et les sources/justifications; ces fichiers sont demandés par les fiches mais ne figurent pas dans le dépôt actuellement observé.
- [ ] Répartir les tests, captures d'écran et documentation entre les besoins pilotés par chacun; chaque besoin doit avoir une revue croisée.
- [ ] Relire les Pull Requests l'un de l'autre et faire une vérification d'intégration après chaque fusion vers `dev`.
- [ ] Compléter la note de recherche, répéter le scénario de démonstration et mettre à jour le suivi d'avancement.
- [ ] Chaque membre présente au moins un module de l'autre et explique le parcours complet.

## 6. Organisation Git à conserver

Le dépôt observé possède `main`, `dev`, `feature/schema-bdd` et `feature/adherents-crud`. `feature/schema-bdd` est déjà fusionnée dans `dev`; `feature/adherents-crud` est la branche courante et son commit n'est pas encore intégré à `dev`.

```text
main                         version stable / rendu
└── dev                      intégration et validation
    ├── feature/adherents-crud
    ├── feature/schema-bdd   déjà intégrée à dev
    ├── feature/auth-roles
    ├── feature/catalogue-livres
    ├── feature/emprunts
    ├── feature/dashboard-profil
    └── feature/maquettes-docs
```

Créer chaque branche de fonctionnalité depuis `dev` à jour. Ouvrir une Pull Request vers `dev`, demander une relecture par l'autre membre, corriger les remarques, puis fusionner. Ne pas pousser directement sur `main` ou `dev`. Quand un jalon est vérifié, ouvrir une Pull Request `dev` → `main`.

```bash
git switch dev
git pull
git switch -c feature/nom-fonctionnalite
# modifications, tests et commits courts
git push -u origin feature/nom-fonctionnalite
# Pull Request vers dev, revue par le binôme, puis fusion
```

**Prochaines intégrations :**

1. Terminer et relire `feature/adherents-crud`, puis la fusionner dans `dev`.
2. Créer les branches auth, catalogue, emprunts et interface/docs depuis le `dev` mis à jour.
3. Si deux tâches touchent au schéma partagé, fusionner d'abord la modification du schéma ou convenir d'une seule branche propriétaire; éviter les migrations SQL concurrentes.
4. À la fin du niveau 1 puis du niveau 2, valider le scénario sur une base créée par les scripts avant la PR vers `main`.

## 7. Points ouverts à signaler

- Le choix entre un enregistrement `emprunts` par livre et une opération d'emprunt avec plusieurs lignes n'est pas tranché.
- La réinitialisation du mot de passe est demandée dans les fonctionnalités, mais présentée comme avancée dans les niveaux : faire confirmer son niveau de priorité.
- Les fichiers d'étape définissent deux rôles métier (étudiant et bibliothécaire), tandis que le cahier et le suivi d'avancement définissent visiteur, utilisateur, gestionnaire et administrateur. Valider une seule matrice avant de coder.
- Les fiches proposent les chemins `src/` et `tests/`, mais le dépôt utilise déjà `app/` et ne contient pas de dossier de tests. Garder `app/` et ajouter une structure de tests adaptée sans déplacer le code uniquement pour suivre le modèle d'exemple.
- Les fiches d'étape suggèrent des branches `besoin-0X-*`; le dépôt utilise déjà `feature/*` sous `dev`. Garder une convention unique et corriger les fiches pour qu'elles décrivent le flux réellement choisi.
- Les fichiers observés dans le dépôt ne contiennent pas encore de README, de maquettes ou de note de recherche dédiée; confirmer si ces livrables existent ailleurs avant de les déclarer absents.
- La pagination actuelle utilise une page d'un adhérent; choisir une taille cohérente, la justifier si elle est chiffrée et conserver cette valeur dans la note de recherche.

## 8. Comparaison détaillée avec les fiches d'étape

**Lecture des cases :** toutes les cases à cocher des fichiers `00` à `11` sont actuellement vides. Cela signifie « non déclaré terminé dans ces fiches », pas nécessairement « absent du code ». Les éléments notés « déjà partiel » ci-dessous ont été retrouvés dans le dépôt; leurs critères complets restent à tester.

| Fiche | Tâches déjà cochées dans la fiche | Éléments déjà présents dans le dépôt | À faire / écart principal |
|---|---|---|---|
| `00-organisation-binome.md` | Aucune | Dépôt partagé, `main`, `dev` et deux branches de fonctionnalité visibles; contexte bibliothèque et binôme consignés dans le suivi d'avancement | Remplir les pseudos Git, cadrage, choix techniques et journal; vérifier protection `main`, accès du binôme et revues; choisir une convention de branches unique |
| `01-authentification.md` | Aucune | Table `utilisateurs` prévue dans le schéma | Aucune inscription, connexion, déconnexion ou session observée; faire le parcours complet et décider si e-mail, limitation des tentatives et récupération sont dans le niveau exigé |
| `02-autorisation.md` | Aucune | Une matrice de droits existe dans le suivi d'avancement, mais elle n'est pas appliquée au code | Résoudre le conflit des rôles (2 ou 4); protéger chaque page/action côté serveur; vérifier les prêts appartenant à autrui et tester les refus |
| `03-navigation.md` | Aucune | Routes `/`, `/adherents`, détail adhérent et gestion `notFound` présentes | La racine redirige vers les adhérents; menu limité à ce module; ajouter catalogue, prêts, profil, tableau de bord, fil d'Ariane et menu par rôle; tester les liens/404 |
| `04-liste.md` | Aucune | Liste d'adhérents paginée et triée par nom/prénom; un état vide est affiché | Ce n'est pas encore le catalogue; aucune recherche, aucun filtre; taille actuelle `1`; conserver état/critères; vérifier tri serveur et données volumineuses |
| `05-detail.md` | Aucune | Détail partageable d'un adhérent et 404 si l'id n'existe pas | Pas de fiche livre; données liées, disponibilité, historique des prêts, contrôle des données visibles et critères N+1 à réaliser |
| `06-formulaire.md` | Aucune | Aucun formulaire repéré dans les vues actuelles | Créer/modifier ouvrages et adhérents; validation serveur, erreurs par champ, saisie conservée, annuler/enregistrer et prévention du double envoi |
| `07-suppression.md` | Aucune | `adherents.actif` autorise en principe une désactivation logique dans le modèle | Aucune action d'archivage/suppression en interface; ajouter confirmation, droits, règle sur prêts actifs, corbeille/restauration et journal si retenus |
| `08-tableau-de-bord.md` | Aucune | Le fichier d'étape propose des indicateurs, mais aucune page ou agrégation du tableau de bord n'est dans le dépôt | Décider les chiffres prioritaires; créer indicateurs, période, graphique, alertes et raccourcis; comparer les totaux aux listes |
| `09-profil-et-parametres.md` | Aucune | La table de comptes contient un e-mail, un rôle et un lien adhérent facultatif | Aucun profil ni réglage observé; ajouter modification du profil, changement sécurisé du mot de passe et trancher préférences/langue/notifications/e-mail |
| `10-retour-utilisateur.md` | Aucune | L'état vide de la liste des adhérents et une page 404 existent | Pas de messages flash de succès/erreur, d'indicateur de chargement ou de retour central après mutation; définir et vérifier le retour pour chaque action |
| `11-verification-finale.md` | Aucune | Historique Git lisible et scripts de base présents; les fonctions adhérents ont une première implémentation | Aucun test automatisé ni README observé; grille de couverture, captures, parcours complet, hygiène des secrets, journal, PR vers `main` et répétition de démonstration à faire |

### Éléments techniques déjà faits, mais non cochés dans les fiches

- Le point d'entrée FlightPHP, la connexion PDO et `PRAGMA foreign_keys = ON` sont présents.
- Le schéma, les données de démonstration et le script d'initialisation SQLite existent; le schéma Mermaid est dans `docs/modele.md`.
- Les adhérents ont une liste, un détail et une route 404; les sorties textuelles de ces vues passent par `e()` pour l'échappement HTML.
- La liste adhérents utilise `LIMIT/OFFSET` et un ordre SQL, mais la pagination est réglée à un élément et ne satisfait pas les exigences de recherche/filtrage du catalogue.
- Une colonne `actif` existe pour la désactivation logique des adhérents, mais le mécanisme n'est pas disponible par une action utilisateur.
- Le dépôt courant est sur `feature/adherents-crud`; cette branche n'est pas encore fusionnée dans `dev`. `feature/schema-bdd` est déjà intégrée dans `dev`.

### Écarts entre les fiches et le plan précédent à résoudre

1. **Répartition :** les fiches d'étape attribuent l'authentification, les listes, formulaires, profil et retour utilisateur à Mendrika; l'autorisation, la navigation, détails, suppression et tableau de bord à Mandresy. La répartition de ce plan est maintenant alignée sur ces pilotes.
2. **Rôles :** les fiches décrivent étudiant/bibliothécaire, alors que le cahier et le suivi utilisent quatre rôles. Le choix final doit être documenté avant l'implémentation des droits.
3. **Stockage des mots de passe :** les fiches demandent aussi JWT/expiration et vérification e-mail. Pour une application Flight rendue côté serveur, une session PHP est une option suffisante; ne pas ajouter JWT sans besoin API démontré. Les éléments de sécurité sont à traiter selon l'accord du binôme/professeur.
4. **Livrables documentaires :** les fiches demandent `docs/00-cadrage.md`, `docs/choix-techniques.md`, `docs/journal.md`, plan du site, captures d'écran et tests. Le plan antérieur ne détaillait pas tous ces artefacts; ils sont maintenant intégrés aux tâches collectives et à la vérification finale.

## Sources de travail

- *Cahier des charges : application de gestion*, ITUniversity, décembre 2026 — sections 1 à 8; notamment rôles, fonctionnalités, modèle de données, niveaux et livrables.
- *Les besoins fondamentaux d'une application*, Rojo Rabenanahary, ITUniversity — authentification, autorisation, navigation, liste, détail, formulaire, suppression, tableau de bord, profil et retour utilisateur.
- `Guide-Biblio-recapitulatif.md` — guide de mise en place FlightPHP/SQLite, structure et organisation Git.
- `Flightphp-Avancement-20260712.md` — état et identité du binôme au 7 décembre 2026.
- Fiches `00-organisation-binome.md` à `11-verification-finale.md` dans `projet-binome/etapes/` — répartition détaillée, critères d'acceptation et grille de vérification; aucune case n'est cochée à la date de comparaison.
- Code vérifié dans `public/index.php`, `app/`, `database/` et `docs/modele.md`.
