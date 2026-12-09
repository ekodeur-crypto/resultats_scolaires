<h1 class="auth-title">Mot de passe oublié</h1>
<p class="muted">Saisissez votre adresse e-mail : si elle correspond à un compte actif, vous recevrez un lien pour choisir un nouveau mot de passe.</p>
<form method="post" action="<?= e(url('password/forgot')) ?>" class="form" novalidate>
    <?= csrf_field() ?>
    <div class="field">
        <label for="email">Adresse e-mail</label>
        <input type="email" id="email" name="email" autocomplete="username" required autofocus>
    </div>
    <button type="submit" class="btn btn-primary btn-block">Envoyer le lien</button>
</form>
<p class="center small"><a href="<?= e(url('login')) ?>">Retour à la connexion</a></p>
