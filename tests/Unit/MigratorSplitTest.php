<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Migrator;
use PHPUnit\Framework\TestCase;

final class MigratorSplitTest extends TestCase
{
    public function testDecoupageSimple(): void
    {
        self::assertSame(['SELECT 1', 'SELECT 2'], Migrator::split("SELECT 1;\nSELECT 2;\n"));
    }

    public function testPointVirguleDansChainesEtCommentairesIgnore(): void
    {
        $sql = <<<'SQL'
            -- l'apostrophe de ce commentaire ; ne doit rien casser
            INSERT INTO t (a) VALUES ('x;y'), ('l''école ; ok'), ("z;"); # autre ; commentaire
            /* bloc ; avec ' apostrophe */ CREATE TABLE `drôle;nom` (id INT);
            SELECT 'antislash \' ; encore'
            SQL;
        $out = Migrator::split($sql);
        self::assertCount(3, $out);
        self::assertStringContainsString("('l''école ; ok')", $out[0]);
        self::assertStringStartsWith('CREATE TABLE `drôle;nom`', $out[1]);
        self::assertSame("SELECT 'antislash \\' ; encore'", $out[2]);
    }

    public function testLesMigrationsDuProjetSeDecoupentProprement(): void
    {
        $files = glob(BASE_DIR . '/database/migrations/*.sql') ?: [];
        self::assertNotEmpty($files);
        foreach ($files as $file) {
            self::assertMatchesRegularExpression('/^\d{3}_[a-z0-9_]+\.sql$/', basename($file), 'Nom attendu : NNN_description.sql');
            $sql = (string) file_get_contents($file);
            self::assertDoesNotMatchRegularExpression('/^\s*(USE|CREATE DATABASE)\b/mi', $sql, basename($file) . ' ne doit pas choisir la base (DB_NAME)');
            foreach (Migrator::split($sql) as $statement) {
                self::assertMatchesRegularExpression(
                    '/^(SET|CREATE|ALTER|INSERT|DROP|UPDATE|DELETE|RENAME)\b/i',
                    $statement,
                    basename($file) . ' : instruction mal découpée'
                );
            }
        }
    }
}
