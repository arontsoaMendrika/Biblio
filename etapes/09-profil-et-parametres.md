# Besoin 9 sur 10 : Profil et paramètres

> L'utilisateur garde la main sur son compte.

**Question à débattre à deux :** quelles modifications exigent de retaper le mot de passe ? Faites la liste dans `docs/journal.md`.

## Éléments à réaliser

- [ ] Informations personnelles
- [ ] Changement de mot de passe
- [x] Préférences
- [x] Langue
- [x] Notifications

## Pièges à vérifier

- [ ] Changement de mot de passe : l'ancien est vérifié d'abord
- [x] Le rôle n'est pas modifiable depuis le profil
- [x] Les préférences sont enregistrées en base, pas perdues à la déconnexion
- [x] Changement d'e-mail avec vérification de la nouvelle adresse
- [x] Tous les paramètres au même endroit, pas éparpillés

## Critères d'acceptation

- [ ] Changer le mot de passe avec un mauvais ancien mot de passe est refusé
- [x] Envoyer le champ « rôle » dans la requête de modification du profil est ignoré
- [x] Se déconnecter puis se reconnecter retrouve la langue et les préférences
- [x] La nouvelle adresse e-mail n'est active qu'après vérification
- [x] Une seule page « Paramètres » regroupe tout

## Répartition

- **Pilote : Mendrika**
- **Mendrika** : informations personnelles, changement de mot de passe, protection du rôle
- **Mandresy** : préférences, langue, notifications, changement d'e-mail
- **Revue croisée** : tenter de s'octroyer le rôle admin depuis le profil

## Note de Mandresy

- Page unique `/parametres` avec 3 sections pour l'instant : Mon compte (email + changement d'email), Preferences (langue fr/en, lignes par page 10/20/50), Notifications (rappel 2 jours avant, alerte de retard). Mendrika ajoute "Informations personnelles" et "Mot de passe" a la meme page (l'endroit est marque dans `app/views/parametres/index.php`).
- Preferences stockees dans la table `utilisateurs` (colonnes `langue`, `par_page`, `notif_rappel`, `notif_retard`), donc retrouvees apres deconnexion. Les requetes UPDATE ne touchent que ces colonnes : un champ `role` envoye est jamais lu.
- Langue : `t()` dans `app/langue.php`, seuls le menu, l'entete et les titres de Parametres sont traduits pour le moment (c'est dit sur la page).
- Changement d'email : mot de passe actuel obligatoire, lien envoye sur la nouvelle adresse (24h), l'ancienne adresse est prevenue et reste active jusqu'au clic. Colonne `email_en_attente`.
- Notifications : `php scripts/rappels.php` a lancer une fois par jour (planificateur de taches), il respecte les cases cochees.
