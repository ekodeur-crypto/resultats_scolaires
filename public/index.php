<?php
declare(strict_types=1);

/**
 * POINT D'ENTRÉE UNIQUE de l'application.
 * Toutes les pages passent par ici : index.php?r=<route> (voir config/routes.php).
 */

require __DIR__ . '/../app/bootstrap.php';

\App\Helpers\Router::dispatch(require BASE_DIR . '/config/routes.php');
