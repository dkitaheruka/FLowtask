<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$navItems = is_admin()
    ? [
        ['index.php', 'fa-chart-line', 'Dashboard'],
        ['user.php', 'fa-users', 'Utilisateurs'],
        ['create_task.php', 'fa-plus', 'Nouvelle tache'],
        ['tasks.php', 'fa-list-check', 'Toutes les taches'],
        ['notifications.php', 'fa-bell', 'Notifications'],
    ]
    : [
        ['index.php', 'fa-chart-line', 'Mon dashboard'],
        ['tasks.php', 'fa-list-check', 'Mes taches'],
        ['notifications.php', 'fa-bell', 'Notifications'],
    ];
?>
<nav class="side-bar" role="navigation" aria-label="Navigation principale">
    <div class="brand">
        <div class="brand-mark">TP</div>
        <div>
            <strong>TaskPro</strong>
            <span><?= is_admin() ? 'Administration' : 'Espace utilisateur' ?></span>
        </div>
    </div>
    <div class="user-p">
        <img src="img/user-profile.png" alt="Profil">
        <h4><?= e($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Utilisateur') ?></h4>
        <span><?= is_admin() ? 'Administrateur' : 'Utilisateur' ?></span>
    </div>
    <ul>
        <?php foreach ($navItems as [$href, $icon, $label]): ?>
            <li class="<?= $currentPage === $href ? 'active' : '' ?>">
                <a href="<?= e($href) ?>">
                    <i class="fa <?= e($icon) ?>" aria-hidden="true"></i>
                    <span><?= e($label) ?></span>
                </a>
            </li>
        <?php endforeach; ?>
        <li>
            <a href="logout.php">
                <i class="fa fa-right-from-bracket" aria-hidden="true"></i>
                <span>Deconnexion</span>
            </a>
        </li>
    </ul>
</nav>
