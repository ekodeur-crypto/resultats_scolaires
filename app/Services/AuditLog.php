<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\Http;
use App\Helpers\Logger;

/**
 * Journalisation des actions sensibles dans la table journal_audit.
 *
 * Utilisation :
 *   AuditLog::log($adminId, 'admin_cree', 'admin', $nouvelId, ['email' => '...']);
 *
 * Les clés sensibles (mot de passe, jeton, code...) sont supprimées automatiquement
 * des détails. Une panne du journal ne doit jamais bloquer l'application.
 */
final class AuditLog
{
    private const FORBIDDEN_KEYS = ['password', 'mot_de_passe', 'motdepasse', 'mdp', 'token', 'jeton', 'code', 'secret', 'hash'];

    public static function log(?int $adminId, string $action, string $entite, ?int $entiteId = null, array $details = []): void
    {
        try {
            $details = self::sanitize($details);
            Database::run(
                'INSERT INTO journal_audit (admin_id, action, entite, entite_id, details, ip) VALUES (?, ?, ?, ?, ?, ?)',
                [
                    $adminId,
                    $action,
                    $entite,
                    $entiteId,
                    $details ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                    Http::ipBinary(),
                ]
            );
        } catch (\Throwable $e) {
            Logger::error('Journal d\'audit indisponible : ' . $e->getMessage(), ['action' => $action]);
        }
    }

    private static function sanitize(array $details): array
    {
        foreach ($details as $key => $value) {
            $lower = strtolower((string) $key);
            foreach (self::FORBIDDEN_KEYS as $forbidden) {
                if (str_contains($lower, $forbidden)) {
                    unset($details[$key]);
                    continue 2;
                }
            }
            if (is_array($value)) {
                $details[$key] = self::sanitize($value);
            }
        }
        return $details;
    }
}
