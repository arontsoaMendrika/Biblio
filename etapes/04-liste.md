# Besoin 4 sur 10 : Liste

> Une liste inutilisable rend l'application inutilisable.

**Question à débattre à deux :** que se passe-t-il avec 100 000 lignes à afficher ?

## Éléments à réaliser

- [ ] Tableau ou cartes présentant les ouvrages (titre, auteur, catégorie, disponibilité) (Mendrika)
- [ ] Tri par titre, auteur ou année de publication
- [x] Recherche par titre, auteur ou ISBN
- [x] Filtres par catégorie et disponibilité
- [ ] Pagination (Mendrika)

## Pièges à vérifier

- [ ] Ne jamais tout charger d'un seul coup (pagination côté serveur) (Mendrika)
- [x] Recherche avec un délai après la frappe (debounce) (marche des que la page de Mendrika renvoie la zone des resultats avec `?partiel=1`)
- [ ] Tri appliqué sur toutes les données, pas seulement la page courante
- [x] Message clair quand la liste est vide
- [x] Filtres et page conservés quand on revient d'un détail (`memoriser_filtres_catalogue()` + `chemin_retour_catalogue()`)

## Critères d'acceptation

- [ ] Jeu de test avec au moins 1 000 ouvrages, la liste reste fluide (le jeu est pret avec `database/gros_jeu.php` et la recherche reste rapide, la liste est a Mendrika)
- [ ] Trier par colonne puis changer de page garde le tri
- [x] Une recherche par titre, auteur ou ISBN sans résultat affiche un message utile
- [x] Un filtre « disponibles » ne présente pas les ouvrages dont tous les exemplaires sont empruntés
- [ ] Après ouverture d'un détail puis retour, les filtres sont toujours là (fonctions testees, a verifier avec le catalogue et la fiche de Mendrika)

## Répartition

- **Pilote : Mendrika**
- **Mendrika** : requête paginée, tri, affichage du catalogue
- **Mandresy** : recherche, filtres de disponibilité/catégorie, état vide, conservation des filtres
- **Revue croisée** : tester avec un jeu de données volumineux

## Note de Mandresy

- Fait par moi : recherche (titre, auteur, ISBN avec ou sans tirets, sans tenir compte des accents), filtres categorie + "seulement les disponibles", etat vide avec des propositions, filtres dans l'adresse + gardes en session pour le bouton "Retour au catalogue" de la fiche.
- La recherche part toute seule 350 ms apres la derniere touche (debounce dans `public/js/app.js`), la requete d'avant est annulee. Sans js le bouton Rechercher marche pareil.
- J'avais mis une pagination simple et un affichage en tableau pour tester, c'est enleve depuis le 08/12 (liste paginee + tri = Mendrika). Ce qui reste a moi est pret a etre appele par sa page, mode d'emploi en haut de `app/livres.php` : `filtres_catalogue()`, `conditions_catalogue()` (le WHERE a mettre dans sa requete), `memoriser_filtres_catalogue()`, les vues `livres/_filtres` (formulaire) et `livres/_vide` (etat vide). Pour le tri il faudra ajouter `tri` dans `filtres_catalogue()` et `params_filtres()` pour qu'il soit garder dans les liens.
- Gros jeu : `php database/init.php && php database/gros_jeu.php` (1000 livres, 400 adherents, ~3500 prets). La recherche avec les filtres (un COUNT + 20 lignes) reste sous 0,5 s dans le test avec ce jeu.
