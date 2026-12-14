<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Services\Database;
use App\Services\Migrator;
use PHPUnit\Framework\TestCase;

/**
 * Base de test : détruite, recréée et migrée UNE fois par lancement, puis vidée avant
 * chaque test. Les tests sont ignorés (pas en échec) si MySQL/MariaDB est injoignable.
 */
abstract class DatabaseTestCase extends TestCase
{
    private static ?string $unavailable = null;
    private static bool $ready = false;

    public static function setUpBeforeClass(): void
    {
        if (self::$ready || self::$unavailable !== null) {
            return;
        }
        $c = config('database');
        try {
            $server = new \PDO(
                sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $c['host'], $c['port']),
                (string) $c['username'],
                (string) $c['password'],
                [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::ATTR_TIMEOUT => 3]
            );
        } catch (\PDOException $e) {
            self::$unavailable = "MySQL/MariaDB injoignable ({$c['host']}:{$c['port']}) : tests d'intégration ignorés.";
            return;
        }
        $server->exec('DROP DATABASE IF EXISTS `' . $c['database'] . '`');   // nom vérifié (…_test) par tests/bootstrap.php
        Migrator::ensureDatabase($c);
        (new Migrator(Database::pdo(), BASE_DIR . '/database/migrations'))->migrate(static function (string $line): void {
        });
        self::$ready = true;
    }

    protected function setUp(): void
    {
        if (self::$unavailable !== null) {
            self::markTestSkipped(self::$unavailable);
        }
        $pdo = Database::pdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['journal_audit', 'classes_ref', 'classes', 'annees_scolaires', 'admin_reinitialisations_mdp', 'tentatives_auth', 'admins'] as $table) {
            $pdo->exec("DELETE FROM {$table}");
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    protected static function createAdmin(array $rights = [], string $email = 'admin@test.local'): int
    {
        return \App\Models\Admin::create($rights + [
            'nom' => 'Test', 'prenoms' => 'Admin', 'email' => $email, 'mot_de_passe_hash' => 'x',
            'peut_publier' => 0, 'peut_deverrouiller' => 0, 'peut_gerer_annees' => 0, 'peut_gerer_classes' => 0,
            'cree_par' => null,
        ]);
    }
}
