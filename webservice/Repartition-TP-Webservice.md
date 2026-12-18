# Répartition du TP Webservices REST (versions v1 / v2) : projet Biblio

Binôme : **Membre 1 = Mendrika** (`arontsoaMendrika`, ETU004081) · **Membre 2 = Mandresy** (`mandresyally`, ETU004342)
Dépôt : https://github.com/arontsoaMendrika/Biblio · Sujet : `webservice/TP-Webservice-Versions.md` · Suivi : `webservice/Suivi-TP-Webservice.md`

> Durée prévue du TP : 3 h. Chacun fait ses parties, **puis relit et teste celles de l'autre** (c'est demandé dans le suivi, section 8, colonne « relues ou testées »).
> Chaque code généré par l'IA doit être compris, testé et expliqué par les deux membres, et noté dans la section « Usage de l'IA » du suivi.

---

## 1. Qui fait quoi (résumé)

| Partie | Contenu | Responsable | Relecteur |
|---|---|---|---|
| 0 | Préparation : branche, tag `v0`, vérifications | Mendrika (avec Mandresy devant l'écran) | Mandresy |
| 1 | Isoler le modèle `EmpruntModel` | **Mendrika** | Mandresy |
| 2 | Routes API v1 en lecture | **Mendrika** | Mandresy |
| 3 | Codes HTTP, `Reponse.php`, 404 JSON | **Mendrika** | Mandresy |
| 4 | POST, PUT, DELETE | **Mendrika** | Mandresy |
| 5 | Validation partagée et format d'erreur v1 | **Mendrika** | Mandresy |
| 6 | Exercice « compatible ou cassant » | **Mandresy** | Mendrika |
| 7 | Version 2 (présentateurs, contrôleur, routes, erreurs) | **Mandresy** | Mendrika |
| 8 | Dépréciation de la v1 (middleware) | **Mendrika** | Mandresy |
| 9 | `docs/API.md` | **Mandresy** | Mendrika |
| Tests | `tests/v1.sh` | **Mandresy** | Mendrika |
| Tests | `tests/v2.sh` | **Mendrika** | Mandresy |
| 10 | Facultatif (clé API sur les écritures, `GET /api`…) | Mendrika | Mandresy |
| Suivi | `Suivi-TP-Webservice.md` : chacun remplit **ses** lignes | les deux | les deux |

Pourquoi ce découpage : Mendrika a écrit `EmpruntModel` et les contrôleurs, il connaît le modèle ; Mandresy a écrit les tests et les droits par route, donc il écrit les tests de non-régression de la v1 **avant** que la v2 touche quoi que ce soit.

---

## 2. Décisions à prendre ensemble avant de coder (10 min)

**D1. Ressource choisie : les prêts (`emprunts`).** C'est l'équivalent des « commandes » : un statut (`en_cours`, `retard`, `rendu`), des dates, et `EmpruntModel` existe déjà avec `liste()` et `compter()` qui acceptent déjà un statut et une pagination.

**D2. Adaptation du cahier de la v2** (le sujet donne `montant` et `date_cmd`, qui n'existent pas chez nous). À faire valider par l'enseignant si possible :

| # | Changement | v1 (colonnes telles que la base les fournit) | v2 |
|---|---|---|---|
| 1 | Enveloppe | `[ {...}, {...} ]` | `{ "data": [...], "meta": {...} }` |
| 2 | Nom de la date | `date_emprunt` | `date_pret` |
| 3 | Forme (équivalent du montant) | `adherent_id`, `nom`, `prenom`, `numero_carte`, `livre_id`, `titre` à plat | `"adherent": {"id", "nom", "prenom", "carte"}` et `"livre": {"id", "titre"}` |
| 4 | Pagination | aucune | `?page=1&limite=10` + `meta` (`page`, `limite`, `total`) |
| 5 | Filtre | aucun | `?statut=retard` (valeurs : `en_cours`, `retard`, `rendu`, sinon 400) |
| 6 | Format d'erreur | `{ "erreur": "carte : …" }` | `{ "erreur": { "code": "VALIDATION", "message": "…", "champs": {…} } }` |

**D3. Sens de PUT et DELETE** (l'appli web ne permet ni de modifier ni de supprimer un prêt) :
- `PUT /emprunts/@id` = **prolonger** : on ne modifie que `date_retour_prevue` (règle : prêt pas encore rendu, date au format `AAAA-MM-JJ`, après `date_emprunt`, au plus `EmpruntModel::DUREE_MAX` jours après).
- `DELETE /emprunts/@id` = **annuler un prêt saisi par erreur**. On l'écrit dans le journal (`journaliser('suppression_definitive', 'emprunt', …)`).

**D4. Droits.** Le TP ne demande pas d'authentification. On le fait **comme demandé** (routes ouvertes) pour que `curl` du sujet marche tel quel, puis on ajoute une clé API sur les écritures en partie 10 (voir tâche M1-10). Si l'enseignant lance les `curl` du sujet, il faut lui dire que les écritures demandent l'en-tête `X-API-Key` seulement après ce durcissement.

---

## 3. Règles de travail avec Git

- Branche du TP : **`etape-1-webservice`** (imposée par le sujet). Tag de départ `v0`, tag de fin `v1.0-api`.
- Chacun travaille sur **sa branche** créée depuis `etape-1-webservice` : `ws/m1-v1` (Mendrika) et `ws/m2-v2` (Mandresy). On fusionne dans `etape-1-webservice` aux points de synchronisation (section 6).
- **Un commit par partie**, avec les messages du sujet (adaptés à `Emprunt`). Pas de commit « petite modification ».
- Fichiers à ne **pas** modifier à deux : `app/api/routes.php` (Mendrika écrit le groupe v1, Mandresy ajoute le groupe v2 **après** la fusion du point P1), `app/models/EmpruntModel.php` (Mendrika seul jusqu'au point P1), `webservice/Suivi-TP-Webservice.md` (chacun ne touche que ses lignes, on fait `git pull` juste avant de l'ouvrir).

### Commandes utiles tout au long du TP

```bash
git status                      # avant chaque commit : que va-t-on committer ?
git diff                        # relire ce qu'on a changé
git add chemin/du/fichier       # ajouter fichier par fichier, jamais « git add . » à l'aveugle
git commit -m "feat(api): GET /api/v1/emprunts"
git log --oneline --graph -15   # vérifier l'historique
git fetch origin                # récupérer sans fusionner
git merge origin/etape-1-webservice   # ramener le travail de l'autre dans sa branche
```

**Si un conflit apparaît** (`CONFLICT (content)` après un merge) :

```bash
git status                      # liste les fichiers en conflit
# ouvrir le fichier, repérer <<<<<<< ======= >>>>>>>, garder les deux parties utiles, supprimer les marqueurs
git add chemin/du/fichier
git commit                      # termine la fusion (le message par défaut convient)
```

---

## 4. Mise en place (point de départ, une seule fois)

### 4.1 Mendrika (ou celui qui a les fichiers locaux non commités)

Dans le dépôt actuel il reste `README.md` modifié, `database/migrate.php` et `webservice/` non suivis. On les range d'abord :

```bash
git checkout main
git pull origin main
git diff README.md                                  # vérifier que la modification est voulue
git add webservice/ database/migrate.php README.md
git commit -m "docs: sujet et suivi du TP webservice"
git push origin main

git checkout -b etape-1-webservice
git tag v0                                          # partie 0 : état avant le TP
git push -u origin etape-1-webservice
git push origin v0
```

### 4.2 Mandresy

```bash
git clone https://github.com/arontsoaMendrika/Biblio.git    # ou, si le dépôt existe déjà : git fetch origin
cd Biblio
git checkout -b ws/m2-v2 origin/etape-1-webservice
composer install
cp app/config/config_sample.php app/config/config.php
php database/init.php                                        # crée database.sqlite (efface et recrée)
php -S localhost:8000 -t public public/index.php
```

Vérification (les deux) : `http://localhost:8000/livres` s'affiche, et `curl -i http://localhost:8000/connexion` répond `200`. Le tag existe : `git tag` affiche `v0`.

### 4.3 Mendrika crée sa branche

```bash
git checkout -b ws/m1-v1 etape-1-webservice
```

**Commit de la partie 0** : le tag `v0` suffit ; pas de commit de code.

---

## 5. Tâches de Mendrika (Membre 1)

Toutes sur la branche `ws/m1-v1`.

### M1-1 · Partie 1 : isoler le modèle

**Quoi** : vérifier qu'aucun SQL ne reste dans les routes ou contrôleurs qui touchent aux prêts, et compléter `EmpruntModel` avec ce qui manque pour l'API.

**Comment** :
1. Lire `app/controllers/EmpruntController.php` et `app/routes/emprunts.php` : le SQL des prêts est déjà dans `EmpruntModel` (c'est la partie 1 « déjà faite » : le noter dans le suivi).
2. Dans `app/models/EmpruntModel.php`, **ajouter** (sans changer les méthodes existantes) :
   - `tous(string $auj): array` : même SELECT que `liste()` (jointures adhérents et livres, `STATUT_SQL`) mais **sans** `LIMIT`. Sert à la v1, qui n'a pas de pagination.
   - `modifierRetourPrevu(int $id, string $date): bool` : `UPDATE emprunts SET date_retour_prevue = :d WHERE id = :id AND date_retour_effective IS NULL`, renvoie `rowCount() === 1`.
   - `supprimer(int $id): bool` : `DELETE FROM emprunts WHERE id = :id`. L'historique part avec (`ON DELETE CASCADE`, et `PRAGMA foreign_keys = ON` est déjà actif dans `app/db.php`).
3. **Piège du projet** : `creer()` et `rendre()` exigent `int $utilisateurId`, mais l'API n'a pas de session. Passer le paramètre en `?int $utilisateurId` (changement **compatible**) : la colonne `historique_statuts_emprunt.utilisateur_id` accepte `NULL`.
4. Toujours des requêtes préparées, jamais de variable concaténée dans le SQL.

**Vérifier** : `php tests/run.php` reste vert (même nombre de tests réussis qu'avant) et les pages `/emprunts` s'affichent comme avant.

```bash
git add app/models/EmpruntModel.php
git commit -m "refactor: extraction du modèle Emprunt"
```

### M1-2 · Partie 2 : première route API v1 (lecture)

**Quoi** : `GET /api/v1/emprunts` et `GET /api/v1/emprunts/@id`.

**Comment** :
1. Créer `app/api/routes.php`, et le charger **à la fin** de `app/bootstrap.php` (après la boucle `foreach (glob(... '/routes/*.php'))`) : `require __DIR__ . '/api/routes.php';`.
2. Dans `routes.php`, un groupe `/api/v1` :
   ```php
   <?php
   use app\api\v1\EmpruntControllerV1;

   Flight::group('/api/v1', function () {
       Flight::route('GET /emprunts',      [EmpruntControllerV1::class, 'lister']);
       Flight::route('GET /emprunts/@id',  [EmpruntControllerV1::class, 'lire']);
   });
   ```
3. Créer `app/api/v1/EmpruntControllerV1.php` avec `namespace app\api\v1;`. Le contrôleur crée le modèle : `$m = new \app\models\EmpruntModel(Flight::db());` puis `Flight::json($m->tous(date('Y-m-d')));`.
4. **Piège de chargement** : Flight transforme le nom de classe en chemin (`app\api\v1\EmpruntControllerV1` devient `app/api/v1/EmpruntControllerV1.php`). Le dossier doit donc suivre le namespace, et **pas de `_` dans un nom de classe** (Flight le remplace par `/`).

**Vérifier** :
```bash
curl -i http://localhost:8000/api/v1/emprunts          # 200, Content-Type: application/json, corps JSON
```
Répondre dans le suivi aux questions de la partie 2 (table vide, comparaison page HTML et JSON) avec Mandresy.

```bash
git add app/api app/bootstrap.php
git commit -m "feat(api): GET /api/v1/emprunts"
```

### M1-3 · Partie 3 : codes HTTP et erreurs JSON

**Quoi** : `lire()` renvoie 404 JSON si le prêt n'existe pas ; `Reponse.php` ; 404 JSON pour toute URL inconnue sous `/api`.

**Comment** :
1. `app/api/Reponse.php` (`namespace app\api;`) avec `ok($data, $code = 200)`, `erreur(string $message, int $code)` et **`vide(int $code = 204)`** : `Flight::response()->status($code)->send(); exit;` (même méthode que la route `/ping` du projet). Ne jamais écrire `Flight::json(null, 204)` : ça envoie le texte `null` dans un 204.
2. `lire(int $id)` : `trouver($id, $auj)`, sinon `Reponse::erreur('Prêt introuvable', 404)`.
3. **404 sous `/api`** : le gestionnaire `Flight::map('notFound', …)` existe déjà dans `app/config/routes.php` et appelle `$adherents->introuvable()`. Le modifier : si `str_starts_with(Flight::request()->url, '/api')` alors `Reponse::erreur('Route introuvable', 404)`, sinon l'appel actuel (page HTML).

**Vérifier** :
```bash
curl -i http://localhost:8000/api/v1/emprunts/99999    # 404 + JSON
curl -i http://localhost:8000/api/v1/inconnu           # 404 + JSON
curl -i http://localhost:8000/api/v9/emprunts          # 404 + JSON (demandé en partie 8)
curl -i http://localhost:8000/livres/99999             # toujours la page HTML 404
```

```bash
git add app/api app/config/routes.php
git commit -m "feat(api): réponses d'erreur JSON"
```

### M1-4 · Partie 4 : POST, PUT, DELETE

**Quoi** : les trois routes d'écriture du tableau de la partie 4, avec les codes `201 + Location`, `200`, `204`, `400`, `404`.

**Comment** :
1. Ajouter dans le groupe v1 : `POST /emprunts`, `PUT /emprunts/@id`, `DELETE /emprunts/@id`.
2. Lire le corps : `json_decode(Flight::request()->getBody(), true)` ; si ce n'est pas un tableau, `400 « Corps JSON invalide »`.
3. **POST** : le corps contient `carte`, `livre`, `date_retour_prevue` (les mêmes champs que le formulaire web). Valider avec `\app\utils\Validation::emprunt($data, $model, $auj)` (voir M1-5), puis `$model->creer((int)$r['adherent']['id'], (int)$r['livre']['id'], $auj, $data['date_retour_prevue'], null)`. Si `creer()` renvoie `null` (dernier exemplaire pris entre-temps) : 400. Succès : `201`, en-tête `Location: /api/v1/emprunts/<id>`, corps = le prêt créé.
4. **PUT** : vérifier l'existence (404), valider la nouvelle `date_retour_prevue` (règle D3, 400 sinon), `modifierRetourPrevu()`, renvoyer `200` avec le prêt à jour.
5. **DELETE** : 404 si absent, sinon `supprimer()`, `journaliser(...)`, puis `Reponse::vide(204)` (**aucun corps**).

**Vérifier** : les trois `curl` du sujet (adaptés : voir `tests/v1.sh`), puis recharger `/emprunts` dans le navigateur : les changements y apparaissent (preuve que web et API partagent le modèle).

```bash
git add app/api app/models
git commit -m "feat(api): création, modification, suppression"
```

### M1-5 · Partie 5 : validation partagée et format d'erreur v1

**Quoi** : une seule méthode de validation pour le web **et** l'API.

**Comment** : elle existe déjà, c'est `Validation::emprunt()` dans `app/utils/Validation.php` : elle renvoie `['erreurs' => [champ => message], 'adherent' => …, 'livre' => …]`. Ne rien dupliquer.
1. API v1 : en cas d'erreur, répondre `400` avec **le premier message** au format imposé : `{ "erreur": "carte : Aucun adhérent avec la carte C9999." }` (clé du champ, deux-points, message).
2. Vérifier que le formulaire web utilise toujours la même fonction (c'est déjà le cas dans `EmpruntController::creer`).
3. Pour la date du PUT, ajouter `Validation::prolongation(array $d, array $pret): array` dans le **même fichier**, avec la même forme de retour `['erreurs' => …]`.

**Vérifier** :
```bash
curl -i -X POST http://localhost:8000/api/v1/emprunts -H "Content-Type: application/json" -d '{"carte":"","livre":"x"}'
# 400 + {"erreur":"carte : Le numéro de carte est obligatoire."}
```

```bash
git add app/utils/Validation.php app/api
git commit -m "feat(api): validation partagée"
```

### Point de synchronisation P1 (voir section 6) : fusionner et pousser

```bash
git checkout etape-1-webservice
git merge --no-ff ws/m1-v1 -m "Merge branch 'ws/m1-v1' : API v1 (parties 1 à 5)"
git push origin etape-1-webservice
```

### M1-6 · Partie 8 : dépréciation de la v1

**Quoi** : annoncer le retrait de la v1 avec les en-têtes `Deprecation`, `Sunset`, `Link`, **sur la v1 uniquement**.

**Comment** :
1. `app/api/DeprecationMiddleware.php` (`namespace app\api;`) avec `before(): void` qui pose les trois en-têtes (code donné dans le sujet, avec `Link: </api/v2/emprunts>; rel="successor-version"`).
2. Passer le middleware en **3e argument** de `Flight::group('/api/v1', function () {…}, [new \app\api\DeprecationMiddleware()]);`.
3. Date de retrait : choisir ensemble (par exemple `Wed, 30 Jun 2027 23:59:59 GMT`) et la noter pour `API.md`.

**Vérifier** : `curl -i http://localhost:8000/api/v1/emprunts | head -n 12` montre les 3 en-têtes ; `curl -i .../api/v2/emprunts` ne les montre **pas**.

```bash
git add app/api
git commit -m "feat(api): dépréciation de la v1"
```

### M1-7 · `tests/v2.sh`

Au moins 6 appels `curl` sur la v2 : liste paginée, filtre `?statut=retard`, un prêt, 404, erreur de validation (vérifier `erreur.code = "VALIDATION"` et la présence de `champs`), statut invalide en filtre (400). Même structure que `tests/v1.sh`. À écrire **pendant** que Mandresy code la v2, à partir du cahier D2.

```bash
git add tests/v2.sh
git commit -m "test(api): script de contrôle de la v2"
```

### M1-8 · Partie 10 facultative : clé API sur les écritures

Si le temps le permet, après le tag : lire `API_CLE` avec `config('API_CLE', '')` (fonction de `app/config.php`), refuser `POST/PUT/DELETE` sans l'en-tête `X-API-Key` correct (`401`, JSON), documenter dans `API.md`. C'est un **écart volontaire** par rapport au sujet : le dire dans le suivi.

---

## 6. Tâches de Mandresy (Membre 2)

Toutes sur la branche `ws/m2-v2`.

### M2-1 · `tests/v1.sh` (à écrire en premier, pendant que Mendrika fait les parties 1 à 5)

**Quoi** : le test de non-régression exigé avant la partie 7 : au moins 6 appels `curl` sur la v1, réponses enregistrées comme référence.

**Comment** :
1. Écrire `tests/v1.sh` (`#!/bin/bash`, `BASE=http://localhost:8000/api/v1`) avec ces appels, chacun sauvé dans un fichier par `curl -s … > $SORTIE/nom.json` :
   - liste ; un prêt (`/emprunts/1`) ; prêt inexistant (404) ; création (POST valide, avec par exemple `{"carte":"C0002","livre":"3","date_retour_prevue":"…"}` : choisir un adhérent et un livre disponibles dans `database/seed.sql`) ; validation (POST invalide, 400) ; suppression (DELETE du prêt créé).
2. **Piège** : les statuts (`retard`) et les dates de création dépendent de **la date du jour** et du contenu de la base. Avant **chaque** exécution : `php database/init.php`, et lancer la référence et la comparaison **le même jour**. Sinon filtrer les dates avec `sed`.
3. Le script écrit dans `tests/ref_v1/` (référence) quand on lance `./tests/v1.sh ref`, et dans `/tmp/v1_actuel/` sinon, puis fait un `diff -r` et affiche `OK` ou `DIFFERENCE`. Le rendre exécutable : `chmod +x tests/v1.sh`.
4. Tant que Mendrika n'a pas fusionné, tester le script sur sa machine dès que la v1 existe (après le point P1).

```bash
git add tests/v1.sh
git commit -m "test(api): script de non-régression de la v1"
```

### M2-2 · Partie 6 : exercice « compatible ou cassant »

**Quoi** : remplir la section 3 du suivi (les 6 changements) : c'est déjà rédigé dans `Suivi-TP-Webservice.md`. Relire, être capable de justifier chaque ligne à l'oral. Pas de code.

### M2-3 · Préparer la v2 pendant l'attente (fichiers qui n'existent pas encore chez Mendrika)

Créer dès maintenant, sur `ws/m2-v2`, **sans toucher** à `routes.php` ni au modèle :
- `app/api/v1/EmpruntPresenterV1.php` : `presenter(array $e): array { return $e; }` (identité, comme le sujet).
- `app/api/v2/EmpruntPresenterV2.php` :
  ```php
  public static function presenter(array $e): array
  {
      return [
          'id'                    => (int) $e['id'],
          'adherent'              => ['id' => (int) $e['adherent_id'], 'nom' => $e['nom'],
                                      'prenom' => $e['prenom'], 'carte' => $e['numero_carte']],
          'livre'                 => ['id' => (int) $e['livre_id'], 'titre' => $e['titre']],
          'statut'                => $e['statut'],
          'date_pret'             => $e['date_emprunt'],
          'date_retour_prevue'    => $e['date_retour_prevue'],
          'date_retour_effective' => $e['date_retour_effective'],
      ];
  }
  ```
  Ce présentateur doit marcher pour une ligne de `liste()` **et** pour une ligne de `trouver()` (elle a en plus `isbn` : ne pas dépendre de colonnes absentes de `liste()`).
- Brouillon de `EmpruntControllerV2` (méthodes `lister`, `lire`, `creer`, `modifier`, `supprimer`).

### M2-4 · Partie 7 : version 2 (après le point P1)

**Avant de commencer** : se mettre à jour, enregistrer la référence de la v1.

```bash
git fetch origin
git merge origin/etape-1-webservice          # ramène le travail de Mendrika
php database/init.php
./tests/v1.sh ref                            # enregistre la référence
git add tests/ref_v1
git commit -m "test(api): référence de la v1 avant la v2"
```

**Quoi et comment** :
1. **Modèle** : il ne faut presque rien ajouter, `liste($statut, $auj, $page, $parPage)` et `compter($statut, $auj)` existent. Si une modification est nécessaire, prévenir Mendrika et rester **compatible** (paramètres facultatifs).
2. **V1 → présentateur** : dans `EmpruntControllerV1`, appliquer `array_map([EmpruntPresenterV1::class, 'presenter'], …)`. Relancer `./tests/v1.sh` et vérifier `OK` : **la v1 ne doit pas changer d'un octet**.
3. **`EmpruntControllerV2`**, 6 changements du cahier D2 :
   - lire `page` et `limite` comme dans l'aide-mémoire du sujet (`max(1, …)`, `min(100, …)`) ;
   - valider `?statut=` : valeur hors `EmpruntModel::STATUTS` renvoie `400` avec le format d'erreur v2 ;
   - réponse liste : `{ "data": [présentés], "meta": {"page", "limite", "total"} }`, avec `total` = `compter($statut, $auj)` ;
   - un prêt : `{ "data": {…} }` ; 404 au format v2.
4. **Erreurs v2** : même validation (`Validation::emprunt`), mais réponse `{ "erreur": { "code": "VALIDATION", "message": "Données invalides", "champs": { "carte": "…" } } }` avec **tous** les champs en erreur. Autres codes : `NON_TROUVE` (404), `JSON_INVALIDE` (400).
5. **Routes** : ajouter à la fin de `app/api/routes.php` un groupe `/api/v2` (GET liste, GET un, POST, PUT, DELETE), **sans** middleware de dépréciation.
6. Répondre aux 3 questions de réflexion de la partie 7 dans le suivi.

**Vérifier** :
```bash
curl -s "http://localhost:8000/api/v2/emprunts?page=1&limite=5&statut=retard"
curl -s  http://localhost:8000/api/v1/emprunts        # inchangé
./tests/v1.sh                                         # OK
```

```bash
git add app/api tests
git commit -m "feat(api): version 2"
git push -u origin ws/m2-v2
```

### M2-5 · Partie 9 : `docs/API.md`

Les 5 points demandés : routes de chaque version (verbe, adresse, description, codes), un `curl` et sa réponse **réels** (copier-coller depuis le terminal) pour chaque route, tableau v1 / v2 (cahier D2), calendrier (dépréciation et `Sunset`), conseil de migration en 5 lignes maximum. Test : Mendrika doit réussir à appeler l'API avec ce seul fichier.

```bash
git add docs/API.md
git commit -m "docs: documentation de l'API v1 et v2"
```

### M2-6 · Facultatif (partie 10) : `GET /api` et `X-API-Version`

À faire seulement si les parties obligatoires sont finies.

---

## 7. Points de synchronisation

| Quand | Qui | Action |
|---|---|---|
| **P0** (début, 20 min) | les deux | décisions D1 à D4, mise en place (section 4), tag `v0` |
| **P1** (≈ 1 h 20) | Mendrika fusionne `ws/m1-v1` dans `etape-1-webservice` et pousse ; Mandresy fait `git merge origin/etape-1-webservice` | démarre la v2 et enregistre la référence de `tests/v1.sh` |
| **P2** (≈ 2 h 15) | Mandresy fusionne `ws/m2-v2` ; Mendrika fait `git fetch && git merge origin/etape-1-webservice` | contrôle croisé : chacun lance les deux scripts de test |
| **P3** (≈ 2 h 40) | les deux | relecture croisée, suivi, tag de fin |

Fusion de Mandresy au point P2 :

```bash
git checkout etape-1-webservice
git pull origin etape-1-webservice
git merge --no-ff ws/m2-v2 -m "Merge branch 'ws/m2-v2' : API v2 et documentation"
git push origin etape-1-webservice
```

---

## 8. Fin du TP : contrôle et livrables

À faire à deux, sur `etape-1-webservice` à jour :

```bash
git checkout etape-1-webservice
git pull origin etape-1-webservice
php database/init.php
php tests/run.php            # les tests de l'appli web ne doivent pas avoir régressé
./tests/v1.sh                # OK
./tests/v2.sh                # OK
git log --oneline --graph -25   # un commit par partie, messages lisibles
git status                      # rien à committer
git tag v1.0-api
git push origin v1.0-api
```

Checklist des livrables :

- [ ] Branche `etape-1-webservice` et tag `v1.0-api` poussés — la branche est poussee ; **le tag n'est pas pose**, on le fera a deux une fois la relecture croisee faite (`git tag -a v1.0-api -m "..."` puis `git push origin v1.0-api`)
- [x] Tag `v0` présent
- [x] Aucun SQL dans `app/api/` (ni dans les routes, ni dans les contrôleurs) — verifie par `grep -rniE "\b(SELECT|INSERT|UPDATE|DELETE FROM|JOIN)\b" app/api/` : aucun resultat
- [x] Codes 200, 201, 204, 400, 404 utilisés à bon escient, aucun corps sur le 204 — le `204` renvoie bien 0 octet (`curl -w '%{size_download}'`)
- [x] v1 identique à l'origine (`tests/v1.sh` = OK), v2 conforme au cahier D2
- [x] En-têtes de dépréciation sur la v1 **uniquement**
- [x] `docs/API.md`, `tests/v1.sh`, `tests/v2.sh`
- [x] `Suivi-TP-Webservice.md` rempli : avancement, preuves `curl`, exercice, questions, non-régression, difficultés, usage de l'IA, répartition, bilan
- [x] `README` : ajouter une ligne sur l'API et sur la façon de lancer `tests/v1.sh` et `tests/v2.sh`

### Resultat du controle final (18/12/2026)

```
php database/init.php     Base creee avec succes
php tests/run.php         122 test(s) ok, 0 echec(s), 7 en attente
./tests/v1.sh             OK : 11 verifications sur la v1
./tests/v1.sh diff        OK : la v1 repond exactement comme la reference
./tests/v2.sh             Tous les tests v2 ont reussi (14 verifications)
git status                rien a committer
```

### Ce qui reste, et qui n'est pas de notre ressort seul

- **Poser et pousser le tag `v1.0-api`** : a faire a deux, apres la relecture croisee. Tant
  qu'un membre n'a pas relu le travail de l'autre, marquer une version comme livree serait
  prematurer.
- **La relecture croisee dans l'autre sens** : Mendrika n'a pas encore relu la v2, le PUT ni
  `docs/API.md`. C'est demande par le sujet et ce n'est pas fait.
- **Partie 10 facultative** (cle `X-API-Key` sur les ecritures) : pas commencee.
- **Choisir la version des fichiers en double** du depot (`test-adherents (1).sh`, les deux
  suivis de la partie 1, les deux `Flightphp-Avancement-*`) et **supprimer le dossier mort
  `app/views/adherents copy/`** (7 fichiers suivis par git, references nulle part). On ne l'a
  pas fait tout seul : ce sont des fichiers de l'autre membre.

---

## 9. Pièges propres à ce projet

| Symptôme | Cause probable |
|---|---|
| `Class "app\api\v1\…" not found` | dossier qui ne suit pas le namespace, ou `_` dans le nom de classe (Flight le remplace par `/`) |
| Le prêt créé par l'API provoque une erreur SQL de clé étrangère | `utilisateur_id` passé à `0` : utiliser `null` (paramètre `?int`) |
| Le 204 renvoie `null` dans le corps | `Flight::json(null, 204)` : utiliser `Reponse::vide()` |
| Une URL `/api/...` inconnue renvoie la page HTML | `notFound` de `app/config/routes.php` pas adapté |
| `tests/v1.sh` donne des différences sans qu'on ait touché la v1 | base pas réinitialisée, ou jour différent entre référence et comparaison |
| Les en-têtes de dépréciation sont absents | middleware pas passé en 3e argument de `Flight::group` |
| Le détail d'un prêt web plante après un `git pull` | base ancienne : `php database/migrate.php` (ou `php database/init.php` pour repartir de zéro) |
