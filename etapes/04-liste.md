# Besoin 4 sur 10 : Liste

> Une liste inutilisable rend l'application inutilisable.

**Question à débattre à deux :** que se passe-t-il avec 100 000 lignes à afficher ?

## Éléments à réaliser

- [x] Tableau ou cartes présentant les ouvrages (titre, auteur, catégorie, disponibilité)
- [ ] Tri par titre, auteur ou année de publication
- [x] Recherche par titre, auteur ou ISBN
- [x] Filtres par catégorie et disponibilité
- [x] Pagination

## Pièges à vérifier

- [x] Ne jamais tout charger d'un seul coup (pagination côté serveur)
- [x] Recherche avec un délai après la frappe (debounce)
- [ ] Tri appliqué sur toutes les données, pas seulement la page courante
- [x] Message clair quand la liste est vide
- [x] Filtres et page conservés quand on revient d'un détail

## Critères d'acceptation

- [x] Jeu de test avec au moins 1 000 ouvrages, la liste reste fluide
- [ ] Trier par colonne puis changer de page garde le tri
- [x] Une recherche par titre, auteur ou ISBN sans résultat affiche un message utile
- [x] Un filtre « disponibles » ne présente pas les ouvrages dont tous les exemplaires sont empruntés
- [x] Après ouverture d'un détail puis retour, les filtres sont toujours là

## Répartition

- **Pilote : Mendrika**
- **Mendrika** : requête paginée, tri, affichage du catalogue
- **Mandresy** : recherche, filtres de disponibilité/catégorie, état vide, conservation des filtres
- **Revue croisée** : tester avec un jeu de données volumineux

## Note de Mandresy

- Fait par moi : recherche (titre, auteur, ISBN avec ou sans tirets, sans tenir compte des accents), filtres categorie + "seulement les disponibles", etat vide avec des propositions, filtres dans l'adresse + gardes en session pour le bouton "Retour au catalogue" de la fiche.
- La recherche part toute seule 350 ms apres la derniere touche (debounce dans `public/js/app.js`), la requete d'avant est annulee. Sans js le bouton Rechercher marche pareil.
- J'ai mis une pagination simple (20 par page, LIMIT/OFFSET) et un affichage en tableau pour pouvoir tester. Le tri par colonne reste a Mendrika : il faudra juste ajouter `tri` dans `filtres_catalogue()` et `params_filtres()` pour qu'il soit garder dans les liens.
- Gros jeu : `php database/init.php && php database/gros_jeu.php` (1000 livres, 400 adherents, ~3500 prets). La page catalogue repond en moins de 30 ms chez moi avec 3 requetes SQL.
