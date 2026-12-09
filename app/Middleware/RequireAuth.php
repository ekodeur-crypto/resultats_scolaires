<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Session;
use App\Services\Auth;

/**
 * Exige un administrateur connecté (session valide ET compte toujours actif).
 * Tant que le mot de passe temporaire n'a pas été changé, seules les pages de
 * changement de mot de passe et de déconnexion restent accessibles.
 */
final class RequireAuth
{
    private const ALLOWED_WHEN_MUST_CHANGE = ['password/change', 'logout'];

    public function handle(string $route): void
    {
        $admin = Auth::admin();
        if ($admin === null) {
            Session::flash('error', 'Veuillez vous connecter pour continuer.');
            redirect('login');
        }
        if ((int) $admin['doit_changer_mdp'] === 1 && !in_array($route, self::ALLOWED_WHEN_MUST_CHANGE, true)) {
            Session::flash('info', 'Pour votre sécurité, choisissez un nouveau mot de passe avant de continuer.');
            redirect('password/change');
        }
    }
}
