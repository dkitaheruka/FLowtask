<?php
require_once __DIR__ . '/inc/auth.php';
require_login();
$pageTitle = is_admin() ? 'Toutes les taches' : 'Mes taches';

$search = trim((string) ($_GET['q'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
$priority = trim((string) ($_GET['priority'] ?? ''));
$params = [];
$where = [];

if (!is_admin()) {
    $where[] = 'ta.user_id = ?';
    $params[] = current_user_id();
}
if ($search !== '') {
    $where[] = '(t.title LIKE ? OR t.description LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
if ($status !== '') {
    $where[] = 't.status = ?';
    $params[] = $status;
}
if ($priority !== '') {
    $where[] = 't.priority = ?';
    $params[] = $priority;
}

$join = is_admin() ? '' : 'JOIN task_assignments ta ON ta.task_id = t.id';
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$stmt = $pdo->prepare("SELECT DISTINCT t.*, c.name category, GROUP_CONCAT(u.full_name SEPARATOR ', ') assignees FROM tasks t {$join} LEFT JOIN task_categories c ON c.id = t.category_id LEFT JOIN task_assignments all_ta ON all_ta.task_id = t.id LEFT JOIN users u ON u.id = all_ta.user_id {$whereSql} GROUP BY t.id ORDER BY FIELD(t.priority,'urgent','high','medium','low'), t.due_date ASC LIMIT 100");
$stmt->execute($params);
$tasks = $stmt->fetchAll();

function excerpt(string $text, int $limit = 130): string
{
    $plain = trim(strip_tags($text));
    return strlen($plain) > $limit ? substr($plain, 0, $limit - 3) . '...' : $plain;
}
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
        <section class="panel">
            <form class="filters" method="get">
                <input name="q" value="<?= e($search) ?>" placeholder="Recherche avancee">
                <select name="status"><option value="">Tous statuts</option><option value="pending">En attente</option><option value="in_progress">En cours</option><option value="completed">Terminee</option><option value="validated">Validee</option></select>
                <select name="priority"><option value="">Toutes priorites</option><option value="low">Faible</option><option value="medium">Moyenne</option><option value="high">Elevee</option><option value="urgent">Urgente</option></select>
                <button class="btn primary" type="submit"><i class="fa fa-filter"></i> Filtrer</button>
                <?php if (is_admin()): ?><a class="btn subtle" href="export.php?type=tasks"><i class="fa fa-file-export"></i> Export</a><a class="btn subtle" href="create_task.php"><i class="fa fa-plus"></i> Nouvelle</a><?php endif; ?>
            </form>
        </section>
        <section class="task-grid">
            <?php foreach ($tasks as $task): ?>
                <a class="task-card large" href="task_view.php?id=<?= (int) $task['id'] ?>">
                    <div><span class="priority <?= e($task['priority']) ?>"><?= e($task['priority']) ?></span><span class="status <?= e($task['status']) ?>"><?= e($task['status']) ?></span></div>
                    <strong><?= e($task['title']) ?></strong>
                    <p><?= e(excerpt($task['description'])) ?></p>
                    <small><?= e($task['category'] ?? 'General') ?> - <?= e($task['assignees'] ?? 'Non assignee') ?></small>
                    <div class="progress"><b style="width:<?= (int) $task['progress'] ?>%"></b></div>
                    <em>Echeance <?= e($task['due_date']) ?></em>
                </a>
            <?php endforeach; ?>
        </section>
    </main>
</div>
<script src="js/app.js"></script>
</body>
</html>
