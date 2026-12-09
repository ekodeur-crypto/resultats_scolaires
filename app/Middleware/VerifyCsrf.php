<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Csrf;
use App\Helpers\Http;

/** Rejette toute requête POST dont le jeton CSRF est absent ou faux. */
final class VerifyCsrf
{
    public function handle(string $route): void
    {
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            Http::abort(419);
        }
    }
}
