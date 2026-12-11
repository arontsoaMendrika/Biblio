<?php
namespace app\controllers;

use app\models\EmpruntModel;
use app\utils\Validation;
use Flight;

class EmpruntController extends BaseController
{
    private EmpruntModel $model;

    public function __construct(EmpruntModel $model)
    {
        $this->model = $model;
    }

    private function aujourdhui(): string
    {
        return date('Y-m-d');
    }

    public function liste(): void
    {
        \exiger_droit('gerer_prets'); // controle des droits (Mandresy, besoin 2)
        $auj = $this->aujourdhui();
        $statut = Flight::request()->query->statut ?? null;
        $statut = in_array($statut, EmpruntModel::STATUTS, true) ? $statut : null;

        $parPage = 10;
        $total = $this->model->compter($statut, $auj);
        $pages = max(1, (int) ceil($total / $parPage));
        $page = min(max((int) (Flight::request()->query->page ?? 1), 1), $pages);

        $this->afficher('emprunts/liste', [
            'emprunts' => $this->model->liste($statut, $auj, $page, $parPage),
            'compteurs' => $this->model->compterParStatut($auj),
            'statut' => $statut, 'page' => $page, 'pages' => $pages, 'total' => $total,
        ], 'Emprunts');
    }

    public function detail(string $id): void
    {
        // controle des droits (Mandresy, besoin 2) : page du bibliothecaire, un etudiant suit ses prets dans /mes-emprunts
        \exiger_droit('gerer_prets');
        $emprunt = $this->model->trouver((int) $id, $this->aujourdhui());
        if ($emprunt === null) {
            $this->introuvable();
            return;
        }
        $this->afficher('emprunts/detail', [
            'emprunt' => $emprunt,
            'historique' => $this->model->historiqueStatuts((int) $id),
        ], 'Détail du prêt');
    }

    public function nouveau(): void
    {
        \exiger_droit('gerer_prets'); // controle des droits (Mandresy, besoin 2)
        $d = [
            'carte' => (string) (Flight::request()->query->carte ?? ''),
            'date_retour_prevue' => date('Y-m-d', strtotime($this->aujourdhui() . ' +' . EmpruntModel::DUREE_DEFAUT . ' days')),
        ];
        $this->formulaire($d, []);
    }

    public function creer(): void
    {
        \exiger_droit('gerer_prets'); // controle des droits (Mandresy, besoin 2)
        // anti doublon (Mandresy, niveau 3 partie 2 etape 4) : AVANT le jeton csrf, parce que
        // csrf_valide() est a usage unique et renverrait un 403 sur un nouvel essai legitime.
        \arreter_si_doublon();
        if (!$this->csrfOk()) {
            return;
        }
        $auj = $this->aujourdhui();
        $d = $this->donneesPost();
        $r = Validation::emprunt($d, $this->model, $auj);

        if ($r['erreurs'] !== []) {
            Flight::response()->status(422);
            $this->formulaire($d, $r['erreurs']);
            return;
        }

        $utilisateur = \utilisateur_courant();
        $id = $this->model->creer(
            (int) $r['adherent']['id'],
            (int) $r['livre']['id'],
            $auj,
            trim($d['date_retour_prevue']),
            (int) $utilisateur['id']
        );
        if ($id === null) {
            Flight::response()->status(422);
            $this->formulaire($d, ['livre' => 'Le dernier exemplaire vient d\'être emprunté par quelqu\'un d\'autre.']);
            return;
        }
        flash('succes', 'Prêt enregistré : « ' . $r['livre']['titre'] . ' » pour ' . $r['adherent']['prenom'] . ' ' . $r['adherent']['nom'] . '.');
        // on retient cet envoi : si l'utilisateur reessaie apres une coupure, on le renverra ici
        // au lieu d'enregistrer un 2e pret
        \enregistrer_envoi((string) ($d['_envoi'] ?? ''), 'POST /emprunts', '/emprunts/' . $id);
        Flight::redirect('/emprunts/' . $id);
    }

    public function retour(string $id): void
    {
        \exiger_droit('gerer_prets'); // controle des droits (Mandresy, besoin 2)
        $emprunt = $this->model->trouver((int) $id, $this->aujourdhui());
        if ($emprunt === null) {
            $this->introuvable();
            return;
        }
        if (!$this->csrfOk()) {
            return;
        }
        $utilisateur = \utilisateur_courant();
        if ($this->model->rendre((int) $id, $this->aujourdhui(), (int) $utilisateur['id'])) {
            flash('succes', 'Retour enregistré pour « ' . $emprunt['titre'] . ' ».');
        } else {
            flash('erreur', 'Ce livre a déjà été rendu.');
        }
        Flight::redirect('/emprunts/' . (int) $id);
    }

    private function formulaire(array $donnees, array $erreurs): void
    {
        $this->afficher('emprunts/formulaire', [
            'donnees' => $donnees, 'erreurs' => $erreurs,
            'action' => '/emprunts', 'titreForm' => 'Nouveau prêt', 'retour' => '/emprunts',
            'dureeMax' => EmpruntModel::DUREE_MAX,
        ], 'Nouveau prêt');
    }
}
