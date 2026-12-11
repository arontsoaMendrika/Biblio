# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | arontsoaMendrika |
| ETU 1 (numéro étudiant du membre 1) | ETU004081 |
| Membre 2 (user git) | mandresyally |
| ETU 2 (numéro étudiant du membre 2) | ETU004342 |
| Contexte choisi (gargote, papeterie, autre) | bibliotheque universitaire |
| Nom du projet | Biblio |
| Adresse du dépôt Git | https://github.com/arontsoaMendrika/Biblio  |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [ ] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [ ] Tri, recherche et filtres fonctionnent côté serveur
- [ ] La suppression logique (`deleted_at`) fonctionne
- [ ] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [ ] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** ajout et modification des livres ; tri dans le catalogue ; suppression logique (`deleted_at`) ; chiffres et graphiques du tableau de bord ; indicateur de chargement ; mise à jour du `README`.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | En cours | … |
| 2 | Vérification de l'adresse e-mail | En cours | … |
| 3 | Journal des actions sensibles | En cours | … |
| 4 | Historique des changements de statut des commandes | Terminé | 11/12/2026 |
| 5 | Tests de sécurité de la partie 1 | En cours | … |
| 6 | Jalon de la partie 1 | À faire | … |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 07/12/2026 | ETU 2 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 07/12/2026 | ETU 2 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 07/12/2026 | ETU 2 |
| Page de saisie du nouveau mot de passe | [x] | 07/12/2026 | ETU 2 |
| Jeton à usage unique, invalidé après emploi | [x] | 07/12/2026 | ETU 2 |
| Message identique que le compte existe ou non | [x] | 07/12/2026 | ETU 2 |
| Limite du nombre de demandes par adresse ou par période | [ ] | … | … |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 1 heure, pour laisser le temps de consulter le message tout en limitant la durée d'utilisation d'un lien intercepté.
- Jeton stocké en clair ou haché, avec la raison : le jeton est haché en SHA-256 dans la base; seul le jeton envoyé par e-mail peut être présenté, ce qui évite qu'une lecture de la base fournisse directement un lien utilisable.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : envoi simulé dans storage/mails.log; le lien est copié depuis le fichier car le projet local n'utilise pas de serveur SMTP.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

- Le jeton expire pour limiter la durée pendant laquelle un lien intercepté reste utilisable.
- Il ne peut servir qu'une fois, afin qu'un lien déjà consommé ne permette pas un autre changement de mot de passe.
- Après expiration ou utilisation, il faut demander un nouveau lien.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 07/12/2026 | ETU 2 |
| Lien de vérification envoyé à l'inscription | [ ] | … | … |
| Renvoi possible du lien | [x] | 08/12/2026 | les deux |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 08/12/2026 | les deux |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 07/12/2026 | ETU 2 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 07/12/2026 | ETU 2 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Un compte non vérifié ne peut pas se connecter, donc les fonctions réservées aux comptes connectés sont bloquées. Après saisie du bon mot de passe, un nouveau lien de vérification est envoyé. Cela évite qu'un compte soit utilisé avec une adresse dont la propriété n'est pas prouvée.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 07/12/2026 | ETU 2 |
| Connexions échouées enregistrées | [ ] | … | … |
| Suppressions (logiques et définitives) enregistrées | [x] | 08/12/2026 | ETU 2 |
| Changements de rôle enregistrés | [ ] | … | … |
| Écran `/admin/journal` réservé à l'administrateur | [ ] | … | … |
| Liste paginée avec filtre par action, utilisateur et date | [ ] | … | … |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 07/12/2026 | ETU 2 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| Suppression définitive d'un livre | L'action est irréversible : garder qui l'a faite, quand et sur quel livre |
| Désactivation d'un adhérent (suppression logique) | L'adhérent disparaît des listes : pouvoir retrouver le responsable et la date |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 11/12/2026 | ETU 1 |
| Enregistrement automatique à chaque changement de statut | [x] | 11/12/2026 | ETU 1 |
| Affichage chronologique dans le détail d'une commande | [x] | 11/12/2026 | ETU 1 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 11/12/2026 | ETU 1 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| Aucun (création du prêt) | En cours | Gestionnaire ou administrateur |
| En cours | Rendu | Gestionnaire ou administrateur |
| En retard | Rendu | Gestionnaire ou administrateur |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Refusé (test automatique réussi) |
| Jeton de réinitialisation déjà utilisé | Refusé | Refusé (test automatique réussi) |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Même message (test automatique réussi) |
| Plusieurs demandes rapprochées | Limite appliquée | Échec : aucune limite, 8 demandes ont produit 8 mails |
| Accès au journal avec un compte non administrateur | Refus (403) | Refus 403 (testé avec le gestionnaire) |
| Changement de statut non autorisé par un utilisateur | Refus | Refus 403 (testé avec un étudiant) |

**Autres tests réalisés :** suite `php tests/run.php` (76 réussis, 2 échecs sur `/ping` et la zone de chargement, 8 en attente) ; retour d'un prêt avec vérification de l'historique ; connexion d'un compte non vérifié refusée avec envoi d'un nouveau lien.

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | Codex | Comparer les cases du mot de passe oublié aux fonctions présentes | Lecture du code, de l'historique Git et des scénarios existants; tests non rejoués et revue par les deux membres à confirmer | Six fonctions présentes cochées; la limite de demandes reste à faire |
| 1 | Codex | Documenter les choix actuels de réinitialisation du mot de passe | Lecture de app/jetons.php, app/mail.php et des scénarios existants; les tests n'ont pas été rejoués pour cette séance | Complété les trois choix et l'explication |
| 4 | Codex | Décrire les transitions de statut déjà mises en place | Comparaison avec les transitions du modèle; revue du binôme encore à faire | Complété uniquement le tableau des transitions, sans cocher les validations |
| 4 | Codex | Ajouter l'historique des états des prêts par petites étapes | Vérification de syntaxe PHP, initialisation d'une base temporaire et lancement local; revue fonctionnelle à faire par les deux membres | Voir `docs/rapport-travail-niveau3-partie1.md`; étape laissée en cours |
| Prérequis niveau 2 | Codex | Corriger la page catalogue `/livres` absente | Syntaxe PHP et réponses HTTP du catalogue, de sa recherche partielle et d'une fiche livre vérifiées | Voir `docs/rapport-travail-niveau3-partie1.md` |
| 1 à 5 | Claude | Vérifier quelles cases correspondent au projet et remplir ce fichier | Lecture du code et de l'historique Git, tests automatiques et essais sur une copie du projet ; revue par les deux membres à faire | Cases et résultats mis à jour |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | … | Marqué les fonctions de réinitialisation présentes dans le projet (ETU 2, le 07/12) | Implémenter la limite de demandes et confirmer les essais/revue par les deux membres | Aucun |
| 11/12/2026 | … | Documenté la durée, le hachage et l'envoi simulé du lien de réinitialisation | Revue et essais par les deux membres; ajouter une limite de demandes de réinitialisation, absente de la route actuelle | Aucun |
| 11/12/2026 | … | Ajout des transitions autorisées dans le tableau de l'étape 4 | Revue et essais par les deux membres | Aucun |
| 11/12/2026 | … | Première tranche de l'historique des statuts de prêt et affichage sur le détail | Revue et essais par les deux membres, puis mise à jour des cases de l'étape 4 | Aucun |
| 11/12/2026 | … | Rétablissement des routes et pages publiques du catalogue et des fiches livre | Revue du binôme et validation des fonctions du prérequis de niveau 2 | Aucun |
| 11/12/2026 | … | Vérification des cases avec le code et résultats des tests de sécurité | Limite des demandes, inscription, journal complet (échecs de connexion, rôles, filtres, `/admin/journal`) | Aucun |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Adhérents, prêts, connexion, catalogue, historique des statuts |
| Membre 2 (ETU 2) | Mot de passe oublié, vérification de l'e-mail, droits, journal, paramètres, tests |

---

## Bilan de la partie 1

**Points réussis :** …

**Difficultés principales :** …

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** …

**Points à reprendre avec l'enseignant :** …
