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
    echo json_encode(['success' => false]);
    exit;
}

$id = (int)($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';
$admin_id = $_SESSION['user_id'];

if ($id < 1 || !in_array($action, ['approve', 'reject'], true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, user_id, date, status, notes, request_status FROM attendance_requests WHERE id = ? AND request_status = 'pending'");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Attendance requests not set up. Run database_additions.sql']);
    exit;
}
if (!$row) {
    echo json_encode(['success' => false, 'message' => 'Request not found or already processed.']);
    exit;
}

if ($action === 'reject') {
    $pdo->prepare("UPDATE attendance_requests SET request_status = 'rejected', reviewed_by = ?, reviewed_at = NOW() WHERE id = ?")->execute([$admin_id, $id]);
    echo json_encode(['success' => true, 'message' => 'Request rejected.']);
    exit;
}

// Approve: create/update attendance record and mark request approved
$user_id = (int)$row['user_id'];
$date = $row['date'];
$status = $row['status'];
$notes = $row['notes'] ?? '';

$ins = $pdo->prepare("INSERT INTO attendance (user_id, date, status, notes, marked_by) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status), notes = VALUES(notes), marked_by = VALUES(marked_by)");
$ins->execute([$user_id, $date, $status, $notes, $admin_id]);
$pdo->prepare("UPDATE attendance_requests SET request_status = 'approved', reviewed_by = ?, reviewed_at = NOW() WHERE id = ?")->execute([$admin_id, $id]);
echo json_encode(['success' => true, 'message' => 'Attendance marked.']);
