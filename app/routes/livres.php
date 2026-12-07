<?php
// Catalogue (besoin 4)

Flight::route('GET /livres', function () {
    $f = filtres_catalogue();
    $resultat = rechercher_livres($f, par_page());
    $f['page'] = $resultat['page'];

    // on garde les filtres pour les retrouver en revenant d'une fiche
    $_SESSION['filtres_catalogue'] = params_filtres($f);

    $donnees = [
        'f' => $f,
        'categories' => toutes_categories(),
        'u' => utilisateur_courant(),
    ] + $resultat;

    // appel depuis la recherche "en direct" (js) : on renvoie juste la zone des resultats
    if (entree('partiel') === '1') {
        echo vue('livres/_resultats', $donnees);
        return;
    }

    rendre('livres/index', $donnees + [
        'titre' => 'Catalogue',
        'ariane' => [['Accueil', '/'], ['Catalogue', null]],
    ]);
});

// nombre de lignes par page (preference de l'utilisateur au besoin 9)
function par_page(): int
{
    return PAR_PAGE_DEFAUT;
}
