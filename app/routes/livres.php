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

// ---------- fiche d'un livre (besoin 5) ----------

Flight::route('GET /livres/@id:[0-9]+', function (string $id) {
    $livre = livre_par_id((int) $id);
    if (!$livre) {
        page_404("Aucun ouvrage ne porte le numero $id. Il a peut-etre ete supprime.");
    }
    $u = utilisateur_courant();

    rendre('livres/fiche', [
        'titre' => $livre['titre'],
        'ariane' => [['Accueil', '/'], ['Catalogue', chemin_retour_catalogue()], [$livre['titre'], null]],
        'livre' => $livre,
        'u' => $u,
        'historique' => historique_livre((int) $livre['id'], $u),
    ]);
});
