<?php $isEdit = $classe !== null; ?>
<link rel="stylesheet" href="<?= e(asset('css/classes.css')) ?>">

<section class="card card-narrow">
    <form method="post" action="<?= e(url($isEdit ? 'classes/update' : 'classes/store')) ?>" class="form" novalidate>
        <?= csrf_field() ?>
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= e($classe['id']) ?>"><?php endif; ?>
        <div class="field">
            <label for="nom">Nom de la classe</label>
            <input type="text" id="nom" name="nom" value="<?= e($values['nom'] ?? '') ?>" maxlength="80" placeholder="Exemple : Terminale D1" required autofocus>
            <small class="hint">2 à 80 caractères. Chaque nom est unique (« terminale d1 » et « Terminale D1 » sont le même nom).</small>
        </div>
        <div class="field">
            <label for="description">Description (facultative)</label>
            <input type="text" id="description" name="description" value="<?= e($values['description'] ?? '') ?>" maxlength="255">
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Enregistrer les modifications' : 'Créer la classe' ?></button>
            <a class="btn btn-outline" href="<?= e($isEdit ? url('classes/show', ['id' => $classe['id']]) : url('classes')) ?>">Annuler</a>
        </div>
    </form>
</section>