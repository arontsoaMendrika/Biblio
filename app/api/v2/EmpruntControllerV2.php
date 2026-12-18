<?php
namespace app\api\v2;

use app\api\Reponse;
use app\models\EmpruntModel;
use app\utils\Validation;
use Flight;

// Prets, version 2. Memes requetes que la v1 (EmpruntModel::liste() et compter() existaient
// deja et savaient deja paginer et filtrer), forme de reponse differente.
class EmpruntControllerV2
{
    private static function modele(): EmpruntModel
    {
        return new EmpruntModel(Flight::db());
    }

    public static function lister(): void
    {
        $statut = trim((string) (Flight::request()->query['statut'] ?? ''));
        $statut = $statut === '' ? null : $statut;

        // Liste blanche : une valeur inconnue est refusee au lieu d'etre ignoree en silence.
        // Ignorer en silence est pire : le client croit filtrer et recoit toute la liste.
        if ($statut !== null && !in_array($statut, EmpruntModel::STATUTS, true)) {
            Erreur::envoyer(
                Erreur::PARAMETRE_INVALIDE,
                'Le statut doit etre : ' . implode(', ', EmpruntModel::STATUTS),
                400,
                ['statut' => 'Valeur inconnue : ' . $statut]
            );
            return;
        }

        $modele = self::modele();
        $auj = date('Y-m-d');
        $lignes = $modele->liste($statut, $auj, Pagination::page(), Pagination::limite());

        Reponse::ok(Pagination::enveloppe(
            array_map([EmpruntPresenterV2::class, 'presenter'], $lignes),
            $modele->compter($statut, $auj)
        ));
    }

    public static function lire(string $id): void
    {
        $emprunt = self::modele()->trouver((int) $id, date('Y-m-d'));
        if ($emprunt === null) {
            Erreur::nonTrouve('Pret');
            return;
        }

        Reponse::ok(['data' => EmpruntPresenterV2::presenter($emprunt)]);
    }

    public static function creer(): void
    {
        $modele = self::modele();
        $donnees = json_decode(Flight::request()->getBody(), true);
        if (!is_array($donnees)) {
            Erreur::jsonInvalide();
            return;
        }

        $auj = date('Y-m-d');
        $validation = Validation::emprunt($donnees, $modele, $auj);
        if ($validation['erreurs'] !== []) {
            Erreur::validation($validation['erreurs']);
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
            // Le dernier exemplaire est parti entre la validation et l'ecriture.
            Erreur::envoyer(Erreur::CONFLIT, 'Le livre n\'a plus d\'exemplaire disponible', 409);
            return;
        }

        Flight::response()->header('Location', '/api/v2/emprunts/' . $id);
        Reponse::ok(['data' => EmpruntPresenterV2::presenter($modele->trouver($id, $auj))], 201);
    }

    public static function modifier(string $id): void
    {
        $modele = self::modele();
        $auj = date('Y-m-d');
        $emprunt = $modele->trouver((int) $id, $auj);
        if ($emprunt === null) {
            Erreur::nonTrouve('Pret');
            return;
        }

        $donnees = json_decode(Flight::request()->getBody(), true);
        if (!is_array($donnees)) {
            Erreur::jsonInvalide();
            return;
        }

        $validation = Validation::prolongation($donnees, $emprunt);
        if ($validation['erreurs'] !== []) {
            Erreur::validation($validation['erreurs']);
            return;
        }

        if (!$modele->modifierRetourPrevu((int) $id, (string) $donnees['date_retour_prevue'])) {
            Erreur::envoyer(Erreur::CONFLIT, 'Ce pret vient d\'etre rendu : il ne peut plus etre prolonge', 409);
            return;
        }

        Reponse::ok(['data' => EmpruntPresenterV2::presenter($modele->trouver((int) $id, $auj))]);
    }

    public static function supprimer(string $id): void
    {
        $modele = self::modele();
        $id = (int) $id;
        $emprunt = $modele->trouver($id, date('Y-m-d'));
        if ($emprunt === null) {
            Erreur::nonTrouve('Pret');
            return;
        }

        $pdo = Flight::db();
        $pdo->beginTransaction();
        try {
            if (!$modele->supprimer($id)) {
                $pdo->rollBack();
                Erreur::nonTrouve('Pret');
                return;
            }
            \journaliser(
                'suppression_definitive',
                'emprunt',
                $id,
                'Pret #' . $id,
                $emprunt['titre'] . ' — ' . $emprunt['prenom'] . ' ' . $emprunt['nom'] . ' (api v2)'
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
