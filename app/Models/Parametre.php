<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Identité de l'établissement.
 * Ordre de priorité pour chaque information :
 *   1. la table `parametres` (si une valeur y est saisie, par exemple depuis une future page de réglages) ;
 *   2. le fichier config/etablissement.php (source officielle actuelle) ;
 *   3. APP_NAME du fichier .env.
 * Si la base est indisponible, on utilise le fichier de configuration.
 */
final class Parametre
{
    private static ?array $all = null;

    public static function all(): array
    {
        if (self::$all === null) {
            try {
                self::$all = Database::run('SELECT cle, valeur FROM parametres')->fetchAll(\PDO::FETCH_KEY_PAIR);
            } catch (\Throwable $e) {
                self::$all = [];
            }
        }
        return self::$all;
    }

    /** Éléments d'identité prêts à afficher (la couleur est validée : elle est injectée dans le CSS). */
    public static function branding(): array
    {
        $cfg = config('etablissement', []);
        $db = self::all();

        $pick = static function (string $dbKey, string $cfgKey) use ($db, $cfg): string {
            $value = trim((string) ($db[$dbKey] ?? ''));
            return $value !== '' ? $value : trim((string) ($cfg[$cfgKey] ?? ''));
        };

        $name = $pick('etablissement_nom', 'nom_complet');
        if ($name === '') {
            $name = $pick('etablissement_nom', 'nom');
        }
        if ($name === '') {
            $name = (string) config('app.name');
        }
        $sigle = $pick('etablissement_sigle', 'sigle');
        $logo  = $pick('logo_chemin', 'logo');
        $color = $pick('couleur_principale', 'couleur_principale');

        $markSource = $sigle !== '' ? $sigle : $name;

        return [
            'name'      => $name,                                   // nom complet (titres, menu, connexion)
            'sigle'     => $sigle,
            'mark'      => mb_strtoupper(mb_substr($markSource, 0, 1)),   // lettre du pastille quand il n'y a pas de logo
            'logo'      => $logo !== '' ? basename($logo) : null,
            'color'     => preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : null,
            'adresse'   => $pick('adresse', 'adresse'),
            'telephone' => $pick('telephone', 'telephone'),
            'email'     => $pick('email_contact', 'email'),
        ];
    }
}