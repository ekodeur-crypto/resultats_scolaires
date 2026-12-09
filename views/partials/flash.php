<?php
/** Messages affichés une seule fois : succès, erreur, info, liste d'erreurs de validation. */
$flashSuccess = flashed('success');
$flashError   = flashed('error');
$flashInfo    = flashed('info');
$flashErrors  = flashed('errors', []);
?>
<?php if ($flashSuccess): ?><div class="alert alert-success" role="status"><?= e($flashSuccess) ?></div><?php endif; ?>
<?php if ($flashInfo): ?><div class="alert alert-info" role="status"><?= e($flashInfo) ?></div><?php endif; ?>
<?php if ($flashError): ?><div class="alert alert-danger" role="alert"><?= e($flashError) ?></div><?php endif; ?>
<?php if ($flashErrors): ?>
<div class="alert alert-danger" role="alert">
    <strong>Veuillez corriger :</strong>
    <ul><?php foreach ($flashErrors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>
