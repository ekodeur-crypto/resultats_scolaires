<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\Http;

/**
 * Limitation des tentatives (anti force brute), stockée dans tentatives_auth.
 * L'adresse e-mail saisie n'est jamais stockée en clair : seulement une empreinte
 * HMAC (clé APP_KEY). Les adresses inconnues sont donc limitées elles aussi,
 * sans que la réponse révèle si le compte existe.
 */
final class LoginThrottle
{
    public const LOGIN_FAIL  = 'admin_connexion_echec';
    public const LOGIN_OK    = 'admin_connexion_ok';
    public const RESET_REQ   = 'admin_demande_reinit';

    /** Empreinte de l'e-mail (aussi utilisée comme référence dans le journal d'audit). */
    public static function ref(string $email): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($email)), (string) config('app.key'));
    }

    public static function isLoginBlocked(string $email): bool
    {
        $s = config('app.security');
        return self::count(self::LOGIN_FAIL, $s['login_window_minutes'], $email) >= $s['login_max_attempts']
            || self::count(self::LOGIN_FAIL, $s['login_window_minutes'], null) >= $s['login_max_attempts_ip'];
    }

    public static function recordLoginFailure(string $email): void
    {
        self::record(self::LOGIN_FAIL, $email);
    }

    /** Après une connexion réussie, on efface les échecs de cette adresse. */
    public static function clearLoginFailures(string $email): void
    {
        Database::run('DELETE FROM tentatives_auth WHERE evenement = ? AND email_hash = ?', [self::LOGIN_FAIL, self::ref($email)]);
    }

    public static function isResetBlocked(string $email): bool
    {
        $s = config('app.security');
        return self::count(self::RESET_REQ, $s['reset_window_minutes'], $email) >= $s['reset_max_per_email']
            || self::count(self::RESET_REQ, $s['reset_window_minutes'], null) >= $s['reset_max_per_ip'];
    }

    public static function recordResetRequest(string $email): void
    {
        self::record(self::RESET_REQ, $email);
    }

    /** Compte les événements récents, pour cet e-mail (si fourni) ou, sinon, pour cette IP. */
    private static function count(string $event, int $minutes, ?string $email): int
    {
        if ($email !== null) {
            $stmt = Database::run(
                'SELECT COUNT(*) FROM tentatives_auth WHERE evenement = ? AND email_hash = ? AND created_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)',
                [$event, self::ref($email), $minutes]
            );
        } else {
            $stmt = Database::run(
                'SELECT COUNT(*) FROM tentatives_auth WHERE evenement = ? AND ip = ? AND created_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)',
                [$event, Http::ipBinary(), $minutes]
            );
        }
        return (int) $stmt->fetchColumn();
    }

    private static function record(string $event, string $email): void
    {
        Database::run('INSERT INTO tentatives_auth (email_hash, ip, evenement) VALUES (?, ?, ?)', [self::ref($email), Http::ipBinary(), $event]);
        // Nettoyage occasionnel (1 fois sur 50) des lignes de plus de 2 jours.
        if (random_int(1, 50) === 1) {
            Database::run('DELETE FROM tentatives_auth WHERE created_at < DATE_SUB(NOW(), INTERVAL 2 DAY)');
        }
    }
}
