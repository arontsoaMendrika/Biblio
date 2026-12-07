<?php

use app\controllers\AdherentController;
use app\models\AdherentModel;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

$controller = new AdherentController(
    new AdherentModel($app->db())
);

Flight::map('notFound', function () use ($controller) {
    http_response_code(404);
    $controller->afficher('erreurs/404', [], 'Page introuvable');
});

$router->group('', function(Router $router) use ($controller) {

	$router->get('/', [$controller, 'accueil']);
    $router->get('/adherents', [$controller, 'liste']);
    $router->get('/adherents/@id:[0-9]+', [$controller, 'detail']);
}, [ SecurityHeadersMiddleware::class ]);