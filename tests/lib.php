<?php
// Mini outil de test maison : on envoie de vraies requetes HTTP au serveur
// lance par tests/run.php, avec une base de test a part.

$GLOBALS['nb_ok'] = 0;
$GLOBALS['echecs'] = [];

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

    public function connecter(string $email, string $mdp = 'Biblio2026!'): Reponse
    {
        $r = $this->post('/connexion', ['email' => $email, 'mot_de_passe' => $mdp]);
        verifier($r->code === 303, "connexion de $email impossible (code {$r->code})");
        return $r;
    }

    private function jetonCsrf(): string
    {
        if ($this->csrf === null) {
            $this->get('/');
        }
        if ($this->csrf === null) {
            $this->get('/connexion');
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
