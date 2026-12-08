<?php

use app\controllers\AdherentController;
use app\models\AdherentModel;
use app\middlewares\SecurityHeadersMiddleware;
use flight\net\Router;

/**
 * @var Router $router
 * @var flight\Engine $app
 */

$adherents = new AdherentController(new AdherentModel($app->db()));

Flight::map('notFound', function () use ($adherents) {
    $adherents->introuvable();
});

// Les routes de Mandresy (prets, tableau de bord, parametres, mot de passe oublie...)
// sont dans app/routes/*.php, chargees par app/bootstrap.php.

$router->group('', function (Router $router) use ($adherents) {

    $router->get('/', [$adherents, 'accueil']);

    // --- Adhérents (les droits sont verifies dans AdherentController) ---
    $router->get('/adherents', [$adherents, 'liste']);
    $router->get('/adherents/nouveau', [$adherents, 'nouveau']);
    $router->post('/adherents', [$adherents, 'creer']);
    $router->get('/adherents/@id:[0-9]+', [$adherents, 'detail']);
    $router->get('/adherents/@id:[0-9]+/modifier', [$adherents, 'editer']);
    $router->post('/adherents/@id:[0-9]+/modifier', [$adherents, 'modifier']);
    $router->get('/adherents/@id:[0-9]+/supprimer', [$adherents, 'confirmerSuppression']);
    $router->post('/adherents/@id:[0-9]+/supprimer', [$adherents, 'supprimer']);

}, [SecurityHeadersMiddleware::class]);
