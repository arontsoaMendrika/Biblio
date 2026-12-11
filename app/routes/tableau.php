<?php
// Tableau de bord (besoin 8, Mandresy)

// les requetes d'agregation sont a Mendrika (voir le haut de app/stats.php) :
// tant qu'une fonction n'existe pas, la partie de la page qui en a besoin n'est pas affichee
function calcul_mendrika(string $fonction, array $periode): ?array
{
    return function_exists($fonction) ? $fonction($periode['du'], $periode['au']) : null;
}

Flight::route('GET /tableau-de-bord', function () {
    $debut = microtime(true);
    $u = exiger_droit('voir_tableau_de_bord');
    $p = periode_choisie();

    $donnees = [
        'titre' => 'Tableau de bord',
        'ariane' => [['Accueil', '/'], ['Tableau de bord', null]],
        'u' => $u,
        'p' => $p,
        'chiffres' => calcul_mendrika('indicateurs', $p),
        'evolution' => calcul_mendrika('evolution', $p),
        'categories' => calcul_mendrika('prets_par_categorie', $p),
        'retards' => alertes_retards(),
        'stockBas' => alertes_stock_bas(),
        'nbIndisponibles' => nb_indisponibles(),
        'aujourdhui' => aujourdhui(),
    ];
    $donnees['dureeMs'] = (int) round((microtime(true) - $debut) * 1000);
    if ($p['erreur']) {
        flash('erreur', $p['erreur']);
    }
    rendre('tableau/index', $donnees);
});
