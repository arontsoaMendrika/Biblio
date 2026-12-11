<?php
// Prets cote etudiant : "Mes emprunts" (besoin 2, Mandresy).
// Propriete des donnees : un etudiant voit seulement SES prets.
// La gestion des prets (liste, detail, nouveau pret, retour) est a Mendrika : EmpruntController,
// routes dans app/config/routes.php. Mandresy y a juste ajoute le controle des droits.

Flight::route('GET /mes-emprunts', function () {
    $u = exiger_droit('voir_ses_emprunts');
    $emprunts = $u['adherent_id'] ? emprunts_adherent((int) $u['adherent_id']) : [];

    rendre('emprunts/mes-emprunts', [
        'titre' => 'Mes emprunts',
        'ariane' => [['Accueil', '/'], ['Mes emprunts', null]],
        'u' => $u,
        'enCours' => array_values(array_filter($emprunts, fn($e) => $e['statut'] !== 'rendu')),
        'rendus' => array_values(array_filter($emprunts, fn($e) => $e['statut'] === 'rendu')),
    ]);
});
