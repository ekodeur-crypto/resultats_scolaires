<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Http;
use App\Helpers\Session;
use App\Helpers\View;
use App\Models\Admin;
use App\Models\PasswordReset;
use App\Services\AuditLog;
use App\Services\Auth;
use App\Services\LoginThrottle;
use App\Services\MailService;
use App\Services\PasswordPolicy;

/**
 * Mot de passe : « mot de passe oublié » (lien par e-mail), nouveau mot de passe via
 * ce lien, et changement par l'administrateur connecté (obligatoire après un mot de
 * passe temporaire).
 */
final class PasswordController
{
    // --- Mot de passe oublié -------------------------------------------------------

    public function showForgot(): void
    {
        View::render('auth/forgot', ['title' => 'Mot de passe oublié'], 'layouts/auth');
    }

    public function forgot(): void
    {
        $email = Admin::normalizeEmail((string) ($_POST['email'] ?? ''));

        // Même réponse dans TOUS les cas : on ne révèle jamais si l'adresse existe.
        Session::flash('success', "Si cette adresse correspond à un compte actif, un lien de réinitialisation vient d'être envoyé.");

        if (!LoginThrottle::isResetBlocked($email)) {
            LoginThrottle::recordResetRequest($email);   // compté même si le compte n'existe pas
            $admin = filter_var($email, FILTER_VALIDATE_EMAIL) ? Admin::findByEmail($email) : null;
            if ($admin !== null && (int) $admin['actif'] === 1) {
                $token = bin2hex(random_bytes(32));                  // 256 bits aléatoires
                PasswordReset::invalidateAllFor((int) $admin['id']);
                PasswordReset::create((int) $admin['id'], hash('sha256', $token));   // seul le hachage est stocké

                $link = Http::absoluteUrl('password/reset', ['token' => $token]);
                $minutes = (int) config('app.security.reset_token_minutes', 60);
                MailService::send(
                    $admin['email'],
                    'Réinitialisation de votre mot de passe',
                    "Bonjour {$admin['prenoms']},\n\nPour choisir un nouveau mot de passe, ouvrez ce lien (valable {$minutes} minutes, une seule utilisation) :\n\n{$link}\n\n"
                    . "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message : votre mot de passe reste inchangé."
                );
                AuditLog::log((int) $admin['id'], 'demande_reinit_mdp', 'admin', (int) $admin['id']);
            }
        }
        redirect('password/forgot');
    }

    // --- Nouveau mot de passe via le lien reçu par e-mail -----------------------------

    public function showReset(): void
    {
        $token = (string) ($_GET['token'] ?? '');
        if (!$this->validToken($token)) {
            Session::flash('error', 'Ce lien est invalide ou a expiré. Faites une nouvelle demande.');
            redirect('password/forgot');
        }
        View::render('auth/reset', ['title' => 'Nouveau mot de passe', 'token' => $token], 'layouts/auth');
    }

    public function reset(): void
    {
        $token = (string) ($_POST['token'] ?? '');
        $reset = $this->validToken($token);
        if (!$reset) {
            Session::flash('error', 'Ce lien est invalide ou a expiré. Faites une nouvelle demande.');
            redirect('password/forgot');
        }

        $new = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');
        $errors = PasswordPolicy::validate($new);
        if ($new !== $confirm) {
            $errors[] = 'Les deux mots de passe ne correspondent pas.';
        }
        if ($errors) {
            Session::flash('errors', $errors);
            redirect('password/reset', ['token' => $token]);
        }

        $adminId = (int) $reset['admin_id'];
        Admin::setPassword($adminId, Auth::hashPassword($new), false);
        PasswordReset::markUsed((int) $reset['id']);
        PasswordReset::invalidateAllFor($adminId);
        AuditLog::log($adminId, 'reinit_mdp_effectuee', 'admin', $adminId);

        Session::flash('success', 'Mot de passe modifié. Vous pouvez vous connecter.');
        redirect('login');
    }

    /** @return array{id:int,admin_id:int}|null */
    private function validToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return PasswordReset::findValid(hash('sha256', $token));
    }

    // --- Changement par l'administrateur connecté --------------------------------------

    public function showChange(): void
    {
        View::render('auth/change_password', [
            'title'  => 'Changer mon mot de passe',
            'active' => 'password',
            'forced' => (int) Auth::admin()['doit_changer_mdp'] === 1,
        ]);
    }

    public function change(): void
    {
        $admin = Auth::admin();
        $id = (int) $admin['id'];
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');

        $errors = [];
        $hash = Admin::findPasswordHash($id);
        if ($hash === null || !password_verify($current, $hash)) {
            $errors[] = 'Le mot de passe actuel est incorrect.';
        }
        $errors = array_merge($errors, PasswordPolicy::validate($new));
        if ($new !== $confirm) {
            $errors[] = 'Les deux nouveaux mots de passe ne correspondent pas.';
        }
        if ($current !== '' && $new === $current) {
            $errors[] = "Le nouveau mot de passe doit être différent de l'ancien.";
        }
        if ($errors) {
            Session::flash('errors', $errors);
            redirect('password/change');
        }

        Admin::setPassword($id, Auth::hashPassword($new), false);
        PasswordReset::invalidateAllFor($id);
        Session::regenerate();     // nouvel identifiant de session après un changement sensible
        Auth::refresh();
        AuditLog::log($id, 'mdp_modifie', 'admin', $id);

        Session::flash('success', 'Votre mot de passe a été modifié.');
        redirect('dashboard');
    }
}
