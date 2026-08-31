<?php
ob_start();
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/auth.php';
requireAdmin();
ob_end_clean();
ini_set('display_errors', 0);

$month = (int)($_GET['month'] ?? date('n'));
$year = (int)($_GET['year'] ?? date('Y'));

$stmt = $pdo->prepare("
    SELECT u.full_name, u.email, p.month, p.year, p.base_salary, p.bonus, p.deductions, p.net_salary, p.payment_status
    FROM payroll p
    JOIN users u ON u.id = p.user_id
    WHERE p.month = ? AND p.year = ?
    ORDER BY u.full_name
");
$stmt->execute([$month, $year]);
$rows = $stmt->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="payroll_' . $year . '_' . sprintf('%02d', $month) . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Employee', 'Email', 'Month', 'Year', 'Base Salary', 'Bonus', 'Deductions', 'Net Salary']);
foreach ($rows as $r) {
    fputcsv($out, [
        $r['full_name'],
        $r['email'],
        $r['month'],
        $r['year'],
        $r['base_salary'],
        $r['bonus'],
        $r['deductions'],
        $r['net_salary'],
    ]);
}
fclose($out);
exit;
