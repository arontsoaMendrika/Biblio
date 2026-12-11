# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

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
| Adresse du dépôt Git | https://github.com/arontsoaMendrika/Biblio |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [ ] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** il reste trois trous qu'on connait et qu'on assume pour l'instant. (1) La limite du nombre de demandes de reinitialisation par adresse n'est pas faite : la limite de tentatives existe seulement sur la connexion (5 echecs par email+ip en 15 min, table `tentatives_connexion`). (2) L'ecran `/journal` est bien reserve a l'administrateur et pagine, mais il n'a pas encore les filtres par action, par utilisateur et par date. (3) Les echecs de connexion sont comptes dans `tentatives_connexion` mais pas recopies dans `journal_actions`, donc l'admin ne les voit pas dans le journal. On s'en occupe a l'etape 5 (controle qualite) si il reste du temps, sinon ca part dans la liste des fonctions non terminees du `README`.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | En cours | … |
| 2 | Alertes du tableau de bord | À faire | … |
| 3 | Préférences de l'utilisateur | À faire | … |
| 4 | Gestion de la perte de connexion | À faire | … |
| 5 | Contrôle qualité final | À faire | … |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 11/12/2026 | ETU 2 |
| Restauration d'un élément | [x] | 11/12/2026 | ETU 2 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 11/12/2026 | ETU 2 |
| Restauration et suppression définitive écrites dans le journal | [x] | 11/12/2026 | ETU 2 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 11/12/2026 | les deux |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

**Regle : la suppression logique ne descend jamais sur les lignes liees, donc la restauration n'a rien a remonter.**

Chez nous l'equivalent du client c'est l'adherent et l'equivalent de la commande c'est le pret
(table `emprunts`). Quand on met un adherent a la corbeille, on touche uniquement sa ligne
(`actif = 0` et `supprime_le` rempli) : ses prets restent dans la table, avec leur historique de
statuts. Pareil pour un livre. Du coup restaurer = remettre `supprime_le` a NULL, et tout ce qui
etait accroche est deja la, rien a reparer.

On a hesite avec la cascade (supprimer l'adherent -> ses prets passent aussi a la corbeille, et la
restauration les remonte). On l'a pas prise pour trois raisons :

1. Un pret est une trace comptable de la bibliotheque. Si on le cache parce que l'adherent est
   supprimer, les chiffres du tableau de bord et l'historique du livre changent tout seuls, et on
   ne comprend plus pourquoi « Prets sur la periode » a baisser d'un coup.
2. Avec la cascade il faut retenir quelles lignes ont ete cachees PAR la cascade et lesquelles
   l'etaient deja avant, sinon la restauration remonte des prets qu'un gestionnaire avait caches
   exprès. Ca demande une colonne de plus (ou une table) juste pour ca.
3. Le cote vue est plus simple a expliquer : la corbeille ne contient que ce qu'on a vraiment
   supprime, pas des lignes entrainees par autre chose.

Pour que ca tienne, deux garde-fous :

- on refuse de mettre a la corbeille un adherent qui a encore des prets en cours (il doit d'abord
  rendre ses livres), et un livre qui a des prets en cours ;
- la suppression definitive (admin) est refusee des qu'il y a au moins un pret dans l'historique,
  en cours ou rendu : la ligne liee resterait orpheline et on perdrait l'historique de l'autre
  cote. C'est verifie une 2e fois dans la transaction, au cas ou un pret arrive entre l'ecran de
  confirmation et le clic.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

…

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [ ] | … | … |
| Alerte de commandes en retard | [ ] | … | … |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [ ] | … | … |
| Lien de chaque alerte vers la liste filtrée correspondante | [ ] | … | … |
| Calcul des alertes réalisé côté base de données | [ ] | … | … |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : …
- Critère d'une commande en retard : …

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
…
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [ ] | … | … |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [ ] | … | … |
| Activation et désactivation des notifications | [ ] | … | … |
| Préférences enregistrées côté serveur | [ ] | … | … |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [ ] | … | … |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

…

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [ ] | … | … |
| Saisie du formulaire conservée après l'échec | [ ] | … | … |
| Bouton pour réessayer | [ ] | … | … |
| Détection de l'état en ligne ou hors ligne | [ ] | … | … |
| Aucun doublon créé lorsque l'utilisateur réessaie | [ ] | … | … |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

…

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

…

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [ ] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [ ] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** …

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan final du projet

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** …

**Points à reprendre avec l'enseignant :** …
