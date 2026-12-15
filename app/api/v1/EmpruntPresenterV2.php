<?php 
public static function presenter(array $e): array
{
    return [
        'id'                    => (int) $e['id'],
        'adherent'              => ['id' => (int) $e['adherent_id'], 'nom' => $e['nom'],
                                    'prenom' => $e['prenom'], 'carte' => $e['numero_carte']],
        'livre'                 => ['id' => (int) $e['livre_id'], 'titre' => $e['titre']],
        'statut'                => $e['statut'],
        'date_pret'             => $e['date_emprunt'],
        'date_retour_prevue'    => $e['date_retour_prevue'],
        'date_retour_effective' => $e['date_retour_effective'],
    ];
}
