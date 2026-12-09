<?php $old = flashed('old', []); ?>
<h1 class="auth-title">Connexion</h1>
<p class="muted">Accédez à l'espace d'administration.</p>
<form method="post" action="<?= e(url('login')) ?>" class="form" novalidate>
    <?= csrf_field() ?>
    <div class="field">
        <label for="email">Adresse e-mail</label>
        <input type="email" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" autocomplete="username" required autofocus>
    </div>
    <div class="field">
        <label for="password">Mot de passe</label>
        <div class="input-group">
            <input type="password" id="password" name="password" autocomplete="current-password" required>
            <button type="button" class="btn btn-outline btn-sm" data-toggle-password="password" aria-label="Afficher ou masquer le mot de passe">Afficher</button>
        </div>
    </div>
    <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
</form>
<p class="center small"><a href="<?= e(url('password/forgot')) ?>">Mot de passe oublié ?</a></p>
