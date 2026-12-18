<?php
namespace app\api\v2;

// Mise en forme d'un pret pour la v2. C'est le seul endroit qui connait la forme
// de la v2 : le controleur, lui, ne fait que demander les lignes au modele.
//
// Doit marcher avec une ligne de EmpruntModel::liste() ET avec une ligne de
// trouver() : trouver() ramene une colonne isbn en plus, donc on ne lit que les
// colonnes que les deux ont en commun.
class EmpruntPresenterV2
{
    public static function presenter(array $e): array
    {
        return [
            'id'                    => (int) $e['id'],
            'adherent'              => [
                'id'     => (int) $e['adherent_id'],
                'nom'    => $e['nom'],
                'prenom' => $e['prenom'],
                'carte'  => $e['numero_carte'],
            ],
            'livre'                 => [
                'id'    => (int) $e['livre_id'],
                'titre' => $e['titre'],
            ],
            'statut'                => $e['statut'],
            // v1 disait date_emprunt, la v2 dit date_pret : c'est un changement cassant,
            // c'est pour ca qu'il est dans la v2 et pas ajoute a la v1.
            'date_pret'             => $e['date_emprunt'],
            'date_retour_prevue'    => $e['date_retour_prevue'],
            'date_retour_effective' => $e['date_retour_effective'],
        ];
    }
}
