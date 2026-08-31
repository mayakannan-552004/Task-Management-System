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
    echo json_encode(['success' => false]);
    exit;
}

$id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
$date = $_POST['date'] ?? '';
$user_id = (int)($_POST['user_id'] ?? 0);
$status = in_array($_POST['status'] ?? '', ['present','absent']) ? $_POST['status'] : 'present';
$check_in = ($status === 'present' && !empty($_POST['check_in'])) ? $_POST['check_in'] : null;
$check_out = ($status === 'present' && !empty($_POST['check_out'])) ? $_POST['check_out'] : null;
$notes = trim($_POST['notes'] ?? '');
$marked_by = $_SESSION['user_id'];

if (!$date || $user_id < 1) {
    echo json_encode(['success' => false, 'message' => 'Date and employee required.']);
    exit;
}

if ($id) {
    $stmt = $pdo->prepare("UPDATE attendance SET date=?, user_id=?, status=?, check_in=?, check_out=?, notes=?, marked_by=? WHERE id=?");
    $stmt->execute([$date, $user_id, $status, $check_in, $check_out, $notes, $marked_by, $id]);
    
    addNotification($pdo, $user_id, "Admin updated your attendance for $date.", "attendance", "/employee/attendance.php");
    
    echo json_encode(['success' => true, 'message' => 'Attendance updated.']);
} else {
    $stmt = $pdo->prepare("SELECT id FROM attendance WHERE user_id = ? AND date = ?");
    $stmt->execute([$user_id, $date]);
    $existing = $stmt->fetch();
    if ($existing) {
        $stmt = $pdo->prepare("UPDATE attendance SET status=?, check_in=?, check_out=?, notes=?, marked_by=? WHERE id=?");
        $stmt->execute([$status, $check_in, $check_out, $notes, $marked_by, $existing['id']]);
        
        addNotification($pdo, $user_id, "Admin updated your attendance for $date.", "attendance", "/employee/attendance.php");
        
        echo json_encode(['success' => true, 'message' => 'Attendance updated.']);
    } else {
        $stmt = $pdo->prepare("INSERT INTO attendance (user_id, date, status, check_in, check_out, notes, marked_by) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([$user_id, $date, $status, $check_in, $check_out, $notes, $marked_by]);
        
        addNotification($pdo, $user_id, "Admin marked your attendance for $date.", "attendance", "/employee/attendance.php");
        
        echo json_encode(['success' => true, 'message' => 'Attendance saved.']);
    }
}
