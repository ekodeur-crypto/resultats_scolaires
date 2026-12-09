<?php
declare(strict_types=1);

namespace App\Services;

/**
 * POINT UNIQUE de vérification des droits.
 *
 *  - Le proviseur (role = 'principal') possède TOUS les droits connus.
 *  - Un administrateur ordinaire n'a que les droits cochés dans la base
 *    (colonnes peut_publier, peut_deverrouiller).
 *  - 'gerer_admins' (créer/modifier les comptes) est réservé au proviseur.
 *  - Un droit inconnu est toujours refusé.
 *
 * Les données de l'administrateur sont relues dans la base à CHAQUE requête
 * (voir Auth::admin()) : retirer un droit ou désactiver un compte agit aussitôt.
 */
final class Permissions
{
    public const PUBLIER       = 'publier';
    public const DEVERROUILLER = 'deverrouiller';
    public const GERER_ADMINS  = 'gerer_admins';

    /** Droit => colonne de la table admins */
    private const COLUMNS = [
        self::PUBLIER       => 'peut_publier',
        self::DEVERROUILLER => 'peut_deverrouiller',
    ];

    public static function can(?array $admin, string $permission): bool
    {
        if ($admin === null || (int) ($admin['actif'] ?? 0) !== 1) {
            return false;
        }
        $known = $permission === self::GERER_ADMINS || isset(self::COLUMNS[$permission]);
        if (!$known) {
            return false;
        }
        if (($admin['role'] ?? '') === 'principal') {
            return true;
        }
        if ($permission === self::GERER_ADMINS) {
            return false;
        }
        return (int) ($admin[self::COLUMNS[$permission]] ?? 0) === 1;
    }

    public static function isPrincipal(?array $admin): bool
    {
        return $admin !== null && ($admin['role'] ?? '') === 'principal';
    }
}
