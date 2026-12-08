# Étape 0 : organisation du binôme

Durée conseillée : 30 à 45 minutes, à faire **ensemble**.

## 1. Se répartir les rôles

| | Mendrika | Mandresy |
|---|---|---|
| Identifiant étudiant | ETU004081 | ETU004342 |
| Pseudo Git | arontsoaMendrika | Mandresy Ally |

### Répartition des besoins

Chaque personne pilote cinq besoins. Le pilote réalise le périmètre indiqué et l'autre relit le code et vérifie les critères d'acceptation. Les responsabilités de chacun sont précisées dans les fiches correspondantes.

| Besoin | Pilote | Périmètre pour la bibliothèque universitaire |
|---|---|---|
| 1. Authentification | Mendrika | Comptes, connexion/déconnexion et sécurisation des sessions |
| 2. Autorisation | Mandresy | Rôles étudiant/bibliothécaire, pages et actions protégées |
| 3. Navigation | Mandresy | Menu, routes, accueil et page 404 |
| 4. Liste | Mendrika | Catalogue des ouvrages : recherche, filtres, tri et pagination |
| 5. Détail | Mandresy | Fiche d'un ouvrage, disponibilité et informations liées |
| 6. Formulaire | Mendrika | Création et modification des ouvrages, avec validation |
| 7. Suppression | Mandresy | Archivage/suppression des ouvrages, confirmation et restauration |
| 8. Tableau de bord | Mandresy | Indicateurs de la bibliothèque, par exemple prêts en cours et retards |
| 9. Profil et paramètres | Mendrika | Profil, mot de passe et préférences du compte |
| 10. Retour utilisateur | Mendrika | Messages de succès/erreur, chargement et états vides |

Les emprunts et retours de livres sont à cadrer ensemble dans `docs/00-cadrage.md`, puis à rattacher aux fiches **Autorisation**, **Détail** et **Tableau de bord**. Chaque personne relit le travail de l'autre avant fusion.

## 2. Mettre en place le dépôt

- [x] Créer un dépôt Git partagé et y mettre ce dossier
- [ ] Branche `main` protégée : on ne pousse pas directement dessus
- [x] Une branche par besoin : `besoin-01-auth`, `besoin-02-autorisation`, etc.
- [ ] Chaque besoin termine par une revue de code par l'autre personne avant fusion

> Note Mandresy : on travaille sur `dev` (branche d'integration), chaque fonctionnalite a sa branche `feature/...` (meme nommage que Mendrika, ex `feature/tableau-de-bord`) qui part de `dev` et revient dans `dev`. `main` on y touche pas tant que la verification finale est pas faite. La protection de `main` sur GitHub reste a activer par Mendrika (le depot est sur son compte GitHub).
>
> Pour les messages de commit on a pas garde `besoin-0X : ...` : on ecrit une phrase qui dit ce qui a ete fait, comme Mendrika ("Ajout de la fiche livre ...", "Modification du README ...", "Correction de la pagination ...").

## 3. Remplir le cadrage

Ouvrir `docs/00-cadrage.md` et le compléter ensemble (sujet, utilisateurs, rôles, données principales).

## 4. Choisir la pile technique

Compléter `docs/choix-techniques.md` : langage, framework, base de données, outil de test. Les fiches ne dépendent d'aucune technologie.

## 5. Règles de collaboration

- [ ] Point de 10 minutes en début de séance : qui fait quoi aujourd'hui ?
- [x] Une décision importante = une ligne dans `docs/journal.md`
- [x] Message de commit au format : `besoin-0X : ce qui a été fait`
- [x] Jamais de secret (mot de passe, clé) dans le dépôt

## Critères de fin d'étape

- [x] Dépôt créé et accessible aux deux
- [x] `docs/00-cadrage.md` et `docs/choix-techniques.md` remplis
- [x] Répartition des besoins validée par les deux
