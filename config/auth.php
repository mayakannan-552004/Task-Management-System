<?php
/**
 * Auth helper - session checks and user data
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isLoggedIn() && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        $requestedPath = $_SERVER['REQUEST_URI'] ?? '';
        if (strpos($requestedPath, '/admin/') !== false) {
            header('Location: ' . BASE_URL . '/admin/login.php');
        } elseif (strpos($requestedPath, '/employee/') !== false) {
            header('Location: ' . BASE_URL . '/employee/login.php');
        } else {
            header('Location: ' . BASE_URL . '/login.php');
        }
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ' . BASE_URL . '/employee/dashboard.php');
        exit;
    }
}

/** For AJAX save scripts: return JSON instead of redirect */
function requireAdminJson() {
    if (!isLoggedIn()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Please login again.']);
        exit;
    }
    if (!isAdmin()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
        exit;
    }
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    return [
        'id' => $_SESSION['user_id'],
        'name' => $_SESSION['user_name'] ?? '',
        'email' => $_SESSION['user_email'] ?? '',
        'role' => $_SESSION['role'] ?? 'employee',
        'department_id' => $_SESSION['department_id'] ?? null,
        'position' => $_SESSION['user_position'] ?? '',
        'employee_id' => $_SESSION['employee_id'] ?? '',
        'avatar' => $_SESSION['user_avatar'] ?? null,
    ];
}

function getAvatarUrl($avatar) {
    if (empty($avatar)) return null;
    return (defined('BASE_URL') ? BASE_URL : '') . '/uploads/avatars/' . $avatar;
}
