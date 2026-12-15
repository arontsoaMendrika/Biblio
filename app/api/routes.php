<?php
use app\api\v1\AdherentControllerV1;

Flight::group('/api/v1', function () {
    Flight::route('GET /adherents',     [AdherentControllerV1::class, 'lister']);
    Flight::route('GET /adherents/@id', [AdherentControllerV1::class, 'lire']);
    Flight::route('POST /adherents', [AdherentControllerV1::class, 'creer']);
    Flight::route('PUT /adherents/@id:[0-9]+', [AdherentControllerV1::class, 'modifier']);
    Flight::route('DELETE /adherents/@id:[0-9]+', [AdherentControllerV1::class, 'supprimer']);
}, [new \app\api\DeprecationMiddleware()]);

Flight::route('/api/*', function () {
    \app\api\Reponse::erreur('Route introuvable', 404);
});

