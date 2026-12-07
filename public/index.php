<?php
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/helpers.php';
require __DIR__ . '/../app/adherents.php';

Flight::set('flight.views.path', __DIR__ . '/../app/views');

function afficher(string $vue, array $donnees = [], string $titre = 'Biblio'): void {
    Flight::render($vue, $donnees, 'contenu');
    Flight::render('layout', ['titre' => $titre]);
}

Flight::map('notFound', function () {
    http_response_code(404);
    afficher('404', [], 'Page introuvable');
});

Flight::route('GET /', function () {
    Flight::redirect('/adherents');
});

Flight::route('GET /adherents', function () {
    $parPage = 10;
    $total = adherents_compter();
    $pages = max(1, (int) ceil($total / $parPage));
    $page = (int) (Flight::request()->query->page ?? 1);
    $page = min(max($page, 1), $pages);

    afficher('adherents/liste', [
        'adherents' => adherents_liste($page, $parPage),
        'page' => $page,
        'pages' => $pages,
        'total' => $total,
    ], 'Adhérents');
});

Flight::route('GET /adherents/@id:[0-9]+', function ($id) {
    $adherent = adherent_trouver((int) $id);
    if ($adherent === null) {
        Flight::notFound();
        return;
    }
    afficher('adherents/detail', ['adherent' => $adherent], 'Détail adhérent');
});

Flight::start();