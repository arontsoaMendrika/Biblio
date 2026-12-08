<?php
// Cree (ou recree) la base a partir de schema.sql + seed.sql.
// Le chemin vient de app/db.php : BIBLIO_DB si il est defini (.env ou tests), sinon database.sqlite a la racine.
require __DIR__ . '/../app/db.php';

$fichier = chemin_base();
if (file_exists($fichier)) {
    unlink($fichier);
}

$pdo = db();
$pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
$pdo->exec(file_get_contents(__DIR__ . '/seed.sql'));

echo "Base créée avec succès\n";
