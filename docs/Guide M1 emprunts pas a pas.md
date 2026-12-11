# Guide M1 : les emprunts (prêts et retours)

Branche : `feature/emprunts` (depuis `dev` à jour). Tout ce guide a été exécuté sur une copie de ton projet : `docs/test-emprunts.sh` donne **« Tous les tests passent. »** (56 vérifications) et `docs/test-adherents.sh` passe toujours.

## 0. Ce que tu obtiens

| URL | Rôle | Besoin fondamental |
|---|---|---|
| `GET /emprunts` | liste + filtre `?statut=en_cours\|retard\|rendu` + pagination + compteurs | liste, navigation |
| `GET /emprunts/@id` | détail du prêt + bouton « Enregistrer le retour » | détail |
| `GET /emprunts/nouveau`, `POST /emprunts` | formulaire de prêt, validation par champ, 422 | formulaire |
| `POST /emprunts/@id/retour` | retour du livre (CSRF, redirect, flash) | retour utilisateur |

Les URLs, les règles et les noms de statut sont **les mêmes que dans le code de Mandresy** : tu pourras brancher ses pages ou garder les tiennes sans changer les liens.

Règles de prêt : 14 jours par défaut, 30 maximum, 3 prêts en cours maximum, adhérent actif et sans retard, pas deux fois le même livre, au moins un exemplaire disponible, date de retour après aujourd'hui. Le livre se saisit par identifiant ou ISBN, l'adhérent par numéro de carte (`C0004`).

Choix de conception (à pouvoir expliquer à l'oral) :
- le **statut n'est jamais stocké** : il se calcule en SQL (`rendu` / `retard` / `en_cours`), donc jamais périmé ;
- la **disponibilité** = `exemplaires` − prêts non rendus, calculée dans la requête ;
- la création est dans une **transaction `BEGIN IMMEDIATE`** qui revérifie la disponibilité (deux bibliothécaires, un seul exemplaire) ;
- le retour est un `UPDATE ... WHERE date_retour_effective IS NULL` : un double clic ne rend pas deux fois ;
- le filtre de statut passe par une **liste blanche**, jamais collé dans le SQL ; une seule requête avec JOIN (pas de N+1) ;
- aucun changement du schéma : la table `emprunts` existante suffit.

## 1. Git

```bash
git checkout dev
git pull origin dev
git checkout -b feature/emprunts
```

Si tu as déjà une branche `feature/emprunts` avec du travail en cours (contrôleur vide, vues copiées) : `git stash -u` puis `git branch -m feature/emprunts feature/emprunts-ancien`, et repars de `dev`.

## 2. Mise en place

Le plus rapide : dézippe `emprunts-fichiers.zip` à la racine du projet (il écrase `routes.php`, `Validation.php`, `menu.php`, `app.css`, `test-adherents.sh` : vérifie avec `git diff` qu'il n'y a que des ajouts). Ou copie les blocs ci-dessous.

Fichiers **nouveaux** : `app/models/EmpruntModel.php`, `app/controllers/EmpruntController.php`, `app/views/emprunts/{liste,formulaire,detail}.php`, `docs/test-emprunts.sh`.
Fichiers **modifiés** : `app/config/routes.php`, `app/utils/Validation.php` (une méthode ajoutée), `app/views/partials/menu.php`, `public/css/app.css`.

### 2.1 `app/models/EmpruntModel.php`

```php
<?php
namespace app\models;

class EmpruntModel {
    public const DUREE_DEFAUT = 14;
    public const DUREE_MAX = 30;
    public const MAX_EN_COURS = 3;
    public const STATUTS = ['en_cours', 'retard', 'rendu'];

    private \PDO $pdo;

    public function __construct(\PDO $pdo) {
        $this->pdo = $pdo;
    }

    /** Le statut n'est jamais stocké : il se calcule (rendu / retard / en_cours). */
    private const STATUT_SQL =
        "CASE WHEN e.date_retour_effective IS NOT NULL THEN 'rendu'
              WHEN e.date_retour_prevue < :auj THEN 'retard'
              ELSE 'en_cours' END";

    private function filtre(?string $statut): string {
        // Liste blanche : la valeur venant de l'URL n'est jamais collée dans le SQL.
        return in_array($statut, self::STATUTS, true) ? ' WHERE statut = :statut' : '';
    }

    public function compter(?string $statut, string $auj): int {
        $sql = 'SELECT COUNT(*) FROM (SELECT ' . self::STATUT_SQL . ' AS statut FROM emprunts e)' . $this->filtre($statut);
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':auj', $auj);
        if ($this->filtre($statut) !== '') {
            $stmt->bindValue(':statut', $statut);
        }
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    /** @return array<string,int> en_cours, retard, rendu, tous */
    public function compterParStatut(string $auj): array {
        $stmt = $this->pdo->prepare(
            'SELECT statut, COUNT(*) n FROM (SELECT ' . self::STATUT_SQL . ' AS statut FROM emprunts e) GROUP BY statut'
        );
        $stmt->execute([':auj' => $auj]);
        $c = ['en_cours' => 0, 'retard' => 0, 'rendu' => 0];
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $l) {
            $c[$l['statut']] = (int) $l['n'];
        }
        $c['tous'] = array_sum($c);
        return $c;
    }

    public function liste(?string $statut, string $auj, int $page, int $parPage): array {
        // Une seule requête avec JOIN : pas de N+1.
        $sql = 'SELECT * FROM (
                  SELECT e.id, e.date_emprunt, e.date_retour_prevue, e.date_retour_effective,
                         a.id AS adherent_id, a.nom, a.prenom, a.numero_carte,
                         l.id AS livre_id, l.titre,
                         ' . self::STATUT_SQL . ' AS statut
                  FROM emprunts e
                  JOIN adherents a ON a.id = e.adherent_id
                  JOIN livres l ON l.id = e.livre_id
                )' . $this->filtre($statut) . '
                ORDER BY date_emprunt DESC, id DESC
                LIMIT :limite OFFSET :decalage';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':auj', $auj);
        if ($this->filtre($statut) !== '') {
            $stmt->bindValue(':statut', $statut);
        }
        $stmt->bindValue(':limite', $parPage, \PDO::PARAM_INT);
        $stmt->bindValue(':decalage', ($page - 1) * $parPage, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function trouver(int $id, string $auj): ?array {
        $stmt = $this->pdo->prepare(
            'SELECT e.*, a.nom, a.prenom, a.numero_carte, l.titre, l.isbn,
                    ' . self::STATUT_SQL . ' AS statut
             FROM emprunts e
             JOIN adherents a ON a.id = e.adherent_id
             JOIN livres l ON l.id = e.livre_id
             WHERE e.id = :id'
        );
        $stmt->execute([':id' => $id, ':auj' => $auj]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    /** Le livre se saisit par identifiant (chiffres courts) ou par ISBN (13 chiffres). */
    public function trouverLivre(string $saisie): ?array {
        $colonne = strlen($saisie) >= 10 ? 'isbn' : 'id';
        $stmt = $this->pdo->prepare(
            "SELECT l.id, l.titre, l.exemplaires,
                    l.exemplaires - (SELECT COUNT(*) FROM emprunts e
                                     WHERE e.livre_id = l.id AND e.date_retour_effective IS NULL) AS disponibles
             FROM livres l WHERE l.$colonne = :v"
        );
        $stmt->execute([':v' => $saisie]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    public function trouverAdherentParCarte(string $carte): ?array {
        $stmt = $this->pdo->prepare('SELECT * FROM adherents WHERE numero_carte = :c');
        $stmt->execute([':c' => $carte]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    public function compterEnCours(int $adherentId): int {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM emprunts WHERE adherent_id = :a AND date_retour_effective IS NULL');
        $stmt->execute([':a' => $adherentId]);
        return (int) $stmt->fetchColumn();
    }

    public function compterRetards(int $adherentId, string $auj): int {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM emprunts WHERE adherent_id = :a AND date_retour_effective IS NULL AND date_retour_prevue < :auj'
        );
        $stmt->execute([':a' => $adherentId, ':auj' => $auj]);
        return (int) $stmt->fetchColumn();
    }

    public function dejaEmprunte(int $adherentId, int $livreId): bool {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM emprunts WHERE adherent_id = :a AND livre_id = :l AND date_retour_effective IS NULL'
        );
        $stmt->execute([':a' => $adherentId, ':l' => $livreId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Crée le prêt dans une transaction : la disponibilité est revérifiée
     * au moment de l'écriture (deux bibliothécaires, un seul exemplaire).
     * @return int|null identifiant créé, ou null si plus d'exemplaire
     */
    public function creer(int $adherentId, int $livreId, string $auj, string $retourPrevu): ?int {
        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            $stmt = $this->pdo->prepare(
                'SELECT l.exemplaires - (SELECT COUNT(*) FROM emprunts WHERE livre_id = l.id AND date_retour_effective IS NULL)
                 FROM livres l WHERE l.id = :l'
            );
            $stmt->execute([':l' => $livreId]);
            if ((int) $stmt->fetchColumn() <= 0) {
                $this->pdo->exec('ROLLBACK');
                return null;
            }
            $ins = $this->pdo->prepare(
                'INSERT INTO emprunts (adherent_id, livre_id, date_emprunt, date_retour_prevue) VALUES (:a, :l, :d, :r)'
            );
            $ins->execute([':a' => $adherentId, ':l' => $livreId, ':d' => $auj, ':r' => $retourPrevu]);
            $id = (int) $this->pdo->lastInsertId();
            $this->pdo->exec('COMMIT');
            return $id;
        } catch (\Throwable $ex) {
            $this->pdo->exec('ROLLBACK');
            throw $ex;
        }
    }

    /** UPDATE conditionnel : renvoie false si le livre était déjà rendu. */
    public function rendre(int $id, string $auj): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE emprunts SET date_retour_effective = :auj WHERE id = :id AND date_retour_effective IS NULL'
        );
        $stmt->execute([':auj' => $auj, ':id' => $id]);
        return $stmt->rowCount() === 1;
    }
}
```

### 2.2 `app/utils/Validation.php` : ajoute cette méthode **avant la dernière accolade** de la classe

```php
    /**
     * Règles de prêt (mêmes valeurs que le code de Mandresy).
     * @return array{erreurs: array<string,string>, adherent: ?array, livre: ?array}
     */
    public static function emprunt(array $d, \app\models\EmpruntModel $model, string $auj): array
    {
        $erreurs = [];
        $carte = strtoupper(trim((string) ($d['carte'] ?? '')));
        $saisieLivre = trim((string) ($d['livre'] ?? ''));
        $retour = trim((string) ($d['date_retour_prevue'] ?? ''));
        $adherent = null;
        $livre = null;

        if ($carte === '') {
            $erreurs['carte'] = 'Le numéro de carte est obligatoire.';
        } elseif (!preg_match('/^C\d{4,}$/', $carte)) {
            $erreurs['carte'] = 'Le numéro de carte doit être de la forme C0001.';
        } else {
            $adherent = $model->trouverAdherentParCarte($carte);
            if ($adherent === null) {
                $erreurs['carte'] = "Aucun adhérent avec la carte $carte.";
            } elseif ((int) $adherent['actif'] !== 1) {
                $erreurs['carte'] = 'Cet adhérent est désactivé : prêt impossible.';
            } elseif ($model->compterRetards((int) $adherent['id'], $auj) > 0) {
                $erreurs['carte'] = 'Cet adhérent a un livre en retard : il doit le rendre avant d\'emprunter.';
            } elseif ($model->compterEnCours((int) $adherent['id']) >= \app\models\EmpruntModel::MAX_EN_COURS) {
                $erreurs['carte'] = 'Limite atteinte : ' . \app\models\EmpruntModel::MAX_EN_COURS . ' livres en cours au maximum.';
            }
        }

        if ($saisieLivre === '') {
            $erreurs['livre'] = "Indiquez l'identifiant ou l'ISBN du livre.";
        } elseif (!ctype_digit($saisieLivre)) {
            $erreurs['livre'] = "L'identifiant ou l'ISBN ne contient que des chiffres.";
        } else {
            $livre = $model->trouverLivre($saisieLivre);
            if ($livre === null) {
                $erreurs['livre'] = 'Aucun livre ne correspond à cette saisie.';
            } elseif ((int) $livre['disponibles'] <= 0) {
                $erreurs['livre'] = '« ' . $livre['titre'] . ' » n\'a plus d\'exemplaire disponible.';
            } elseif ($adherent !== null && !isset($erreurs['carte'])
                      && $model->dejaEmprunte((int) $adherent['id'], (int) $livre['id'])) {
                $erreurs['livre'] = 'Cet adhérent a déjà ce livre en cours d\'emprunt.';
            }
        }

        $date = \DateTime::createFromFormat('Y-m-d', $retour);
        if ($retour === '') {
            $erreurs['date_retour_prevue'] = 'La date de retour est obligatoire.';
        } elseif (!$date || $date->format('Y-m-d') !== $retour) {
            $erreurs['date_retour_prevue'] = 'La date doit être au format AAAA-MM-JJ.';
        } elseif ($retour <= $auj) {
            $erreurs['date_retour_prevue'] = 'La date de retour doit être postérieure à aujourd\'hui.';
        } elseif ($retour > date('Y-m-d', strtotime($auj . ' +' . \app\models\EmpruntModel::DUREE_MAX . ' days'))) {
            $erreurs['date_retour_prevue'] = 'Un prêt dure ' . \app\models\EmpruntModel::DUREE_MAX . ' jours au maximum.';
        }

        return ['erreurs' => $erreurs, 'adherent' => $adherent, 'livre' => $livre];
    }
```

### 2.3 `app/controllers/EmpruntController.php`

```php
<?php
namespace app\controllers;

use app\models\EmpruntModel;
use app\utils\Validation;
use Flight;

class EmpruntController extends BaseController
{
    private EmpruntModel $model;

    public function __construct(EmpruntModel $model)
    {
        $this->model = $model;
    }

    private function aujourdhui(): string
    {
        return date('Y-m-d');
    }

    public function liste(): void
    {
        $auj = $this->aujourdhui();
        $statut = Flight::request()->query->statut ?? null;
        $statut = in_array($statut, EmpruntModel::STATUTS, true) ? $statut : null;

        $parPage = 10;
        $total = $this->model->compter($statut, $auj);
        $pages = max(1, (int) ceil($total / $parPage));
        $page = min(max((int) (Flight::request()->query->page ?? 1), 1), $pages);

        $this->afficher('emprunts/liste', [
            'emprunts' => $this->model->liste($statut, $auj, $page, $parPage),
            'compteurs' => $this->model->compterParStatut($auj),
            'statut' => $statut, 'page' => $page, 'pages' => $pages, 'total' => $total,
        ], 'Emprunts');
    }

    public function detail(string $id): void
    {
        $emprunt = $this->model->trouver((int) $id, $this->aujourdhui());
        if ($emprunt === null) {
            $this->introuvable();
            return;
        }
        $this->afficher('emprunts/detail', ['emprunt' => $emprunt], 'Détail du prêt');
    }

    public function nouveau(): void
    {
        $d = [
            'carte' => (string) (Flight::request()->query->carte ?? ''),
            'date_retour_prevue' => date('Y-m-d', strtotime($this->aujourdhui() . ' +' . EmpruntModel::DUREE_DEFAUT . ' days')),
        ];
        $this->formulaire($d, []);
    }

    public function creer(): void
    {
        if (!$this->csrfOk()) {
            return;
        }
        $auj = $this->aujourdhui();
        $d = $this->donneesPost();
        $r = Validation::emprunt($d, $this->model, $auj);

        if ($r['erreurs'] !== []) {
            Flight::response()->status(422);
            $this->formulaire($d, $r['erreurs']);
            return;
        }

        $id = $this->model->creer((int) $r['adherent']['id'], (int) $r['livre']['id'], $auj, trim($d['date_retour_prevue']));
        if ($id === null) {
            Flight::response()->status(422);
            $this->formulaire($d, ['livre' => 'Le dernier exemplaire vient d\'être emprunté par quelqu\'un d\'autre.']);
            return;
        }
        flash('succes', 'Prêt enregistré : « ' . $r['livre']['titre'] . ' » pour ' . $r['adherent']['prenom'] . ' ' . $r['adherent']['nom'] . '.');
        Flight::redirect('/emprunts/' . $id);
    }

    public function retour(string $id): void
    {
        $emprunt = $this->model->trouver((int) $id, $this->aujourdhui());
        if ($emprunt === null) {
            $this->introuvable();
            return;
        }
        if (!$this->csrfOk()) {
            return;
        }
        if ($this->model->rendre((int) $id, $this->aujourdhui())) {
            flash('succes', 'Retour enregistré pour « ' . $emprunt['titre'] . ' ».');
        } else {
            flash('erreur', 'Ce livre a déjà été rendu.');
        }
        Flight::redirect('/emprunts/' . (int) $id);
    }

    private function formulaire(array $donnees, array $erreurs): void
    {
        $this->afficher('emprunts/formulaire', [
            'donnees' => $donnees, 'erreurs' => $erreurs,
            'action' => '/emprunts', 'titreForm' => 'Nouveau prêt', 'retour' => '/emprunts',
            'dureeMax' => EmpruntModel::DUREE_MAX,
        ], 'Nouveau prêt');
    }
}
```

### 2.4 `app/config/routes.php` : ajouts

```diff
diff --git a/app/config/routes.php b/app/config/routes.php
index 559a4e2..bc45cef 100644
--- a/app/config/routes.php
+++ b/app/config/routes.php
@@ -1,7 +1,9 @@
 <?php
 
 use app\controllers\AdherentController;
+use app\controllers\EmpruntController;
 use app\models\AdherentModel;
+use app\models\EmpruntModel;
 use app\middlewares\SecurityHeadersMiddleware;
 use flight\net\Router;
 
@@ -11,12 +13,13 @@ use flight\net\Router;
  */
 
 $adherents = new AdherentController(new AdherentModel($app->db()));
+$emprunts = new EmpruntController(new EmpruntModel($app->db()));
 
 Flight::map('notFound', function () use ($adherents) {
     $adherents->introuvable();
 });
 
-$router->group('', function (Router $router) use ($adherents) {
+$router->group('', function (Router $router) use ($adherents, $emprunts) {
 
     $router->get('/', [$adherents, 'accueil']);
 
@@ -30,4 +33,11 @@ $router->group('', function (Router $router) use ($adherents) {
     $router->get('/adherents/@id:[0-9]+/supprimer', [$adherents, 'confirmerSuppression']);
     $router->post('/adherents/@id:[0-9]+/supprimer', [$adherents, 'supprimer']);
 
+    // --- Emprunts ---
+    $router->get('/emprunts', [$emprunts, 'liste']);
+    $router->get('/emprunts/nouveau', [$emprunts, 'nouveau']);
+    $router->post('/emprunts', [$emprunts, 'creer']);
+    $router->get('/emprunts/@id:[0-9]+', [$emprunts, 'detail']);
+    $router->post('/emprunts/@id:[0-9]+/retour', [$emprunts, 'retour']);
+
 }, [SecurityHeadersMiddleware::class]);
```

### 2.5 `app/views/partials/menu.php`

```php
<nav aria-label="Navigation principale">
  <a href="/adherents">Adhérents</a>
  <a href="/emprunts">Emprunts</a>
</nav>
```

### 2.6 Vues

`app/views/emprunts/liste.php`
```php
<?php
$onglets = ['' => 'Tous', 'en_cours' => 'En cours', 'retard' => 'En retard', 'rendu' => 'Rendus'];
$libelles = ['en_cours' => 'En cours', 'retard' => '⚠ En retard', 'rendu' => 'Rendu'];
?>
<h1>Emprunts (<?= (int) $total ?>)</h1>
<p><a class="btn btn-principal" href="/emprunts/nouveau">+ Nouveau prêt</a></p>

<p class="filtres" aria-label="Filtrer par statut">
  <?php foreach ($onglets as $cle => $nom): ?>
    <?php $n = $cle === '' ? $compteurs['tous'] : $compteurs[$cle]; $actif = ($statut ?? '') === $cle; ?>
    <a class="btn<?= $actif ? ' btn-principal' : '' ?>" href="/emprunts<?= $cle === '' ? '' : '?statut=' . e($cle) ?>"
       <?= $actif ? 'aria-current="page"' : '' ?>><?= e($nom) ?> (<?= (int) $n ?>)</a>
  <?php endforeach; ?>
</p>

<?php if (empty($emprunts)): ?>
  <p class="vide">Aucun emprunt dans cette catégorie pour le moment</p>
<?php else: ?>
  <table>
    <thead><tr><th>Adhérent</th><th>Livre</th><th>Emprunté le</th><th>À rendre le</th><th>Statut</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($emprunts as $em): ?>
        <tr>
          <td><a href="/adherents/<?= (int) $em['adherent_id'] ?>"><?= e($em['prenom']) ?> <?= e($em['nom']) ?></a></td>
          <td><?= e($em['titre']) ?></td>
          <td><?= e($em['date_emprunt']) ?></td>
          <td><?= e($em['date_retour_prevue']) ?></td>
          <td><?= e($libelles[$em['statut']]) ?></td>
          <td class="actions-ligne"><a href="/emprunts/<?= (int) $em['id'] ?>">Détail</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <?php $q = $statut ? 'statut=' . e($statut) . '&amp;' : ''; ?>
  <p class="pagination">
    <?php if ($page > 1): ?><a href="/emprunts?<?= $q ?>page=<?= $page - 1 ?>">« Précédent</a><?php endif; ?>
    <span>Page <?= (int) $page ?> sur <?= (int) $pages ?></span>
    <?php if ($page < $pages): ?><a href="/emprunts?<?= $q ?>page=<?= $page + 1 ?>">Suivant »</a><?php endif; ?>
  </p>
<?php endif; ?>
```

`app/views/emprunts/formulaire.php`
```php
<?php
$champs = [
    'carte'              => ['Numéro de carte de l\'adhérent', 'text', 'Exemple : C0004'],
    'livre'              => ['Identifiant ou ISBN du livre', 'text', 'Exemple : 10 ou 9782000000010'],
    'date_retour_prevue' => ['Date de retour prévue (' . (int) $dureeMax . ' jours maximum)', 'date', ''],
];
?>
<p class="fil"><a href="/emprunts">Emprunts</a> › <?= e($titreForm) ?></p>
<h1><?= e($titreForm) ?></h1>

<?php if (!empty($erreurs)): ?>
  <p class="flash flash-erreur" role="alert"><strong>✖ Erreur :</strong> le formulaire contient <?= count($erreurs) ?> erreur(s). Corrigez-les puis réessayez.</p>
<?php endif; ?>

<form method="post" action="<?= e($action) ?>" novalidate>
  <?= csrf_champ() ?>
  <?php foreach ($champs as $nom => [$libelle, $type, $aide]): ?>
    <div class="champ">
      <label for="<?= $nom ?>"><?= e($libelle) ?> *</label>
      <input id="<?= $nom ?>" name="<?= $nom ?>" type="<?= $type ?>" required
             value="<?= ancien($donnees, $nom) ?>"
             <?= isset($erreurs[$nom]) ? 'aria-invalid="true" aria-describedby="err-' . $nom . '"' : '' ?>>
      <?php if ($aide !== ''): ?><small><?= e($aide) ?></small><?php endif; ?>
      <?php if (isset($erreurs[$nom])): ?>
        <p class="erreur-champ" id="err-<?= $nom ?>" role="alert">✖ <?= e($erreurs[$nom]) ?></p>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>

  <p class="actions">
    <button type="submit" class="btn btn-principal" data-chargement="Enregistrement…">Enregistrer le prêt</button>
    <a class="btn" href="<?= e($retour) ?>">Annuler</a>
  </p>
</form>
```

`app/views/emprunts/detail.php`
```php
<?php
$rendu = $emprunt['statut'] === 'rendu';
$libelles = ['en_cours' => 'En cours', 'retard' => '⚠ En retard', 'rendu' => 'Rendu'];
?>
<p class="fil"><a href="/emprunts">Emprunts</a> › Prêt n° <?= (int) $emprunt['id'] ?></p>
<h1><?= e($emprunt['titre']) ?></h1>

<ul>
  <li>Adhérent : <a href="/adherents/<?= (int) $emprunt['adherent_id'] ?>"><?= e($emprunt['prenom']) ?> <?= e($emprunt['nom']) ?></a> (<?= e($emprunt['numero_carte']) ?>)</li>
  <li>Emprunté le : <?= e($emprunt['date_emprunt']) ?></li>
  <li>À rendre le : <?= e($emprunt['date_retour_prevue']) ?></li>
  <li>Statut : <strong><?= e($libelles[$emprunt['statut']]) ?></strong><?= $rendu ? ' le ' . e($emprunt['date_retour_effective']) : '' ?></li>
</ul>

<?php if (!$rendu): ?>
  <form method="post" action="/emprunts/<?= (int) $emprunt['id'] ?>/retour">
    <?= csrf_champ() ?>
    <button type="submit" class="btn btn-principal" data-chargement="Enregistrement…">Enregistrer le retour</button>
  </form>
<?php endif; ?>

<p><a href="/emprunts">← Retour à la liste</a></p>
```

### 2.7 `public/css/app.css` : ajoute à la fin

```css
.filtres { display: flex; flex-wrap: wrap; gap: .5rem; }
.champ small { display: block; color: #555; margin-top: .25rem; }
```

Aucun `<style>`, `<script>` ni `onclick` dans les vues : le CSP reste respecté.

## 3. Tester

```bash
php database/init.php
php -S localhost:8000 -t public
```

Dans un autre terminal :

```bash
bash docs/test-emprunts.sh
bash docs/test-adherents.sh
```

Le test des emprunts suppose la base de démonstration intacte : relance `php database/init.php` avant de le relancer. Il vérifie : pages et 404, CSRF (403 sans jeton, rejeu refusé), chaque règle de prêt avec son message sous le champ (422), saisie par ISBN, limite de 3, dernier exemplaire, retour et double retour, historique côté adhérent.

À essayer aussi à la main : prêt en retard (`C0002`), livre sans exemplaire (id 12), page `/emprunts?statut=retard`, ouvrir le formulaire sur mobile, tout au clavier.

Note : j'ai corrigé `test-adherents.sh` (il cherchait le nouvel adhérent seulement sur la page 1, or la démo a maintenant 15 adhérents sur 2 pages) : remplace l'ancien par celui du zip.

## 4. Commit et PR

```bash
git add app docs public
git commit -m "Add emprunts: liste, detail, pret et retour"
git push -u origin feature/emprunts
```

Ouvre la PR vers `dev` et demande la relecture à Mandresy. Pas de commit direct sur `dev` ni `main`.

## 5. Adapter après le commit de Mandresy

Son code est procédural (`app/emprunts.php`, `app/routes/emprunts.php`) et le tien est en classes : **ne mélange pas les deux au hasard**. Décide d'abord avec lui A (squelette en classes) ou B (sa structure). Ensuite :

| Chez Mandresy | Chez toi | Remarque |
|---|---|---|
| `valider_pret()` | `Validation::emprunt()` | mêmes règles et mêmes constantes |
| `enregistrer_pret()` | `EmpruntModel::creer()` | le tien ajoute la transaction |
| `enregistrer_retour()` | `EmpruntModel::rendre()` | |
| `liste_emprunts()` + `compter_emprunts_par_statut()` | `liste()` + `compterParStatut()` | |
| `emprunt_par_id()` | `trouver()` | |
| `emprunts_adherent()` | `AdherentModel::historiqueEmprunts()` | |
| routes `/emprunts…` | routes ajoutées en 2.4 | mêmes URLs |
| `/mes-emprunts` (rôle adhérent) | **à ajouter** | voir ci-dessous |

Ce qu'il restera à brancher après son merge :
1. **Rôles** : protéger `/emprunts/nouveau`, `POST /emprunts` et `POST /emprunts/@id/retour` pour le bibliothécaire et l'admin, via son middleware de rôle ; le 403 existe déjà (`interdit()`).
2. **`/mes-emprunts`** : `EmpruntModel::liste` filtrée sur `adherent_id` de l'utilisateur connecté ; un adhérent qui ouvre le prêt d'un autre reçoit **404**, comme chez lui.
3. **Journal** : si tu gardes son `journal_actions`, appelle-le après `creer()` et `rendre()`.
4. **Menu** : la ligne « Emprunts » devient visible selon le rôle (ton item navigation).
5. Relance `test-emprunts.sh` : il doit passer à l'identique.

Si vous choisissez B, rien à recopier : ses fichiers font déjà tout ; garde ton script de test comme test supplémentaire.

## 6. Niveau 2 : prêt de plusieurs livres (équivalent « lignes de commande »)

Le niveau 2 demande des commandes multi-lignes. Pour une bibliothèque, l'équivalent naturel est un **prêt (en-tête) contenant plusieurs livres (lignes)**. À confirmer avec M. Rojo avant de l'implémenter, car cela change le schéma.

```sql
CREATE TABLE prets (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  adherent_id INTEGER NOT NULL REFERENCES adherents(id),
  date_pret TEXT NOT NULL,
  date_retour_prevue TEXT NOT NULL,
  statut TEXT NOT NULL DEFAULT 'brouillon'
    CHECK (statut IN ('brouillon','valide','rendu','annule')),
  deleted_at TEXT
);
CREATE TABLE pret_lignes (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  pret_id INTEGER NOT NULL REFERENCES prets(id),
  livre_id INTEGER NOT NULL REFERENCES livres(id),
  date_retour_effective TEXT,
  UNIQUE (pret_id, livre_id)
);
```

Correspondances : `unit_price` n'a pas de sens ici (pas de prix), mais le **total recalculé côté serveur** devient « nombre de livres du prêt, borné à 3 ». Statuts `draft/validated/delivered/cancelled` → brouillon / validé / rendu / annulé. Les règles de propriété (un adhérent ne voit que ses prêts) et d'annulation par le bibliothécaire se branchent sur le même modèle. Si M. Rojo accepte que le prêt d'un seul livre suffise comme « commande », garde la version actuelle et dis-le dans « Usage de l'IA / choix techniques ».

## 7. Pièges évités

- statut stocké qui devient faux → calculé ;
- deux prêts du dernier exemplaire → transaction + revérification ;
- double clic / double envoi → jeton CSRF à usage unique + bouton désactivé (`app.js`) ;
- paramètre d'URL collé dans le SQL → liste blanche + requêtes préparées ;
- liste vide muette → message « Aucun emprunt dans cette catégorie pour le moment » ;
- retard invisible → onglet et libellé « ⚠ En retard » (texte + symbole, pas seulement la couleur).

## 8. À mettre à jour dans le fichier de suivi

Étape « Emprunts » cochée, dernier commit, une ligne dans le journal de session (ce que tu as fait, ce que l'IA t'a aidé à faire, ce que tu as vérifié toi-même), et la répartition M1/M2 si le suivi la demande.
