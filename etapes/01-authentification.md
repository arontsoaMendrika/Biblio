# Besoin 1 sur 10 : Authentification

> Toute application commence par savoir qui est devant l'écran.

**Question à débattre à deux :** pourquoi ne jamais stocker un mot de passe en clair ?
Notez votre réponse dans `docs/journal.md`.

Les comptes servent aux étudiants et aux bibliothécaires. Le rôle est attribué de façon fiable lors de la création du compte et ne peut pas être choisi librement par l'utilisateur.

## Éléments à réaliser

- [ ] Inscription
- [ ] Connexion et déconnexion
- [ ] Mot de passe oublié
- [ ] Session ou jeton (JWT)
- [ ] Vérification de l'adresse e-mail

## Pièges à vérifier

- [ ] Mot de passe jamais en clair en base (haché avec un algorithme adapté)
- [ ] Jeton avec une date d'expiration
- [ ] Message d'erreur de connexion non trop précis (pas de « e-mail inconnu »)
- [ ] Limite de tentatives de connexion
- [ ] Secret JWT lu depuis la configuration, jamais écrit dans le code

## Critères d'acceptation

- [ ] Un nouvel utilisateur peut s'inscrire, se connecter, se déconnecter
- [ ] Un mauvais mot de passe et un e-mail inexistant donnent le même message
- [ ] Après la limite de tentatives, la connexion est temporairement refusée
- [ ] Un jeton expiré est refusé
- [ ] Ouvrir la base : aucun mot de passe lisible

## Répartition

- **Pilote : Mendrika**
- **Mendrika** : inscription, connexion, déconnexion, hachage, session ou jeton
- **Mandresy** : mot de passe oublié, vérification e-mail, limite de tentatives, tests
- **Revue croisée** : chacun relit le code de l'autre

## Livrables

- Code dans `src/`, tests dans `tests/`
- Une capture de chaque écran dans `docs/`
- Une ligne par décision dans `docs/journal.md`
