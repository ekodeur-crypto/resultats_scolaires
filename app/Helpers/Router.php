<?php
declare(strict_types=1);

namespace App\Helpers;

use App\Middleware\RequireAuth;
use App\Middleware\RequireGuest;
use App\Middleware\RequirePermission;
use App\Middleware\VerifyCsrf;

/**
 * Routeur minimal : lit ?r=<route>, trouve la ligne correspondante dans
 * config/routes.php, exécute les middlewares puis la méthode du contrôleur.
 */
final class Router
{
    public static function dispatch(array $routes): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $path = trim((string) ($_GET['r'] ?? 'dashboard'), '/');
        if ($path === '') {
            $path = 'dashboard';
        }
        if (!preg_match('#^[a-z0-9/_-]+$#', $path)) {
            Http::abort(404);
        }

        $found = null;
        $pathExists = false;
        foreach ($routes as $route) {
            if ($route[1] === $path) {
                $pathExists = true;
                if ($route[0] === $method) {
                    $found = $route;
                    break;
                }
            }
        }
        if ($found === null) {
            Http::abort($pathExists ? 405 : 404);
        }

        [, , $handler, $middlewares] = $found;
        foreach ($middlewares as $spec) {
            self::runMiddleware($spec, $path);
        }
        if ($method === 'POST') {
            (new VerifyCsrf())->handle($path);   // toute requête POST exige un jeton CSRF valide
        }

        [$class, $action] = $handler;
        (new $class())->$action();
    }

    private static function runMiddleware(string $spec, string $path): void
    {
        [$name, $arg] = array_pad(explode(':', $spec, 2), 2, null);
        match ($name) {
            'guest' => (new RequireGuest())->handle($path),
            'auth'  => (new RequireAuth())->handle($path),
            'perm'  => (new RequirePermission($arg ?? ''))->handle($path),
            default => throw new \LogicException('Middleware inconnu : ' . $name),
        };
    }
}
