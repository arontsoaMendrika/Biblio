<?php
// Tableau de bord (besoin 8, Mandresy)

Flight::route('GET /tableau-de-bord', function () {
    $debut = microtime(true);
    $u = exiger_droit('voir_tableau_de_bord');
    $p = periode_choisie();

    $donnees = [
        'titre' => 'Tableau de bord',
        'ariane' => [['Accueil', '/'], ['Tableau de bord', null]],
        'u' => $u,
        'p' => $p,
        'chiffres' => indicateurs($p['du'], $p['au']),
        'evolution' => evolution($p['du'], $p['au']),
        'categories' => prets_par_categorie($p['du'], $p['au']),
        'retards' => alertes_retards(),
        'indisponibles' => alertes_indisponibles(),
        'aujourdhui' => aujourdhui(),
    ];
    $donnees['dureeMs'] = (int) round((microtime(true) - $debut) * 1000);
    if ($p['erreur']) {
        flash('erreur', $p['erreur']);
    }
    rendre('tableau/index', $donnees);
});
