<?php
use App\Helpers\DateFormat;
$id = (int) $annee['id'];
$isCurrent = (int) $annee['est_courante'] === 1;
?>
<link rel="stylesheet" href="<?= e(asset('css/annees.css')) ?>">

<section class="card card-narrow">

<?php if ($action === 'activate'): ?>
    <p class="muted">Vous allez changer l'année scolaire courante. Elle sert de référence pour les prochains modules (classes, inscriptions, examens).</p>
    <div class="swap">
        <div class="swap-box">
            <span class="swap-label">Année courante actuelle</span>
            <span class="swap-value"><?= $courante ? e($courante['libelle']) : 'Aucune' ?></span>
        </div>
        <span class="swap-arrow" aria-hidden="true">→</span>
        <div class="swap-box is-new">
            <span class="swap-label">Nouvelle année courante</span>
            <span class="swap-value"><?= e($annee['libelle']) ?></span>
        </div>
    </div>
    <p class="small muted">
        Du <?= e(DateFormat::fr($annee['date_debut'])) ?> au <?= e(DateFormat::fr($annee['date_fin'])) ?>
        · <?= e($counts['classes']) ?> classe(s), <?= e($counts['inscriptions']) ?> élève(s) inscrit(s), <?= e($counts['examens']) ?> examen(s).
    </p>
    <?php if ($courante): ?>
        <div class="alert alert-info">L'année <?= e($courante['libelle']) ?> ne sera pas clôturée : elle restera ouverte, simplement plus courante.</div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('annees/activate')) ?>" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($id) ?>">
        <label class="check"><input type="checkbox" name="confirm" value="1" required> Je confirme le changement d'année courante.</label>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Activer l'année <?= e($annee['libelle']) ?></button>
            <a class="btn btn-outline" href="<?= e(url('annees')) ?>">Annuler</a>
        </div>
    </form>

<?php elseif ($action === 'close'): ?>
    <p class="muted">Vous allez clôturer l'année scolaire <strong><?= e($annee['libelle']) ?></strong> (du <?= e(DateFormat::fr($annee['date_debut'])) ?> au <?= e(DateFormat::fr($annee['date_fin'])) ?>).</p>
    <ul class="checklist">
        <li>Une année clôturée n'est plus modifiable librement : seul le proviseur peut la rouvrir, avec un motif.</li>
        <li>Elle ne peut pas être l'année courante.</li>
        <li>L'opération est enregistrée dans le journal.</li>
    </ul>
    <?php if ($isCurrent): ?>
        <div class="alert alert-warning"><strong>Cette année est l'année courante.</strong> Après la clôture, il n'y aura plus d'année courante tant qu'une autre n'est pas activée.</div>
    <?php endif; ?>
    <?php if ($counts['non_publies'] > 0): ?>
        <div class="alert alert-warning"><?= e($counts['non_publies']) ?> classement(s) d'examen de cette année ne sont pas encore publiés.</div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('annees/close')) ?>" class="form" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($id) ?>">
        <div class="field">
            <label for="confirm_libelle">Pour confirmer, retapez le libellé : <strong><?= e($annee['libelle']) ?></strong></label>
            <input type="text" id="confirm_libelle" name="confirm_libelle" maxlength="9" required autofocus>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-danger">Clôturer l'année <?= e($annee['libelle']) ?></button>
            <a class="btn btn-outline" href="<?= e(url('annees')) ?>">Annuler</a>
        </div>
    </form>

<?php else: /* reopen */ ?>
    <p class="muted">L'année <strong><?= e($annee['libelle']) ?></strong> est clôturée<?= $annee['cloturee_le'] ? ' depuis le ' . e(DateFormat::frDateTime($annee['cloturee_le'])) : '' ?>. La rouvrir la rend de nouveau modifiable ; elle ne devient pas l'année courante.</p>
    <form method="post" action="<?= e(url('annees/reopen')) ?>" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($id) ?>">
        <div class="field">
            <label for="motif">Motif de la réouverture (obligatoire, conservé dans le journal)</label>
            <textarea id="motif" name="motif" maxlength="500" required></textarea>
        </div>
        <label class="check"><input type="checkbox" name="confirm" value="1" required> Je confirme la réouverture de cette année.</label>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Rouvrir l'année <?= e($annee['libelle']) ?></button>
            <a class="btn btn-outline" href="<?= e(url('annees')) ?>">Annuler</a>
        </div>
    </form>
<?php endif; ?>

</section>