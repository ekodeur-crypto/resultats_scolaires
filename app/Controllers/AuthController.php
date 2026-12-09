<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Session;
use App\Helpers\View;
use App\Models\Admin;
use App\Services\Auth;

/** Pages de connexion et de déconnexion. */
final class AuthController
{
    public function showLogin(): void
    {
        View::render('auth/login', ['title' => 'Connexion'], 'layouts/auth');
    }

    public function login(): void
    {
        $email = Admin::normalizeEmail((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $result = Auth::attempt($email, $password);
        if (!$result['ok']) {
            // Message générique : ne dit jamais si l'e-mail existe. Le mot de passe n'est pas conservé.
            Session::flash('error', $result['error']);
            Session::flash('old', ['email' => $email]);
            redirect('login');
        }
        redirect($result['must_change'] ? 'password/change' : 'dashboard');
    }

    public function logout(): void
    {
        Auth::logout();
        // Après destruction de la session, il faut en rouvrir une pour afficher le message.
        \App\Helpers\Session::start();
        Session::flash('success', 'Vous êtes déconnecté.');
        redirect('login');
    }

    /** Une déconnexion par simple lien (GET) est refusée : elle pourrait être déclenchée par un site tiers. */
    public function logoutGet(): void
    {
        redirect('dashboard');
    }
}
