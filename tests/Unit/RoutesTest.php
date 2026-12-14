<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Permissions;
use PHPUnit\Framework\TestCase;

/**
 * Cohérence de config/routes.php. Aurait détecté le droit 'gerer_classes' utilisé
 * par les routes mais inconnu de Permissions (personne, même le proviseur, n'y avait accès).
 */
final class RoutesTest extends TestCase
{
    private static function routes(): array
    {
        return require BASE_DIR . '/config/routes.php';
    }

    public function testChaqueDroitDesRoutesEstConnuEtAccordeAuProviseur(): void
    {
        $principal = ['id' => 1, 'role' => 'principal', 'actif' => 1];
        foreach (self::routes() as [$method, $path, , $middlewares]) {
            foreach ($middlewares as $m) {
                if (str_starts_with($m, 'perm:')) {
                    self::assertTrue(
                        Permissions::can($principal, substr($m, 5)),
                        "Route {$method} {$path} : droit « " . substr($m, 5) . ' » inconnu de App\Services\Permissions'
                    );
                }
            }
        }
    }

    public function testChaqueRouteMeneAUneMethodeQuiExiste(): void
    {
        foreach (self::routes() as [$method, $path, [$class, $action]]) {
            self::assertTrue(method_exists($class, $action), "Route {$method} {$path} : {$class}::{$action}() n'existe pas");
        }
    }

    public function testMiddlewaresConnusEtPasDeDoublon(): void
    {
        $seen = [];
        foreach (self::routes() as [$method, $path, , $middlewares]) {
            self::assertContains($method, ['GET', 'POST']);
            self::assertArrayNotHasKey("{$method} {$path}", $seen, "Route en double : {$method} {$path}");
            $seen["{$method} {$path}"] = true;
            foreach ($middlewares as $m) {
                self::assertMatchesRegularExpression('/^(auth|guest|perm:[a-z_]+)$/', $m, "Route {$method} {$path}");
            }
        }
    }

    public function testLesPagesDeGestionExigentUneConnexion(): void
    {
        foreach (self::routes() as [$method, $path, , $middlewares]) {
            if (array_filter($middlewares, static fn (string $m): bool => str_starts_with($m, 'perm:'))) {
                self::assertSame('auth', $middlewares[0], "Route {$method} {$path} : 'auth' doit précéder 'perm:'");
            }
        }
    }
}
