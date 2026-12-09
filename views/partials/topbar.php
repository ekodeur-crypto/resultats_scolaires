<header class="topbar">
    <button type="button" class="icon-btn menu-btn" data-toggle-sidebar aria-label="Ouvrir ou fermer le menu" aria-controls="sidebar">☰</button>
    <div class="topbar-spacer"></div>
    <div class="user">
        <div class="user-info">
            <span class="user-name"><?= e($me['prenoms'] . ' ' . $me['nom']) ?></span>
            <span class="user-role"><?= $me['role'] === 'principal' ? 'Proviseur' : 'Administrateur' ?></span>
        </div>
        <form method="post" action="<?= e(url('logout')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline btn-sm">Déconnexion</button>
        </form>
    </div>
</header>
