<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/auth.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$uid = (int) $_SESSION['user_id'];
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$employee_id = trim($_POST['employee_id'] ?? '');
$position = trim($_POST['position'] ?? '');
$department_id = !empty($_POST['department_id']) ? (int)$_POST['department_id'] : null;
$current_password = $_POST['current_password'] ?? '';
$new_password = $_POST['new_password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

if (strlen($name) < 2) {
    echo json_encode(['success' => false, 'message' => 'Name must be at least 2 characters.']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Valid email required.']);
    exit;
}

// Check email not taken by another user
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
$stmt->execute([$email, $uid]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Email already in use.']);
    exit;
}

if ($employee_id !== '') {
    if (!preg_match('/^EMP\d{3,}$/', $employee_id)) {
        echo json_encode(['success' => false, 'message' => 'Employee ID must follow the format EMP001.']);
        exit;
    }
    $stmtEmp = $pdo->prepare("SELECT id FROM users WHERE employee_id = ? AND id != ?");
    $stmtEmp->execute([$employee_id, $uid]);
    if ($stmtEmp->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Employee ID already in use.']);
        exit;
    }
}

$update_password = false;
if (!empty($new_password) || !empty($current_password) || !empty($confirm_password)) {
    if (strlen($new_password) < 6) {
        echo json_encode(['success' => false, 'message' => 'New password must be at least 6 characters.']);
        exit;
    }
    if ($new_password !== $confirm_password) {
        echo json_encode(['success' => false, 'message' => 'New password and confirm do not match.']);
        exit;
    }
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$uid]);
    $row = $stmt->fetch();
    if (!$row || !password_verify($current_password, $row['password'])) {
        echo json_encode(['success' => false, 'message' => 'Current password is wrong.']);
        exit;
    }
    $update_password = true;
}

$pdo->prepare("UPDATE users SET full_name = ?, email = ?, employee_id = ?, department_id = ?, position = ? WHERE id = ?")->execute([$name, $email, $employee_id, $department_id, $position, $uid]);
$_SESSION['user_name'] = $name;
$_SESSION['user_email'] = $email;
$_SESSION['employee_id'] = $employee_id;
$_SESSION['department_id'] = $department_id;
$_SESSION['user_position'] = $position;

if ($update_password) {
    $hash = password_hash($new_password, PASSWORD_DEFAULT);
    $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $uid]);
}

echo json_encode(['success' => true, 'message' => 'Profile updated.']);

// Notify user about profile change
if ($update_password) {
    addNotification($pdo, $uid, "Your profile and password have been updated.", "profile");
} else {
    addNotification($pdo, $uid, "Your profile information has been updated.", "profile");
}
