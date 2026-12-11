<?php
// Niveau 3, partie 2, etape 4 : perte de connexion.
// Ce qui se teste cote serveur : /ping, les zones dans la page, et surtout l'anti doublon.
// Ce qui ne se teste pas ici (il faudrait un vrai navigateur) : la coupure reseau pendant
// l'envoi. On l'a essaye a la main avec l'onglet Reseau du navigateur en mode « Hors ligne »,
// c'est note dans Avancement_binome_niveau3_partie2.md (etape 4).

function navigateur_gestion(): Navigateur
{
    $n = new Navigateur();
    $n->connecter('gestion@biblio.example');
    return $n;
}

test('/ping repond 204 sans rien, et sans toucher a la session', function () {
    $r = (new Navigateur())->get('/ping');
    verifier_egal(204, $r->code, 'code');
    verifier_egal('', $r->corps, 'aucun contenu');
    verifier_egal('no-store', $r->entete('cache-control'), 'pas de cache, sinon la reponse vient du navigateur');
});

test('les formulaires qui creent une ligne ont la cle d\'envoi et gardent la saisie', function () {
    $n = navigateur_gestion();
    foreach (['/emprunts/nouveau', '/adherents/nouveau'] as $page) {
        $r = $n->get($page);
        verifier(str_contains($r->corps, 'data-garde-saisie'), "$page : la page ne bouge pas si ca coupe");
        verifier((bool) preg_match('/name="_envoi" value="[a-f0-9]{32}"/', $r->corps), "$page : cle d'envoi tiree au hasard");
    }
    // deux ouvertures du formulaire = deux cles differentes
    preg_match('/name="_envoi" value="([a-f0-9]{32})"/', $n->get('/emprunts/nouveau')->corps, $a);
    preg_match('/name="_envoi" value="([a-f0-9]{32})"/', $n->get('/emprunts/nouveau')->corps, $b);
    verifier($a[1] !== $b[1], 'une cle par ouverture du formulaire');
});

test('reessayer le meme envoi ne cree pas un 2e pret', function () {
    $n = navigateur_gestion();
    $avant = (int) sql_valeur('SELECT COUNT(*) FROM emprunts');
    $cle = str_repeat('a1b2c3d4', 4); // 32 caracteres hexa, comme celles de champ_envoi()
    $donnees = ['carte' => 'C0004', 'livre' => '18', 'date_retour_prevue' => date('Y-m-d', strtotime('+10 days')), '_envoi' => $cle];

    $premier = $n->post('/emprunts', $donnees);
    verifier_egal(303, $premier->code, 'le pret est enregistre');
    verifier_egal($avant + 1, (int) sql_valeur('SELECT COUNT(*) FROM emprunts'), 'un pret en plus');
    $ou = $premier->redirigeVers();

    // l'utilisateur n'a pas vu la reponse (reseau coupe) et reessaie : meme formulaire,
    // donc meme cle _envoi, et un jeton csrf deja consomme par le premier envoi
    $second = $n->post('/emprunts', $donnees);
    verifier_egal(303, $second->code, 'le nouvel essai est accepte, pas un 403');
    verifier_egal($ou, $second->redirigeVers(), 'il est renvoye au meme endroit que la premiere fois');
    verifier_egal($avant + 1, (int) sql_valeur('SELECT COUNT(*) FROM emprunts'), 'toujours un seul pret');
    verifier($n->get($ou)->contient("C'etait deja enregistre"), 'on lui explique ce qui s\'est passe');

    // la cle est bien gardee en base, avec l'adresse de renvoi
    verifier_egal(1, (int) sql_valeur('SELECT COUNT(*) FROM envois_formulaire WHERE cle = ?', [$cle]), 'une ligne dans envois_formulaire');
    verifier_egal($ou, sql_valeur('SELECT redirection FROM envois_formulaire WHERE cle = ?', [$cle]), 'adresse de renvoi gardee');
});

test('reessayer le meme envoi ne cree pas un 2e adherent', function () {
    $n = navigateur_gestion();
    $cle = str_repeat('9f8e7d6c', 4);
    $donnees = ['nom' => 'Rakotoarisoa', 'prenom' => 'Soa', 'email' => 'soa.test@univ.example', 'telephone' => '0340000099', '_envoi' => $cle];

    $premier = $n->post('/adherents', $donnees);
    verifier_egal(303, $premier->code, 'cree');
    verifier_egal(1, (int) sql_valeur("SELECT COUNT(*) FROM adherents WHERE email = 'soa.test@univ.example'"), 'un adherent');

    $n->post('/adherents', $donnees);
    verifier_egal(1, (int) sql_valeur("SELECT COUNT(*) FROM adherents WHERE email = 'soa.test@univ.example'"), 'toujours un seul adherent');
});

test('deux envois differents passent tous les deux', function () {
    $n = navigateur_gestion();
    $avant = (int) sql_valeur('SELECT COUNT(*) FROM emprunts');
    $date = date('Y-m-d', strtotime('+10 days'));
    // deux livres differents, deux cles differentes : ce sont deux vrais prets
    $n->post('/emprunts', ['carte' => 'C0005', 'livre' => '22', 'date_retour_prevue' => $date, '_envoi' => str_repeat('11112222', 4)]);
    $n->get('/emprunts/nouveau'); // pour reprendre un jeton csrf frais
    $n->post('/emprunts', ['carte' => 'C0005', 'livre' => '23', 'date_retour_prevue' => $date, '_envoi' => str_repeat('33334444', 4)]);
    verifier_egal($avant + 2, (int) sql_valeur('SELECT COUNT(*) FROM emprunts'), 'les deux prets sont la');
});

test('une cle qui ne vient pas de nous est traitee comme un envoi normal', function () {
    $n = navigateur_gestion();
    $avant = (int) sql_valeur('SELECT COUNT(*) FROM emprunts');
    // pas 32 caracteres hexa : on ne la garde pas et on ne bloque rien avec
    $n->post('/emprunts', ['carte' => 'C0006', 'livre' => '24', 'date_retour_prevue' => date('Y-m-d', strtotime('+10 days')), '_envoi' => "' OR 1=1 --"]);
    verifier_egal($avant + 1, (int) sql_valeur('SELECT COUNT(*) FROM emprunts'), 'le pret est enregistre quand meme');
    verifier_egal(0, (int) sql_valeur('SELECT COUNT(*) FROM envois_formulaire WHERE cle LIKE ?', ['%OR 1=1%']), 'rien de bizarre en base');
});

test('un envoi vieux de plus de 24 h est oublie', function () {
    $cle = str_repeat('deadbeef', 4);
    sql("INSERT INTO envois_formulaire (cle, action, redirection, fait_le) VALUES (?, 'POST /emprunts', '/emprunts/1', datetime('now', 'localtime', '-30 hours'))", [$cle]);
    verifier_egal('', trim(executer_app('echo (string) envoi_deja_traite(' . var_export($cle, true) . ');')), 'la vieille cle ne bloque plus');
});

test('la page dit quoi faire quand la connexion est coupee', function () {
    $r = navigateur_gestion()->get('/emprunts/nouveau');
    verifier($r->contient('Vous etes hors ligne'), 'message hors ligne');
    verifier($r->contient('reste a l\'ecran') || $r->contient('est garde'), 'on dit que la saisie est gardee');
    verifier(str_contains($r->corps, 'data-reessayer'), 'bouton Reessayer');
    verifier(str_contains($r->corps, 'data-ping="/ping"'), 'adresse interrogee pour savoir si le serveur repond');
    // les messages du js aussi : ils doivent parler de la saisie gardee et du nouvel essai
    $js = file_get_contents(dirname(__DIR__) . '/public/js/app.js');
    verifier(str_contains($js, 'est toujours a l\'ecran'), 'le message d\'echec rassure sur la saisie');
    verifier(str_contains($js, 'ne sera pas enregistre deux fois'), 'le message d\'echec dit qu\'un nouvel essai est sans risque');
});
