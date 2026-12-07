<?php
// Fiche d'un adherent (bibliothecaire seulement) : infos + ses prets

Flight::route('GET /adherents/@id:[0-9]+', function (string $id) {
    $u = exiger_droit('voir_adherents');
    $adherent = adherent_par_id((int) $id);
    if (!$adherent) {
        page_404("Aucun adherent ne porte le numero $id.");
    }
    $emprunts = emprunts_adherent((int) $adherent['id']);
    $nom = $adherent['prenom'] . ' ' . $adherent['nom'];

    rendre('adherents/fiche', [
        'titre' => $nom,
        'ariane' => [['Accueil', '/'], ['Prets', '/emprunts'], [$nom, null]],
        'u' => $u,
        'a' => $adherent,
        'enCours' => array_values(array_filter($emprunts, fn($e) => $e['statut'] !== 'rendu')),
        'rendus' => array_values(array_filter($emprunts, fn($e) => $e['statut'] === 'rendu')),
    ]);
});
