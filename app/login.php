<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit();
}

$username = trim((string) ($_POST['user_name'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if ($username === '' || $password === '') {
    header('Location: ../login.php?error=' . urlencode('Identifiants requis'));
    exit();
}

$stmt = $pdo->prepare('SELECT id, full_name, username, password, role, status, email_verified_at FROM users WHERE username = ? OR email = ? LIMIT 1');
$stmt->execute([$username, $username]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    header('Location: ../login.php?error=' . urlencode('Nom utilisateur ou mot de passe incorrect'));
    exit();
}

if (($user['status'] ?? 'active') !== 'active') {
    header('Location: ../login.php?error=' . urlencode('Compte desactive'));
    exit();
}

session_regenerate_id(true);
$_SESSION['id'] = (int) $user['id'];
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['role'] = $user['role'];

$pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([(int) $user['id']]);
log_activity($pdo, 's est connecte', 'auth', (int) $user['id']);

header('Location: ../index.php');
exit();
