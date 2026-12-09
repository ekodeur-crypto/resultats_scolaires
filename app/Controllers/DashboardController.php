<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\View;
use App\Models\Stats;

/** Tableau de bord : chiffres généraux réellement présents dans la base. */
final class DashboardController
{
    public function index(): void
    {
        View::render('admin/dashboard', [
            'title'  => 'Tableau de bord',
            'active' => 'dashboard',
            'stats'  => Stats::dashboard(),
        ]);
    }
}
