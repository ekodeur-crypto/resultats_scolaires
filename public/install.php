<?php
declare(strict_types=1);

/**
 * Création du PREMIER compte (le proviseur). Voir App\Controllers\InstallController.
 * Ne fonctionne que si INSTALL_ENABLED=true, qu'aucun proviseur n'existe et que
 * storage/installed.lock est absent. Le fichier tente de se supprimer après usage.
 */
require __DIR__ . '/../app/bootstrap.php';

(new \App\Controllers\InstallController())->handle(__FILE__);
