<?php
namespace app\api\v1;

use app\api\Reponse;
use app\models\EmpruntModel;
use app\utils\Validation;
use Flight;

class EmpruntControllerV1
{
    private static function modele(): EmpruntModel
    {
        return new EmpruntModel(Flight::db());
    }

    public static function lister(): void
    {
        $emprunts = self::modele()->tous(date('Y-m-d'));
        Flight::json(array_map([EmpruntPresenterV1::class, 'presenter'], $emprunts));
    }

    public static function lire(string $id): void
    {
        $emprunt = self::modele()->trouver((int) $id, date('Y-m-d'));
        if ($emprunt === null) {
            Reponse::erreur('Prêt introuvable', 404);
            return;
        }

        Reponse::ok(EmpruntPresenterV1::presenter($emprunt));
    }

    public static function creer(): void
    {
        $modele = self::modele();
        $donnees = json_decode(Flight::request()->getBody(), true);
        if (!is_array($donnees)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $auj = date('Y-m-d');
        $validation = Validation::emprunt($donnees, $modele, $auj);
        if ($validation['erreurs'] !== []) {
            $champ = array_key_first($validation['erreurs']);
            Reponse::erreur($champ . ' : ' . $validation['erreurs'][$champ], 400);
            return;
        }

        $id = $modele->creer(
            (int) $validation['adherent']['id'],
            (int) $validation['livre']['id'],
            $auj,
            (string) $donnees['date_retour_prevue'],
            null
        );
        if ($id === null) {
            Reponse::erreur('Le livre n’est plus disponible', 400);
            return;
        }

        $emprunt = $modele->trouver($id, $auj);
        if ($emprunt === null) {
            Reponse::erreur('Prêt créé mais introuvable', 500);
            return;
        }

        Flight::response()->header('Location', '/api/v1/emprunts/' . $id);
        Reponse::ok(EmpruntPresenterV1::presenter($emprunt), 201);
    }

    // PUT = prolonger un pret. On ne touche qu'a la date de retour prevue : l'appli web
    // ne permet ni de changer l'adherent ni de changer le livre d'un pret deja saisi,
    // l'api ne doit pas permettre plus que l'ecran.
    public static function modifier(string $id): void
    {
        $modele = self::modele();
        $auj = date('Y-m-d');
        $emprunt = $modele->trouver((int) $id, $auj);
        if ($emprunt === null) {
            Reponse::erreur('Pret introuvable', 404);
            return;
        }

        $donnees = json_decode(Flight::request()->getBody(), true);
        if (!is_array($donnees)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $validation = Validation::prolongation($donnees, $emprunt);
        if ($validation['erreurs'] !== []) {
            $champ = array_key_first($validation['erreurs']);
            Reponse::erreur($champ . ' : ' . $validation['erreurs'][$champ], 400);
            return;
        }

        if (!$modele->modifierRetourPrevu((int) $id, (string) $donnees['date_retour_prevue'])) {
            // Le pret a ete rendu entre le trouver() et l'update : on le redit proprement
            // au lieu de renvoyer un 200 qui n'a rien change.
            Reponse::erreur('date_retour_prevue : Ce pret vient d\'etre rendu : il ne peut plus etre prolonge.', 400);
            return;
        }

        Reponse::ok(EmpruntPresenterV1::presenter($modele->trouver((int) $id, $auj)));
    }

    public static function supprimer(string $id): void
    {
        $modele = self::modele();
        $id = (int) $id;
        $emprunt = $modele->trouver($id, date('Y-m-d'));
        if ($emprunt === null) {
            Reponse::erreur('Prêt introuvable', 404);
            return;
        }

        $pdo = Flight::db();
        $pdo->beginTransaction();
        try {
            if (!$modele->supprimer($id)) {
                $pdo->rollBack();
                Reponse::erreur('Prêt introuvable', 404);
                return;
            }
            \journaliser(
                'suppression_definitive',
                'emprunt',
                $id,
                'Prêt #' . $id,
                $emprunt['titre'] . ' — ' . $emprunt['prenom'] . ' ' . $emprunt['nom']
            );
            $pdo->commit();
        } catch (\Throwable $erreur) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $erreur;
        }

        Reponse::vide(204);
    }
}
