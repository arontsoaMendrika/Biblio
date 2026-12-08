# Biblio (FlightPHP + SQLite) : plan du travail restant

**Binôme**
- **M1** : RAKOTONDRATSIMA Mendrika Arontsoa, ETU004081
- **M2** : RANOMENJANAHARY Mandresy Ally, ETU004342

**Dépôt** : https://github.com/arontsoaMendrika/Biblio
**Sources utilisées pour ce plan** : le cahier des charges, le document « Besoins fondamentaux », le récapitulatif, le fichier de suivi, le code de `Biblio.zip` et le squelette de `exemplaire.zip`.

> **Objectif du projet** : couvrir les **10 besoins fondamentaux** (authentification, autorisation, navigation, liste, détail, formulaire, suppression, tableau de bord, profil, retour utilisateur) **et éviter les pièges listés pour chacun**. Le contexte « bibliothèque » n'est qu'un support. Chaque section ci-dessous est reliée à un besoin.

---

## 0. État des lieux (ce que j'ai constaté dans votre code)

### Déjà fait
- Base SQLite : 6 tables avec clés étrangères, `CHECK` et `UNIQUE`. Elle est créée par `php database/init.php`.
- Adhérents : liste paginée, détail, page 404 réelle, échappement avec `e()`, requêtes préparées, identifiant restreint aux chiffres dans la route.
- Étapes 1 à 4 du suivi remplies (droits par rôle et 7 pistes de recherche).

### Problèmes à corriger tout de suite (ils vous coûteraient des points)

| # | Problème constaté | Pourquoi c'est grave | Correction |
|---|---|---|---|
| 1 | `vendor/` est **suivi par Git** (des centaines de fichiers dans `git ls-files`) alors que `.gitignore` le contient | Le `.gitignore` n'agit pas sur les fichiers déjà suivis. Le dépôt est pollué et contredit l'étape 1 du suivi. | `git rm -r --cached vendor` puis commit |
| 2 | `public/index.php` contient `$parPage = 1;` | Valeur de test. Chaque page n'affiche qu'un adhérent. | Remettre `10` (ou une constante de config) |
| 3 | Deux fichiers `database.sqlite` : un à la racine, un dans `database/` | `db.php` utilise celui de la racine. L'autre est un résidu. | Supprimer celui de `database/`. Choisir un seul chemin, mis dans la config (voir 3.2). |
| 4 | `.gitignore` ne contient que `database.sqlite` | `database/database.sqlite` serait quand même suivi | Utiliser `*.sqlite` |
| 5 | Branches mal alignées : `main` = `618711d`, `dev` = `dd8809c`, `feature/adherents-crud` = `b8b9f23` | `dev` n'a pas encore la liste des adhérents | Pull Request `feature/adherents-crud` → `dev` (voir section 2) |
| 6 | `seed.sql` : les livres n'ont ni `isbn` ni `exemplaires`, et il n'y a que 2 adhérents | Impossible de tester la pagination, la disponibilité ou la recherche | Voir 3.3 |
| 7 | Pas de `README` | Case non cochée à l'étape 9, et livrable obligatoire | Voir section 8 |
| 8 | Le fichier de suivi contient des incohérences | Voir section 9 | Corriger avant de le rendre |

---

## 1. Ce que dit le cahier des charges et qui n'est pas encore tranché

Ces points doivent être **décidés et justifiés** dans la note de recherche. Le cahier demande de signaler les points ouverts.

| Point | Cahier des charges | Votre modèle actuel | Décision à prendre |
|---|---|---|---|
| Rôle « Utilisateur » | Employé qui saisit les commandes | Dans votre tableau de droits, c'est un lecteur : il réserve et voit ses emprunts. Le gestionnaire enregistre les emprunts. | **Recommandation** : garder votre version (contexte universitaire) et l'écrire noir sur blanc comme adaptation du cahier. |
| Commande / ligne de commande | `Order` + `OrderLine` (une commande contient plusieurs lignes) | `emprunts` : un emprunt = un livre | **Recommandation** : garder la version simple, la justifier, la lister dans « points ouverts ». Si le temps le permet : `emprunts` (en-tête) + `emprunt_lignes`. |
| « Réserver un livre » | Absent du cahier | Présent dans votre tableau de droits, mais **aucune table `reservations`** | Soit ajouter la table (voir 3.1), soit retirer la ligne du tableau de droits. Une fonction listée sans table est une incohérence. |
| Mot de passe oublié par e-mail | Niveau 3 (avancé) | Rien | Optionnel, à faire en dernier |
| Journal des actions, corbeille, historique | Niveau 3 | Rien | Optionnel |
| Correspondance des noms | `Customer`, `Product`, `User`, `Category`, `Order` | `adherents`, `livres`, `utilisateurs`, `categories`, `emprunts` | Ajouter un petit tableau de correspondance dans `docs/modele.md` |
| Valeurs chiffrées | Toute valeur (contraste, taille tactile, durée) doit citer une source | Pas encore de valeurs | À respecter dans les maquettes et le CSS (voir section 7) |

---

## 2. Organisation Git (à appliquer et à écrire dans le suivi)

### Structure déjà en place

```
main                      stable, jalons et rendu uniquement
 └── dev                  intégration (tout ce qui est fini et relu)
      ├── feature/schema-bdd          (déjà fusionnée dans dev)
      ├── feature/adherents-crud      (en cours, b8b9f23)
      └── ... une branche par fonctionnalité, créée depuis dev
```

### Règles (à recopier dans l'étape 1 du suivi)

1. Aucun commit direct sur `main` ni sur `dev`.
2. Toute branche `feature/*` est créée depuis un `dev` à jour : `git checkout dev && git pull && git checkout -b feature/nom`.
3. Une fonctionnalité finie passe par une **Pull Request vers `dev`, relue par l'autre membre**. C'est aussi ce qui prouve que chacun connaît tout le projet.
4. Commits courts, au présent, un sujet par commit (« Ajoute le formulaire de création d'adhérent »).
5. Jalon : Pull Request `dev` → `main` quand `dev` fonctionne (voir les jalons en section 6).
6. Une branche fusionnée est supprimée : `git branch -d feature/...` (local) et sur GitHub.

### À faire maintenant (M1, dans cet ordre)

```bash
# 1. Finir adherents-crud tel quel : corriger le $parPage puis pousser
git checkout feature/adherents-crud
# (remettre $parPage = 10 dans public/index.php)
git add . && git commit -m "Corrige la pagination des adhérents (10 par page)"
git push

# 2. Ouvrir sur GitHub la PR feature/adherents-crud → dev, la faire relire par M2, fusionner

# 3. Nettoyer le dépôt depuis dev
git checkout dev && git pull
git checkout -b feature/nettoyage-depot
git rm -r --cached vendor
git rm -f database/database.sqlite           # le doublon
printf 'vendor/\n*.sqlite\napp/config/config.php\n.DS_Store\n.vscode/\n' > .gitignore
git add .gitignore && git commit -m "Retire vendor et les bases du suivi Git, complète le .gitignore"
git push -u origin feature/nettoyage-depot   # PR → dev, relue par M2
```

> Après ce nettoyage, **M2 doit refaire `composer install`** chez lui. Ses fichiers `vendor/` locaux restent, mais la ligne de commande doit être connue des deux.
> Le dernier commit à indiquer dans l'étape 9 du suivi est celui de `dev` après la dernière fusion, pas celui d'une branche de travail.

---

## 3. Modifications de structure

### 3.1 Évolution du schéma SQL (M2)

Branche `feature/schema-v2`. Modifier `schema.sql` et `seed.sql` (la base est recréée à chaque `init.php`, donc pas de migration).

| Modification | Raison (besoin concerné) |
|---|---|
| `utilisateurs.adherent_id` obligatoire à l'inscription : l'inscription crée l'adhérent **et** l'utilisateur dans une transaction (numéro de carte généré) | « Voir **ses** emprunts » exige de relier un compte à un adhérent (besoin 2 : propriété des données) |
| Table `reservations` (`id`, `adherent_id`, `livre_id`, `date_reservation`, `statut` avec `CHECK` parmi `en_attente`, `annulee`, `honoree`) | Cohérence avec le tableau de droits, ou retirer la ligne « Réserver » |
| Colonne `livres.actif` (0/1), comme pour les adhérents | Suppression logique et restauration possible (besoin 7) |
| Index : `livres(titre)`, `adherents(nom)`, `emprunts(adherent_id)`, `emprunts(livre_id, date_retour_effective)` | Recherche et listes sans tout charger (besoin 4) |
| Table `tentatives_connexion` (`email`, `date_tentative`) ou compteur en session | Limite de tentatives (besoin 1) |
| Optionnel, niveau 3 : `journal_actions` (`utilisateur_id`, `action`, `cible`, `date`) et `reinitialisations_mdp` (`token_hache`, `expire_le`) | Journal des actions, mot de passe oublié |
| `docs/modele.md` : mettre à jour le schéma Mermaid et ajouter le tableau de correspondance des noms (section 1) | Livrable « schéma du modèle » |

### 3.2 Passer du code procédural au squelette Flight de `exemplaire.zip` (M1)

Votre code actuel est procédural (fonctions libres, routes dans `index.php`). Le squelette de 2ᵉ année est plus propre, et c'est ce que vous demande l'enseignant (« la structure Flight qu'on avait faite »). Faire **cette restructuration en premier**, avant toute nouvelle fonctionnalité, sinon les deux membres coderont dans deux styles.

**Structure cible**

```
Biblio/
├── app/
│   ├── config/
│   │   ├── bootstrap.php        (repris du squelette)
│   │   ├── config_sample.php    (suivi par Git)
│   │   ├── config.php           (NON suivi : chemin SQLite, durée de session, etc.)
│   │   ├── services.php         (enregistre db, avec PRAGMA foreign_keys = ON)
│   │   └── routes.php           (toutes les routes, en groupes)
│   ├── controllers/             AuthController, AdherentController, LivreController,
│   │                            EmpruntController, DashboardController, ProfilController
│   ├── models/                  AdherentModel, LivreModel, EmpruntModel, UtilisateurModel...
│   │                            (toutes les requêtes SQL préparées sont ici et nulle part ailleurs)
│   ├── middlewares/             SecurityHeadersMiddleware (existe), AuthMiddleware,
│   │                            RoleMiddleware, CsrfMiddleware
│   ├── utils/                   helpers.php (e(), flash(), csrf, validation)
│   └── views/
│       ├── layout.php
│       ├── partials/            menu.php, flash.php, pagination.php
│       ├── erreurs/             401.php, 403.php, 404.php, 500.php
│       └── auth/, adherents/, livres/, emprunts/, dashboard/, profil/
├── database/                    schema.sql, seed.sql, init.php, seed_utilisateurs.php
├── docs/                        modele.md, maquettes/, note-recherche.md
├── public/                      index.php, .htaccess, css/app.css, js/app.js
├── composer.json, composer.lock, README.md, .gitignore
```

**Étapes de migration (M1, branche `feature/restructure-skeleton`)**

1. Copier depuis `exemplaire/my-project` : `app/config/*`, `app/middlewares/SecurityHeadersMiddleware.php`, `public/.htaccess`, et les dossiers vides `controllers`, `models`, `utils`. **Ne pas copier** `.cursor`, `.windsurfrules`, `Vagrantfile`, `docker-compose.yml`, `ApiExampleController`, `SampleDatabaseCommand`, ni `welcome.php` : ce sont des fichiers de démonstration. Garder `composer.json` de Biblio, et ajouter `tracy/tracy` et `flightphp/tracy-extensions` en `require-dev` si vous voulez le débogueur.
2. `config_sample.php` → copier en `config.php` (non suivi) : activer la base SQLite avec un **chemin unique**, par exemple `database/database.sqlite`. `database/init.php` doit lire ce même chemin pour que le script et l'application ne puissent plus diverger.
3. `services.php` : enregistrer `db` (PDO SQLite) puis exécuter `PRAGMA foreign_keys = ON`. Activer `ERRMODE_EXCEPTION`.
4. Transformer chaque fonction de `app/adherents.php` en méthode de `AdherentModel`. Transformer chaque route de `index.php` en méthode de `AdherentController`. Déclarer les routes dans `routes.php`.
5. `public/index.php` doit se réduire à : charger `bootstrap.php`.
6. Déplacer les vues dans la nouvelle arborescence et ajouter `partials/menu.php`.
7. **Attention au CSP du squelette** : `SecurityHeadersMiddleware` envoie `style-src 'self' + nonce` et `script-src` avec nonce. Votre `layout.php` contient un `<style>` en ligne, qui sera **bloqué**. Déplacer le CSS dans `public/css/app.css` et le JS (par exemple la confirmation de suppression) dans `public/js/app.js`. Pas de `onclick="..."`.
8. **Piège du squelette** : l'exemple `'/users/@id:[0-9]'` n'accepte qu'**un seul chiffre**. Utiliser `@id:[0-9]+` comme vous le faites déjà.
9. Vérifier que `/adherents`, `/adherents?page=2`, `/adherents/1` et `/adherents/9999` (404) se comportent exactement comme avant. Puis PR vers `dev`, relue par M2.

**Justification à écrire dans la note** : séparation routes / contrôleurs / modèles / vues, un seul endroit pour le SQL, middlewares réutilisables pour l'authentification et les rôles, configuration hors du dépôt.

### 3.3 Jeu de données de démonstration (M2)

Dans `seed.sql`, avec les `isbn` et `exemplaires` renseignés :
- au moins **25 livres** (plusieurs auteurs et catégories, certains avec 1 seul exemplaire, un avec 0) ;
- au moins **15 adhérents** (pour tester la pagination à 10 par page) ;
- quelques emprunts en cours, rendus, et **en retard** (pour le tableau de bord) ;
- un adhérent à `actif = 0` (pour vérifier que la 404 s'applique).

Comptes de démonstration, créés par un script `database/seed_utilisateurs.php` qui utilise `password_hash` (jamais de hachage écrit à la main) : un **utilisateur**, un **gestionnaire**, un **administrateur**. Indiquer leurs identifiants dans le README (mots de passe de démo seulement).

---

## 4. Les 10 besoins fondamentaux : ce qu'il faut faire et qui le fait

Légende : ✅ fait · 🔧 à faire. La colonne « Qui » donne le responsable principal. **L'autre membre relit la PR.**

### Besoin 1 : Authentification (M2)
Branche `feature/auth-roles`.

| Élément | État | Détail |
|---|---|---|
| Inscription | 🔧 | Formulaire, validation serveur, e-mail unique, mot de passe haché avec `password_hash`. Le rôle est **toujours** `utilisateur` : il n'est jamais lu dans le formulaire. |
| Connexion / déconnexion | 🔧 | `password_verify`, `session_regenerate_id(true)`, déconnexion qui vide et détruit la session. |
| Session ou jeton | 🔧 | **Session PHP** (choix à justifier dans la note : application web classique, rendu côté serveur, pas d'API externe). Cookie `HttpOnly` et `SameSite=Lax`, durée d'expiration définie. |
| Mot de passe oublié | optionnel | Niveau 3 : jeton aléatoire, **stocké haché**, avec date d'expiration. |

**Pièges à éviter (document « Besoins », page 5)**
- [ ] Mot de passe en clair : jamais. Contrôler dans la base après inscription.
- [ ] Session sans expiration : définir une durée d'inactivité (et la citer avec sa source).
- [ ] Erreur trop précise : afficher « Identifiants incorrects », jamais « e-mail inconnu ».
- [ ] Aucune limite de tentatives : bloquer 15 minutes après 5 échecs (valeurs à justifier avec une source).
- [ ] Secret dans le code : aucun secret dans le dépôt. Tout va dans `config.php` (non suivi).

### Besoin 2 : Autorisation (M2)

| Élément | État | Détail |
|---|---|---|
| `AuthMiddleware` | 🔧 | Non connecté → redirection vers `/connexion` (401). |
| `RoleMiddleware` | 🔧 | Rôle insuffisant → **page 403** (vue `erreurs/403.php`, vraie réponse HTTP 403). Instancié avec la liste des rôles autorisés. |
| Groupes de routes | 🔧 | `/gestion/*` pour gestionnaire et administrateur, `/admin/*` pour administrateur, `/mes-emprunts` pour utilisateur connecté. |
| Propriété des données | 🔧 | `/mes-emprunts` lit l'`adherent_id` **de la session**, jamais un identifiant passé dans l'URL. |
| Tableau de droits | ✅ | À rendre cohérent avec les routes réelles (une ligne du tableau = une route protégée). |

**Pièges (page 8)**
- [ ] Contrôle uniquement côté interface : masquer un bouton ne protège rien. Chaque route POST/GET sensible a **son middleware**.
- [ ] Rôle envoyé par le client : le rôle vient toujours de la session ou de la base.
- [ ] Route oubliée : à la fin, **lister toutes les routes** (`php runway routes` si disponible, sinon relire `routes.php`) et vérifier chacune.
- [ ] Accès aux données d'autrui par l'id : tester `/mes-emprunts` et les détails avec un autre identifiant.
- [ ] Trop de rôles : vous en avez 4, comme demandé. Ne pas en ajouter.

### Besoin 3 : Navigation (M1)

| Élément | État | Détail |
|---|---|---|
| Une adresse par écran | 🔧 | Table des routes dans `docs/` ou le README (méthode, URL, rôle, écran). |
| Menu principal **selon le rôle** | 🔧 | `partials/menu.php` : visiteur (catalogue, connexion, inscription), utilisateur (+ mes emprunts, profil), gestionnaire (+ adhérents, emprunts, tableau de bord), administrateur (+ comptes). |
| Fil d'Ariane | 🔧 | Sur les fiches détail et formulaires. |
| Page d'accueil | 🔧 | `/` ne doit plus rediriger vers `/adherents` (inaccessible au visiteur) : afficher le catalogue ou une accueil. |
| Page 404 | ✅ | Étendre à 401/403/500 avec le même gabarit et un lien de retour. |

**Pièges (page 11)**
- [ ] Même menu pour tous les rôles.
- [ ] Aucun retour arrière : bouton « Retour à la liste » partout.
- [ ] Liens morts : parcourir tout le menu à la fin.
- [ ] État perdu au rafraîchissement : pagination, tri et filtres dans l'**URL** (`?page=2&tri=titre&q=...`).
- [ ] Trop de niveaux : 2 clics maximum pour atteindre une fonction.

### Besoin 4 : Liste (adhérents : M1, livres : M2)

| Élément | État | Détail |
|---|---|---|
| Liste adhérents + pagination | ✅ | Corriger `$parPage`. |
| Liste livres | 🔧 (M2) | Disponibilité calculée (exemplaires moins emprunts non rendus). |
| Liste emprunts | 🔧 (M1) | Filtre « en cours / en retard / rendus ». |
| Tri par colonne | 🔧 | **Liste blanche** des colonnes triables, jamais de nom de colonne repris tel quel de l'URL. |
| Recherche | 🔧 | `LIKE` avec paramètre préparé, **côté serveur**, envoi par bouton (pas à chaque frappe). |
| Filtres | 🔧 | Livres par catégorie, par disponibilité, par auteur. |
| Pagination | ✅ / 🔧 | Réutilisable via `partials/pagination.php`. |

**Pièges (page 14)**
- [ ] Tout charger d'un coup : toujours `LIMIT` / `OFFSET`.
- [ ] Recherche à chaque frappe sans délai : recherche par formulaire GET.
- [ ] Tri limité à la page courante : tri en SQL, avant la pagination.
- [ ] Liste vide sans message : message explicite (déjà présent sur les adhérents), distinct de « aucun résultat pour cette recherche ».
- [ ] Filtres perdus au retour : conserver les paramètres dans les liens de pagination et de retour.

### Besoin 5 : Détail (adhérent : M1, livre : M2)

| Élément | État | Détail |
|---|---|---|
| Fiche adhérent | ✅ | Ajouter l'**historique des emprunts** (une seule requête avec jointure). |
| Fiche livre | 🔧 | Auteur, catégorie, exemplaires disponibles, historique ou emprunteurs actuels (visible seulement du gestionnaire). |
| Actions possibles | 🔧 | Boutons Modifier, Supprimer, Emprunter, Réserver : affichés **et** protégés selon le rôle. |
| Retour vers la liste | ✅ | Garder les filtres (voir besoin 3). |

**Pièges (page 17)**
- [ ] Identifiant inexistant : 404 (déjà fait pour adhérents). Faire pareil partout.
- [ ] **N+1** : ne pas faire une requête par emprunt dans une boucle. Une jointure suffit. À expliquer dans la note avec un exemple de votre code.
- [ ] Données sensibles exposées : ne jamais afficher le hachage ni l'e-mail d'un autre compte à un simple utilisateur.
- [ ] Actions visibles sans droit.
- [ ] Lien impossible à partager : l'URL de la fiche doit fonctionner telle quelle (si droits suffisants).

### Besoin 6 : Formulaire (adhérents : M1, livres et profil : M2)

| Élément | État | Détail |
|---|---|---|
| Création adhérent | 🔧 (M1) | Validation côté **serveur** : champs obligatoires, e-mail valide, unicité (e-mail, carte), longueurs. |
| Modification adhérent | 🔧 (M1) | Même formulaire pré-rempli. |
| Création / modification livre | 🔧 (M2) | Listes déroulantes pour auteur et catégorie, ISBN unique, exemplaires ≥ 0. |
| Formulaire d'emprunt | 🔧 (M1) | Choix adhérent et livre, date de retour prévue, refus si 0 exemplaire disponible. |
| Messages d'erreur | 🔧 | Un message **par champ**, précis. |
| Annuler / enregistrer | 🔧 | Bouton Annuler qui revient à la liste. |

**Pièges (page 20)**
- [ ] Validation côté client seulement : ajouter `required` et `type` HTML pour le confort, mais **la vraie validation est en PHP**.
- [ ] Message vague : « Le champ e-mail doit contenir une adresse valide ».
- [ ] **Double envoi** : jeton CSRF à usage unique (qui sert aussi de protection), bouton désactivé après clic (dans `app.js`, sans JS en ligne), redirection après POST (modèle POST → Redirect → GET).
- [ ] Saisie perdue après erreur : réafficher les valeurs saisies (échappées avec `e()`).
- [ ] Trop de champs d'un coup : garder le formulaire court.

### Besoin 7 : Suppression (M1 pour adhérents, M2 pour livres)

| Élément | État | Détail |
|---|---|---|
| Page de confirmation | 🔧 | Route `GET /adherents/@id/supprimer` qui affiche la confirmation, puis `POST` pour exécuter. **Jamais de suppression par GET.** |
| Suppression logique adhérent | 🔧 | `actif = 0`. Refuser (ou prévenir) s'il a des emprunts non rendus. |
| Suppression livre | 🔧 | Logique (`actif = 0`) ou refus si des emprunts existent. Attraper l'erreur de clé étrangère et afficher un message clair. |
| Droit | 🔧 | **Administrateur seulement** (selon votre tableau). Le gestionnaire ne voit pas le bouton **et** obtient 403 s'il tape l'URL. |
| Corbeille / restauration | optionnel | Page « éléments supprimés » avec bouton Restaurer. |

**Pièges (page 23)**
- [ ] Aucune confirmation.
- [ ] Données liées orphelines : les clés étrangères sans `CASCADE` vous protègent. Le dire dans la note.
- [ ] Cascade mal maîtrisée : ne pas ajouter `ON DELETE CASCADE` sur les emprunts.
- [ ] Suppression sans contrôle de droit : test de sécurité (section 7).
- [ ] Restauration impossible : la suppression logique permet de réactiver. Prévoir au moins la restauration côté administrateur.

### Besoin 8 : Tableau de bord (M1)
Branche `feature/tableau-de-bord`. Visible du gestionnaire et de l'administrateur.

| Élément | Détail |
|---|---|
| 3 à 4 indicateurs clés | Livres empruntés en ce moment, emprunts **en retard**, adhérents actifs, livres indisponibles. |
| 1 graphique | Emprunts par mois (barres) ou livres par catégorie. Choisir le type en fonction de la donnée et le justifier. Graphique en HTML/CSS ou en SVG généré côté serveur, pour respecter le CSP (une bibliothèque JS externe serait bloquée par le CSP, sauf si vous l'hébergez dans `public/js/`). |
| Période | Sélecteur simple (30 jours, 12 mois). |
| Alertes | Liste des retards avec lien vers la fiche adhérent. |
| Raccourcis | « Enregistrer un emprunt », « Enregistrer un retour ». |

**Pièges (page 26)**
- [ ] Trop d'indicateurs : 4 maximum.
- [ ] Chiffres sans date : afficher « au 07/12/2026 » ou la période.
- [ ] Calculs lourds à chaque ouverture : requêtes `COUNT` indexées, pas de boucle PHP.
- [ ] Graphique inadapté : barres pour des comparaisons, courbe pour un temps continu, jamais de camembert à 10 parts.
- [ ] **Totaux différents de ceux des listes** : le tableau de bord et la liste doivent utiliser **la même fonction de modèle** (par exemple `EmpruntModel::enRetard()`). Vérifier à la main que les nombres concordent.

### Besoin 9 : Profil et paramètres (M2)
Branche `feature/profil`.

| Élément | Détail |
|---|---|
| Informations personnelles | Modifier nom, prénom, téléphone (table `adherents`). |
| Changement de mot de passe | Exiger l'**ancien** mot de passe (`password_verify`) + confirmation du nouveau, puis `session_regenerate_id`. |
| Changement d'e-mail | Exiger le mot de passe actuel (la vérification par e-mail est un niveau 3, à signaler comme limite). |
| Rôle | **Absent** du formulaire profil. Seul l'administrateur le change, depuis `/admin/comptes`. |
| Gestion des comptes | Page administrateur : liste des comptes, changement de rôle (avec confirmation et interdiction de se retirer soi-même le rôle administrateur). |

**Pièges (page 29)**
- [ ] Mot de passe changé sans vérifier l'ancien.
- [ ] Rôle modifiable depuis le profil (tester en ajoutant un champ `role` à la main dans la requête).
- [ ] E-mail modifié sans vérification.
- [ ] Paramètres éparpillés : une seule page « Mon profil ».

### Besoin 10 : Retour utilisateur (M2 crée les outils, M1 les utilise partout)
Branche `feature/retour-utilisateur`. À faire tôt, car M1 en a besoin pour ses formulaires.

| Élément | Détail |
|---|---|
| Messages flash succès / erreur | Fonction `flash()` en session, affichée une seule fois dans `partials/flash.php`, après redirection. |
| Message d'erreur sans détail technique | Un gestionnaire d'erreurs global (`Flight::map('error', ...)`) qui journalise dans `app/log/` et affiche une vue 500 propre. **Jamais** le message PDO à l'écran. |
| Indicateur de chargement / retour après action | Bouton désactivé avec texte « Enregistrement… » après clic (`app.js`). |
| État « liste vide » | Sur chaque liste (adhérents ✅, livres, emprunts, résultats de recherche). |
| Accessibilité | Messages avec **icône et texte**, pas seulement la couleur. `role="alert"` pour les erreurs. |

**Pièges (page 32)**
- [ ] Erreur technique affichée telle quelle.
- [ ] Chargement sans fin.
- [ ] Message qui disparaît trop vite : le laisser affiché jusqu'au prochain changement de page.
- [ ] Couleur seule pour signaler.
- [ ] Aucun retour après une action : chaque POST aboutit à un message.

---

## 5. Répartition du travail en deux

Principe : **chacun possède des fonctionnalités complètes, de la base jusqu'à l'écran, et relit celles de l'autre.** Cela respecte « les deux membres participent à tout et chacun sait présenter l'ensemble ».

### M1 : Mendrika (ETU004081)

| Ordre | Branche | Contenu | Besoins |
|---|---|---|---|
| 1 | `feature/adherents-crud` (existe) | Corriger `$parPage`, PR vers `dev` | 4, 5 |
| 2 | `feature/nettoyage-depot` | `vendor`, `.gitignore`, doublon SQLite | (qualité) |
| 3 | `feature/restructure-skeleton` | Migration vers le squelette Flight (3.2) | (structure) |
| 4 | `feature/adherents-crud` (suite) | Formulaire de création, modification, suppression avec confirmation, historique d'emprunts sur la fiche | 5, 6, 7 |
| 5 | `feature/emprunts` | Liste, enregistrement d'un emprunt, retour, retards, contrôle de disponibilité (transaction) | 4, 6 |
| 6 | `feature/navigation` | Menu par rôle, fil d'Ariane, accueil, pages 401/403/404/500, table des routes | 3 |
| 7 | `feature/tableau-de-bord` | Indicateurs, graphique, alertes, période | 8 |

### M2 : Mandresy (ETU004342)

| Ordre | Branche | Contenu | Besoins |
|---|---|---|---|
| 1 | `feature/schema-v2` | Tables et colonnes de 3.1, seed enrichi (3.3), `seed_utilisateurs.php`, mise à jour de `modele.md` | (données) |
| 2 | `feature/retour-utilisateur` | `flash()`, gestionnaire d'erreurs, jeton CSRF, helpers de validation | 10, 6 |
| 3 | `feature/auth-roles` | Inscription, connexion, déconnexion, `AuthMiddleware`, `RoleMiddleware`, limite de tentatives | 1, 2 |
| 4 | `feature/livres-catalogue` | Liste (tri, recherche, filtres, pagination), détail, création, modification, suppression logique | 4, 5, 6, 7 |
| 5 | `feature/reservations` | Réserver et annuler (si vous gardez la fonction) | 2 |
| 6 | `feature/profil` | Profil, changement de mot de passe, gestion des comptes (administrateur) | 9, 2 |

### Travail à deux

| Tâche | M1 | M2 |
|---|---|---|
| Maquettes (`feature/maquettes-ui`) | Écrans adhérents, emprunts, tableau de bord | Écrans connexion, inscription, catalogue, profil |
| Note de recherche | Pistes : navigation, liste, détail, formulaire, suppression, tableau de bord, persona, parcours, structure du menu, mise en forme | Pistes : authentification, autorisation, session/jeton, profil, retour utilisateur, identité visuelle, couleur et accessibilité, design system, états des composants, prototypage et test |
| Relecture croisée | Relit toutes les PR de M2 | Relit toutes les PR de M1 |
| README, suivi, scénario de démo, répétition | Moitié 1 | Moitié 2 |

> **Pourquoi M1 fait la restructuration au début** : elle bloque tout le monde, donc il faut la finir vite. Pendant ce temps M2 travaille sur des fichiers qui ne la touchent pas (SQL, seed, maquettes), ce qui évite les conflits Git.
> **Pourquoi M2 fait `retour-utilisateur` avant `auth-roles`** : les formulaires de M1 ont besoin de `flash()`, du jeton CSRF et de la validation.

### Ordre de fusion conseillé (évite les conflits)

```
1. adherents-crud (actuelle)  →  dev
2. nettoyage-depot            →  dev
3. restructure-skeleton       →  dev       (M2 fait git pull dev avant de coder du PHP)
4. schema-v2                  →  dev       (peut se faire en parallèle du 3, il ne touche que database/ et docs/)
5. retour-utilisateur         →  dev
6. auth-roles                 →  dev       ⇒ à partir d'ici, protéger les routes existantes
7. adherents-crud (suite), livres-catalogue, emprunts, navigation  →  dev
8. tableau-de-bord, profil, reservations   →  dev
9. maquettes-ui, README, finitions         →  dev
```

---

## 6. Jalons (dev → main)

| Jalon | Contenu | Prêt quand |
|---|---|---|
| **J1** (fin du socle, niveau 1) | Restructuration, schéma v2, retour utilisateur, authentification, rôles, adhérents complets | Un visiteur s'inscrit, se connecte, un gestionnaire crée/modifie un adhérent, l'administrateur le supprime avec confirmation, un utilisateur obtient 403 sur une page de gestion |
| **J2** (niveau 2) | Livres, emprunts, tri/recherche/filtres, tableau de bord, profil | Tout le scénario de démo passe |
| **J3** (rendu) | README, maquettes, note de recherche, suivi final | Tous les livrables de la section 8 |

À chaque jalon : PR `dev` → `main`, relue par l'autre membre, et noter l'adresse du commit dans le suivi.

---

## 7. Tests de sécurité à réaliser (et à noter dans l'étape 7 du suivi)

Le suivi demande un « test de sécurité réalisé et son résultat ». Faire **chaque ligne** et noter le résultat réel.

| Test | Résultat attendu |
|---|---|
| Non connecté, ouvrir `/gestion/adherents` | Redirection vers la connexion |
| Connecté en utilisateur, ouvrir `/gestion/adherents` à la main | **403** (`curl -i` → `HTTP/1.1 403`) |
| Connecté en gestionnaire, appeler `POST /adherents/3/supprimer` | **403** (seul l'administrateur supprime) |
| Utilisateur A tape `/mes-emprunts?adherent=2` ou modifie un id | Il ne voit que **ses** données |
| Ajouter un champ `role=administrateur` à la requête d'inscription et de profil | Ignoré, rôle inchangé |
| Mauvais e-mail puis mauvais mot de passe | **Même message** dans les deux cas |
| 6 échecs de connexion d'affilée | Blocage temporaire |
| Nom d'adhérent `<script>alert(1)</script>` | Affiché comme texte, aucun script exécuté |
| `/adherents?page=abc`, `?page=-5`, `?page=9999` | Pas d'erreur, page bornée |
| `?tri=nom;DROP TABLE adherents` | Ignoré (liste blanche) |
| Soumettre un POST sans jeton CSRF | Refus |
| Envoyer deux fois le même formulaire de création | Un seul enregistrement |
| Vérifier la colonne `mot_de_passe` dans la base | Hachage (commence par `$2y$` ou `$argon2`) |

**Valeurs chiffrées à sourcer** (le cahier l'exige) : contraste minimal du texte, taille minimale d'une zone tactile, durée d'expiration de session, nombre de tentatives avant blocage. Chercher la valeur et **noter la page réellement lue** (par exemple les critères WCAG 2.2 pour le contraste et la taille de cible). Ne rien écrire de mémoire.

---

## 8. Livrables (cahier des charges, section 8)

- [ ] **Dépôt Git avec README** : installation (`composer install`, copier `config_sample.php` vers `config.php`, `php database/init.php`, `php database/seed_utilisateurs.php`, `php -S localhost:8000 -t public`), comptes de démonstration, table des routes, répartition des rôles.
- [ ] **Script SQL du schéma et jeu de données** : `schema.sql`, `seed.sql`.
- [ ] **Maquettes de l'interface** dans `docs/maquettes/` : au minimum connexion, catalogue, fiche livre, liste adhérents, formulaire, confirmation de suppression, tableau de bord, profil, et les états (vide, erreur, succès, chargement).
- [ ] **Application fonctionnelle**.
- [ ] **Note de recherche** : une réponse de 3 à 5 lignes par piste (besoins **et** design), avec au moins une source réellement lue par piste.
- [ ] **Fichier de suivi** (`Flightphp-Avancement-...md`) complété et cohérent.

### Scénario de démonstration (à répéter à deux, les deux doivent savoir tout montrer)
1. S'inscrire.
2. Se connecter en gestionnaire, créer un client (adhérent), puis enregistrer un emprunt.
3. Filtrer une liste (livres par catégorie, ou emprunts en retard).
4. Tenter une action interdite (utilisateur sur une page de gestion → 403).
5. Supprimer avec confirmation (en administrateur).
6. Consulter le tableau de bord.

---

## 9. Corrections à apporter au fichier de suivi avant de le rendre

D'après les règles du récapitulatif (« un statut Terminé n'est valable que si toutes les cases sont cochées ; une date de fin seulement si l'étape est vraiment finie »).

| Endroit | Problème | Correction |
|---|---|---|
| Vue d'ensemble, étapes 5 à 9 | Toutes datées `07/12/2026`, même celles non faites | Mettre `…` tant que l'étape n'est pas finie |
| Vue d'ensemble, étape 5 | Statut `À faire` alors que toutes les cases sont cochées | `Terminé` si le dépôt est poussé sur `dev`, avec la vraie date |
| Vue d'ensemble, étape 6 | `À faire` alors que la liste, la pagination, le détail et la 404 existent | `En cours` jusqu'à la création, la modification et la suppression |
| Étape 1, « Difficultés » | « On n'a pas encore commencé... » est périmé | Réécrire (par exemple : conflit entre `dev` et `main`, `vendor` suivi par erreur) |
| Étape 1, règles de travail | Case cochée mais les règles ne sont pas écrites | Recopier les 6 règles de la section 2 |
| Étape 2, « Difficultés » | Vide | Écrire « aucune » ou la vraie difficulté |
| Étape 3 | Explication de la requête identique au récapitulatif | Reformuler avec vos mots |
| Étape 4 | Sources listées : n'indiquer que les pages **réellement lues** | Vérifier chaque lien. Le tableau de droits contient « Non(deja connecte) » : corriger en « Non (déjà connecté) ». |
| Étape 4 | Il manque les pistes des besoins restants (voir section 5) | Les ajouter au fur et à mesure |
| Étape 6, tableau | Cases `[]` mal formées (il faut `[ ]`) pour les 3 dernières lignes | Corriger la syntaxe |
| Étape 6, « Réalisé par » | Tout est attribué à ETU 1 | Répartir selon les vrais auteurs des commits |
| Étape 6, « Choix techniques » | Se termine par `…` | Ajouter la validation et la gestion des erreurs une fois faites |
| Étape 9 | « Adresse du dernier commit » : `b8b9f23` est un commit de branche | Mettre le commit de `dev` (ou `main`) après fusion |
| Journal de séance | Vide | **Une ligne par séance**, à commencer maintenant |
| Répartition globale | « Distribution des tâches... » est vague pour M1 et M2 | Décrire des fonctionnalités et des branches concrètes (section 5) |
| Bilan | « accès à la base », « routes et fonctions » | Développer en 2 ou 3 phrases chacun |

---

## 10. Checklist de fin de projet

- [ ] `vendor/` et `*.sqlite` ne sont plus dans `git ls-files`
- [ ] `php database/init.php` recrée tout depuis zéro, sans erreur
- [ ] Les 10 besoins : chaque case « Pièges à éviter » ci-dessus est cochée, avec un test
- [ ] Chaque route sensible a un middleware (relecture de `routes.php` ligne par ligne)
- [ ] Aucun SQL concaténé (recherche dans le code de `"SELECT`, `"INSERT`, `"UPDATE`, `"DELETE` suivis de `.` ou de `$`)
- [ ] Toute sortie HTML passe par `e()`
- [ ] Aucun secret ni mot de passe réel dans le dépôt
- [ ] Les deux membres ont des commits dans l'historique et ont relu au moins une PR de l'autre
- [ ] `main` contient la version finale, `dev` est à jour avec `main`
- [ ] Les points laissés ouverts sont **écrits** (réservations, lignes d'emprunt, vérification e-mail, mot de passe oublié, etc.)
