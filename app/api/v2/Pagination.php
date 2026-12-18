<?php
namespace app\api\v2;

use Flight;

// Lecture de ?page= et ?limite=, commune aux deux ressources de la v2.
//
// On borne les deux valeurs : page au minimum 1, limite entre 1 et 100. Sans la borne
// haute, un ?limite=1000000 ferait sortir toute la base en une requete, ce qui est le
// moyen le plus simple de mettre un serveur a genoux sans rien pirater du tout.
class Pagination
{
    public const LIMITE_DEFAUT = 10;
    public const LIMITE_MAX = 100;

    public static function page(): int
    {
        return max(1, (int) (Flight::request()->query['page'] ?? 1));
    }

    public static function limite(): int
    {
        $limite = (int) (Flight::request()->query['limite'] ?? self::LIMITE_DEFAUT);
        if ($limite < 1) {
            $limite = self::LIMITE_DEFAUT;
        }

        return min(self::LIMITE_MAX, $limite);
    }

    // L'enveloppe de la v2 : les lignes dans data, les informations de page dans meta.
    // La v1 renvoyait le tableau tout nu, donc elle ne pouvait pas dire le total sans
    // casser sa propre forme : c'est l'exemple meme du changement qui oblige a versionner.
    public static function enveloppe(array $lignes, int $total): array
    {
        return [
            'data' => $lignes,
            'meta' => [
                'page'   => self::page(),
                'limite' => self::limite(),
                'total'  => $total,
            ],
        ];
    }
}
