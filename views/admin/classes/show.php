<?php
$fmt = static function (?string $d): string {
    $t = $d ? strtotime($d) : false;
    return $t ? date('d/m/Y \à H:i', $t) : '—';
};
$on = (int) $classe['actif'] === 1;
$canManage = can('gerer_classes');
$labels = ['classe_creee' => 'Classe créée', 'classe_modifiee' => 'Classe modifiée', 'classe_desactivee' => 'Classe désactivée', 'classe_reactivee' => 'Classe réactivée'];
?>
<link rel="stylesheet" href="<?= e(asset('css/classes.css')) ?>">

<div class="two-cols">
<section class="card">
    <h2 class="card-title">
        <?= e($classe['nom']) ?>
        <span class="badge <?= $on ? 'badge-ok' : 'badge-warning' ?>"><?= $on ? 'Active' : 'Désactivée' ?></span>
    </h2>
    <dl class="dl">
        <dt>Description</dt><dd><?= $classe['description'] !== null ? e($classe['description']) : '—' ?></dd>
        <dt>Créée le</dt><dd><?= e($fmt($classe['created_at'])) ?><?= $classe['cree_par_nom'] ? ' par ' . e($classe['cree_par_nom']) : '' ?></dd>
        <?php if (!$on): ?><dt>Désactivée le</dt><dd><?= e($fmt($classe['desactivee_le'])) ?></dd><?php endif; ?>
        <dt>Données associées</dt><dd class="muted">Aucune pour le moment (années, élèves et matières seront rattachés aux prochains sprints).</dd>
    </dl>
    <hr>
    <div class="actions">
        <a class="btn btn-outline" href="<?= e(url('classes')) ?>">Retour à la liste</a>
        <?php if ($canManage): ?>
            <a class="btn btn-outline" href="<?= e(url('classes/edit', ['id' => $classe['id']])) ?>">Modifier</a>
            <form method="post" action="<?= e(url($on ? 'classes/deactivate' : 'classes/reactivate')) ?>" class="form-inline"
                  data-confirm="<?= $on ? 'Désactiver cette classe ? Elle ne sera pas supprimée.' : 'Réactiver cette classe ?' ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= e($classe['id']) ?>">
                <button type="submit" class="btn <?= $on ? 'btn-danger' : 'btn-primary' ?>"><?= $on ? 'Désactiver' : 'Réactiver' ?></button>
            </form>
        <?php endif; ?>
    </div>
</section>

<section class="card">
    <h2 class="card-title">Historique</h2>
    <?php if (!$history): ?>
        <p class="muted">Aucune opération enregistrée.</p>
    <?php else: ?>
        <ul class="history">
        <?php foreach ($history as $h): ?>
            <li>
                <strong><?= e($labels[$h['action']] ?? $h['action']) ?></strong>
                <span class="when"> — <?= e($fmt($h['created_at'])) ?><?= $h['admin_nom'] ? ' · ' . e($h['admin_nom']) : '' ?></span>
            </li>
        <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
</div>