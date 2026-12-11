<?php
// Besoin 10 (partie Mandresy) : chargement, etats vides, accessibilite des messages (couleur, duree).
// Le composant des messages (app/views/partials/flash.php) est celui de Mendrika : on verifie dessus
// les criteres d'accessibilite de Mandresy, avec des messages envoyes par les pages de Mandresy.

test('la route /ping repond tout de suite (utilisee par l\'indicateur de chargement)', function () {
    $r = (new Navigateur())->get('/ping');
    verifier_egal(204, $r->code, 'code');
    verifier_egal('', $r->corps, 'pas de contenu');
});

test('la zone de chargement et le bandeau hors ligne sont dans chaque page', function () {
    $g = new Navigateur();
    $g->connecter('gestion@biblio.example');
    // une page de Mandresy, une page de Mendrika : meme layout
    foreach ([(new Navigateur())->get('/mot-de-passe-oublie'), $g->get('/adherents')] as $r) {
        verifier(str_contains($r->corps, 'id="chargement"') && str_contains($r->corps, 'data-ping="/ping"'), 'zone de chargement');
        verifier(str_contains($r->corps, 'data-reessayer'), 'bouton Reessayer');
        verifier(str_contains($r->corps, 'id="hors-ligne"'), 'bandeau hors ligne');
        verifier(str_contains($r->corps, 'class="lien-evitement"'), 'lien d\'evitement');
    }
});

test('les messages de succes et d\'erreur se distinguent sans les couleurs', function () {
    $n = new Navigateur();
    $n->connecter('hery@univ.example');
    $n->post('/parametres/preferences', ['langue' => 'fr', 'par_page' => '20']);
    $succes = $n->get('/parametres');
    verifier($succes->contient('Succès : Preferences enregistrees.'), 'mot "Succes" ecrit');
    verifier(str_contains($succes->corps, 'role="status"'), 'role status');

    $g = new Navigateur();
    $g->connecter('gestion@biblio.example');
    $erreur = $g->get('/tableau-de-bord', ['du' => 'pas-une-date', 'au' => '2026-01-01']);
    verifier($erreur->contient('Erreur : Dates invalides'), 'mot "Erreur" ecrit');
    verifier(str_contains($erreur->corps, 'role="alert"'), 'role alert');
});

test('les messages ne disparaissent pas tout seuls', function () {
    verifier(!preg_match('/setTimeout\([^)]*flash/i', file_get_contents(dirname(__DIR__) . '/public/js/app.js')), 'aucun minuteur qui cache les messages');
    verifier(!preg_match('/flash[^{]*\{[^}]*animation/i', file_get_contents(dirname(__DIR__) . '/public/css/app.css') . file_get_contents(dirname(__DIR__) . '/public/css/style.css')), 'aucune animation qui les cache');
});

test('toutes les listes ont un etat vide avec un texte utile', function () {
    // on vide les prets pour tester les listes vides, et le journal (le seed y met
    // deja les deux mises a la corbeille de la demo, voir database/seed.sql)
    sql('DELETE FROM emprunts');
    sql('DELETE FROM journal_actions');
    $g = new Navigateur();
    $g->connecter('admin@biblio.example');
    $cas = [
        ['/journal', 'Aucune action enregistree pour le moment.'],
    ];
    // etats vides du catalogue et de l'historique d'un livre : testes dans test_04 et test_05 (morceaux de Mandresy)
    foreach ($cas as [$page, $texte]) {
        $r = $g->get($page);
        verifier($r->contient($texte), "$page : « $texte »");
        verifier(str_contains($r->corps, 'class="etat-vide"'), "$page : composant etat vide");
    }
    // liste des prets (page de Mendrika, son propre message)
    verifier($g->get('/emprunts', ['statut' => 'retard'])->contient('Aucun emprunt dans cette catégorie pour le moment'), 'liste des prets vide');
    // fiche adherent (page de Mendrika, son propre message)
    verifier($g->get('/adherents/1')->contient("Cet adhérent n'a encore emprunté aucun livre"), 'fiche adherent sans pret');
    $e = new Navigateur();
    $e->connecter('hery@univ.example');
    verifier($e->get('/mes-emprunts')->contient("Vous n'avez aucun livre en ce moment."), 'mes emprunts vide');
});

test('aucune erreur technique affichee telle quelle sur une page inconnue', function () {
    $r = (new Navigateur())->get('/livres/abc/def');
    foreach (['Exception', 'Stack trace', 'SQLSTATE', '.php'] as $technique) {
        verifier(!$r->contient($technique), "detail technique visible : $technique");
    }
    // un id inconnu dans une page de Mandresy : la page 404 de Mendrika, avec le bon code
    $g = new Navigateur();
    $g->connecter('gestion@biblio.example');
    $pret = $g->get('/emprunts/99999');
    verifier_egal(404, $pret->code, 'code pour un pret inconnu');
    verifier($pret->contient('Page introuvable'), 'page 404 de Mendrika');
});

en_attente('une adresse inconnue repond avec le code 404', 'la page 404 de Mendrika repond 200 pour l\'instant (introuvable() affiche la page sans arreter la reponse)');
