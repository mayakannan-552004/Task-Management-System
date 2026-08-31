<?php
$pageTitle = 'Attendance';
$extraScript = 'tables.js';
require_once __DIR__ . '/includes/header.php';
processMissingAttendance($pdo);

$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$filterMonth = sprintf('%02d', $month);
$filterYear = (string)$year;

// Monthly summary: all attendance records for the month
$stmt = $pdo->prepare("
    SELECT a.id, a.user_id, a.date, a.status, a.check_in, a.check_out, a.notes, u.full_name
    FROM attendance a
    JOIN users u ON u.id = a.user_id AND u.role = 'employee'
    WHERE YEAR(a.date) = ? AND MONTH(a.date) = ?
    " . ($userId > 0 ? " AND a.user_id = $userId" : "") . "
    ORDER BY a.date DESC, u.full_name
");
$stmt->execute([$year, $month]);
$records = $stmt->fetchAll();

$employees = $pdo->query("SELECT id, full_name FROM users WHERE role = 'employee' ORDER BY full_name")->fetchAll();

$months = [];
for ($m = 1; $m <= 12; $m++) $months[$m] = date('F', mktime(0,0,0,$m,1));
$years = range(date('Y'), date('Y') - 5);

// Pending attendance requests - safe if table missing
$pendingRequests = [];
try {
    $pendingRequests = $pdo->query("SELECT ar.id, ar.user_id, ar.date, ar.status, ar.notes, ar.created_at, u.full_name FROM attendance_requests ar JOIN users u ON u.id = ar.user_id WHERE ar.request_status = 'pending' ORDER BY ar.date DESC, ar.created_at DESC")->fetchAll();
} catch (PDOException $e) {
    $pendingRequests = [];
}

// Stats for chart
$chartSql = "
    SELECT status, COUNT(*) as cnt 
    FROM attendance 
    WHERE YEAR(date) = ? AND MONTH(date) = ?
";
$chartParams = [$year, $month];
if ($userId > 0) {
    $chartSql .= " AND user_id = ?";
    $chartParams[] = $userId;
}
$chartSql .= " GROUP BY status";

$chartStats = $pdo->prepare($chartSql);
$chartStats->execute($chartParams);
$summary = ['present' => 0, 'absent' => 0];
while($row = $chartStats->fetch()) {
    $summary[$row['status']] = (int)$row['cnt'];
}
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


<div class="card glass table-card">
    <div class="card-header">
        <h3>Attendance Management</h3>
        <div class="card-actions">
            <select id="attMonth" class="filter-select">
                <?php foreach ($months as $m => $name): ?>
                    <option value="<?= $m ?>" <?= $month === $m ? 'selected' : '' ?>><?= $name ?></option>
                <?php endforeach; ?>
            </select>
            <select id="attYear" class="filter-select">
                <?php foreach ($years as $y): ?>
                    <option value="<?= $y ?>" <?= $year === $y ? 'selected' : '' ?>><?= $y ?></option>
                <?php endforeach; ?>
            </select>
            <select id="attUser" class="filter-select">
                <option value="0">All Employees</option>
                <?php foreach ($employees as $e): ?>
                    <option value="<?= $e['id'] ?>" <?= $userId === (int)$e['id'] ? 'selected' : '' ?>><?= htmlspecialchars($e['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px; margin-bottom: 24px;">
        <div class="card glass" style="padding: 20px;">
            <h4 style="margin-bottom: 16px;">Monthly Overview</h4>
            <div style="max-width: 250px; margin: 0 auto;">
                <canvas id="adminAttendanceChart"></canvas>
            </div>
        </div>
        <div class="stat-cards" style="grid-template-columns: repeat(2, 1fr); gap: 16px;">
            <div class="stat-card glass"><span class="stat-value"><?= $summary['present'] ?></span><span class="stat-label">Total Present</span></div>
            <div class="stat-card glass"><span class="stat-value"><?= $summary['absent'] + ($summary['leave'] ?? 0) ?></span><span class="stat-label">Total Absent</span></div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('adminAttendanceChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Present', 'Absent'],
                datasets: [{
                    data: [<?= $summary['present'] ?>, <?= $summary['absent'] + ($summary['leave'] ?? 0) ?>],
                    backgroundColor: ['#38bdf8', '#ef4444'],
                    borderWidth: 0,
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false }
                },
                cutout: '70%'
            }
        });
    });
    </script>
    <div class="table-responsive">
        <table class="data-table" id="attendanceTable">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Employee</th>
                    <th>Status</th>
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th>Notes</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($records as $r): ?>
                <tr data-id="<?= (int)$r['id'] ?>">
                    <td><?= date('M d, Y', strtotime($r['date'])) ?></td>
                    <td><?= htmlspecialchars($r['full_name']) ?></td>
                    <td><span class="badge status-<?= $r['status'] ?>"><?= ucfirst(str_replace('_',' ',$r['status'])) ?></span></td>
                    <td><?= ($r['status'] === 'present' && $r['check_in']) ? date('h:i A', strtotime($r['check_in'])) : '—' ?></td>
                    <td><?= ($r['status'] === 'present' && $r['check_out']) ? date('h:i A', strtotime($r['check_out'])) : '—' ?></td>
                    <td><?= htmlspecialchars($r['notes'] ?? '') ?></td>
                    <td>
                        <button type="button" class="btn-icon edit-attendance" data-id="<?= (int)$r['id'] ?>" data-date="<?= $r['date'] ?>" data-user="<?= (int)$r['user_id'] ?>" data-status="<?= $r['status'] ?>" data-checkin="<?= $r['check_in'] ?>" data-checkout="<?= $r['check_out'] ?>" data-notes="<?= htmlspecialchars($r['notes'] ?? '') ?>">Edit</button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($records)): ?>
                <tr><td colspan="7" class="empty-row">No attendance records for this month.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal glass" id="modalAttendance">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Mark Attendance</h3>
            <button type="button" class="modal-close" aria-label="Close">&times;</button>
        </div>
        <form id="formAttendance" method="post" action="<?= BASE_URL ?>/admin/attendance_save.php">
            <input type="hidden" name="id" id="attId" value="">
            <div class="modal-body">
                <div class="form-group">
                    <label for="att_date">Date</label>
                    <input type="date" id="att_date" name="date" required>
                </div>
                <div class="form-group">
                    <label for="att_user_id">Employee</label>
                    <select id="att_user_id" name="user_id" required>
                        <option value="">— Select Employee —</option>
                        <?php foreach ($employees as $e): ?>
                            <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="att_status">Status</label>
                    <select id="att_status" name="status">
                        <option value="present">Present</option>
                        <option value="absent">Absent</option>
                    </select>
                </div>
                <div class="form-row" id="timeRow">
                    <div class="form-group">
                        <label for="att_check_in">Check In</label>
                        <input type="time" id="att_check_in" name="check_in">
                    </div>
                    <div class="form-group">
                        <label for="att_check_out">Check Out</label>
                        <input type="time" id="att_check_out" name="check_out">
                    </div>
                </div>
                <div class="form-group">
                    <label for="att_notes">Notes</label>
                    <input type="text" id="att_notes" name="notes" placeholder="Optional">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline modal-cancel">Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>
<script>
document.querySelectorAll('.filter-select').forEach(function(select) {
    select.addEventListener('change', function() {
        var month = document.getElementById('attMonth').value;
        var year = document.getElementById('attYear').value;
        var user = document.getElementById('attUser').value;
        window.location = 'attendance.php?month=' + month + '&year=' + year + '&user_id=' + user;
    });
});

document.getElementById('att_status').addEventListener('change', function() {
    document.getElementById('timeRow').style.display = (this.value === 'absent') ? 'none' : 'grid';
});

document.addEventListener('click', function(e) {
    if(e.target.classList.contains('edit-attendance')) {
        setTimeout(function() {
            document.getElementById('timeRow').style.display = (document.getElementById('att_status').value === 'absent') ? 'none' : 'grid';
        }, 50);
    }
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
