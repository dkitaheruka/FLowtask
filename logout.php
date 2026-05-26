<?php
require_once __DIR__ . '/inc/auth.php';
if (current_user_id()) {
    log_activity($pdo, 's est deconnecte', 'auth', current_user_id());
}
session_unset();
session_destroy();

$em = "First login";
header("Location: login.php?error=$em");
exit();
