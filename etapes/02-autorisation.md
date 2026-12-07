# Besoin 2 sur 10 : Autorisation

> Être connecté ne donne pas tous les droits.

**Question à débattre à deux :** masquer un bouton suffit-il à protéger une action ?

## Éléments à réaliser

- [ ] Rôles limités : bibliothécaire (admin) et étudiant (utilisateur)
- [ ] Pages protégées
- [ ] Routes d'API protégées
- [ ] Droits par action : gérer les ouvrages et les prêts côté bibliothécaire, consulter ses propres prêts côté étudiant
- [ ] Propriété des données : un étudiant ne consulte que ses propres prêts et réservations

## Pièges à vérifier

- [ ] Contrôle fait aussi côté serveur, pas seulement dans l'interface
- [ ] Rôle lu depuis la session ou le jeton, jamais envoyé par le client
- [ ] Aucune route d'API oubliée (faire la liste de toutes les routes)
- [ ] Impossible d'accéder aux données d'autrui en changeant l'id dans l'adresse
- [ ] Nombre de rôles limité à ce qui est vraiment utile

## Critères d'acceptation

- [ ] Tableau « route / rôle autorisé » rempli dans `docs/journal.md`
- [ ] Un étudiant qui tente de modifier un ouvrage ou de gérer un prêt reçoit un refus
- [ ] Un étudiant qui change l'identifiant d'un prêt ne voit pas les données d'un autre étudiant
- [ ] Tests automatisés pour au moins 3 refus d'accès

## Répartition

- **Pilote : Mandresy**
- **Mendrika** : modèle de rôles, contrôle des routes d'API
- **Mandresy** : pages protégées, propriété des données des prêts, tests de refus
- **Revue croisée** : chacun tente de contourner les protections de l'autre
