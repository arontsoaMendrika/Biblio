<?php
// Besoin 10 (partie Mandresy) : chargement, etats vides, messages lisibles sans couleur

test('la route /ping repond tout de suite (utilisee par l\'indicateur de chargement)', function () {
    $r = (new Navigateur())->get('/ping');
    verifier_egal(204, $r->code, 'code');
    verifier_egal('', $r->corps, 'pas de contenu');
});

test('la zone de chargement et le bandeau hors ligne sont dans chaque page', function () {
    $r = (new Navigateur())->get('/livres');
    verifier(str_contains($r->corps, 'id="chargement"') && str_contains($r->corps, 'data-ping="/ping"'), 'zone de chargement');
    verifier(str_contains($r->corps, 'data-reessayer'), 'bouton Reessayer');
    verifier(str_contains($r->corps, 'id="hors-ligne"'), 'bandeau hors ligne');
    verifier(str_contains($r->corps, 'class="lien-evitement"'), 'lien d\'evitement');
});

test('les messages de succes et d\'erreur se distinguent sans les couleurs', function () {
    $n = new Navigateur();
    $n->connecter('hery@univ.example');
    $succes = $n->get('/');
    verifier($succes->contient('Succes : Vous etes connecte.'), 'mot "Succes" ecrit');
    verifier(str_contains($succes->corps, 'role="status"'), 'role status');

    $erreur = (new Navigateur())->post('/connexion', ['email' => 'x@y.example', 'mot_de_passe' => 'z']);
    verifier($erreur->contient('Erreur : Email ou mot de passe incorrect.'), 'mot "Erreur" ecrit');
    verifier(str_contains($erreur->corps, 'role="alert"'), 'role alert');
    verifier(str_contains($erreur->corps, 'flash-icone'), 'icone');
});

test('les messages restent jusqu\'a ce qu\'on les ferme (pas de disparition auto)', function () {
    $r = (new Navigateur())->post('/connexion', ['email' => 'x@y.example', 'mot_de_passe' => 'z']);
    verifier(str_contains($r->corps, 'data-fermer'), 'bouton fermer');
    verifier(!preg_match('/setTimeout\([^)]*flash/i', file_get_contents(dirname(__DIR__) . '/public/js/app.js')), 'aucun minuteur qui cache les messages');
});

test('toutes les listes ont un etat vide avec un texte utile', function () {
    // on vide les prets pour tester les listes vides
    sql('DELETE FROM emprunts');
    $g = new Navigateur();
    $g->connecter('admin@biblio.example');
    $cas = [
        ['/emprunts', 'Tous les livres sont rendus, aucun pret en cours.'],
        ['/emprunts?statut=retard', 'Aucun pret en retard, bravo !'],
        ['/livres/3', "Ce livre n'a encore jamais ete emprunte."],
        ['/journal', 'Aucune action enregistree pour le moment.'],
        ['/livres?q=zzzz', 'Aucun ouvrage ne correspond a « zzzz »'],
    ];
    foreach ($cas as [$page, $texte]) {
        $r = $g->get($page);
        verifier($r->contient($texte), "$page : « $texte »");
        verifier(str_contains($r->corps, 'class="etat-vide"'), "$page : composant etat vide");
    }
    // fiche adherent (page de Mendrika, son propre message)
    verifier($g->get('/adherents/1')->contient("Cet adhérent n'a encore emprunté aucun livre"), 'fiche adherent sans pret');
    $e = new Navigateur();
    $e->connecter('hery@univ.example');
    verifier($e->get('/mes-emprunts')->contient("Vous n'avez aucun livre en ce moment."), 'mes emprunts vide');
});

test('aucune erreur technique affichee telle quelle sur une page inconnue', function () {
    $r = (new Navigateur())->get('/livres/abc/def');
    verifier_egal(404, $r->code, 'code');
    foreach (['Exception', 'Stack trace', 'SQLSTATE', '.php'] as $technique) {
        verifier(!$r->contient($technique), "detail technique visible : $technique");
    }
});
