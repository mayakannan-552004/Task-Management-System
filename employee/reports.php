<?php
$pageTitle = 'Reports';
require_once __DIR__ . '/includes/header.php';

$userId = $currentUser['id'];
$reportType = $_GET['type'] ?? 'performance';
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

// Fetch extra employee info
$uStmt = $pdo->prepare("SELECT u.*, d.name as dept_name FROM users u LEFT JOIN departments d ON u.department_id = d.id WHERE u.id = ?");
$uStmt->execute([$userId]);
$fullUserInfo = $uStmt->fetch();

$months = [];
for ($m = 1; $m <= 12; $m++) $months[$m] = date('F', mktime(0,0,0,$m,1));
$years = range(date('Y'), date('Y') - 5);
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="card glass">
    <div class="card-header">
        <h3>My Reports</h3>
        <style>
            @media print {
                .sidebar, .topbar, .sidebar-toggle, .card-actions, .particles-bg, .btn-primary, .filter-select, .header-actions, .no-print { display: none !important; }
                .main-content { margin: 0 !important; padding: 0 !important; width: 100% !important; left: 0 !important; position: absolute !important; top: 0 !important; }
                .app-wrapper { display: block !important; }
                .card.glass { background: white !important; border: none !important; box-shadow: none !important; color: #000 !important; padding: 0 !important; }
                .data-table { width: 100% !important; color: #000 !important; border-collapse: collapse !important; font-size: 12px !important; }
                .data-table th, .data-table td { color: #000 !important; border: 1px solid #ddd !important; padding: 8px !important; }
                .data-table th { background-color: #f8f9fa !important; -webkit-print-color-adjust: exact; }
                h3 { display: none; }
                .report-content { color: #000 !important; margin-top: 0 !important; }
                body { background: white !important; color: black !important; }
                canvas { max-width: 100% !important; height: auto !important; margin: 20px auto !important; display: block !important; }
                .stat-card.glass { border: 1px solid #ddd !important; background: white !important; color: black !important; }
                .stat-value { color: black !important; }
                .print-only { display: block !important; }
                .detail-section { margin-top: 30px; border-top: 2px solid #333; padding-top: 20px; }
            }
            .print-only { display: none; }
            .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
        </style>
        <div class="card-actions no-print">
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
        <!-- Professional Print Header -->
        <div class="print-only">
            <div style="display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 3px solid #333; padding-bottom: 15px; margin-bottom: 25px;">
                <div>
                    <h1 style="margin: 0; font-size: 28px; font-weight: 800; color: #333;">TaskFlow Solutions</h1>
                    <p style="margin: 5px 0; color: #666; font-size: 14px;">Official Internal Performance Record</p>
                </div>
                <div style="text-align: right;">
                    <h2 style="margin: 0; font-size: 18px; text-transform: uppercase;"><?= $reportType ?> Report</h2>
                    <p style="margin: 3px 0; font-size: 12px;">Period: <?= $months[$month] ?> <?= $year ?></p>
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; background: #f9fafb; padding: 15px; border-radius: 8px; margin-bottom: 25px; border: 1px solid #ddd;">
                <div style="font-size: 13px; line-height: 1.6;">
                    <p><strong>Employee Name:</strong> <?= htmlspecialchars($fullUserInfo['full_name']) ?></p>
                    <p><strong>Designation:</strong> <?= htmlspecialchars($fullUserInfo['position'] ?: 'Team Member') ?></p>
                </div>
                <div style="font-size: 13px; line-height: 1.6; text-align: right;">
                    <p><strong>Employee ID:</strong> #EMP-<?= str_pad($userId, 4, '0', STR_PAD_LEFT) ?></p>
                    <p><strong>Department:</strong> <?= htmlspecialchars($fullUserInfo['dept_name'] ?: 'Operations') ?></p>
                </div>
            </div>
        </div>

        <?php
        if ($reportType === 'performance') {
            $stmt = $pdo->prepare("
                SELECT (SELECT COUNT(*) FROM tasks t WHERE t.assigned_to = ? AND t.status = 'completed') as completed,
                       (SELECT COUNT(*) FROM tasks t WHERE t.assigned_to = ? AND t.status IN ('pending','in_progress')) as pending
            ");
            $stmt->execute([$userId, $userId]);
            $perf = $stmt->fetch();
            $completed = (int)($perf['completed'] ?? 0);
            $pending = (int)($perf['pending'] ?? 0);
            $total = $completed + $pending;
            
            // Detailed tasks for print
            $taskStmt = $pdo->prepare("SELECT title, priority, status, created_at FROM tasks WHERE assigned_to = ? ORDER BY created_at DESC LIMIT 50");
            $taskStmt->execute([$userId]);
            $allTasks = $taskStmt->fetchAll();
            ?>
            <div class="stats-grid">
                <div class="stat-card glass" style="border-left: 4px solid #6366f1;">
                    <div class="stat-title">Total Tasks</div>
                    <div class="stat-value"><?= $total ?></div>
                </div>
                <div class="stat-card glass" style="border-left: 4px solid #10b981;">
                    <div class="stat-title">Completed</div>
                    <div class="stat-value text-success"><?= $completed ?></div>
                </div>
                <div class="stat-card glass" style="border-left: 4px solid #ef4444;">
                    <div class="stat-title">Pending</div>
                    <div class="stat-value text-danger"><?= $pending ?></div>
                </div>
            </div>
            <div style="margin-bottom: 30px; display: flex; justify-content: center;">
                <canvas id="performanceChart" style="max-height: 300px; max-width: 600px; width: 100%;"></canvas>
            </div>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                const ctx = document.getElementById('performanceChart').getContext('2d');
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: ['Completed', 'Pending'],
                        datasets: [{
                            label: 'Tasks',
                            data: [<?= $completed ?>, <?= $pending ?>],
                            backgroundColor: ['#10b981', '#ef4444'],
                            borderRadius: 5
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#94a3b8', stepSize: 1 } },
                            x: { grid: { display: false }, ticks: { color: '#94a3b8' } }
                        },
                        plugins: { legend: { display: false } }
                    }
                });
            });
            </script>
            <div class="print-only detail-section">
                <h3 style="display: block; font-size: 16px; margin-bottom: 10px;">Detailed Resource Task Log:</h3>
                <table class="data-table">
                    <thead><tr><th>Task Description</th><th>Priority</th><th>Status</th><th>Date Assigned</th></tr></thead>
                    <tbody>
                        <?php foreach($allTasks as $t): ?>
                        <tr>
                            <td><?= htmlspecialchars($t['title']) ?></td>
                            <td><?= ucfirst($t['priority']) ?></td>
                            <td><?= ucfirst($t['status'] === 'completed' ? 'Success' : $t['status']) ?></td>
                            <td><?= date('d M Y', strtotime($t['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($allTasks)): ?><tr><td colspan="4">No tasks linked in current cycle.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php } elseif ($reportType === 'attendance') {
            $stmt = $pdo->prepare("
                SELECT date, status, check_in, check_out FROM attendance
                WHERE user_id = ? AND YEAR(date) = ? AND MONTH(date) = ?
                ORDER BY date ASC
            ");
            $stmt->execute([$userId, $year, $month]);
            $att = $stmt->fetchAll();
            
            $present = 0;
            $absent = 0;
            foreach ($att as $a) {
                if ($a['status'] === 'present' || $a['status'] === 'late') $present++;
                elseif ($a['status'] === 'absent') $absent++;
            }
            ?>
            <div class="stats-grid">
                <div class="stat-card glass" style="border-left: 4px solid #10b981;">
                    <div class="stat-title">Present Days</div>
                    <div class="stat-value text-success"><?= $present ?></div>
                </div>
                <div class="stat-card glass" style="border-left: 4px solid #ef4444;">
                    <div class="stat-title">Absent Days</div>
                    <div class="stat-value text-danger"><?= $absent ?></div>
                </div>
                <div class="stat-card glass" style="border-left: 4px solid #6366f1;">
                    <div class="stat-title">Total Entry</div>
                    <div class="stat-value"><?= $present + $absent ?></div>
                </div>
            </div>
            <div style="margin-bottom: 30px; display: flex; justify-content: center;">
                <canvas id="attendanceReportChart" style="max-height: 300px; max-width: 600px; width: 100%;"></canvas>
            </div>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                const ctx = document.getElementById('attendanceReportChart').getContext('2d');
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: ['Present', 'Absent'],
                        datasets: [{
                            label: 'Days',
                            data: [<?= $present ?>, <?= $absent ?>],
                            backgroundColor: ['#10b981', '#ef4444'],
                            borderRadius: 5
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#94a3b8', stepSize: 1 } },
                            x: { grid: { display: false }, ticks: { color: '#94a3b8' } }
                        },
                        plugins: { legend: { display: false } }
                    }
                });
            });
            </script>
            <div class="detail-section">
                <h3 style="display: block; font-size: 16px; margin-bottom: 10px;">Monthly Attendance Logs (Current Period):</h3>
                <table class="data-table">
                    <thead><tr><th>Date</th><th>Status</th><th>Record In</th><th>Record Out</th></tr></thead>
                    <tbody>
                        <?php foreach($att as $a): ?>
                        <tr>
                            <td><?= date('d M Y', strtotime($a['date'])) ?></td>
                            <td><?= ucfirst($a['status']) ?></td>
                            <td><?= $a['check_in'] ? date('H:i', strtotime($a['check_in'])) : '—' ?></td>
                            <td><?= $a['check_out'] ? date('H:i', strtotime($a['check_out'])) : '—' ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($att)): ?><tr><td colspan="4">No attendance records found for this period.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php } else {
            $stmt = $pdo->prepare("
                SELECT base_salary, bonus, deductions, net_salary, payment_status, payment_date
                FROM payroll
                WHERE user_id = ? AND month = ? AND year = ?
            ");
            $stmt->execute([$userId, $month, $year]);
            $pay = $stmt->fetch();
            ?>
            <?php if ($pay): ?>
            <div class="stats-grid">
                <div class="stat-card glass" style="border-left: 4px solid #94a3b8;">
                    <div class="stat-title">Base Salary</div>
                    <div class="stat-value">$<?= number_format($pay['base_salary'], 2) ?></div>
                </div>
                <div class="stat-card glass" style="border-left: 4px solid #10b981;">
                    <div class="stat-title">Bonus</div>
                    <div class="stat-value text-success">+$<?= number_format($pay['bonus'], 2) ?></div>
                </div>
                <div class="stat-card glass" style="border-left: 4px solid #ef4444;">
                    <div class="stat-title">Deductions</div>
                    <div class="stat-value text-danger">-$<?= number_format($pay['deductions'], 2) ?></div>
                </div>
                <div class="stat-card glass" style="border-left: 4px solid #6366f1;">
                    <div class="stat-title">Net Salary</div>
                    <div class="stat-value">$<?= number_format($pay['net_salary'], 2) ?></div>
                </div>
            </div>

            <div style="margin-bottom: 30px; display: flex; justify-content: center;">
                <canvas id="payrollChart" style="max-height: 300px; max-width: 600px; width: 100%;"></canvas>
            </div>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                const ctx = document.getElementById('payrollChart').getContext('2d');
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: ['Base', 'Bonus', 'Deduction', 'Net'],
                        datasets: [{
                            data: [<?= $pay['base_salary'] ?>, <?= $pay['bonus'] ?>, <?= $pay['deductions'] ?>, <?= $pay['net_salary'] ?>],
                            backgroundColor: ['#94a3b8', '#10b981', '#ef4444', '#6366f1'],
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
                        plugins: { legend: { display: false } }
                    }
                });
            });
            </script>
            <div class="print-only detail-section">
                <h3 style="display: block; font-size: 16px; margin-bottom: 10px;">Payment Disbursement Details:</h3>
                <p>Status: <strong><?= ucfirst($pay['payment_status']) ?></strong></p>
                <p>Transaction Date: <?= $pay['payment_date'] ? date('M d, Y', strtotime($pay['payment_date'])) : 'In Processing' ?></p>
            </div>
            <?php else: ?>
                <div style="padding: 20px; text-align: center; color: var(--text-muted);">No verified verified found for the current cycle.</div>
            <?php endif; ?>
        <?php } ?>
        
        <!-- Print Footer -->
        <div class="print-only" style="margin-top: 50px; border-top: 1px dotted #ccc; padding-top: 15px; text-align: center;">
             <p style="font-size: 10px; color: #999;">Document generated via TaskFlow Portal | Confidential Internal Use Only | Copyright © <?= date('Y') ?></p>
        </div>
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
