<?php
$pageTitle = 'My Attendance';
require_once __DIR__ . '/includes/header.php';
$uid = $currentUser['id'];
processMissingAttendance($pdo, $uid);
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

// My attendance requests - safe if table missing
$myRequests = [];
try {
    $stmtAr = $pdo->prepare("SELECT id, date, status, notes, request_status, created_at FROM attendance_requests WHERE user_id = ? ORDER BY created_at DESC LIMIT 30");
    $stmtAr->execute([$uid]);
    $myRequests = $stmtAr->fetchAll();
} catch (PDOException $e) {
    $myRequests = [];
}

$stmt = $pdo->prepare("
    SELECT date, status, check_in, check_out, notes
    FROM attendance
    WHERE user_id = ? AND YEAR(date) = ? AND MONTH(date) = ?
    ORDER BY date DESC
");
$stmt->execute([$uid, $year, $month]);
$records = $stmt->fetchAll();

$summary = $pdo->prepare("
    SELECT status, COUNT(*) as cnt FROM attendance
    WHERE user_id = ? AND YEAR(date) = ? AND MONTH(date) = ?
    GROUP BY status
");
$summary->execute([$uid, $year, $month]);
$summaryRows = [];
while ($r = $summary->fetch()) {
    $summaryRows[$r['status']] = (int)$r['cnt'];
}

$months = [];
for ($m = 1; $m <= 12; $m++) $months[$m] = date('F', mktime(0,0,0,$m,1));
$years = range(date('Y'), date('Y') - 5);
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


<div class="card glass" style="margin-top: 20px;">
    <div class="card-header">
        <h3>Attendance Summary - <?= $months[$month] ?> <?= $year ?></h3>
        <div class="card-actions">
            <form method="get" id="attFilterForm" style="display:flex;gap:8px;align-items:center">
                <select name="month" onchange="document.getElementById('attFilterForm').submit()"><?php foreach ($months as $m => $n): ?><option value="<?= $m ?>" <?= $month===$m?'selected':'' ?>><?= $n ?></option><?php endforeach; ?></select>
                <select name="year" onchange="document.getElementById('attFilterForm').submit()"><?php foreach ($years as $y): ?><option value="<?= $y ?>" <?= $year===$y?'selected':'' ?>><?= $y ?></option><?php endforeach; ?></select>
            </form>
        </div>
    </div>
    <?php
    $totalRecords = (int)($summaryRows['present'] ?? 0) + (int)($summaryRows['absent'] ?? 0) + (int)($summaryRows['leave'] ?? 0) + (int)($summaryRows['half_day'] ?? 0);
    $attendanceRate = $totalRecords > 0 ? round((((int)($summaryRows['present'] ?? 0) + ((int)($summaryRows['half_day'] ?? 0) * 0.5)) / $totalRecords) * 100, 1) : 0;
    ?>
    <div class="attendance-summary-wrap" style="display: flex; flex-direction: column; gap: 24px; margin-bottom: 30px;">
        <div class="stat-cards-row" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px;">
            <div class="stat-card glass" style="display: flex; align-items: center; gap: 20px; padding: 20px 25px;">
                <div class="stat-icon" style="background: rgba(16, 185, 129, 0.15); color: #10b981; width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;"><i class="fas fa-check-circle"></i></div>
                <div>
                    <span class="stat-value" style="font-size: 1.8rem; display: block;"><?= (int)($summaryRows['present'] ?? 0) ?></span>
                    <span class="stat-label">Days Present</span>
                </div>
            </div>
            <div class="stat-card glass" style="display: flex; align-items: center; gap: 20px; padding: 20px 25px;">
                <div class="stat-icon" style="background: rgba(239, 68, 68, 0.15); color: #ef4444; width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;"><i class="fas fa-times-circle"></i></div>
                <div>
                    <span class="stat-value" style="font-size: 1.8rem; display: block;"><?= (int)($summaryRows['absent'] ?? 0) + (int)($summaryRows['leave'] ?? 0) ?></span>
                    <span class="stat-label">Days Absent / Leave</span>
                </div>
            </div>
            <div class="stat-card glass" style="display: flex; align-items: center; gap: 20px; padding: 20px 25px; border: 1px solid var(--accent-1); background: rgba(56, 189, 248, 0.05);">
                <div class="stat-icon" style="background: rgba(56, 189, 248, 0.15); color: #38bdf8; width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;"><i class="fas fa-chart-line"></i></div>
                <div>
                    <span class="stat-value" style="font-size: 1.8rem; display: block; color: var(--accent-1); text-shadow: 0 0 10px rgba(56, 189, 248, 0.3);"><?= $attendanceRate ?>%</span>
                    <span class="stat-label">Attendance Rate</span>
                </div>
            </div>
        </div>
        <div class="card glass chart-full-card" style="margin-top: 0; padding: 30px; display: flex; align-items: center; justify-content: center;">
            <div style="height: 300px; width: 100%; max-width: 500px; position: relative;">
                <canvas id="attendanceChart"></canvas>
            </div>
        </div>
    </div>


    <div class="table-responsive">
        <table class="data-table">
            <thead><tr><th>Date</th><th>Status</th><th>Check In</th><th>Check Out</th><th>Notes</th></tr></thead>
            <tbody>
                <?php foreach ($records as $r): ?>
                <tr>
                    <td><?= date('M d, Y', strtotime($r['date'])) ?></td>
                    <td><span class="badge status-<?= $r['status'] ?>"><?= ucfirst(str_replace('_',' ',$r['status'])) ?></span></td>
                    <td><?= ($r['status'] === 'present' && $r['check_in']) ? date('h:i A', strtotime($r['check_in'])) : '—' ?></td>
                    <td><?= ($r['status'] === 'present' && $r['check_out']) ? date('h:i A', strtotime($r['check_out'])) : '—' ?></td>
                    <td><?= htmlspecialchars($r['notes'] ?? '') ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($records)): ?>
                <tr><td colspan="5" class="empty-row">No attendance records for this month.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const attCtx = document.getElementById('attendanceChart').getContext('2d');
    new Chart(attCtx, {
        type: 'doughnut',
        data: {
            labels: ['Present', 'Absent'],
            datasets: [{
                data: [<?= (int)($summaryRows['present'] ?? 0) ?>, <?= (int)($summaryRows['absent'] ?? 0) + (int)($summaryRows['leave'] ?? 0) ?>],
                backgroundColor: ['#38bdf8', '#f59e0b'],
                borderWidth: 0,
                hoverOffset: 15
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: { 
                        color: '#94a3b8', 
                        font: { size: 14, family: "'Plus Jakarta Sans', sans-serif", weight: '500' }, 
                        usePointStyle: true, 
                        padding: 25 
                    }
                },
                tooltip: {
                    padding: 12,
                    backgroundColor: 'rgba(15, 23, 42, 0.9)',
                    titleFont: { size: 14 },
                    bodyFont: { size: 13 },
                    cornerRadius: 8
                }
            },
            cutout: '75%'
        }
    });
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
