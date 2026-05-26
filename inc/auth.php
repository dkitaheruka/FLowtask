<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config.php';

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function current_user_id(): int
{
    return (int) ($_SESSION['id'] ?? $_SESSION['user_id'] ?? 0);
}

function current_role(): string
{
    return (string) ($_SESSION['role'] ?? '');
}

function is_admin(): bool
{
    return current_role() === 'admin';
}

function require_login(): void
{
    if (!current_user_id()) {
        header('Location: login.php?error=' . urlencode('Veuillez vous connecter'));
        exit();
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('Acces reserve aux administrateurs.');
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Session expiree. Rechargez la page.');
    }
}

function redirect_with(string $url, string $message, string $type = 'success'): never
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
    header("Location: {$url}");
    exit();
}

function flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

function fetch_value(PDO $pdo, string $sql, array $params = []): int
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function log_activity(PDO $pdo, string $action, string $entityType, ?int $entityId = null): void
{
    $actorName = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Systeme';
    $stmt = $pdo->prepare('INSERT INTO activity_logs (user_id, action, entity_type, entity_id, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        current_user_id() ?: null,
        $action,
        $entityType,
        $entityId,
        $_SERVER['REMOTE_ADDR'] ?? null,
        substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
    ]);

    notify_admins(
        $pdo,
        'Nouvelle action',
        $actorName . ' ' . $action . ' (' . $entityType . ($entityId ? ' #' . $entityId : '') . ')',
        'activity',
        $entityType === 'task' ? $entityId : null
    );
}

function create_notification(PDO $pdo, int $userId, string $title, string $body, string $type = 'task', ?int $taskId = null): void
{
    $stmt = $pdo->prepare('INSERT INTO notifications (user_id, task_id, title, body, type) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $taskId, $title, $body, $type]);
}

function notify_admins(PDO $pdo, string $title, string $body, string $type = 'system', ?int $taskId = null, ?int $excludeUserId = null): void
{
    $stmt = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'");
    $insert = $pdo->prepare('INSERT INTO notifications (user_id, task_id, title, body, type) VALUES (?, ?, ?, ?, ?)');
    foreach ($stmt->fetchAll() as $admin) {
        $adminId = (int) $admin['id'];
        if ($excludeUserId !== null && $adminId === $excludeUserId) {
            continue;
        }
        $insert->execute([$adminId, $taskId, $title, $body, $type]);
    }
}

function task_assignee_ids(PDO $pdo, int $taskId): array
{
    $stmt = $pdo->prepare('SELECT user_id FROM task_assignments WHERE task_id = ?');
    $stmt->execute([$taskId]);
    return array_map('intval', array_column($stmt->fetchAll(), 'user_id'));
}
