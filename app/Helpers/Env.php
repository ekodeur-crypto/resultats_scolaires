<?php
declare(strict_types=1);

namespace App\Helpers;

/**
 * Lecteur minimal du fichier .env (sans bibliothèque externe).
 * Format : CLE=valeur, une par ligne ; "#" commence un commentaire.
 */
final class Env
{
    /** @var array<string,string> */
    private static array $vars = [];

    public static function load(string $path): void
    {
        if (!is_file($path)) {
            return;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            $quoted = strlen($value) >= 2
                && (($value[0] === '"' && substr($value, -1) === '"') || ($value[0] === "'" && substr($value, -1) === "'"));
            if ($quoted) {
                $value = substr($value, 1, -1);
            } elseif (str_starts_with($value, '#')) {
                // "CLE=        # commentaire" : valeur VIDE (sinon le commentaire devenait la valeur,
                // et un APP_KEY oublié passait le contrôle de longueur avec un texte public).
                $value = '';
            } else {
                // commentaire en fin de ligne : "valeur   # commentaire"
                $pos = strpos($value, ' #');
                if ($pos !== false) {
                    $value = rtrim(substr($value, 0, $pos));
                }
            }
            self::$vars[$key] = $value;
        }
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        return array_key_exists($key, self::$vars) ? self::$vars[$key] : $default;
    }

    /** Remplace une valeur (utilisé par les tests pour viser la base de test). */
    public static function set(string $key, string $value): void
    {
        self::$vars[$key] = $value;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $v = self::get($key);
        if ($v === null || $v === '') {
            return $default;
        }
        return in_array(strtolower($v), ['1', 'true', 'yes', 'on', 'oui'], true);
    }

    public static function int(string $key, int $default = 0): int
    {
        $v = self::get($key);
        return ($v !== null && is_numeric($v)) ? (int) $v : $default;
    }
}
