<?php
$cards = [
    ['Élèves',            $stats['eleves'],        'Enregistrés dans la base'],
    ['Classes',           $stats['classes'],       'Toutes années confondues'],
    ['Examens',           $stats['examens'],       'Toutes années confondues'],
    ['Administrateurs',   $stats['admins_actifs'], 'Comptes actifs'],
];
?>
<p class="muted">
    Année scolaire courante :
    <strong><?= $stats['annee_courante'] !== null ? e($stats['annee_courante']) : 'non définie' ?></strong>
</p>
<section class="grid-stats" aria-label="Chiffres généraux">
    <?php foreach ($cards as [$label, $value, $hint]): ?>
    <article class="stat">
        <span class="stat-label"><?= e($label) ?></span>
        <span class="stat-value"><?= e($value) ?></span>
        <span class="stat-hint"><?= e($hint) ?></span>
    </article>
    <?php endforeach; ?>
</section>
<section class="card">
    <h2 class="card-title">Espace de travail</h2>
    <p class="muted">La gestion des élèves, des classes, des matières, des examens, des notes et de la publication des résultats sera ajoutée aux prochaines étapes. Ces rubriques apparaissent déjà dans le menu, grisées.</p>
</section>
