<?php
$pageTitle = 'Reports';
require_once __DIR__ . '/includes/header.php';

$reportType = $_GET['type'] ?? 'performance';
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

$months = [];
for ($m = 1; $m <= 12; $m++) $months[$m] = date('F', mktime(0,0,0,$m,1));
$years = range(date('Y'), date('Y') - 5);
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="card glass">
    <div class="card-header">
        <h3>Reports</h3>
        <style>
            @media print {
                .sidebar, .topbar, .card-actions, .particles-bg, .btn-primary, .filter-select { display: none !important; }
                .main-content { margin: 0 !important; padding: 0 !important; width: 100% !important; left: 0 !important; position: absolute !important; top: 0 !important; }
                .app-wrapper { display: block !important; }
                .card.glass { background: white !important; border: 1px solid #eee !important; box-shadow: none !important; color: #000 !important; padding: 0 !important; }
                .data-table { width: 100% !important; color: #000 !important; border-collapse: collapse !important; }
                .data-table th, .data-table td { color: #000 !important; border: 1px solid #ccc !important; padding: 8px !important; }
                .data-table th { background-color: #f8f9fa !important; -webkit-print-color-adjust: exact; }
                h3 { color: #000 !important; margin-bottom: 30px; font-size: 24px !important; text-align: center; }
                .report-content { color: #000 !important; }
                body { background: white !important; color: black !important; }
                canvas { max-width: 100% !important; height: auto !important; margin: 0 auto 30px !important; display: block !important; }
                .stat-card.glass { border: 1px solid #ddd !important; background: white !important; color: black !important; }
                .stat-value { color: black !important; }
                .stat-card { border-left: 4px solid #333 !important; }
            }
            .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
        </style>
        <div class="card-actions">
            <select id="reportType" class="filter-select">
                <option value="performance" <?= $reportType === 'performance' ? 'selected' : '' ?>>Performance</option>
                <option value="attendance" <?= $reportType === 'attendance' ? 'selected' : '' ?>>Attendance</option>
                <option value="payroll" <?= $reportType === 'payroll' ? 'selected' : '' ?>>Payroll</option>
            </select>
            <select id="reportMonth" class="filter-select">
                <?php foreach ($months as $m => $name): ?>
                    <option value="<?= $m ?>" <?= $month === $m ? 'selected' : '' ?>><?= $name ?></option>
                <?php endforeach; ?>
            </select>
            <select id="reportYear" class="filter-select">
                <?php foreach ($years as $y): ?>
                    <option value="<?= $y ?>" <?= $year === $y ? 'selected' : '' ?>><?= $y ?></option>
                <?php endforeach; ?>
            </select>
            <button onclick="window.print()" class="btn btn-primary" style="padding: 8px 16px;"><i class="fas fa-print"></i> Print</button>
        </div>
    </div>
    <div class="report-content">
        <?php
        if ($reportType === 'performance') {
            $stmt = $pdo->prepare("
                SELECT u.id, u.full_name, d.name as dept,
                       (SELECT COUNT(*) FROM tasks t WHERE t.assigned_to = u.id AND t.status = 'completed') as completed,
                       (SELECT COUNT(*) FROM tasks t WHERE t.assigned_to = u.id AND t.status IN ('pending','in_progress')) as pending
                FROM users u
                LEFT JOIN departments d ON d.id = u.department_id
                WHERE u.role = 'employee'
            ");
            $stmt->execute();
            $perf = $stmt->fetchAll();
            $totalComp = array_sum(array_column($perf, 'completed'));
            $totalPend = array_sum(array_column($perf, 'pending'));
            $totalAll = $totalComp + $totalPend;
            ?>
            <div class="stats-grid">
                <div class="stat-card glass" style="border-left: 4px solid #6366f1;">
                    <div class="stat-title">Company Total Tasks</div>
                    <div class="stat-value"><?= $totalAll ?></div>
                </div>
                <div class="stat-card glass" style="border-left: 4px solid #10b981;">
                    <div class="stat-title">Total Completed</div>
                    <div class="stat-value text-success"><?= $totalComp ?></div>
                </div>
                <div class="stat-card glass" style="border-left: 4px solid #ef4444;">
                    <div class="stat-title">Total Pending</div>
                    <div class="stat-value text-danger"><?= $totalPend ?></div>
                </div>
            </div>
            <div style="margin-bottom: 30px;">
                <canvas id="performanceChart" style="max-height: 350px;"></canvas>
            </div>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                const ctx = document.getElementById('performanceChart').getContext('2d');
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: <?= json_encode(array_map('htmlspecialchars', array_column($perf, 'full_name'))) ?>,
                        datasets: [{
                            label: 'Completed',
                            data: <?= json_encode(array_column($perf, 'completed')) ?>,
                            backgroundColor: '#10b981',
                            borderRadius: 5
                        }, {
                            label: 'Pending',
                            data: <?= json_encode(array_column($perf, 'pending')) ?>,
                            backgroundColor: '#ef4444',
                            borderRadius: 5
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#94a3b8' } },
                            x: { grid: { display: false }, ticks: { color: '#94a3b8' } }
                        },
                        plugins: { legend: { labels: { color: '#94a3b8' } } }
                    }
                });
            });
            </script>
            <table class="data-table">
                <thead><tr><th>Employee</th><th>Department</th><th>Completed</th><th>Pending</th></tr></thead>
                <tbody>
                <?php foreach ($perf as $p): ?>
                    <tr><td><?= htmlspecialchars($p['full_name']) ?></td><td><?= htmlspecialchars($p['dept'] ?? '—') ?></td><td><?= (int)$p['completed'] ?></td><td><?= (int)$p['pending'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php } elseif ($reportType === 'attendance') {
            $stmt = $pdo->prepare("
                SELECT u.full_name, 
                       (SELECT COUNT(*) FROM attendance a WHERE a.user_id = u.id AND YEAR(a.date)=? AND MONTH(a.date)=? AND (a.status='present' OR a.status='late')) as present,
                       (SELECT COUNT(*) FROM attendance a WHERE a.user_id = u.id AND YEAR(a.date)=? AND MONTH(a.date)=? AND a.status='absent') as absent
                FROM users u
                WHERE u.role = 'employee'
            ");
            $stmt->execute([$year, $month, $year, $month]);
            $att = $stmt->fetchAll();
            $totPres = array_sum(array_column($att, 'present'));
            $totAbs = array_sum(array_column($att, 'absent'));
            ?>
            <div class="stats-grid">
                <div class="stat-card glass" style="border-left: 4px solid #10b981;">
                    <div class="stat-title">Total Present (Avg)</div>
                    <div class="stat-value text-success"><?= $totPres ?></div>
                </div>
                <div class="stat-card glass" style="border-left: 4px solid #ef4444;">
                    <div class="stat-title">Total Absent</div>
                    <div class="stat-value text-danger"><?= $totAbs ?></div>
                </div>
                <div class="stat-card glass" style="border-left: 4px solid #6366f1;">
                    <div class="stat-title">Active Employees</div>
                    <div class="stat-value"><?= count($att) ?></div>
                </div>
            </div>
            <div style="margin-bottom: 30px;">
                <canvas id="attendanceReportChart" style="max-height: 350px;"></canvas>
            </div>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                const ctx = document.getElementById('attendanceReportChart').getContext('2d');
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: <?= json_encode(array_map('htmlspecialchars', array_column($att, 'full_name'))) ?>,
                        datasets: [{
                            label: 'Present',
                            data: <?= json_encode(array_column($att, 'present')) ?>,
                            backgroundColor: '#10b981',
                            borderRadius: 5
                        }, {
                            label: 'Absent',
                            data: <?= json_encode(array_column($att, 'absent')) ?>,
                            backgroundColor: '#ef4444',
                            borderRadius: 5
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#94a3b8' } },
                            x: { grid: { display: false }, ticks: { color: '#94a3b8' } }
                        },
                        plugins: { legend: { labels: { color: '#94a3b8' } } }
                    }
                });
            });
            </script>
            <table class="data-table">
                <thead><tr><th>Employee</th><th>Present</th><th>Absent</th></tr></thead>
                <tbody>
                <?php foreach ($att as $a): ?>
                    <tr><td><?= htmlspecialchars($a['full_name']) ?></td><td><?= (int)$a['present'] ?></td><td><?= (int)$a['absent'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php } else {
            $stmt = $pdo->prepare("
                SELECT u.full_name, p.base_salary, p.bonus, p.deductions, p.net_salary, p.payment_status
                FROM payroll p
                JOIN users u ON u.id = p.user_id
                WHERE p.month = ? AND p.year = ?
            ");
            $stmt->execute([$month, $year]);
            $pay = $stmt->fetchAll();
            $totalNet = array_sum(array_column($pay, 'net_salary'));
            $totalPaid = 0;
            foreach($pay as $p) if($p['payment_status'] === 'paid') $totalPaid++;
            ?>
            <div class="stats-grid">
                <div class="stat-card glass" style="border-left: 4px solid #6366f1;">
                    <div class="stat-title">Total Payroll Expense</div>
                    <div class="stat-value">$<?= number_format($totalNet, 2) ?></div>
                </div>
                <div class="stat-card glass" style="border-left: 4px solid #10b981;">
                    <div class="stat-title">Employees Paid</div>
                    <div class="stat-value text-success"><?= $totalPaid ?> / <?= count($pay) ?></div>
                </div>
            </div>
            <div style="margin-bottom: 30px;">
                <canvas id="payrollChart" style="max-height: 350px;"></canvas>
            </div>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                const ctx = document.getElementById('payrollChart').getContext('2d');
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: <?= json_encode(array_map('htmlspecialchars', array_column($pay, 'full_name'))) ?>,
                        datasets: [{
                            label: 'Net Salary',
                            data: <?= json_encode(array_column($pay, 'net_salary')) ?>,
                            backgroundColor: '#6366f1',
                            borderRadius: 5
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { labels: { color: '#94a3b8' } } }
                    }
                });
            });
            </script>
            <table class="data-table">
                <thead><tr><th>Employee</th><th>Base</th><th>Bonus</th><th>Deductions</th><th>Net</th></tr></thead>
                <tbody>
                <?php foreach ($pay as $p): ?>
                    <tr><td><?= htmlspecialchars($p['full_name']) ?></td><td><?= number_format($p['base_salary'],2) ?></td><td><?= number_format($p['bonus'],2) ?></td><td><?= number_format($p['deductions'],2) ?></td><td><?= number_format($p['net_salary'],2) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php } ?>
    </div>
</div>
<script>
document.getElementById('reportType').addEventListener('change', function() {
    window.location = 'reports.php?type=' + this.value + '&month=' + document.getElementById('reportMonth').value + '&year=' + document.getElementById('reportYear').value;
});
document.getElementById('reportMonth').addEventListener('change', function() {
    window.location = 'reports.php?type=' + document.getElementById('reportType').value + '&month=' + this.value + '&year=' + document.getElementById('reportYear').value;
});
document.getElementById('reportYear').addEventListener('change', function() {
    window.location = 'reports.php?type=' + document.getElementById('reportType').value + '&month=' + document.getElementById('reportMonth').value + '&year=' + this.value;
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
