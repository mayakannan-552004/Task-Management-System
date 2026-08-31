<?php
$pageTitle = 'My Tasks';
require_once __DIR__ . '/includes/header.php';

$uid = $currentUser['id'];
$stmt = $pdo->prepare("
    SELECT t.id, t.title, t.description, t.priority, t.status, t.deadline, t.created_at,
           (SELECT COUNT(*) FROM task_comments WHERE task_id = t.id) as comment_count,
           (SELECT COUNT(*) FROM task_files WHERE task_id = t.id) as file_count
    FROM tasks t
    WHERE t.assigned_to = ?
    ORDER BY FIELD(t.status,'overdue','in_progress','pending','completed','cancelled'), t.deadline ASC
");
$stmt->execute([$uid]);
$tasks = $stmt->fetchAll();
?>
<div class="card glass table-card">
    <div class="card-header">
        <h3>My Tasks</h3>
        <input type="text" id="searchMyTasks" class="search-input" placeholder="Search tasks...">
    </div>
    <p class="task-assigned-note">Tasks assigned to you by Admin — update status as you work.</p>
    <div class="table-responsive">
        <table class="data-table" id="myTasksTable">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Deadline</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tasks as $t): ?>
                <tr id="task-<?= $t['id'] ?>" data-id="<?= (int)$t['id'] ?>">
                    <td>
                        <strong><?= htmlspecialchars($t['title']) ?></strong>
                        <div style="font-size: 0.75rem; margin-top: 4px; display: flex; gap: 8px;">
                            <?php if ($t['comment_count'] > 0): ?><span class="muted"><i class="fas fa-comment"></i> <?= $t['comment_count'] ?></span><?php endif; ?>
                            <?php if ($t['file_count'] > 0): ?><span class="muted"><i class="fas fa-paperclip"></i> <?= $t['file_count'] ?></span><?php endif; ?>
                        </div>
                        <?php if ($t['description']): ?><small class="muted" style="display:block; margin-top:4px;"><?= htmlspecialchars(substr($t['description'],0,80)) ?><?= strlen($t['description'])>80?'...':'' ?></small><?php endif; ?>
                    </td>
                    <td><span class="badge priority-<?= $t['priority'] ?>"><?= ucfirst($t['priority']) ?></span></td>
                    <td><span class="badge status-<?= $t['status'] ?>"><?= str_replace('_',' ',$t['status']) ?></span></td>
                    <td><?= $t['deadline'] ? date('M d, Y', strtotime($t['deadline'])) : '—' ?></td>
                    <td>
                        <div style="display: flex; gap: 8px; align-items: center;">
                            <a href="<?= BASE_URL ?>/employee/task_view.php?id=<?= $t['id'] ?>" class="btn btn-primary" style="padding: 6px 12px; font-size: 0.8rem;">View</a>
                            <?php if (!in_array($t['status'], ['completed','cancelled'])): ?>
                            <select class="status-update-select" data-id="<?= (int)$t['id'] ?>" style="padding: 6px 10px; font-size: 0.8rem; min-width: 120px;">
                                <option value="pending" <?= $t['status']==='pending'?'selected':'' ?>>Pending</option>
                                <option value="in_progress" <?= $t['status']==='in_progress'?'selected':'' ?>>In Progress</option>
                                <option value="completed">Complete</option>
                            </select>
                            <?php else: ?>
                            <span class="muted" style="font-size: 0.8rem; font-style: italic;">No actions available</span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($tasks)): ?>
                <tr><td colspan="5" class="empty-row">No tasks assigned.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
document.querySelectorAll('.status-update-select').forEach(function(sel) {
    sel.addEventListener('change', function() {
        var id = this.dataset.id;
        var status = this.value;
        fetch((window.BASE_URL || '') + '/employee/task_status.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'id=' + id + '&status=' + status
        }).then(function(r) { return r.json(); }).then(function(data) {
            if (data.success) location.reload();
        });
    });
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
