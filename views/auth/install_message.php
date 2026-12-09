<h1 class="auth-title"><?= e($title) ?></h1>
<p class="<?= $state === 'done' ? 'alert alert-success' : 'muted' ?>"><?= e($message) ?></p>
<?php if ($state === 'done'): ?>
<p><a class="btn btn-primary btn-block" href="<?= e(url('login')) ?>">Aller à la connexion</a></p>
<?php endif; ?>
