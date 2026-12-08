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
