<?php
// Besoin 5 (partie Mandresy) : fiche livre, historique sans donnees perso, actions selon droits, requetes constantes

test('la fiche affiche les infos principales et la disponibilite', function () {
    $r = (new Navigateur())->get('/livres/4'); // La Peste : 2 exemplaires, aucun pret en cours
    verifier_egal(200, $r->code, 'code');
    foreach (['La Peste', 'Albert Camus', 'Roman', '978-2-0000-0000-4', '2 exemplaires disponibles sur 2'] as $texte) {
        verifier($r->contient($texte), "la fiche doit contenir « $texte »");
    }
});

test('un id inexistant donne une page 404 claire (pas une erreur technique)', function () {
    $r = (new Navigateur())->get('/livres/99999');
    verifier_egal(404, $r->code, 'code');
    verifier($r->contient('Aucun ouvrage ne porte le numero 99999'), 'message clair');
    verifier(!$r->contient('Exception') && !$r->contient('SQL'), 'pas de detail technique');
    verifier_egal(404, (new Navigateur())->get('/livres/abc')->code, 'id pas numerique');
});

test('le nombre de requetes de la fiche ne depend pas du nombre de prets', function () {
    $n = new Navigateur();
    $n->connecter('gestion@biblio.example');
    $avant = $n->get('/livres/2')->entete('X-Nb-Requetes');
    // on ajoute 40 prets rendus sur le livre 2
    for ($i = 0; $i < 40; $i++) {
        sql("INSERT INTO emprunts (adherent_id, livre_id, date_emprunt, date_retour_prevue, date_retour_effective)
             VALUES (:a, 2, '2026-01-01', '2026-01-15', '2026-01-10')", ['a' => 1 + $i % 3]);
    }
    $apres = $n->get('/livres/2');
    verifier($avant !== null, 'entete X-Nb-Requetes absente (BIBLIO_DEBUG=1 ?)');
    verifier_egal($avant, $apres->entete('X-Nb-Requetes'), 'meme nombre de requetes');
    verifier((int) $apres->entete('X-Nb-Requetes') <= 4, 'pas plus de 4 requetes pour la fiche');
    verifier($apres->contient('41 prets au total, voici les 10 derniers'), 'historique limite aux 10 derniers');
});

test('un etudiant ne voit pas qui a emprunte le livre (sauf lui)', function () {
    $n = new Navigateur();
    $n->connecter('hery@univ.example');
    // livre 3 : pret en cours de hery + on ajoute des prets rendus de lalaina (2) et fanja (3)
    sql("INSERT INTO emprunts (adherent_id, livre_id, date_emprunt, date_retour_prevue, date_retour_effective) VALUES
         (2, 3, '2026-10-01', '2026-10-15', '2026-10-14'), (3, 3, '2026-11-02', '2026-11-16', '2026-11-20')");
    $r = $n->get('/livres/3');
    verifier($r->contient('Vous'), 'son propre pret est signale');
    verifier($r->contient('Un lecteur'), 'les autres sont anonymes');
    foreach (['Rasoa', 'Lalaina', 'Randria', 'Fanja', 'C0002', 'C0003', 'lalaina@univ.example'] as $perso) {
        verifier(!$r->contient($perso), "donnee perso visible : $perso");
    }
});

test('un visiteur ne voit aucun nom non plus', function () {
    $r = (new Navigateur())->get('/livres/3');
    verifier(!str_contains($r->corps, '>Vous</a>'), 'pas de "Vous" pour un visiteur');
    foreach (['Rakoto', 'Rasoa', 'Randria'] as $perso) {
        verifier(!$r->contient($perso), "visible par un visiteur : $perso");
    }
});

test('aucune donnee sensible dans la page (hash, champs internes)', function () {
    $n = new Navigateur();
    $n->connecter('admin@biblio.example');
    $r = $n->get('/livres/3');
    foreach (['$2y$', 'mot_de_passe', 'hash_jeton', 'adherent_id'] as $interne) {
        verifier(!str_contains($r->corps, $interne), "champ interne dans la page : $interne");
    }
});

test('le bibliothecaire voit les adherents et l\'action "Enregistrer un pret", pas l\'etudiant', function () {
    $g = new Navigateur();
    $g->connecter('gestion@biblio.example');
    $r = $g->get('/livres/1'); // Presque-songes : 2 exemplaires, 1 prete a Lalaina Rasoa
    verifier($r->contient('Rasoa'), 'noms visibles pour le bibliothecaire');
    verifier(str_contains($r->corps, '/emprunts/nouveau?livre=1'), 'lien vers le nouveau pret');

    $indispo = $g->get('/livres/3'); // L'Etranger : son seul exemplaire est prete
    verifier(str_contains($indispo->corps, 'aria-disabled="true"'), 'bouton desactive si plus d\'exemplaire');
    verifier($indispo->contient('Prochain retour prevu le 15/12/2026'), 'date du prochain retour');

    $e = new Navigateur();
    $e->connecter('hery@univ.example');
    verifier(!str_contains($e->get('/livres/1')->corps, '/emprunts/nouveau'), 'pas d\'action de gestion pour l\'etudiant');
});

test('l\'adresse de la fiche est partageable (meme contenu dans un autre navigateur)', function () {
    $a = (new Navigateur())->get('/livres/2');
    $b = (new Navigateur())->get('/livres/2');
    verifier_egal(200, $b->code, 'code');
    verifier($a->contient('La Carte et le Territoire') && $b->contient('La Carte et le Territoire'), 'meme fiche');
});

test('"Retour au catalogue" garde la recherche et les filtres', function () {
    $n = new Navigateur();
    $n->get('/livres', ['q' => 'camus', 'dispo' => '1']);
    $r = $n->get('/livres/3');
    verifier(str_contains($r->corps, 'href="/livres?q=camus&amp;dispo=1"'), 'lien retour avec les filtres');
    $retour = $n->get('/livres?q=camus&dispo=1');
    verifier(str_contains($retour->corps, 'value="camus"') && str_contains($retour->corps, 'checked'), 'filtres toujours la');
});

test('fiche adherent : reservee au bibliothecaire, 404 si inconnu', function () {
    $g = new Navigateur();
    $g->connecter('gestion@biblio.example');
    $r = $g->get('/adherents/2');
    verifier_egal(200, $r->code, 'fiche adherent');
    verifier($r->contient('Presque-songes') && $r->contient('En retard'), 'prets de l\'adherent');
    verifier_egal(404, $g->get('/adherents/9999')->code, 'adherent inconnu');

    $e = new Navigateur();
    $e->connecter('hery@univ.example');
    verifier_egal(403, $e->get('/adherents/2')->code, 'un etudiant ne voit pas les fiches adherents');
});
