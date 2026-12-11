<?php
// Graphiques en SVG genere cote serveur (pas de librairie js a charger).
// Regles suivies : traits fins (2px), grille en traits pleins tres clairs, un seul axe,
// legende des qu'il y a 2 series + valeur directe en bout de courbe,
// une info-bulle (title) sur chaque point, et un tableau des donnees a cote.

function arrondi_sup(float $max): float
{
    if ($max <= 0) {
        return 4;
    }
    $brut = $max / 4;
    $puissance = 10 ** floor(log10($brut));
    foreach ([1, 2, 5, 10] as $m) {
        if ($m * $puissance >= $brut) {
            return $m * $puissance * 4;
        }
    }
    return $max;
}

function etiquette_tranche(string $date, string $granularite, bool $courte = true): string
{
    $t = strtotime($date);
    $mois = ['janv.', 'fevr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'aout', 'sept.', 'oct.', 'nov.', 'dec.'];
    return match ($granularite) {
        'jour' => date('d/m', $t),
        'semaine' => ($courte ? '' : 'semaine du ') . date('d/m', $t),
        'mois' => $mois[(int) date('n', $t) - 1] . ($courte ? '' : ' ' . date('Y', $t)),
    };
}

// $series = [['nom' => 'Prets', 'classe' => 'serie-1', 'valeurs' => [..]], ...]
function svg_courbes(string $id, string $titre, array $etiquettes, array $infos, array $series): string
{
    $L = 720; $H = 260;
    $g = 44; $d = 120; $h = 14; $b = 30; // marges
    $largeur = $L - $g - $d;
    $hauteur = $H - $h - $b;
    $n = count($etiquettes);
    $max = 0;
    foreach ($series as $s) {
        $max = max($max, ...$s['valeurs']);
    }
    $yMax = arrondi_sup($max);
    $x = fn(int $i) => $g + ($n <= 1 ? $largeur / 2 : $i * $largeur / ($n - 1));
    $y = fn(float $v) => $h + $hauteur - ($v / $yMax) * $hauteur;
    $f = fn(float $v) => number_format($v, 1, '.', '');

    $svg = '<svg class="viz-svg" viewBox="0 0 ' . $L . ' ' . $H . '" role="img" aria-labelledby="' . $id . '-titre">'
        . '<title id="' . $id . '-titre">' . e($titre) . '</title>';

    // grille horizontale (5 graduations) + axe
    for ($k = 0; $k <= 4; $k++) {
        $v = $yMax * $k / 4;
        $yy = $f($y($v));
        $svg .= '<line class="' . ($k === 0 ? 'viz-axe' : 'viz-grille') . '" x1="' . $g . '" x2="' . ($g + $largeur) . '" y1="' . $yy . '" y2="' . $yy . '"/>'
            . '<text class="viz-graduation" x="' . ($g - 8) . '" y="' . $yy . '" text-anchor="end" dominant-baseline="middle">' . nombre($v) . '</text>';
    }

    // etiquettes en bas : 8 maximum pour pas qu'elles se chevauchent
    $pasEtiquette = max(1, (int) ceil($n / 8));
    foreach ($etiquettes as $i => $etiquette) {
        if ($i % $pasEtiquette === 0 || $i === $n - 1 && $n <= 8) {
            $svg .= '<text class="viz-graduation" x="' . $f($x($i)) . '" y="' . ($H - 8) . '" text-anchor="middle">' . e($etiquette) . '</text>';
        }
    }

    // zones de survol (une colonne par tranche, plus large que le point) avec info-bulle
    $demi = $n <= 1 ? $largeur / 2 : $largeur / ($n - 1) / 2;
    foreach ($infos as $i => $info) {
        $svg .= '<rect class="viz-survol" x="' . $f($x($i) - $demi) . '" y="' . $h . '" width="' . $f(2 * $demi) . '" height="' . $hauteur . '"><title>' . e($info) . '</title></rect>';
    }

    // les courbes, puis le point de fin + la valeur en bout de ligne
    $fins = [];
    foreach ($series as $s) {
        $points = [];
        foreach ($s['valeurs'] as $i => $v) {
            $points[] = $f($x($i)) . ',' . $f($y($v));
        }
        $svg .= '<polyline class="viz-ligne ' . $s['classe'] . '" points="' . implode(' ', $points) . '"/>';
        $dernier = end($s['valeurs']);
        $fins[] = ['y' => $y($dernier), 'serie' => $s, 'valeur' => $dernier];
        $svg .= '<circle class="viz-point ' . $s['classe'] . '" cx="' . $f($x($n - 1)) . '" cy="' . $f($y($dernier)) . '" r="4"/>';
    }
    // valeurs en bout de courbe seulement si elles se chevauchent pas (sinon legende + info-bulle)
    $assezLoin = count($fins) < 2 || abs($fins[0]['y'] - $fins[1]['y']) >= 16;
    if ($assezLoin) {
        foreach ($fins as $fin) {
            $svg .= '<text class="viz-etiquette" x="' . $f($x($n - 1) + 10) . '" y="' . $f($fin['y']) . '" dominant-baseline="middle">'
                . e($fin['serie']['nom']) . ' ' . nombre($fin['valeur']) . '</text>';
        }
    }
    return $svg . '</svg>';
}

// barres horizontales, une seule serie (pas de legende : le titre dit ce qu'on voit)
function svg_barres(string $id, string $titre, array $lignes): string
{
    $L = 720; $g = 150; $d = 60; $ligne = 32; $epaisseur = 18;
    $H = max(1, count($lignes)) * $ligne + 8;
    $largeur = $L - $g - $d;
    $max = max(1, ...array_map(fn($l) => (int) $l['valeur'], $lignes ?: [['valeur' => 0]]));
    $f = fn(float $v) => number_format($v, 1, '.', '');

    $svg = '<svg class="viz-svg" viewBox="0 0 ' . $L . ' ' . $H . '" role="img" aria-labelledby="' . $id . '-titre">'
        . '<title id="' . $id . '-titre">' . e($titre) . '</title>'
        . '<line class="viz-axe" x1="' . $g . '" x2="' . $g . '" y1="0" y2="' . $H . '"/>';

    foreach ($lignes as $i => $l) {
        $yy = 4 + $i * $ligne;
        $w = $largeur * (int) $l['valeur'] / $max;
        $milieu = $f($yy + $ligne / 2);
        $svg .= '<g class="viz-barre-groupe"><title>' . e($l['libelle'] . ' : ' . nombre((int) $l['valeur']) . ' pret(s)') . '</title>'
            . '<rect class="viz-survol" x="0" y="' . $yy . '" width="' . $L . '" height="' . $ligne . '"/>'
            . '<text class="viz-graduation" x="' . ($g - 8) . '" y="' . $milieu . '" text-anchor="end" dominant-baseline="middle">' . e($l['libelle']) . '</text>';
        if ($w > 0) {
            $svg .= '<path class="viz-barre serie-1" d="' . chemin_barre($g, $yy + ($ligne - $epaisseur) / 2, $w, $epaisseur) . '"/>';
        }
        $svg .= '<text class="viz-etiquette" x="' . $f($g + $w + 6) . '" y="' . $milieu . '" dominant-baseline="middle">' . nombre((int) $l['valeur']) . '</text></g>';
    }
    return $svg . '</svg>';
}

// barre avec le bout arrondi (4px) et le cote de l'axe carre
function chemin_barre(float $x, float $y, float $w, float $h, float $r = 4): string
{
    $r = min($r, $w, $h / 2);
    $f = fn(float $v) => number_format($v, 1, '.', '');
    return 'M' . $f($x) . ',' . $f($y)
        . ' H' . $f($x + $w - $r)
        . ' A' . $r . ',' . $r . ' 0 0 1 ' . $f($x + $w) . ',' . $f($y + $r)
        . ' V' . $f($y + $h - $r)
        . ' A' . $r . ',' . $r . ' 0 0 1 ' . $f($x + $w - $r) . ',' . $f($y + $h)
        . ' H' . $f($x) . ' Z';
}
