<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../inc/jwt.php';

header('Content-Type: application/json');

$payload = bearer_payload();
if (!$payload) {
    http_response_code(401);
    echo json_encode(['error' => 'Token JWT manquant ou invalide']);
    exit();
}

$userId = (int) $payload['sub'];
$isAdmin = ($payload['role'] ?? '') === 'admin';
$stmt = $pdo->prepare($isAdmin
    ? 'SELECT id, title, priority, status, due_date, progress FROM tasks ORDER BY due_date ASC LIMIT 100'
    : 'SELECT t.id, t.title, t.priority, t.status, t.due_date, t.progress FROM tasks t JOIN task_assignments ta ON ta.task_id = t.id WHERE ta.user_id = ? ORDER BY t.due_date ASC LIMIT 100'
);
$stmt->execute($isAdmin ? [] : [$userId]);

echo json_encode(['data' => $stmt->fetchAll()]);
