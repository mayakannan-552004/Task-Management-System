<?php
ob_start();
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/auth.php';
requireLogin();
$currentUser = getCurrentUser();
$userId = $currentUser['id'];
ob_end_clean();
ini_set('display_errors', 0);

$type = $_GET['type'] ?? 'performance';
$month = (int)($_GET['month'] ?? date('n'));
$year = (int)($_GET['year'] ?? date('Y'));

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="my_report_' . $type . '_' . $year . '_' . sprintf('%02d', $month) . '.csv"');

$out = fopen('php://output', 'w');

if ($type === 'performance') {
    $stmt = $pdo->prepare("
        SELECT title, status, priority, due_date
        FROM tasks
        WHERE assigned_to = ?
        ORDER BY due_date DESC
    ");
    $stmt->execute([$userId]);
    fputcsv($out, ['Task Title', 'Status', 'Priority', 'Due Date']);
    while ($r = $stmt->fetch()) {
        fputcsv($out, [$r['title'], $r['status'], $r['priority'], $r['due_date']]);
    }
} elseif ($type === 'attendance') {
    $stmt = $pdo->prepare("
        SELECT date, status, check_in, check_out
        FROM attendance
        WHERE user_id = ? AND YEAR(date)=? AND MONTH(date)=?
        ORDER BY date DESC
    ");
    $stmt->execute([$userId, $year, $month]);
    fputcsv($out, ['Date', 'Status', 'Check In', 'Check Out']);
    while ($r = $stmt->fetch()) {
        $status = ($r['status'] === 'late') ? 'present' : $r['status'];
        fputcsv($out, [$r['date'], $status, $r['check_in'], $r['check_out']]);
    }
} else {
    $stmt = $pdo->prepare("
        SELECT base_salary, bonus, deductions, net_salary, payment_status, payment_date
        FROM payroll
        WHERE user_id = ? AND month = ? AND year = ?
    ");
    $stmt->execute([$userId, $month, $year]);
    fputcsv($out, ['Base Salary', 'Bonus', 'Deductions', 'Net Salary', 'Status', 'Payment Date']);
    while ($r = $stmt->fetch()) {
        fputcsv($out, [$r['base_salary'], $r['bonus'], $r['deductions'], $r['net_salary'], $r['payment_status'], $r['payment_date']]);
    }
}
fclose($out);
exit;
