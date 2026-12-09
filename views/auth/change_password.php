<?php if (!empty($forced)): ?>
<div class="alert alert-info">Vous utilisez un mot de passe temporaire : choisissez maintenant un mot de passe personnel pour accéder au reste de la plateforme.</div>
<?php endif; ?>
<section class="card card-narrow">
    <form method="post" action="<?= e(url('password/change')) ?>" class="form" novalidate>
        <?= csrf_field() ?>
        <div class="field">
            <label for="current_password">Mot de passe actuel<?= !empty($forced) ? ' (le mot de passe temporaire)' : '' ?></label>
            <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
        </div>
        <div class="field">
            <label for="password">Nouveau mot de passe</label>
            <input type="password" id="password" name="password" autocomplete="new-password" required>
            <small class="hint"><?= e(config('app.security.password_min_length')) ?> caractères minimum, avec au moins une lettre et un chiffre.</small>
        </div>
        <div class="field">
            <label for="password_confirm">Confirmer le nouveau mot de passe</label>
            <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required>
        </div>
        <button type="submit" class="btn btn-primary">Modifier mon mot de passe</button>
    </form>
</section>
