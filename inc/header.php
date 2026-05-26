<?php
$unreadCount = isset($pdo) ? fetch_value($pdo, 'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [current_user_id()]) : 0;
?>
<header class="topbar">
    <label class="icon-btn" for="checkbox" title="Menu">
        <i class="fa fa-bars" aria-hidden="true"></i>
    </label>
    <div>
        <p class="eyebrow">TaskPro Enterprise</p>
        <h1><?= e($pageTitle ?? 'Dashboard') ?></h1>
    </div>
    <div class="topbar-actions">
        <button class="icon-btn theme-toggle" type="button" title="Theme clair/sombre">
            <i class="fa fa-moon" aria-hidden="true"></i>
        </button>
        <a class="notification-pill" href="notifications.php" aria-label="Notifications">
            <i class="fa fa-bell" aria-hidden="true"></i>
            <span><?= $unreadCount ?></span>
        </a>
    </div>
</header>
