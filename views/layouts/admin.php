<?php
use App\Models\Parametre;
$brand  = Parametre::branding();
$me     = current_admin();
$active = $active ?? '';
?>
<!DOCTYPE html>
<html lang="fr" data-theme="<?= e(config('app.theme')) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title ?? 'Administration') ?> — <?= e($brand['name']) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <?php require BASE_DIR . '/views/partials/brand_style.php'; ?>
</head>
<body>
<div class="app" id="app">
    <?php require BASE_DIR . '/views/partials/sidebar.php'; ?>
    <div class="app-main">
        <?php require BASE_DIR . '/views/partials/topbar.php'; ?>
        <main class="content" id="main">
            <h1 class="page-title"><?= e($title ?? '') ?></h1>
            <?php require BASE_DIR . '/views/partials/flash.php'; ?>
            <?= $content ?>
        </main>
    </div>
    <div class="sidebar-backdrop" data-toggle-sidebar></div>
</div>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
