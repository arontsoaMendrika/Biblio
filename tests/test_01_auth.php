<?php
// Besoin 1 (partie Mandresy) : limite de tentatives, mot de passe oublie, verification d'email

test('connexion puis deconnexion', function () {
    $n = new Navigateur();
    $n->connecter('hery@univ.example');
    $accueil = $n->get('/');
    verifier($accueil->contient('Deconnexion'), 'le bouton Deconnexion devrait etre la');
    $r = $n->post('/deconnexion');
    verifier_egal(303, $r->code, 'code de la deconnexion');
    verifier($n->get('/')->contient('Connexion'), 'apres deconnexion on doit voir le lien Connexion');
});

test('mauvais mot de passe et email inconnu donnent le meme message', function () {
    $a = (new Navigateur())->post('/connexion', ['email' => 'hery@univ.example', 'mot_de_passe' => 'faux']);
    $b = (new Navigateur())->post('/connexion', ['email' => 'personne@univ.example', 'mot_de_passe' => 'faux']);
    verifier_egal($a->code, $b->code, 'meme code http');
    verifier($a->contient('Email ou mot de passe incorrect.'), 'message attendu pour le mauvais mot de passe');
    verifier($b->contient('Email ou mot de passe incorrect.'), 'message attendu pour l\'email inconnu');
    verifier(!$b->contient('inconnu') && !$b->contient('existe pas'), 'le message ne doit pas dire que le compte existe pas');
});

test('apres 5 echecs la connexion est refusee meme avec le bon mot de passe', function () {
    sql('DELETE FROM tentatives_connexion');
    $n = new Navigateur();
    for ($i = 0; $i < 5; $i++) {
        $n->post('/connexion', ['email' => 'lalaina@univ.example', 'mot_de_passe' => 'mauvais' . $i]);
    }
    $r = $n->post('/connexion', ['email' => 'lalaina@univ.example', 'mot_de_passe' => 'Biblio2026!']);
    verifier_egal(429, $r->code, 'code quand on est bloque');
    verifier($r->contient('Trop de tentatives'), 'message de blocage attendu');
    // un autre compte depuis la meme ip marche encore (pas de blocage de tout le monde)
    $autre = (new Navigateur())->post('/connexion', ['email' => 'hery@univ.example', 'mot_de_passe' => 'Biblio2026!']);
    verifier_egal(303, $autre->code, 'un autre compte ne doit pas etre bloque');
});

test('le blocage s\'arrete apres 15 minutes', function () {
    // on vieillit les echecs de 16 minutes
    sql("UPDATE tentatives_connexion SET tente_le = datetime('now', '-16 minutes')");
    $r = (new Navigateur())->post('/connexion', ['email' => 'lalaina@univ.example', 'mot_de_passe' => 'Biblio2026!']);
    verifier_egal(303, $r->code, 'on doit pouvoir se reconnecter');
});

test('aucun mot de passe lisible dans la base', function () {
    foreach (sql('SELECT email, mot_de_passe FROM utilisateurs') as $u) {
        verifier(str_starts_with($u['mot_de_passe'], '$2y$'), "{$u['email']} : le mot de passe doit etre un hash bcrypt");
        verifier($u['mot_de_passe'] !== 'Biblio2026!', "{$u['email']} : mot de passe en clair !");
    }
    verifier_egal(0, (int) sql_valeur("SELECT COUNT(*) FROM jetons WHERE length(hash_jeton) <> 64"), 'les jetons doivent etre haches');
});

test('compte pas verifie : connexion refusee et lien de verification envoye', function () {
    $n = new Navigateur();
    $r = $n->post('/connexion', ['email' => 'fanja@univ.example', 'mot_de_passe' => 'Biblio2026!']);
    verifier_egal(403, $r->code, 'code pour un email pas verifie');
    $mail = dernier_mail_pour('fanja@univ.example');
    verifier($mail !== null && $mail['lien'] !== null, 'un mail avec un lien doit etre envoye');

    $chemin = parse_url($mail['lien'], PHP_URL_PATH);
    $page = $n->get($chemin);
    verifier_egal(200, $page->code, 'la page de verification doit s\'ouvrir');
    verifier_egal(0, (int) sql_valeur("SELECT email_verifie FROM utilisateurs WHERE email = 'fanja@univ.example'"), 'ouvrir le lien (GET) ne doit rien valider tout seul');

    $n->post($chemin);
    verifier_egal(1, (int) sql_valeur("SELECT email_verifie FROM utilisateurs WHERE email = 'fanja@univ.example'"), 'email verifie apres le bouton');
    verifier_egal(410, $n->get($chemin)->code, 'le lien ne marche qu\'une fois');
    $n->connecter('fanja@univ.example');
});

test('mot de passe oublie : meme reponse que le compte existe ou pas', function () {
    $a = (new Navigateur())->post('/mot-de-passe-oublie', ['email' => 'hery@univ.example']);
    $b = (new Navigateur())->post('/mot-de-passe-oublie', ['email' => 'inconnu@univ.example']);
    verifier_egal($a->code, $b->code, 'meme code');
    verifier_egal($a->redirigeVers(), $b->redirigeVers(), 'meme redirection');
    verifier(dernier_mail_pour('hery@univ.example') !== null, 'mail envoye au compte existant');
    verifier(dernier_mail_pour('inconnu@univ.example') === null, 'pas de mail pour une adresse inconnue');
});

test('mot de passe oublie : le lien permet de changer le mot de passe une seule fois', function () {
    $mail = dernier_mail_pour('hery@univ.example');
    $chemin = parse_url($mail['lien'], PHP_URL_PATH);
    $n = new Navigateur();
    verifier_egal(200, $n->get($chemin)->code, 'formulaire de nouveau mot de passe');

    $court = $n->post($chemin, ['mot_de_passe' => 'abc', 'confirmation' => 'abc']);
    verifier_egal(422, $court->code, 'mot de passe trop court refuse');
    verifier($court->contient('au moins 8 caracteres'), 'message sur le champ');

    $ok = $n->post($chemin, ['mot_de_passe' => 'NouveauMdp2026', 'confirmation' => 'NouveauMdp2026']);
    verifier_egal(303, $ok->code, 'changement accepte');
    verifier_egal(410, $n->get($chemin)->code, 'le lien ne doit plus marcher');

    $ancien = (new Navigateur())->post('/connexion', ['email' => 'hery@univ.example', 'mot_de_passe' => 'Biblio2026!']);
    verifier_egal(401, $ancien->code, 'l\'ancien mot de passe ne marche plus');
    (new Navigateur())->connecter('hery@univ.example', 'NouveauMdp2026');
});

test('un lien expire est refuse', function () {
    (new Navigateur())->post('/mot-de-passe-oublie', ['email' => 'lalaina@univ.example']);
    sql("UPDATE jetons SET expire_le = datetime('now', '-1 minute') WHERE type = 'reinitialisation'");
    $chemin = parse_url(dernier_mail_pour('lalaina@univ.example')['lien'], PHP_URL_PATH);
    verifier_egal(410, (new Navigateur())->get($chemin)->code, 'jeton expire');
});

test('un formulaire sans jeton csrf est refuse', function () {
    $r = (new Navigateur())->post('/connexion', ['email' => 'hery@univ.example', 'mot_de_passe' => 'x'], false);
    verifier_egal(403, $r->code, 'csrf manquant');
    verifier($r->contient('Formulaire expire'), 'message clair attendu');
});
