<?php
// Confirmation du vidage definitif (administrateur). $type, $el
$quoi = $type === 'livre' ? 'livre' : 'adherent';
?>
<?= vue('partials/confirmation', [
    'question' => "Vider definitivement le $quoi « " . $el['libelle'] . " » ?",
    'consequences' => [
        'La ligne est effacee de la base : on ne peut plus la restaurer.',
        $el['details'],
        "Cet $quoi n'a aucun pret dans l'historique, donc rien d'autre ne sera perdu.",
        "L'action est inscrite au journal avec votre email et la date.",
    ],
    'action' => '/corbeille/' . $type . '/' . $el['id'] . '/supprimer',
    'bouton' => 'Oui, vider definitivement',
    'annuler' => '/corbeille?type=' . $type,
    'danger' => true,
]) ?>
