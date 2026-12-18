<?php
namespace app\api\v2;

use app\api\Reponse;

// Format d'erreur de la v2. La v1 renvoie juste { "erreur": "carte : ..." } : une phrase,
// pratique a afficher mais impossible a traiter par un programme. La v2 renvoie un objet
// avec un code stable, un message pour l'humain, et les champs un par un :
//
//   { "erreur": { "code": "VALIDATION", "message": "...", "champs": { "carte": "..." } } }
//
// Le code est ce qui compte : il ne change pas si on reformule le message, donc un client
// peut s'y fier. C'est pour ca qu'on les met ici en constantes et pas en chaines ecrites
// un peu partout dans les controleurs.
class Erreur
{
    public const VALIDATION = 'VALIDATION';
    public const NON_TROUVE = 'NON_TROUVE';
    public const JSON_INVALIDE = 'JSON_INVALIDE';
    public const PARAMETRE_INVALIDE = 'PARAMETRE_INVALIDE';
    public const CONFLIT = 'CONFLIT';

    public static function envoyer(string $code, string $message, int $statut, array $champs = []): void
    {
        $erreur = ['code' => $code, 'message' => $message];
        // On ne met la cle champs que quand il y a vraiment des champs : un client qui
        // recoit "champs" vide se demanderait quoi en faire.
        if ($champs !== []) {
            $erreur['champs'] = $champs;
        }

        Reponse::ok(['erreur' => $erreur], $statut);
    }

    public static function nonTrouve(string $quoi): void
    {
        self::envoyer(self::NON_TROUVE, $quoi . ' introuvable', 404);
    }

    public static function jsonInvalide(): void
    {
        self::envoyer(self::JSON_INVALIDE, 'Le corps de la requete n\'est pas du JSON valide', 400);
    }

    // Tous les champs en erreur d'un coup, contrairement a la v1 qui n'en donne qu'un.
    public static function validation(array $champs): void
    {
        self::envoyer(self::VALIDATION, 'Donnees invalides', 400, $champs);
    }
}
