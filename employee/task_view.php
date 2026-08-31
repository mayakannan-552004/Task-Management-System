<?php
$pageTitle = 'Task Details';
require_once __DIR__ . '/includes/header.php';

$taskId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$uid = $currentUser['id'];

// Get task details
$isAdmin = isAdmin();
$sql = "
    SELECT t.*, u.full_name as assignee_name 
    FROM tasks t 
    LEFT JOIN users u ON t.assigned_to = u.id 
    WHERE t.id = ?
";
$params = [$taskId];

if (!$isAdmin) {
    $sql .= " AND t.assigned_to = ?";
    $params[] = $uid;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$task = $stmt->fetch();

if (!$task) {
    echo '<div class="alert alert-error">Task not found or access denied.</div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Get comments
$stmt = $pdo->prepare("
    SELECT c.*, u.full_name, u.avatar 
    FROM task_comments c 
    JOIN users u ON c.user_id = u.id 
    WHERE c.task_id = ? 
    ORDER BY c.created_at DESC
");
$stmt->execute([$taskId]);
$comments = $stmt->fetchAll();

// Get files
$stmt = $pdo->prepare("
    SELECT f.*, u.full_name 
    FROM task_files f 
    JOIN users u ON f.user_id = u.id 
    WHERE f.task_id = ? 
    ORDER BY f.created_at DESC
");
$stmt->execute([$taskId]);
$files = $stmt->fetchAll();
?>

<div class="dashboard-grid">
    <div class="dashboard-row">
        <!-- Task Details Section -->
        <div class="card glass">
            <div class="card-header">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <a href="<?= $isAdmin ? BASE_URL.'/admin/tasks.php' : BASE_URL.'/employee/tasks.php' ?>" class="btn-icon" style="padding: 0; font-size: 1.2rem;" title="Back"><i class="fas fa-arrow-left"></i></a>
                    <h3>Task: <?= htmlspecialchars($task['title']) ?></h3>
                </div>
                <span class="badge status-<?= $task['status'] ?>"><?= str_replace('_', ' ', $task['status']) ?></span>
            </div>
            <div class="task-info-content" style="margin-bottom: 24px;">
                <p style="margin-bottom: 16px; line-height: 1.6;"><?= nl2br(htmlspecialchars($task['description'])) ?></p>
                <div class="profile-info-grid">
                    <div class="profile-info-item">
                        <span class="profile-label">Priority</span>
                        <span class="badge priority-<?= $task['priority'] ?>"><?= ucfirst($task['priority']) ?></span>
                    </div>
                    <div class="profile-info-item">
                        <span class="profile-label">Deadline</span>
                        <span class="profile-value"><?= $task['deadline'] ? date('M d, Y', strtotime($task['deadline'])) : 'No deadline' ?></span>
                    </div>
                    <div class="profile-info-item">
                        <span class="profile-label">Assigned At</span>
                        <span class="profile-value"><?= date('M d, Y', strtotime($task['created_at'])) ?></span>
                    </div>
                </div>
            </div>

            <?php if (!$isAdmin && !in_array($task['status'], ['completed', 'cancelled'])): ?>
            <div class="status-update-box" style="padding-top: 20px; border-top: 1px solid var(--glass-border);">
                <label class="profile-label">Update Status</label>
                <div style="display: flex; gap: 12px; margin-top: 8px;">
                    <select id="taskStatusUpdate" class="filter-select" style="flex: 1;">
                        <option value="pending" <?= $task['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="in_progress" <?= $task['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                        <option value="completed" <?= $task['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                    </select>
                    <button id="saveStatusBtn" class="btn btn-primary">Update</button>
                </div>
            </div>
            <?php elseif ($task['status'] === 'completed'): ?>
            <div class="status-update-box" style="padding-top: 20px; border-top: 1px solid var(--glass-border);">
                <i class="fas fa-check-circle" style="color: #10b981;"></i> <span class="muted" style="font-size: 0.9rem; font-style: italic;">This task is completed and cannot be edited.</span>
            </div>
            <?php endif; ?>
        </div>

        <!-- Work Files Section -->
        <div class="card glass">
            <div class="card-header">
                <h3>Work Files</h3>
            </div>
            <?php if (!$isAdmin && !in_array($task['status'], ['completed', 'cancelled'])): ?>
            <form id="fileUploadForm" enctype="multipart/form-data" style="margin-bottom: 20px;">
                <input type="hidden" name="task_id" value="<?= $taskId ?>">
                <div class="form-group">
                    <label>Upload New File</label>
                    <input type="file" name="work_file" id="work_file" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Upload File</button>
            </form>
            <?php endif; ?>

            <div class="file-list" id="fileListContainer">
                <?php if (empty($files)): ?>
                    <p class="empty-state">No files uploaded yet.</p>
                <?php else: ?>
                    <ul class="task-list">
                        <?php foreach ($files as $f): ?>
                            <li>
                                <a href="<?= BASE_URL ?>/<?= $f['file_path'] ?>" target="_blank">
                                    <i class="fas fa-file"></i> <?= htmlspecialchars($f['file_name']) ?>
                                </a>
                                <span class="meta">by <?= htmlspecialchars($f['full_name']) ?> • <?= date('M d, H:i', strtotime($f['created_at'])) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Comments Section -->
    <div class="card glass">
        <div class="card-header">
            <h3>Comments & Updates</h3>
        </div>
        
        <form id="commentForm" style="margin-bottom: 30px;">
            <input type="hidden" name="task_id" value="<?= $taskId ?>">
            <div class="form-group">
                <textarea name="comment" id="commentText" rows="3" placeholder="Add a comment or progress update..." required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Post Comment</button>
        </form>

        <div class="comments-list" id="commentsContainer">
            <?php if (empty($comments)): ?>
                <p class="empty-state">No comments yet.</p>
            <?php else: ?>
                <?php foreach ($comments as $c): ?>
                    <div class="comment-item" style="margin-bottom: 20px; padding: 16px; background: rgba(255,255,255,0.02); border-radius: 12px; border: 1px solid var(--glass-border);">
                        <div style="display: flex; gap: 12px; align-items: center; margin-bottom: 8px;">
                            <?php if ($c['avatar']): ?>
                                <img src="<?= BASE_URL ?>/uploads/avatars/<?= $c['avatar'] ?>" class="topbar-avatar" alt="">
                            <?php else: ?>
                                <div class="topbar-avatar topbar-avatar-initials"><?= strtoupper(substr($c['full_name'], 0, 1)) ?></div>
                            <?php endif; ?>
                            <div>
                                <strong style="display: block; font-size: 0.95rem;"><?= htmlspecialchars($c['full_name']) ?></strong>
                                <span class="muted" style="font-size: 0.75rem;"><?= date('M d, Y • H:i', strtotime($c['created_at'])) ?></span>
                            </div>
                        </div>
                        <div class="comment-text" style="font-size: 0.95rem; line-height: 1.5; color: var(--text-primary);">
                            <?= nl2br(htmlspecialchars($c['comment'])) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Handle Status Update
const saveStatusBtn = document.getElementById('saveStatusBtn');
if (saveStatusBtn) {
    saveStatusBtn.addEventListener('click', function() {
        const status = document.getElementById('taskStatusUpdate').value;
        const btn = this;
        btn.disabled = true;
        btn.innerText = 'Updating...';

        fetch(window.BASE_URL + '/employee/task_status.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'id=<?= $taskId ?>&status=' + status
        }).then(r => r.json()).then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + (data.message || 'Unknown error'));
                btn.disabled = false;
                btn.innerText = 'Update';
            }
        });
    });
}

// Handle Comment Submission
document.getElementById('commentForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const btn = this.querySelector('button');
    btn.disabled = true;
    
    fetch(window.BASE_URL + '/employee/task_comment_save.php', {
        method: 'POST',
        body: formData
    }).then(r => r.json()).then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Error: ' + data.message);
            btn.disabled = false;
        }
    });
});

// Handle File Upload
const fileUploadForm = document.getElementById('fileUploadForm');
if (fileUploadForm) {
    fileUploadForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const btn = this.querySelector('button');
        btn.disabled = true;
        btn.innerText = 'Uploading...';
        
        fetch(window.BASE_URL + '/employee/task_file_upload.php', {
            method: 'POST',
            body: formData
        }).then(r => r.json()).then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
                btn.disabled = false;
                btn.innerText = 'Upload File';
            }
        });
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
