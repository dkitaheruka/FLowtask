<?php
require_once __DIR__ . '/inc/auth.php';
require_admin();
$pageTitle = 'Gestion des utilisateurs';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $password = password_hash((string) $_POST['password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (full_name, username, email, password, role, status, email_verified_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
        $stmt->execute([
            trim((string) $_POST['full_name']),
            trim((string) $_POST['username']),
            trim((string) $_POST['email']),
            $password,
            $_POST['role'] === 'admin' ? 'admin' : 'employee',
            $_POST['status'] === 'inactive' ? 'inactive' : 'active',
        ]);
        log_activity($pdo, 'a cree un utilisateur', 'user', (int) $pdo->lastInsertId());
        redirect_with('user.php', 'Utilisateur cree.');
    }
    if ($action === 'update') {
        $userId = (int) $_POST['id'];
        $role = $_POST['role'] === 'admin' ? 'admin' : 'employee';
        $status = $_POST['status'] === 'inactive' ? 'inactive' : 'active';
        $stmt = $pdo->prepare('UPDATE users SET full_name = ?, username = ?, email = ?, role = ?, status = ? WHERE id = ?');
        $stmt->execute([
            trim((string) $_POST['full_name']),
            trim((string) $_POST['username']),
            trim((string) $_POST['email']),
            $role,
            $status,
            $userId,
        ]);
        if (!empty($_POST['password'])) {
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash((string) $_POST['password'], PASSWORD_DEFAULT), $userId]);
        }
        log_activity($pdo, 'a modifie un utilisateur', 'user', $userId);
        redirect_with('user.php', 'Utilisateur mis a jour.');
    }
    if ($action === 'status') {
        $stmt = $pdo->prepare('UPDATE users SET status = ? WHERE id = ? AND id <> ?');
        $stmt->execute([$_POST['status'] === 'inactive' ? 'inactive' : 'active', (int) $_POST['id'], current_user_id()]);
        log_activity($pdo, 'a modifie le statut utilisateur', 'user', (int) $_POST['id']);
        redirect_with('user.php', 'Statut mis a jour.');
    }
    if ($action === 'delete') {
        $userId = (int) $_POST['id'];
        if ($userId === current_user_id()) {
            redirect_with('user.php', 'Vous ne pouvez pas supprimer votre propre compte.', 'danger');
        }
        $target = $pdo->prepare('SELECT full_name FROM users WHERE id = ?');
        $target->execute([$userId]);
        $targetName = (string) $target->fetchColumn();
        if ($targetName === '') {
            redirect_with('user.php', 'Utilisateur introuvable.', 'danger');
        }
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE tasks SET created_by = ? WHERE created_by = ?')->execute([current_user_id(), $userId]);
            $pdo->prepare('UPDATE task_assignments SET assigned_by = ? WHERE assigned_by = ?')->execute([current_user_id(), $userId]);
            $pdo->prepare('UPDATE files SET uploaded_by = ? WHERE uploaded_by = ?')->execute([current_user_id(), $userId]);
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
            log_activity($pdo, 'a supprime l utilisateur ' . $targetName, 'user', $userId);
            $pdo->commit();
            redirect_with('user.php', 'Utilisateur supprime.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            redirect_with('user.php', 'Suppression impossible: ' . $e->getMessage(), 'danger');
        }
    }
}

$users = $pdo->query("SELECT u.*, COUNT(ta.task_id) assigned_tasks FROM users u LEFT JOIN task_assignments ta ON ta.user_id = u.id GROUP BY u.id ORDER BY u.created_at DESC")->fetchAll();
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
            <article class="panel">
                <div class="panel-head"><h2>Nouvel utilisateur</h2></div>
                <form method="post" class="form-grid">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="create">
                    <label><span>Nom complet</span><input name="full_name" required></label>
                    <label><span>Identifiant</span><input name="username" required></label>
                    <label><span>Email</span><input type="email" name="email" required></label>
                    <label><span>Mot de passe</span><input type="password" name="password" minlength="8" required></label>
                    <label><span>Role</span><select name="role"><option value="employee">Utilisateur</option><option value="admin">Administrateur</option></select></label>
                    <label><span>Statut</span><select name="status"><option value="active">Actif</option><option value="inactive">Inactif</option></select></label>
                    <button class="btn primary" type="submit"><i class="fa fa-user-plus"></i> Creer</button>
                </form>
            </article>
            <article class="panel">
                <div class="panel-head"><h2>Permissions</h2></div>
                <div class="permission-grid">
                    <span>Admin</span><p>CRUD utilisateurs, taches, affectations, statistiques, logs, exports.</p>
                    <span>Utilisateur</span><p>Taches assignees, commentaires, pieces jointes, historique, notifications.</p>
                </div>
            </article>
        </section>
        <section class="panel">
            <div class="panel-head"><h2>Equipe</h2><a class="btn subtle" href="export.php?type=users">Export Excel</a></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Nom</th><th>Email</th><th>Role</th><th>Taches</th><th>Statut</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><strong><?= e($user['full_name']) ?></strong><br><small>@<?= e($user['username']) ?></small></td>
                            <td><?= e($user['email']) ?></td>
                            <td><span class="chip"><?= e($user['role']) ?></span></td>
                            <td><?= (int) $user['assigned_tasks'] ?></td>
                            <td><span class="status <?= e($user['status']) ?>"><?= e($user['status']) ?></span></td>
                            <td class="action-cell">
                                <details class="row-editor">
                                    <summary class="btn subtle">Modifier</summary>
                                    <form method="post" class="form-grid mini-form">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                        <label><span>Nom</span><input name="full_name" value="<?= e($user['full_name']) ?>" required></label>
                                        <label><span>Identifiant</span><input name="username" value="<?= e($user['username']) ?>" required></label>
                                        <label><span>Email</span><input type="email" name="email" value="<?= e($user['email']) ?>" required></label>
                                        <label><span>Nouveau mot de passe</span><input type="password" name="password" minlength="8"></label>
                                        <label><span>Role</span><select name="role"><option value="employee" <?= $user['role'] === 'employee' ? 'selected' : '' ?>>Utilisateur</option><option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Administrateur</option></select></label>
                                        <label><span>Statut</span><select name="status"><option value="active" <?= $user['status'] === 'active' ? 'selected' : '' ?>>Actif</option><option value="inactive" <?= $user['status'] === 'inactive' ? 'selected' : '' ?>>Inactif</option></select></label>
                                        <button class="btn primary" type="submit">Enregistrer</button>
                                    </form>
                                </details>
                                <form method="post">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="status">
                                    <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                    <input type="hidden" name="status" value="<?= $user['status'] === 'active' ? 'inactive' : 'active' ?>">
                                    <button class="btn subtle" type="submit"><?= $user['status'] === 'active' ? 'Desactiver' : 'Activer' ?></button>
                                </form>
                                <form method="post" onsubmit="return confirm('Supprimer definitivement cet utilisateur ?');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                    <button class="btn danger" type="submit" <?= (int) $user['id'] === current_user_id() ? 'disabled' : '' ?>>Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<script src="js/app.js"></script>
</body>
</html>
