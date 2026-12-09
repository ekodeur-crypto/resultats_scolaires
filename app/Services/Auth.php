<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\Http;
use App\Helpers\Session;
use App\Models\Admin;

/**
 * Connexion / déconnexion des administrateurs.
 *
 * Étapes de Auth::attempt() :
 *   1. refus si trop d'échecs récents (LoginThrottle) ;
 *   2. recherche du compte par e-mail ;
 *   3. password_verify() — toujours exécuté, même si le compte n'existe pas, avec un
 *      faux hachage, pour que le temps de réponse ne révèle pas l'existence du compte ;
 *   4. compte actif obligatoire ;
 *   5. succès : nouvel identifiant de session, date de dernière connexion, audit.
 */
final class Auth
{
    /** Hachage factice (aucun vrai mot de passe) utilisé quand l'e-mail est inconnu. */
    private const DUMMY_HASH = '$2y$10$CGAYWmsSb2QVTWWd4AuLce3DypH8ehuUoD6oj12BZnVsesUyhJCcm';

    private static ?array $admin = null;
    private static bool $loaded = false;

    /** @return array{ok:bool, error:?string, must_change:bool} */
    public static function attempt(string $email, string $password): array
    {
        $generic = 'Adresse e-mail ou mot de passe incorrect.';

        if (LoginThrottle::isLoginBlocked($email)) {
            AuditLog::log(null, 'connexion_bloquee', 'admin', null, ['email_ref' => substr(LoginThrottle::ref($email), 0, 12)]);
            return ['ok' => false, 'error' => 'Trop de tentatives de connexion. Veuillez réessayer dans quelques minutes.', 'must_change' => false];
        }

        $admin = filter_var($email, FILTER_VALIDATE_EMAIL) ? Admin::findForLogin($email) : null;
        $passwordOk = password_verify($password, $admin['mot_de_passe_hash'] ?? self::DUMMY_HASH);

        if ($admin === null || !$passwordOk || (int) $admin['actif'] !== 1) {
            $reason = $admin === null ? 'compte_inconnu' : (!$passwordOk ? 'mot_de_passe_incorrect' : 'compte_inactif');
            LoginThrottle::recordLoginFailure($email);
            AuditLog::log(
                $admin ? (int) $admin['id'] : null,
                'connexion_echec',
                'admin',
                $admin ? (int) $admin['id'] : null,
                ['raison' => $reason, 'email_ref' => substr(LoginThrottle::ref($email), 0, 12)]
            );
            return ['ok' => false, 'error' => $generic, 'must_change' => false];
        }

        // --- Succès ---
        Session::regenerate();            // anti fixation de session
        unset($_SESSION['_csrf']);        // nouveau jeton CSRF pour la nouvelle session
        $_SESSION['admin_id'] = (int) $admin['id'];

        if (password_needs_rehash($admin['mot_de_passe_hash'], PASSWORD_DEFAULT)) {
            Admin::setPassword((int) $admin['id'], self::hashPassword($password), (bool) $admin['doit_changer_mdp']);
        }
        Admin::touchLogin((int) $admin['id']);
        LoginThrottle::clearLoginFailures($email);
        AuditLog::log((int) $admin['id'], 'connexion_reussie', 'admin', (int) $admin['id']);

        self::$loaded = false;            // forcer le rechargement de l'administrateur
        return ['ok' => true, 'error' => null, 'must_change' => (bool) $admin['doit_changer_mdp']];
    }

    /**
     * Administrateur connecté, relu dans la base à chaque requête (droits et statut
     * toujours à jour). Renvoie null si personne n'est connecté ou si le compte a été désactivé.
     */
    public static function admin(): ?array
    {
        if (self::$loaded) {
            return self::$admin;
        }
        self::$loaded = true;
        $id = $_SESSION['admin_id'] ?? null;
        if (!$id) {
            return self::$admin = null;
        }
        $admin = Admin::findById((int) $id);
        if ($admin === null || (int) $admin['actif'] !== 1) {
            unset($_SESSION['admin_id']);
            return self::$admin = null;
        }
        return self::$admin = $admin;
    }

    public static function check(): bool
    {
        return self::admin() !== null;
    }

    public static function logout(): void
    {
        $admin = self::admin();
        if ($admin !== null) {
            AuditLog::log((int) $admin['id'], 'deconnexion', 'admin', (int) $admin['id']);
        }
        self::$admin = null;
        self::$loaded = true;
        Session::destroy();
    }

    /** Recharge l'administrateur après une modification de son compte. */
    public static function refresh(): void
    {
        self::$loaded = false;
    }

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);   // bcrypt/argon2 avec sel automatique
    }
}
