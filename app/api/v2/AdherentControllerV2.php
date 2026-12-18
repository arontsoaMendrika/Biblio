<?php
namespace app\api\v2;

use app\api\Reponse;
use app\models\AdherentModel;
use app\utils\Validation;
use Flight;

// Adherents, version 2.
//
// Le SQL n'est pas ici : il est dans AdherentModel, exactement le meme que celui qu'utilise
// la v1 et les ecrans du site. C'est la reponse a la question de la partie 7 : on ne duplique
// pas une ligne de SQL entre les versions, parce que ce qui change d'une version a l'autre
// c'est la FORME de la reponse, pas la facon de lire la base. La forme, c'est le presentateur.
class AdherentControllerV2
{
    private static function modele(): AdherentModel
    {
        return new AdherentModel(Flight::db());
    }

    public static function lister(): void
    {
        $modele = self::modele();
        $q = trim((string) (Flight::request()->query['q'] ?? ''));
        $q = $q === '' ? null : $q;

        $lignes = $modele->listeRecherche($q, Pagination::page(), Pagination::limite());
        $total = $modele->compterRecherche($q);

        Reponse::ok(Pagination::enveloppe(
            array_map([AdherentPresenterV2::class, 'presenter'], $lignes),
            $total
        ));
    }

    public static function lire(string $id): void
    {
        $adherent = self::modele()->trouverActif((int) $id);
        if ($adherent === null) {
            Erreur::nonTrouve('Adherent');
            return;
        }

        Reponse::ok(['data' => AdherentPresenterV2::presenter($adherent)]);
    }

    public static function creer(): void
    {
        $modele = self::modele();
        $donnees = json_decode(Flight::request()->getBody(), true);
        if (!is_array($donnees)) {
            Erreur::jsonInvalide();
            return;
        }

        // Meme validation que la v1 et que le formulaire web. Seule la mise en forme de
        // l'erreur change : la v2 renvoie tous les champs fautifs, pas seulement le premier.
        $erreurs = Validation::adherent($donnees, $modele);
        if ($erreurs !== []) {
            Erreur::validation($erreurs);
            return;
        }

        $id = $modele->creer($donnees);
        $adherent = $modele->trouverActif($id);
        if ($adherent === null) {
            Erreur::envoyer(Erreur::CONFLIT, 'Adherent cree mais introuvable', 500);
            return;
        }

        Flight::response()->header('Location', '/api/v2/adherents/' . $id);
        Reponse::ok(['data' => AdherentPresenterV2::presenter($adherent)], 201);
    }

    public static function modifier(string $id): void
    {
        $modele = self::modele();
        $id = (int) $id;
        if ($modele->trouverActif($id) === null) {
            Erreur::nonTrouve('Adherent');
            return;
        }

        $donnees = json_decode(Flight::request()->getBody(), true);
        if (!is_array($donnees)) {
            Erreur::jsonInvalide();
            return;
        }

        $erreurs = Validation::adherent($donnees, $modele, $id);
        if ($erreurs !== []) {
            Erreur::validation($erreurs);
            return;
        }

        $modele->modifier($id, $donnees);

        Reponse::ok(['data' => AdherentPresenterV2::presenter($modele->trouverActif($id))]);
    }

    public static function supprimer(string $id): void
    {
        $modele = self::modele();
        $id = (int) $id;
        $adherent = $modele->trouverActif($id);
        if ($adherent === null) {
            Erreur::nonTrouve('Adherent');
            return;
        }

        if ($modele->compterEmpruntsEnCours($id) > 0) {
            Erreur::envoyer(Erreur::CONFLIT, 'Cet adherent a encore des prets en cours', 409);
            return;
        }

        // Comme sur le site : on met a la corbeille, on ne detruit pas. L'historique des
        // prets de l'adherent reste, et un administrateur peut le restaurer depuis /corbeille.
        \mettre_a_la_corbeille('adherent', $id);
        \journaliser(
            'mise_corbeille',
            'adherent',
            $id,
            $adherent['prenom'] . ' ' . $adherent['nom'] . ' (' . $adherent['numero_carte'] . ')',
            'depuis l\'api v2'
        );

        Reponse::vide(204);
    }
}
