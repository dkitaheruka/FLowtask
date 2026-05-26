<?php
require_once __DIR__ . '/inc/auth.php';
require_login();

$pageTitle = is_admin() ? 'Dashboard administrateur' : 'Dashboard utilisateur';
$userId = current_user_id();

if (is_admin()) {
    $stats = [
        'users' => fetch_value($pdo, 'SELECT COUNT(*) FROM users'),
        'in_progress' => fetch_value($pdo, "SELECT COUNT(*) FROM tasks WHERE status = 'in_progress'"),
        'completed' => fetch_value($pdo, "SELECT COUNT(*) FROM tasks WHERE status IN ('completed', 'validated')"),
        'overdue' => fetch_value($pdo, "SELECT COUNT(*) FROM tasks WHERE due_date < CURDATE() AND status NOT IN ('completed', 'validated')"),
    ];
    $recent = $pdo->query('SELECT al.*, u.full_name FROM activity_logs al LEFT JOIN users u ON u.id = al.user_id ORDER BY al.created_at DESC LIMIT 8')->fetchAll();
    $productivity = $pdo->query("SELECT u.full_name, COUNT(t.id) total_tasks, SUM(t.status IN ('completed','validated')) done_tasks FROM users u LEFT JOIN task_assignments ta ON ta.user_id = u.id LEFT JOIN tasks t ON t.id = ta.task_id GROUP BY u.id ORDER BY done_tasks DESC LIMIT 6")->fetchAll();
} else {
    $stats = [
        'today' => fetch_value($pdo, 'SELECT COUNT(*) FROM tasks t JOIN task_assignments ta ON ta.task_id = t.id WHERE ta.user_id = ? AND t.due_date = CURDATE()', [$userId]),
        'urgent' => fetch_value($pdo, "SELECT COUNT(*) FROM tasks t JOIN task_assignments ta ON ta.task_id = t.id WHERE ta.user_id = ? AND t.priority = 'urgent' AND t.status NOT IN ('completed','validated')", [$userId]),
        'done' => fetch_value($pdo, "SELECT COUNT(*) FROM tasks t JOIN task_assignments ta ON ta.task_id = t.id WHERE ta.user_id = ? AND t.status IN ('completed','validated')", [$userId]),
        'all' => max(1, fetch_value($pdo, 'SELECT COUNT(*) FROM task_assignments WHERE user_id = ?', [$userId])),
    ];
    $recentStmt = $pdo->prepare('SELECT t.* FROM tasks t JOIN task_assignments ta ON ta.task_id = t.id WHERE ta.user_id = ? ORDER BY t.due_date ASC, t.priority DESC LIMIT 8');
    $recentStmt->execute([$userId]);
    $recentTasks = $recentStmt->fetchAll();
}

$kanbanSql = is_admin()
    ? 'SELECT t.*, c.name category FROM tasks t LEFT JOIN task_categories c ON c.id = t.category_id ORDER BY t.due_date ASC LIMIT 24'
    : 'SELECT t.*, c.name category FROM tasks t JOIN task_assignments ta ON ta.task_id = t.id LEFT JOIN task_categories c ON c.id = t.category_id WHERE ta.user_id = ? ORDER BY t.due_date ASC LIMIT 24';
$kanbanStmt = $pdo->prepare($kanbanSql);
$kanbanStmt->execute(is_admin() ? [] : [$userId]);
$kanbanTasks = $kanbanStmt->fetchAll();
$columns = ['pending' => 'En attente', 'in_progress' => 'En cours', 'completed' => 'Terminee', 'validated' => 'Validee'];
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

        <?php if (is_admin()): ?>
            <section class="stat-grid">
                <article class="stat-card"><i class="fa fa-users"></i><span>Utilisateurs</span><strong><?= $stats['users'] ?></strong></article>
                <article class="stat-card"><i class="fa fa-spinner"></i><span>Taches en cours</span><strong><?= $stats['in_progress'] ?></strong></article>
                <article class="stat-card"><i class="fa fa-circle-check"></i><span>Terminees</span><strong><?= $stats['completed'] ?></strong></article>
                <article class="stat-card warning"><i class="fa fa-triangle-exclamation"></i><span>En retard</span><strong><?= $stats['overdue'] ?></strong></article>
            </section>
            <section class="grid-2">
                <article class="panel">
                    <div class="panel-head"><h2>Productivite</h2><a class="btn subtle" href="export.php?type=tasks">Exporter</a></div>
                    <div class="bar-list">
                        <?php foreach ($productivity as $row): $pct = $row['total_tasks'] ? round(((int) $row['done_tasks'] / (int) $row['total_tasks']) * 100) : 0; ?>
                            <div class="bar-row"><span><?= e($row['full_name']) ?></span><div><b style="width:<?= $pct ?>%"></b></div><em><?= $pct ?>%</em></div>
                        <?php endforeach; ?>
                    </div>
                </article>
                <article class="panel">
                    <div class="panel-head"><h2>Activite recente</h2><a class="btn subtle" href="notifications.php">Logs</a></div>
                    <div class="timeline">
                        <?php foreach ($recent as $log): ?>
                            <p><strong><?= e($log['full_name'] ?? 'Systeme') ?></strong> <?= e($log['action']) ?> <span><?= e($log['created_at']) ?></span></p>
                        <?php endforeach; ?>
                    </div>
                </article>
            </section>
        <?php else: ?>
            <section class="stat-grid">
                <article class="stat-card"><i class="fa fa-calendar-day"></i><span>Aujourd'hui</span><strong><?= $stats['today'] ?></strong></article>
                <article class="stat-card warning"><i class="fa fa-bolt"></i><span>Urgentes</span><strong><?= $stats['urgent'] ?></strong></article>
                <article class="stat-card"><i class="fa fa-circle-check"></i><span>Terminees</span><strong><?= $stats['done'] ?></strong></article>
                <article class="stat-card"><i class="fa fa-chart-simple"></i><span>Progression</span><strong><?= round(($stats['done'] / $stats['all']) * 100) ?>%</strong></article>
            </section>
            <section class="panel">
                <div class="panel-head"><h2>Mes prochaines taches</h2><a class="btn subtle" href="tasks.php">Voir tout</a></div>
                <div class="task-list compact">
                    <?php foreach ($recentTasks as $task): ?>
                        <a href="task_view.php?id=<?= (int) $task['id'] ?>"><span><?= e($task['title']) ?></span><b class="priority <?= e($task['priority']) ?>"><?= e($task['priority']) ?></b><em><?= e($task['due_date']) ?></em></a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <section class="panel">
            <div class="panel-head"><h2>Kanban</h2><a class="btn primary" href="create_task.php"><i class="fa fa-plus"></i> Tache</a></div>
            <div class="kanban-board">
                <?php foreach ($columns as $status => $label): ?>
                    <div class="kanban-column">
                        <h3><?= e($label) ?></h3>
                        <?php foreach ($kanbanTasks as $task): if ($task['status'] !== $status) continue; ?>
                            <a class="task-card" href="task_view.php?id=<?= (int) $task['id'] ?>">
                                <span class="priority <?= e($task['priority']) ?>"><?= e($task['priority']) ?></span>
                                <strong><?= e($task['title']) ?></strong>
                                <small><?= e($task['category'] ?? 'General') ?> - <?= e($task['due_date']) ?></small>
                                <div class="progress"><b style="width:<?= (int) $task['progress'] ?>%"></b></div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
</div>
<script src="js/app.js"></script>
</body>
</html>
