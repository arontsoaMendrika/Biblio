<?php
// avec le serveur integre de php (php -S ... public/index.php), on laisse passer les fichiers css/js
if (PHP_SAPI === 'cli-server') {
    $fichier = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($fichier)) {
        return false;
    }
}

// tout le demarrage est dans app/config/bootstrap.php (config, session, services, routes, start)
require __DIR__ . '/../app/config/bootstrap.php';
