<?php
declare(strict_types=1);

// Raccourci : /login.php affiche la page de connexion (même code que index.php?r=login).
$_GET['r'] = 'login';
require __DIR__ . '/index.php';
