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

    // le nombre de lignes par page est donne par par_page() aux listes (journal, et celles de Mendrika si elles s'en servent)
    $id = (int) sql_valeur("SELECT id FROM utilisateurs WHERE email = 'hery@univ.example'");
    verifier_egal('10', trim(executer_app('$_SESSION = ["utilisateur_id" => ' . $id . ']; echo par_page();')), 'par_page() relit la preference en base');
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
    // depuis le niveau 3 partie 2 les preferences sont dans leur propre table
    $ligne = sql("SELECT p.notif_rappel, p.notif_retard
                  FROM preferences_utilisateur p JOIN utilisateurs u ON u.id = p.utilisateur_id
                  WHERE u.email = 'lalaina@univ.example'")[0];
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

// ---- table des preferences (niveau 3, partie 2, etape 3) ----

test('les preferences sont dans leur propre table, pas sur la table des comptes', function () {
    $colonnes = array_column(sql("PRAGMA table_info(utilisateurs)"), 'name');
    foreach (['langue', 'par_page', 'notif_rappel', 'notif_retard'] as $c) {
        verifier(!in_array($c, $colonnes, true), "« $c » n'est plus une colonne de utilisateurs");
    }
    $prefs = array_column(sql("PRAGMA table_info(preferences_utilisateur)"), 'name');
    foreach (['utilisateur_id', 'langue', 'par_page', 'notif_rappel', 'notif_retard'] as $c) {
        verifier(in_array($c, $prefs, true), "preferences_utilisateur a « $c »");
    }
    // une seule ligne par compte (utilisateur_id est la cle primaire)
    // pas hery : un test plus haut dans ce fichier lui change son adresse email
    $n = new Navigateur();
    $n->connecter('gestion@biblio.example');
    $n->post('/parametres/preferences', ['langue' => 'en', 'par_page' => '50']);
    $n->post('/parametres/preferences', ['langue' => 'fr', 'par_page' => '10']);
    $id = (int) sql_valeur("SELECT id FROM utilisateurs WHERE email = 'gestion@biblio.example'");
    verifier_egal(1, (int) sql_valeur('SELECT COUNT(*) FROM preferences_utilisateur WHERE utilisateur_id = ?', [$id]), 'une seule ligne apres deux enregistrements');
    verifier_egal('10', (string) sql_valeur('SELECT par_page FROM preferences_utilisateur WHERE utilisateur_id = ?', [$id]), 'c\'est le dernier choix qui reste');
});

test('un compte sans ligne de preferences marche avec les valeurs par defaut', function () {
    $id = (int) sql_valeur("SELECT id FROM utilisateurs WHERE email = 'fanja@univ.example'");
    sql('DELETE FROM preferences_utilisateur WHERE utilisateur_id = ?', [$id]);
    $n = new Navigateur();
    $n->connecter('fanja@univ.example');
    $page = $n->get('/parametres');
    verifier_egal(200, $page->code, 'la page s\'ouvre quand meme');
    verifier(str_contains($page->corps, '<html lang="fr">'), 'langue par defaut fr');
    verifier_egal('20', trim(executer_app('$_SESSION = ["utilisateur_id" => ' . $id . ']; echo par_page();')), 'par_page par defaut 20');
    // et le premier enregistrement cree la ligne
    $n->post('/parametres/preferences', ['langue' => 'en', 'par_page' => '50']);
    verifier_egal(1, (int) sql_valeur('SELECT COUNT(*) FROM preferences_utilisateur WHERE utilisateur_id = ?', [$id]), 'la ligne est creee a l\'enregistrement');
});

test('la preference suit le compte et pas le navigateur', function () {
    $n1 = new Navigateur();
    $n1->connecter('lalaina@univ.example');
    $n1->post('/parametres/preferences', ['langue' => 'en', 'par_page' => '50']);
    // un autre "navigateur" (autres cookies, autre session) sur le meme compte
    $n2 = new Navigateur();
    $n2->connecter('lalaina@univ.example');
    verifier(str_contains($n2->get('/parametres')->corps, '<html lang="en">'), 'la langue est retrouvee ailleurs');
    verifier($n2->get('/livres')->contient('Settings'), 'le menu est en anglais dans l\'autre navigateur');
    // et un autre compte sur le meme navigateur garde SES preferences
    $n2->connecter('gestion@biblio.example');
    verifier(str_contains($n2->get('/parametres')->corps, '<html lang="fr">'), 'l\'autre compte reste en francais');
});

test('les libelles principaux existent en francais et en anglais', function () {
    $n = new Navigateur();
    $n->connecter('gestion@biblio.example');

    $n->post('/parametres/preferences', ['langue' => 'fr', 'par_page' => '20']);
    $fr = [$n->get('/livres'), $n->get('/tableau-de-bord'), $n->get('/corbeille'), $n->get('/parametres')];
    verifier($fr[0]->contient('Titre, auteur ou ISBN'), 'catalogue en francais');
    verifier($fr[1]->contient('Tableau de bord') && $fr[1]->contient('Raccourcis'), 'tableau de bord en francais');
    verifier($fr[2]->contient('Corbeille') && $fr[2]->contient('Supprime le'), 'corbeille en francais');
    verifier($fr[3]->contient('Langue du menu'), 'parametres en francais');

    $n->post('/parametres/preferences', ['langue' => 'en', 'par_page' => '20']);
    $en = [$n->get('/livres'), $n->get('/tableau-de-bord'), $n->get('/corbeille'), $n->get('/parametres')];
    verifier(str_contains($en[0]->corps, '<html lang="en">'), 'attribut lang de la page');
    verifier($en[0]->contient('Title, author or ISBN') && $en[0]->contient('Search'), 'catalogue en anglais');
    verifier($en[1]->contient('Dashboard') && $en[1]->contient('Shortcuts'), 'tableau de bord en anglais');
    verifier($en[2]->contient('Trash') && $en[2]->contient('Deleted on') && $en[2]->contient('Restore'), 'corbeille en anglais');
    verifier($en[3]->contient('Interface language') && $en[3]->contient('Save'), 'parametres en anglais');
    $n->post('/parametres/preferences', ['langue' => 'fr', 'par_page' => '20']);
});

test('un texte pas traduit retombe sur le francais au lieu d\'afficher une cle', function () {
    // « Caligula » n'est dans aucun fichier de langue : t() doit rendre le texte tel quel
    verifier_egal('Caligula', trim(executer_app('$_SESSION["langue"] = "en"; echo t("Caligula");')), 'texte inconnu rendu tel quel');
    verifier_egal('Trash', trim(executer_app('$_SESSION["langue"] = "en"; echo t("Corbeille");')), 'texte connu traduit');
    verifier_egal('Corbeille', trim(executer_app('$_SESSION["langue"] = "zz"; echo t("Corbeille");')), 'langue inconnue -> francais');
});
