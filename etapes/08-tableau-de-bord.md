# Besoin 8 sur 10 : Tableau de bord

> Un tableau de bord répond en un coup d'œil aux questions du métier.

**Question à débattre à deux :** quels trois chiffres le directeur veut-il voir en premier ? Notez-les avant de coder.

## Éléments à réaliser

- [x] Indicateurs clés
- [x] Graphiques adaptés à l'évolution des prêts et des retards
- [x] Période choisie
- [x] Alertes sur les prêts en retard et les ouvrages indisponibles
- [x] Raccourcis vers la gestion des prêts et du catalogue

Indicateurs proposés à valider ensemble : nombre d'ouvrages actifs, prêts en cours et prêts en retard.

## Pièges à vérifier

- [x] Peu d'indicateurs (5 maximum)
- [x] Chaque chiffre porte une date et une source
- [x] Pas de calculs lourds à chaque ouverture (calcul en base ou mise en cache)
- [x] Type de graphique adapté aux données (évolution = courbe, comparaison = barres)
- [x] Les totaux sont identiques à ceux des listes

## Critères d'acceptation

- [x] Les trois chiffres prioritaires sont visibles sans défiler
- [x] Les chiffres distinguent les prêts en cours des prêts en retard et indiquent leur période de calcul
- [x] Changer la période met à jour tous les chiffres
- [x] Un total du tableau de bord est égal au total obtenu dans la liste avec le même filtre
- [x] Le tableau de bord s'ouvre en moins de 2 secondes avec le jeu de test du besoin 4
- [x] Chaque raccourci mène vers l'écran concerné

## Répartition

- **Pilote : Mandresy**
- **Mendrika** : requêtes d'agrégation des ouvrages et prêts, cohérence avec les listes
- **Mandresy** : indicateurs prioritaires, graphiques, sélecteur de période, alertes et raccourcis
- **Revue croisée** : recalculer un chiffre à la main pour le vérifier

## Note de Mandresy

- Les 3 chiffres choisis (voir cadrage) : prets en cours dans les temps, prets en retard, ouvrages au catalogue (avec le nombre d'indisponibles). En plus, 2 chiffres sur la periode : nouveaux prets et retours (dont rendus en retard). 5 en tout, pas plus.
- Periode : 7 jours, 30 jours, 3 mois, 12 mois ou deux dates. Les chiffres "au ..." sont calcules a la date de fin de la periode, ceux "sur la periode" entre les deux dates. Chaque chiffre affiche sa date et sa table source.
- Tout est calculer en SQL avec des agregats (`app/stats.php`), 7 requetes pour la page. Avec le gros jeu (1000 livres, ~3500 prets) la page met environ 10 ms cote serveur, donc pas eu besoin de cache.
- Memes definitions que la liste des prets (en cours = pas rendu et date prevue pas depassee, retard = pas rendu et date depassee), et le test compare les totaux avec la liste et le catalogue, avec et sans le gros jeu.
- Graphiques en SVG faits en php (`app/graphiques.php`) : une courbe pour l'evolution (prets et retards), des barres pour comparer les categories. Couleurs verifiees pour les daltoniens (bleu / orange), legende + valeur au bout des courbes, info-bulle au survol et tableau des donnees sous chaque graphique.
- Les requetes d'agregation c'etait a Mendrika, je les ai faites avec le reste, a relire.
