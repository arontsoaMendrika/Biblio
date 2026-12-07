<?php
// Besoin 8 (Mandresy) : chiffres, periode, coherence avec les listes, rapidite

function chiffre_tuile(Reponse $r, string $label): int
{
    $motif = '#<h2 class="tuile-label">(?:<span[^>]*>[^<]*</span>\s*)?' . preg_quote($label, '#') . '</h2>\s*<p class="tuile-valeur">([0-9 ]+)</p>#u';
    verifier((bool) preg_match($motif, $r->corps, $m), "tuile « $label » introuvable");
    return (int) str_replace(' ', '', $m[1]);
}

function compteur_onglet(Reponse $r, string $libelle): int
{
    verifier((bool) preg_match('#' . preg_quote($libelle, '#') . '\s*<span class="nb">\((\d+)\)</span>#', $r->corps, $m), "onglet $libelle");
    return (int) $m[1];
}

function compteur_catalogue(Reponse $r): int
{
    verifier((bool) preg_match('#(\d+) ouvrages? au catalogue#', $r->texte(), $m), 'compteur du catalogue');
    return (int) $m[1];
}

test('les 3 chiffres prioritaires sont la, avec leur date et leur source', function () {
    $n = new Navigateur();
    $n->connecter('gestion@biblio.example');
    $r = $n->get('/tableau-de-bord');
    verifier_egal(200, $r->code, 'code');
    foreach (['Prets en cours (dans les temps)', 'Prets en retard', 'Ouvrages au catalogue'] as $label) {
        chiffre_tuile($r, $label);
    }
    verifier($r->contient('au ' . date('d/m/Y') . ' · source : table emprunts'), 'date et source');
    // les tuiles sont avant les graphiques dans la page (visibles sans defiler)
    verifier(strpos($r->corps, 'class="tuiles"') < strpos($r->corps, 'class="viz-svg"'), 'chiffres en premier');
});

test('les totaux du tableau de bord = les totaux des listes avec le meme filtre', function () {
    foreach ([false, true] as $grosJeu) {
        if ($grosJeu) {
            ajouter_gros_jeu();
        }
        $n = new Navigateur();
        $n->connecter('gestion@biblio.example');
        $tdb = $n->get('/tableau-de-bord');
        $liste = $n->get('/emprunts');
        $suffixe = $grosJeu ? ' (gros jeu)' : '';
        verifier_egal(compteur_onglet($liste, 'En cours (dans les temps)'), chiffre_tuile($tdb, 'Prets en cours (dans les temps)'), 'prets en cours' . $suffixe);
        verifier_egal(compteur_onglet($liste, 'En retard'), chiffre_tuile($tdb, 'Prets en retard'), 'prets en retard' . $suffixe);
        verifier_egal(compteur_catalogue($n->get('/livres')), chiffre_tuile($tdb, 'Ouvrages au catalogue'), 'ouvrages' . $suffixe);
    }
});

test('un chiffre recalcule a la main en SQL donne la meme chose', function () {
    $n = new Navigateur();
    $n->connecter('gestion@biblio.example');
    $r = $n->get('/tableau-de-bord', ['periode' => '30']);
    $attendu = (int) sql_valeur("SELECT COUNT(*) FROM emprunts WHERE date_emprunt BETWEEN ? AND ?", [date('Y-m-d', strtotime('-29 days')), date('Y-m-d')]);
    verifier_egal($attendu, chiffre_tuile($r, 'Nouveaux prets sur la periode'), 'prets sur 30 jours');
});

test('changer la periode met a jour les chiffres', function () {
    $n = new Navigateur();
    $n->connecter('gestion@biblio.example');
    $sept = $n->get('/tableau-de-bord', ['periode' => '7']);
    $an = $n->get('/tableau-de-bord', ['periode' => '365']);
    verifier(chiffre_tuile($sept, 'Nouveaux prets sur la periode') < chiffre_tuile($an, 'Nouveaux prets sur la periode'), 'plus de prets sur 1 an que sur 7 jours');
    verifier($an->contient('Prets et retards, par mois') && $sept->contient('Prets et retards, par jour'), 'le graphique change de granularite');

    // une periode dans le passe : les chiffres "au ..." sont calcules a la date de fin
    $passe = $n->get('/tableau-de-bord', ['du' => date('Y-m-d', strtotime('-200 days')), 'au' => date('Y-m-d', strtotime('-150 days'))]);
    verifier($passe->contient('au ' . date('d/m/Y', strtotime('-150 days'))), 'date de fin affichee');
    verifier(chiffre_tuile($passe, 'Ouvrages au catalogue') <= chiffre_tuile($an, 'Ouvrages au catalogue'), 'moins ou autant d\'ouvrages dans le passe');
    verifier(!$passe->contient('Voir la liste'), 'pas de lien vers la liste du jour pour une periode passee');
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
        verifier_egal(200, $n->get(html_entity_decode($lien))->code, "raccourci $lien");
    }
    verifier($r->contient('Prets en retard aujourd\'hui') && $r->contient('jours de retard'), 'alerte retards');
});

test('le graphique a une legende et un tableau des donnees', function () {
    $n = new Navigateur();
    $n->connecter('gestion@biblio.example');
    $r = $n->get('/tableau-de-bord');
    verifier(str_contains($r->corps, 'class="viz-legende"'), 'legende');
    verifier(substr_count($r->corps, 'Voir les donnees en tableau') === 2, 'tableau pour chaque graphique');
    verifier(str_contains($r->corps, '<title>'), 'info-bulles');
});
