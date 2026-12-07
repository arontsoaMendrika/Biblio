# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) |  RAKOTONDRATSIMA Mendrika Arontsoa |
| ETU 1 (numéro étudiant du membre 1) | ETU004081 |
| Membre 2 (nom, prénom) | RANOMENJANAHARY Mandresy Ally |
| ETU 2 (numéro étudiant du membre 2) | ETU004342 |
| Contexte choisi (gargote, papeterie, autre) | bibliothèque universitaire |
| Nom du projet | Biblio |
| Adresse du dépôt Git | https://github.com/arontsoaMendrika/Biblio |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé  | 07/12/2026 |
| 2 | Environnement installé | Terminé | 07/12/2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 07/12/2026 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 07/12/2026 |
| 5 | Modèle de données et base SQLite | À faire | 07/12/2026 |
| 6 | Première entité de bout en bout (clients) | À faire | 07/12/2026 |
| 7 | Authentification et rôles | À faire | 07/12/2026 |
| 8 | Maquettes et retours visuels | À faire | 07/12/2026 |
| 9 | Jalon de fin de séance | À faire | 07/12/2026 |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** répartition selon les fonctionnalités

**Difficultés rencontrées :** on n'a pas encore commencé mais au niveau de la distribution des taches 

---

## Étape 2 : Environnement

- [x] PHP installé (version :  8.4.1)
- [x] Composer installé (version :  2.9.8)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :**

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : minimal / ~~squelette~~ (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**
1. Le navigateur envoie une requête (par exemple GET /livre/5) au serveur PHP
2. Le serveur exécute public/index.php ; Flight compare l'URL aux routes déclarées avec Flight::route()
3. La fonction de la route correspondante s'exécute (ici avec @id = 5) et sa sortie est renvoyée au navigateur comme réponse

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Consulter et rechercher le catalogue | Oui | Oui | Oui | Oui |
| Voir le détail d'un livre | Oui | Oui | Oui | Oui |
| S'inscrire / se connecter | Oui | Non(deja connecte) | Non | Non |
| Voir ses propres emprunts | Non | Oui | Oui | Oui |
| Réserver un livre | Non | Oui | Oui | Oui |
| Ajouter / modifier un livre | Non | Non | Oui | Oui |
| Supprimer un livre | Non | Non | Non | Oui |
| Enregistrer un emprunt ou un retour | Non | Non | Oui | Oui |
| Gérer les adhérents (liste, création, modification) | Non | Non | Oui | Oui |
| Supprimer un adhérent | Non | Non | Non | Oui |
| Gérer les comptes et les rôles| Non | Non | Non | Oui |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Comment Flight associe-t-il une URL à une fonction (routage) ? | `Flight::route('/livre/@id', fonction)` déclare un modèle d'URL. Quand une requête arrive, Flight compare l'URL et la méthode HTTP aux routes dans l'ordre de déclaration et exécute la première qui correspond. Les parties comme `@id` sont passées en paramètres à la fonction. Si aucune route ne correspond, Flight déclenche une erreur 404. `Flight::start()` lance ce traitement. | Documentation officielle FlightPHP : https://docs.flightphp.com |
| Quelle différence entre GET et POST, et comment lire les données envoyées ? | GET place les paramètres dans l'URL ; il sert à lire et à consulter (liste, détail, recherche). POST envoie les données dans le corps de la requête ; il sert à créer, modifier ou supprimer. Avec Flight, on lit les données par `Flight::request()->query` pour GET et `Flight::request()->data` pour POST. On ne modifie jamais la base avec une requête GET. | Documentation FlightPHP (section Requests) : https://docs.flightphp.com ; MDN, méthodes HTTP : https://developer.mozilla.org |
| Comment accéder à SQLite avec PDO ? | On crée `new PDO('sqlite:database.sqlite')` et on active les exceptions avec `PDO::ATTR_ERRMODE`. Il faut exécuter `PRAGMA foreign_keys = ON` à chaque connexion, car SQLite ne vérifie pas les clés étrangères par défaut. On exécute les requêtes avec `prepare()` puis `execute()`, et on récupère les résultats avec `fetch()` ou `fetchAll()`. | Manuel PHP, PDO : https://www.php.net/manual/fr/book.pdo.php ; SQLite, clés étrangères : https://www.sqlite.org/foreignkeys.html |
| Comment se protéger de l'injection SQL ? | Ne jamais concaténer une valeur utilisateur dans une requête. On écrit une requête préparée avec des paramètres (`WHERE id = :id`) et on passe les valeurs à `execute()`. Le moteur traite alors les valeurs comme des données et jamais comme du code SQL. Cela vaut aussi pour `LIMIT` et `OFFSET` de la pagination, qu'on convertit en entiers. | Manuel PHP, requêtes préparées : https://www.php.net/manual/fr/pdo.prepared-statements.php |
| Comment stocker et vérifier un mot de passe de façon sûre ? | On ne stocke jamais le mot de passe en clair. `password_hash($mdp, PASSWORD_DEFAULT)` produit un hachage avec sel intégré, qu'on enregistre en base. À la connexion, `password_verify($saisi, $hash)` compare sans jamais retrouver le mot de passe d'origine. Ces fonctions choisissent l'algorithme à jour, ce qui évite d'écrire son propre hachage. | Manuel PHP, `password_hash` : https://www.php.net/manual/fr/function.password-hash.php |
| Comment gérer une session de connexion et les rôles ? | Après la connexion, on appelle `session_start()` et on enregistre l'identifiant et le rôle dans `$_SESSION`. À chaque route protégée, on vérifie que l'utilisateur est connecté et que son rôle suffit, sinon on redirige vers la connexion (401) ou on répond 403. À la déconnexion, on vide `$_SESSION` et on détruit la session. On régénère l'identifiant de session à la connexion avec `session_regenerate_id(true)`. | Manuel PHP, sessions : https://www.php.net/manual/fr/book.session.php |
| Comment éviter les failles XSS dans les pages affichées ? | Toute donnée venant d'un utilisateur ou de la base doit être échappée avant d'être affichée en HTML, avec `htmlspecialchars($texte, ENT_QUOTES, 'UTF-8')`. Sans cela, un titre contenant `<script>` pourrait s'exécuter chez les autres visiteurs. On valide aussi les entrées côté serveur, car la validation du navigateur se contourne facilement. | Manuel PHP, `htmlspecialchars` : https://www.php.net/manual/fr/function.htmlspecialchars.php ; OWASP : https://owasp.org |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**
Six entités : `auteurs`, `categories`, `livres`, `adherents`, `utilisateurs`, `emprunts`. Les « clients » du cahier des charges correspondent aux `adherents` de la bibliothèque. Le schéma est dans `docs/modele.md`.

- **Clés primaires** : un `id INTEGER PRIMARY KEY AUTOINCREMENT` dans chaque table.
- **Clés étrangères** : `livres` référence `auteurs` et `categories` ; `emprunts` référence `adherents` et `livres` ; `utilisateurs` référence `adherents` (facultatif). `PRAGMA foreign_keys = ON` est exécuté à chaque connexion PDO, car SQLite ne vérifie pas les clés étrangères par défaut.
- **Unicité** : `numero_carte` et `email` (adherents), `email` (utilisateurs), `nom` (categories).
- **Contraintes `CHECK`** : le rôle vaut `utilisateur`, `gestionnaire` ou `administrateur` ; `actif` vaut 0 ou 1.
- **Suppression logique pour les adhérents** (colonne `actif`) : une suppression physique casserait l'historique de leurs emprunts. Les livres et les emprunts référencés ne peuvent pas être supprimés, car la clé étrangère le refuse.
- **Disponibilité d'un livre non stockée** : elle se calcule (exemplaires moins emprunts non rendus, c'est-à-dire `date_retour_effective IS NULL`), pour éviter qu'un compteur et les emprunts se contredisent.
- **Dates** : stockées en texte au format `AAAA-MM-JJ`.
- **Mots de passe** : stockés uniquement sous forme de hachage (`password_hash`), jamais en clair.
- **Création de la base** : par script (`php database/init.php`), qui supprime et recrée `database.sqlite` à partir de `schema.sql` et `seed.sql`. La base n'est pas versionnée (`.gitignore`).



**Difficultés rencontrées :** le fichier `database/init.php` était vide au départ, donc le script ne produisait aucun message ; nous avons compris qu'il fallait y coller le code et l'enregistrer. Ensuite, l'erreur `FOREIGN KEY constraint failed` est apparue : une ligne de `seed.sql` référençait un identifiant inexistant dans la table parente. Elle prouvait que `PRAGMA foreign_keys = ON` fonctionnait. Nous avons localisé la ligne avec `PRAGMA foreign_key_check` puis corrigé les identifiants dans seed.sql

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [ ] | … | … |
| Pagination | [ ] | … | … |
| Détail | [ ] | … | … |
| Page 404 pour un identifiant inexistant | [ ] | … | … |
| Formulaire de création avec validation côté serveur | [ ] | … | … |
| Modification | [ ] | … | … |
| Suppression avec confirmation | [ ] | … | … |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

…

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [ ] | … | … |
| Connexion avec mot de passe haché | [ ] | … | … |
| Déconnexion | [ ] | … | … |
| Protection des pages selon le rôle | [ ] | … | … |
| Contrôle des droits sur chaque route | [ ] | … | … |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

…

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ] Messages de succès et d'erreur présents
- [ ] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [ ] Base SQLite créée par script
- [ ] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | … |
| Membre 2 | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
