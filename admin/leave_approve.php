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
    $stmt = $pdo->prepare("SELECT id, user_id, from_date, to_date, status FROM leave_requests WHERE id = ? AND status = 'pending'");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Leave requests not set up. Run database_additions.sql']);
    exit;
}
if (!$row) {
    echo json_encode(['success' => false, 'message' => 'Request not found or already processed.']);
    exit;
}

if ($action === 'reject') {
    $pdo->prepare("UPDATE leave_requests SET status = 'rejected', reviewed_by = ?, reviewed_at = NOW() WHERE id = ?")->execute([$admin_id, $id]);
    
    // Notify Employee
    addNotification($pdo, $row['user_id'], "Your leave request for " . $row['from_date'] . " has been REJECTED.", "leave", "/employee/leave.php");
    
    echo json_encode(['success' => true, 'message' => 'Leave request rejected.']);
    exit;
}

// Approve: update leave_requests and create attendance records for each date in range
$from = new DateTime($row['from_date']);
$to = new DateTime($row['to_date']);
$to->modify('+1 day');
$interval = new DateInterval('P1D');
$period = new DatePeriod($from, $interval, $to);
$pdo->beginTransaction();
try {
    foreach ($period as $d) {
        $date = $d->format('Y-m-d');
        $ins = $pdo->prepare("INSERT INTO attendance (user_id, date, status, notes, marked_by) VALUES (?, ?, 'absent', 'Approved Leave', ?) ON DUPLICATE KEY UPDATE status = 'absent', notes = 'Approved Leave', marked_by = ?");
        $ins->execute([$row['user_id'], $date, $admin_id, $admin_id]);
    }
    $pdo->prepare("UPDATE leave_requests SET status = 'approved', reviewed_by = ?, reviewed_at = NOW() WHERE id = ?")->execute([$admin_id, $id]);
    $pdo->commit();

    // Notify Employee
    addNotification($pdo, $row['user_id'], "Your leave request for " . $row['from_date'] . " has been APPROVED. Attendance marked.", "leave", "/employee/leave.php");

    echo json_encode(['success' => true, 'message' => 'Leave approved. Attendance marked.']);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
