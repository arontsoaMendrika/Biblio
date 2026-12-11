<?php
// Code de Mandresy : fonctions par sujet (app/*.php) + routes (app/routes/*.php).
// Charge par app/config/bootstrap.php (le demarrage de Mendrika) pour le site,
// et directement par les scripts en ligne de commande (scripts/, database/).
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/helpers.php'; // e(), flash(), csrf de Mendrika, communs a tout le code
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
require_once __DIR__ . '/journal.php';
require_once __DIR__ . '/corbeille.php';
require_once __DIR__ . '/envois.php';
require_once __DIR__ . '/stats.php';
require_once __DIR__ . '/graphiques.php';
require_once __DIR__ . '/langue.php';
require_once __DIR__ . '/parametres.php';

// heure de Madagascar pour les dates de retour (config.php de Mendrika met UTC avant)
date_default_timezone_set('Indian/Antananarivo');

// la session est deja ouverte par app/config/bootstrap.php (cookie httponly + samesite Lax).
// Les erreurs PHP sont gerees par Tracy / config.php de Mendrika, la page 404 aussi
// (Flight::map('notFound') dans app/config/routes.php).

// en debug on renvoie le nombre de requetes SQL de la page (utile pour le besoin 5)
Flight::before('stop', function () {
    if (MODE_DEBUG) {
        Flight::response()->header('X-Nb-Requetes', (string) nb_requetes());
    }
});

foreach (glob(__DIR__ . '/routes/*.php') as $fichierRoutes) {
    require $fichierRoutes;
}
