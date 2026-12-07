<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/vue.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/navigation.php';
require_once __DIR__ . '/mail.php';
require_once __DIR__ . '/jetons.php';
require_once __DIR__ . '/tentatives.php';
require_once __DIR__ . '/autorisation.php';
require_once __DIR__ . '/emprunts.php';
require_once __DIR__ . '/livres.php';
require_once __DIR__ . '/adherents.php';
require_once __DIR__ . '/journal.php';
require_once __DIR__ . '/stats.php';
require_once __DIR__ . '/graphiques.php';
require_once __DIR__ . '/langue.php';
require_once __DIR__ . '/parametres.php';

date_default_timezone_set('Indian/Antananarivo');

session_name('biblio_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

Flight::set('flight.handle_errors', true);
Flight::set('flight.log_errors', true);
Flight::set('flight.debug', MODE_DEBUG);

// une adresse inexistante -> notre page 404 avec le menu et un lien vers l'accueil
Flight::map('notFound', function () {
    page_404();
});

// en debug on renvoie le nombre de requetes SQL de la page (utile pour le besoin 5)
Flight::before('stop', function () {
    if (MODE_DEBUG) {
        Flight::response()->header('X-Nb-Requetes', (string) nb_requetes());
    }
});

foreach (glob(__DIR__ . '/routes/*.php') as $fichierRoutes) {
    require $fichierRoutes;
}
