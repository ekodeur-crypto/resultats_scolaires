<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Identité de l'établissement (table parametres). Le nom, le logo et la couleur
 * seront fournis plus tard : en leur absence, on affiche des valeurs neutres.
 * Si la base est indisponible, on retombe aussi sur les valeurs neutres.
 */
final class Parametre
{
    private static ?array $all = null;

    public static function all(): array
    {
        if (self::$all === null) {
            try {
                self::$all = Database::run('SELECT cle, valeur FROM parametres')->fetchAll(\PDO::FETCH_KEY_PAIR);
            } catch (\Throwable) {
                self::$all = [];
            }
        }
        return self::$all;
    }

    /** Éléments d'identité prêts à afficher (couleur validée : elle est injectée dans le CSS). */
    public static function branding(): array
    {
        $p = self::all();
        $color = (string) ($p['couleur_principale'] ?? '');
        return [
            'name'  => ($p['etablissement_nom'] ?? '') !== '' ? (string) $p['etablissement_nom'] : (string) config('app.name'),
            'logo'  => ($p['logo_chemin'] ?? '') !== '' ? basename((string) $p['logo_chemin']) : null,
            'color' => preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : null,
        ];
    }
}
