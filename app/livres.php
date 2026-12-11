<?php
// Catalogue, partie Mandresy (besoin 4) : recherche, filtres, etat vide, conservation des filtres.
// La requete paginee, le tri et l'affichage de la liste sont a Mendrika. Sa page GET /livres
// peut se brancher comme ca :
//   $f = filtres_catalogue();                      // ?q=&categorie=&dispo=&page= nettoyes
//   [$where, $params] = conditions_catalogue($f);  // a mettre dans SA requete (alias l, a, p ci-dessous)
//   memoriser_filtres_catalogue($f);               // pour "Retour au catalogue" depuis une fiche
//   vue('livres/_filtres', ['f' => $f, 'categories' => toutes_categories()])  // le formulaire
//   vue('livres/_vide', ['f' => $f])               // quand il y a 0 resultat
//   params_filtres($f, ['page'])                   // pour garder les filtres dans les liens de pagination
// conditions_catalogue() attend : livres l, auteurs a (l.auteur_id), et
// LEFT JOIN (SQL_PRETS_EN_COURS) p ON p.livre_id = l.id pour le filtre "disponibles".

const PAR_PAGE_DEFAUT = 20;

// nombre de lignes par page (preference de l'utilisateur au besoin 9)
function par_page(): int
{
    $u = utilisateur_courant();
    return in_array((int) ($u['par_page'] ?? 0), [10, 20, 50], true) ? (int) $u['par_page'] : PAR_PAGE_DEFAUT;
}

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
        // niveau 3 partie 2 : la liste filtree ouverte par l'alerte de stock bas
        // du tableau de bord (/livres?alerte=stock_bas)
        'alerte' => entree('alerte') === 'stock_bas' ? 'stock_bas' : '',
        'page' => max(1, (int) entree('page', 1)),
    ];
}

// filtres a remettre dans les liens (on enleve ceux qui sont vides)
function params_filtres(array $f, array $sauf = []): array
{
    $params = ['q' => $f['q'], 'categorie' => $f['categorie'] ?: '', 'dispo' => $f['dispo'], 'alerte' => $f['alerte'], 'page' => $f['page'] > 1 ? $f['page'] : ''];
    foreach ($sauf as $cle) {
        unset($params[$cle]);
    }
    return array_filter($params, fn($v) => $v !== '' && $v !== null);
}

function filtres_actifs(array $f): bool
{
    return $f['q'] !== '' || $f['categorie'] > 0 || $f['dispo'] === '1' || $f['alerte'] !== '';
}

function conditions_catalogue(array $f): array
{
    // un livre a la corbeille n'est plus au catalogue, et il n'est jamais empruntable
    $conditions = ['l.supprime_le IS NULL'];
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
    // meme condition que l'alerte du tableau de bord (alertes_stock_bas), pour que le
    // nombre affiche sur l'alerte soit exactement celui de la liste qu'elle ouvre
    if ($f['alerte'] === 'stock_bas') {
        $conditions[] = '(l.exemplaires - COALESCE(p.en_cours, 0)) <= COALESCE(l.seuil_alerte, :seuil_alerte)';
        $params['seuil_alerte'] = SEUIL_STOCK_BAS_DEFAUT;
    }
    return [$conditions ? 'WHERE ' . implode(' AND ', $conditions) : '', $params];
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
// a appeler par la page du catalogue apres avoir lu les filtres
function memoriser_filtres_catalogue(array $f): void
{
    $_SESSION['filtres_catalogue'] = params_filtres($f);
}

function chemin_retour_catalogue(): string
{
    $filtres = $_SESSION['filtres_catalogue'] ?? [];
    return '/livres' . ($filtres ? '?' . http_build_query($filtres) : '');
}

function url_retour_catalogue(): string
{
    return url(chemin_retour_catalogue());
}

// ---------- un livre (besoin 5) ----------
// La page fiche (infos, exemplaires, dispo) est a Mendrika. Cette requete sert a la suppression
// et aux actions de la fiche (livres/_actions) : livre + auteur + categorie + nombre
// de prets en cours + prochain retour, en une seule requete.

function livre_par_id(int $id): ?array
{
    return une_ligne(
        "SELECT l.id, l.titre, l.annee, l.isbn, l.exemplaires, l.ajoute_le,
                a.nom AS auteur, c.id AS categorie_id, c.nom AS categorie,
                COALESCE(p.en_cours, 0) AS en_cours,
                l.exemplaires - COALESCE(p.en_cours, 0) AS disponibles,
                p.prochain_retour
         FROM livres l
         JOIN auteurs a ON a.id = l.auteur_id
         JOIN categories c ON c.id = l.categorie_id
         LEFT JOIN (SELECT livre_id, COUNT(*) AS en_cours, MIN(date_retour_prevue) AS prochain_retour
                    FROM emprunts WHERE date_retour_effective IS NULL AND livre_id = :id1
                    GROUP BY livre_id) p ON p.livre_id = l.id
         WHERE l.id = :id2 AND l.supprime_le IS NULL",
        ['id1' => $id, 'id2' => $id]
    );
}

// historique des prets d'un livre, les plus recents d'abord, en UNE requete (pas de N+1).
// Pour un etudiant on ne selectionne meme pas les colonnes de l'adherent :
// impossible de les afficher par erreur. "est_moi" dit si c'est son propre pret.
function historique_livre(int $livreId, ?array $u, int $limite = 10): array
{
    $voirNoms = peut($u, 'gerer_prets');
    $colonnesAdherent = $voirNoms
        ? 'ad.id AS adherent_id, ad.prenom, ad.nom, ad.numero_carte,'
        : '';
    $jointure = $voirNoms ? 'JOIN adherents ad ON ad.id = e.adherent_id' : '';

    $lignes = toutes_lignes(
        "SELECT e.id, e.date_emprunt, e.date_retour_prevue, e.date_retour_effective,
                $colonnesAdherent
                (e.adherent_id = :moi) AS est_moi,
                " . SQL_STATUT_EMPRUNT . " AS statut,
                COUNT(*) OVER () AS total
         FROM emprunts e $jointure
         WHERE e.livre_id = :livre
         ORDER BY e.date_emprunt DESC, e.id DESC
         LIMIT :limite",
        ['livre' => $livreId, 'moi' => (int) ($u['adherent_id'] ?? 0), 'aujourdhui' => aujourdhui(), 'limite' => $limite]
    );
    return ['lignes' => $lignes, 'total' => $lignes ? (int) $lignes[0]['total'] : 0, 'voirNoms' => $voirNoms];
}
