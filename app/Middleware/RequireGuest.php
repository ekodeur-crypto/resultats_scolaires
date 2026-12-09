<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Services\Auth;

/** Pages réservées aux visiteurs (connexion...) : un administrateur déjà connecté va au tableau de bord. */
final class RequireGuest
{
    public function handle(string $route): void
    {
        if (Auth::check()) {
            redirect('dashboard');
        }
    }
}
