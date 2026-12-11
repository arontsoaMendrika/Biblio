<?php
// Niveau 3, partie 2, etape 2 : alertes du tableau de bord.
// Fichier a part expres : test_08 charge le gros jeu (1000 livres) pour mesurer le temps
// de la page, et apres ca les chiffres du seed ne veulent plus rien dire. run.php remet
// la base a zero avant chaque fichier, donc ici on peut compter sur le seed.

test('les deux alertes disent la meme chose en texte et en pictogramme, pas en couleur', function () {
    $n = new Navigateur();
    $n->connecter('gestion@biblio.example');
    $r = $n->get('/tableau-de-bord');

    // le mot "Alerte" et le nombre sont ecrits : ca reste lisible en noir et blanc
    verifier($r->contient('Alerte : 3 pret(s) en retard'), 'alerte retards en texte');
    verifier($r->contient('ouvrage(s) en stock bas'), 'alerte stock bas en texte');
    verifier(str_contains($r->corps, 'class="picto"'), 'pictogramme present');
    verifier(str_contains($r->corps, 'aria-hidden="true"'), 'le pictogramme est cache aux lecteurs d\'ecran (le texte suffit)');
    // la regle de calcul est ecrite sur la page, pas seulement dans le code
    verifier($r->contient('la date de retour prevue est passee'), 'regle du retard affichee');
    verifier($r->contient('seuil d\'alerte'), 'regle du stock bas affichee');
});

test('le nombre de chaque alerte est exactement celui de la liste qu\'elle ouvre', function () {
    $n = new Navigateur();
    $n->connecter('gestion@biblio.example');
    $r = $n->get('/tableau-de-bord');

    // retards : l'alerte et l'onglet "En retard" de la liste des prets
    verifier(preg_match('/Alerte : (\d+) pret\(s\) en retard/', $r->texte(), $m) === 1, 'nombre de retards lu sur l\'alerte');
    $retards = (int) $m[1];
    verifier($n->get('/emprunts', ['statut' => 'retard'])->contient("En retard ($retards)"), "la liste des prets en retard annonce aussi $retards");

    // stock bas : l'alerte et le compteur du catalogue filtre
    verifier(preg_match('/Alerte : (\d+) ouvrage\(s\) en stock bas/', $r->texte(), $m2) === 1, 'nombre de stock bas lu sur l\'alerte');
    $stock = (int) $m2[1];
    $liste = $n->get('/livres', ['alerte' => 'stock_bas']);
    verifier($liste->contient("$stock ouvrages"), "le catalogue filtre annonce aussi $stock ouvrages");
    verifier($liste->contient('Stock bas :'), 'la liste dit pourquoi elle est filtree');
});

test('le seuil de stock bas est celui du livre quand il en a un', function () {
    $n = new Navigateur();
    $n->connecter('gestion@biblio.example');
    // Clean Code : 2 exemplaires, seuil 1 dans le seed, 1 pret en cours -> 1 dispo -> alerte
    verifier_egal(1, (int) sql_valeur("SELECT seuil_alerte FROM livres WHERE isbn = '9782000000016'"), 'seuil du seed');
    verifier($n->get('/tableau-de-bord')->contient('propre a cet ouvrage'), 'la page signale le seuil du livre');

    // on enleve son seuil : avec le seuil general (0) il n'est plus en stock bas
    // on cherche son lien et pas son titre : « The Clean Coder » contient aussi « Clean Code »
    $id = (int) sql_valeur("SELECT id FROM livres WHERE isbn = '9782000000016'");
    $avant = $n->get('/livres', ['alerte' => 'stock_bas']);
    sql("UPDATE livres SET seuil_alerte = NULL WHERE isbn = '9782000000016'");
    $apres = $n->get('/livres', ['alerte' => 'stock_bas']);
    verifier(str_contains($avant->corps, "/livres/$id\""), 'present avec son seuil');
    verifier(!str_contains($apres->corps, "/livres/$id\""), 'il sort de la liste sans son seuil');
    sql("UPDATE livres SET seuil_alerte = 1 WHERE isbn = '9782000000016'");
});

test('les alertes sont calculees par la base, pas en php', function () {
    $stats = file_get_contents(dirname(__DIR__) . '/app/stats.php');
    $alertes = substr($stats, strpos($stats, 'function alertes_retards'));
    // aucun comptage ni filtrage en php : le total vient de COUNT(*) OVER (), le filtre du WHERE
    verifier(!preg_match('/\b(array_filter|array_sum|foreach)\b/', $alertes), 'aucun filtrage ni comptage en php');
    verifier(str_contains($alertes, 'COUNT(*) OVER ()'), 'le total vient de la base');
    verifier(substr_count($alertes, 'toutes_lignes(') === 2, 'une seule requete par alerte');
});

test('un livre a la corbeille ne declenche plus d\'alerte de stock bas', function () {
    $n = new Navigateur();
    $n->connecter('admin@biblio.example');
    // Terre des hommes : 0 exemplaire, jamais prete -> il est en stock bas
    $id = (int) sql_valeur("SELECT id FROM livres WHERE isbn = '9782000000012'");
    verifier(str_contains($n->get('/livres', ['alerte' => 'stock_bas'])->corps, "/livres/$id\""), 'present au depart');
    $r = $n->post("/livres/$id/supprimer", ['confirmer' => 'oui']);
    verifier_egal(303, $r->code, 'mise a la corbeille acceptee');
    verifier(sql_valeur('SELECT supprime_le FROM livres WHERE id = ?', [$id]) !== null, 'il est bien a la corbeille');
    // on regarde le lien et pas le titre : le message « ... est dans la corbeille » qui
    // s'affiche apres la redirection contient aussi le titre du livre
    verifier(!str_contains($n->get('/livres', ['alerte' => 'stock_bas'])->corps, "/livres/$id\""), 'plus dans la liste filtree');
    verifier(!str_contains($n->get('/tableau-de-bord')->corps, "/livres/$id\""), 'plus dans l\'alerte du tableau de bord');
    $n->post("/corbeille/livre/$id/restaurer");
});

