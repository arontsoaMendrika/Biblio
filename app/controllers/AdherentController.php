<?php 
namespace app\controllers;

use app\models\AdherentModel;
use Flight;

class AdherentController extends BaseController{
    private AdherentModel $model;

    public function __construct(AdherentModel $model)
    {
        $this->model = $model;
    }

    public function accueil(): void
    {
        Flight::redirect('/adherents');
    }

    public function afficher(string $vue, array $donnees = [], string $titre = 'Biblio'): void {
        Flight::render($vue, $donnees, 'contenu');
        Flight::render('layout', ['titre' => $titre]);
    }

    public function liste(): void
    {
        $parPage = 10;
        $total = $this->model->compterActifs();
        $pages = max(1, (int) ceil($total / $parPage));
        $page = (int) (Flight::request()->query->page ?? 1);
        $page = min(max($page, 1), $pages);

       $this->afficher('adherents/liste', [
            'adherents' => $this->model->listeActifs($page, $parPage),
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ], 'Adhérents');
    }

    public function detail(string $id): void
    {
        $adherent = $this->model->trouverActif((int) $id);
        if ($adherent === null) {
            $this->introuvable();
            return;
        }

        $this->afficher('adherents/detail', ['adherent' => $adherent], 'Détail adhérent');
    }


}