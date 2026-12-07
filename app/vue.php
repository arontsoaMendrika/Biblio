<?php
// Helpers d'affichage : echappement, urls, rendu avec le layout, messages flash, csrf

function e(mixed $texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

// url relative a la racine de l'appli (marche avec php -S et avec WAMP dans un sous dossier)
function url(string $chemin = '/', array $params = []): string
{
    $base = rtrim(Flight::request()->base, '/\\');
    $url = $base . '/' . ltrim($chemin, '/');
    $params = array_filter($params, fn($v) => $v !== null && $v !== '');
    if ($params) {
        $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($params);
    }
    return $url;
}

// chemin de la page courante sans la base, ex "/livres"
function chemin_courant(): string
{
    $url = Flight::request()->url;
    $chemin = parse_url($url, PHP_URL_PATH) ?: '/';
    return '/' . ltrim($chemin, '/');
}

function vue(string $fichier, array $donnees = []): string
{
    extract($donnees, EXTR_SKIP);
    ob_start();
    require RACINE . '/views/' . $fichier . '.php';
    return ob_get_clean();
}

// $donnees['ariane'] = [['Accueil', '/'], ['Catalogue', '/livres'], ['Titre du livre', null]]
function rendre(string $fichier, array $donnees = [], int $code = 200): void
{
    $donnees += ['titre' => 'Biblio', 'ariane' => []];
    $contenu = vue($fichier, $donnees);
    Flight::response()->status($code);
    echo vue('layout', $donnees + ['contenu' => $contenu]);
}

// pour les erreurs on arrete tout de suite (halt) avec une page propre
function page_erreur(int $code, string $titre, string $message): never
{
    $html = vue('layout', [
        'titre' => $titre,
        'ariane' => [['Accueil', '/'], [$titre, null]],
        'contenu' => vue('erreurs/erreur', ['code' => $code, 'titre' => $titre, 'message' => $message]),
    ]);
    Flight::halt($code, $html);
    exit;
}

function page_404(string $message = "La page demandee n'existe pas ou a ete deplacee."): never
{
    page_erreur(404, 'Page introuvable', $message);
}

function rediriger(string $chemin, array $params = []): never
{
    Flight::redirect(url($chemin, $params));
    exit;
}

// ---- messages flash (affiches une fois sur la page suivante) ----

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function lire_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// ---- protection csrf sur tous les formulaires POST ----

function jeton_csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function champ_csrf(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(jeton_csrf()) . '">';
}

function verifier_csrf(): void
{
    $recu = (string) (Flight::request()->data->_csrf ?? '');
    if ($recu === '' || !hash_equals(jeton_csrf(), $recu)) {
        page_erreur(403, 'Formulaire expire', 'Le formulaire a expire ou ne vient pas de cette page. Rechargez la page et recommencez.');
    }
}

// ---- erreurs de formulaire, affichees sous le champ concerne ----

// attributs a mettre sur l'input : aria-invalid + lien vers le message
function attr_erreur(array $erreurs, string $champ): string
{
    if (empty($erreurs[$champ])) {
        return '';
    }
    return ' aria-invalid="true" aria-describedby="err-' . e($champ) . '"';
}

function erreur_champ(array $erreurs, string $champ): string
{
    if (empty($erreurs[$champ])) {
        return '<p class="erreur-champ" id="err-' . e($champ) . '" hidden></p>';
    }
    return '<p class="erreur-champ" id="err-' . e($champ) . '">' . e($erreurs[$champ]) . '</p>';
}

// ---- petits utilitaires ----

function entree(string $nom, mixed $defaut = ''): mixed
{
    $req = Flight::request();
    $valeur = $req->method === 'POST' ? ($req->data->$nom ?? null) : null;
    $valeur ??= $req->query->$nom ?? $defaut;
    return is_string($valeur) ? trim($valeur) : $valeur;
}

function date_fr(?string $date): string
{
    if (!$date) {
        return '';
    }
    $d = DateTime::createFromFormat('Y-m-d', substr($date, 0, 10));
    return $d ? $d->format('d/m/Y') : $date;
}

function aujourdhui(): string
{
    return date('Y-m-d');
}

// ---- protection contre le double envoi d'un formulaire (besoin 6) ----
// chaque affichage du formulaire a un jeton unique. Le premier envoi le "consomme" ;
// un deuxieme envoi avec le meme jeton (double clic, F5 sur la page de resultat)
// ne recree rien. Les sessions php sont verrouillees pendant une requete donc
// deux clics en meme temps passent l'un apres l'autre.

function nouveau_jeton_formulaire(): string
{
    $jeton = bin2hex(random_bytes(16));
    $_SESSION['formulaires'][$jeton] = null;
    // on en garde pas trop
    if (count($_SESSION['formulaires']) > 30) {
        $_SESSION['formulaires'] = array_slice($_SESSION['formulaires'], -30, null, true);
    }
    return $jeton;
}

// null = jeton inconnu, false = pas encore utilise, sinon ce qui a ete cree avec
function etat_jeton_formulaire(string $jeton): mixed
{
    if ($jeton === '' || !array_key_exists($jeton, $_SESSION['formulaires'] ?? [])) {
        return null;
    }
    return $_SESSION['formulaires'][$jeton] ?? false;
}

function consommer_jeton_formulaire(string $jeton, mixed $resultat): void
{
    $_SESSION['formulaires'][$jeton] = $resultat;
}
