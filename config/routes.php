<?php
/**
 * TABLE DES ROUTES : une ligne = une page ou une action.
 *   [méthode HTTP, route, [Contrôleur, méthode], [middlewares]]
 *
 * Une route s'appelle avec  index.php?r=<route>  (ex. index.php?r=admins/create).
 * Middlewares disponibles :
 *   'guest'            réservé aux visiteurs non connectés
 *   'auth'             exige une session administrateur valide
 *   'perm:<droit>'     exige un droit précis (vérifié côté serveur, à chaque requête)
 * Les requêtes POST sont toujours protégées par le jeton CSRF.
 */

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\PasswordController;

return [
    // --- Authentification ---------------------------------------------------
    ['GET',  'login',  [AuthController::class, 'showLogin'],  ['guest']],
    ['POST', 'login',  [AuthController::class, 'login'],      ['guest']],
    ['POST', 'logout', [AuthController::class, 'logout'],     ['auth']],
    ['GET',  'logout', [AuthController::class, 'logoutGet'],  []],

    // --- Mot de passe ---------------------------------------------------------
    ['GET',  'password/forgot', [PasswordController::class, 'showForgot'], ['guest']],
    ['POST', 'password/forgot', [PasswordController::class, 'forgot'],     ['guest']],
    ['GET',  'password/reset',  [PasswordController::class, 'showReset'],  []],
    ['POST', 'password/reset',  [PasswordController::class, 'reset'],      []],
    ['GET',  'password/change', [PasswordController::class, 'showChange'], ['auth']],
    ['POST', 'password/change', [PasswordController::class, 'change'],     ['auth']],

    // --- Tableau de bord --------------------------------------------------------
    ['GET', 'dashboard', [DashboardController::class, 'index'], ['auth']],

    // --- Gestion des administrateurs : réservée au proviseur ----------------------
    ['GET',  'admins',                [AdminController::class, 'index'],         ['auth', 'perm:gerer_admins']],
    ['GET',  'admins/create',         [AdminController::class, 'create'],        ['auth', 'perm:gerer_admins']],
    ['POST', 'admins/store',          [AdminController::class, 'store'],         ['auth', 'perm:gerer_admins']],
    ['GET',  'admins/edit',           [AdminController::class, 'edit'],          ['auth', 'perm:gerer_admins']],
    ['POST', 'admins/update',         [AdminController::class, 'update'],        ['auth', 'perm:gerer_admins']],
    ['POST', 'admins/toggle',         [AdminController::class, 'toggle'],        ['auth', 'perm:gerer_admins']],
    ['POST', 'admins/reset-password', [AdminController::class, 'resetPassword'], ['auth', 'perm:gerer_admins']],
];
