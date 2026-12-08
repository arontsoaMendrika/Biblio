<?php
// Integration du code de Mendrika (squelette Flight, AdherentController) avec celui de Mandresy :
// meme layout, meme session, memes droits, meme base. On verifie que les pages adherents marchent toujours.

function bibliothecaire(): Navigateur
{
    $n = new Navigateur();
    $n->connecter('gestion@biblio.example');
    $n->get('/'); // consomme le message "connecte"
    return $n;
}

test('la liste des adherents de Mendrika s\'affiche dans le layout commun, avec sa pagination', function () {
    $r = bibliothecaire()->get('/adherents');
    verifier_egal(200, $r->code, 'code');
    verifier($r->contient('Adhérents (14)'), '14 adherents actifs (le 15e est desactive)');
    verifier($r->contient('Page 1 sur 2'), 'pagination de 10 par page');
    verifier(str_contains($r->corps, 'class="menu"') && $r->contient('Deconnexion'), 'menu et compte du layout commun');
    verifier(str_contains($r->corps, 'aria-current="page" class="actif">Adherents'), 'entree Adherents active dans le menu');
});

test('creer un adherent : validation serveur puis creation, avec le jeton csrf de Mendrika', function () {
    $n = bibliothecaire();
    $n->get('/adherents/nouveau');
    $avant = (int) sql_valeur('SELECT COUNT(*) FROM adherents');

    $r = $n->post('/adherents', ['nom' => '', 'prenom' => 'Test', 'email' => 'pas-un-email']);
    verifier_egal(422, $r->code, 'erreurs de saisie');
    verifier($r->contient('Le nom est obligatoire.'), 'erreur sous le champ nom');
    verifier_egal($avant, (int) sql_valeur('SELECT COUNT(*) FROM adherents'), 'rien cree');

    $r = $n->post('/adherents', ['nom' => 'Rasoanaivo', 'prenom' => 'Tojo', 'email' => 'tojo@univ.example', 'telephone' => '0340000099']);
    verifier_egal(303, $r->code, 'redirection apres creation');
    $fiche = $n->get($r->redirigeVers());
    verifier($fiche->contient('Adhérent créé avec succès.'), 'message de succes (partial message du layout commun)');
    verifier($fiche->contient('Tojo Rasoanaivo'), 'fiche du nouvel adherent');
    verifier_egal($avant + 1, (int) sql_valeur('SELECT COUNT(*) FROM adherents'), 'une ligne en plus');
});

test('modifier un adherent', function () {
    $n = bibliothecaire();
    $n->get('/adherents/4/modifier');
    $r = $n->post('/adherents/4/modifier', ['nom' => 'Rabe', 'prenom' => 'Tiana', 'email' => 'tiana@univ.example', 'telephone' => '0341111111']);
    verifier_egal(303, $r->code, 'redirection');
    verifier_egal('0341111111', sql_valeur('SELECT telephone FROM adherents WHERE id = 4'), 'telephone change');
});

test('un formulaire adherent sans jeton csrf est refuse', function () {
    $n = bibliothecaire();
    $r = $n->post('/adherents', ['nom' => 'X', 'prenom' => 'Y', 'email' => 'xy@univ.example'], false);
    verifier_egal(403, $r->code, 'refus');
    verifier_egal(0, (int) sql_valeur("SELECT COUNT(*) FROM adherents WHERE email = 'xy@univ.example'"), 'rien cree');
});

test('les pages adherents sont protegees par role', function () {
    $visiteur = (new Navigateur())->get('/adherents');
    verifier_egal(303, $visiteur->code, 'visiteur renvoye');
    verifier_egal('/connexion', $visiteur->redirigeVers(), 'vers la connexion');

    $e = new Navigateur();
    $e->connecter('hery@univ.example');
    foreach (['/adherents', '/adherents/1', '/adherents/nouveau', '/adherents/1/modifier'] as $page) {
        verifier_egal(403, $e->get($page)->code, "etudiant sur $page");
    }
    verifier_egal(403, $e->post('/adherents', ['nom' => 'X', 'prenom' => 'Y', 'email' => 'z@univ.example'])->code, 'etudiant qui poste');
});

test('la politique CSP de Mendrika laisse passer le script du layout (nonce)', function () {
    $r = bibliothecaire()->get('/adherents');
    $csp = (string) $r->entete('Content-Security-Policy');
    verifier(preg_match("/'nonce-([a-f0-9]+)'/", $csp, $m) === 1, 'entete CSP avec un nonce');
    verifier(str_contains($r->corps, 'nonce="' . $m[1] . '"'), 'le script app.js porte le meme nonce');
});
