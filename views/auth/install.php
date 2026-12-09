<?php $old = flashed('old', []); ?>
<h1 class="auth-title">Création du compte du proviseur</h1>
<p class="muted">Ce compte est le compte principal : il a tous les droits et crée les autres administrateurs. Cette page ne sert qu'une seule fois.</p>
<form method="post" action="" class="form" novalidate autocomplete="off">
    <?= csrf_field() ?>
    <?php if (!empty($tokenRequired)): ?>
    <div class="field">
        <label for="install_token">Code d'installation (INSTALL_TOKEN du fichier .env)</label>
        <input type="password" id="install_token" name="install_token" required>
    </div>
    <?php endif; ?>
    <div class="field">
        <label for="nom">Nom</label>
        <input type="text" id="nom" name="nom" value="<?= e($old['nom'] ?? '') ?>" maxlength="100" required>
    </div>
    <div class="field">
        <label for="prenoms">Prénom(s)</label>
        <input type="text" id="prenoms" name="prenoms" value="<?= e($old['prenoms'] ?? '') ?>" maxlength="150" required>
    </div>
    <div class="field">
        <label for="email">Adresse e-mail</label>
        <input type="email" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" maxlength="190" required>
    </div>
    <div class="field">
        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" autocomplete="new-password" required>
        <small class="hint"><?= e(config('app.security.password_min_length')) ?> caractères minimum, avec au moins une lettre et un chiffre.</small>
    </div>
    <div class="field">
        <label for="password_confirm">Confirmer le mot de passe</label>
        <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required>
    </div>
    <button type="submit" class="btn btn-primary btn-block">Créer le compte principal</button>
</form>
