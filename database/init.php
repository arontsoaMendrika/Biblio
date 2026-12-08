<?php
$fichier = __DIR__ . '/../database.sqlite';
if (file_exists($fichier)) {
    unlink($fichier);
}

$pdo = new PDO('sqlite:' . $fichier);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
$pdo->exec(file_get_contents(__DIR__ . '/seed.sql'));

echo "Base créée avec succès\n";