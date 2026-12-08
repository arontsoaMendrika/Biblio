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

// Les autres routes (accueil "/", connexion, catalogue, prets, tableau de bord, parametres...)
// sont dans app/routes/*.php, chargees par app/bootstrap.php. La page 404 des adresses inconnues
// aussi (page_404() dans app/vue.php, avec le menu et un lien vers l'accueil et le catalogue).

$router->group('', function (Router $router) use ($adherents) {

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
