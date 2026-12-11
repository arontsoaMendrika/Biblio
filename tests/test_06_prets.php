<?php
// Besoin 6 : les prets. Les pages (liste, detail, nouveau pret, retour) et leurs regles sont a Mendrika
// (EmpruntController, EmpruntModel, Validation::emprunt, branche feature/emprunts fusionnee le 08/12).
// Ici : les droits ajoutes par Mandresy sur ces pages + des verifications d'integration (meme layout, csrf, base).

function gestionnaire(): Navigateur
{
    $n = new Navigateur();
    $n->connecter('gestion@biblio.example');
    return $n;
}

// le jeton csrf de Mendrika ne sert qu'une fois : on rouvre le formulaire avant chaque envoi
function poster_pret(Navigateur $n, array $donnees): Reponse
{
    $n->get('/emprunts/nouveau');
    return $n->post('/emprunts', $donnees);
}

$dans = fn(int $jours) => date('Y-m-d', strtotime("+$jours days"));

test('les pages de gestion des prets sont reservees au bibliothecaire', function () use ($dans) {
    foreach (['/emprunts', '/emprunts/nouveau', '/emprunts/1'] as $page) {
        $v = (new Navigateur())->get($page);
        verifier_egal('/connexion', $v->redirigeVers(), "visiteur sur $page");
    }
    $e = new Navigateur();
    $e->connecter('hery@univ.example');
    foreach (['/emprunts', '/emprunts/nouveau', '/emprunts/1'] as $page) {
        verifier_egal(403, $e->get($page)->code, "etudiant sur $page");
    }
    $avant = (int) sql_valeur('SELECT COUNT(*) FROM emprunts');
    verifier_egal(403, $e->post('/emprunts', ['livre' => '4', 'carte' => 'C0001', 'date_retour_prevue' => $dans(14)])->code, 'pret envoye a la main par un etudiant');
    verifier_egal($avant, (int) sql_valeur('SELECT COUNT(*) FROM emprunts'), 'aucun pret cree');

    $g = gestionnaire();
    foreach (['/emprunts', '/emprunts/nouveau', '/emprunts/1'] as $page) {
        verifier_egal(200, $g->get($page)->code, "bibliothecaire sur $page");
    }
});

test('un pret valide est enregistre (formulaire de Mendrika)', function () use ($dans) {
    $n = gestionnaire();
    $avant = (int) sql_valeur('SELECT COUNT(*) FROM emprunts');
    $r = poster_pret($n, ['livre' => '4', 'carte' => 'c0006', 'date_retour_prevue' => $dans(14)]);
    verifier_egal(303, $r->code, 'redirection apres le pret');
    verifier_egal($avant + 1, (int) sql_valeur('SELECT COUNT(*) FROM emprunts'), 'une ligne creee');
    verifier($n->get($r->redirigeVers())->contient('Prêt enregistré'), 'message de succes');
});

test('des donnees invalides sont refusees champ par champ et la saisie est gardee', function () {
    $n = gestionnaire();
    $r = poster_pret($n, ['livre' => 'abc', 'carte' => '12', 'date_retour_prevue' => '2026-13-45']);
    verifier_egal(422, $r->code, 'code');
    verifier($r->contient('doit être de la forme C0001'), 'erreur carte');
    verifier($r->contient('ne contient que des chiffres'), 'erreur livre');
    verifier($r->contient('format AAAA-MM-JJ'), 'erreur date');
    verifier(str_contains($r->corps, 'value="abc"') && str_contains($r->corps, 'value="2026-13-45"'), 'saisie gardee');
});

test('regles du pret : indisponible, retard, deja emprunte, dates, carte inconnue, 3 max, carte desactivee', function () use ($dans) {
    $n = gestionnaire();
    $cas = [
        // [livre, carte, date, message attendu]
        ['3', 'C0006', $dans(14), "n'a plus d'exemplaire disponible"],  // L'Etranger : son seul exemplaire est prete a hery
        ['2', 'C0002', $dans(14), 'a un livre en retard'],                // lalaina a un retard
        ['10', 'C0005', $dans(14), 'déjà ce livre en cours'],             // Mamy a deja Le Petit Prince
        ['4', 'C0006', $dans(45), '30 jours au maximum'],
        ['4', 'C0006', date('Y-m-d'), 'postérieure à aujourd\'hui'],
        ['4', 'C9999', $dans(14), 'Aucun adhérent avec la carte C9999'],
    ];
    foreach ($cas as [$livre, $carte, $date, $message]) {
        $r = poster_pret($n, ['livre' => $livre, 'carte' => $carte, 'date_retour_prevue' => $date]);
        verifier_egal(422, $r->code, "cas $livre/$carte/$date");
        verifier($r->contient($message), "message attendu : $message");
    }

    // Volana (C0006, adherent 6) a tout rendu : on lui donne 3 prets en cours
    sql("UPDATE livres SET exemplaires = 10");
    foreach ([2, 1, 3] as $livre) {
        sql("INSERT INTO emprunts (adherent_id, livre_id, date_emprunt, date_retour_prevue) VALUES (6, :l, date('now'), date('now', '+10 days'))", ['l' => $livre]);
    }
    verifier(poster_pret($n, ['livre' => '4', 'carte' => 'C0006', 'date_retour_prevue' => $dans(14)])->contient('Limite atteinte'), 'maximum 3');

    sql("UPDATE adherents SET actif = 0 WHERE numero_carte = 'C0006'");
    verifier(poster_pret($n, ['livre' => '4', 'carte' => 'C0006', 'date_retour_prevue' => $dans(14)])->contient('désactivé'), 'carte desactivee');
});

// Ce test etait « en attente » : la route de retour etait annoncee comme cassee
// (POST /emprunts/@id/rendre vers une methode qui n'existait pas). Depuis la fusion du
// code des prets de Mendrika, la bonne route POST /emprunts/@id/retour existe et marche,
// et l'ancienne a disparu : on remplace donc l'attente par le vrai test.
test('enregistrer le retour d\'un livre (une seule fois, refuse a un etudiant)', function () {
    // le pret 5 est en cours dans le seed
    verifier_egal(null, sql_valeur('SELECT date_retour_effective FROM emprunts WHERE id = 5'), 'au depart il n\'est pas rendu');

    // un etudiant ne peut pas enregistrer un retour
    $e = new Navigateur();
    $e->connecter('hery@univ.example');
    verifier_egal(403, $e->post('/emprunts/5/retour')->code, 'refuse a un etudiant');
    verifier_egal(null, sql_valeur('SELECT date_retour_effective FROM emprunts WHERE id = 5'), 'et rien n\'a bouge');
    // ni un visiteur
    verifier_egal(303, (new Navigateur())->post('/emprunts/5/retour')->code, 'visiteur renvoye a la connexion');

    // le gestionnaire, oui
    $g = gestionnaire();
    $r = $g->post('/emprunts/5/retour');
    verifier_egal(303, $r->code, 'retour accepte');
    verifier_egal(date('Y-m-d'), sql_valeur('SELECT date_retour_effective FROM emprunts WHERE id = 5'), 'la date du jour est enregistree');
    verifier($g->get($r->redirigeVers())->contient('Retour enregistré'), 'message de succes');
    // la transition est dans l'historique des statuts (partie 1)
    verifier_egal(1, (int) sql_valeur("SELECT COUNT(*) FROM historique_statuts_emprunt WHERE emprunt_id = 5 AND nouveau_statut = 'rendu'"), 'transition vers rendu enregistree');

    // une seule fois : le 2e retour est refuse et ne change pas la date
    $second = $g->post('/emprunts/5/retour');
    verifier_egal(date('Y-m-d'), sql_valeur('SELECT date_retour_effective FROM emprunts WHERE id = 5'), 'la date ne change pas');
    verifier($g->get($second->redirigeVers())->contient('déjà été rendu'), 'message « deja rendu »');
    verifier_egal(1, (int) sql_valeur("SELECT COUNT(*) FROM historique_statuts_emprunt WHERE emprunt_id = 5 AND nouveau_statut = 'rendu'"), 'pas de 2e transition');

    // l'exemplaire est redevenu disponible
    $livre = (int) sql_valeur('SELECT livre_id FROM emprunts WHERE id = 5');
    verifier((int) sql_valeur('SELECT l.exemplaires - (SELECT COUNT(*) FROM emprunts e WHERE e.livre_id = l.id AND e.date_retour_effective IS NULL) FROM livres l WHERE l.id = ?', [$livre]) > 0, 'un exemplaire est libere');
});

test('la liste des prets filtre par statut et les compteurs collent avec la base', function () {
    $n = gestionnaire();
    $r = $n->get('/emprunts', ['statut' => 'retard']);
    verifier_egal(200, $r->code, 'code');
    $retards = (int) sql_valeur("SELECT COUNT(*) FROM emprunts WHERE date_retour_effective IS NULL AND date_retour_prevue < date('now', 'localtime')");
    verifier($r->contient("En retard ($retards)"), "compteur retard = $retards");
    $tous = (int) sql_valeur('SELECT COUNT(*) FROM emprunts');
    verifier($r->contient("Tous ($tous)"), "compteur tous = $tous");
});
