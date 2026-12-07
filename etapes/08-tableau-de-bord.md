# Besoin 8 sur 10 : Tableau de bord

> Un tableau de bord répond en un coup d'œil aux questions du métier.

**Question à débattre à deux :** quels trois chiffres le directeur veut-il voir en premier ? Notez-les avant de coder.

## Éléments à réaliser

- [ ] Indicateurs clés
- [ ] Graphiques adaptés à l'évolution des prêts et des retards
- [ ] Période choisie
- [ ] Alertes sur les prêts en retard et les ouvrages indisponibles
- [ ] Raccourcis vers la gestion des prêts et du catalogue

Indicateurs proposés à valider ensemble : nombre d'ouvrages actifs, prêts en cours et prêts en retard.

## Pièges à vérifier

- [ ] Peu d'indicateurs (5 maximum)
- [ ] Chaque chiffre porte une date et une source
- [ ] Pas de calculs lourds à chaque ouverture (calcul en base ou mise en cache)
- [ ] Type de graphique adapté aux données (évolution = courbe, comparaison = barres)
- [ ] Les totaux sont identiques à ceux des listes

## Critères d'acceptation

- [ ] Les trois chiffres prioritaires sont visibles sans défiler
- [ ] Les chiffres distinguent les prêts en cours des prêts en retard et indiquent leur période de calcul
- [ ] Changer la période met à jour tous les chiffres
- [ ] Un total du tableau de bord est égal au total obtenu dans la liste avec le même filtre
- [ ] Le tableau de bord s'ouvre en moins de 2 secondes avec le jeu de test du besoin 4
- [ ] Chaque raccourci mène vers l'écran concerné

## Répartition

- **Pilote : Mandresy**
- **Mendrika** : requêtes d'agrégation des ouvrages et prêts, cohérence avec les listes
- **Mandresy** : indicateurs prioritaires, graphiques, sélecteur de période, alertes et raccourcis
- **Revue croisée** : recalculer un chiffre à la main pour le vérifier
