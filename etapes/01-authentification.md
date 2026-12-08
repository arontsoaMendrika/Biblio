# Besoin 1 sur 10 : Authentification

> Toute application commence par savoir qui est devant l'écran.

**Question à débattre à deux :** pourquoi ne jamais stocker un mot de passe en clair ?
Notez votre réponse dans `docs/journal.md`.

Les comptes servent aux étudiants et aux bibliothécaires. Le rôle est attribué de façon fiable lors de la création du compte et ne peut pas être choisi librement par l'utilisateur.

## Éléments à réaliser

- [ ] Inscription
- [x] Connexion et déconnexion
- [x] Mot de passe oublié
- [x] Session ou jeton (JWT)
- [x] Vérification de l'adresse e-mail

## Pièges à vérifier

- [x] Mot de passe jamais en clair en base (haché avec un algorithme adapté)
- [x] Jeton avec une date d'expiration
- [x] Message d'erreur de connexion non trop précis (pas de « e-mail inconnu »)
- [x] Limite de tentatives de connexion
- [ ] Secret JWT lu depuis la configuration, jamais écrit dans le code (pas de JWT chez nous, on utilise la session php, donc pas de secret a stocker)

## Critères d'acceptation

- [ ] Un nouvel utilisateur peut s'inscrire, se connecter, se déconnecter
- [x] Un mauvais mot de passe et un e-mail inexistant donnent le même message
- [x] Après la limite de tentatives, la connexion est temporairement refusée
- [x] Un jeton expiré est refusé
- [x] Ouvrir la base : aucun mot de passe lisible

## Répartition

- **Pilote : Mendrika**
- **Mendrika** : inscription, connexion, déconnexion, hachage, session ou jeton
- **Mandresy** : mot de passe oublié, vérification e-mail, limite de tentatives, tests
- **Revue croisée** : chacun relit le code de l'autre

## Livrables

- Code dans `src/`, tests dans `tests/`
- Une capture de chaque écran dans `docs/`
- Une ligne par décision dans `docs/journal.md`

## Note de Mandresy

- Fait par moi : mot de passe oublie (lien valable 1h, une seule fois), verification de l'email (lien 24h, bouton de confirmation), limite de tentatives (5 echecs en 15 min par email+ip, 20 par ip), tests dans `tests/test_01_auth.php`.
- J'ai du faire une connexion / deconnexion simple pour brancher la limite de tentatives et tester le reste. Mendrika garde l'inscription : a la fin de l'inscription il suffit d'appeler `envoyer_verification_email($utilisateur)` (dans `app/jetons.php`).
- Comptes de demo (mot de passe `Biblio2026!`) : admin@biblio.example, gestion@biblio.example, hery@univ.example, lalaina@univ.example, fanja@univ.example (pas encore verifie, c'etait fara avant la fusion avec le seed de Mendrika).
