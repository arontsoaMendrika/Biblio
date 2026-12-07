# Besoin 6 sur 10 : Formulaire

> Un formulaire transforme une intention en données fiables.

**Question à débattre à deux :** qui valide en dernier, le client ou le serveur ?

## Éléments à réaliser

- [ ] Champs adaptés à un ouvrage (titre, auteur, ISBN, année, catégorie, nombre d'exemplaires)
- [ ] Validation
- [ ] Messages d'erreur
- [ ] Valeurs par défaut
- [ ] Boutons annuler et enregistrer

Les formulaires de prêt ou de retour, s'ils sont inclus dans le périmètre, doivent aussi vérifier la disponibilité et les dates côté serveur.

## Pièges à vérifier

- [ ] Validation aussi côté serveur, pas seulement côté client
- [ ] Message d'erreur précis, au niveau du champ concerné
- [ ] Protection contre le double envoi (bouton désactivé pendant l'envoi)
- [ ] Saisie conservée après une erreur
- [ ] Formulaire long découpé en étapes ou en sections

## Critères d'acceptation

- [ ] Envoyer une requête directement au serveur avec des données invalides est refusé
- [ ] Un ISBN invalide et un nombre d'exemplaires négatif sont refusés côté serveur
- [ ] Chaque erreur dit quel champ et pourquoi
- [ ] Double clic rapide sur « Enregistrer » ne crée qu'une seule ligne
- [ ] Après une erreur, rien de ce qui était tapé n'a disparu
- [ ] « Annuler » ramène à l'écran précédent sans rien enregistrer

## Répartition

- **Pilote : Mendrika**
- **Mendrika** : formulaires de création et de modification d'ouvrage, validation serveur
- **Mandresy** : règles métier liées à la disponibilité/prêt, validation côté client et messages d'erreur
- **Revue croisée** : essayer de casser le formulaire (champs vides, textes trop longs, caractères spéciaux)
