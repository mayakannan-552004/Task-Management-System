<?php
$pageTitle = 'Leave Info';
require_once __DIR__ . '/includes/header.php';

$uid = $currentUser['id'];
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

// My leave requests (applied by me) - safe if table missing
$leaveRequests = [];
try {
    $stmtLr = $pdo->prepare("SELECT id, from_date, to_date, reason, status, created_at FROM leave_requests WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
    $stmtLr->execute([$uid]);
    $leaveRequests = $stmtLr->fetchAll();
} catch (PDOException $e) {
    $leaveRequests = [];
}

// Leave records (attendance status = leave) - approved leaves
$stmt = $pdo->prepare("
    SELECT id, date, status, notes, created_at
    FROM attendance
    WHERE user_id = ? AND (status = 'leave' OR (status = 'absent' AND notes = 'Approved Leave'))
    AND YEAR(date) = ? AND MONTH(date) = ?
    ORDER BY date DESC
");
$stmt->execute([$uid, $year, $month]);
$leaveRecords = $stmt->fetchAll();

$summaryStmt = $pdo->prepare("
    SELECT YEAR(date) as y, COUNT(*) as days
    FROM attendance
    WHERE user_id = ? AND (status = 'leave' OR (status = 'absent' AND notes = 'Approved Leave'))
    GROUP BY YEAR(date)
    ORDER BY y DESC
    LIMIT 5
");
$summaryStmt->execute([$uid]);
$yearSummary = $summaryStmt->fetchAll();

$months = [];
for ($m = 1; $m <= 12; $m++) $months[$m] = date('F', mktime(0,0,0,$m,1));
$years = range(date('Y'), date('Y') - 5);
?>
<div class="card glass">
    <div class="card-header">
        <h3>Apply Leave</h3>
        <button type="button" class="btn btn-primary" data-modal="modalApplyLeave">+ Apply Leave</button>
    </div>
</div>

<div class="card glass" style="margin-top: 20px;">
    <div class="card-header">
        <h3>My Leave Requests</h3>
    </div>
    <p class="muted" style="margin-bottom: 12px;">Applied leaves go to Admin for approval. After approval, they appear in Leave dates below.</p>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>From</th>
                    <th>To</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Applied On</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($leaveRequests as $r): ?>
                <tr>
                    <td><?= date('M d, Y', strtotime($r['from_date'])) ?></td>
                    <td><?= date('M d, Y', strtotime($r['to_date'])) ?></td>
                    <td><?= htmlspecialchars($r['reason'] ?? '—') ?></td>
                    <td><span class="badge status-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
                    <td><?= date('M d, Y H:i', strtotime($r['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($leaveRequests)): ?>
                <tr><td colspan="5" class="empty-row">No leave applications yet. Click "+ Apply Leave" to submit.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card glass" style="margin-top: 20px;">
    <div class="card-header">
        <h3>Leave Summary &amp; Approved Dates</h3>
        <form method="get" class="filter-form-inline">
            <select name="month" class="filter-select">
                <?php foreach ($months as $m => $name): ?>
                    <option value="<?= $m ?>" <?= $month === $m ? 'selected' : '' ?>><?= $name ?></option>
                <?php endforeach; ?>
            </select>
            <select name="year" class="filter-select">
                <?php foreach ($years as $y): ?>
                    <option value="<?= $y ?>" <?= $year === $y ? 'selected' : '' ?>><?= $y ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-outline">Apply</button>
        </form>
    </div>
    <div class="leave-summary-cards">
        <?php foreach ($yearSummary as $ys): ?>
        <div class="stat-card glass">
            <span class="stat-value"><?= (int)$ys['days'] ?></span>
            <span class="stat-label">Leave days (<?= $ys['y'] ?>)</span>
        </div>
        <?php endforeach; ?>
        <?php if (empty($yearSummary)): ?>
        <p class="empty-state">No approved leave yet.</p>
        <?php endif; ?>
    </div>
    <h4 style="margin: 16px 0 8px 0; font-size: 1rem;">Approved leave dates - <?= $months[$month] ?> <?= $year ?></h4>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($leaveRecords as $r): ?>
                <tr>
                    <td><?= date('l, M d, Y', strtotime($r['date'])) ?></td>
                    <td><span class="badge status-absent"><?= $r['status'] === 'leave' ? 'Leave' : 'Approved Leave' ?></span></td>
                    <td><?= htmlspecialchars($r['notes'] ?? '—') ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($leaveRecords)): ?>
                <tr><td colspan="3" class="empty-row">No leave in this month.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal glass" id="modalApplyLeave">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Apply Leave</h3>
            <button type="button" class="modal-close" aria-label="Close">&times;</button>
        </div>
        <form id="formApplyLeaveModal" method="post" action="<?= BASE_URL ?>/employee/leave_apply_save.php">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="modal_from_date">From Date</label>
                        <input type="date" id="modal_from_date" name="from_date" required>
                    </div>
                    <div class="form-group">
                        <label for="modal_to_date">To Date</label>
                        <input type="date" id="modal_to_date" name="to_date" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="modal_reason">Reason (optional)</label>
                    <textarea id="modal_reason" name="reason" rows="2" placeholder="e.g. Personal"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline modal-cancel">Cancel</button>
                <button type="submit" class="btn btn-primary">Submit to Admin</button>
            </div>
        </form>
    </div>
</div>
<script>
document.querySelector('[data-modal="modalApplyLeave"]').addEventListener('click', function() {
    document.getElementById('modalApplyLeave').classList.add('active');
});
document.getElementById('formApplyLeaveModal').addEventListener('submit', function(e) {
    e.preventDefault();
    var fd = new FormData(this);
    var url = (window.BASE_URL || '') + '/employee/leave_apply_save.php';
    fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) { alert(data.message); location.reload(); }
            else alert(data.message || 'Error');
        });
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
