# Besoin 5 sur 10 : Détail

> Le détail relie un élément à tout son contexte.

**Question à débattre à deux :** quelles données liées afficher sans ralentir la page ?

## Éléments à réaliser

- [x] Informations principales d'un ouvrage (titre, auteur, ISBN, catégorie)
- [x] Données liées utiles (exemplaires et disponibilité)
- [x] Historique pertinent des prêts, sans exposer les données personnelles des étudiants
- [x] Actions possibles selon le rôle (emprunter si autorisé, gérer l'ouvrage côté bibliothécaire)
- [x] Retour au catalogue en conservant recherche et filtres

## Pièges à vérifier

- [x] Identifiant inexistant géré (message ou 404, pas une erreur technique)
- [x] Pas de requêtes multiples pour une seule page (problème N+1)
- [x] Aucune donnée sensible exposée (hash de mot de passe, champs internes)
- [x] Actions visibles seulement si l'utilisateur en a le droit
- [x] Adresse de la page partageable (l'id est dans l'adresse)

## Critères d'acceptation

- [x] Ouvrir la fiche d'un ouvrage avec un id inexistant affiche un message clair
- [x] Compter les requêtes d'une page de détail : nombre constant, indépendant du nombre de données liées
- [x] Copier l'adresse dans un autre onglet ouvre le même détail
- [x] Un étudiant ne voit pas les informations personnelles d'autres emprunteurs
- [x] Le bouton « Retour au catalogue » conserve les filtres du besoin 4

## Répartition

- **Pilote : Mandresy**
- **Mendrika** : informations de l'ouvrage, exemplaires et disponibilité, gestion de l'id inexistant
- **Mandresy** : historique des prêts, actions selon les droits, optimisation des requêtes
- **Revue croisée** : relire la liste des champs renvoyés par le serveur

## Note de Mandresy

- Fiche : `/livres/{id}`. Une requete pour le livre (auteur, categorie, disponibilite et prochain retour dans la meme requete) + une pour l'historique (10 derniers prets, le total vient de `COUNT(*) OVER ()`). Donc 2 requetes pour un visiteur, 3 si connecte (on relit l'utilisateur). En debug l'entete `X-Nb-Requetes` donne le nombre, le test verifie qu'il bouge pas quand on ajoute 40 prets.
- Historique : pour un etudiant ou un visiteur on selectionne meme pas les colonnes de l'adherent dans la requete, il voit "Vous" pour son pret et "Un lecteur" pour les autres. Le bibliothecaire voit le nom et la carte avec un lien vers la fiche adherent.
- Actions : "Enregistrer un pret" pour gestionnaire/admin (grise si plus d'exemplaire), un message pour l'etudiant. La route du pret reverifie le droit de toute facon.
- Les infos du livre, la dispo et la 404 c'etait la partie de Mendrika, je les ai faites en meme temps parce que l'historique en avait besoin, Mendrika peut relire.
- J'avais fait une fiche adherent `/adherents/{id}` en plus. A la fusion du 08/12 on a garde celle de Mendrika (elle a aussi l'historique des prets), j'ai juste ajoute le controle des droits et cache le bouton Supprimer pour le gestionnaire.
