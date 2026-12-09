<?php
declare(strict_types=1);

namespace App\Helpers;

/**
 * Protection CSRF : un jeton secret par session est glissé dans chaque formulaire.
 * Un site pirate ne peut pas le connaître, donc ne peut pas forger de requête POST valide.
 */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function verify(?string $token): bool
    {
        return is_string($token) && $token !== '' && hash_equals(self::token(), $token);
    }
}
