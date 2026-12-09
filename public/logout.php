<?php
declare(strict_types=1);

// Raccourci : /logout.php. La déconnexion exige une requête POST avec jeton CSRF
// (le bouton "Déconnexion" de la barre supérieure) ; un simple lien ne déconnecte pas.
$_GET['r'] = 'logout';
require __DIR__ . '/index.php';
