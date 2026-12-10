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
use App\Controllers\ClasseController;
use App\Controllers\AnneeScolaireController;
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

    // --- Années scolaires (sprint 3.1) ---------------------------------------------------
    // Consultation : tout administrateur connecté. Gestion : droit 'gerer_annees'.
    // La réouverture d'une année clôturée est réservée au proviseur ('rouvrir_annees').
    ['GET',  'annees',          [AnneeScolaireController::class, 'index'],          ['auth']],
    ['GET',  'annees/show',     [AnneeScolaireController::class, 'show'],           ['auth']],
    ['GET',  'annees/create',   [AnneeScolaireController::class, 'create'],         ['auth', 'perm:gerer_annees']],
    ['POST', 'annees/store',    [AnneeScolaireController::class, 'store'],          ['auth', 'perm:gerer_annees']],
    ['GET',  'annees/edit',     [AnneeScolaireController::class, 'edit'],           ['auth', 'perm:gerer_annees']],
    ['POST', 'annees/update',   [AnneeScolaireController::class, 'update'],         ['auth', 'perm:gerer_annees']],
    ['GET',  'annees/activate', [AnneeScolaireController::class, 'confirmActivate'], ['auth', 'perm:gerer_annees']],
    ['POST', 'annees/activate', [AnneeScolaireController::class, 'activate'],       ['auth', 'perm:gerer_annees']],
    ['GET',  'annees/close',    [AnneeScolaireController::class, 'confirmClose'],   ['auth', 'perm:gerer_annees']],
    ['POST', 'annees/close',    [AnneeScolaireController::class, 'close'],          ['auth', 'perm:gerer_annees']],
    ['GET',  'annees/reopen',   [AnneeScolaireController::class, 'confirmReopen'],  ['auth', 'perm:rouvrir_annees']],
    ['POST', 'annees/reopen',   [AnneeScolaireController::class, 'reopen'],         ['auth', 'perm:rouvrir_annees']],

    // --- Gestion des administrateurs : réservée au proviseur ----------------------
    ['GET',  'admins',                [AdminController::class, 'index'],         ['auth', 'perm:gerer_admins']],
    ['GET',  'admins/create',         [AdminController::class, 'create'],        ['auth', 'perm:gerer_admins']],
    ['POST', 'admins/store',          [AdminController::class, 'store'],         ['auth', 'perm:gerer_admins']],
    ['GET',  'admins/edit',           [AdminController::class, 'edit'],          ['auth', 'perm:gerer_admins']],
    ['POST', 'admins/update',         [AdminController::class, 'update'],        ['auth', 'perm:gerer_admins']],
    ['POST', 'admins/toggle',         [AdminController::class, 'toggle'],        ['auth', 'perm:gerer_admins']],
    ['POST', 'admins/reset-password', [AdminController::class, 'resetPassword'], ['auth', 'perm:gerer_admins']],

        // --- Classes (sprint 3.2.1) ----------------------------------------------------------
    // Consultation : tout administrateur connecté. Gestion : droit 'gerer_classes'.
    ['GET',  'classes',            [ClasseController::class, 'index'],      ['auth']],
    ['GET',  'classes/show',       [ClasseController::class, 'show'],       ['auth']],
    ['GET',  'classes/create',     [ClasseController::class, 'create'],     ['auth', 'perm:gerer_classes']],
    ['POST', 'classes/store',      [ClasseController::class, 'store'],      ['auth', 'perm:gerer_classes']],
    ['GET',  'classes/edit',       [ClasseController::class, 'edit'],       ['auth', 'perm:gerer_classes']],
    ['POST', 'classes/update',     [ClasseController::class, 'update'],     ['auth', 'perm:gerer_classes']],
    ['POST', 'classes/deactivate', [ClasseController::class, 'deactivate'], ['auth', 'perm:gerer_classes']],
    ['POST', 'classes/reactivate', [ClasseController::class, 'reactivate'], ['auth', 'perm:gerer_classes']],

    
];
