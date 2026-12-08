# Besoin 3 sur 10 : Navigation

> L'utilisateur doit toujours savoir où il est et comment repartir.

**Question à débattre à deux :** que voit un visiteur qui tape une adresse inexistante ?

## Éléments à réaliser

- [x] Menu principal adapté aux étudiants et aux bibliothécaires
- [ ] Routes (une adresse par écran : catalogue, détail d'un ouvrage, prêts, profil)
- [x] Fil d'Ariane
- [ ] Page d'accueil avec un accès rapide au catalogue
- [x] Page 404 (celle de Mendrika, `introuvable()`)

## Pièges à vérifier

- [x] Menu adapté au rôle (pas le même menu pour tous)
- [ ] Retour arrière toujours possible
- [x] Aucun lien mort (parcourir tous les liens) (sans compter les pages de Mendrika pas encore faites)
- [ ] L'état important survit au rafraîchissement de la page
- [x] Pas plus de 3 niveaux à traverser pour atteindre un écran

## Critères d'acceptation

- [x] Plan du site (liste des écrans et de leurs adresses) dans `docs/`
- [ ] Un étudiant peut atteindre le catalogue et ses prêts; un bibliothécaire peut aussi atteindre la gestion des ouvrages et le tableau de bord
- [ ] Chaque écran a sa propre adresse, partageable
- [ ] Une adresse inexistante affiche une page 404 avec un lien vers l'accueil (la 404 de Mendrika repond encore avec le code 200 et son lien va vers les adherents)
- [x] Rafraîchir la page ne ramène pas à l'accueil
- [x] Un visiteur non connecté et un admin ne voient pas le même menu

## Répartition

- **Pilote : Mandresy**
- **Mendrika** : routes du catalogue et des fiches d'ouvrages, page d'accueil, page 404
- **Mandresy** : menu selon le rôle, routes des prêts et du tableau de bord, fil d'Ariane, vérification des liens
- **Revue croisée** : parcourir toute l'application en suivant uniquement le menu

## Note de Mandresy

- Menu selon le role dans `app/navigation.php` (une seule liste d'entrees avec le role minimum pour chacune), fil d'Ariane dans le layout, chaque route donne son `ariane`.
- Verification des liens automatique : `tests/test_03_liens.php` parcours le site en suivant tout les liens internes, comme visiteur, etudiant, gestionnaire et admin, et verifie qu'aucun repond autre chose que 200. Il verifie aussi qu'un rafraichissement redonne la meme page (onglet des prets, detail d'un pret, periode du tableau de bord, parametres). Les liens vers les pages de Mendrika pas encore faites (accueil, connexion, catalogue, fiche) sont listes dans le test et pas suivis.
- Les routes du catalogue, des fiches, l'accueil et la 404 que j'avais faites en version simple sont enlevees (08/12), c'est la partie de Mendrika. Son accueil renvoie pour l'instant vers `/adherents`, donc un etudiant qui clique sur Accueil a un 403. Pas coche "retour arriere toujours possible" ni "chaque ecran a sa propre adresse" : il manque encore les ecrans de Mendrika (inscription, gestion des ouvrages).
