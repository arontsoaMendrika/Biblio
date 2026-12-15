<?php
namespace app\api;

use Flight;

class Reponse
{
    public static function ok($donnees, int $code = 200): void
    {
        Flight::json($donnees, $code);
    }

    public static function erreur(string $message, int $code): void
    {
        Flight::json(['erreur' => $message], $code);
    }

    public static function vide(int $code = 204): void
    {
        Flight::response()->status($code)->send();
        exit;
    }
}
