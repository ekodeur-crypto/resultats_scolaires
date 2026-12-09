<?php
declare(strict_types=1);

namespace App\Models;

use App\Helpers\Http;
use App\Services\Database;

/** Jetons de réinitialisation de mot de passe. Seul le hachage SHA-256 du jeton est stocké. */
final class PasswordReset
{
    public static function create(int $adminId, string $tokenHash): void
    {
        $minutes = (int) config('app.security.reset_token_minutes', 60);
        Database::run(
            'INSERT INTO admin_reinitialisations_mdp (admin_id, token_hash, expire_le, ip_demande) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE), ?)',
            [$adminId, $tokenHash, $minutes, Http::ipBinary()]
        );
    }

    /** Jeton valide = existant, non utilisé, non expiré, et compte actif. */
    public static function findValid(string $tokenHash): ?array
    {
        $row = Database::run(
            'SELECT r.id, r.admin_id FROM admin_reinitialisations_mdp r
             JOIN admins a ON a.id = r.admin_id
             WHERE r.token_hash = ? AND r.utilise_le IS NULL AND r.expire_le > NOW() AND a.actif = 1',
            [$tokenHash]
        )->fetch();
        return $row ?: null;
    }

    public static function markUsed(int $id): void
    {
        Database::run('UPDATE admin_reinitialisations_mdp SET utilise_le = NOW() WHERE id = ?', [$id]);
    }

    /** Invalide tous les liens en attente d'un administrateur (nouvelle demande, mot de passe changé...). */
    public static function invalidateAllFor(int $adminId): void
    {
        Database::run('UPDATE admin_reinitialisations_mdp SET utilise_le = NOW() WHERE admin_id = ? AND utilise_le IS NULL', [$adminId]);
    }
}
