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
$user_id = (int)($_POST['user_id'] ?? 0);
$month = (int)($_POST['month'] ?? 1);
$year = (int)($_POST['year'] ?? date('Y'));
$base_salary = (float)($_POST['base_salary'] ?? 0);
$bonus = (float)($_POST['bonus'] ?? 0);
$deductions = (float)($_POST['deductions'] ?? 0);
$payment_status = !empty($_POST['is_paid']) ? 'paid' : 'pending';
$net_salary = $base_salary + $bonus - $deductions;
if ($net_salary < 0) $net_salary = 0;

if ($user_id < 1) {
    echo json_encode(['success' => false, 'message' => 'Select employee.']);
    exit;
}

$payment_date = ($payment_status === 'paid') ? date('Y-m-d') : null;

if ($id) {
    // Check if change conflicts with another existing record
    $stmt = $pdo->prepare("SELECT id FROM payroll WHERE user_id=? AND month=? AND year=? AND id != ?");
    $stmt->execute([$user_id, $month, $year, $id]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Payroll already exists for this employee and month.']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE payroll SET user_id=?, month=?, year=?, base_salary=?, bonus=?, deductions=?, net_salary=?, payment_status=?, payment_date=? WHERE id=?");
    $stmt->execute([$user_id, $month, $year, $base_salary, $bonus, $deductions, $net_salary, $payment_status, $payment_date, $id]);
    
    // Notify Employee
    $monthName = date("F", mktime(0, 0, 0, $month, 10));
    if ($payment_status === 'paid') {
        $msg = "Your salary for $monthName $year has been paid. Amount: " . number_format($net_salary, 2);
    } else {
        $msg = "Your payroll record for $monthName $year has been updated. Status: " . ucfirst($payment_status);
    }
    addNotification($pdo, $user_id, $msg, "payroll", "/employee/payroll.php");
    
    echo json_encode(['success' => true, 'message' => 'Payroll updated.']);
} else {
    $stmt = $pdo->prepare("SELECT id FROM payroll WHERE user_id=? AND month=? AND year=?");
    $stmt->execute([$user_id, $month, $year]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Payroll already exists for this employee and month.']);
        exit;
    }
    $stmt = $pdo->prepare("INSERT INTO payroll (user_id, month, year, base_salary, bonus, deductions, net_salary, payment_status, payment_date) VALUES (?,?,?,?,?,?,?,?,?)");
    $stmt->execute([$user_id, $month, $year, $base_salary, $bonus, $deductions, $net_salary, $payment_status, $payment_date]);
    
    // Notify Employee
    $monthName = date("F", mktime(0, 0, 0, $month, 10));
    if ($payment_status === 'paid') {
        $msg = "Your salary for $monthName $year has been paid. Amount: " . number_format($net_salary, 2);
    } else {
        $msg = "A new payroll record for $monthName $year has been generated. Status: " . ucfirst($payment_status);
    }
    addNotification($pdo, $user_id, $msg, "payroll", "/employee/payroll.php");
    
    echo json_encode(['success' => true, 'message' => 'Payroll added.']);
}
