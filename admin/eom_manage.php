<?php
$pageTitle = 'Employee of the Month';
require_once __DIR__ . '/includes/header.php';

// Fetch all EOM awards
$awards = $pdo->query("
    SELECT eom.*, u.full_name, u.avatar, u.position, d.name as department
    FROM employee_of_month eom
    JOIN users u ON eom.user_id = u.id
    LEFT JOIN departments d ON u.department_id = d.id
    ORDER BY eom.year DESC, eom.month DESC
")->fetchAll();

$employees = $pdo->query("SELECT id, full_name, position FROM users WHERE role = 'employee' AND is_active = 1 ORDER BY full_name")->fetchAll();
$months = [1=>'January', 2=>'February', 3=>'March', 4=>'April', 5=>'May', 6=>'June', 7=>'July', 8=>'August', 9=>'September', 10=>'October', 11=>'November', 12=>'December'];
?>

<div class="dashboard-header" style="margin-bottom: 30px; display: flex; align-items: center; justify-content: space-between;">
    <div>
        <h2 style="font-size: 1.8rem; font-weight: 700;">Employee of the Month</h2>
        <p class="muted">Recognize outstanding performance across the team.</p>
    </div>
    <div style="display: flex; gap: 10px;">
        <?php 
        $prevMonth = date('n', strtotime('last month'));
        $prevMonthName = date('F', strtotime('last month'));
        $prevYear = date('Y', strtotime('last month'));
        ?>
        <button class="btn btn-outline" style="background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.2);" onclick="autoCalculateEOM(<?= $prevMonth ?>, '<?= $prevMonthName ?>', <?= $prevYear ?>)">Auto-Generate for <?= $prevMonthName ?></button>
        <button class="btn btn-primary" onclick="toggleEomForm()">+ Assign New Award</button>
    </div>
</div>

<?php if(isset($_GET['success']) && $_GET['success'] == 'auto'): ?>
    <div class="card glass" style="border-left: 4px solid #10b981; margin-bottom: 25px; padding: 15px;">
        <p style="color: #10b981; font-weight: 600;"><i class="fas fa-robot"></i> System-Calculated: Congratulations to **<?= htmlspecialchars($_GET['winner']) ?>** for being selected as Employee of the Month!</p>
    </div>
<?php endif; ?>

<!-- EOM Form -->
<div id="eomForm" class="card glass shadow-lg" style="display: none; margin-bottom: 30px; border: 1px solid var(--primary);">
    <div class="card-header bg-primary-subtle">
        <h3>Award Employee of the Month</h3>
    </div>
    <form action="<?= BASE_URL ?>/admin/eom_save.php" method="POST" style="padding: 20px;">
        <input type="hidden" name="action" value="add_eom">
        <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; margin-bottom: 15px;">
            <div class="form-group">
                <label style="display: block; margin-bottom: 8px;">Select Employee</label>
                <select name="user_id" class="form-control" required>
                    <option value="">— Select Employee —</option>
                    <?php foreach($employees as $e): ?>
                        <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['full_name']) ?> (<?= htmlspecialchars($e['position'] ?? 'Member') ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label style="display: block; margin-bottom: 8px;">Month</label>
                <select name="month" class="form-control" required>
                    <?php 
                    $selectedMonth = (int)date('n', strtotime('last month'));
                    $selectedYear = (int)date('Y', strtotime('last month'));
                    foreach($months as $m => $n): 
                    ?>
                        <option value="<?= $m ?>" <?= $selectedMonth == $m ? 'selected' : '' ?>><?= $n ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label style="display: block; margin-bottom: 8px;">Year</label>
                <input type="number" name="year" class="form-control" value="<?= $selectedYear ?>" required min="2020" max="2100">
            </div>
        </div>
        <div class="form-group" style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 8px;">Award Title</label>
            <input type="text" name="award_title" class="form-control" value="Employee of the Month" placeholder="e.g. Star Performer">
        </div>
        <div class="form-group" style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 8px;">Recognition Message / Reason</label>
            <textarea name="reason" class="form-control" rows="3" placeholder="Why is this employee being recognized?"></textarea>
        </div>
        <div class="form-actions" style="display: flex; gap: 10px; justify-content: flex-end;">
            <button type="button" class="btn btn-outline" onclick="toggleEomForm()">Cancel</button>
            <button type="submit" class="btn btn-primary">Publish Award</button>
        </div>
    </form>
</div>

<div class="card glass">
    <div class="card-header">
        <h3>Hall of Fame</h3>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Period</th>
                    <th>Employee</th>
                    <th>Title</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($awards)): ?>
                    <tr><td colspan="4" class="empty-row">No awards given yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($awards as $aw): ?>
                    <tr>
                        <td style="font-weight: 600; color: var(--text-primary);"><?= $months[$aw['month']] ?> <?= $aw['year'] ?></td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <?php $avatar = getAvatarUrl($aw['avatar']); ?>
                                <?php if ($avatar): ?>
                                    <img src="<?= $avatar ?>" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover; border: 1px solid var(--glass-border);">
                                <?php else: ?>
                                    <div style="width: 32px; height: 32px; border-radius: 50%; background: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 0.8rem; color: white;">
                                        <?= strtoupper(substr($aw['full_name'], 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <span style="display: block; font-weight: 500; color: var(--text-primary);"><?= htmlspecialchars($aw['full_name']) ?></span>
                                    <span class="muted" style="font-size: 0.75rem; color: var(--text-muted);"><?= htmlspecialchars($aw['position'] ?? '') ?></span>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.2);"><?= htmlspecialchars($aw['award_title']) ?></span></td>
                        <td>
                            <button onclick="deleteAward(<?= $aw['id'] ?>)" class="btn-icon" style="color: #ef4444;"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function toggleEomForm() {
    const f = document.getElementById('eomForm');
    f.style.display = f.style.display === 'none' ? 'block' : 'none';
    if(f.style.display === 'block') f.scrollIntoView({behavior: 'smooth'});
}
function autoCalculateEOM(month, monthName, year) {
    if(confirm('Allow the system to automatically analyze performance and award Employee of the Month for ' + monthName + ' ' + year + '?')) {
        window.location.href = '<?= BASE_URL ?>/admin/eom_save.php?action=auto_eom&month=' + month + '&year=' + year;
    }
}
function deleteAward(id) {
    if(confirm('Are you sure you want to remove this award record?')) {
        window.location.href = '<?= BASE_URL ?>/admin/eom_save.php?delete_id=' + id;
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
