<?php
declare(strict_types=1);

/**
 * Applique les migrations de la base de données (database/migrations/*.sql).
 *
 *   php database/migrate.php                 applique les migrations en attente
 *   php database/migrate.php --status        liste les migrations et leur état
 *   php database/migrate.php --fake NOM.sql  note NOM.sql comme appliquée sans l'exécuter
 *                                            (base déjà modifiée à la main)
 *
 * Sous XAMPP (Windows) : C:\xampp\php\php.exe database\migrate.php
 * La base DB_NAME du .env est créée si elle n'existe pas.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../app/bootstrap.php';

use App\Services\Database;
use App\Services\Migrator;

$args = array_slice($argv, 1);

Migrator::ensureDatabase(config('database'));
$migrator = new Migrator(Database::pdo(), __DIR__ . '/migrations');
$db = (string) config('database.database');

if (in_array('--status', $args, true)) {
    $applied = $migrator->applied();
    foreach ($migrator->all() as $name) {
        echo (in_array($name, $applied, true) ? '[x] ' : '[ ] ') . $name . PHP_EOL;
    }
    exit(0);
}

$fake = array_search('--fake', $args, true);
if ($fake !== false) {
    $name = (string) ($args[$fake + 1] ?? '');
    $migrator->markApplied($name);
    echo "{$name} notée comme appliquée dans « {$db} » (non exécutée)." . PHP_EOL;
    exit(0);
}

echo "Base « {$db} »" . PHP_EOL;
try {
    $done = $migrator->migrate(static function (string $line): void {
        echo $line . PHP_EOL;
    });
} catch (\RuntimeException $e) {
    fwrite(STDERR, PHP_EOL . $e->getMessage() . PHP_EOL);
    exit(1);
}
echo $done === [] ? 'Rien à faire : la base est à jour.' . PHP_EOL : count($done) . ' migration(s) appliquée(s).' . PHP_EOL;
