# Besoin 8 sur 10 : Tableau de bord

> Un tableau de bord répond en un coup d'œil aux questions du métier.

**Question à débattre à deux :** quels trois chiffres le directeur veut-il voir en premier ? Notez-les avant de coder.

## Éléments à réaliser

- [ ] Indicateurs clés (affichage pret, les chiffres viennent des requetes de Mendrika)
- [ ] Graphiques adaptés à l'évolution des prêts et des retards (graphiques prets, il manque les donnees : `evolution()` et `prets_par_categorie()` de Mendrika)
- [x] Période choisie
- [x] Alertes sur les prêts en retard et les ouvrages indisponibles
- [x] Raccourcis vers la gestion des prêts et du catalogue

Indicateurs proposés à valider ensemble : nombre d'ouvrages actifs, prêts en cours et prêts en retard.

## Pièges à vérifier

- [x] Peu d'indicateurs (5 maximum)
- [x] Chaque chiffre porte une date et une source
- [ ] Pas de calculs lourds à chaque ouverture (calcul en base ou mise en cache) (requetes de Mendrika)
- [x] Type de graphique adapté aux données (évolution = courbe, comparaison = barres)
- [ ] Les totaux sont identiques à ceux des listes (requetes de Mendrika, le test est en attente)

## Critères d'acceptation

- [ ] Les trois chiffres prioritaires sont visibles sans défiler (verifie avec des faux chiffres, a refaire avec les vrais)
- [ ] Les chiffres distinguent les prêts en cours des prêts en retard et indiquent leur période de calcul (pareil)
- [ ] Changer la période met à jour tous les chiffres (le selecteur marche, les chiffres attendent les requetes)
- [ ] Un total du tableau de bord est égal au total obtenu dans la liste avec le même filtre (Mendrika)
- [ ] Le tableau de bord s'ouvre en moins de 2 secondes avec le jeu de test du besoin 4 (a refaire quand les requetes seront la)
- [ ] Chaque raccourci mène vers l'écran concerné (oui sauf le catalogue, pas encore fait)

## Répartition

- **Pilote : Mandresy**
- **Mendrika** : requêtes d'agrégation des ouvrages et prêts, cohérence avec les listes
- **Mandresy** : indicateurs prioritaires, graphiques, sélecteur de période, alertes et raccourcis
- **Revue croisée** : recalculer un chiffre à la main pour le vérifier

## Note de Mandresy

- Les 3 chiffres choisis (voir cadrage) : prets en cours dans les temps, prets en retard, ouvrages au catalogue (avec le nombre d'indisponibles). En plus, 2 chiffres sur la periode : nouveaux prets et retours (dont rendus en retard). 5 en tout, pas plus.
- Periode : 7 jours, 30 jours, 3 mois, 12 mois ou deux dates. Les chiffres "au ..." sont calcules a la date de fin de la periode, ceux "sur la periode" entre les deux dates. Chaque chiffre affiche sa date et sa table source.
- Les requetes d'agregation sont a Mendrika. La page les appelle des qu'elles existent (`indicateurs()`, `evolution()`, `prets_par_categorie()`, formes attendues en haut de `app/stats.php`), en attendant elle affiche un message, le selecteur de periode, les alertes et les raccourcis. L'affichage des tuiles et des graphiques est teste avec des fausses fonctions qui ont la bonne forme.
- Les requetes de Mendrika devront garder les memes definitions que la liste des prets (en cours = pas rendu et date prevue pas depassee, retard = pas rendu et date depassee, voir `SQL_STATUT_EMPRUNT`). Le test qui compare les totaux avec la liste est en « attente » jusque la.
- Graphiques en SVG faits en php (`app/graphiques.php`) : une courbe pour l'evolution (prets et retards), des barres pour comparer les categories. Couleurs verifiees pour les daltoniens (bleu / orange), legende + valeur au bout des courbes, info-bulle au survol et tableau des donnees sous chaque graphique.
- J'avais fait les requetes d'agregation avec le reste, elles sont enlevees depuis le 08/12 (partie de Mendrika).
