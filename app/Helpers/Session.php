<?php
declare(strict_types=1);

namespace App\Helpers;

/**
 * Sessions PHP sécurisées : cookie HttpOnly + SameSite, mode strict (refuse les
 * identifiants de session inventés), dossier dédié, expiration par inactivité
 * et durée maximale. Messages "flash" : valables pour la requête SUIVANTE seulement.
 */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $cfg = config('app.session');
        $path = BASE_DIR . '/storage/sessions';
        if (!is_dir($path)) {
            @mkdir($path, 0700, true);
        }
        session_save_path($path);
        session_name($cfg['name']);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        session_set_cookie_params([
            'lifetime' => 0,                    // cookie supprimé à la fermeture du navigateur
            'path'     => '/',
            'secure'   => Http::isHttps(),      // true automatiquement en HTTPS
            'httponly' => true,                 // illisible par JavaScript (protège contre le vol par XSS)
            'samesite' => 'Lax',                // non envoyé par les requêtes POST venant d'autres sites
        ]);
        session_start();

        $now = time();
        $expired = (isset($_SESSION['_last_activity']) && $now - $_SESSION['_last_activity'] > $cfg['idle_timeout'])
            || (isset($_SESSION['_created']) && $now - $_SESSION['_created'] > $cfg['absolute_timeout']);
        if ($expired) {
            self::destroy();
            session_start();
        }
        $_SESSION['_created'] ??= $now;
        $_SESSION['_last_activity'] = $now;

        // Les messages flash de la requête précédente deviennent lisibles maintenant.
        $_SESSION['_flash_now'] = $_SESSION['_flash_next'] ?? [];
        unset($_SESSION['_flash_next']);
    }

    /** Nouvel identifiant de session (à appeler à la connexion : anti fixation de session). */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
        $_SESSION['_created'] = time();
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 3600, 'path' => $p['path'], 'domain' => $p['domain'],
                'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax',
            ]);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash_next'][$key] = $value;
    }

    public static function flashed(string $key, mixed $default = null): mixed
    {
        return $_SESSION['_flash_now'][$key] ?? $default;
    }
}
