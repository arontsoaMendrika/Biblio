# Besoin 10 sur 10 : Retour utilisateur

> Sans retour, l'utilisateur doute de chaque clic.

**Question à débattre à deux :** comment l'utilisateur sait-il qu'une action a réussi ?

Ce besoin traverse tous les autres : repassez sur chaque écran des besoins 1 à 9.

## Éléments à réaliser

- [ ] Message de succès
- [ ] Message d'erreur
- [ ] Indicateur de chargement
- [ ] État « liste vide »
- [ ] Notifications

## Pièges à vérifier

- [ ] Aucune erreur technique affichée telle quelle (pas de trace, pas de code SQL)
- [ ] Pas de chargement sans fin (délai maximal, puis message et bouton « Réessayer »)
- [ ] Les messages restent assez longtemps pour être lus
- [ ] Pas de couleur seule pour signaler (ajouter une icône ou un texte)
- [ ] Aucune action sans retour visible

## Critères d'acceptation

- [ ] Tableau « action / retour affiché » rempli pour toutes les actions de l'application
- [ ] Couper le serveur puis cliquer : message compréhensible, pas d'écran bloqué
- [ ] Les messages d'erreur et de succès se distinguent même sans voir les couleurs
- [ ] Toutes les listes ont un état vide avec un texte utile

## Répartition

- **Pilote : Mendrika**
- **Mendrika** : composants de messages, notifications sur les prêts, gestion centrale des erreurs
- **Mandresy** : indicateurs de chargement, états vides du catalogue et des prêts, accessibilité (couleur, durée)
- **Revue croisée** : parcourir l'application avec le réseau coupé
