<?php
/** Barre latérale. Les entrées "Bientôt" sont les modules des prochains sprints (non cliquables). */
$link = static fn (string $key, string $route, string $label, string $icon) =>
    '<a class="nav-link' . ($active === $key ? ' is-active' : '') . '" href="' . e(url($route)) . '"' . ($active === $key ? ' aria-current="page"' : '') . '>'
    . '<span class="nav-icon" aria-hidden="true">' . $icon . '</span>' . e($label) . '</a>';
$soon = static fn (string $label, string $icon) =>
    '<span class="nav-link is-disabled" aria-disabled="true"><span class="nav-icon" aria-hidden="true">' . $icon . '</span>' . e($label) . '<span class="badge badge-muted">Bientôt</span></span>';
?>
<aside class="sidebar" id="sidebar" aria-label="Navigation principale">
    <div class="brand">
        <?php if ($brand['logo']): ?>
            <img class="brand-logo" src="<?= e(\App\Helpers\Http::basePath() . '/uploads/' . $brand['logo']) ?>" alt="">
        <?php else: ?>
            <span class="brand-mark" aria-hidden="true"><?= e($brand['mark']) ?></span>
        <?php endif; ?>
        <span class="brand-name"><?= e($brand['name']) ?></span>
    </div>
    <nav class="nav">
        <div class="nav-title">Général</div>
        <?= $link('dashboard', 'dashboard', 'Tableau de bord', '▦') ?>

        <div class="nav-title">Gestion scolaire</div>
        <?= $link('annees', 'annees', 'Années scolaires', '▣') ?>
        <?= $soon('Élèves', '☺') ?>
        <?= $link('classes', 'classes', 'Classes', '▤') ?>
        <?= $soon('Matières', '✎') ?>
        <?= $soon('Examens', '✓') ?>
        <?= $soon('Notes', '№') ?>
        <?= $soon('Publication', '⇪') ?>

        <div class="nav-title">Administration</div>
        <?php if (can('gerer_admins')): ?>
            <?= $link('admins', 'admins', 'Administrateurs', '⚙') ?>
        <?php endif; ?>
        <?= $link('password', 'password/change', 'Mon mot de passe', '🔒') ?>
    </nav>
</aside>