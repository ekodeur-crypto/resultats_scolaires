<?php
declare(strict_types=1);

namespace App\Services;

/**
 * POINT UNIQUE de vérification des droits.
 *
 *  - Le proviseur (role = 'principal') possède TOUS les droits connus.
 *  - Un administrateur ordinaire n'a que les droits cochés dans la base
 *    (colonnes peut_publier, peut_deverrouiller, peut_gerer_annees, peut_gerer_classes).
 *  - 'gerer_admins' et 'rouvrir_annees' sont réservés au proviseur.
 *  - Un droit inconnu est toujours refusé.
 *
 * Les données de l'administrateur sont relues dans la base à CHAQUE requête
 * (voir Auth::admin()) : retirer un droit ou désactiver un compte agit aussitôt.
 */
final class Permissions
{
    public const PUBLIER        = 'publier';
    public const DEVERROUILLER  = 'deverrouiller';
    public const GERER_ANNEES   = 'gerer_annees';     // ajouter, modifier, activer, clôturer une année
    public const GERER_CLASSES  = 'gerer_classes';    // ajouter, modifier, désactiver, réactiver une classe
    public const GERER_ADMINS   = 'gerer_admins';     // proviseur uniquement
    public const ROUVRIR_ANNEES = 'rouvrir_annees';   // proviseur uniquement

    /** Droit => colonne de la table admins */
    private const COLUMNS = [
        self::PUBLIER       => 'peut_publier',
        self::DEVERROUILLER => 'peut_deverrouiller',
        self::GERER_ANNEES  => 'peut_gerer_annees',
        self::GERER_CLASSES => 'peut_gerer_classes',
    ];

    /** Droits que seul le proviseur possède. */
    private const PRINCIPAL_ONLY = [self::GERER_ADMINS, self::ROUVRIR_ANNEES];

    public static function can(?array $admin, string $permission): bool
    {
        if ($admin === null || (int) ($admin['actif'] ?? 0) !== 1) {
            return false;
        }
        $principalOnly = in_array($permission, self::PRINCIPAL_ONLY, true);
        if (!$principalOnly && !isset(self::COLUMNS[$permission])) {
            return false;   // droit inconnu : refusé
        }
        if (($admin['role'] ?? '') === 'principal') {
            return true;
        }
        if ($principalOnly) {
            return false;
        }
        return (int) ($admin[self::COLUMNS[$permission]] ?? 0) === 1;
    }

    public static function isPrincipal(?array $admin): bool
    {
        return $admin !== null && ($admin['role'] ?? '') === 'principal';
    }
}