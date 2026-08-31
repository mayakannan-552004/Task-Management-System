<?php
$pageTitle = 'Leave Requests';
require_once __DIR__ . '/includes/header.php';

$filter = $_GET['status'] ?? 'pending';
$requests = [];
try {
    $stmt = $pdo->prepare("SELECT lr.id, lr.user_id, lr.from_date, lr.to_date, lr.reason, lr.status, lr.created_at, u.full_name FROM leave_requests lr JOIN users u ON u.id = lr.user_id WHERE lr.status = ? ORDER BY lr.created_at DESC");
    $stmt->execute([$filter]);
    $requests = $stmt->fetchAll();
} catch (PDOException $e) {
    $requests = [];
}
?>
<div class="card glass table-card">
    <div class="card-header">
        <h3>Leave Requests</h3>
        <div class="card-actions">
            <select id="filterLeaveStatus" class="filter-select">
                <option value="pending" <?= $filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="approved" <?= $filter === 'approved' ? 'selected' : '' ?>>Approved</option>
                <option value="rejected" <?= $filter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
            </select>
        </div>
    </div>
    <p class="muted" style="margin-bottom: 12px;">Employees apply leave from their panel. Approve to add leave in Attendance.</p>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>From</th>
                    <th>To</th>
                    <th>Reason</th>
                    <th>Applied On</th>
                    <th>Status</th>
                    <?php if ($filter === 'pending'): ?><th>Action</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $r): ?>
                <tr data-id="<?= (int)$r['id'] ?>">
                    <td><?= htmlspecialchars($r['full_name']) ?></td>
                    <td><?= date('M d, Y', strtotime($r['from_date'])) ?></td>
                    <td><?= date('M d, Y', strtotime($r['to_date'])) ?></td>
                    <td><?= htmlspecialchars($r['reason'] ?? '—') ?></td>
                    <td><?= date('M d, Y H:i', strtotime($r['created_at'])) ?></td>
                    <td><span class="badge status-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
                    <?php if ($filter === 'pending'): ?>
                    <td>
                        <button type="button" class="btn-icon leave-approve" data-id="<?= (int)$r['id'] ?>" data-user="<?= (int)$r['user_id'] ?>" data-from="<?= $r['from_date'] ?>" data-to="<?= $r['to_date'] ?>">Approve</button>
                        <button type="button" class="btn-icon leave-reject" data-id="<?= (int)$r['id'] ?>" style="color:#f87171;">Reject</button>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($requests)): ?>
                <tr><td colspan="<?= $filter === 'pending' ? 8 : 7 ?>" class="empty-row">No <?= $filter ?> leave requests.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
document.getElementById('filterLeaveStatus').addEventListener('change', function() {
    window.location = (window.BASE_URL || '') + '/admin/leave_requests.php?status=' + this.value;
});
document.querySelectorAll('.leave-approve').forEach(function(btn) {
    btn.addEventListener('click', function() {
        if (!confirm('Approve this leave? Attendance will be marked as Leave for the date range.')) return;
        var id = this.dataset.id, uid = this.dataset.user, from = this.dataset.from, to = this.dataset.to;
        var fd = new FormData();
        fd.append('id', id);
        fd.append('action', 'approve');
        fd.append('user_id', uid);
        fd.append('from_date', from);
        fd.append('to_date', to);
        fetch((window.BASE_URL || '') + '/admin/leave_approve.php', { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(d) { if (d.success) location.reload(); else alert(d.message || 'Error'); });
    });
});
document.querySelectorAll('.leave-reject').forEach(function(btn) {
    btn.addEventListener('click', function() {
        if (!confirm('Reject this leave request?')) return;
        var id = btn.dataset.id;
        var fd = new FormData();
        fd.append('id', id);
        fd.append('action', 'reject');
        fetch((window.BASE_URL || '') + '/admin/leave_approve.php', { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(d) { if (d.success) location.reload(); else alert(d.message || 'Error'); });
    });
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
