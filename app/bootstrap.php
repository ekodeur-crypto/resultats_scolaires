<?php
declare(strict_types=1);

/**
 * Démarrage de l'application : appelé en premier par public/index.php et public/install.php.
 *  1. constantes et chargement automatique des classes ;
 *  2. lecture du .env ;
 *  3. gestion des erreurs (journal, jamais de détails techniques à l'écran sauf APP_DEBUG) ;
 *  4. en-têtes de sécurité et session (pas en ligne de commande).
 */

/*if (PHP_VERSION_ID < 80100) {
    exit('PHP 8.1 ou supérieur est requis (version actuelle : ' . PHP_VERSION . ').');
}
*/

define('BASE_DIR', dirname(__DIR__));

// Chargement automatique : App\Services\Auth  ->  app/Services/Auth.php
// Avec Composer (composer install) : vendor/autoload.php. Sans Composer (XAMPP), le
// chargeur ci-dessous fait la même chose ; PHPMailer est alors chargé par MailService.
if (is_file(BASE_DIR . '/vendor/autoload.php')) {
    require BASE_DIR . '/vendor/autoload.php';
} else {
    spl_autoload_register(static function (string $class): void {
        if (str_starts_with($class, 'App\\')) {
            $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
            if (is_file($file)) {
                require $file;
            }
        }
    });
}

require __DIR__ . '/Helpers/functions.php';

use App\Helpers\Env;
use App\Helpers\Http;
use App\Helpers\Logger;
use App\Helpers\Session;
use App\Services\ConfigurationException;
use App\Services\DatabaseConnectionException;

Env::load(BASE_DIR . '/.env');
date_default_timezone_set((string) config('app.timezone', 'Africa/Lome'));

// --- Gestion des erreurs -------------------------------------------------------
error_reporting(E_ALL);
ini_set('display_errors', config('app.debug') ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_DIR . '/storage/logs/php-errors.log');

set_exception_handler(static function (Throwable $e): void {
    if (PHP_SAPI === 'cli') {   // scripts en ligne de commande (database/migrate.php)
        fwrite(STDERR, get_class($e) . ' : ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }
    Logger::error(get_class($e) . ' : ' . $e->getMessage(), ['fichier' => basename($e->getFile()), 'ligne' => $e->getLine()]);
    $code = $e instanceof DatabaseConnectionException ? 503 : 500;
    // Détail affiché seulement pour une erreur de configuration (sans secret) ou en mode debug.
    $detail = ($e instanceof ConfigurationException || config('app.debug')) ? $e->getMessage() : null;
    Http::renderError($code, $detail);
});

// --- Configuration minimale obligatoire ------------------------------------------
if (!is_file(BASE_DIR . '/.env')) {
    throw new ConfigurationException("Fichier .env introuvable : copiez .env.example en .env (voir README).");
}
if (strlen((string) config('app.key')) < 32) {
    throw new ConfigurationException("APP_KEY manquant ou trop court dans .env (32 caractères minimum, voir README étape 3).");
}

if (PHP_SAPI !== 'cli') {
    Http::securityHeaders();
    Session::start();
}
