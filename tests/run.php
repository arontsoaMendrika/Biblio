<?php
// Lance tous les tests : php tests/run.php            (tous les fichiers tests/test_*.php)
//                        php tests/run.php autorisation (seulement ceux qui contiennent "autorisation")
//
// Le script cree une base de test a part, lance le serveur integre de php
// sur un port libre, execute les tests puis arrete le serveur.

require __DIR__ . '/lib.php';

$racine = dirname(__DIR__);
$dossier = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'biblio-tests-' . getmypid();
@mkdir($dossier);

// options php a repasser aux sous-processus quand on a lance php avec -n
function options_php(): array
{
    if (php_ini_loaded_file() !== false) {
        return [];
    }
    $options = ['-n', '-d', 'extension_dir=' . ini_get('extension_dir')];
    foreach (['pdo_sqlite', 'sqlite3', 'curl', 'mbstring', 'openssl'] as $ext) {
        if (extension_loaded($ext)) {
            $options[] = '-d';
            $options[] = "extension=$ext";
        }
    }
    return $options;
}

function port_libre(): int
{
    for ($i = 0; $i < 50; $i++) {
        $port = random_int(8100, 8999);
        $s = @fsockopen('127.0.0.1', $port, $no, $err, 0.2);
        if ($s === false) {
            return $port;
        }
        fclose($s);
    }
    throw new RuntimeException('pas de port libre');
}

// le demarrage de Mendrika (app/config/bootstrap.php) a besoin de app/config/config.php,
// qui est pas dans git : on le cree depuis l'exemple si il manque (comme dit dans le README)
$configApp = dirname(__DIR__) . '/app/config/config.php';
if (!is_file($configApp)) {
    copy(dirname(__DIR__) . '/app/config/config_sample.php', $configApp);
    echo "app/config/config.php cree depuis config_sample.php\n";
}

$port = port_libre();
@mkdir("$dossier/sessions");
$env = [
    'BIBLIO_DB' => "$dossier/test.sqlite",
    'BIBLIO_SESSIONS' => "$dossier/sessions", // les tests y ouvrent les sessions (voir Navigateur::connecter)
    'BIBLIO_MAIL_LOG' => "$dossier/mails.log",
    'BIBLIO_DEBUG' => '1',
    'BIBLIO_URL' => "http://127.0.0.1:$port",
    'BIBLIO_TESTS' => '1', // pas de barre Tracy dans les pages testees
];
foreach ($env as $nom => $valeur) {
    putenv("$nom=$valeur");
}
$envProcessus = $env + getenv();

function lancer_php(array $arguments, array $env, string $dossier): string
{
    $proc = proc_open(array_merge([PHP_BINARY], options_php(), $arguments), [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $dossier, $env);
    $sortie = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    if (proc_close($proc) !== 0) {
        throw new RuntimeException("echec de php " . implode(' ', $arguments) . " :\n$sortie");
    }
    return $sortie;
}

// remet la base de test a zero (appele avant chaque fichier de test)
function reinitialiser_base(): void
{
    global $racine, $envProcessus;
    @unlink(getenv('BIBLIO_MAIL_LOG'));
    lancer_php(["$racine/database/init.php"], $envProcessus, $racine);
}

// ajoute le gros jeu (1000 livres, 400 adherents, des milliers de prets) a la base de test
function ajouter_gros_jeu(): void
{
    global $racine, $envProcessus;
    lancer_php(["$racine/database/gros_jeu.php"], $envProcessus, $racine);
}

// lance un script du dossier scripts/ avec la base de test
function lancer_script(string $nom): void
{
    global $racine, $envProcessus;
    lancer_php(["$racine/scripts/$nom"], $envProcessus, $racine);
}

// execute du code php avec les fonctions de l'appli chargees (app/bootstrap.php) et la base de test,
// et renvoie ce qu'il affiche. Sert a tester les morceaux de Mandresy qui seront appeles
// par les pages de Mendrika pas encore faites (connexion, catalogue, fiche).
function executer_app(string $code): string
{
    global $racine, $envProcessus, $dossier;
    $script = "$dossier/code-" . bin2hex(random_bytes(4)) . '.php';
    file_put_contents($script, "<?php\nrequire " . var_export("$racine/app/bootstrap.php", true) . ";\n$code\n");
    try {
        return lancer_php([$script], $envProcessus, $racine);
    } finally {
        unlink($script);
    }
}

$serveur = proc_open(
    array_merge([PHP_BINARY], options_php(), ['-d', "session.save_path=$dossier/sessions", '-S', "127.0.0.1:$port", '-t', "$racine/public", "$racine/public/index.php"]),
    [0 => ['pipe', 'r'], 1 => ['file', "$dossier/serveur.log", 'a'], 2 => ['file', "$dossier/serveur.log", 'a']],
    $pipes,
    $racine,
    $envProcessus
);

// on attend que le serveur reponde
for ($i = 0; $i < 50; $i++) {
    $s = @fsockopen('127.0.0.1', $port, $no, $err, 0.2);
    if ($s) {
        fclose($s);
        break;
    }
    usleep(100000);
}

$filtre = $argv[1] ?? '';
$fichiers = glob(__DIR__ . '/test_*.php');
sort($fichiers);
$debut = microtime(true);

try {
    foreach ($fichiers as $fichier) {
        if ($filtre !== '' && !str_contains(basename($fichier), $filtre)) {
            continue;
        }
        echo "\n" . basename($fichier) . "\n";
        reinitialiser_base();
        require $fichier;
    }
} finally {
    proc_terminate($serveur);
    proc_close($serveur);
}

$duree = round(microtime(true) - $debut, 1);
$nbEchecs = count($GLOBALS['echecs']);
$nbAttente = count($GLOBALS['attente']);
echo "\n{$GLOBALS['nb_ok']} test(s) ok, $nbEchecs echec(s), $nbAttente en attente des pages de Mendrika, en {$duree}s\n";
if ($nbEchecs > 0) {
    echo "Journal du serveur : $dossier/serveur.log\n";
}
exit($nbEchecs > 0 ? 1 : 0);
