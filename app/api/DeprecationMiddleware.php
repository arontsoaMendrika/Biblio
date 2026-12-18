<?php
namespace app\api;

use Flight;

// Annonce que la v1 va etre retiree. Pose trois en-tetes sur la v1, et seulement la v1.
//
// Pourquoi des en-tetes et pas un champ dans le JSON : un client qui lit le JSON ne
// regarde que les donnees qu'il attend, il ne verra jamais un champ en plus. Les en-tetes,
// eux, sont lisibles par un outil (un proxy, un tableau de bord, un simple curl -i) sans
// rien comprendre au contenu, et sans changer la forme de la reponse : ajouter un champ
// dans le corps serait justement le genre de changement qu'on essaie d'eviter.
class DeprecationMiddleware
{
    // Date de retrait annoncee, decidee a deux. Format impose par la RFC 8594 (date HTTP).
    public const RETRAIT = 'Wed, 30 Jun 2027 23:59:59 GMT';

    public function before(): void
    {
        $reponse = Flight::response();
        $reponse->header('Deprecation', 'true');
        $reponse->header('Sunset', self::RETRAIT);
        $reponse->header('Link', '<' . $this->remplacante() . '>; rel="successor-version"');
    }

    // L'adresse qui remplace celle qu'on vient de demander. Avant, le lien pointait toujours
    // vers /api/v2/adherents, meme quand on demandait les prets : on envoyait le client au
    // mauvais endroit. On remplace juste le numero de version dans l'adresse demandee.
    private function remplacante(): string
    {
        $url = (string) Flight::request()->url;
        $sansParametres = strtok($url, '?');
        $v2 = preg_replace('#^/api/v1#', '/api/v2', (string) $sansParametres, 1);

        return $v2 === null || $v2 === '' ? '/api/v2' : $v2;
    }
}
