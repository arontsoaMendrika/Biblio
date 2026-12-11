<?php
// Besoin 2 (Mandresy) : refus d'acces cote serveur et propriete des donnees

// toutes les pages protegees, avec le role minimum. A tenir a jour quand on ajoute une route !
$pagesProtegees = [
    '/mes-emprunts' => 'utilisateur',
    '/emprunts/1' => 'gestionnaire', // detail d'un pret (page de Mendrika)
    '/parametres' => 'utilisateur',
    '/emprunts' => 'gestionnaire',
    '/tableau-de-bord' => 'gestionnaire',
    '/adherents' => 'gestionnaire', // pages de Mendrika
    '/journal' => 'administrateur',
];
$comptes = [
    'utilisateur' => 'lalaina@univ.example',
    'gestionnaire' => 'gestion@biblio.example',
    'administrateur' => 'admin@biblio.example',
];
$niveaux = ['utilisateur' => 1, 'gestionnaire' => 2, 'administrateur' => 3];

test('un visiteur est renvoye vers la connexion sur toutes les pages protegees', function () use ($pagesProtegees) {
    foreach (array_keys($pagesProtegees) as $page) {
        $r = (new Navigateur())->get($page);
        verifier_egal(303, $r->code, "visiteur sur $page");
        verifier_egal('/connexion', $r->redirigeVers(), "redirection depuis $page");
    }
});

test('la page demandee est gardee pour y revenir apres la connexion', function () {
    $n = new Navigateur();
    $n->get('/mes-emprunts', ['onglet' => 'rendus']);
    verifier(str_contains($n->session(), 'apres_connexion|s:27:"/mes-emprunts?onglet=rendus"'), 'adresse gardee dans la session');
});

en_attente('apres connexion on revient sur la page demandee', 'la redirection est faite par POST /connexion (Mendrika)');

test('chaque role recoit 403 sur les pages au dessus de son niveau', function () use ($pagesProtegees, $comptes, $niveaux) {
    foreach ($comptes as $role => $email) {
        $n = new Navigateur();
        $n->connecter($email);
        foreach ($pagesProtegees as $page => $roleMini) {
            $attendu = $niveaux[$role] >= $niveaux[$roleMini] ? 200 : 403;
            verifier_egal($attendu, $n->get($page)->code, "$role sur $page");
        }
    }
});

test('un etudiant ne peut pas gerer les prets (refus 403)', function () {
    $n = new Navigateur();
    $n->connecter('hery@univ.example');
    $r = $n->get('/emprunts');
    verifier_egal(403, $r->code, 'liste des prets');
    verifier($r->contient('Acces refuse'), 'page de refus lisible');
});

test('un etudiant qui change l\'id d\'un pret dans l\'adresse ne voit rien', function () {
    $n = new Navigateur();
    $n->connecter('hery@univ.example');
    // pret 1 = hery, pret 2 = lalaina. Le detail est une page du bibliothecaire (Mendrika),
    // l'etudiant suit ses prets dans "Mes emprunts"
    verifier_egal(403, $n->get('/emprunts/1')->code, 'meme son propre pret : page du bibliothecaire');
    $autre = $n->get('/emprunts/2');
    verifier_egal(403, $autre->code, 'pret d\'un autre etudiant');
    verifier(!$autre->contient('Rasoa') && !$autre->contient('Presque-songes'), 'aucune info du pret d\'un autre');
});

test('"Mes emprunts" ne liste que les prets de l\'etudiant connecte', function () {
    $n = new Navigateur();
    $n->connecter('hery@univ.example');
    $r = $n->get('/mes-emprunts');
    verifier($r->contient("L'Étranger"), 'son livre en cours');
    verifier(!$r->contient('Presque-songes'), 'pas le livre emprunte par lalaina');
});

test('un bibliothecaire voit le detail de n\'importe quel pret', function () {
    $n = new Navigateur();
    $n->connecter('gestion@biblio.example');
    $r = $n->get('/emprunts/2');
    verifier_egal(200, $r->code, 'detail pret');
    verifier($r->contient('Rasoa'), 'le nom de l\'adherent est visible pour le bibliothecaire');
});

test('le role envoye par le client est ignore', function () {
    $n = new Navigateur();
    $n->connecter('hery@univ.example');
    verifier_egal(403, $n->get('/journal?role=administrateur')->code, 'un role dans l\'adresse ne donne aucun droit');
    verifier_egal(403, $n->post('/emprunts', ['role' => 'gestionnaire', 'livre' => '2', 'carte' => 'C0001'])->code, 'ni dans un formulaire');
});
