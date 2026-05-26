<?php
require_once __DIR__ . '/inc/auth.php';
require_admin();
$pageTitle = 'Creation de tache';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('INSERT INTO tasks (title, description, priority, due_date, status, category_id, progress, recurrence_rule, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            trim((string) $_POST['title']),
            trim((string) $_POST['description']),
            $_POST['priority'],
            $_POST['due_date'],
            $_POST['status'],
            (int) $_POST['category_id'] ?: null,
            (int) $_POST['progress'],
            trim((string) ($_POST['recurrence_rule'] ?? '')) ?: null,
            current_user_id(),
        ]);
        $taskId = (int) $pdo->lastInsertId();
        $assign = $pdo->prepare('INSERT INTO task_assignments (task_id, user_id, assigned_by) VALUES (?, ?, ?)');
        foreach ((array) ($_POST['assignees'] ?? []) as $assigneeId) {
            $assign->execute([$taskId, (int) $assigneeId, current_user_id()]);
            create_notification($pdo, (int) $assigneeId, 'Nouvelle tache assignee', trim((string) $_POST['title']), 'task_assigned', $taskId);
        }
        foreach (array_filter(array_map('trim', explode(',', (string) ($_POST['tags'] ?? '')))) as $tag) {
            $tagStmt = $pdo->prepare('INSERT IGNORE INTO tags (name) VALUES (?)');
            $tagStmt->execute([$tag]);
            $tagId = (int) $pdo->lastInsertId();
            if (!$tagId) {
                $find = $pdo->prepare('SELECT id FROM tags WHERE name = ?');
                $find->execute([$tag]);
                $tagId = (int) $find->fetchColumn();
            }
            $pdo->prepare('INSERT IGNORE INTO task_tags (task_id, tag_id) VALUES (?, ?)')->execute([$taskId, $tagId]);
        }
        log_activity($pdo, 'a cree une tache', 'task', $taskId);
        $pdo->commit();
        redirect_with('task_view.php?id=' . $taskId, 'Tache creee et notifications envoyees.');
    } catch (Throwable $e) {
        $pdo->rollBack();
        redirect_with('create_task.php', 'Creation impossible: ' . $e->getMessage(), 'danger');
    }
}

$users = $pdo->query("SELECT id, full_name FROM users WHERE status = 'active' ORDER BY full_name")->fetchAll();
$categories = $pdo->query('SELECT id, name FROM task_categories ORDER BY name')->fetchAll();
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
        <section class="panel wide-form">
            <div class="panel-head"><h2>Planifier une tache</h2><a href="tasks.php" class="btn subtle">Retour</a></div>
            <form method="post" class="form-grid columns">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <label class="span-2"><span>Titre</span><input name="title" required maxlength="180"></label>
                <label class="span-2"><span>Description riche</span><textarea name="description" rows="6" required></textarea></label>
                <label><span>Priorite</span><select name="priority"><option value="low">Faible</option><option value="medium">Moyenne</option><option value="high">Elevee</option><option value="urgent">Urgente</option></select></label>
                <label><span>Statut</span><select name="status"><option value="pending">En attente</option><option value="in_progress">En cours</option><option value="completed">Terminee</option><option value="validated">Validee</option></select></label>
                <label><span>Date limite</span><input type="date" name="due_date" required></label>
                <label><span>Progression</span><input type="number" name="progress" min="0" max="100" value="0"></label>
                <label><span>Categorie</span><select name="category_id"><option value="">General</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>"><?= e($category['name']) ?></option><?php endforeach; ?></select></label>
                <label><span>Recurrence</span><input name="recurrence_rule" placeholder="Ex: hebdomadaire"></label>
                <label class="span-2"><span>Affecter a</span><select name="assignees[]" multiple required><?php foreach ($users as $user): ?><option value="<?= (int) $user['id'] ?>"><?= e($user['full_name']) ?></option><?php endforeach; ?></select></label>
                <label class="span-2"><span>Tags</span><input name="tags" placeholder="urgent, finance, sprint-12"></label>
                <button class="btn primary span-2" type="submit"><i class="fa fa-paper-plane"></i> Creer et notifier</button>
            </form>
        </section>
    </main>
</div>
<script src="js/app.js"></script>
</body>
</html>
