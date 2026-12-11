<?php
// Corbeille et restauration (niveau 3, partie 2, etape 1).
// Les regles et les refus sont dans app/corbeille.php, ici il y a juste les routes
// et le controle des droits (fait a chaque route, cote serveur).

Flight::route('GET /corbeille', function () {
    $u = exiger_droit('voir_corbeille');
    $type = type_corbeille_demande();

    rendre('corbeille/index', [
        'titre' => 'Corbeille',
        'ariane' => [['Accueil', '/'], ['Corbeille', null]],
        'u' => $u,
        'type' => $type,
        'compteurs' => [
            'livre' => (int) une_valeur('SELECT COUNT(*) FROM livres WHERE supprime_le IS NOT NULL'),
            'adherent' => (int) une_valeur('SELECT COUNT(*) FROM adherents WHERE supprime_le IS NOT NULL'),
        ],
    ] + corbeille_page($type, (int) entree('page', 1), par_page()));
});
