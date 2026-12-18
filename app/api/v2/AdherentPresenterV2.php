<?php
namespace app\api\v2;

// Mise en forme d'un adherent pour la v2.
//
// Trois changements par rapport a la v1, tous cassants, donc tous reserves a la v2 :
//  - nom et prenom sont regroupes dans un objet identite
//  - numero_carte devient carte
//  - date_inscription devient date_adhesion
class AdherentPresenterV2
{
    public static function presenter(array $a): array
    {
        return [
            'id'            => (int) $a['id'],
            'carte'         => $a['numero_carte'],
            'identite'      => [
                'nom'    => $a['nom'],
                'prenom' => $a['prenom'],
            ],
            'email'         => $a['email'] ?? null,
            'telephone'     => $a['telephone'] ?? null,
            'date_adhesion' => $a['date_inscription'] ?? null,
        ];
    }
}
