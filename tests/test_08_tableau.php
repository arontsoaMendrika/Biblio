<?php
// Besoin 8 (partie Mandresy) : chiffres prioritaires, graphiques, periode, alertes et raccourcis.
// Les requetes d'agregation sont a Mendrika (pas encore faites) : pour tester l'affichage on rend
// la vue avec des fausses fonctions indicateurs() / evolution() / prets_par_categorie()
// qui ont la forme attendue (voir le haut de app/stats.php).

function chiffre_tuile(string $html, string $label): int
{
    $motif = '#<h2 class="tuile-label">(?:<span[^>]*>[^<]*</span>\s*)?' . preg_quote($label, '#') . '</h2>\s*<p class="tuile-valeur">([0-9 ]+)</p>#u';
    verifier((bool) preg_match($motif, $html, $m), "tuile « $label » introuvable");
    return (int) str_replace(' ', '', $m[1]);
}

// html du tableau de bord pour ces parametres d'adresse, avec des fausses requetes d'agregation
function rendu_tableau(array $params): string
{
    return executer_app('
        Flight::request()->query->setData(' . var_export($params, true) . ');
        Flight::request()->base = "";
        function indicateurs($du, $au) {
            return ["ouvrages" => 25, "en_cours" => 7, "en_retard" => 3, "prets_periode" => 12, "retours_periode" => 9, "retours_tardifs" => 2];
        }
        function evolution($du, $au) {
            $g = granularite($du, $au);
            $t = tranches($du, $au, $g);
            foreach ($t as $d => $v) { $t[$d] = ["prets" => 2, "retards" => 1]; }
            return ["granularite" => $g, "tranches" => $t];
        }
        function prets_par_categorie($du, $au) {
            return [["categorie" => "Roman", "nb" => 8], ["categorie" => "Poesie", "nb" => 4]];
        }
        $p = periode_choisie();
        echo vue("tableau/index", [
            "u" => une_ligne("SELECT * FROM utilisateurs WHERE email = :e", ["e" => "gestion@biblio.example"]),
            "p" => $p,
            "chiffres" => calcul_mendrika("indicateurs", $p),
            "evolution" => calcul_mendrika("evolution", $p),
            "categories" => calcul_mendrika("prets_par_categorie", $p),
            "retards" => alertes_retards(),
            "stockBas" => alertes_stock_bas(),
            "nbIndisponibles" => nb_indisponibles(),
            "aujourdhui" => aujourdhui(),
            "dureeMs" => 5,
        ]);
    ');
}

test('sans les requetes de Mendrika la page s\'ouvre quand meme, avec un message', function () {
    $n = new Navigateur();
    $n->connecter('gestion@biblio.example');
    $r = $n->get('/tableau-de-bord');
    verifier_egal(200, $r->code, 'code');
    verifier($r->contient('pas encore disponible'), 'message qui explique ce qui manque');
    verifier(!str_contains($r->corps, 'class="tuiles"'), 'pas de tuiles sans chiffres');
    verifier($r->contient('Prets en retard aujourd\'hui') && $r->contient('Raccourcis'), 'alertes et raccourcis la quand meme');
});

test('les 3 chiffres prioritaires sont la, avec leur date et leur source', function () {
    $html = rendu_tableau([]);
    verifier_egal(7, chiffre_tuile($html, 'Prets en cours (dans les temps)'), 'prets en cours');
    verifier_egal(3, chiffre_tuile($html, 'Prets en retard'), 'prets en retard');
    verifier_egal(25, chiffre_tuile($html, 'Ouvrages au catalogue'), 'ouvrages');
    verifier(str_contains($html, 'au ' . date('d/m/Y') . ' · source : table emprunts'), 'date et source');
    verifier(!str_contains($html, 'pas encore disponible'), 'plus de message quand les fonctions existent');
    // les tuiles sont avant les graphiques dans la page (visibles sans defiler)
    verifier(strpos($html, 'class="tuiles"') < strpos($html, 'class="viz-svg"'), 'chiffres en premier');
});

en_attente('les totaux du tableau de bord = les totaux des listes, et un chiffre recalcule a la main', 'les requetes d\'agregation sont a Mendrika');

test('changer la periode change les dates et le decoupage du graphique', function () {
    $sept = rendu_tableau(['periode' => '7']);
    $an = rendu_tableau(['periode' => '365']);
    verifier(str_contains($sept, 'du ' . date('d/m/Y', strtotime('-6 days')) . ' au ' . date('d/m/Y')), '7 jours = aujourd\'hui et les 6 jours d\'avant');
    verifier(str_contains($sept, 'Prets et retards, par jour') && str_contains($an, 'Prets et retards, par mois'), 'le graphique change de granularite');

    // une periode dans le passe : les chiffres "au ..." sont a la date de fin, et pas de lien vers la liste du jour
    $passe = rendu_tableau(['du' => date('Y-m-d', strtotime('-200 days')), 'au' => date('Y-m-d', strtotime('-150 days'))]);
    verifier(str_contains($passe, 'au ' . date('d/m/Y', strtotime('-150 days'))), 'date de fin affichee');
    verifier(str_contains($passe, 'par semaine'), 'periode de 51 jours decoupee par semaine');
    verifier(!str_contains($passe, 'Voir la liste'), 'pas de lien vers la liste du jour pour une periode passee');
});

test('des dates invalides affichent un message et la periode par defaut', function () {
    $n = new Navigateur();
    $n->connecter('gestion@biblio.example');
    $r = $n->get('/tableau-de-bord', ['du' => '2026-12-31', 'au' => '2026-01-01']);
    verifier_egal(200, $r->code, 'code');
    verifier($r->contient('La date de debut est apres la date de fin'), 'message');
    verifier($r->contient('30 derniers jours'), 'periode par defaut');
});

test('le tableau de bord s\'ouvre en moins de 2 secondes avec le gros jeu', function () {
    ajouter_gros_jeu();
    $n = new Navigateur();
    $n->connecter('admin@biblio.example');
    foreach (['7', '30', '365'] as $periode) {
        $debut = microtime(true);
        $r = $n->get('/tableau-de-bord', ['periode' => $periode]);
        $duree = microtime(true) - $debut;
        verifier_egal(200, $r->code, "code ($periode j)");
        verifier($duree < 2, "trop lent ($periode j) : {$duree}s");
    }
});

test('les raccourcis et les alertes menent vers les bons ecrans', function () {
    $n = new Navigateur();
    $n->connecter('gestion@biblio.example');
    $r = $n->get('/tableau-de-bord');
    preg_match_all('#<section class="carte">\s*<h2>Raccourcis</h2>.*?</section>#s', $r->corps, $bloc);
    preg_match_all('#href="([^"]+)"#', $bloc[0][0] ?? '', $liens);
    verifier(count($liens[1]) >= 4, 'au moins 4 raccourcis');
    foreach ($liens[1] as $lien) {
        $lien = html_entity_decode($lien);
        if (str_starts_with($lien, '/livres')) {
            continue; // catalogue de Mendrika, pas encore fait
        }
        verifier_egal(200, $n->get($lien)->code, "raccourci $lien");
    }
    verifier($r->contient('Prets en retard aujourd\'hui') && $r->contient('jours de retard'), 'alerte retards');
});

test('les graphiques ont une legende et un tableau des donnees', function () {
    $html = rendu_tableau([]);
    verifier(str_contains($html, 'class="viz-legende"'), 'legende');
    verifier(substr_count($html, 'Voir les donnees en tableau') === 2, 'tableau pour chaque graphique');
    verifier(str_contains($html, '<title>'), 'info-bulles');
    verifier(str_contains($html, '<td>Roman</td><td>8</td>'), 'les chiffres par categorie sont dans le tableau');
});
