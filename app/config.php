<?php
// Lecture de la config : variables d'environnement d'abord, puis le fichier .env
// (le .env est ignore par git, voir .env.example)

function charger_env(string $fichier): void
{
    if (!is_file($fichier)) {
        return;
    }
    foreach (file($fichier, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $ligne) {
        $ligne = trim($ligne);
        if ($ligne === '' || $ligne[0] === '#' || strpos($ligne, '=') === false) {
            continue;
        }
        [$nom, $valeur] = array_map('trim', explode('=', $ligne, 2));
        // une vraie variable d'environnement passe avant le .env
        if (getenv($nom) === false) {
            putenv("$nom=$valeur");
        }
    }
}

function config(string $nom, ?string $defaut = null): ?string
{
    $valeur = getenv($nom);
    return ($valeur === false || $valeur === '') ? $defaut : $valeur;
}

charger_env(__DIR__ . '/../.env');

define('RACINE', dirname(__DIR__));
define('MODE_DEBUG', config('BIBLIO_DEBUG', '0') === '1');
