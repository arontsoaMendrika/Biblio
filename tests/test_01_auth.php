<?php
// Besoin 1 (partie Mandresy) : limite de tentatives, mot de passe oublie, verification d'email.
// La connexion / deconnexion est a Mendrika : la limite de tentatives est testee en appelant
// directement les fonctions que sa page devra appeler (voir le haut de app/routes/auth.php).

test('limite de tentatives : 4 echecs passent, le 5e bloque le compte depuis cette ip seulement', function () {
    $sortie = executer_app('
        effacer_echecs("lalaina@univ.example");
        for ($i = 0; $i < 4; $i++) { noter_echec("lalaina@univ.example", "10.0.0.7"); }
        echo minutes_blocage("lalaina@univ.example", "10.0.0.7"), "|";
        noter_echec("lalaina@univ.example", "10.0.0.7");
        echo minutes_blocage("lalaina@univ.example", "10.0.0.7"), "|";
        echo minutes_blocage("hery@univ.example", "10.0.0.7"), "|";
        echo minutes_blocage("lalaina@univ.example", "10.0.0.8");
    ');
    [$apres4, $apres5, $autreCompte, $autreIp] = array_map('intval', explode('|', trim($sortie)));
    verifier_egal(0, $apres4, 'pas bloque apres 4 echecs');
    verifier($apres5 >= 14 && $apres5 <= 15, "bloque environ 15 minutes apres 5 echecs (obtenu $apres5)");
    // pas de blocage de tout le monde : sinon n'importe qui pourrait bloquer le compte d'un autre
    verifier_egal(0, $autreCompte, 'un autre compte depuis la meme ip');
    verifier_egal(0, $autreIp, 'le meme compte depuis une autre ip');
});

test('limite de tentatives : 20 echecs depuis une ip la bloquent pour tous les emails', function () {
    $sortie = executer_app('
        for ($i = 0; $i < 20; $i++) { noter_echec("faux$i@univ.example", "10.0.0.9"); }
        echo minutes_blocage("hery@univ.example", "10.0.0.9");
    ');
    verifier((int) trim($sortie) > 0, 'ip bloquee');
});

test('le blocage s\'arrete apres 15 minutes, et un succes efface les echecs', function () {
    sql("UPDATE tentatives_connexion SET tente_le = datetime('now', '-16 minutes')");
    verifier_egal('0', trim(executer_app('echo minutes_blocage("lalaina@univ.example", "10.0.0.7");')), 'plus bloque apres 16 minutes');

    $sortie = executer_app('
        for ($i = 0; $i < 5; $i++) { noter_echec("hery@univ.example", "10.0.0.7"); }
        effacer_echecs("hery@univ.example", "10.0.0.7");
        echo minutes_blocage("hery@univ.example", "10.0.0.7");
    ');
    verifier_egal('0', trim($sortie), 'effacer_echecs (appele apres une connexion reussie) debloque');
});

en_attente('la page de connexion refuse avec le code 429 et un message apres 5 echecs', 'POST /connexion est a Mendrika');

test('aucun mot de passe lisible dans la base', function () {
    foreach (sql('SELECT email, mot_de_passe FROM utilisateurs') as $u) {
        verifier(str_starts_with($u['mot_de_passe'], '$2y$'), "{$u['email']} : le mot de passe doit etre un hash bcrypt");
        verifier($u['mot_de_passe'] !== 'Biblio2026!', "{$u['email']} : mot de passe en clair !");
    }
    verifier_egal(0, (int) sql_valeur("SELECT COUNT(*) FROM jetons WHERE length(hash_jeton) <> 64"), 'les jetons doivent etre haches');
});

test('verification de l\'email : le lien du mail confirme l\'adresse, une seule fois', function () {
    // c'est ce que la connexion (Mendrika) appelle pour un compte pas verifie, et l'inscription aussi
    executer_app('envoyer_verification_email(une_ligne("SELECT id, email FROM utilisateurs WHERE email = :e", ["e" => "fanja@univ.example"]));');
    $mail = dernier_mail_pour('fanja@univ.example');
    verifier($mail !== null && $mail['lien'] !== null, 'un mail avec un lien doit etre envoye');

    $n = new Navigateur();
    $chemin = parse_url($mail['lien'], PHP_URL_PATH);
    $page = $n->get($chemin);
    verifier_egal(200, $page->code, 'la page de verification doit s\'ouvrir');
    verifier_egal(0, (int) sql_valeur("SELECT email_verifie FROM utilisateurs WHERE email = 'fanja@univ.example'"), 'ouvrir le lien (GET) ne doit rien valider tout seul');

    $n->post($chemin);
    verifier_egal(1, (int) sql_valeur("SELECT email_verifie FROM utilisateurs WHERE email = 'fanja@univ.example'"), 'email verifie apres le bouton');
    verifier_egal(410, $n->get($chemin)->code, 'le lien ne marche qu\'une fois');
});

en_attente('la connexion d\'un compte pas verifie est refusee et renvoie un lien', 'POST /connexion est a Mendrika');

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

    $hash = sql_valeur("SELECT mot_de_passe FROM utilisateurs WHERE email = 'hery@univ.example'");
    verifier(password_verify('NouveauMdp2026', $hash), 'le nouveau mot de passe est enregistre (hache)');
    verifier(!password_verify('Biblio2026!', $hash), 'l\'ancien mot de passe ne marche plus');
});

test('un lien expire est refuse', function () {
    (new Navigateur())->post('/mot-de-passe-oublie', ['email' => 'lalaina@univ.example']);
    sql("UPDATE jetons SET expire_le = datetime('now', '-1 minute') WHERE type = 'reinitialisation'");
    $chemin = parse_url(dernier_mail_pour('lalaina@univ.example')['lien'], PHP_URL_PATH);
    verifier_egal(410, (new Navigateur())->get($chemin)->code, 'jeton expire');
});

test('un formulaire sans jeton csrf est refuse', function () {
    $r = (new Navigateur())->post('/mot-de-passe-oublie', ['email' => 'hery@univ.example'], false);
    verifier_egal(403, $r->code, 'csrf manquant');
    verifier($r->contient('Formulaire expire'), 'message clair attendu');
});
