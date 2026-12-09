<div class="error-box">
    <div class="error-code"><?= e($code) ?></div>
    <h1 class="auth-title"><?= e($title) ?></h1>
    <p class="muted"><?= e($message) ?></p>
    <?php if (!empty($detail)): ?><p class="alert alert-info"><?= e($detail) ?></p><?php endif; ?>
    <p><a class="btn btn-primary" href="<?= e(url('dashboard')) ?>">Retour à l'accueil</a></p>
</div>
