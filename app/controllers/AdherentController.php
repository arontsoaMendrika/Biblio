<?php 
namespace app\controllers;

use app\models\AdherentModel;
use app\utils\Validation;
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
        \exiger_droit('voir_adherents'); // controle des droits (Mandresy, besoin 2)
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
        \exiger_droit('voir_adherents'); // controle des droits (Mandresy, besoin 2)
        $adherent = $this->model->trouverActif((int) $id);
        if ($adherent === null) {
            $this->introuvable();
            return;
        }

        $this->afficher('adherents/detail',
         ['adherent' => $adherent,
         'emprunts' => $this->model->historiqueEmprunts((int) $id),],
          'Détail adhérent');
    }

    public function nouveau(): void
    {
        \exiger_droit('gerer_adherents'); // controle des droits (Mandresy, besoin 2)
        $this->afficher('adherents/formulaire', [
            'donnees' => [], 'erreurs' => [],
            'action' => '/adherents', 'titreForm' => 'Nouvel adhérent',
            'retour' => '/adherents',
        ], 'Nouvel adhérent');
    }

    public function creer(): void
    {
        \exiger_droit('gerer_adherents'); // controle des droits (Mandresy, besoin 2)
        // anti doublon apres une coupure reseau (Mandresy, niveau 3 partie 2 etape 4)
        \arreter_si_doublon();
        if (!$this->csrfOk()) {
            return;
        }
        $d = $this->donneesPost();
        $erreurs = Validation::adherent($d, $this->model);

        if ($erreurs !== []) {
            Flight::response()->status(422);
            $this->afficher('adherents/formulaire', [
                'donnees' => $d, 'erreurs' => $erreurs,
                'action' => '/adherents', 'titreForm' => 'Nouvel adhérent',
                'retour' => '/adherents',
            ], 'Nouvel adhérent');
            return;
        }

        $id = $this->model->creer($d);
        flash('succes', 'Adhérent créé avec succès.');
        // on retient l'envoi : un nouvel essai apres coupure ne cree pas un 2e adhérent
        \enregistrer_envoi((string) ($d['_envoi'] ?? ''), 'POST /adherents', '/adherents/' . $id);
        Flight::redirect('/adherents/' . $id);
    }

    public function editer(string $id): void
    {
        \exiger_droit('gerer_adherents'); // controle des droits (Mandresy, besoin 2)
        $adherent = $this->model->trouverActif((int) $id);
        if ($adherent === null) {
            $this->introuvable();
            return;
        }
        $this->afficher('adherents/formulaire', [
            'donnees' => $adherent, 'erreurs' => [],
            'action' => '/adherents/' . (int) $id . '/modifier',
            'titreForm' => 'Modifier ' . $adherent['prenom'] . ' ' . $adherent['nom'],
            'retour' => '/adherents/' . (int) $id,
        ], 'Modifier un adhérent');
    }

    public function modifier(string $id): void
    {
        \exiger_droit('gerer_adherents'); // controle des droits (Mandresy, besoin 2)
        $adherent = $this->model->trouverActif((int) $id);
        if ($adherent === null) {
            $this->introuvable();
            return;
        }
        if (!$this->csrfOk()) {
            return;
        }
        $d = $this->donneesPost();
        $erreurs = Validation::adherent($d, $this->model, (int) $id);

        if ($erreurs !== []) {
            Flight::response()->status(422);
            $this->afficher('adherents/formulaire', [
                'donnees' => $d, 'erreurs' => $erreurs,
                'action' => '/adherents/' . (int) $id . '/modifier',
                'titreForm' => 'Modifier ' . $adherent['prenom'] . ' ' . $adherent['nom'],
                'retour' => '/adherents/' . (int) $id,
            ], 'Modifier un adhérent');
            return;
        }

        $this->model->modifier((int) $id, $d);
        flash('succes', 'Adhérent modifié avec succès.');
        Flight::redirect('/adherents/' . (int) $id);
    }

    public function confirmerSuppression(string $id): void
    {
        \exiger_droit('desactiver_adherent'); // controle des droits (Mandresy, besoin 2)
        $adherent = $this->model->trouverActif((int) $id);
        if ($adherent === null) {
            $this->introuvable();
            return;
        }
       $this->afficher('adherents/supprimer', 
       ['adherent' => $adherent, 'enCours' => $this->model->compterEmpruntsEnCours((int) $id)], 
       'Supprimer un adhérent');
    }

    public function supprimer(string $id): void
    {
        \exiger_droit('desactiver_adherent'); // controle des droits (Mandresy, besoin 2)
        $adherent = $this->model->trouverActif((int) $id);
        if ($adherent === null) {
            $this->introuvable();
            return;
        }
        if (!$this->csrfOk()) {
            return;
        }
        if ($this->model->compterEmpruntsEnCours((int) $id) > 0) {
            flash('erreur', 'Suppression impossible : cet adhérent a encore des livres à rendre.');
            Flight::redirect('/adherents/' . (int) $id);
            return;
        }
        // niveau 3 partie 2 : actif = 0 + supprime_le, pour que l'adhérent arrive dans /corbeille
        \mettre_a_la_corbeille('adherent', (int) $id);
        // journal des actions sensibles (Mandresy, besoin 7)
        \journaliser('mise_corbeille', 'adherent', (int) $id, $adherent['prenom'] . ' ' . $adherent['nom'] . ' (' . $adherent['numero_carte'] . ')');
        flash('succes', 'Adhérent mis à la corbeille. Son historique d\'emprunts est conservé et un gestionnaire peut le restaurer.');
        Flight::redirect('/adherents');
    }
}