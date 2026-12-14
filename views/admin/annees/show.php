<?php
use App\Helpers\DateFormat;
use App\Models\AnneeScolaire;
$st = AnneeScolaire::statut($annee);
$badge = ['courante' => 'badge-ok', 'non_courante' => 'badge-muted', 'cloturee' => 'badge-warning'];
$labels = [
    'annee_creee' => 'Année créée', 'annee_modifiee' => 'Année modifiée', 'annee_activee' => 'Définie comme année courante',
    'annee_cloturee' => 'Année clôturée', 'annee_rouverte' => 'Année rouverte',
];
?>
<link rel="stylesheet" href="<?= e(asset('css/annees.css')) ?>">

<div class="two-cols">
<section class="card">
    <h2 class="card-title">
        <?= e($annee['libelle']) ?>
        <span class="badge <?= e($badge[$st]) ?>"><?= e(AnneeScolaire::statutLabel($st)) ?></span>
    </h2>
    <dl class="dl">
        <dt>Date de début</dt><dd><?= e(DateFormat::fr($annee['date_debut'])) ?></dd>
        <dt>Date de fin</dt><dd><?= e(DateFormat::fr($annee['date_fin'])) ?></dd>
        <dt>Créée le</dt><dd><?= e(DateFormat::frDateTime($annee['created_at'])) ?></dd>
        <?php if ($st === 'cloturee'): ?>
            <dt>Clôturée le</dt><dd><?= e(DateFormat::frDateTime($annee['cloturee_le'])) ?><?= $annee['cloturee_par_nom'] ? ' par ' . e($annee['cloturee_par_nom']) : '' ?></dd>
        <?php endif; ?>
    </dl>
    <hr>
    <div class="actions">
        <a class="btn btn-outline" href="<?= e(url('annees')) ?>">Retour à la liste</a>
        <?php if (can('gerer_annees') && $st !== 'cloturee'): ?>
            <a class="btn btn-outline" href="<?= e(url('annees/edit', ['id' => $annee['id']])) ?>">Modifier</a>
            <?php if ($st !== 'courante'): ?>
                <a class="btn btn-primary" href="<?= e(url('annees/activate', ['id' => $annee['id']])) ?>">Activer</a>
            <?php endif; ?>
            <a class="btn btn-danger" href="<?= e(url('annees/close', ['id' => $annee['id']])) ?>">Clôturer</a>
        <?php endif; ?>
        <?php if (can('rouvrir_annees') && $st === 'cloturee'): ?>
            <a class="btn btn-outline" href="<?= e(url('annees/reopen', ['id' => $annee['id']])) ?>">Rouvrir</a>
        <?php endif; ?>
    </div>
</section>

<section class="card">
    <h2 class="card-title">Éléments rattachés à cette année</h2>
    <dl class="dl">
        <dt>Classes</dt><dd><?= e($counts['classes']) ?></dd>
        <dt>Élèves inscrits</dt><dd><?= e($counts['inscriptions']) ?></dd>
        <dt>Examens</dt><dd><?= e($counts['examens']) ?></dd>
        <dt>Classements non publiés</dt><dd><?= e($counts['non_publies']) ?></dd>
    </dl>
    <p class="muted small">Ces chiffres sont lus dans la base : ils resteront à 0 tant que les modules correspondants ne sont pas utilisés.</p>
</section>
</div>

<section class="card">
    <h2 class="card-title">Historique</h2>
    <?php if (!$history): ?>
        <p class="muted">Aucune opération enregistrée pour cette année.</p>
    <?php else: ?>
        <ul class="history">
        <?php foreach ($history as $h): $det = $h['details'] ? json_decode($h['details'], true) : []; ?>
            <li>
                <strong><?= e($labels[$h['action']] ?? $h['action']) ?></strong>
                <span class="when"> — <?= e(DateFormat::frDateTime($h['created_at'])) ?><?= $h['admin_nom'] ? ' · ' . e($h['admin_nom']) : '' ?></span>
                <?php if (!empty($det['motif'])): ?><br><span class="small">Motif : <?= e($det['motif']) ?></span><?php endif; ?>
                <?php if (!empty($det['ancienne_courante'])): ?><br><span class="small">Remplace l'année <?= e($det['ancienne_courante']) ?></span><?php endif; ?>
            </li>
        <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>