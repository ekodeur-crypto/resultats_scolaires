<?php $isEdit = $mode === 'edit'; ?>
<link rel="stylesheet" href="<?= e(asset('css/annees.css')) ?>">

<section class="card card-narrow">
    <p class="muted">
        <?= $isEdit
            ? "Modifiez le libellé et les dates. Le statut (courante, clôturée) se change depuis la liste."
            : "La nouvelle année sera créée « non courante » : vous pourrez l'activer ensuite depuis la liste." ?>
    </p>
    <form method="post" action="<?= e(url($isEdit ? 'annees/update' : 'annees/store')) ?>" class="form" novalidate>
        <?= csrf_field() ?>
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= e($annee['id']) ?>"><?php endif; ?>

        <div class="field">
            <label for="libelle">Libellé</label>
            <input type="text" id="libelle" name="libelle" value="<?= e($values['libelle'] ?? '') ?>" maxlength="9" placeholder="2026-2027" required autofocus>
            <small class="hint">Deux années qui se suivent, séparées par un tiret (exemple : 2026-2027). Chaque libellé est unique.</small>
        </div>
        <div class="field">
            <label for="date_debut">Date de début</label>
            <input type="date" id="date_debut" name="date_debut" value="<?= e($values['date_debut'] ?? '') ?>" required>
        </div>
        <div class="field">
            <label for="date_fin">Date de fin</label>
            <input type="date" id="date_fin" name="date_fin" value="<?= e($values['date_fin'] ?? '') ?>" required>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Enregistrer les modifications' : "Créer l'année scolaire" ?></button>
            <a class="btn btn-outline" href="<?= e(url('annees')) ?>">Annuler</a>
        </div>
    </form>
</section>