<?php
// Routes de l'API. Ce fichier est charge par app/bootstrap.php (via app/routes/api.php).
//
// Attention au chargement des classes : les classes app\... sont trouvees par le chargeur
// de Flight, qui n'est branche que quand app/config/config.php a tourne ($app->path(...)).
// Or les tests chargent app/bootstrap.php tout seul (executer_app() dans tests/run.php),
// donc sans ce chargeur. Comme le middleware est instancier tout de suite, plus bas, on
// avait un "Class app\api\DeprecationMiddleware not found" et 27 tests par terre.
// On charge donc les classes de l'api a la main : ca marche dans les deux cas.
require_once __DIR__ . '/Reponse.php';
require_once __DIR__ . '/DeprecationMiddleware.php';
foreach (glob(__DIR__ . '/v1/*.php') ?: [] as $classe) {
    require_once $classe;
}
foreach (glob(__DIR__ . '/v2/*.php') ?: [] as $classe) {
    require_once $classe;
}

use app\api\v1\AdherentControllerV1;
use app\api\v1\EmpruntControllerV1;
use app\api\v2\AdherentControllerV2;
use app\api\v2\EmpruntControllerV2;

// --- version 1 (depreciee, retrait annonce au 30/06/2027) -------------------------------
Flight::group('/api/v1', function () {
    Flight::route('GET /adherents',     [AdherentControllerV1::class, 'lister']);
    Flight::route('GET /adherents/@id', [AdherentControllerV1::class, 'lire']);
    Flight::route('POST /adherents', [AdherentControllerV1::class, 'creer']);
    Flight::route('PUT /adherents/@id:[0-9]+', [AdherentControllerV1::class, 'modifier']);
    Flight::route('DELETE /adherents/@id:[0-9]+', [AdherentControllerV1::class, 'supprimer']);

    Flight::route('GET /emprunts', [EmpruntControllerV1::class, 'lister']);
    Flight::route('GET /emprunts/@id:[0-9]+', [EmpruntControllerV1::class, 'lire']);
    Flight::route('POST /emprunts', [EmpruntControllerV1::class, 'creer']);
    Flight::route('PUT /emprunts/@id:[0-9]+', [EmpruntControllerV1::class, 'modifier']);
    Flight::route('DELETE /emprunts/@id:[0-9]+', [EmpruntControllerV1::class, 'supprimer']);
}, [new \app\api\DeprecationMiddleware()]);

// --- version 2 -----------------------------------------------------------------------
// Pas de middleware de depreciation ici : c'est la version vers laquelle on envoie les
// gens, ce serait absurde de l'annoncer comme bientot retiree.
Flight::group('/api/v2', function () {
    Flight::route('GET /adherents',             [AdherentControllerV2::class, 'lister']);
    Flight::route('GET /adherents/@id:[0-9]+',  [AdherentControllerV2::class, 'lire']);
    Flight::route('POST /adherents',            [AdherentControllerV2::class, 'creer']);
    Flight::route('PUT /adherents/@id:[0-9]+',  [AdherentControllerV2::class, 'modifier']);
    Flight::route('DELETE /adherents/@id:[0-9]+', [AdherentControllerV2::class, 'supprimer']);

    Flight::route('GET /emprunts',              [EmpruntControllerV2::class, 'lister']);
    Flight::route('GET /emprunts/@id:[0-9]+',   [EmpruntControllerV2::class, 'lire']);
    Flight::route('POST /emprunts',             [EmpruntControllerV2::class, 'creer']);
    Flight::route('PUT /emprunts/@id:[0-9]+',   [EmpruntControllerV2::class, 'modifier']);
    Flight::route('DELETE /emprunts/@id:[0-9]+', [EmpruntControllerV2::class, 'supprimer']);
});

// Toute autre adresse sous /api repond en JSON, jamais la page html 404 du site :
// un client qui attend du JSON et qui recoit du html n'a aucun moyen de comprendre.
// Ca couvre aussi les versions qui n'existent pas, genre /api/v9/emprunts.
Flight::route('/api/*', function () {
    \app\api\Reponse::erreur('Route introuvable', 404);
});

