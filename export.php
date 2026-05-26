<?php
require_once __DIR__ . '/inc/auth.php';
require_admin();

$type = $_GET['type'] ?? 'tasks';
$filename = $type === 'users' ? 'taskpro-users.csv' : 'taskpro-tasks.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

if ($type === 'users') {
    fputcsv($out, ['ID', 'Nom', 'Identifiant', 'Email', 'Role', 'Statut', 'Taches assignees', 'Creation']);
    $rows = $pdo->query("SELECT u.*, COUNT(ta.task_id) assigned_tasks FROM users u LEFT JOIN task_assignments ta ON ta.user_id = u.id GROUP BY u.id ORDER BY u.created_at DESC")->fetchAll();
    foreach ($rows as $row) {
        fputcsv($out, [$row['id'], $row['full_name'], $row['username'], $row['email'], $row['role'], $row['status'], $row['assigned_tasks'], $row['created_at']]);
    }
    log_activity($pdo, 'a exporte les utilisateurs', 'export');
    exit();
}

fputcsv($out, ['ID', 'Titre', 'Priorite', 'Statut', 'Echeance', 'Progression', 'Categorie', 'Assignes']);
$rows = $pdo->query("SELECT t.*, c.name category, GROUP_CONCAT(u.full_name SEPARATOR ', ') assignees FROM tasks t LEFT JOIN task_categories c ON c.id = t.category_id LEFT JOIN task_assignments ta ON ta.task_id = t.id LEFT JOIN users u ON u.id = ta.user_id GROUP BY t.id ORDER BY t.due_date ASC")->fetchAll();
foreach ($rows as $row) {
    fputcsv($out, [$row['id'], $row['title'], $row['priority'], $row['status'], $row['due_date'], $row['progress'], $row['category'], $row['assignees']]);
}
log_activity($pdo, 'a exporte les taches', 'export');
