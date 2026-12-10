<?php
use App\Helpers\Http;
$canManage = can('gerer_classes');
$tab = static fn (string $key, string $label, int $n) =>
    '<a class="tab' . ($statut === $key ? ' is-active' : '') . '" href="' . e(url('classes', array_filter(['q' => $q, 'statut' => $key === 'toutes' ? '' : $key]))) . '">'
    . e($label) . ' (' . $n . ')</a>';
?>
<link rel="stylesheet" href="<?= e(asset('css/classes.css')) ?>">

<div class="toolbar">
    <p class="muted">Classes de l'établissement. Une classe n'est jamais supprimée : elle se désactive.</p>
    <?php if ($canManage): ?>
        <a class="btn btn-primary" href="<?= e(url('classes/create')) ?>">Nouvelle classe</a>
    <?php endif; ?>
</div>

<div class="filters">
    <form method="get" action="<?= e(Http::basePath() . '/index.php') ?>" role="search">
        <input type="hidden" name="r" value="classes">
        <?php if ($statut !== 'toutes'): ?><input type="hidden" name="statut" value="<?= e($statut) ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= e($q) ?>" maxlength="80" placeholder="Rechercher une classe par son nom" aria-label="Rechercher une classe">
        <button type="submit" class="btn btn-outline">Rechercher</button>
        <?php if ($q !== ''): ?><a class="btn btn-outline" href="<?= e(url('classes', $statut !== 'toutes' ? ['statut' => $statut] : [])) ?>">Effacer</a><?php endif; ?>
    </form>
    <div class="tabs">
        <?= $tab('toutes', 'Toutes', $counts['actives'] + $counts['desactivees']) ?>
        <?= $tab('actives', 'Actives', $counts['actives']) ?>
        <?= $tab('desactivees', 'Désactivées', $counts['desactivees']) ?>
    </div>
</div>

<section class="card card-flush">
<?php if (!$classes): ?>
    <p class="muted empty">
        <?php if ($q !== '' || $statut !== 'toutes'): ?>Aucune classe ne correspond à votre recherche.
        <?php else: ?>Aucune classe n'est encore enregistrée.<?= $canManage ? ' Commencez par en ajouter une.' : '' ?><?php endif; ?>
    </p>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Classe</th><th>Description</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($classes as $c): $on = (int) $c['actif'] === 1; ?>
                <tr class="<?= $on ? '' : 'is-inactive-row' ?>">
                    <td><strong><?= e($c['nom']) ?></strong></td>
                    <td><?= $c['description'] !== null ? e($c['description']) : '—' ?></td>
                    <td><span class="badge <?= $on ? 'badge-ok' : 'badge-warning' ?>"><?= $on ? 'Active' : 'Désactivée' ?></span></td>
                    <td>
                        <div class="row-actions">
                            <a class="btn btn-outline btn-sm" href="<?= e(url('classes/show', ['id' => $c['id']])) ?>">Voir</a>
                            <?php if ($canManage): ?>
                                <a class="btn btn-outline btn-sm" href="<?= e(url('classes/edit', ['id' => $c['id']])) ?>">Modifier</a>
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