<?php
// Niveau 3, partie 2, etape 5 : droits verifies sur CHAQUE route, les nouvelles comprises
// (corbeille, journal, preferences). C'est la case « Droits verifies sur chaque route » du
// suivi d'avancement, transformee en test : une case cochee a la main se perime au premier
// ajout de route, un test non.
//
// Le tableau ci-dessous est la liste complete des routes du projet avec le role minimum
// attendu. Si quelqu'un ajoute une route et oublie son controle de droits, le dernier test
// du fichier le signale (il compare la liste au code).
//
// Ce qu'on verifie :
// - un visiteur sur une route protegee est renvoye vers /connexion (303), pas un 403 :
//   il n'a pas « pas le droit », il n'est juste pas encore connecte ;
// - un compte connecte avec un role trop bas recoit un 403 ;
// - pour les GET, le role minimum ouvre bien la page (200).
// Les POST ne sont joues QUE sur leurs cas de refus : jouer le cas autorise ferait l'action
// pour de vrai (supprimer, preter...), et ces chemins la sont deja testes dans les fichiers
// de leur fonction (test_06, test_07, test_12, test_14).

const ROUTES_DU_PROJET = [
    // [methode, adresse, role minimum ('visiteur' = public)]
    ['GET',  '/',                            'visiteur'],
    ['GET',  '/livres',                      'visiteur'],
    ['GET',  '/livres/3',                    'visiteur'],
    ['GET',  '/connexion',                   'visiteur'],
    ['POST', '/connexion',                   'visiteur'],
    ['GET',  '/mot-de-passe-oublie',         'visiteur'],
    ['POST', '/mot-de-passe-oublie',         'visiteur'],
    // les 4 routes a jeton sont publiques expres : celui qui a oublie son mot de passe ne
    // peut pas etre connecte, et celui qui confirme son email ne l'est pas forcement non
    // plus. Le controle, c'est le jeton lui meme (usage unique + expiration, partie 1).
    ['GET',  '/reinitialiser/00',            'visiteur'],
    ['POST', '/reinitialiser/00',            'visiteur'],
    ['GET',  '/verifier-email/00',           'visiteur'],
    ['POST', '/verifier-email/00',           'visiteur'],
    ['GET',  '/ping',                        'visiteur'],
    ['POST', '/deconnexion',                 'visiteur'],

    ['GET',  '/mes-emprunts',                'utilisateur'],
    ['GET',  '/parametres',                  'utilisateur'],
    ['POST', '/parametres/preferences',      'utilisateur'],
    ['POST', '/parametres/notifications',    'utilisateur'],
    ['POST', '/parametres/email',            'utilisateur'],

    ['GET',  '/emprunts',                    'gestionnaire'],
    ['GET',  '/emprunts/nouveau',            'gestionnaire'],
    ['GET',  '/emprunts/1',                  'gestionnaire'],
    ['POST', '/emprunts',                    'gestionnaire'],
    ['POST', '/emprunts/1/retour',           'gestionnaire'],
    ['GET',  '/adherents',                   'gestionnaire'],
    ['GET',  '/adherents/1',                 'gestionnaire'],
    ['GET',  '/adherents/nouveau',           'gestionnaire'],
    ['POST', '/adherents',                   'gestionnaire'],
    ['GET',  '/adherents/1/modifier',        'gestionnaire'],
    ['POST', '/adherents/1/modifier',        'gestionnaire'],
    ['GET',  '/tableau-de-bord',             'gestionnaire'],
    ['GET',  '/corbeille',                   'gestionnaire'],
    ['POST', '/corbeille/livre/26/restaurer', 'gestionnaire'],

    ['GET',  '/journal',                     'administrateur'],
    ['GET',  '/livres/21/supprimer',         'administrateur'],
    ['POST', '/livres/21/supprimer',         'administrateur'],
    ['GET',  '/adherents/11/supprimer',      'administrateur'],
    ['POST', '/adherents/11/supprimer',      'administrateur'],
    ['GET',  '/corbeille/livre/26/supprimer', 'administrateur'],
    ['POST', '/corbeille/livre/26/supprimer', 'administrateur'],
];

const COMPTES_PAR_ROLE = [
    'utilisateur' => 'hery@univ.example',
    'gestionnaire' => 'gestion@biblio.example',
    'administrateur' => 'admin@biblio.example',
];
const ORDRE_ROLES = ['visiteur' => 0, 'utilisateur' => 1, 'gestionnaire' => 2, 'administrateur' => 3];

function navigateur_role(string $role): Navigateur
{
    $n = new Navigateur();
    if ($role !== 'visiteur') {
        $n->connecter(COMPTES_PAR_ROLE[$role]);
    }
    return $n;
}

test('un visiteur est renvoye vers la connexion sur toutes les routes protegees', function () {
    foreach (ROUTES_DU_PROJET as [$methode, $adresse, $roleMini]) {
        if ($roleMini === 'visiteur') {
            continue;
        }
        $n = navigateur_role('visiteur');
        $r = $methode === 'GET' ? $n->get($adresse) : $n->post($adresse);
        verifier_egal(303, $r->code, "$methode $adresse : renvoi vers la connexion");
        verifier_egal('/connexion', $r->redirigeVers(), "$methode $adresse : vers /connexion");
    }
});

test('un compte avec un role trop bas recoit un 403 sur chaque route', function () {
    $verifiees = 0;
    foreach (ROUTES_DU_PROJET as [$methode, $adresse, $roleMini]) {
        foreach (COMPTES_PAR_ROLE as $role => $email) {
            if (ORDRE_ROLES[$role] >= ORDRE_ROLES[$roleMini]) {
                continue; // ce compte a le droit : teste plus bas / dans son propre fichier
            }
            $n = navigateur_role($role);
            $r = $methode === 'GET' ? $n->get($adresse) : $n->post($adresse);
            verifier_egal(403, $r->code, "$methode $adresse interdit a « $role »");
            $verifiees++;
        }
    }
    verifier($verifiees >= 28, "assez de combinaisons verifiees ($verifiees)");
});

test('les pages publiques s\'ouvrent sans compte', function () {
    $n = navigateur_role('visiteur');
    foreach ([['/', 303], ['/livres', 200], ['/livres/3', 200], ['/connexion', 200], ['/mot-de-passe-oublie', 200], ['/ping', 204]] as [$adresse, $attendu]) {
        verifier_egal($attendu, $n->get($adresse)->code, "GET $adresse sans compte");
    }
});

test('le role minimum ouvre bien la page (GET)', function () {
    foreach (ROUTES_DU_PROJET as [$methode, $adresse, $roleMini]) {
        if ($methode !== 'GET' || $roleMini === 'visiteur') {
            continue;
        }
        $r = navigateur_role($roleMini)->get($adresse);
        verifier(in_array($r->code, [200, 303], true), "GET $adresse ouvert au role « $roleMini » (code {$r->code})");
    }
});

test('les droits sont verifies cote serveur, pas seulement en cachant le bouton', function () {
    // le gestionnaire ne voit pas les boutons admin...
    $g = navigateur_role('gestionnaire');
    $fiche = $g->get('/livres/3');
    verifier(!str_contains($fiche->corps, '/livres/3/supprimer'), 'pas de bouton Supprimer sur la fiche livre');
    verifier(!str_contains($g->get('/corbeille')->corps, '/supprimer'), 'pas de bouton Vider dans la corbeille');
    // ... et s'il tape l'adresse a la main c'est quand meme refuse
    verifier_egal(403, $g->get('/livres/3/supprimer')->code, 'adresse tapee a la main : refusee');
    verifier_egal(403, $g->get('/journal')->code, 'journal refuse au gestionnaire');
});

test('chaque route du code est dans la liste de ce fichier', function () {
    // on relit les routes dans le code et on verifie qu'aucune n'a ete ajoutee sans
    // passer par ce test (sinon une route pourrait arriver sans controle de droits)
    $racine = dirname(__DIR__);
    $code = '';
    foreach (glob("$racine/app/routes/*.php") as $f) {
        $code .= file_get_contents($f);
    }
    $code .= file_get_contents("$racine/app/config/routes.php");

    preg_match_all("#Flight::route\('(GET|POST) ([^']+)'#", $code, $m1);
    preg_match_all("#\\\$router->(get|post)\('([^']+)'#", $code, $m2);
    $duCode = [];
    foreach ([[$m1[1], $m1[2]], [$m2[1], $m2[2]]] as [$methodes, $adresses]) {
        foreach ($methodes as $i => $methode) {
            // on enleve les parametres (@id:[0-9]+ -> @) pour comparer les formes
            $duCode[] = strtoupper($methode) . ' ' . preg_replace('#@[a-z]+(:\[[^\]]+\]\+?)?#', '@', $adresses[$i]);
        }
    }
    $listees = [];
    foreach (ROUTES_DU_PROJET as [$methode, $adresse]) {
        $listees[] = $methode . ' ' . preg_replace('#/(?:[0-9]+|00|livre|adherent)(?=/|$)#', '/@', rtrim($adresse, '/'));
    }
    $oubliees = [];
    foreach (array_unique($duCode) as $route) {
        $normalisee = preg_replace('#/@/@#', '/@', $route);
        if (!in_array($normalisee, $listees, true) && !in_array($route, $listees, true)
            && !in_array(rtrim($route, '/'), $listees, true)) {
            $oubliees[] = $route;
        }
    }
    verifier($oubliees === [], 'routes du code absentes de ROUTES_DU_PROJET : ' . implode(', ', $oubliees));
});
