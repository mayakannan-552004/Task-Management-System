<?php
ob_start();
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/auth.php';
requireAdminJson();
ob_end_clean();
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
$full_name = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$employee_id = trim($_POST['employee_id'] ?? '');
$password = $_POST['password'] ?? '';
$department_id = !empty($_POST['department_id']) ? (int)$_POST['department_id'] : null;
$position = trim($_POST['position'] ?? '');

if (strlen($full_name) < 2) {
    echo json_encode(['success' => false, 'message' => 'Full name required.']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Valid email required.']);
    exit;
}

if ($id) {
    // Update existing
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $id]);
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
        $stmtEmp->execute([$employee_id, $id]);
        if ($stmtEmp->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Employee ID already in use.']);
            exit;
        }
    }
    if ($password !== '') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET full_name=?, email=?, employee_id=?, password=?, department_id=?, position=? WHERE id=? AND role='employee'");
        $stmt->execute([$full_name, $email, $employee_id, $hash, $department_id, $position, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET full_name=?, email=?, employee_id=?, department_id=?, position=? WHERE id=? AND role='employee'");
        $stmt->execute([$full_name, $email, $employee_id, $department_id, $position, $id]);
    }
    echo json_encode(['success' => true, 'message' => 'Employee updated.']);

    // Notify Employee
    addNotification($pdo, $id, "Admin has updated your account details.", "account");
} else {
    // Add new (admin creating employee account)
    if (strlen($password) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters.']);
        exit;
    }
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email already registered.']);
        exit;
    }
    if ($employee_id !== '') {
        if (!preg_match('/^EMP\d{3,}$/', $employee_id)) {
            echo json_encode(['success' => false, 'message' => 'Employee ID must follow the format EMP001.']);
            exit;
        }
        $stmtEmp = $pdo->prepare("SELECT id FROM users WHERE employee_id = ?");
        $stmtEmp->execute([$employee_id]);
        if ($stmtEmp->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Employee ID already in use.']);
            exit;
        }
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, employee_id, department_id, position, role) VALUES (?,?,?,?,?,?,'employee')");
    $stmt->execute([$full_name, $email, $hash, $employee_id, $department_id, $position]);
    $newId = $pdo->lastInsertId();
    
    addNotification($pdo, $newId, "Welcome! Your employee account has been created by Admin.", "account");
    
    echo json_encode(['success' => true, 'message' => 'Employee added.']);
}
