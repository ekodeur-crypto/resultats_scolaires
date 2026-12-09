<h1 class="auth-title">Nouveau mot de passe</h1>
<p class="muted">Choisissez un mot de passe d'au moins <?= e(config('app.security.password_min_length')) ?> caractères, avec au moins une lettre et un chiffre.</p>
<form method="post" action="<?= e(url('password/reset')) ?>" class="form" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="field">
        <label for="password">Nouveau mot de passe</label>
        <input type="password" id="password" name="password" autocomplete="new-password" required autofocus>
    </div>
    <div class="field">
        <label for="password_confirm">Confirmer le mot de passe</label>
        <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required>
    </div>
    <button type="submit" class="btn btn-primary btn-block">Enregistrer</button>
</form>
