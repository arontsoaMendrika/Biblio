<?php
// Tableau de bord, partie Mandresy (besoin 8) : selecteur de periode, axe des graphiques,
// alertes. Les requetes d'agregation sont a Mendrika (avec la coherence avec les listes).
// La page (app/routes/tableau.php) les appelle des qu'elles existent, avec ces formes :
//   indicateurs($du, $au) -> ['ouvrages', 'en_cours', 'en_retard',            (a la date $au)
//                             'prets_periode', 'retours_periode', 'retours_tardifs']  (entre $du et $au)
//   evolution($du, $au)   -> ['granularite' => granularite($du, $au),
//                             'tranches' => tranches(...) avec ['prets' => n, 'retards' => n] remplis]
//   prets_par_categorie($du, $au) -> [['categorie' => nom, 'nb' => n], ...]
// en cours / en retard doivent avoir les memes definitions que la liste des prets de Mendrika
// (EmpruntModel::STATUT_SQL, la meme que SQL_STATUT_EMPRUNT), sinon les chiffres ne collent pas avec "Voir la liste".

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

// granularite du graphique selon la longueur de la periode
function granularite(string $du, string $au): string
{
    $jours = (new DateTime($du))->diff(new DateTime($au))->days + 1;
    return $jours <= 31 ? 'jour' : ($jours <= 120 ? 'semaine' : 'mois');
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
         WHERE l.supprime_le IS NULL AND l.exemplaires - p.en_cours <= 0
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
