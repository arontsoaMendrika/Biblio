<?php
// Prets cote etudiant : "Mes emprunts" et detail d'un pret.
// Propriete des donnees : un etudiant voit seulement SES prets, meme en changeant l'id dans l'adresse.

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

Flight::route('GET /emprunts/@id:[0-9]+', function (string $id) {
    $u = exiger_connexion();
    $emprunt = emprunt_par_id((int) $id);

    // pas le sien et pas bibliothecaire : on repond 404 comme si le pret existait pas,
    // comme ca on apprend meme pas qu'il y a un pret avec cet id
    $estLeSien = $emprunt && $u['adherent_id'] !== null && (int) $emprunt['adherent_id'] === (int) $u['adherent_id'];
    if (!$emprunt || (!$estLeSien && !peut($u, 'gerer_prets'))) {
        page_404("Ce pret n'existe pas ou ne vous concerne pas.");
    }

    $parent = peut($u, 'gerer_prets') ? ['Prets', '/emprunts'] : ['Mes emprunts', '/mes-emprunts'];
    rendre('emprunts/detail', [
        'titre' => 'Pret n° ' . $emprunt['id'],
        'ariane' => [['Accueil', '/'], $parent, ['Pret n° ' . $emprunt['id'], null]],
        'u' => $u,
        'e' => $emprunt,
        'estLeSien' => $estLeSien,
    ]);
});
