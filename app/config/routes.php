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

    // --- Catalogue public ---
    $router->get('/livres', function () {
        $f = filtres_catalogue();
        $parPage = par_page();
        [$where, $params] = conditions_catalogue($f);
        $jointures = ' FROM livres l
                       JOIN auteurs a ON a.id = l.auteur_id
                       JOIN categories c ON c.id = l.categorie_id
                       LEFT JOIN (' . SQL_PRETS_EN_COURS . ') p ON p.livre_id = l.id';

        $total = (int) une_valeur('SELECT COUNT(*)' . $jointures . ' ' . $where, $params);
        $pages = max(1, (int) ceil($total / $parPage));
        $page = min($f['page'], $pages);
        $f['page'] = $page;
        memoriser_filtres_catalogue($f);

        $livres = requete(
            'SELECT l.id, l.titre, l.annee, l.isbn, a.nom AS auteur, c.nom AS categorie,
                    l.exemplaires - COALESCE(p.en_cours, 0) AS disponibles
             ' . $jointures . ' ' . $where . '
             ORDER BY l.titre COLLATE NOCASE, l.id
             LIMIT :limite OFFSET :decalage',
            $params + ['limite' => $parPage, 'decalage' => ($page - 1) * $parPage]
        )->fetchAll();

        $donnees = [
            'f' => $f,
            'categories' => toutes_categories(),
            'livres' => $livres,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'parPage' => $parPage,
            'params' => params_filtres($f, ['page']),
        ];

        if (entree('partiel') === '1') {
            echo vue('livres/resultats', $donnees);
            return;
        }

        rendre('livres/index', $donnees + [
            'titre' => 'Catalogue',
            'ariane' => [['Accueil', '/'], ['Catalogue', null]],
        ]);
    });

    $router->get('/livres/@id:[0-9]+', function (string $id) {
        $livre = livre_par_id((int) $id) ?? page_introuvable();
        rendre('livres/detail', [
            'titre' => $livre['titre'],
            'ariane' => [['Accueil', '/'], ['Catalogue', chemin_retour_catalogue()], [$livre['titre'], null]],
            'livre' => $livre,
            'u' => utilisateur_courant(),
            'historique' => historique_livre((int) $id, utilisateur_courant()),
        ]);
    });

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
    $router->post('/emprunts/@id:[0-9]+/retour', [$emprunts, 'retour']);

}, [SecurityHeadersMiddleware::class]);
