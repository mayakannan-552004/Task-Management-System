<?php
/**
 * Enterprise Employee Task Management - Configuration
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => 1,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => 1,
    ]);
}

define('BASE_PATH', dirname(__DIR__));

// Auto-detect BASE_URL so app runs from any URL (localhost, localhost:8080, /employee, etc.)
if (!defined('BASE_URL')) {
    $script = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', trim($_SERVER['SCRIPT_NAME'], '/')) : '';
    $parts = $script ? explode('/', $script) : [];
    $n = count($parts);
    if ($n >= 3 && in_array($parts[$n - 2], ['admin', 'employee'], true)) {
        $base = '/' . implode('/', array_slice($parts, 0, -2));
    } elseif ($n >= 1) {
        $base = '/' . implode('/', array_slice($parts, 0, -1));
    } else {
        $base = '';
    }
    define('BASE_URL', ($base === '/' || $base === '') ? '' : $base);
}

// Security: regenerate session id periodically
if (!defined('SESSION_REGENERATED')) {
    if (!isset($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } elseif (time() - $_SESSION['created'] > 1800) {
        session_regenerate_id(true);
        $_SESSION['created'] = time();
    }
}

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/attendance_helper.php';
require_once __DIR__ . '/notification_helper.php';
