# Besoin 5 sur 10 : Détail

> Le détail relie un élément à tout son contexte.

**Question à débattre à deux :** quelles données liées afficher sans ralentir la page ?

## Éléments à réaliser

- [ ] Informations principales d'un ouvrage (titre, auteur, ISBN, catégorie)
- [ ] Données liées utiles (exemplaires et disponibilité)
- [ ] Historique pertinent des prêts, sans exposer les données personnelles des étudiants
- [ ] Actions possibles selon le rôle (emprunter si autorisé, gérer l'ouvrage côté bibliothécaire)
- [ ] Retour au catalogue en conservant recherche et filtres

## Pièges à vérifier

- [ ] Identifiant inexistant géré (message ou 404, pas une erreur technique)
- [ ] Pas de requêtes multiples pour une seule page (problème N+1)
- [ ] Aucune donnée sensible exposée (hash de mot de passe, champs internes)
- [ ] Actions visibles seulement si l'utilisateur en a le droit
- [ ] Adresse de la page partageable (l'id est dans l'adresse)

## Critères d'acceptation

- [ ] Ouvrir la fiche d'un ouvrage avec un id inexistant affiche un message clair
- [ ] Compter les requêtes d'une page de détail : nombre constant, indépendant du nombre de données liées
- [ ] Copier l'adresse dans un autre onglet ouvre le même détail
- [ ] Un étudiant ne voit pas les informations personnelles d'autres emprunteurs
- [ ] Le bouton « Retour au catalogue » conserve les filtres du besoin 4

## Répartition

- **Pilote : Mandresy**
- **Mendrika** : informations de l'ouvrage, exemplaires et disponibilité, gestion de l'id inexistant
- **Mandresy** : historique des prêts, actions selon les droits, optimisation des requêtes
- **Revue croisée** : relire la liste des champs renvoyés par le serveur
