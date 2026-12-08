<?php

use flight\Engine;
use flight\database\PdoWrapper;
use flight\debug\database\PdoQueryCapture;
use flight\debug\tracy\TracyExtensionLoader;
use Tracy\Debugger;

/*********************************************
 *         FlightPHP Service Setup           *
 *********************************************
 * This file registers services and integrations
 * for your FlightPHP application. Edit as needed.
 *
 * @var array  $config  From config.php
 * @var Engine $app     FlightPHP app instance
 **********************************************/



/*********************************************
 *           Session Service Setup           *
 *********************************************
 * To enable sessions in FlightPHP, register the session service.
 * Docs: https://docs.flightphp.com/awesome-plugins/session
 *
 * Example:
 *   $app->register('session', \flight\Session::class, [
 *       [
 *           'prefix' 		=> 'flight_session_', 	  // Prefix for the session cookie
 *           'save_path'    => 'path/to/my/sessions', // Path to save session files
 *           // ...other options...
 *       ]
 *   ]);
 *
 * For advanced options, see the plugin documentation above.
 **********************************************/

/*********************************************
 *           Tracy Debugger Setup            *
 *********************************************
 * Tracy is a powerful error handler and debugger for PHP.
 * Docs: https://tracy.nette.org/
 *
 * Key Tracy configuration options:
 *   - Debugger::enable([mode], [ip]);
 *       - mode: Debugger::Development or Debugger::Production
 *       - ip: restrict debug bar to specific IP(s)
 *   - Debugger::$logDirectory: where error logs are stored
 *   - Debugger::$strictMode: show all errors (true/E_ALL), or filter out deprecated notices
 *   - Debugger::$showBar: show/hide debug bar (auto-detected, can be forced)
 *   - Debugger::$maxLen: max length of dumped variables
 *   - Debugger::$maxDepth: max depth of dumped structures
 *   - Debugger::$editor: configure clickable file links (see docs)
 *   - Debugger::$email: send error notifications to email
 *
 * Example Tracy setups:
 *   Debugger::enable(); // Auto-detects environment
 *   Debugger::enable(Debugger::Development); // Explicitly set environment
 *   Debugger::enable('23.75.345.200'); // Restrict debug bar to specific IPs
 *
 * For more options, see https://tracy.nette.org/en/configuration
 **********************************************/
// Tracy est dans "require-dev" : si il est pas installe (composer install --no-dev, ou vendor/ copie
// sans les outils de dev) l'appli doit quand meme demarrer, donc on teste que la classe existe.
// Pas de barre Tracy pendant les tests automatiques (BIBLIO_TESTS=1) : elle change le html a chaque requete.
if (class_exists(Debugger::class) && getenv('BIBLIO_TESTS') !== '1') {
	Debugger::enable(); // Auto-detects environment
	// Debugger::enable(Debugger::Development); // Explicitly set environment
	// Debugger::enable('23.75.345.200'); // Restrict debug bar to specific IPs
	Debugger::$logDirectory = __DIR__ . $ds . '..' . $ds . 'log'; // Log directory
	Debugger::$strictMode = true; // Show all errors (set to E_ALL & ~E_DEPRECATED for less noise)
	// Debugger::$maxLen = 1000; // Max length of dumped variables (default: 150)
	// Debugger::$maxDepth = 5; // Max depth of dumped structures (default: 3)
	// Debugger::$editor = 'vscode'; // Enable clickable file links in debug bar
	// Debugger::$email = 'your@email.com'; // Send error notifications
	if (Debugger::$showBar === true && php_sapi_name() !== 'cli') {
		(new TracyExtensionLoader($app)); // Load FlightPHP Tracy extensions
	}
}

/**********************************************
 *           Database Service Setup           *
 **********************************************/
// Uncomment and configure the following for your database:

// MySQL Example:
// $dsn = 'mysql:host=' . $config['database']['host'] . ';dbname=' . $config['database']['dbname'] . ';charset=utf8mb4';

// Une seule connexion SQLite pour toute l'appli : Flight::db() renvoie celle de app/db.php
// (memes reglages : exceptions, FETCH_ASSOC, foreign_keys = ON, et elle compte les requetes).
// Le chemin de config.php sert si BIBLIO_DB est pas deja defini (.env ou tests automatiques).
if (config('BIBLIO_DB') === null && !empty($config['database']['file_path'])) {
	putenv('BIBLIO_DB=' . $config['database']['file_path']);
}
$app->map('db', function () {
	return db();
});

/**********************************************
 *         Third-Party Integrations           *
 **********************************************/
// Google OAuth Example:
// $app->register('google_oauth', Google_Client::class, [ $config['google_oauth'] ]);

// Redis Example:
// $app->register('redis', Redis::class, [ $config['redis']['host'], $config['redis']['port'] ]);
