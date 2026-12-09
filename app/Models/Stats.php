<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/** Chiffres du tableau de bord : uniquement des données réelles de la base. */
final class Stats
{
    public static function dashboard(): array
    {
        $count = static fn (string $table): int => (int) Database::run("SELECT COUNT(*) FROM {$table}")->fetchColumn();
        $year = Database::run('SELECT libelle FROM annees_scolaires WHERE est_courante = 1')->fetchColumn();

        return [
            'eleves'        => $count('eleves'),
            'classes'       => $count('classes'),
            'examens'       => $count('examens'),
            'admins_actifs' => Admin::countActive(),
            'annee_courante' => $year === false ? null : (string) $year,
        ];
    }
}
