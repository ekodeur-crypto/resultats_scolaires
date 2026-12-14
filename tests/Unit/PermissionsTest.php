<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Permissions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PermissionsTest extends TestCase
{
    private const ALL = ['publier', 'deverrouiller', 'gerer_annees', 'gerer_classes', 'gerer_admins', 'rouvrir_annees'];

    private static function admin(array $overrides = []): array
    {
        return $overrides + [
            'id' => 2, 'role' => 'administrateur', 'actif' => 1,
            'peut_publier' => 0, 'peut_deverrouiller' => 0, 'peut_gerer_annees' => 0, 'peut_gerer_classes' => 0,
        ];
    }

    /** @return array<string, array{string}> */
    public static function allPermissions(): array
    {
        return array_combine(self::ALL, array_map(static fn (string $p): array => [$p], self::ALL));
    }

    #[DataProvider('allPermissions')]
    public function testLeProviseurATousLesDroits(string $permission): void
    {
        self::assertTrue(Permissions::can(self::admin(['role' => 'principal']), $permission));
    }

    #[DataProvider('allPermissions')]
    public function testUnAdminSansCaseCocheeNARien(string $permission): void
    {
        self::assertFalse(Permissions::can(self::admin(), $permission));
    }

    /** @return array<string, array{string, string}> */
    public static function checkboxes(): array
    {
        return [
            'publier'       => ['publier', 'peut_publier'],
            'deverrouiller' => ['deverrouiller', 'peut_deverrouiller'],
            'gerer_annees'  => ['gerer_annees', 'peut_gerer_annees'],
            'gerer_classes' => ['gerer_classes', 'peut_gerer_classes'],
        ];
    }

    #[DataProvider('checkboxes')]
    public function testUneCaseCocheeDonneExactementCeDroit(string $permission, string $column): void
    {
        $admin = self::admin([$column => 1]);
        foreach (self::ALL as $p) {
            self::assertSame($p === $permission, Permissions::can($admin, $p), "droit {$p} avec la case {$column}");
        }
    }

    public function testLesDroitsDuProviseurSontRefusesAuxAutresMemeAvecToutesLesCases(): void
    {
        $admin = self::admin(['peut_publier' => 1, 'peut_deverrouiller' => 1, 'peut_gerer_annees' => 1, 'peut_gerer_classes' => 1]);
        self::assertFalse(Permissions::can($admin, 'gerer_admins'));
        self::assertFalse(Permissions::can($admin, 'rouvrir_annees'));
    }

    public function testUnCompteDesactiveNARienMemeProviseur(): void
    {
        self::assertFalse(Permissions::can(self::admin(['role' => 'principal', 'actif' => 0]), 'publier'));
        self::assertFalse(Permissions::can(self::admin(['peut_publier' => 1, 'actif' => 0]), 'publier'));
    }

    public function testPersonneConnecteOuDroitInconnu(): void
    {
        self::assertFalse(Permissions::can(null, 'publier'));
        self::assertFalse(Permissions::can(self::admin(['role' => 'principal']), 'droit_qui_n_existe_pas'));
    }
}
