# Guide M1 (Mendrika) : de l'état actuel jusqu'au CRUD adhérents complet

Ce guide part de **votre dernier Biblio.zip** (dev = PR #3 fusionnée) et vous amène, fichier par fichier, jusqu'à : création, modification, suppression avec confirmation, historique d'emprunts, messages flash, CSRF et anti double envoi. **Tout le code ci-dessous a été exécuté et testé** (section 5) sur une copie de votre projet.

---

## 0. Ce que j'ai constaté dans votre projet

| # | Constat | Action |
|---|---|---|
| 1 | **Le CSS est déjà sorti du layout** (`public/css/app.css`). Le point « CSP » où vous en étiez est fait pour le CSS. Il reste le **JS** (`public/js/app.js` n'existe pas encore) et le **nonce** sur la balise `<script>`. | Étape 2.5 |
| 2 | **Bug : `/adherents/999` répond HTTP 200**, pas 404 (la page « introuvable » s'affiche, mais avec le mauvais code). Cause : dans le squelette Flight, `http_response_code(404)` est écrasé par l'objet `response` de Flight. | Corrigé avec `Flight::response()->status(404)` (étape 2.3) |
| 3 | En développement, **Tracy est actif** et il remplace `style-src 'self'` par `style-src 'self' 'unsafe-inline'` (visible dans l'en-tête `Content-Security-Policy`). Un `<style>` en ligne **ne serait donc pas bloqué chez vous**, mais le serait en production. | Ne jamais remettre de CSS/JS en ligne |
| 4 | `app/adherents.php` et `app/db.php` (ancien code procédural) sont **toujours là**, inutilisés. `database/init.php` dépend encore de `app/db.php`. | Étape 2.6 : on réécrit `init.php` puis on supprime les deux |
| 5 | Pas de session PHP démarrée : impossible d'avoir des messages flash ou un jeton CSRF. | Étape 2.1 |
| 6 | Pas de dossier `app/log/` (Tracy y écrit ses journaux). | Étape 2.7 |
| 7 | Vous êtes **sur la branche `dev`** avec des modifications non commitées (`schema.sql`, `seed.sql` : ajout de `isbn` et `exemplaires`) et 2 fichiers de plan non suivis. **Règle : aucun commit direct sur `dev`.** | Section 1 |
| 8 | `seed.sql` n'a que 2 adhérents : la pagination (10 par page) ne se voit pas. | Une fois le formulaire fait, créez-en 12 à la main (ou voir 5.3) |

---

## 1. Git : préparer le terrain (5 minutes)

```bash
# Vous êtes sur dev avec des modifications en cours. On met de côté ce qui appartient à M2.
git status

# Le schéma/seed (isbn, exemplaires) relève de feature/schema-v2 (M2) :
git stash push database/schema.sql database/seed.sql -m "isbn-exemplaires-pour-M2"
git diff stash@{0} > /dev/null            # (le stash est conservé ; envoyez-le à M2 : voir plus bas)

# Un seul fichier de plan dans le dépôt (ou aucun) : gardez-en un.
rm docs/Biblio-Plan-restant.md            # doublon

git checkout dev
git pull                                   # récupère d'éventuels commits de M2
git checkout -b feature/socle-formulaires  # branche 1 (voir plus bas)
```

> **Pour M2** : `git stash show -p stash@{0} > isbn-exemplaires.patch` crée un fichier à lui envoyer ; il l'applique avec `git apply isbn-exemplaires.patch` sur sa branche `feature/schema-v2`. Sinon, `git stash pop` plus tard si M2 ne touche pas à ces lignes.

### Deux branches, dans cet ordre

| Branche | Contenu | Pourquoi séparée |
|---|---|---|
| `feature/socle-formulaires` | Session, `flash()`, CSRF, `BaseController`, correctif 404, layout + `app.js`, nettoyage, `app/log` | **M2 en a besoin tout de suite** (auth, livres). Petite PR, relue vite, fusionnée en premier. |
| `feature/adherents-formulaires` | Validation, modèle, contrôleur, routes, vues (créer, modifier, supprimer, historique) | Le gros de votre travail. Créée depuis `dev` **après** la fusion de la première. |

> ⚠️ **Prévenez M2 maintenant** : le plan lui attribuait `flash()`, le jeton CSRF et la validation (branche `retour-utilisateur`). Vous les écrivez ici car vos formulaires en ont besoin. M2 garde : gestionnaire d'erreurs 500, page d'erreurs, indicateur de chargement global, accessibilité. Message prêt à envoyer en section 7.

---

## 2. Branche `feature/socle-formulaires`

### 2.1 `app/config/bootstrap.php` : démarrer la session

Avant la ligne `require('services.php');`, ajoutez :

```php
// Session PHP (messages flash, jeton CSRF, puis connexion). Cookie illisible par JavaScript.
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

require('services.php');
```

*Pourquoi `HttpOnly` et `SameSite`* : le premier empêche un script injecté de lire le cookie, le second limite l'envoi du cookie depuis un autre site (aide contre le CSRF). C'est ce que dit votre note de recherche sur les sessions.

### 2.2 `app/helpers.php` : remplacer tout le fichier

```php
<?php
/** Échappe un texte avant affichage HTML (protection XSS). */
function e(?string $texte): string {
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}

/** Message flash : à appeler avant une redirection. $type = 'succes' ou 'erreur'. */
function flash(string $type, string $message): void {
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Récupère les messages flash et les efface (affichés une seule fois). */
function flash_lire(): array {
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/** Jeton CSRF de la session (créé au besoin). */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Champ caché à mettre dans chaque formulaire POST. */
function csrf_champ(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/**
 * Vérifie le jeton reçu. Le jeton est renouvelé après chaque POST accepté :
 * un second envoi du même formulaire est donc refusé (anti double envoi).
 */
function csrf_valide(?string $recu): bool {
    $attendu = $_SESSION['csrf'] ?? '';
    $ok = $attendu !== '' && is_string($recu) && hash_equals($attendu, $recu);
    if ($ok) {
        unset($_SESSION['csrf']);
    }
    return $ok;
}

/** Ancienne valeur saisie (pour ré-afficher le formulaire après une erreur). */
function ancien(array $donnees, string $champ, string $defaut = ''): string {
    return e((string) ($donnees[$champ] ?? $defaut));
}
```

*À retenir pour la présentation* (besoin 6, pièges) : le jeton est **renouvelé après chaque POST accepté**. Un second envoi du même formulaire (double clic, rechargement) est donc refusé : c'est l'anti double envoi. Le JS (2.5) empêche en plus le double clic.

### 2.3 `app/controllers/BaseController.php` : nouveau fichier

```php
<?php
namespace app\controllers;

use Flight;

abstract class BaseController
{
    /** Affiche une vue à l'intérieur du layout. */
    public function afficher(string $vue, array $donnees = [], string $titre = 'Biblio'): void
    {
        Flight::render($vue, $donnees, 'contenu');
        Flight::render('layout', ['titre' => $titre]);
    }

    /** Vraie réponse HTTP 404 (Flight::response()->status, pas http_response_code). */
    public function introuvable(): void
    {
        Flight::response()->status(404);
        $this->afficher('erreurs/404', [], 'Page introuvable');
    }

    public function interdit(string $message = "Vous n'avez pas le droit d'effectuer cette action."): void
    {
        Flight::response()->status(403);
        $this->afficher('erreurs/403', ['message' => $message], 'Accès refusé');
    }

    /** Valeurs envoyées en POST sous forme de tableau. */
    protected function donneesPost(): array
    {
        return Flight::request()->data->getData();
    }

    /** Refuse le POST (403) si le jeton CSRF est absent, faux ou déjà utilisé. */
    protected function csrfOk(): bool
    {
        if (csrf_valide($this->donneesPost()['csrf'] ?? null)) {
            return true;
        }
        $this->interdit('Le formulaire a expiré ou a déjà été envoyé. Revenez en arrière et recommencez.');
        return false;
    }
}
```

C'est ici que le bug du 404 est corrigé (`Flight::response()->status(404)`). `AdherentController` va en hériter, et plus tard `LivreController`, `EmpruntController`, etc. (M2 aussi).

### 2.4 `app/views/layout.php`, `partials/flash.php`, `partials/menu.php`, `erreurs/403.php`

`app/views/layout.php` (remplacer) :

```php
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titre) ?> – Biblio</title>
  <link rel="icon" href="data:,">
  <link rel="stylesheet" href="/css/app.css">
</head>
<body>
  <?php require __DIR__ . '/partials/menu.php'; ?>
  <main>
    <?php require __DIR__ . '/partials/flash.php'; ?>
    <?= $contenu ?>
  </main>
  <script src="/js/app.js" nonce="<?= e((string) Flight::get('csp_nonce')) ?>" defer></script>
</body>
</html>
```

`app/views/partials/flash.php` (nouveau) : message avec **icône et texte** (pas la couleur seule), `role="alert"` pour une erreur, affiché une seule fois.

```php
<?php foreach (flash_lire() as $m): ?>
  <?php $ok = $m['type'] === 'succes'; ?>
  <div class="flash <?= $ok ? 'flash-succes' : 'flash-erreur' ?>" role="<?= $ok ? 'status' : 'alert' ?>">
    <strong><?= $ok ? '✔ Succès :' : '✖ Erreur :' ?></strong> <?= e($m['message']) ?>
  </div>
<?php endforeach; ?>
```

`app/views/erreurs/403.php` (nouveau) :

```php
<h1>Accès refusé</h1>
<p class="flash flash-erreur" role="alert"><strong>✖</strong> <?= e($message ?? "Vous n'avez pas le droit d'effectuer cette action.") ?></p>
<p><a href="/adherents">Retour à la liste des adhérents</a></p>
```

`app/views/erreurs/404.php` : inchangé.

### 2.5 `public/js/app.js` (nouveau) et styles

Le CSP du squelette n'autorise **que** les scripts avec le bon nonce : d'où `nonce="<?= ... ?>"` dans le layout, et **aucun** `onclick="..."` dans les vues.

```js
// Anti double envoi + retour visuel : le bouton est désactivé après le premier clic.
// (Pas de onclick="..." dans le HTML : le CSP du squelette l'interdit.)
document.addEventListener('submit', function (event) {
  var bouton = event.target.querySelector('button[type="submit"]');
  if (!bouton || bouton.disabled) {
    return;
  }
  var texte = bouton.getAttribute('data-chargement');
  if (texte) {
    bouton.textContent = texte;
  }
  // Désactivé après l'envoi pour que le formulaire parte bien avec ses valeurs.
  setTimeout(function () { bouton.disabled = true; }, 0);
});
```

Ajoutez à la **fin** de `public/css/app.css` :

```css
/* ---- Retour utilisateur et formulaires ---- */
.flash { padding: 12px 16px; border-radius: 6px; border: 1px solid; margin: 0 0 16px; }
.flash-succes { background: #e8f5e9; border-color: #2e7d32; color: #1b5e20; }
.flash-erreur { background: #fdecea; border-color: #c62828; color: #8e0000; }
.champ { margin-bottom: 16px; }
.champ label { display: block; font-weight: 600; margin-bottom: 4px; }
.champ input { width: 100%; max-width: 420px; padding: 10px; border: 1px solid #888; border-radius: 4px; font-size: 1rem; }
.champ input[aria-invalid="true"] { border-color: #c62828; border-width: 2px; }
.erreur-champ { color: #8e0000; margin: 4px 0 0; }
.btn { display: inline-block; padding: 10px 16px; min-height: 44px; box-sizing: border-box; border: 1px solid #1f3a5f; border-radius: 6px; background: #fff; color: #1f3a5f; text-decoration: none; font-size: 1rem; cursor: pointer; }
.btn-principal { background: #1f3a5f; color: #fff; }
.btn-danger { background: #b71c1c; border-color: #b71c1c; color: #fff; }
.btn[disabled] { opacity: .6; cursor: wait; }
.actions { display: flex; gap: 12px; flex-wrap: wrap; }
.actions-ligne a { margin-right: 10px; }
.fil { color: #555; font-size: .9rem; }
```

(`min-height: 44px` sur les boutons : taille de zone tactile. **Notez la source réellement lue** dans la note de recherche, par exemple les critères WCAG 2.2 sur la taille des cibles. Ne mettez pas la valeur sans source.)

### 2.6 Nettoyage de l'ancien code procédural

`database/init.php` (remplacer) : il n'utilise plus `app/db.php`, et lit le même fichier que `config.php`.

```php
<?php
// Recrée la base : php database/init.php (depuis la racine du projet)
$fichier = __DIR__ . '/../database.sqlite';   // même chemin que app/config/config.php
if (file_exists($fichier)) {
    unlink($fichier);
}

$pdo = new PDO('sqlite:' . $fichier);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
$pdo->exec(file_get_contents(__DIR__ . '/seed.sql'));

echo "Base créée avec succès\n";
```

Puis :

```bash
php database/init.php          # doit afficher "Base créée avec succès"
git rm app/adherents.php app/db.php
```

### 2.7 Dossier de journaux et `.gitignore`

```bash
mkdir -p app/log && touch app/log/.gitkeep
```

`.gitignore` (remplacer) :

```
vendor/
*.sqlite
app/config/config.php
app/log/*
!app/log/.gitkeep
.DS_Store
.vscode/
```

### 2.8 Vérifier, commiter, pousser

```bash
php -S localhost:8000 -t public
# ouvrir http://localhost:8000/adherents  -> la liste s'affiche, le CSS est appliqué
curl -i http://localhost:8000/adherents/9999 | head -1      # doit afficher HTTP/1.1 404

git add -A
git commit -m "Ajoute session, messages flash, jeton CSRF et BaseController"
git push -u origin feature/socle-formulaires
```

Sur GitHub : **Pull Request → `dev`**, assignez M2 en relecteur. Dès qu'il fusionne :

```bash
git checkout dev && git pull
git branch -d feature/socle-formulaires
git checkout -b feature/adherents-formulaires
```

---

## 3. Branche `feature/adherents-formulaires`

Ordre conseillé : **modèle → validation → contrôleur → routes → vues → test**. Chaque couche se teste (`php -l`) avant la suivante.

### 3.1 `app/models/AdherentModel.php` : ajouter les méthodes

Gardez vos 3 méthodes existantes (`compterActifs`, `listeActifs`, `trouverActif`) et ajoutez celles-ci **avant l'accolade finale de la classe** :

```php
    public function emailExiste(string $email, ?int $sauf = null): bool {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM adherents WHERE lower(email) = lower(:email) AND id != :sauf'
        );
        $stmt->execute([':email' => $email, ':sauf' => $sauf ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Prochain numéro de carte libre : C0001, C0002, ... */
    private function prochainNumeroCarte(): string {
        $max = (int) $this->pdo->query(
            "SELECT COALESCE(MAX(CAST(substr(numero_carte, 2) AS INTEGER)), 0) FROM adherents"
        )->fetchColumn();
        return 'C' . str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
    }

    public function creer(array $d): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO adherents (numero_carte, nom, prenom, email, telephone)
             VALUES (:carte, :nom, :prenom, :email, :tel)'
        );
        $stmt->execute([
            ':carte'  => $this->prochainNumeroCarte(),
            ':nom'    => trim($d['nom']),
            ':prenom' => trim($d['prenom']),
            ':email'  => trim($d['email']),
            ':tel'    => trim($d['telephone'] ?? '') ?: null,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function modifier(int $id, array $d): void {
        $stmt = $this->pdo->prepare(
            'UPDATE adherents SET nom = :nom, prenom = :prenom, email = :email, telephone = :tel
             WHERE id = :id AND actif = 1'
        );
        $stmt->execute([
            ':nom'    => trim($d['nom']),
            ':prenom' => trim($d['prenom']),
            ':email'  => trim($d['email']),
            ':tel'    => trim($d['telephone'] ?? '') ?: null,
            ':id'     => $id,
        ]);
    }

    /** Nombre de livres que l'adhérent n'a pas encore rendus. */
    public function compterEmpruntsEnCours(int $id): int {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM emprunts WHERE adherent_id = :id AND date_retour_effective IS NULL'
        );
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    /** Suppression logique : l'historique des emprunts est conservé. */
    public function desactiver(int $id): void {
        $stmt = $this->pdo->prepare('UPDATE adherents SET actif = 0 WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    /** Historique des emprunts : UNE seule requête avec jointure (pas de N+1). */
    public function historiqueEmprunts(int $id): array {
        $stmt = $this->pdo->prepare(
            'SELECT e.id, l.id AS livre_id, l.titre, e.date_emprunt, e.date_retour_prevue, e.date_retour_effective
             FROM emprunts e
             JOIN livres l ON l.id = e.livre_id
             WHERE e.adherent_id = :id
             ORDER BY e.date_emprunt DESC'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
```

Points à savoir expliquer :
- **Requêtes préparées partout** (pas d'injection SQL).
- `desactiver()` fait `actif = 0` : **suppression logique**, l'historique des emprunts reste cohérent (clé étrangère).
- `historiqueEmprunts()` : **une seule requête avec `JOIN`**. Faire une requête par emprunt dans une boucle serait le piège « N+1 » du cours.
- Le numéro de carte est **généré** (C0001, C0002…) : l'utilisateur ne peut pas créer de doublon.

### 3.2 `app/utils/Validation.php` : nouveau fichier

```php
<?php
namespace app\utils;

class Validation
{
    /** Retourne un tableau [champ => message]. Vide = tout est valide. */
    public static function adherent(array $d, \app\models\AdherentModel $model, ?int $idActuel = null): array
    {
        $erreurs = [];
        $nom = trim((string) ($d['nom'] ?? ''));
        $prenom = trim((string) ($d['prenom'] ?? ''));
        $email = trim((string) ($d['email'] ?? ''));
        $tel = trim((string) ($d['telephone'] ?? ''));

        if ($nom === '') {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($nom) > 80) {
            $erreurs['nom'] = 'Le nom ne doit pas dépasser 80 caractères.';
        }

        if ($prenom === '') {
            $erreurs['prenom'] = 'Le prénom est obligatoire.';
        } elseif (mb_strlen($prenom) > 80) {
            $erreurs['prenom'] = 'Le prénom ne doit pas dépasser 80 caractères.';
        }

        if ($email === '') {
            $erreurs['email'] = "L'adresse e-mail est obligatoire.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = "L'adresse e-mail doit être de la forme nom@domaine.mg (exemple : hery@univ.example).";
        } elseif ($model->emailExiste($email, $idActuel)) {
            $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée par un autre adhérent.';
        }

        if ($tel !== '' && !preg_match('/^[0-9 +]{6,20}$/', $tel)) {
            $erreurs['telephone'] = 'Le téléphone ne doit contenir que des chiffres, des espaces ou un « + » (6 à 20 caractères).';
        }

        return $erreurs;
    }
}
```

*Pourquoi côté serveur* : la validation du navigateur (`required`, `type="email"`) est là pour le confort ; elle se contourne en une ligne. **La vraie validation est ici.** Les messages sont **par champ et précis** (piège « message vague »).

### 3.3 `app/controllers/AdherentController.php` : remplacer tout le fichier

```php
<?php
namespace app\controllers;

use app\models\AdherentModel;
use app\utils\Validation;
use Flight;

class AdherentController extends BaseController
{
    private AdherentModel $model;

    public function __construct(AdherentModel $model)
    {
        $this->model = $model;
    }

    public function accueil(): void
    {
        Flight::redirect('/adherents');
    }

    public function liste(): void
    {
        $parPage = 10;
        $total = $this->model->compterActifs();
        $pages = max(1, (int) ceil($total / $parPage));
        $page = (int) (Flight::request()->query->page ?? 1);
        $page = min(max($page, 1), $pages);

        $this->afficher('adherents/liste', [
            'adherents' => $this->model->listeActifs($page, $parPage),
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ], 'Adhérents');
    }

    public function detail(string $id): void
    {
        $adherent = $this->model->trouverActif((int) $id);
        if ($adherent === null) {
            $this->introuvable();
            return;
        }
        $this->afficher('adherents/detail', [
            'adherent' => $adherent,
            'emprunts' => $this->model->historiqueEmprunts((int) $id),
        ], 'Détail adhérent');
    }

    /* ---------- Création ---------- */

    public function nouveau(): void
    {
        $this->afficher('adherents/formulaire', [
            'donnees' => [], 'erreurs' => [],
            'action' => '/adherents', 'titreForm' => 'Nouvel adhérent',
            'retour' => '/adherents',
        ], 'Nouvel adhérent');
    }

    public function creer(): void
    {
        if (!$this->csrfOk()) {
            return;
        }
        $d = $this->donneesPost();
        $erreurs = Validation::adherent($d, $this->model);

        if ($erreurs !== []) {
            Flight::response()->status(422);
            $this->afficher('adherents/formulaire', [
                'donnees' => $d, 'erreurs' => $erreurs,
                'action' => '/adherents', 'titreForm' => 'Nouvel adhérent',
                'retour' => '/adherents',
            ], 'Nouvel adhérent');
            return;
        }

        $id = $this->model->creer($d);
        flash('succes', 'Adhérent créé avec succès.');
        Flight::redirect('/adherents/' . $id);
    }

    /* ---------- Modification ---------- */

    public function editer(string $id): void
    {
        $adherent = $this->model->trouverActif((int) $id);
        if ($adherent === null) {
            $this->introuvable();
            return;
        }
        $this->afficher('adherents/formulaire', [
            'donnees' => $adherent, 'erreurs' => [],
            'action' => '/adherents/' . (int) $id . '/modifier',
            'titreForm' => 'Modifier ' . $adherent['prenom'] . ' ' . $adherent['nom'],
            'retour' => '/adherents/' . (int) $id,
        ], 'Modifier un adhérent');
    }

    public function modifier(string $id): void
    {
        $adherent = $this->model->trouverActif((int) $id);
        if ($adherent === null) {
            $this->introuvable();
            return;
        }
        if (!$this->csrfOk()) {
            return;
        }
        $d = $this->donneesPost();
        $erreurs = Validation::adherent($d, $this->model, (int) $id);

        if ($erreurs !== []) {
            Flight::response()->status(422);
            $this->afficher('adherents/formulaire', [
                'donnees' => $d, 'erreurs' => $erreurs,
                'action' => '/adherents/' . (int) $id . '/modifier',
                'titreForm' => 'Modifier ' . $adherent['prenom'] . ' ' . $adherent['nom'],
                'retour' => '/adherents/' . (int) $id,
            ], 'Modifier un adhérent');
            return;
        }

        $this->model->modifier((int) $id, $d);
        flash('succes', 'Adhérent modifié avec succès.');
        Flight::redirect('/adherents/' . (int) $id);
    }

    /* ---------- Suppression (logique) ---------- */

    public function confirmerSuppression(string $id): void
    {
        $adherent = $this->model->trouverActif((int) $id);
        if ($adherent === null) {
            $this->introuvable();
            return;
        }
        $this->afficher('adherents/supprimer', [
            'adherent' => $adherent,
            'enCours' => $this->model->compterEmpruntsEnCours((int) $id),
        ], 'Supprimer un adhérent');
    }

    public function supprimer(string $id): void
    {
        $adherent = $this->model->trouverActif((int) $id);
        if ($adherent === null) {
            $this->introuvable();
            return;
        }
        if (!$this->csrfOk()) {
            return;
        }
        if ($this->model->compterEmpruntsEnCours((int) $id) > 0) {
            flash('erreur', 'Suppression impossible : cet adhérent a encore des livres à rendre.');
            Flight::redirect('/adherents/' . (int) $id);
            return;
        }
        $this->model->desactiver((int) $id);
        flash('succes', 'Adhérent supprimé. Son historique d\'emprunts est conservé.');
        Flight::redirect('/adherents');
    }
}
```

Les trois réflexes à reconnaître dans ce fichier :
1. **POST → Redirect → GET** : après un succès, `Flight::redirect()` (le navigateur recharge en GET : pas de renvoi du formulaire avec F5).
2. En cas d'erreur de validation : on **réaffiche le formulaire avec les valeurs saisies** et le code **422**.
3. **Jamais de suppression par GET** : `GET /supprimer` affiche la confirmation, `POST /supprimer` exécute.

### 3.4 `app/config/routes.php` : remplacer tout le fichier

```php
<?php

use app\controllers\AdherentController;
use app\models\AdherentModel;
use app\middlewares\SecurityHeadersMiddleware;
use flight\net\Router;

/**
 * @var Router $router
 * @var flight\Engine $app
 */

$adherents = new AdherentController(new AdherentModel($app->db()));

// Adresse inconnue : vraie réponse 404 (le statut passe par l'objet response de Flight)
Flight::map('notFound', function () use ($adherents) {
    $adherents->introuvable();
});

$router->group('', function (Router $router) use ($adherents) {

    $router->get('/', [$adherents, 'accueil']);

    // --- Adhérents ---
    $router->get('/adherents', [$adherents, 'liste']);
    $router->get('/adherents/nouveau', [$adherents, 'nouveau']);
    $router->post('/adherents', [$adherents, 'creer']);
    $router->get('/adherents/@id:[0-9]+', [$adherents, 'detail']);
    $router->get('/adherents/@id:[0-9]+/modifier', [$adherents, 'editer']);
    $router->post('/adherents/@id:[0-9]+/modifier', [$adherents, 'modifier']);
    $router->get('/adherents/@id:[0-9]+/supprimer', [$adherents, 'confirmerSuppression']);
    $router->post('/adherents/@id:[0-9]+/supprimer', [$adherents, 'supprimer']);

}, [SecurityHeadersMiddleware::class]);
```

L'ordre compte peu ici, car `@id:[0-9]+` n'accepte que des chiffres : `/adherents/nouveau` n'est jamais pris pour un identifiant.

> **Quand M2 aura fusionné `auth-roles`** : c'est dans ce fichier que vous mettrez les routes de gestion dans un groupe protégé (voir section 6). En attendant, laissez un commentaire `// TODO droits : gestionnaire` au-dessus de chaque route de modification, pour ne pas l'oublier.

### 3.5 Vues

`app/views/adherents/formulaire.php` (nouveau, sert à la création **et** à la modification) :

```php
<?php
/** Variables : $donnees, $erreurs, $action, $titreForm, $retour */
$champs = [
    'nom'       => ['Nom', 'text', true],
    'prenom'    => ['Prénom', 'text', true],
    'email'     => ['E-mail', 'email', true],
    'telephone' => ['Téléphone (facultatif)', 'tel', false],
];
?>
<p class="fil"><a href="/adherents">Adhérents</a> › <?= e($titreForm) ?></p>
<h1><?= e($titreForm) ?></h1>

<?php if (!empty($erreurs)): ?>
  <p class="flash flash-erreur" role="alert"><strong>✖ Erreur :</strong> le formulaire contient <?= count($erreurs) ?> erreur(s). Corrigez-les puis réessayez.</p>
<?php endif; ?>

<?php if (!empty($donnees['numero_carte'])): ?>
  <p>Numéro de carte : <strong><?= e($donnees['numero_carte']) ?></strong> (attribué automatiquement)</p>
<?php endif; ?>

<form method="post" action="<?= e($action) ?>" novalidate>
  <?= csrf_champ() ?>
  <?php foreach ($champs as $nom => [$libelle, $type, $requis]): ?>
    <div class="champ">
      <label for="<?= $nom ?>"><?= e($libelle) ?><?= $requis ? ' *' : '' ?></label>
      <input id="<?= $nom ?>" name="<?= $nom ?>" type="<?= $type ?>"
             value="<?= ancien($donnees, $nom) ?>"
             <?= $requis ? 'required' : '' ?>
             <?= isset($erreurs[$nom]) ? 'aria-invalid="true" aria-describedby="err-' . $nom . '"' : '' ?>>
      <?php if (isset($erreurs[$nom])): ?>
        <p class="erreur-champ" id="err-<?= $nom ?>" role="alert">✖ <?= e($erreurs[$nom]) ?></p>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>

  <p class="actions">
    <button type="submit" class="btn btn-principal" data-chargement="Enregistrement…">Enregistrer</button>
    <a class="btn" href="<?= e($retour) ?>">Annuler</a>
  </p>
</form>
```

`app/views/adherents/supprimer.php` (nouveau, page de confirmation) :

```php
<p class="fil"><a href="/adherents">Adhérents</a> › <a href="/adherents/<?= (int) $adherent['id'] ?>"><?= e($adherent['prenom']) ?> <?= e($adherent['nom']) ?></a> › Suppression</p>
<h1>Supprimer cet adhérent ?</h1>

<p>Vous allez supprimer <strong><?= e($adherent['prenom']) ?> <?= e($adherent['nom']) ?></strong> (carte <?= e($adherent['numero_carte']) ?>).</p>

<?php if ($enCours > 0): ?>
  <p class="flash flash-erreur" role="alert"><strong>✖ Impossible :</strong> cet adhérent a encore <?= (int) $enCours ?> livre(s) à rendre.</p>
  <p><a class="btn" href="/adherents/<?= (int) $adherent['id'] ?>">Retour à la fiche</a></p>
<?php else: ?>
  <p>L'adhérent disparaîtra des listes, mais son historique d'emprunts est conservé.</p>
  <form method="post" action="/adherents/<?= (int) $adherent['id'] ?>/supprimer">
    <?= csrf_champ() ?>
    <p class="actions">
      <button type="submit" class="btn btn-danger" data-chargement="Suppression…">Oui, supprimer</button>
      <a class="btn" href="/adherents/<?= (int) $adherent['id'] ?>">Annuler</a>
    </p>
  </form>
<?php endif; ?>
```

`app/views/adherents/detail.php` (remplacer : actions + historique + fil d'Ariane + état vide) :

```php
<p class="fil"><a href="/adherents">Adhérents</a> › <?= e($adherent['prenom']) ?> <?= e($adherent['nom']) ?></p>
<h1><?= e($adherent['prenom']) ?> <?= e($adherent['nom']) ?></h1>

<ul>
  <li>Numéro de carte : <?= e($adherent['numero_carte']) ?></li>
  <li>Email : <?= e($adherent['email']) ?></li>
  <li>Téléphone : <?= e($adherent['telephone']) ?></li>
  <li>Inscrit le : <?= e($adherent['date_inscription']) ?></li>
</ul>

<p class="actions">
  <a class="btn" href="/adherents/<?= (int) $adherent['id'] ?>/modifier">Modifier</a>
  <a class="btn btn-danger" href="/adherents/<?= (int) $adherent['id'] ?>/supprimer">Supprimer</a>
</p>

<h2>Historique des emprunts</h2>
<?php if (empty($emprunts)): ?>
  <p class="vide">Cet adhérent n'a encore emprunté aucun livre.</p>
<?php else: ?>
  <table>
    <thead><tr><th>Livre</th><th>Emprunté le</th><th>À rendre le</th><th>Statut</th></tr></thead>
    <tbody>
      <?php foreach ($emprunts as $em): ?>
        <?php
          $rendu = $em['date_retour_effective'] !== null;
          $retard = !$rendu && $em['date_retour_prevue'] < date('Y-m-d');
        ?>
        <tr>
          <td><?= e($em['titre']) ?></td>
          <td><?= e($em['date_emprunt']) ?></td>
          <td><?= e($em['date_retour_prevue']) ?></td>
          <td><?= $rendu ? 'Rendu le ' . e($em['date_retour_effective']) : ($retard ? '⚠ En retard' : 'En cours') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<p><a href="/adherents">← Retour à la liste</a></p>
```

`app/views/adherents/liste.php` (remplacer) :

```php
<h1>Adhérents (<?= (int) $total ?>)</h1>
<p><a class="btn btn-principal" href="/adherents/nouveau">+ Nouvel adhérent</a></p>

<?php if (empty($adherents)): ?>
  <p class="vide">Aucun adhérent pour le moment.</p>
<?php else: ?>
  <table>
    <thead>
      <tr><th>Carte</th><th>Nom</th><th>Prénom</th><th>Email</th><th></th></tr>
    </thead>
    <tbody>
      <?php foreach ($adherents as $a): ?>
        <tr>
          <td><?= e($a['numero_carte']) ?></td>
          <td><?= e($a['nom']) ?></td>
          <td><?= e($a['prenom']) ?></td>
          <td><?= e($a['email']) ?></td>
          <td class="actions-ligne">
            <a href="/adherents/<?= (int) $a['id'] ?>">Détail</a>
            <a href="/adherents/<?= (int) $a['id'] ?>/modifier">Modifier</a>
            <a href="/adherents/<?= (int) $a['id'] ?>/supprimer">Supprimer</a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <p class="pagination">
    <?php if ($page > 1): ?><a href="/adherents?page=<?= $page - 1 ?>">« Précédent</a><?php endif; ?>
    <span>Page <?= (int) $page ?> sur <?= (int) $pages ?></span>
    <?php if ($page < $pages): ?><a href="/adherents?page=<?= $page + 1 ?>">Suivant »</a><?php endif; ?>
  </p>
<?php endif; ?>
```

### 3.6 Commiter

```bash
php -l app/controllers/AdherentController.php
for f in $(find app -name '*.php'); do php -l $f | grep -v "^No syntax"; done   # aucune sortie = OK

git add -A
git commit -m "Ajoute création, modification et suppression avec confirmation des adhérents"
git push -u origin feature/adherents-formulaires
```

Vous pouvez faire 2 ou 3 commits plus petits (modèle + validation, contrôleur + routes, vues) : l'historique sera plus lisible pour l'enseignant.

---

## 4. Ce que couvre ce travail dans les 10 besoins

| Besoin | Éléments traités | Pièges évités |
|---|---|---|
| 3 Navigation | Fil d'Ariane sur détail et formulaires, bouton Retour, 404/403 avec lien de retour | Aucun retour arrière, liens morts |
| 4 Liste | État vide, boutons d'action par ligne | Liste vide sans message |
| 5 Détail | Historique d'emprunts (1 requête), actions, 404 | N+1, identifiant inexistant |
| 6 Formulaire | Champs typés, validation serveur, un message par champ, valeurs conservées, Annuler/Enregistrer | Client seul, message vague, saisie perdue, **double envoi** |
| 7 Suppression | Confirmation, suppression logique, refus si livres à rendre, POST uniquement | Aucune confirmation, orphelins, restauration impossible (données gardées) |
| 10 Retour utilisateur | Flash succès/erreur avec icône + texte, bouton « Enregistrement… » | Couleur seule, aucun retour après action |

**Reste pour ces besoins** : protéger par rôle (besoin 2, après la branche de M2), et la **restauration** d'un adhérent supprimé (optionnelle, niveau 3).

---

## 5. Tester

### 5.1 Script automatique (à lancer serveur démarré)

Enregistrez-le dans `docs/test-adherents.sh`, puis lancez `bash docs/test-adherents.sh` (autre terminal que le serveur). **Lancez `php database/init.php` avant**, car le script crée des adhérents.

```bash
#!/usr/bin/env bash
# Usage : php database/init.php && php -S localhost:8000 -t public   (autre terminal)
#         bash docs/test-adherents.sh
B=${1:-http://localhost:8000}; J=$(mktemp); O=$(mktemp); ECHECS=0

code() { curl -s -o "$O" -w "%{http_code}" -b "$J" -c "$J" "$@"; }
jeton() { curl -s -b "$J" -c "$J" "$B$1" | grep -o 'name="csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
verifie() { # description, attendu, obtenu
  if [ "$2" = "$3" ]; then echo "OK      $1 ($3)"; else echo "ÉCHEC   $1 : attendu $2, obtenu $3"; ECHECS=$((ECHECS+1)); fi
}

verifie "Liste"                                   200 "$(code $B/adherents)"
verifie "Identifiant inexistant"                  404 "$(code $B/adherents/9999)"
verifie "Identifiant non numérique"               404 "$(code $B/adherents/abc)"
verifie "Adresse inconnue"                        404 "$(code $B/nimporte-quoi)"
verifie "Formulaire de création"                  200 "$(code $B/adherents/nouveau)"
verifie "POST sans jeton CSRF refusé"             403 "$(code -X POST -d 'nom=A&prenom=B&email=a@b.mg' $B/adherents)"

T=$(jeton /adherents/nouveau)
verifie "POST invalide (champs vides, mauvais e-mail)" 422 "$(code -X POST -d "csrf=$T&nom=&prenom=B&email=pasunmail" $B/adherents)"
grep -q 'Le nom est obligatoire' "$O" && echo "OK      message précis sous le champ nom" || { echo "ÉCHEC   message d'erreur du nom absent"; ECHECS=$((ECHECS+1)); }

T=$(jeton /adherents/nouveau)
verifie "POST valide -> redirection"              303 "$(code -X POST -d "csrf=$T&nom=Test&prenom=Neo&email=neo@univ.example&telephone=0341234567" $B/adherents)"
verifie "Rejeu du même jeton refusé (double envoi)" 403 "$(code -X POST -d "csrf=$T&nom=Test&prenom=Neo&email=neo@univ.example" $B/adherents)"

# Le message flash du POST valide a pu être affiché par la page 403 ci-dessus : on en refait un propre.
T=$(jeton /adherents/nouveau)
verifie "E-mail déjà pris (casse différente)"     422 "$(code -X POST -d "csrf=$T&nom=Z&prenom=Z&email=NEO@univ.example" $B/adherents)"

NOUVEAU=$(curl -s -b "$J" -c "$J" "$B/adherents" | grep -o '/adherents/[0-9]*/modifier' | sed 's#/adherents/##;s#/modifier##' | sort -n | tail -1)
verifie "Fiche du nouvel adhérent (id $NOUVEAU)"  200 "$(code $B/adherents/$NOUVEAU)"
verifie "Formulaire de modification"              200 "$(code $B/adherents/$NOUVEAU/modifier)"
T=$(jeton /adherents/$NOUVEAU/modifier)
verifie "Modification valide"                     303 "$(code -X POST -d "csrf=$T&nom=Modifie&prenom=Neo&email=neo@univ.example" $B/adherents/$NOUVEAU/modifier)"
code $B/adherents/$NOUVEAU > /dev/null
grep -q 'flash-succes' "$O" && echo "OK      message flash de succès affiché" || { echo "ÉCHEC   pas de message flash"; ECHECS=$((ECHECS+1)); }
code $B/adherents/$NOUVEAU > /dev/null
grep -q 'flash-succes' "$O" && { echo "ÉCHEC   le message flash est resté affiché"; ECHECS=$((ECHECS+1)); } || echo "OK      le message flash a disparu au rechargement"

verifie "Page de confirmation de suppression"     200 "$(code $B/adherents/$NOUVEAU/supprimer)"
verifie "Un GET ne supprime rien"                 200 "$(code $B/adherents/$NOUVEAU)"

T=$(jeton /adherents/nouveau)
verifie "Suppression refusée (livre non rendu)"   303 "$(code -X POST -d "csrf=$T" $B/adherents/1/supprimer)"
code $B/adherents/1 > /dev/null
grep -q 'flash-erreur' "$O" && echo "OK      message d'erreur affiché" || { echo "ÉCHEC   pas de message d'erreur"; ECHECS=$((ECHECS+1)); }

T=$(jeton /adherents/$NOUVEAU/supprimer)
verifie "Suppression valide"                      303 "$(code -X POST -d "csrf=$T" $B/adherents/$NOUVEAU/supprimer)"
verifie "Adhérent supprimé = 404"                 404 "$(code $B/adherents/$NOUVEAU)"

T=$(jeton /adherents/nouveau)
code -X POST --data-urlencode "csrf=$T" --data-urlencode 'nom=<b>x</b>' -d 'prenom=P&email=xss@u.mg' $B/adherents > /dev/null
code $B/adherents > /dev/null
grep -q '&lt;b&gt;x&lt;/b&gt;' "$O" && echo "OK      XSS : le HTML saisi est échappé" || { echo "ÉCHEC   XSS : HTML non échappé"; ECHECS=$((ECHECS+1)); }

echo; [ $ECHECS -eq 0 ] && echo "Tous les tests passent." || echo "$ECHECS test(s) en échec."
rm -f "$J" "$O"
```

Résultat attendu : chaque ligne commence par `OK`, et la dernière affiche **« Tous les tests passent. »** (c'est le résultat que j'ai obtenu sur une copie de votre projet).

### 5.2 Tests manuels dans le navigateur

| Action | Résultat attendu |
|---|---|
| Créer un adhérent valide | Redirection vers sa fiche + message vert « ✔ Succès » **une seule fois** (rechargez : il disparaît) |
| Envoyer le formulaire vide | Messages d'erreur rouges **sous chaque champ**, valeurs saisies conservées |
| Créer avec un e-mail déjà pris | Erreur « déjà utilisée », même en changeant la casse |
| Nom `<b>test</b>` | Affiché tel quel (pas en gras) |
| Double clic sur Enregistrer | Un seul adhérent créé |
| Recharger la page après la création (F5) | Pas de nouvel envoi |
| Supprimer l'adhérent n°1 (livre non rendu) | Page de confirmation avec « Impossible », pas de bouton de suppression |
| Supprimer un autre adhérent | Confirmation, puis liste avec message de succès ; `/adherents/ID` répond **404** |
| `curl -i localhost:8000/adherents/9999` | `HTTP/1.1 404` |

### 5.3 Données pour la pagination

Créez 12 adhérents avec le formulaire, ou ajoutez-les dans `seed.sql` **sur la branche de M2** (`schema-v2`, il prévoit 15 adhérents). Vérifiez alors `/adherents?page=2`, `?page=999`, `?page=abc`.

### 5.4 Vérifier le CSP pour de vrai

Ouvrez la console du navigateur (F12) sur `/adherents` : **aucune erreur « Refused to ... Content Security Policy »**. Pour tester comme en production, ajoutez temporairement dans `services.php`, après `Debugger::enable();` la ligne `Debugger::$showBar = false;` : l'en-tête redevient `style-src 'self' 'nonce-...'` et la page doit rester correcte. Retirez la ligne ensuite.

---

## 6. Et après (votre ordre dans le plan)

| Ordre | Branche | À faire | Dépend de |
|---|---|---|---|
| 1 | ✅ `socle-formulaires`, `adherents-formulaires` | Ce guide | rien |
| 2 | `feature/emprunts` | `EmpruntModel` (liste, créer, retour, en retard), `EmpruntController`, vues, **transaction** pour créer un emprunt, refus si 0 exemplaire dispo | schéma v2 de M2 (seed avec exemplaires) |
| 3 | `feature/navigation` | Menu par rôle (`partials/menu.php`), page `/` = catalogue, 401/500, table des routes dans le README | `auth-roles` de M2 (pour connaître le rôle en session) |
| 4 | `feature/tableau-de-bord` | 3 à 4 indicateurs, 1 graphique, retards, période | emprunts |
| 5 | Protéger vos routes | Groupes de routes avec le middleware de rôle de M2 : lecture = gestionnaire/admin, **suppression = administrateur** | `auth-roles` |

**Protéger vos routes (quand M2 aura fusionné)** : dans `routes.php`, séparez la lecture, l'écriture et la suppression :

```php
// gestionnaire ET administrateur
$router->group('', function ($router) use ($adherents) {
    $router->get('/adherents', [$adherents, 'liste']);
    // ... nouveau, creer, detail, editer, modifier
}, [SecurityHeadersMiddleware::class, /* RoleMiddleware avec ['gestionnaire','administrateur'] */]);

// administrateur seulement
$router->group('', function ($router) use ($adherents) {
    $router->get('/adherents/@id:[0-9]+/supprimer', [$adherents, 'confirmerSuppression']);
    $router->post('/adherents/@id:[0-9]+/supprimer', [$adherents, 'supprimer']);
}, [SecurityHeadersMiddleware::class, /* RoleMiddleware avec ['administrateur'] */]);
```

Masquez aussi le bouton « Supprimer » dans `detail.php` et `liste.php` pour les non-administrateurs **(le masquer ne suffit pas : le middleware est la vraie protection)**. Testez avec un compte gestionnaire : `POST /adherents/3/supprimer` doit répondre **403**.

---

## 7. Messages et suivi

### Message à envoyer à M2 (copier-coller)

> Salut ! Pour avancer vite sur mes formulaires j'ai écrit moi-même `flash()`, le jeton CSRF (`csrf_champ()`, `csrf_valide()`), la session dans `bootstrap.php` et un `BaseController` (avec `afficher()`, `introuvable()`, `interdit()`, `csrfOk()`). C'est dans la PR `feature/socle-formulaires`, peux-tu la relire en premier ? Une fois fusionnée, fais `git checkout dev && git pull` avant de coder du PHP. Ton `AuthController` doit hériter de `BaseController`, et tes formulaires doivent contenir `<?= csrf_champ() ?>`. Je te laisse le gestionnaire d'erreurs 500, `schema-v2`, `auth-roles`, livres et profil. Je t'envoie aussi un patch pour `isbn` et `exemplaires` dans `schema.sql`/`seed.sql`.

### À mettre à jour dans le fichier de suivi (après la fusion dans `dev`)

- **Étape 6** : cocher Formulaire de création, Modification, Suppression avec confirmation, avec la **vraie date** et `ETU 1`. Statut de l'étape : `Terminé` seulement quand les 7 cases sont cochées.
- **Étape 6, « Choix techniques »** : ajouter 3 phrases : validation côté serveur par champ (`Validation::adherent`) ; jeton CSRF renouvelé à chaque POST + redirection après POST (anti double envoi) ; suppression logique avec refus si des livres ne sont pas rendus, et confirmation par page dédiée en POST.
- **Étape 9** : « Adresse du dernier commit » = le commit de **`dev`** après fusion (`git log dev -1 --format=%H`), pas celui d'une branche.
- **Journal de séance** : une ligne pour cette séance.
- **Répartition globale (Membre 1)** : remplacer « Distribution des tâches... » par vos vraies contributions : « Restructuration en squelette Flight, socle session/flash/CSRF, CRUD adhérents, (à venir) emprunts, navigation, tableau de bord ».

### Questions de l'enseignant auxquelles vous devez savoir répondre (« Pour échanger »)

| Besoin | Question du cours | Votre réponse, d'après ce que vous venez de coder |
|---|---|---|
| 6 | Qui valide en dernier : le client ou le serveur ? | Le serveur. Le navigateur se contourne (outils de développement, `curl`) ; `Validation::adherent` s'exécute à chaque POST. |
| 7 | Faut-il vraiment effacer la ligne en base ? | Non pour un adhérent : ses emprunts passés y renvoient. On met `actif = 0`. La clé étrangère empêche de supprimer physiquement un livre ou un adhérent encore référencé. |
| 10 | Comment l'utilisateur sait-il qu'une action a réussi ? | Message flash après redirection, avec icône + texte, affiché une seule fois ; bouton qui passe en « Enregistrement… ». |
| 5 | Quelles données liées afficher sans ralentir la page ? | L'historique des emprunts avec un `JOIN` en une requête, pas une requête par ligne. |
