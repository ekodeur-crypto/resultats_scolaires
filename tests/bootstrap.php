<?php
declare(strict_types=1);

/**
 * Démarrage des tests (composer test).
 * Pas de session ni d'en-têtes HTTP : on charge seulement les classes et la configuration.
 *
 * Les tests d'intégration utilisent une base SÉPARÉE, détruite puis recréée à chaque
 * lancement : DB_TEST_NAME (défaut « resultats_scolaires_test »). Hôte, port, utilisateur
 * et mot de passe viennent du .env, ou des variables d'environnement DB_HOST, DB_PORT,
 * DB_USER, DB_PASSWORD si elles sont définies.
 */

use App\Helpers\Env;

define('BASE_DIR', dirname(__DIR__));

require BASE_DIR . '/vendor/autoload.php';
require BASE_DIR . '/app/Helpers/functions.php';

Env::load(BASE_DIR . '/.env');
$realDb = Env::get('DB_NAME', 'resultats_scolaires');

foreach (['DB_HOST', 'DB_PORT', 'DB_USER', 'DB_PASSWORD'] as $key) {
    if (getenv($key) !== false) {
        Env::set($key, (string) getenv($key));
    }
}
$testDb = getenv('DB_TEST_NAME') ?: 'resultats_scolaires_test';
if ($testDb === $realDb || !str_ends_with($testDb, '_test')) {
    fwrite(STDERR, "DB_TEST_NAME doit se terminer par _test et être différent de DB_NAME (la base de test est effacée).\n");
    exit(1);
}
Env::set('DB_NAME', $testDb);
Env::set('APP_KEY', str_repeat('k', 64));

date_default_timezone_set('Africa/Lome');
