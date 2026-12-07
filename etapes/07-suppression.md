# Besoin 7 sur 10 : Suppression

> Supprimer est l'action la plus difficile à rattraper.

**Question à débattre à deux :** faut-il vraiment effacer la ligne en base ? Décidez, pour chaque type de donnée, entre suppression logique et définitive, et notez-le dans `docs/journal.md`.

## Éléments à réaliser

- [ ] Confirmation
- [ ] Suppression logique (archivage d'un ouvrage)
- [ ] Suppression définitive
- [ ] Corbeille et restauration des ouvrages archivés
- [ ] Journal de l'action

## Pièges à vérifier

- [ ] Toujours une confirmation avant de supprimer
- [ ] Pas de données liées orphelines
- [ ] Cascade maîtrisée (savoir exactement ce qui disparaît avec l'élément)
- [ ] Contrôle du droit de supprimer, côté serveur
- [ ] Restauration possible pour les suppressions logiques

## Critères d'acceptation

- [ ] Archiver un ouvrage demande une confirmation qui nomme l'ouvrage
- [ ] Un ouvrage archivé disparaît du catalogue courant mais apparaît dans la corbeille
- [ ] Un ouvrage ayant des prêts en cours ne peut pas être supprimé définitivement
- [ ] La restauration remet l'ouvrage et ses données liées sans effacer l'historique des prêts
- [ ] Un utilisateur sans droit qui appelle la suppression reçoit un refus
- [ ] Le journal indique quel bibliothécaire a archivé/restauré/supprimé l'ouvrage et quand

## Répartition

- **Pilote : Mandresy**
- **Mendrika** : archivage logique des ouvrages, corbeille, restauration
- **Mandresy** : confirmation, suppression définitive, journal, contrôle des droits et vérification des prêts liés
- **Revue croisée** : supprimer un élément qui a des données liées et vérifier l'état de la base
