<?php
// avec le serveur integre de php (php -S), on laisse passer les fichiers css/js
if (PHP_SAPI === 'cli-server') {
    $fichier = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($fichier)) {
        return false;
    }
}

require __DIR__ . '/../app/bootstrap.php';

Flight::start();
