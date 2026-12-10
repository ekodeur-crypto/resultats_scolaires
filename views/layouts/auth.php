<?php
use App\Models\Parametre;
$brand = Parametre::branding();
?>
<!DOCTYPE html>
<html lang="fr" data-theme="<?= e(config('app.theme')) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title ?? 'Connexion') ?> — <?= e($brand['name']) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <?php require BASE_DIR . '/views/partials/brand_style.php'; ?>
</head>
<body class="auth-body">
    <main class="auth-wrap">
        <div class="auth-card">
            <div class="brand brand-center">
                <?php if ($brand['logo']): ?>
                    <img class="brand-logo" src="<?= e(\App\Helpers\Http::basePath() . '/uploads/' . $brand['logo']) ?>" alt="">
                <?php else: ?>
                    <span class="brand-mark" aria-hidden="true"><?= e($brand['mark']) ?></span>
                <?php endif; ?>
                <span class="brand-name"><?= e($brand['name']) ?></span>
            </div>
            <?php require BASE_DIR . '/views/partials/flash.php'; ?>
            <?= $content ?>
        </div>
        <p class="auth-foot">Espace réservé à l'administration</p>
    </main>
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>