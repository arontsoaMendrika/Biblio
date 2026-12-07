<?php
// Besoin 4 (partie Mandresy) : recherche, filtres, etat vide, conservation des filtres

test('le catalogue est visible sans etre connecte', function () {
    $r = (new Navigateur())->get('/livres');
    verifier_egal(200, $r->code, 'code');
    verifier($r->contient('3 ouvrages au catalogue'), 'compteur attendu');
});

test('recherche par titre sans les accents', function () {
    $r = (new Navigateur())->get('/livres', ['q' => 'etranger']);
    verifier($r->contient("L'Étranger"), 'L\'Etranger doit etre trouve');
    verifier(!$r->contient('Presque-songes'), 'les autres livres ne doivent pas sortir');
});

test('recherche par auteur et par isbn (avec ou sans tirets)', function () {
    verifier((new Navigateur())->get('/livres', ['q' => 'houellebecq'])->contient('La Carte et le Territoire'), 'auteur');
    verifier((new Navigateur())->get('/livres', ['q' => '978-2-07-036002-4'])->contient("L'Étranger"), 'isbn avec tirets');
    verifier((new Navigateur())->get('/livres', ['q' => '9782841241248'])->contient('Presque-songes'), 'isbn sans tirets');
});

test('recherche sans resultat : message utile et pas de tableau vide', function () {
    $r = (new Navigateur())->get('/livres', ['q' => 'zzzzz']);
    verifier_egal(200, $r->code, 'code');
    verifier($r->contient('Aucun ouvrage ne correspond a « zzzzz »'), 'message avec le texte cherche');
    verifier($r->contient('Voir tout le catalogue'), 'lien pour repartir');
    verifier(!str_contains($r->corps, '<table class="catalogue"'), 'pas de tableau vide');
});

test('filtre disponibles : un livre dont tous les exemplaires sont pretes n\'apparait pas', function () {
    // Presque-songes : 1 exemplaire, 1 pret pas rendu
    $r = (new Navigateur())->get('/livres', ['dispo' => '1']);
    verifier(!$r->contient('Presque-songes'), 'Presque-songes est indisponible');
    verifier($r->contient('La Carte et le Territoire'), 'La Carte est disponible');
    verifier($r->contient('2 ouvrages trouves'), 'compteur filtre');
});

test('filtre par categorie', function () {
    $poesie = sql_valeur("SELECT id FROM categories WHERE nom = 'Poésie'");
    $r = (new Navigateur())->get('/livres', ['categorie' => $poesie]);
    verifier($r->contient('Presque-songes') && !$r->contient("L'Étranger"), 'seulement la poesie');
});

test('les caracteres speciaux ne cassent rien (injection, xss, joker LIKE)', function () {
    foreach (["' OR 1=1 --", '%', '_', '<script>alert(1)</script>'] as $q) {
        $r = (new Navigateur())->get('/livres', ['q' => $q]);
        verifier_egal(200, $r->code, "recherche « $q »");
        verifier($r->contient('Aucun ouvrage ne correspond'), "« $q » ne doit rien trouver");
    }
    $r = (new Navigateur())->get('/livres', ['q' => '<script>alert(1)</script>']);
    verifier(!str_contains($r->corps, '<script>alert(1)</script>'), 'le texte doit etre echappe');
});

test('la recherche en direct renvoie juste la zone des resultats', function () {
    $r = (new Navigateur())->get('/livres', ['q' => 'camus', 'partiel' => '1']);
    verifier_egal(200, $r->code, 'code');
    verifier($r->contient("L'Étranger"), 'resultat');
    verifier(!str_contains($r->corps, '<html'), 'pas de layout dans la reponse partielle');
});

test('gros jeu (1000+ livres) : pagination cote serveur, rapide, filtres gardes en changeant de page', function () {
    ajouter_gros_jeu();
    $total = (int) sql_valeur('SELECT COUNT(*) FROM livres');
    verifier($total >= 1000, 'au moins 1000 livres');

    $n = new Navigateur();
    $debut = microtime(true);
    $r = $n->get('/livres', ['q' => 'de', 'dispo' => '1', 'page' => 2]);
    $duree = microtime(true) - $debut;
    verifier_egal(200, $r->code, 'code');
    verifier($duree < 1.5, "page trop lente : {$duree}s");
    verifier(substr_count($r->corps, '<tr>') <= 21, 'pas plus de 20 lignes par page (+ entete)');
    verifier($r->contient('page 2 sur'), 'on est bien page 2');
    verifier(str_contains($r->corps, 'q=de&amp;dispo=1&amp;page=3'), 'le lien page suivante garde les filtres');
});
