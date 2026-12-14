<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Models\Admin;
use App\Models\AnneeScolaire;
use App\Models\ClasseRef;
use App\Services\Database;
use App\Services\Migrator;

/** Le schéma produit par les migrations contient tout ce que les modèles utilisent. */
final class MigrationsTest extends DatabaseTestCase
{
    public function testToutesLesMigrationsSontAppliqueesEtRelancerNeFaitRien(): void
    {
        $migrator = new Migrator(Database::pdo(), BASE_DIR . '/database/migrations');
        self::assertSame([], $migrator->pending());
        self::assertSame([], $migrator->migrate(static function (string $l): void {
        }));
    }

    public function testLesRequetesDesModelesFonctionnentSurLeSchema(): void
    {
        $id = self::createAdmin();
        self::assertNotNull(Admin::findById($id));
        self::assertCount(1, Admin::all());
        self::assertSame([], AnneeScolaire::all());
        self::assertNull(AnneeScolaire::current());
        self::assertSame([], ClasseRef::all('term', 'actives'));
        self::assertSame(['actives' => 0, 'desactivees' => 0], ClasseRef::counts());
    }
}
