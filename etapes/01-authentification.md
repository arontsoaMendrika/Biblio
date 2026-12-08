# Besoin 1 sur 10 : Authentification

> Toute application commence par savoir qui est devant l'écran.

**Question à débattre à deux :** pourquoi ne jamais stocker un mot de passe en clair ?
Notez votre réponse dans `docs/journal.md`.

Les comptes servent aux étudiants et aux bibliothécaires. Le rôle est attribué de façon fiable lors de la création du compte et ne peut pas être choisi librement par l'utilisateur.

## Éléments à réaliser

- [ ] Inscription
- [ ] Connexion et déconnexion (Mendrika, a faire)
- [x] Mot de passe oublié
- [ ] Session ou jeton (JWT) (Mendrika : la session est ouverte au demarrage, reste a la remplir a la connexion et l'expiration)
- [x] Vérification de l'adresse e-mail

## Pièges à vérifier

- [x] Mot de passe jamais en clair en base (haché avec un algorithme adapté)
- [x] Jeton avec une date d'expiration
- [ ] Message d'erreur de connexion non trop précis (pas de « e-mail inconnu ») (dans la connexion de Mendrika)
- [x] Limite de tentatives de connexion (fonctions de Mandresy, a appeler dans la connexion de Mendrika)
- [ ] Secret JWT lu depuis la configuration, jamais écrit dans le code (pas de JWT chez nous, on utilise la session php, donc pas de secret a stocker)

## Critères d'acceptation

- [ ] Un nouvel utilisateur peut s'inscrire, se connecter, se déconnecter
- [ ] Un mauvais mot de passe et un e-mail inexistant donnent le même message (a verifier sur la connexion de Mendrika)
- [ ] Après la limite de tentatives, la connexion est temporairement refusée (les fonctions sont testees, la page de connexion est a Mendrika)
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
- J'avais fait une connexion / deconnexion simple pour brancher la limite de tentatives. Elle est enlevee depuis le 08/12 : la connexion, la deconnexion et l'inscription sont a Mendrika. Ce que sa page doit appeler est ecrit en haut de `app/routes/auth.php` (`minutes_blocage()`, `noter_echec()`, `effacer_echecs()`, `envoyer_verification_email()`), et a la fin de l'inscription il suffit d'appeler `envoyer_verification_email($utilisateur)` (dans `app/jetons.php`).
- Les tests de la limite de tentatives appellent ces fonctions directement. Les 2 tests qui passent par la page de connexion sont en « attente ».
- Comptes de demo (mot de passe `Biblio2026!`) : admin@biblio.example, gestion@biblio.example, hery@univ.example, lalaina@univ.example, fanja@univ.example (pas encore verifie, c'etait fara avant la fusion avec le seed de Mendrika).
