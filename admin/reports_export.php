<?php
ob_start();
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/auth.php';
requireAdmin();
ob_end_clean();
ini_set('display_errors', 0);

$type = $_GET['type'] ?? 'performance';
$month = (int)($_GET['month'] ?? date('n'));
$year = (int)($_GET['year'] ?? date('Y'));

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="report_' . $type . '_' . $year . '_' . sprintf('%02d', $month) . '.csv"');

$out = fopen('php://output', 'w');

if ($type === 'performance') {
    $stmt = $pdo->prepare("
        SELECT u.full_name, d.name as dept,
               (SELECT COUNT(*) FROM tasks t WHERE t.assigned_to = u.id AND t.status = 'completed') as completed,
               (SELECT COUNT(*) FROM tasks t WHERE t.assigned_to = u.id AND t.status IN ('pending','in_progress')) as pending
        FROM users u
        LEFT JOIN departments d ON d.id = u.department_id
        WHERE u.role = 'employee'
        ORDER BY completed DESC
    ");
    $stmt->execute();
    fputcsv($out, ['Employee', 'Department', 'Completed Tasks', 'Pending Tasks']);
    while ($r = $stmt->fetch()) {
        fputcsv($out, [$r['full_name'], $r['dept'] ?? '', $r['completed'], $r['pending']]);
    }
} elseif ($type === 'attendance') {
    $stmt = $pdo->prepare("
        SELECT u.full_name, COUNT(a.id) as present_days
        FROM users u
        LEFT JOIN attendance a ON a.user_id = u.id AND YEAR(a.date)=? AND MONTH(a.date)=? AND a.status='present'
        WHERE u.role = 'employee'
        GROUP BY u.id, u.full_name
    ");
    $stmt->execute([$year, $month]);
    fputcsv($out, ['Employee', 'Present Days']);
    while ($r = $stmt->fetch()) {
        fputcsv($out, [$r['full_name'], $r['present_days']]);
    }
} else {
    $stmt = $pdo->prepare("SELECT u.full_name, p.base_salary, p.bonus, p.deductions, p.net_salary, p.payment_status FROM payroll p JOIN users u ON u.id = p.user_id WHERE p.month = ? AND p.year = ?");
    $stmt->execute([$month, $year]);
    fputcsv($out, ['Employee', 'Base', 'Bonus', 'Deductions', 'Net', 'Status']);
    while ($r = $stmt->fetch()) {
        fputcsv($out, [$r['full_name'], $r['base_salary'], $r['bonus'], $r['deductions'], $r['net_salary'], $r['payment_status']]);
    }
}
fclose($out);
exit;
