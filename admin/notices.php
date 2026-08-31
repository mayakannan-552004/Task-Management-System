<?php
$pageTitle = 'Notice Board & Holidays';
require_once __DIR__ . '/includes/header.php';

// Fetch all notices (newest first)
$notices = $pdo->query("
    SELECT n.*, u.full_name as author 
    FROM notices n 
    JOIN users u ON n.created_by = u.id 
    ORDER BY n.created_at DESC
")->fetchAll();

// Fetch upcoming holidays
$holidays = $pdo->query("SELECT * FROM holidays WHERE holiday_date >= CURDATE() ORDER BY holiday_date ASC")->fetchAll();
?>

<div class="dashboard-header" style="margin-bottom: 30px; display: flex; align-items: center; justify-content: space-between;">
    <div>
        <h2 style="font-size: 1.8rem; font-weight: 700;">Notice Board</h2>
        <p class="muted">Post announcements and declare official holidays.</p>
    </div>
    <div style="display: flex; gap: 10px;">
        <button class="btn btn-outline" onclick="toggleHolidayForm()">+ Add Holiday</button>
        <button class="btn btn-primary" onclick="toggleNoticeForm()">+ Create Notice</button>
    </div>
</div>

<!-- Holiday Form -->
<div id="holidayForm" class="card glass shadow-lg" style="display: none; margin-bottom: 30px; border: 1px solid var(--primary);">
    <div class="card-header bg-primary-subtle">
        <h3>Declare Office Holiday</h3>
    </div>
    <form action="<?= BASE_URL ?>/admin/notice_save.php" method="POST" style="padding: 20px;">
        <input type="hidden" name="action" value="add_holiday">
        <div class="form-row" style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 15px;">
            <div class="form-group">
                <label style="display: block; margin-bottom: 8px; font-size: 0.9rem;">Holiday Name</label>
                <input type="text" name="title" class="form-control" required placeholder="e.g. Pongal Festival">
            </div>
            <div class="form-group">
                <label style="display: block; margin-bottom: 8px; font-size: 0.9rem;">Date</label>
                <input type="date" name="holiday_date" class="form-control" required>
            </div>
        </div>
        <p class="muted" style="font-size: 0.8rem; margin-bottom: 15px;"><i class="fas fa-info-circle"></i> This will automatically mark all employees as <strong>'Present'</strong> for this date.</p>
        <div class="form-actions" style="display: flex; gap: 10px; justify-content: flex-end;">
            <button type="button" class="btn btn-outline" onclick="toggleHolidayForm()">Cancel</button>
            <button type="submit" class="btn btn-primary">Save Holiday</button>
        </div>
    </form>
</div>

<!-- Notice Form -->
<div id="noticeForm" class="card glass" style="display: none; margin-bottom: 30px;">
    <div class="card-header">
        <h3>Create New Announcement</h3>
    </div>
    <form action="<?= BASE_URL ?>/admin/notice_save.php" method="POST" style="padding: 20px;">
        <input type="hidden" name="action" value="add_notice">
        <div class="form-row" style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 15px;">
            <div class="form-group">
                <label style="display: block; margin-bottom: 8px; font-size: 0.9rem;">Announcement Title</label>
                <input type="text" name="title" class="form-control" required placeholder="Header of the notice">
            </div>
            <div class="form-group">
                <label style="display: block; margin-bottom: 8px; font-size: 0.9rem;">Mention Specific Employee (Optional)</label>
                <select name="target_user" class="form-control">
                    <option value="">— Everyone —</option>
                    <?php 
                    $empsForMention = $pdo->query("SELECT id, full_name, employee_id FROM users WHERE role = 'employee' ORDER BY full_name")->fetchAll();
                    foreach($empsForMention as $efm): ?>
                        <option value="<?= $efm['id'] ?>"><?= htmlspecialchars($efm['full_name']) ?> (<?= htmlspecialchars($efm['employee_id'] ?? 'N/A') ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-group" style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 8px; font-size: 0.9rem;">Content</label>
            <textarea name="content" class="form-control" rows="5" required placeholder="Details of the announcement..."></textarea>
        </div>
        <div class="form-actions" style="display: flex; gap: 10px; justify-content: flex-end;">
            <button type="button" class="btn btn-outline" onclick="toggleNoticeForm()">Cancel</button>
            <button type="submit" class="btn btn-primary">Post Notice</button>
        </div>
    </form>
</div>

<div class="dashboard-row" style="grid-template-columns: 2fr 1fr; gap: 24px;">
    <!-- Notices List -->
    <div class="card glass">
        <div class="card-header">
            <h3>Recent Announcements</h3>
        </div>
        <div class="notif-list" style="padding: 20px;">
            <?php if (empty($notices)): ?>
                <p class="empty-state">No announcements yet.</p>
            <?php else: ?>
                <?php foreach ($notices as $n): ?>
                    <div class="notice-card shadow-sm" style="background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); padding: 20px; border-radius: 12px; margin-bottom: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px;">
                            <h4 style="color: var(--primary); margin: 0;"><?= htmlspecialchars($n['title']) ?></h4>
                            <span class="muted" style="font-size: 0.8rem;"><?= date('M d, Y', strtotime($n['created_at'])) ?></span>
                        </div>
                        <p style="font-size: 0.9rem; line-height: 1.6; color: var(--text-muted);"><?= nl2br(htmlspecialchars($n['content'])) ?></p>
                        <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--glass-border); padding-top: 12px; margin-top: 15px;">
                            <span style="font-size: 0.75rem;"><i class="fas fa-user-circle"></i> <?= htmlspecialchars($n['author']) ?></span>
                            <button onclick="deleteNotice(<?= $n['id'] ?>)" class="btn-icon" style="color: #ef4444;"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Holidays List -->
    <div class="card glass">
        <div class="card-header">
            <h3>Upcoming Holidays</h3>
        </div>
        <div style="padding: 15px;">
            <?php if (empty($holidays)): ?>
                <p class="empty-state">No upcoming holidays.</p>
            <?php else: ?>
                <?php foreach ($holidays as $h): ?>
                    <div class="holiday-item" style="display: flex; align-items: center; gap: 15px; padding: 12px; border-radius: 10px; margin-bottom: 10px; background: rgba(56, 189, 248, 0.05); border: 1px solid rgba(56, 189, 248, 0.1);">
                        <div style="text-align: center; border-right: 1px solid rgba(56, 189, 248, 0.2); padding-right: 12px;">
                            <span style="display: block; font-weight: 700; font-size: 1.1rem; color: var(--primary);"><?= date('d', strtotime($h['holiday_date'])) ?></span>
                            <span style="font-size: 0.7rem; color: var(--text-muted); text-transform: uppercase;"><?= date('M', strtotime($h['holiday_date'])) ?></span>
                        </div>
                        <div style="flex: 1;">
                            <span style="display: block; font-weight: 600; font-size: 0.9rem;"><?= htmlspecialchars($h['title']) ?></span>
                            <span class="muted" style="font-size: 0.75rem;"><?= date('l', strtotime($h['holiday_date'])) ?></span>
                        </div>
                        <button onclick="deleteHoliday(<?= $h['id'] ?>)" class="btn-icon" style="color: #ef4444;"><i class="fas fa-times"></i></button>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function toggleNoticeForm() {
    const f = document.getElementById('noticeForm');
    f.style.display = f.style.display === 'none' ? 'block' : 'none';
    if(f.style.display === 'block') f.scrollIntoView({behavior: 'smooth'});
}
function toggleHolidayForm() {
    const f = document.getElementById('holidayForm');
    f.style.display = f.style.display === 'none' ? 'block' : 'none';
    if(f.style.display === 'block') f.scrollIntoView({behavior: 'smooth'});
}
function deleteNotice(id) {
    if(confirm('Delete this announcement?')) window.location.href = '<?= BASE_URL ?>/admin/notice_save.php?delete_notice=' + id;
}
function deleteHoliday(id) {
    if(confirm('Remove this holiday? Note: Attendance already marked will NOT be changed.')) 
        window.location.href = '<?= BASE_URL ?>/admin/notice_save.php?delete_holiday=' + id;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
