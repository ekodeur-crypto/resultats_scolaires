<?php
declare(strict_types=1);

/**
 * Fonctions globales utilisables partout (surtout dans les vues).
 */

use App\Helpers\Csrf;
use App\Helpers\Http;
use App\Helpers\Session;
use App\Services\Auth;
use App\Services\Permissions;

/** Lit la configuration : config('app.session.name'). Renvoie $default si absente. */
function config(string $key, mixed $default = null): mixed
{
    static $cache = [];
    $parts = explode('.', $key);
    $file = array_shift($parts);
    if (!isset($cache[$file])) {
        $path = BASE_DIR . '/config/' . $file . '.php';
        $cache[$file] = is_file($path) ? require $path : [];
    }
    $value = $cache[$file];
    foreach ($parts as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** Échappe une valeur avant affichage HTML (protection XSS). À utiliser pour TOUT ce qui s'affiche. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL d'un fichier du dossier public/assets. */
function asset(string $path): string
{
    return Http::basePath() . '/assets/' . ltrim($path, '/');
}

/** URL d'une route : url('admins/edit', ['id' => 3]). */
function url(string $route = 'dashboard', array $params = []): string
{
    return Http::basePath() . '/' . Http::routePath($route, $params);
}

function redirect(string $route, array $params = []): never
{
    Http::redirect(url($route, $params));
}

function csrf_field(): string
{
    return Csrf::field();
}

/** Message flash (valable pour une seule page) : flash('success'). */
function flashed(string $key, mixed $default = null): mixed
{
    return Session::flashed($key, $default);
}

function current_admin(): ?array
{
    return Auth::admin();
}

/** L'administrateur connecté possède-t-il ce droit ? can('publier') */
function can(string $permission): bool
{
    return Permissions::can(Auth::admin(), $permission);
}

/** Assombrit une couleur hexadécimale (#rrggbb) : sert à dériver la couleur "foncée" du thème. */
function darken_hex(string $hex, float $amount = 0.18): string
{
    $hex = ltrim($hex, '#');
    $rgb = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    $out = '';
    foreach ($rgb as $c) {
        $out .= str_pad(dechex((int) ($c * (1 - $amount))), 2, '0', STR_PAD_LEFT);
    }
    return '#' . $out;
}
