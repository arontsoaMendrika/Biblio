<?php
namespace app\api\v1;

use Flight;

class AdherentControllerV1
{
    private static function modele(): \app\models\AdherentModel
    {
        return new \app\models\AdherentModel(Flight::db());
    }

    public static function lister(): void
    {
        $modele = self::modele();
        $parPage = max(1, $modele->compterActifs());
        $liste = $modele->listeActifs(1, $parPage);

        // On passe par le presentateur meme s'il ne fait rien (il renvoie la ligne telle
        // quelle). C'est voulu : le jour ou la forme de la v1 doit bouger, il y a un seul
        // fichier a toucher, et on voit tout de suite que la v1 a sa propre forme.
        Flight::json(array_map([AdherentPresenterV1::class, 'presenter'], $liste));
    }

    public static function lire(string $id): void
    {
        $adherent = self::modele()->trouverActif((int) $id);
        if ($adherent === null) {
            \app\api\Reponse::erreur('Adhérent introuvable', 404);
            return;
        }

        Flight::json(AdherentPresenterV1::presenter($adherent));
    }

 public static function creer(): void
    {
        $modele = self::modele();
        $donnees = json_decode(Flight::request()->getBody(), true);
        if (!is_array($donnees)) {
            \app\api\Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $erreurs = \app\utils\Validation::adherent($donnees, $modele);
        if ($erreurs !== []) {
            $champ = array_key_first($erreurs);
            \app\api\Reponse::erreur($champ . ' : ' . $erreurs[$champ], 400);
            return;
        }

        $id = $modele->creer($donnees);
        $adherent = $modele->trouverActif($id);
        if ($adherent === null) {
            \app\api\Reponse::erreur('Adhérent créé mais introuvable', 500);
            return;
        }

        Flight::response()->header('Location', '/api/v1/adherents/' . $id);
        \app\api\Reponse::ok(AdherentPresenterV1::presenter($adherent), 201);
    }

    public static function modifier(string $id): void
    {
        $modele = self::modele();
        $id = (int) $id;
        if ($modele->trouverActif($id) === null) {
            \app\api\Reponse::erreur('Adhérent introuvable', 404);
            return;
        }

        $donnees = json_decode(Flight::request()->getBody(), true);
        if (!is_array($donnees)) {
            \app\api\Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $erreurs = \app\utils\Validation::adherent($donnees, $modele, $id);
        if ($erreurs !== []) {
            $champ = array_key_first($erreurs);
            \app\api\Reponse::erreur($champ . ' : ' . $erreurs[$champ], 400);
            return;
        }

        $modele->modifier($id, $donnees);
        $adherent = $modele->trouverActif($id);
        if ($adherent === null) {
            \app\api\Reponse::erreur('Adhérent introuvable après modification', 404);
            return;
        }

        \app\api\Reponse::ok(AdherentPresenterV1::presenter($adherent));
    }

    public static function supprimer(string $id): void
    {
        $modele = self::modele();
        $id = (int) $id;
        $adherent = $modele->trouverActif($id);
        if ($adherent === null) {
            \app\api\Reponse::erreur('Adhérent introuvable', 404);
            return;
        }

        if ($modele->compterEmpruntsEnCours($id) > 0) {
            \app\api\Reponse::erreur('Suppression impossible : prêts en cours', 409);
            return;
        }

        \mettre_a_la_corbeille('adherent', $id);
        \journaliser(
            'mise_corbeille',
            'adherent',
            $id,
            $adherent['prenom'] . ' ' . $adherent['nom'] . ' (' . $adherent['numero_carte'] . ')'
        );
        \app\api\Reponse::vide(204);
    }


}
