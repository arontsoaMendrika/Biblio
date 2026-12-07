<?php
// Catalogue : recherche, filtres et pagination cote serveur (besoin 4)

const PAR_PAGE_DEFAUT = 20;

// nombre de prets pas rendus par livre (sert a calculer la disponibilite)
const SQL_PRETS_EN_COURS = "SELECT livre_id, COUNT(*) AS en_cours FROM emprunts
                            WHERE date_retour_effective IS NULL GROUP BY livre_id";

// enleve les accents pour que "etranger" trouve "L'Étranger"
function sans_accents(?string $texte): string
{
    $texte = mb_strtolower((string) $texte);
    return strtr($texte, [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ì' => 'i',
        'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ò' => 'o', 'õ' => 'o',
        'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u',
        'ç' => 'c', 'ñ' => 'n', 'œ' => 'oe', 'æ' => 'ae', '’' => "'",
    ]);
}

function activer_fonctions_sqlite(): void
{
    static $fait = false;
    if (!$fait) {
        db()->sqliteCreateFunction('sans_accents', 'sans_accents', 1);
        $fait = true;
    }
}

// pour LIKE : on echappe % et _ tapes par l'utilisateur
function motif_like(string $texte): string
{
    return '%' . addcslashes($texte, '%_\\') . '%';
}

// lit et nettoie les filtres de l'adresse (?q=&categorie=&dispo=&page=)
function filtres_catalogue(): array
{
    $q = mb_substr(trim((string) entree('q')), 0, 100);
    return [
        'q' => $q,
        'categorie' => max(0, (int) entree('categorie', 0)),
        'dispo' => entree('dispo') === '1' ? '1' : '',
        'page' => max(1, (int) entree('page', 1)),
    ];
}

// filtres a remettre dans les liens (on enleve ceux qui sont vides)
function params_filtres(array $f, array $sauf = []): array
{
    $params = ['q' => $f['q'], 'categorie' => $f['categorie'] ?: '', 'dispo' => $f['dispo'], 'page' => $f['page'] > 1 ? $f['page'] : ''];
    foreach ($sauf as $cle) {
        unset($params[$cle]);
    }
    return array_filter($params, fn($v) => $v !== '' && $v !== null);
}

function filtres_actifs(array $f): bool
{
    return $f['q'] !== '' || $f['categorie'] > 0 || $f['dispo'] === '1';
}

function conditions_catalogue(array $f): array
{
    $conditions = [];
    $params = [];
    if ($f['q'] !== '') {
        activer_fonctions_sqlite();
        $isbn = preg_replace('/[\s-]/', '', $f['q']);
        $conditions[] = "(sans_accents(l.titre) LIKE :q ESCAPE '\\' OR sans_accents(a.nom) LIKE :q ESCAPE '\\' OR l.isbn LIKE :isbn ESCAPE '\\')";
        $params['q'] = motif_like(sans_accents($f['q']));
        $params['isbn'] = motif_like($isbn);
    }
    if ($f['categorie'] > 0) {
        $conditions[] = 'l.categorie_id = :categorie';
        $params['categorie'] = $f['categorie'];
    }
    if ($f['dispo'] === '1') {
        $conditions[] = '(l.exemplaires - COALESCE(p.en_cours, 0)) > 0';
    }
    return [$conditions ? 'WHERE ' . implode(' AND ', $conditions) : '', $params];
}

function rechercher_livres(array $f, int $parPage = PAR_PAGE_DEFAUT): array
{
    [$where, $params] = conditions_catalogue($f);
    $jointures = "FROM livres l
        JOIN auteurs a ON a.id = l.auteur_id
        JOIN categories c ON c.id = l.categorie_id
        LEFT JOIN (" . SQL_PRETS_EN_COURS . ") p ON p.livre_id = l.id";

    $total = (int) une_valeur("SELECT COUNT(*) $jointures $where", $params);
    $pages = max(1, (int) ceil($total / $parPage));
    $page = min($f['page'], $pages);

    // tri par titre en attendant le tri par colonne (Mendrika)
    $livres = toutes_lignes(
        "SELECT l.id, l.titre, l.annee, l.isbn, l.exemplaires, a.nom AS auteur, c.nom AS categorie,
                l.exemplaires - COALESCE(p.en_cours, 0) AS disponibles
         $jointures $where
         ORDER BY l.titre COLLATE NOCASE, l.id
         LIMIT :limite OFFSET :decalage",
        $params + ['limite' => $parPage, 'decalage' => ($page - 1) * $parPage]
    );

    return ['livres' => $livres, 'total' => $total, 'page' => $page, 'pages' => $pages];
}

function toutes_categories(): array
{
    return toutes_lignes('SELECT id, nom FROM categories ORDER BY nom');
}

function isbn_lisible(?string $isbn): string
{
    if (!$isbn || strlen($isbn) !== 13) {
        return (string) $isbn;
    }
    return substr($isbn, 0, 3) . '-' . substr($isbn, 3, 1) . '-' . substr($isbn, 4, 4) . '-' . substr($isbn, 8, 4) . '-' . substr($isbn, 12);
}

// adresse du catalogue avec les derniers filtres utilises (pour le bouton "Retour au catalogue")
function url_retour_catalogue(): string
{
    return url('/livres', $_SESSION['filtres_catalogue'] ?? []);
}
