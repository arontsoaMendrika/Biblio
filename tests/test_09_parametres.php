<?php
// Besoin 9 (partie Mandresy) : preferences, langue, notifications, changement d'email

test('une seule page Parametres regroupe les reglages, le role n\'y est pas modifiable', function () {
    $n = new Navigateur();
    $n->connecter('hery@univ.example');
    $r = $n->get('/parametres');
    verifier_egal(200, $r->code, 'code');
    foreach (['Mon compte', 'Preferences', 'Notifications', 'Changer d\'adresse email', 'pas modifiable ici'] as $texte) {
        verifier($r->contient($texte), "section « $texte »");
    }
    verifier(!str_contains($r->corps, 'name="role"'), 'aucun champ role');
});

test('les preferences sont gardees en base et retrouvees dans une nouvelle session', function () {
    $n = new Navigateur();
    $n->connecter('hery@univ.example');
    $r = $n->post('/parametres/preferences', ['langue' => 'en', 'par_page' => '10']);
    verifier_egal(303, $r->code, 'enregistrement');

    $n2 = new Navigateur(); // une autre session, comme apres une reconnexion
    $n2->connecter('hery@univ.example');
    $page = $n2->get('/parametres');
    verifier(str_contains($page->corps, '<html lang="en">'), 'langue gardee');
    verifier($page->contient('Catalog') && $page->contient('My loans') && $page->contient('Log out'), 'menu en anglais');

    // le nombre de lignes par page sert aux listes (prets, journal, et le catalogue de Mendrika avec par_page())
    $g = new Navigateur();
    $g->connecter('gestion@biblio.example');
    $g->post('/parametres/preferences', ['langue' => 'fr', 'par_page' => '10']);
    $liste = $g->get('/emprunts', ['statut' => 'tous']);
    verifier_egal(11, substr_count($liste->corps, '<tr>'), '10 lignes par page (+ l\'entete)');
});

test('envoyer un role dans la requete des preferences est ignore', function () {
    $n = new Navigateur();
    $n->connecter('lalaina@univ.example');
    $n->post('/parametres/preferences', ['langue' => 'fr', 'par_page' => '20', 'role' => 'administrateur', 'id' => '1', 'email' => 'pirate@x.example']);
    verifier_egal('utilisateur', sql_valeur("SELECT role FROM utilisateurs WHERE email = 'lalaina@univ.example'"), 'role inchange');
    verifier_egal(0, (int) sql_valeur("SELECT COUNT(*) FROM utilisateurs WHERE email = 'pirate@x.example'"), 'email inchange');
    verifier_egal(403, $n->get('/journal')->code, 'toujours pas admin');
});

test('une valeur hors liste est refusee avec un message sur le champ', function () {
    $n = new Navigateur();
    $n->connecter('lalaina@univ.example');
    $r = $n->post('/parametres/preferences', ['langue' => 'xx', 'par_page' => '1000']);
    verifier_egal(422, $r->code, 'code');
    verifier($r->contient('Choisissez une langue de la liste.') && $r->contient('Choisissez 10, 20 ou 50'), 'messages');
});

test('notifications : on peut les couper et c\'est garde', function () {
    $n = new Navigateur();
    $n->connecter('lalaina@univ.example');
    $n->post('/parametres/notifications', ['notif_retard' => '1']); // rappel decoche
    $ligne = sql("SELECT notif_rappel, notif_retard FROM utilisateurs WHERE email = 'lalaina@univ.example'")[0];
    verifier_egal(['notif_rappel' => 0, 'notif_retard' => 1], array_map('intval', $ligne), 'en base');
    verifier(!str_contains($n->get('/parametres')->corps, 'id="notif_rappel" name="notif_rappel" value="1" checked'), 'case decochee a l\'affichage');
});

test('le script de rappels respecte les preferences', function () {
    // hery (rappel actif) et lalaina (rappel coupe) ont un livre a rendre dans 2 jours
    sql("INSERT INTO emprunts (adherent_id, livre_id, date_emprunt, date_retour_prevue) VALUES (1, 2, date('now', 'localtime'), date('now', 'localtime', '+2 days'))");
    sql("INSERT INTO emprunts (adherent_id, livre_id, date_emprunt, date_retour_prevue) VALUES (2, 2, date('now', 'localtime'), date('now', 'localtime', '+2 days'))");
    lancer_script('rappels.php');
    $rappelHery = dernier_mail_pour('hery@univ.example');
    verifier($rappelHery !== null && str_contains($rappelHery['sujet'], 'rappel'), 'rappel envoye a hery');
    $lalaina = array_filter(mails(), fn($m) => $m['a'] === 'lalaina@univ.example' && str_contains($m['sujet'], 'rappel'));
    verifier(count($lalaina) === 0, 'pas de rappel pour lalaina (coupe)');
});

test('changer d\'email demande le mot de passe actuel', function () {
    $n = new Navigateur();
    $n->connecter('hery@univ.example');
    $r = $n->post('/parametres/email', ['nouvel_email' => 'hery.nouveau@univ.example', 'mot_de_passe_actuel' => 'faux']);
    verifier_egal(422, $r->code, 'code');
    verifier($r->contient('Mot de passe incorrect.'), 'message');
    verifier(str_contains($r->corps, 'value="hery.nouveau@univ.example"'), 'saisie conservee');
    verifier(sql_valeur("SELECT email_en_attente FROM utilisateurs WHERE email = 'hery@univ.example'") === null, 'rien en attente');

    $pris = $n->post('/parametres/email', ['nouvel_email' => 'lalaina@univ.example', 'mot_de_passe_actuel' => 'Biblio2026!']);
    verifier($pris->contient('deja utilisee'), 'adresse deja prise');
});

test('la nouvelle adresse n\'est active qu\'apres verification', function () {
    $n = new Navigateur();
    $n->connecter('hery@univ.example');
    $r = $n->post('/parametres/email', ['nouvel_email' => 'Hery.Nouveau@univ.example', 'mot_de_passe_actuel' => 'Biblio2026!']);
    verifier_egal(303, $r->code, 'demande acceptee');
    verifier($n->get('/parametres')->contient('En attente de confirmation : hery.nouveau@univ.example'), 'affiche en attente');
    verifier(dernier_mail_pour('hery@univ.example') !== null, 'l\'ancienne adresse est prevenue');

    // avant de cliquer : le compte garde l'ancienne adresse (c'est elle qui sert a se connecter)
    verifier_egal('hery@univ.example', sql_valeur('SELECT email FROM utilisateurs WHERE adherent_id = 1'), 'ancienne adresse toujours active');
    verifier_egal(0, (int) sql_valeur("SELECT COUNT(*) FROM utilisateurs WHERE email = 'hery.nouveau@univ.example'"), 'nouvelle pas encore active');

    $lien = parse_url(dernier_mail_pour('hery.nouveau@univ.example')['lien'], PHP_URL_PATH);
    $n->get($lien);
    $n->post($lien);
    verifier_egal('hery.nouveau@univ.example', sql_valeur('SELECT email FROM utilisateurs WHERE adherent_id = 1'), 'email change');
    verifier(sql_valeur('SELECT email_en_attente FROM utilisateurs WHERE adherent_id = 1') === null, 'plus rien en attente');
    verifier_egal(0, (int) sql_valeur("SELECT COUNT(*) FROM utilisateurs WHERE email = 'hery@univ.example'"), 'ancienne adresse desactivee');
});
