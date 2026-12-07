# Besoin 6 sur 10 : Formulaire

> Un formulaire transforme une intention en données fiables.

**Question à débattre à deux :** qui valide en dernier, le client ou le serveur ?

## Éléments à réaliser

- [ ] Champs adaptés à un ouvrage (titre, auteur, ISBN, année, catégorie, nombre d'exemplaires)
- [x] Validation
- [x] Messages d'erreur
- [x] Valeurs par défaut
- [x] Boutons annuler et enregistrer

Les formulaires de prêt ou de retour, s'ils sont inclus dans le périmètre, doivent aussi vérifier la disponibilité et les dates côté serveur.

## Pièges à vérifier

- [x] Validation aussi côté serveur, pas seulement côté client
- [x] Message d'erreur précis, au niveau du champ concerné
- [x] Protection contre le double envoi (bouton désactivé pendant l'envoi)
- [x] Saisie conservée après une erreur
- [ ] Formulaire long découpé en étapes ou en sections

## Critères d'acceptation

- [x] Envoyer une requête directement au serveur avec des données invalides est refusé
- [ ] Un ISBN invalide et un nombre d'exemplaires négatif sont refusés côté serveur
- [x] Chaque erreur dit quel champ et pourquoi
- [x] Double clic rapide sur « Enregistrer » ne crée qu'une seule ligne
- [x] Après une erreur, rien de ce qui était tapé n'a disparu
- [x] « Annuler » ramène à l'écran précédent sans rien enregistrer

## Répartition

- **Pilote : Mendrika**
- **Mendrika** : formulaires de création et de modification d'ouvrage, validation serveur
- **Mandresy** : règles métier liées à la disponibilité/prêt, validation côté client et messages d'erreur
- **Revue croisée** : essayer de casser le formulaire (champs vides, textes trop longs, caractères spéciaux)

## Note de Mandresy

- Ma partie : le formulaire de pret (`/emprunts/nouveau`) avec toutes les regles metier verifiees cote serveur (`valider_pret()` dans app/emprunts.php) :
  livre existant et avec un exemplaire libre, carte au bon format / existante / active, pas de pret en retard, 3 prets max, pas deux fois le meme livre, date de retour entre demain et +30 jours. Le retour d'un livre (`POST /emprunts/{id}/retour`) refuse un deuxieme retour.
- Verification + ecriture dans une transaction `BEGIN IMMEDIATE` : deux bibliothecaires peuvent pas preter le dernier exemplaire en meme temps.
- Validation cote navigateur dans `public/js/app.js` (attributs `data-message-*` sur les champs) : meme endroit et meme style que les erreurs du serveur, focus sur le premier champ faux. Elle est reutilisable pour le formulaire des ouvrages de Mendrika, il suffit de mettre `data-valider` sur le form.
- Double envoi : bouton desactive en js + jeton unique par formulaire cote serveur (un 2e envoi renvoie sur le pret deja cree).
- Les cases cochees au dessus sont valables pour le formulaire de pret. Reste a Mendrika : le formulaire des ouvrages (ISBN invalide, exemplaires negatifs...).
