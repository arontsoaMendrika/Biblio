<?php
// Requetes sur les emprunts (prets)
// statut : 'rendu' si date_retour_effective, 'retard' si pas rendu et date prevue depassee, sinon 'en_cours'

const SQL_STATUT_EMPRUNT = "CASE
    WHEN e.date_retour_effective IS NOT NULL THEN 'rendu'
    WHEN e.date_retour_prevue < :aujourdhui THEN 'retard'
    ELSE 'en_cours' END";

function libelle_statut(string $statut): string
{
    return ['rendu' => 'Rendu', 'retard' => 'En retard', 'en_cours' => 'En cours'][$statut] ?? $statut;
}

// emprunts d'un adherent, les pas rendus d'abord
function emprunts_adherent(int $adherentId): array
{
    return toutes_lignes(
        "SELECT e.id, e.date_emprunt, e.date_retour_prevue, e.date_retour_effective,
                l.id AS livre_id, l.titre, a.nom AS auteur, " . SQL_STATUT_EMPRUNT . " AS statut
         FROM emprunts e
         JOIN livres l ON l.id = e.livre_id
         JOIN auteurs a ON a.id = l.auteur_id
         WHERE e.adherent_id = :adherent
         ORDER BY (e.date_retour_effective IS NULL) DESC, e.date_emprunt DESC",
        ['adherent' => $adherentId, 'aujourdhui' => aujourdhui()]
    );
}

function emprunt_par_id(int $id): ?array
{
    return une_ligne(
        "SELECT e.id, e.adherent_id, e.livre_id, e.date_emprunt, e.date_retour_prevue, e.date_retour_effective,
                l.titre, au.nom AS auteur,
                ad.numero_carte, ad.nom AS adherent_nom, ad.prenom AS adherent_prenom,
                " . SQL_STATUT_EMPRUNT . " AS statut
         FROM emprunts e
         JOIN livres l ON l.id = e.livre_id
         JOIN auteurs au ON au.id = l.auteur_id
         JOIN adherents ad ON ad.id = e.adherent_id
         WHERE e.id = :id",
        ['id' => $id, 'aujourdhui' => aujourdhui()]
    );
}

// nombre de jours de retard (0 si pas en retard)
function jours_retard(array $emprunt): int
{
    $fin = $emprunt['date_retour_effective'] ?? aujourdhui();
    $diff = (new DateTime($emprunt['date_retour_prevue']))->diff(new DateTime($fin));
    return $diff->invert ? 0 : $diff->days;
}

// ---------- regles metier des prets (besoin 6, Mandresy) ----------

const DUREE_PRET_DEFAUT = 14;   // jours
const DUREE_PRET_MAX = 30;      // jours
const MAX_PRETS_EN_COURS = 3;   // par adherent

function date_dans(int $jours): string
{
    return date('Y-m-d', strtotime("+$jours days", strtotime(aujourdhui())));
}

// le livre peut etre donne par son numero ou son isbn (avec ou sans tirets)
function trouver_livre_pour_pret(string $saisie): ?array
{
    $saisie = preg_replace('/[\s-]/', '', $saisie);
    if (preg_match('/^\d{13}$/', $saisie)) {
        $id = une_valeur('SELECT id FROM livres WHERE isbn = :isbn', ['isbn' => $saisie]);
    } elseif (preg_match('/^\d{1,9}$/', $saisie)) {
        $id = (int) $saisie;
    } else {
        return null;
    }
    return $id ? livre_par_id((int) $id) : null;
}

function situation_adherent(string $carte): ?array
{
    return une_ligne(
        "SELECT ad.id, ad.prenom, ad.nom, ad.numero_carte, ad.actif,
                SUM(e.id IS NOT NULL AND e.date_retour_effective IS NULL) AS en_cours,
                SUM(e.id IS NOT NULL AND e.date_retour_effective IS NULL AND e.date_retour_prevue < :aujourdhui) AS en_retard
         FROM adherents ad
         LEFT JOIN emprunts e ON e.adherent_id = ad.id
         WHERE ad.numero_carte = :carte
         GROUP BY ad.id",
        ['carte' => $carte, 'aujourdhui' => aujourdhui()]
    );
}

// verifie tout cote serveur, meme si le navigateur a deja verifie (on peut envoyer la requete a la main)
// renvoie [erreurs par champ, livre, adherent]
function valider_pret(array $saisie): array
{
    $erreurs = [];
    $livre = null;
    $adherent = null;

    // --- livre ---
    $livreSaisi = trim((string) ($saisie['livre'] ?? ''));
    if ($livreSaisi === '') {
        $erreurs['livre'] = 'Indiquez le livre (son numero ou son ISBN).';
    } elseif (!($livre = trouver_livre_pour_pret($livreSaisi))) {
        $erreurs['livre'] = "Aucun livre ne correspond a « $livreSaisi ».";
    } elseif ((int) $livre['disponibles'] <= 0) {
        $erreurs['livre'] = 'Plus aucun exemplaire disponible pour ce livre'
            . ($livre['prochain_retour'] ? ' (prochain retour prevu le ' . date_fr($livre['prochain_retour']) . ').' : '.');
    }

    // --- adherent ---
    $carte = strtoupper(trim((string) ($saisie['carte'] ?? '')));
    if ($carte === '') {
        $erreurs['carte'] = "Indiquez le numero de carte de l'adherent.";
    } elseif (!preg_match('/^C\d{4,}$/', $carte)) {
        $erreurs['carte'] = 'Le numero de carte commence par C suivi de chiffres (ex : C0001).';
    } elseif (!($adherent = situation_adherent($carte))) {
        $erreurs['carte'] = "Aucun adherent avec la carte $carte.";
    } elseif (!(int) $adherent['actif']) {
        $erreurs['carte'] = 'Cette carte est desactivee, l\'adherent ne peut pas emprunter.';
    } elseif ((int) $adherent['en_retard'] > 0) {
        $erreurs['carte'] = "L'adherent a un pret en retard : il doit d'abord le rendre.";
    } elseif ((int) $adherent['en_cours'] >= MAX_PRETS_EN_COURS) {
        $erreurs['carte'] = "L'adherent a deja " . MAX_PRETS_EN_COURS . ' prets en cours (maximum).';
    } elseif ($livre && une_valeur(
        'SELECT COUNT(*) FROM emprunts WHERE adherent_id = :a AND livre_id = :l AND date_retour_effective IS NULL',
        ['a' => $adherent['id'], 'l' => $livre['id']]
    )) {
        $erreurs['carte'] = "L'adherent a deja ce livre en cours.";
    }

    // --- date de retour ---
    $date = trim((string) ($saisie['date_retour_prevue'] ?? ''));
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    if ($date === '') {
        $erreurs['date_retour_prevue'] = 'Indiquez la date de retour prevue.';
    } elseif (!$d || $d->format('Y-m-d') !== $date) {
        $erreurs['date_retour_prevue'] = 'Date invalide, utilisez le format AAAA-MM-JJ.';
    } elseif ($date <= aujourdhui()) {
        $erreurs['date_retour_prevue'] = 'La date de retour doit etre apres aujourd\'hui.';
    } elseif ($date > date_dans(DUREE_PRET_MAX)) {
        $erreurs['date_retour_prevue'] = 'Un pret dure ' . DUREE_PRET_MAX . ' jours maximum (au plus tard le ' . date_fr(date_dans(DUREE_PRET_MAX)) . ').';
    }

    return [$erreurs, $livre, $adherent];
}

function enregistrer_pret(int $livreId, int $adherentId, string $dateRetour): int
{
    requete('INSERT INTO emprunts (adherent_id, livre_id, date_emprunt, date_retour_prevue) VALUES (:a, :l, :d, :r)', [
        'a' => $adherentId, 'l' => $livreId, 'd' => aujourdhui(), 'r' => $dateRetour,
    ]);
    return (int) db()->lastInsertId();
}

function enregistrer_retour(int $empruntId): void
{
    requete('UPDATE emprunts SET date_retour_effective = :d WHERE id = :id AND date_retour_effective IS NULL', [
        'd' => aujourdhui(), 'id' => $empruntId,
    ]);
}

// ---------- liste des prets pour le bibliothecaire ----------

const STATUTS_LISTE = [
    'non_rendus' => ['Pas encore rendus', 'e.date_retour_effective IS NULL', 'e.date_retour_prevue ASC'],
    'en_cours' => ['En cours (dans les temps)', 'e.date_retour_effective IS NULL AND e.date_retour_prevue >= :aujourdhui', 'e.date_retour_prevue ASC'],
    'retard' => ['En retard', 'e.date_retour_effective IS NULL AND e.date_retour_prevue < :aujourdhui', 'e.date_retour_prevue ASC'],
    'rendus' => ['Rendus', 'e.date_retour_effective IS NOT NULL', 'e.date_retour_effective DESC'],
    'tous' => ['Tous', '1 = 1', 'e.date_emprunt DESC'],
];

function compter_emprunts_par_statut(): array
{
    $ligne = une_ligne(
        "SELECT COALESCE(SUM(date_retour_effective IS NULL), 0) AS non_rendus,
                COALESCE(SUM(date_retour_effective IS NULL AND date_retour_prevue >= :aujourdhui), 0) AS en_cours,
                COALESCE(SUM(date_retour_effective IS NULL AND date_retour_prevue < :aujourdhui), 0) AS retard,
                COALESCE(SUM(date_retour_effective IS NOT NULL), 0) AS rendus,
                COUNT(*) AS tous
         FROM emprunts",
        ['aujourdhui' => aujourdhui()]
    );
    return array_map('intval', $ligne);
}

function liste_emprunts(string $statut, int $page, int $parPage, int $total): array
{
    [, $condition, $ordre] = STATUTS_LISTE[$statut];
    $pages = max(1, (int) ceil($total / $parPage));
    $page = min(max(1, $page), $pages);
    $params = ['limite' => $parPage, 'decalage' => ($page - 1) * $parPage];
    if (str_contains($condition . SQL_STATUT_EMPRUNT, ':aujourdhui')) {
        $params['aujourdhui'] = aujourdhui();
    }
    $lignes = toutes_lignes(
        "SELECT e.id, e.date_emprunt, e.date_retour_prevue, e.date_retour_effective,
                l.id AS livre_id, l.titre, ad.id AS adherent_id, ad.prenom, ad.nom, ad.numero_carte,
                " . SQL_STATUT_EMPRUNT . " AS statut
         FROM emprunts e
         JOIN livres l ON l.id = e.livre_id
         JOIN adherents ad ON ad.id = e.adherent_id
         WHERE $condition
         ORDER BY $ordre, e.id DESC
         LIMIT :limite OFFSET :decalage",
        $params
    );
    return ['emprunts' => $lignes, 'page' => $page, 'pages' => $pages];
}
