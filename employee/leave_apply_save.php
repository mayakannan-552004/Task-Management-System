<?php
ob_start();
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/auth.php';
requireLogin();
if (isAdmin()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Use employee panel to apply leave.']);
    exit;
}
ob_end_clean();

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false]);
    exit;
}

$from_date = $_POST['from_date'] ?? '';
$to_date = $_POST['to_date'] ?? '';
$reason = trim($_POST['reason'] ?? '');
$uid = $_SESSION['user_id'];

if (!$from_date || !$to_date) {
    echo json_encode(['success' => false, 'message' => 'From date and To date required.']);
    exit;
}
$from_ts = strtotime($from_date);
$to_ts = strtotime($to_date);
if ($from_ts === false || $to_ts === false || $to_ts < $from_ts) {
    echo json_encode(['success' => false, 'message' => 'Invalid date range.']);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO leave_requests (user_id, from_date, to_date, reason, status) VALUES (?, ?, ?, ?, 'pending')");
    $stmt->execute([$uid, $from_date, $to_date, $reason]);
    
    // Notify Admins
    $empName = $_SESSION['user_name'] ?? 'An employee';
    notifyAdmins($pdo, "$empName has applied for leave from $from_date to $to_date.", "leave_request", "/admin/leave_requests.php");
    
    echo json_encode(['success' => true, 'message' => 'Leave application submitted. Admin will review.']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Leave feature not ready. Admin should run database_additions.sql']);
}
