<?php

use app\controllers\AdherentController;
use app\controllers\EmpruntController;
use app\models\AdherentModel;
use app\models\EmpruntModel;
use app\middlewares\SecurityHeadersMiddleware;
use flight\net\Router;

/**
 * @var Router $router
 * @var flight\Engine $app
 */

$adherents = new AdherentController(new AdherentModel($app->db()));
$emprunts = new EmpruntController(new EmpruntModel($app->db()));

Flight::map('notFound', function () use ($adherents) {
    $adherents->introuvable();
});

$router->group('', function (Router $router) use ($adherents, $emprunts) {

    $router->get('/', [$adherents, 'accueil']);

    // --- Adhérents ---
    $router->get('/adherents', [$adherents, 'liste']);
    $router->get('/adherents/nouveau', [$adherents, 'nouveau']);
    $router->post('/adherents', [$adherents, 'creer']);
    $router->get('/adherents/@id:[0-9]+', [$adherents, 'detail']);
    $router->get('/adherents/@id:[0-9]+/modifier', [$adherents, 'editer']);
    $router->post('/adherents/@id:[0-9]+/modifier', [$adherents, 'modifier']);
    $router->get('/adherents/@id:[0-9]+/supprimer', [$adherents, 'confirmerSuppression']);
    $router->post('/adherents/@id:[0-9]+/supprimer', [$adherents, 'supprimer']);

    // --- Emprunts ---
    $router->get('/emprunts', [$emprunts, 'liste']);
    $router->get('/emprunts/nouveau', [$emprunts, 'nouveau']);
    $router->post('/emprunts', [$emprunts, 'creer']);
    $router->get('/emprunts/@id:[0-9]+', [$emprunts, 'detail']);
    $router->post('/emprunts/@id:[0-9]+/rendre', [$emprunts, 'rendre']);

}, [SecurityHeadersMiddleware::class]);
