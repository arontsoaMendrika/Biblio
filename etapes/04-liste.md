# Besoin 4 sur 10 : Liste

> Une liste inutilisable rend l'application inutilisable.

**Question à débattre à deux :** que se passe-t-il avec 100 000 lignes à afficher ?

## Éléments à réaliser

- [ ] Tableau ou cartes présentant les ouvrages (titre, auteur, catégorie, disponibilité)
- [ ] Tri par titre, auteur ou année de publication
- [ ] Recherche par titre, auteur ou ISBN
- [ ] Filtres par catégorie et disponibilité
- [ ] Pagination

## Pièges à vérifier

- [ ] Ne jamais tout charger d'un seul coup (pagination côté serveur)
- [ ] Recherche avec un délai après la frappe (debounce)
- [ ] Tri appliqué sur toutes les données, pas seulement la page courante
- [ ] Message clair quand la liste est vide
- [ ] Filtres et page conservés quand on revient d'un détail

## Critères d'acceptation

- [ ] Jeu de test avec au moins 1 000 ouvrages, la liste reste fluide
- [ ] Trier par colonne puis changer de page garde le tri
- [ ] Une recherche par titre, auteur ou ISBN sans résultat affiche un message utile
- [ ] Un filtre « disponibles » ne présente pas les ouvrages dont tous les exemplaires sont empruntés
- [ ] Après ouverture d'un détail puis retour, les filtres sont toujours là

## Répartition

- **Pilote : Mendrika**
- **Mendrika** : requête paginée, tri, affichage du catalogue
- **Mandresy** : recherche, filtres de disponibilité/catégorie, état vide, conservation des filtres
- **Revue croisée** : tester avec un jeu de données volumineux
