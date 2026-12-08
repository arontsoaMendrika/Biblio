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
- [x] Protection contre le double envoi (bouton désactivé pendant l'envoi) (bouton desactive par `app.js` via `data-chargement`)
- [x] Saisie conservée après une erreur
- [ ] Formulaire long découpé en étapes ou en sections

## Critères d'acceptation

- [x] Envoyer une requête directement au serveur avec des données invalides est refusé
- [ ] Un ISBN invalide et un nombre d'exemplaires négatif sont refusés côté serveur
- [x] Chaque erreur dit quel champ et pourquoi
- [ ] Double clic rapide sur « Enregistrer » ne crée qu'une seule ligne (plus de jeton cote serveur dans le formulaire de pret de Mendrika, pas reteste)
- [x] Après une erreur, rien de ce qui était tapé n'a disparu
- [x] « Annuler » ramène à l'écran précédent sans rien enregistrer

## Répartition

- **Pilote : Mendrika**
- **Mendrika** : formulaires de création et de modification d'ouvrage, validation serveur
- **Mandresy** : règles métier liées à la disponibilité/prêt, validation côté client et messages d'erreur
- **Revue croisée** : essayer de casser le formulaire (champs vides, textes trop longs, caractères spéciaux)

## Note de Mandresy

- Le formulaire de pret et le retour sont maintenant ceux de Mendrika (branche `feature/emprunts` fusionnee le 08/12) : `Validation::emprunt()` verifie les memes regles (exemplaire libre, carte au bon format / existante / active, pas de retard, 3 prets max, pas deux fois le meme livre, date entre demain et +30 jours), et `EmpruntModel::creer()` reverifie le stock dans une transaction. Mon formulaire, `valider_pret()` et le jeton anti double envoi sont enleves (doublons). Les tests de `tests/test_06_prets.php` verifient ces regles sur ses pages + les droits.
- Le retour marche pas encore chez Mendrika (route `/rendre` vers une methode `rendre()` qui existe pas, le bouton envoie sur `/retour`), le test est en « attente ».
- Validation cote navigateur dans `public/js/app.js` (attributs `data-message-*` sur les champs) : meme endroit et meme style que les erreurs du serveur, focus sur le premier champ faux. Elle est reutilisable pour le formulaire des ouvrages de Mendrika, il suffit de mettre `data-valider` sur le form.
- Double envoi : le bouton est desactive en js (`data-chargement`). Le jeton unique cote serveur etait dans mon formulaire, il est parti avec.
- Les cases cochees au dessus sont valables pour le formulaire de pret (celui de Mendrika maintenant). Reste a Mendrika : le formulaire des ouvrages (ISBN invalide, exemplaires negatifs...).
