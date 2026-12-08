# Besoin 5 sur 10 : Détail

> Le détail relie un élément à tout son contexte.

**Question à débattre à deux :** quelles données liées afficher sans ralentir la page ?

## Éléments à réaliser

- [ ] Informations principales d'un ouvrage (titre, auteur, ISBN, catégorie) (Mendrika)
- [ ] Données liées utiles (exemplaires et disponibilité) (Mendrika)
- [x] Historique pertinent des prêts, sans exposer les données personnelles des étudiants
- [x] Actions possibles selon le rôle (emprunter si autorisé, gérer l'ouvrage côté bibliothécaire)
- [x] Retour au catalogue en conservant recherche et filtres (`url_retour_catalogue()` pour le lien de la fiche)

## Pièges à vérifier

- [ ] Identifiant inexistant géré (message ou 404, pas une erreur technique) (Mendrika)
- [x] Pas de requêtes multiples pour une seule page (problème N+1)
- [x] Aucune donnée sensible exposée (hash de mot de passe, champs internes)
- [x] Actions visibles seulement si l'utilisateur en a le droit
- [ ] Adresse de la page partageable (l'id est dans l'adresse) (Mendrika)

## Critères d'acceptation

- [ ] Ouvrir la fiche d'un ouvrage avec un id inexistant affiche un message clair (Mendrika)
- [ ] Compter les requêtes d'une page de détail : nombre constant, indépendant du nombre de données liées (l'historique fait 1 requete quel que soit le nombre de prets, teste ; a recompter sur la page de Mendrika)
- [ ] Copier l'adresse dans un autre onglet ouvre le même détail (Mendrika)
- [x] Un étudiant ne voit pas les informations personnelles d'autres emprunteurs
- [ ] Le bouton « Retour au catalogue » conserve les filtres du besoin 4 (a verifier avec les pages de Mendrika)

## Répartition

- **Pilote : Mandresy**
- **Mendrika** : informations de l'ouvrage, exemplaires et disponibilité, gestion de l'id inexistant
- **Mandresy** : historique des prêts, actions selon les droits, optimisation des requêtes
- **Revue croisée** : relire la liste des champs renvoyés par le serveur

## Note de Mandresy

- La page fiche `/livres/{id}` est a Mendrika. Mes morceaux a inclure dedans : `livres/_actions` (avec `livre_par_id()`) et `livres/_historique` (avec `historique_livre()`). L'historique = une seule requete (10 derniers prets, le total vient de `COUNT(*) OVER ()`), le test verifie qu'il reste a 1 requete quand on ajoute 40 prets. En debug l'entete `X-Nb-Requetes` donne le nombre pour toute la page.
- Historique : pour un etudiant ou un visiteur on selectionne meme pas les colonnes de l'adherent dans la requete, il voit "Vous" pour son pret et "Un lecteur" pour les autres. Le bibliothecaire voit le nom et la carte avec un lien vers la fiche adherent.
- Actions : "Enregistrer un pret" pour gestionnaire/admin (grise si plus d'exemplaire), un message pour l'etudiant. La route du pret reverifie le droit de toute facon.
- Les infos du livre, la dispo et la 404 c'est la partie de Mendrika. Je les avais faites en meme temps, c'est enleve depuis le 08/12. `livre_par_id()` (livre + dispo en une requete) reste parce que les regles des prets et la suppression s'en servent, Mendrika peut la reprendre pour sa fiche.
- J'avais fait une fiche adherent `/adherents/{id}` en plus. A la fusion du 08/12 on a garde celle de Mendrika (elle a aussi l'historique des prets), j'ai juste ajoute le controle des droits et cache le bouton Supprimer pour le gestionnaire.
