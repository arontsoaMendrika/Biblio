# Besoin 2 sur 10 : Autorisation

> Être connecté ne donne pas tous les droits.

**Question à débattre à deux :** masquer un bouton suffit-il à protéger une action ?

## Éléments à réaliser

- [x] Rôles limités : bibliothécaire (admin) et étudiant (utilisateur)
- [x] Pages protégées
- [ ] Routes d'API protégées
- [x] Droits par action : gérer les ouvrages et les prêts côté bibliothécaire, consulter ses propres prêts côté étudiant
- [x] Propriété des données : un étudiant ne consulte que ses propres prêts et réservations

## Pièges à vérifier

- [x] Contrôle fait aussi côté serveur, pas seulement dans l'interface
- [x] Rôle lu depuis la session ou le jeton, jamais envoyé par le client
- [x] Aucune route d'API oubliée (faire la liste de toutes les routes)
- [x] Impossible d'accéder aux données d'autrui en changeant l'id dans l'adresse
- [x] Nombre de rôles limité à ce qui est vraiment utile

## Critères d'acceptation

- [x] Tableau « route / rôle autorisé » rempli dans `docs/journal.md`
- [ ] Un étudiant qui tente de modifier un ouvrage ou de gérer un prêt reçoit un refus
- [x] Un étudiant qui change l'identifiant d'un prêt ne voit pas les données d'un autre étudiant
- [x] Tests automatisés pour au moins 3 refus d'accès

## Répartition

- **Pilote : Mandresy**
- **Mendrika** : modèle de rôles, contrôle des routes d'API
- **Mandresy** : pages protégées, propriété des données des prêts, tests de refus
- **Revue croisée** : chacun tente de contourner les protections de l'autre

## Note de Mandresy

- `app/autorisation.php` : `exiger_connexion()`, `exiger_droit('gerer_prets')`... et `peut($u, 'action')` pour afficher les boutons. Les memes droits servent pour la vue et pour la route, comme ca on oublie pas un cote.
- Le role est jamais lu dans la requete : on garde juste l'id dans la session et on relit le role en base a chaque fois.
- Depuis la fusion des prets de Mendrika (08/12), le detail d'un pret est une page du bibliothecaire : un etudiant a un 403 sur tout `/emprunts/{id}` (meme le sien) et suit ses prets dans "Mes emprunts", qui montre seulement les siens. Avant c'etait une 404 sur le pret d'un autre.
- Pas d'API JSON dans le projet, donc "routes d'API" = nos routes POST, elles sont protegees pareil.
- Tests : `tests/test_02_autorisation.php` (visiteur, etudiant, gestionnaire, admin sur chaque page protegee + changement d'id + role envoye par le client).
- Reste : "un etudiant qui modifie un ouvrage" sera a tester quand le formulaire de Mendrika sera la.
