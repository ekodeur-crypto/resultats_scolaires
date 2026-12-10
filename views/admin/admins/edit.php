<?php
$isP  = $target['role'] === 'principal';
$self = (int) $target['id'] === (int) current_admin()["id"];
$temp = flashed('temp_password');
?>
<?php if ($temp): ?>
<div class="alert alert-warning" role="alert">
    <strong>Mot de passe temporaire de <?= e($temp['email']) ?></strong>
    <div class="secret-row">
        <code id="temp-password"><?= e($temp['password']) ?></code>
        <button type="button" class="btn btn-outline btn-sm" data-copy="temp-password">Copier</button>
    </div>
    <span class="small">Il n'est affiché qu'<strong>une seule fois</strong> : notez-le maintenant et transmettez-le de façon sûre. Il devra être changé à la première connexion.</span>
</div>
<?php endif; ?>

<div class="two-cols">
<section class="card">
    <h2 class="card-title">Informations et droits
        <span class="badge <?= $isP ? 'badge-primary' : 'badge-muted' ?>"><?= $isP ? 'Proviseur' : 'Administrateur' ?></span>
        <span class="badge <?= (int) $target['actif'] ? 'badge-ok' : 'badge-danger' ?>"><?= (int) $target['actif'] ? 'Actif' : 'Désactivé' ?></span>
    </h2>
    <form method="post" action="<?= e(url('admins/update')) ?>" class="form" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($target['id']) ?>">
        <div class="field"><label for="nom">Nom</label><input type="text" id="nom" name="nom" value="<?= e($target['nom']) ?>" maxlength="100" required></div>
        <div class="field"><label for="prenoms">Prénom(s)</label><input type="text" id="prenoms" name="prenoms" value="<?= e($target['prenoms']) ?>" maxlength="150" required></div>
        <div class="field"><label for="email">Adresse e-mail</label><input type="email" id="email" name="email" value="<?= e($target['email']) ?>" maxlength="190" required></div>
        <fieldset class="field fieldset">
            <legend>Droits particuliers</legend>
            <?php if ($isP): ?>
                <p class="muted small">Le proviseur possède automatiquement tous les droits.</p>
            <?php else: ?>
                <label class="check"><input type="checkbox" name="peut_publier" value="1" <?= (int) $target['peut_publier'] ? 'checked' : '' ?>> Publier les résultats</label>
                <label class="check"><input type="checkbox" name="peut_deverrouiller" value="1" <?= (int) $target['peut_deverrouiller'] ? 'checked' : '' ?>> Déverrouiller les notes après publication</label>
                <label class="check"><input type="checkbox" name="peut_gerer_classes" value="1" <?= (int) $target['peut_gerer_classes'] ? 'checked' : '' ?>> Gérer les classes</label>
                <label class="check"><input type="checkbox" name="peut_gerer_annees" value="1" <?= (int) $target['peut_gerer_annees'] ? 'checked' : '' ?>> Gérer les années scolaires</label>
            <?php endif; ?>
        </fieldset>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Enregistrer</button>
            <a class="btn btn-outline" href="<?= e(url('admins')) ?>">Retour à la liste</a>
        </div>
    </form>
</section>

<section class="card">
    <h2 class="card-title">Sécurité du compte</h2>
    <?php if ($isP || $self): ?>
        <p class="muted small">Le compte du proviseur ne peut être ni désactivé ni réinitialisé depuis cette page. Pour changer votre mot de passe, utilisez « Mon mot de passe ».</p>
    <?php else: ?>
        <form method="post" action="<?= e(url('admins/toggle')) ?>" class="form-inline" data-confirm="<?= (int) $target['actif'] ? 'Désactiver ce compte ?' : 'Réactiver ce compte ?' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($target['id']) ?>">
            <button type="submit" class="btn <?= (int) $target['actif'] ? 'btn-danger' : 'btn-primary' ?>"><?= (int) $target['actif'] ? 'Désactiver le compte' : 'Réactiver le compte' ?></button>
        </form>
        <hr>
        <form method="post" action="<?= e(url('admins/reset-password')) ?>" class="form-inline" data-confirm="Générer un nouveau mot de passe temporaire ? L'ancien ne fonctionnera plus.">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($target['id']) ?>">
            <button type="submit" class="btn btn-outline">Réinitialiser le mot de passe</button>
        </form>
    <?php endif; ?>
    <p class="small muted">Dernière connexion : <?= $target['derniere_connexion'] ? e($target['derniere_connexion']) : 'jamais' ?></p>
</section>
</div>