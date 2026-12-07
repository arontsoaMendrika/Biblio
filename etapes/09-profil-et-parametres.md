# Besoin 9 sur 10 : Profil et paramètres

> L'utilisateur garde la main sur son compte.

**Question à débattre à deux :** quelles modifications exigent de retaper le mot de passe ? Faites la liste dans `docs/journal.md`.

## Éléments à réaliser

- [ ] Informations personnelles
- [ ] Changement de mot de passe
- [ ] Préférences
- [ ] Langue
- [ ] Notifications

## Pièges à vérifier

- [ ] Changement de mot de passe : l'ancien est vérifié d'abord
- [ ] Le rôle n'est pas modifiable depuis le profil
- [ ] Les préférences sont enregistrées en base, pas perdues à la déconnexion
- [ ] Changement d'e-mail avec vérification de la nouvelle adresse
- [ ] Tous les paramètres au même endroit, pas éparpillés

## Critères d'acceptation

- [ ] Changer le mot de passe avec un mauvais ancien mot de passe est refusé
- [ ] Envoyer le champ « rôle » dans la requête de modification du profil est ignoré
- [ ] Se déconnecter puis se reconnecter retrouve la langue et les préférences
- [ ] La nouvelle adresse e-mail n'est active qu'après vérification
- [ ] Une seule page « Paramètres » regroupe tout

## Répartition

- **Pilote : Mendrika**
- **Mendrika** : informations personnelles, changement de mot de passe, protection du rôle
- **Mandresy** : préférences, langue, notifications, changement d'e-mail
- **Revue croisée** : tenter de s'octroyer le rôle admin depuis le profil
