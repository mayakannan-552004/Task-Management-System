<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

// Auto-mark check-out for employees
if (isLoggedIn() && !isAdmin()) {
    $today = date('Y-m-d');
    $uid = $_SESSION['user_id'];
    $stmt = $pdo->prepare("UPDATE attendance SET check_out = CURTIME() WHERE user_id = ? AND date = ?");
    $stmt->execute([$uid, $today]);
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();
header('Location: ' . BASE_URL . '/login.php');
exit;
?>
