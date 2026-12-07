<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titre) ?> – Biblio</title>
  <style>
    body { font-family: system-ui, sans-serif; margin: 0; color: #222; }
    nav { background: #1f3a5f; padding: 12px 24px; }
    nav a { color: #fff; text-decoration: none; margin-right: 16px; }
    main { max-width: 900px; margin: 24px auto; padding: 0 16px; }
    table { border-collapse: collapse; width: 100%; }
    th, td { border-bottom: 1px solid #ddd; padding: 8px; text-align: left; }
    .pagination a, .pagination span { margin-right: 8px; }
    .vide { padding: 24px; background: #f5f5f5; border-radius: 6px; }
  </style>
</head>
<body>
  <nav><a href="/adherents">Adhérents</a></nav>
  <main><?= $contenu ?></main>
</body>
</html>