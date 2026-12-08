<?php
// Besoin 4 (partie Mandresy) : recherche, filtres, etat vide, conservation des filtres.
// La page /livres (requete paginee, tri, affichage) est a Mendrika : on teste les morceaux
// qu'elle va utiliser (voir le haut de app/livres.php) en les appelant directement.

// code php qui prepare une "requete" avec ces parametres d'adresse (?q=...&dispo=...)
function code_filtres(array $params): string
{
    return 'Flight::request()->query->setData(' . var_export($params, true) . ');'
        . ' Flight::request()->base = "";'
        . ' $f = filtres_catalogue();';
}

// titres trouves avec les conditions de Mandresy dans une requete simple (comme celle de Mendrika, sans pagination)
function titres_trouves(array $params): array
{
    $sortie = executer_app(code_filtres($params) . '
        [$where, $p] = conditions_catalogue($f);
        $lignes = toutes_lignes("SELECT l.titre FROM livres l JOIN auteurs a ON a.id = l.auteur_id
            LEFT JOIN (" . SQL_PRETS_EN_COURS . ") p ON p.livre_id = l.id $where ORDER BY l.titre", $p);
        echo json_encode(array_column($lignes, "titre"));
    ');
    $titres = json_decode($sortie, true);
    verifier(is_array($titres), "sortie inattendue : $sortie");
    return $titres;
}

// html d'une vue de Mandresy rendue avec ces parametres d'adresse
function vue_catalogue(string $vue, array $params): string
{
    return executer_app(code_filtres($params) . " echo vue('$vue', ['f' => \$f, 'categories' => toutes_categories()]);");
}

test('recherche par titre sans les accents', function () {
    $titres = titres_trouves(['q' => 'etranger']);
    verifier(in_array("L'Étranger", $titres, true), 'L\'Etranger doit etre trouve');
    verifier(!in_array('Presque-songes', $titres, true), 'les autres livres ne doivent pas sortir');
});

test('recherche par auteur et par isbn (avec ou sans tirets)', function () {
    verifier(in_array('La Carte et le Territoire', titres_trouves(['q' => 'houellebecq']), true), 'auteur');
    verifier(in_array("L'Étranger", titres_trouves(['q' => '978-2-0000-0000-3']), true), 'isbn avec tirets');
    verifier(in_array('Presque-songes', titres_trouves(['q' => '9782000000001']), true), 'isbn sans tirets');
});

test('filtre disponibles : un livre dont tous les exemplaires sont pretes n\'apparait pas', function () {
    // L'Etranger : 1 exemplaire, 1 pret pas rendu. Indisponibles dans le seed : L'Etranger, Notre-Dame de Paris,
    // The Clean Coder (tout est prete) et Terre des hommes (0 exemplaire) -> 25 - 4 = 21
    $titres = titres_trouves(['dispo' => '1']);
    verifier(!in_array("L'Étranger", $titres, true), "L'Etranger est indisponible");
    verifier(!in_array('Terre des hommes', $titres, true), 'Terre des hommes a aucun exemplaire');
    verifier(in_array('La Carte et le Territoire', $titres, true), 'La Carte est disponible (1 sur 2)');
    verifier_egal(21, count($titres), 'nombre de disponibles');
    verifier_egal(25, count(titres_trouves([])), 'sans filtre on a tout le catalogue');
});

test('filtre par categorie', function () {
    $poesie = sql_valeur("SELECT id FROM categories WHERE nom = 'Poésie'");
    $titres = titres_trouves(['categorie' => (string) $poesie]);
    verifier(in_array('Presque-songes', $titres, true) && !in_array("L'Étranger", $titres, true), 'seulement la poesie');
});

test('les caracteres speciaux ne cassent rien (injection, xss, joker LIKE)', function () {
    foreach (["' OR 1=1 --", '%', '_', '<script>alert(1)</script>'] as $q) {
        verifier_egal([], titres_trouves(['q' => $q]), "« $q » ne doit rien trouver");
    }
    foreach (['livres/_vide', 'livres/_filtres'] as $vue) {
        $html = vue_catalogue($vue, ['q' => '<script>alert(1)</script>']);
        verifier(!str_contains($html, '<script>alert(1)</script>'), "le texte doit etre echappe dans $vue");
    }
});

test('aucun resultat : message avec ce qui a ete cherche et liens pour enlever les filtres', function () {
    $html = vue_catalogue('livres/_vide', ['q' => 'zzzzz', 'dispo' => '1']);
    $texte = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');
    verifier(str_contains($texte, 'Aucun ouvrage ne correspond a « zzzzz » parmi les ouvrages disponibles'), 'message avec le texte cherche');
    verifier(str_contains($html, 'href="/livres?q=zzzzz"'), 'lien qui enleve seulement le filtre disponibles');
    verifier(str_contains($texte, 'Voir tout le catalogue'), 'lien pour repartir');

    $vide = vue_catalogue('livres/_vide', []);
    verifier(str_contains($vide, 'Le catalogue est vide pour le moment.'), 'sans filtre : message de catalogue vide');
});

test('le formulaire garde les filtres choisis', function () {
    $poesie = (string) sql_valeur("SELECT id FROM categories WHERE nom = 'Poésie'");
    $html = vue_catalogue('livres/_filtres', ['q' => 'camus', 'categorie' => $poesie, 'dispo' => '1']);
    verifier(str_contains($html, 'value="camus"'), 'texte cherche');
    verifier(str_contains($html, 'value="' . $poesie . '" selected'), 'categorie choisie');
    verifier((bool) preg_match('/id="dispo"[^>]*checked/', $html), 'case disponibles cochee');
    verifier(str_contains($html, 'Effacer les filtres'), 'lien pour effacer');
});

en_attente('la recherche en direct renvoie juste la zone des resultats', 'il faut la page /livres de Mendrika (zone #resultats et ?partiel=1)');

test('gros jeu (1000+ livres) : la recherche reste rapide et les filtres sont gardes pour la pagination', function () {
    ajouter_gros_jeu();
    $total = (int) sql_valeur('SELECT COUNT(*) FROM livres');
    verifier($total >= 1000, 'au moins 1000 livres');

    // comme la page de Mendrika : un COUNT puis 20 lignes
    $sortie = executer_app(code_filtres(['q' => 'de', 'dispo' => '1', 'page' => '2']) . '
        $debut = microtime(true);
        [$where, $p] = conditions_catalogue($f);
        $from = "FROM livres l JOIN auteurs a ON a.id = l.auteur_id LEFT JOIN (" . SQL_PRETS_EN_COURS . ") p ON p.livre_id = l.id $where";
        $nb = une_valeur("SELECT COUNT(*) $from", $p);
        toutes_lignes("SELECT l.id, l.titre $from ORDER BY l.titre LIMIT 20 OFFSET 20", $p);
        echo json_encode(["duree" => microtime(true) - $debut, "nb" => $nb, "liens" => http_build_query(params_filtres($f, ["page"]))]);
    ');
    $res = json_decode($sortie, true);
    verifier(is_array($res), "sortie inattendue : $sortie");
    verifier($res['nb'] > 20, 'assez de resultats pour avoir une page 2');
    verifier($res['duree'] < 0.5, "recherche trop lente : {$res['duree']}s");
    verifier_egal('q=de&dispo=1', $res['liens'], 'filtres a remettre dans les liens de pagination');
});
