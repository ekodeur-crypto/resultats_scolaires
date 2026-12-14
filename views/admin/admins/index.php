<div class="toolbar">
    <p class="muted">Seul le proviseur peut créer et gérer les comptes administrateurs.</p>
    <a class="btn btn-primary" href="<?= e(url('admins/create')) ?>">Nouvel administrateur</a>
</div>
<section class="card card-flush">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Droits</th><th>Statut</th><th>Dernière connexion</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($admins as $a): $isP = $a['role'] === 'principal'; ?>
                <tr>
                    <td><strong><?= e($a['nom']) ?></strong> <?= e($a['prenoms']) ?></td>
                    <td><?= e($a['email']) ?></td>
                    <td><span class="badge <?= $isP ? 'badge-primary' : 'badge-muted' ?>"><?= $isP ? 'Proviseur' : 'Administrateur' ?></span></td>
                    <td>
                        <?php if ($isP): ?><span class="badge badge-ok">Tous les droits</span>
                        <?php else: ?>
                            <?php if ((int) $a['peut_publier']): ?><span class="badge badge-ok">Publier</span><?php endif; ?>
                            <?php if ((int) $a['peut_deverrouiller']): ?><span class="badge badge-ok">Déverrouiller</span><?php endif; ?>
                            <?php if ((int) $a['peut_gerer_annees']): ?><span class="badge badge-ok">Années scolaires</span><?php endif; ?>
                            <?php if ((int) $a['peut_gerer_classes']): ?><span class="badge badge-ok">Classes</span><?php endif; ?>
                            <?php if (!(int) $a['peut_publier'] && !(int) $a['peut_deverrouiller'] && !(int) $a['peut_gerer_annees'] && !(int) $a['peut_gerer_classes']): ?><span class="muted small">Aucun droit spécial</span><?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge <?= (int) $a['actif'] ? 'badge-ok' : 'badge-danger' ?>"><?= (int) $a['actif'] ? 'Actif' : 'Désactivé' ?></span></td>
                    <td class="small"><?= $a['derniere_connexion'] ? e($a['derniere_connexion']) : '—' ?></td>
                    <td class="right"><a class="btn btn-outline btn-sm" href="<?= e(url('admins/edit', ['id' => $a['id']])) ?>">Modifier</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>