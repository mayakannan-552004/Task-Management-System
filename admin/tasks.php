<?php
$pageTitle = 'Task Management';
$extraScript = 'tables.js';
require_once __DIR__ . '/includes/header.php';

$filterStatus = $_GET['status'] ?? '';
$filterPriority = $_GET['priority'] ?? '';
$sql = "
    SELECT t.id, t.title, t.description, t.assigned_to, t.priority, t.status, t.deadline, t.created_at,
           u1.full_name as assigned_to_name, u2.full_name as assigned_by_name,
           (SELECT COUNT(*) FROM task_comments WHERE task_id = t.id) as comment_count,
           (SELECT COUNT(*) FROM task_files WHERE task_id = t.id) as file_count
    FROM tasks t
    LEFT JOIN users u1 ON u1.id = t.assigned_to
    LEFT JOIN users u2 ON u2.id = t.assigned_by
    WHERE 1=1
";
$params = [];
if ($filterStatus !== '') {
    $sql .= " AND t.status = ?";
    $params[] = $filterStatus;
}
if ($filterPriority !== '') {
    $sql .= " AND t.priority = ?";
    $params[] = $filterPriority;
}
$sql .= " ORDER BY t.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

$employees = $pdo->query("SELECT id, full_name FROM users WHERE role = 'employee' ORDER BY full_name")->fetchAll();
?>
<div class="card glass table-card">
    <div class="card-header">
        <h3>Tasks</h3>
        <div class="card-actions">
            <select id="filterStatus" class="filter-select">
                <option value="">All Status</option>
                <option value="pending" <?= $filterStatus === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="in_progress" <?= $filterStatus === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                <option value="completed" <?= $filterStatus === 'completed' ? 'selected' : '' ?>>Completed</option>
                <option value="overdue" <?= $filterStatus === 'overdue' ? 'selected' : '' ?>>Overdue</option>
                <option value="cancelled" <?= $filterStatus === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select>
            <select id="filterPriority" class="filter-select">
                <option value="">All Priority</option>
                <option value="low" <?= $filterPriority === 'low' ? 'selected' : '' ?>>Low</option>
                <option value="medium" <?= $filterPriority === 'medium' ? 'selected' : '' ?>>Medium</option>
                <option value="high" <?= $filterPriority === 'high' ? 'selected' : '' ?>>High</option>
                <option value="urgent" <?= $filterPriority === 'urgent' ? 'selected' : '' ?>>Urgent</option>
            </select>
            <input type="text" id="searchTasks" class="search-input" placeholder="Search tasks...">
            <button type="button" class="btn btn-primary" data-modal="modalTask">+ Add Task</button>
        </div>
    </div>
    <div class="table-responsive">
        <table class="data-table" id="tasksTable">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Assigned To</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Deadline</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tasks as $t): ?>
                <tr data-id="<?= (int)$t['id'] ?>">
                    <td>
                        <strong><?= htmlspecialchars($t['title']) ?></strong>
                        <?php if ($t['comment_count'] > 0 || $t['file_count'] > 0): ?>
                            <div style="font-size: 0.75rem; margin-top: 4px; display: flex; gap: 8px;">
                                <?php if ($t['comment_count'] > 0): ?><span class="muted"><i class="fas fa-comment"></i> <?= $t['comment_count'] ?></span><?php endif; ?>
                                <?php if ($t['file_count'] > 0): ?><span class="muted"><i class="fas fa-paperclip"></i> <?= $t['file_count'] ?></span><?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($t['assigned_to_name'] ?? '—') ?></td>
                    <td><span class="badge priority-<?= $t['priority'] ?>"><?= ucfirst($t['priority']) ?></span></td>
                    <td><span class="badge status-<?= $t['status'] ?>"><?= str_replace('_', ' ', ucfirst($t['status'])) ?></span></td>
                    <td><?= $t['deadline'] ? date('M d, Y', strtotime($t['deadline'])) : '—' ?></td>
                    <td>
                        <div style="display: flex; gap: 8px; align-items: center;">
                            <a href="<?= BASE_URL ?>/employee/task_view.php?id=<?= $t['id'] ?>" class="btn btn-primary" style="padding: 4px 10px; font-size: 0.8rem;">View Activity</a>
                            <button type="button" class="btn-icon edit-task" data-id="<?= (int)$t['id'] ?>" data-title="<?= htmlspecialchars($t['title']) ?>" data-assigned="<?= (int)$t['assigned_to'] ?>" data-priority="<?= htmlspecialchars($t['priority'] ?? 'medium') ?>" data-status="<?= htmlspecialchars($t['status']) ?>" data-deadline="<?= htmlspecialchars($t['deadline'] ?? '') ?>" data-description="<?= htmlspecialchars($t['description'] ?? '') ?>">Edit</button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($tasks)): ?>
                <tr><td colspan="7" class="empty-row">No tasks yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>


<div class="modal glass" id="modalTask">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTaskTitle">Add New Task</h3>
            <button type="button" class="modal-close" aria-label="Close">&times;</button>
        </div>
        <form id="formTask" method="post" action="<?= BASE_URL ?>/admin/task_save.php" enctype="multipart/form-data">
            <input type="hidden" name="id" id="taskId" value="">
            <div class="modal-body">
                <div class="form-group">
                    <label for="task_title">Title</label>
                    <input type="text" id="task_title" name="title" required placeholder="Task title">
                </div>
                <div class="form-group">
                    <label for="task_description">Description</label>
                    <textarea id="task_description" name="description" rows="3" placeholder="Optional description"></textarea>
                </div>
                <div class="form-group">
                    <label for="task_assigned_to">Assigned To</label>
                    <select id="task_assigned_to" name="assigned_to" required>
                        <option value="">— Select Employee —</option>
                        <?php foreach ($employees as $e): ?>
                            <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="task_priority">Priority</label>
                        <select id="task_priority" name="priority">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="task_deadline">Deadline</label>
                    <input type="date" id="task_deadline" name="deadline">
                </div>
                <div class="form-group">
                    <label for="task_file">Attachment (Optional)</label>
                    <input type="file" id="task_file" name="task_file">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline modal-cancel">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Task</button>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
