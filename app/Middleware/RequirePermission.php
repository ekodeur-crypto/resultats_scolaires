<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Http;
use App\Services\AuditLog;
use App\Services\Auth;
use App\Services\Permissions;

/**
 * Exige un droit précis (route 'perm:gerer_admins'). Le contrôle se fait côté serveur
 * à chaque requête : taper l'URL à la main ne contourne rien. Les refus sont journalisés.
 */
final class RequirePermission
{
    public function __construct(private string $permission)
    {
    }

    public function handle(string $route): void
    {
        $admin = Auth::admin();
        if (!Permissions::can($admin, $this->permission)) {
            AuditLog::log($admin ? (int) $admin['id'] : null, 'acces_refuse', 'route', null, ['route' => $route, 'droit' => $this->permission]);
            Http::abort(403);
        }
    }
}
