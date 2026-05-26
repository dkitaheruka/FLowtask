<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../inc/jwt.php';

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$username = trim((string) ($input['username'] ?? $input['user_name'] ?? ''));
$password = (string) ($input['password'] ?? '');

if ($username === '' || $password === '') {
    http_response_code(422);
    echo json_encode(['error' => 'Identifiants requis']);
    exit();
}

$stmt = $pdo->prepare('SELECT id, full_name, username, password, role, status FROM users WHERE username = ? OR email = ? LIMIT 1');
$stmt->execute([$username, $username]);
$user = $stmt->fetch();

if (!$user || ($user['status'] ?? 'active') !== 'active' || !password_verify($password, $user['password'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Identifiants invalides']);
    exit();
}

echo json_encode([
    'token' => jwt_encode(['sub' => (int) $user['id'], 'role' => $user['role']]),
    'user' => [
        'id' => (int) $user['id'],
        'name' => $user['full_name'],
        'username' => $user['username'],
        'role' => $user['role'],
    ],
]);
