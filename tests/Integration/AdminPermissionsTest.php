<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Models\Admin;
use App\Services\Permissions;

final class AdminPermissionsTest extends DatabaseTestCase
{
    public function testLesDroitsEnregistresSontReconnus(): void
    {
        $id = self::createAdmin(['peut_gerer_classes' => 1]);
        $admin = Admin::findById($id);
        self::assertTrue(Permissions::can($admin, 'gerer_classes'));
        self::assertFalse(Permissions::can($admin, 'gerer_annees'));

        Admin::updatePermissions($id, false, false, true, false);
        $admin = Admin::findById($id);
        self::assertFalse(Permissions::can($admin, 'gerer_classes'));
        self::assertTrue(Permissions::can($admin, 'gerer_annees'));
    }

    public function testUnSeulProviseurPossible(): void
    {
        Admin::createPrincipal('Un', 'Proviseur', 'p1@test.local', 'x');
        $this->expectException(\PDOException::class);
        Admin::createPrincipal('Deux', 'Proviseur', 'p2@test.local', 'x');
    }
}
