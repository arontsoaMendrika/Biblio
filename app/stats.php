<?php
// Tableau de bord (besoin 8) : tout est calcule en SQL (agregats), pas en php ligne par ligne.
// Les definitions sont LES MEMES que dans la liste des prets (app/emprunts.php) :
//   en cours = pas rendu et date prevue >= jour J ; en retard = pas rendu et date prevue < jour J
// comme ca le total du tableau de bord = le total de la liste avec le meme filtre.

const PERIODES = [
    '7' => '7 derniers jours',
    '30' => '30 derniers jours',
    '90' => '3 derniers mois',
    '365' => '12 derniers mois',
];

function date_valide(?string $date): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', (string) $date);
    return $d && $d->format('Y-m-d') === $date;
}

// periode choisie : un preset (?periode=30) ou des dates (?du=...&au=...)
function periode_choisie(): array
{
    $aujourdhui = aujourdhui();
    $du = (string) entree('du');
    $au = (string) entree('au');
    $erreur = null;

    if ($du !== '' || $au !== '') {
        if (!date_valide($du) || !date_valide($au)) {
            $erreur = 'Dates invalides, la periode des 30 derniers jours est affichee.';
        } elseif ($du > $au) {
            $erreur = 'La date de debut est apres la date de fin, la periode des 30 derniers jours est affichee.';
        } else {
            $au = min($au, $aujourdhui); // pas de chiffres dans le futur
            $du = min($du, $au);
            if ((new DateTime($du))->diff(new DateTime($au))->days > 730) {
                $du = date('Y-m-d', strtotime($au . ' -730 days'));
            }
            return ['cle' => 'perso', 'du' => $du, 'au' => $au, 'libelle' => 'du ' . date_fr($du) . ' au ' . date_fr($au), 'erreur' => null];
        }
    }

    $cle = (string) entree('periode', '30');
    if (!isset(PERIODES[$cle])) {
        $cle = '30';
    }
    return [
        'cle' => $cle,
        'du' => date('Y-m-d', strtotime($aujourdhui . ' -' . ((int) $cle - 1) . ' days')),
        'au' => $aujourdhui,
        'libelle' => PERIODES[$cle],
        'erreur' => $erreur,
    ];
}

// les 5 chiffres (3 prioritaires + 2 sur la periode) en une seule requete
function indicateurs(string $du, string $au): array
{
    $ligne = une_ligne(
        "SELECT
            (SELECT COUNT(*) FROM livres WHERE ajoute_le <= :au) AS ouvrages,
            COALESCE(SUM(e.date_emprunt <= :au AND (e.date_retour_effective IS NULL OR e.date_retour_effective > :au)
                         AND e.date_retour_prevue >= :au), 0) AS en_cours,
            COALESCE(SUM(e.date_emprunt <= :au AND (e.date_retour_effective IS NULL OR e.date_retour_effective > :au)
                         AND e.date_retour_prevue < :au), 0) AS en_retard,
            COALESCE(SUM(e.date_emprunt BETWEEN :du AND :au), 0) AS prets_periode,
            COALESCE(SUM(e.date_retour_effective BETWEEN :du AND :au), 0) AS retours_periode,
            COALESCE(SUM(e.date_retour_effective BETWEEN :du AND :au AND e.date_retour_effective > e.date_retour_prevue), 0) AS retours_tardifs
         FROM emprunts e",
        ['du' => $du, 'au' => $au]
    );
    return array_map('intval', $ligne);
}

// granularite du graphique selon la longueur de la periode
function granularite(string $du, string $au): string
{
    $jours = (new DateTime($du))->diff(new DateTime($au))->days + 1;
    return $jours <= 31 ? 'jour' : ($jours <= 120 ? 'semaine' : 'mois');
}

function sql_tranche(string $colonne, string $granularite): string
{
    return match ($granularite) {
        'jour' => $colonne,
        'semaine' => "date($colonne, '-6 days', 'weekday 1')", // lundi de la semaine
        'mois' => "strftime('%Y-%m-01', $colonne)",
    };
}

// toutes les tranches de la periode (meme celles a zero, sinon la courbe ment)
function tranches(string $du, string $au, string $granularite): array
{
    $debut = new DateTime($du);
    if ($granularite === 'semaine') {
        // on recule jusqu'au lundi (N = 1 pour lundi ... 7 pour dimanche)
        $debut->modify('-' . ((int) $debut->format('N') - 1) . ' days');
    } elseif ($granularite === 'mois') {
        $debut->modify('first day of this month');
    }
    $pas = ['jour' => '+1 day', 'semaine' => '+7 days', 'mois' => '+1 month'][$granularite];
    $liste = [];
    for ($d = $debut; $d->format('Y-m-d') <= $au; $d->modify($pas)) {
        $liste[$d->format('Y-m-d')] = ['prets' => 0, 'retards' => 0];
    }
    return $liste;
}

// evolution : prets par date d'emprunt, et retards par date d'echeance
// (pret pas rendu a temps : rendu apres la date prevue, ou toujours pas rendu alors que la date est passee)
function evolution(string $du, string $au): array
{
    $g = granularite($du, $au);
    $series = tranches($du, $au, $g);

    $prets = toutes_lignes(
        'SELECT ' . sql_tranche('date_emprunt', $g) . ' AS tranche, COUNT(*) AS nb
         FROM emprunts WHERE date_emprunt BETWEEN :du AND :au GROUP BY tranche',
        ['du' => $du, 'au' => $au]
    );
    $retards = toutes_lignes(
        'SELECT ' . sql_tranche('date_retour_prevue', $g) . " AS tranche, COUNT(*) AS nb
         FROM emprunts
         WHERE date_retour_prevue BETWEEN :du AND :au AND date_retour_prevue < :aujourdhui
           AND (date_retour_effective IS NULL OR date_retour_effective > date_retour_prevue)
         GROUP BY tranche",
        ['du' => $du, 'au' => $au, 'aujourdhui' => aujourdhui()]
    );
    foreach ($prets as $l) {
        if (isset($series[$l['tranche']])) {
            $series[$l['tranche']]['prets'] = (int) $l['nb'];
        }
    }
    foreach ($retards as $l) {
        if (isset($series[$l['tranche']])) {
            $series[$l['tranche']]['retards'] = (int) $l['nb'];
        }
    }
    return ['granularite' => $g, 'tranches' => $series];
}

function prets_par_categorie(string $du, string $au): array
{
    return toutes_lignes(
        'SELECT c.nom AS categorie, COUNT(e.id) AS nb
         FROM categories c
         LEFT JOIN livres l ON l.categorie_id = c.id
         LEFT JOIN emprunts e ON e.livre_id = l.id AND e.date_emprunt BETWEEN :du AND :au
         GROUP BY c.id
         ORDER BY nb DESC, c.nom',
        ['du' => $du, 'au' => $au]
    );
}

// ---------- alertes (toujours "aujourd'hui") ----------

function alertes_retards(int $limite = 8): array
{
    return toutes_lignes(
        "SELECT e.id, e.date_retour_prevue, l.id AS livre_id, l.titre, ad.id AS adherent_id, ad.prenom, ad.nom,
                CAST(julianday(:aujourdhui) - julianday(e.date_retour_prevue) AS INTEGER) AS jours
         FROM emprunts e
         JOIN livres l ON l.id = e.livre_id
         JOIN adherents ad ON ad.id = e.adherent_id
         WHERE e.date_retour_effective IS NULL AND e.date_retour_prevue < :aujourdhui
         ORDER BY e.date_retour_prevue ASC
         LIMIT :limite",
        ['aujourdhui' => aujourdhui(), 'limite' => $limite]
    );
}

function alertes_indisponibles(int $limite = 8): array
{
    $lignes = toutes_lignes(
        "SELECT l.id, l.titre, l.exemplaires, p.prochain_retour, COUNT(*) OVER () AS total
         FROM livres l
         JOIN (SELECT livre_id, COUNT(*) AS en_cours, MIN(date_retour_prevue) AS prochain_retour
               FROM emprunts WHERE date_retour_effective IS NULL GROUP BY livre_id) p ON p.livre_id = l.id
         WHERE l.exemplaires - p.en_cours <= 0
         ORDER BY p.prochain_retour ASC
         LIMIT :limite",
        ['limite' => $limite]
    );
    return ['lignes' => $lignes, 'total' => $lignes ? (int) $lignes[0]['total'] : 0];
}

function nombre(int|float $n): string
{
    return number_format($n, 0, ',', ' ');
}
