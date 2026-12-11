<?php
// Mini outil de test maison : on envoie de vraies requetes HTTP au serveur
// lance par tests/run.php, avec une base de test a part.

$GLOBALS['nb_ok'] = 0;
$GLOBALS['echecs'] = [];
$GLOBALS['attente'] = [];

function test(string $nom, callable $f): void
{
    try {
        $f();
        $GLOBALS['nb_ok']++;
        echo "  ok     $nom\n";
    } catch (Throwable $e) {
        $GLOBALS['echecs'][] = $nom;
        echo "  ECHEC  $nom\n         -> " . $e->getMessage() . "\n";
    }
}

// test d'une partie de Mandresy qui a besoin d'une page de Mendrika pas encore faite :
// on le note (affiche a la fin) au lieu de le compter comme reussi ou rate
function en_attente(string $nom, string $raison): void
{
    $GLOBALS['attente'][] = $nom;
    echo "  attente $nom\n         -> $raison\n";
}

function verifier(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function verifier_egal(mixed $attendu, mixed $obtenu, string $message = ''): void
{
    if ($attendu !== $obtenu) {
        throw new RuntimeException(trim("$message : attendu " . var_export($attendu, true) . ', obtenu ' . var_export($obtenu, true), ' :'));
    }
}

// ---- acces direct a la base de test (pour verifier ou preparer des donnees) ----

function sql(string $requete, array $params = []): array
{
    $pdo = new PDO('sqlite:' . getenv('BIBLIO_DB'));
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $stmt = $pdo->prepare($requete);
    $stmt->execute($params);
    $lignes = $stmt->columnCount() > 0 ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    $stmt = null;
    $pdo = null;
    return $lignes;
}

function sql_valeur(string $requete, array $params = []): mixed
{
    $lignes = sql($requete, $params);
    return $lignes ? reset($lignes[0]) : null;
}

// ---- mails simules ----

function mails(): array
{
    $fichier = getenv('BIBLIO_MAIL_LOG');
    if (!is_file($fichier)) {
        return [];
    }
    $blocs = preg_split('/^==== /m', file_get_contents($fichier), -1, PREG_SPLIT_NO_EMPTY);
    return array_map(function ($bloc) {
        preg_match('/^A : (.*)$/m', $bloc, $a);
        preg_match('/^Sujet : (.*)$/m', $bloc, $s);
        preg_match('#https?://\S+#', $bloc, $l);
        return ['a' => trim($a[1] ?? ''), 'sujet' => trim($s[1] ?? ''), 'lien' => $l[0] ?? null, 'texte' => $bloc];
    }, $blocs);
}

function dernier_mail_pour(string $adresse): ?array
{
    $trouves = array_values(array_filter(mails(), fn($m) => $m['a'] === $adresse));
    return $trouves ? end($trouves) : null;
}

// ---- un "navigateur" avec ses cookies ----

class Reponse
{
    public function __construct(public int $code, public array $entetes, public string $corps) {}

    public function entete(string $nom): ?string
    {
        return $this->entetes[strtolower($nom)] ?? null;
    }

    public function contient(string $texte): bool
    {
        $decode = html_entity_decode($this->corps, ENT_QUOTES, 'UTF-8');
        return str_contains($decode, $texte) || str_contains($this->texte(), $texte);
    }

    // le texte visible de la page, sans les balises et avec les espaces regroupes
    public function texte(): string
    {
        $sansBalises = strip_tags(preg_replace('#<(script|style)\b.*?</\1>#s', '', $this->corps));
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode($sansBalises, ENT_QUOTES, 'UTF-8')));
    }

    public function redirigeVers(): ?string
    {
        $loc = $this->entete('location');
        return $loc === null ? null : (parse_url($loc, PHP_URL_PATH) . (parse_url($loc, PHP_URL_QUERY) ? '?' . parse_url($loc, PHP_URL_QUERY) : ''));
    }
}

class Navigateur
{
    private string $cookies;
    private ?string $csrf = null;

    public function __construct()
    {
        $this->cookies = tempnam(sys_get_temp_dir(), 'bib');
    }

    public function get(string $chemin, array $params = []): Reponse
    {
        if ($params) {
            $chemin .= (str_contains($chemin, '?') ? '&' : '?') . http_build_query($params);
        }
        return $this->envoyer('GET', $chemin);
    }

    public function post(string $chemin, array $donnees = [], bool $avecCsrf = true): Reponse
    {
        if ($avecCsrf && !array_key_exists('_csrf', $donnees)) {
            $donnees['_csrf'] = $this->jetonCsrf();
        }
        // les formulaires de Mendrika envoient le meme jeton dans un champ "csrf"
        if ($avecCsrf && !array_key_exists('csrf', $donnees)) {
            $donnees['csrf'] = $donnees['_csrf'];
        }
        return $this->envoyer('POST', $chemin, $donnees);
    }

    // La page de connexion est a Mendrika (pas encore faite). En attendant, on ouvre la session
    // directement : un fichier de session avec l'id du compte (ce que sa connexion devra mettre
    // dans $_SESSION['utilisateur_id']) + le cookie PHPSESSID dans le "navigateur".
    public function connecter(string $email): void
    {
        $id = sql_valeur('SELECT id FROM utilisateurs WHERE email = :e', ['e' => $email]);
        verifier($id !== null, "compte $email introuvable");
        $session = bin2hex(random_bytes(16));
        file_put_contents(getenv('BIBLIO_SESSIONS') . "/sess_$session", 'utilisateur_id|i:' . (int) $id . ';');
        $hote = parse_url(getenv('BIBLIO_URL'), PHP_URL_HOST);
        file_put_contents($this->cookies, "$hote\tFALSE\t/\tFALSE\t0\tPHPSESSID\t$session\n");
        $this->csrf = null;
    }

    // contenu brut de la session php de ce navigateur (pour verifier ce que le serveur y a mis)
    public function session(): string
    {
        $jar = is_file($this->cookies) ? file_get_contents($this->cookies) : '';
        if (!preg_match('/\tPHPSESSID\t(\S+)/', $jar, $m)) {
            return '';
        }
        $fichier = getenv('BIBLIO_SESSIONS') . '/sess_' . $m[1];
        return is_file($fichier) ? file_get_contents($fichier) : '';
    }

    private function jetonCsrf(): string
    {
        if ($this->csrf === null) {
            $this->get('/mot-de-passe-oublie'); // page de Mandresy avec un formulaire, connecte ou pas
        }
        return (string) $this->csrf;
    }

    private function envoyer(string $methode, string $chemin, array $donnees = []): Reponse
    {
        $ch = curl_init(getenv('BIBLIO_URL') . $chemin);
        $entetes = [];
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEJAR => $this->cookies,
            CURLOPT_COOKIEFILE => $this->cookies,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HEADERFUNCTION => function ($ch, $ligne) use (&$entetes) {
                if (str_contains($ligne, ':')) {
                    [$nom, $valeur] = explode(':', $ligne, 2);
                    $entetes[strtolower(trim($nom))] = trim($valeur);
                }
                return strlen($ligne);
            },
        ]);
        if ($methode === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($donnees));
        }
        $corps = curl_exec($ch);
        if ($corps === false) {
            throw new RuntimeException('requete impossible : ' . curl_error($ch));
        }
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if (preg_match('/name="_csrf" value="([a-f0-9]+)"/', $corps, $m)) {
            $this->csrf = $m[1];
        }
        return new Reponse($code, $entetes, $corps);
    }
}
