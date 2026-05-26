<?php
require_once __DIR__ . '/inc/auth.php';
require_login();
$pageTitle = 'Notifications';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'read_all';
    if ($action === 'read_all') {
        $pdo->prepare('UPDATE notifications SET read_at = NOW() WHERE user_id = ?')->execute([current_user_id()]);
        redirect_with('notifications.php', 'Notifications marquees comme lues.');
    }
    if ($action === 'delete_one') {
        $pdo->prepare('DELETE FROM notifications WHERE id = ? AND user_id = ?')->execute([(int) $_POST['id'], current_user_id()]);
        redirect_with('notifications.php', 'Notification supprimee.');
    }
    if ($action === 'delete_read') {
        $pdo->prepare('DELETE FROM notifications WHERE user_id = ? AND read_at IS NOT NULL')->execute([current_user_id()]);
        redirect_with('notifications.php', 'Notifications lues supprimees.');
    }
    if ($action === 'delete_all') {
        $pdo->prepare('DELETE FROM notifications WHERE user_id = ?')->execute([current_user_id()]);
        redirect_with('notifications.php', 'Toutes les notifications ont ete supprimees.');
    }
}

$stmt = $pdo->prepare('SELECT n.*, t.title task_title FROM notifications n LEFT JOIN tasks t ON t.id = n.task_id WHERE n.user_id = ? ORDER BY n.created_at DESC LIMIT 100');
$stmt->execute([current_user_id()]);
$notifications = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | TaskPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<input type="checkbox" id="checkbox">
<div class="app-shell">
    <?php include __DIR__ . '/inc/nav.php'; ?>
    <main class="main">
        <?php include __DIR__ . '/inc/header.php'; ?>
        <?php if ($flash = flash()): ?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
        <section class="panel">
            <div class="panel-head">
                <h2>Centre de notifications</h2>
                <div class="toolbar-actions">
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="read_all">
                        <button class="btn subtle" type="submit">Tout lire</button>
                    </form>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete_read">
                        <button class="btn subtle" type="submit">Supprimer lues</button>
                    </form>
                    <form method="post" onsubmit="return confirm('Supprimer toutes les notifications ?');">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete_all">
                        <button class="btn danger" type="submit">Tout supprimer</button>
                    </form>
                </div>
            </div>
            <div class="notification-list">
                <?php foreach ($notifications as $notification): ?>
                    <article class="notification-row <?= $notification['read_at'] ? '' : 'unread' ?>">
                        <a href="<?= $notification['task_id'] ? 'task_view.php?id=' . (int) $notification['task_id'] : '#' ?>">
                            <i class="fa fa-bell"></i>
                            <span><strong><?= e($notification['title']) ?></strong><small><?= e($notification['body']) ?></small></span>
                            <em><?= e($notification['created_at']) ?></em>
                        </a>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="delete_one">
                            <input type="hidden" name="id" value="<?= (int) $notification['id'] ?>">
                            <button class="icon-btn danger-icon" type="submit" title="Supprimer">
                                <i class="fa fa-trash"></i>
                            </button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
</div>
<script src="js/app.js"></script>
</body>
</html>
