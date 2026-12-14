<?php
use App\Helpers\DateFormat;
use App\Models\AnneeScolaire;
$canManage = can('gerer_annees');
$canReopen = can('rouvrir_annees');
$badge = ['courante' => 'badge-ok', 'non_courante' => 'badge-muted', 'cloturee' => 'badge-warning'];
?>
<link rel="stylesheet" href="<?= e(asset('css/annees.css')) ?>">

<div class="toolbar">
    <p class="muted">
        Année courante :
        <strong><?= $courante ? e($courante['libelle']) : 'aucune' ?></strong>
    </p>
    <?php if ($canManage): ?>
        <a class="btn btn-primary" href="<?= e(url('annees/create')) ?>">Nouvelle année scolaire</a>
    <?php endif; ?>
</div>

<section class="card card-flush">
<?php if (!$annees): ?>
    <p class="muted" style="padding:22px;margin:0">Aucune année scolaire n'est encore enregistrée.<?= $canManage ? ' Commencez par en ajouter une.' : '' ?></p>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Libellé</th><th>Début</th><th>Fin</th><th>Statut</th><th>Clôture</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($annees as $a): $st = AnneeScolaire::statut($a); ?>
                <tr class="<?= $st === 'courante' ? 'is-current-row' : '' ?>">
                    <td><strong><?= e($a['libelle']) ?></strong></td>
                    <td><?= e(DateFormat::fr($a['date_debut'])) ?></td>
                    <td><?= e(DateFormat::fr($a['date_fin'])) ?></td>
                    <td><span class="badge <?= e($badge[$st]) ?>"><?= e(AnneeScolaire::statutLabel($st)) ?></span></td>
                    <td class="small">
                        <?php if ($st === 'cloturee'): ?>
                            <?= e(DateFormat::frDateTime($a['cloturee_le'])) ?>
                            <?= $a['cloturee_par_nom'] ? '<br><span class="muted">par ' . e($a['cloturee_par_nom']) . '</span>' : '' ?>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td>
                        <div class="row-actions">
                            <a class="btn btn-outline btn-sm" href="<?= e(url('annees/show', ['id' => $a['id']])) ?>">Voir</a>
                            <?php if ($canManage && $st !== 'cloturee'): ?>
                                <a class="btn btn-outline btn-sm" href="<?= e(url('annees/edit', ['id' => $a['id']])) ?>">Modifier</a>
                                <?php if ($st !== 'courante'): ?>
                                    <a class="btn btn-primary btn-sm" href="<?= e(url('annees/activate', ['id' => $a['id']])) ?>">Activer</a>
                                <?php endif; ?>
                                <a class="btn btn-danger btn-sm" href="<?= e(url('annees/close', ['id' => $a['id']])) ?>">Clôturer</a>
                            <?php endif; ?>
                            <?php if ($canReopen && $st === 'cloturee'): ?>
                                <a class="btn btn-outline btn-sm" href="<?= e(url('annees/reopen', ['id' => $a['id']])) ?>">Rouvrir</a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</section>
<?php if (!$canManage): ?>
    <p class="muted small">Vous pouvez consulter les années scolaires. Pour en ajouter ou en modifier, demandez le droit « Gérer les années scolaires » au proviseur.</p>
<?php endif; ?>