<?php
require_once __DIR__ . '/inc/auth.php';
require_login();

$taskId = (int) ($_GET['id'] ?? 0);
$accessSql = is_admin()
    ? 'SELECT t.*, c.name category FROM tasks t LEFT JOIN task_categories c ON c.id = t.category_id WHERE t.id = ?'
    : 'SELECT t.*, c.name category FROM tasks t JOIN task_assignments ta ON ta.task_id = t.id LEFT JOIN task_categories c ON c.id = t.category_id WHERE t.id = ? AND ta.user_id = ?';
$stmt = $pdo->prepare($accessSql);
$stmt->execute(is_admin() ? [$taskId] : [$taskId, current_user_id()]);
$task = $stmt->fetch();
if (!$task) {
    http_response_code(404);
    exit('Tache introuvable.');
}
$pageTitle = $task['title'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'edit' && is_admin()) {
        $newTitle = trim((string) $_POST['title']);
        $newDescription = trim((string) $_POST['description']);
        $newPriority = in_array($_POST['priority'], ['low', 'medium', 'high', 'urgent'], true) ? $_POST['priority'] : 'medium';
        $newDueDate = (string) $_POST['due_date'];
        $newCategoryId = (int) ($_POST['category_id'] ?? 0) ?: null;
        $pdo->prepare('UPDATE tasks SET title = ?, description = ?, priority = ?, due_date = ?, category_id = ?, updated_at = NOW() WHERE id = ?')
            ->execute([$newTitle, $newDescription, $newPriority, $newDueDate, $newCategoryId, $taskId]);
        $pdo->prepare('INSERT INTO task_history (task_id, user_id, field_name, old_value, new_value) VALUES (?, ?, ?, ?, ?)')
            ->execute([$taskId, current_user_id(), 'details', $task['title'], $newTitle]);
        foreach (task_assignee_ids($pdo, $taskId) as $assigneeId) {
            create_notification($pdo, $assigneeId, 'Tache modifiee', $newTitle, 'task_updated', $taskId);
        }
        log_activity($pdo, 'a modifie une tache', 'task', $taskId);
        redirect_with('task_view.php?id=' . $taskId, 'Tache mise a jour.');
    }
    if ($action === 'delete' && is_admin()) {
        $title = $task['title'];
        $pdo->prepare('DELETE FROM tasks WHERE id = ?')->execute([$taskId]);
        log_activity($pdo, 'a supprime la tache ' . $title, 'task_deleted', $taskId);
        redirect_with('tasks.php', 'Tache supprimee.');
    }
    if ($action === 'status') {
        $newStatus = in_array($_POST['status'], ['pending', 'in_progress', 'completed', 'validated'], true) ? $_POST['status'] : 'pending';
        $progress = $newStatus === 'completed' || $newStatus === 'validated' ? 100 : (int) $_POST['progress'];
        $pdo->prepare('UPDATE tasks SET status = ?, progress = ?, updated_at = NOW() WHERE id = ?')->execute([$newStatus, $progress, $taskId]);
        $pdo->prepare('INSERT INTO task_history (task_id, user_id, field_name, old_value, new_value) VALUES (?, ?, ?, ?, ?)')->execute([$taskId, current_user_id(), 'status', $task['status'], $newStatus]);
        foreach (task_assignee_ids($pdo, $taskId) as $assigneeId) {
            if ($assigneeId !== current_user_id()) {
                create_notification($pdo, $assigneeId, 'Statut de tache modifie', $task['title'] . ' est maintenant ' . $newStatus, 'status', $taskId);
            }
        }
        log_activity($pdo, 'a change le statut', 'task', $taskId);
        redirect_with('task_view.php?id=' . $taskId, 'Statut mis a jour.');
    }
    if ($action === 'comment') {
        $body = trim((string) $_POST['body']);
        if ($body !== '') {
            $pdo->prepare('INSERT INTO task_comments (task_id, user_id, body) VALUES (?, ?, ?)')->execute([$taskId, current_user_id(), $body]);
            foreach (task_assignee_ids($pdo, $taskId) as $assigneeId) {
                if ($assigneeId !== current_user_id()) {
                    create_notification($pdo, $assigneeId, 'Nouveau commentaire', $task['title'], 'comment', $taskId);
                }
            }
            log_activity($pdo, 'a commente une tache', 'task', $taskId);
        }
        redirect_with('task_view.php?id=' . $taskId, 'Commentaire ajoute.');
    }
}

$assignees = $pdo->prepare('SELECT u.full_name FROM users u JOIN task_assignments ta ON ta.user_id = u.id WHERE ta.task_id = ? ORDER BY u.full_name');
$assignees->execute([$taskId]);
$comments = $pdo->prepare('SELECT tc.*, u.full_name FROM task_comments tc JOIN users u ON u.id = tc.user_id WHERE tc.task_id = ? ORDER BY tc.created_at DESC');
$comments->execute([$taskId]);
$history = $pdo->prepare('SELECT th.*, u.full_name FROM task_history th LEFT JOIN users u ON u.id = th.user_id WHERE th.task_id = ? ORDER BY th.created_at DESC LIMIT 10');
$history->execute([$taskId]);
$categories = is_admin() ? $pdo->query('SELECT id, name FROM task_categories ORDER BY name')->fetchAll() : [];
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
        <section class="grid-2 align-start">
            <article class="panel task-detail">
                <div class="panel-head">
                    <h2><?= e($task['title']) ?></h2>
                    <span class="priority <?= e($task['priority']) ?>"><?= e($task['priority']) ?></span>
                </div>
                <p><?= nl2br(e($task['description'])) ?></p>
                <div class="meta-grid">
                    <span>Categorie <b><?= e($task['category'] ?? 'General') ?></b></span>
                    <span>Echeance <b><?= e($task['due_date']) ?></b></span>
                    <span>Statut <b><?= e($task['status']) ?></b></span>
                    <span>Assignes <b><?= e(implode(', ', array_column($assignees->fetchAll(), 'full_name'))) ?></b></span>
                </div>
                <div class="progress tall"><b style="width:<?= (int) $task['progress'] ?>%"></b></div>
                <form method="post" class="form-grid inline">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="status">
                    <label><span>Statut</span><select name="status"><option value="pending" <?= $task['status'] === 'pending' ? 'selected' : '' ?>>En attente</option><option value="in_progress" <?= $task['status'] === 'in_progress' ? 'selected' : '' ?>>En cours</option><option value="completed" <?= $task['status'] === 'completed' ? 'selected' : '' ?>>Terminee</option><option value="validated" <?= $task['status'] === 'validated' ? 'selected' : '' ?>>Validee</option></select></label>
                    <label><span>Progression</span><input type="number" name="progress" value="<?= (int) $task['progress'] ?>" min="0" max="100"></label>
                    <button class="btn primary" type="submit">Mettre a jour</button>
                </form>
            </article>
            <article class="panel">
                <div class="panel-head"><h2>Historique</h2></div>
                <div class="timeline">
                    <?php foreach ($history->fetchAll() as $item): ?>
                        <p><strong><?= e($item['full_name'] ?? 'Systeme') ?></strong> <?= e($item['field_name']) ?>: <?= e($item['old_value']) ?> -> <?= e($item['new_value']) ?><span><?= e($item['created_at']) ?></span></p>
                    <?php endforeach; ?>
                </div>
            </article>
        </section>
        <?php if (is_admin()): ?>
            <section class="panel">
                <div class="panel-head"><h2>Administration de la tache</h2></div>
                <form method="post" class="form-grid columns">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="edit">
                    <label class="span-2"><span>Titre</span><input name="title" value="<?= e($task['title']) ?>" required></label>
                    <label class="span-2"><span>Description</span><textarea name="description" rows="5" required><?= e($task['description']) ?></textarea></label>
                    <label><span>Priorite</span><select name="priority"><option value="low" <?= $task['priority'] === 'low' ? 'selected' : '' ?>>Faible</option><option value="medium" <?= $task['priority'] === 'medium' ? 'selected' : '' ?>>Moyenne</option><option value="high" <?= $task['priority'] === 'high' ? 'selected' : '' ?>>Elevee</option><option value="urgent" <?= $task['priority'] === 'urgent' ? 'selected' : '' ?>>Urgente</option></select></label>
                    <label><span>Date limite</span><input type="date" name="due_date" value="<?= e($task['due_date']) ?>" required></label>
                    <label class="span-2"><span>Categorie</span><select name="category_id"><option value="">General</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (int) $task['category_id'] === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></label>
                    <button class="btn primary span-2" type="submit">Enregistrer les modifications</button>
                </form>
                <form method="post" class="danger-zone" onsubmit="return confirm('Supprimer definitivement cette tache ?');">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="delete">
                    <button class="btn danger" type="submit"><i class="fa fa-trash"></i> Supprimer la tache</button>
                </form>
            </section>
        <?php endif; ?>
        <section class="panel">
            <div class="panel-head"><h2>Commentaires et rapports</h2></div>
            <form method="post" class="comment-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="comment">
                <textarea name="body" rows="4" placeholder="Ajouter un commentaire, un rapport ou une mention @utilisateur"></textarea>
                <button class="btn primary" type="submit">Envoyer</button>
            </form>
            <div class="comments">
                <?php foreach ($comments->fetchAll() as $comment): ?>
                    <article><strong><?= e($comment['full_name']) ?></strong><span><?= e($comment['created_at']) ?></span><p><?= nl2br(e($comment['body'])) ?></p></article>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
</div>
<script src="js/app.js"></script>
</body>
</html>
