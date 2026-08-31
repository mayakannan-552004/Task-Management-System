<?php
ob_start();
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/auth.php';
requireLogin();
if (isAdmin()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Use employee panel.']);
    exit;
}
ob_end_clean();

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false]);
    exit;
}

$date = $_POST['date'] ?? '';
$status = in_array($_POST['status'] ?? '', ['present','absent']) ? $_POST['status'] : 'present';
$notes = trim($_POST['notes'] ?? '');
$uid = $_SESSION['user_id'];

if (!$date) {
    echo json_encode(['success' => false, 'message' => 'Date required.']);
    exit;
}

// Check if already has a pending request for this date
$chk = $pdo->prepare("SELECT id FROM attendance_requests WHERE user_id = ? AND date = ? AND request_status = 'pending'");
$chk->execute([$uid, $date]);
if ($chk->fetch()) {
    echo json_encode(['success' => false, 'message' => 'You already have a pending request for this date.']);
    exit;
}

try {
    $pdo->prepare("INSERT INTO attendance_requests (user_id, date, status, notes, request_status) VALUES (?, ?, ?, ?, 'pending')")->execute([$uid, $date, $status, $notes]);
    echo json_encode(['success' => true, 'message' => 'Attendance request submitted. Admin will mark it.']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Attendance request feature not ready. Admin should run database_additions.sql']);
}
