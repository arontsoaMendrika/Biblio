<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titre) ?> – Biblio</title>
  <link rel="icon" type="image/x-icon" href="/favicon.ico">
  <link rel="stylesheet" href="/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/partials/menu.php'; ?>
  <main><?= $contenu ?></main>
</body>
</html>