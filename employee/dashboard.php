<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';

$uid = $currentUser['id'];

// Stats
$myTasks = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ?");
$myTasks->execute([$uid]);
$totalTasks = $myTasks->fetchColumn();

$myCompleted = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND status = 'completed'");
$myCompleted->execute([$uid]);
$completedTasks = $myCompleted->fetchColumn();

$myPending = $totalTasks - $completedTasks;

$thisMonth = date('Y-m');
$myAtt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE user_id = ? AND DATE_FORMAT(date,'%Y-%m') = ? AND status = 'present'");
$myAtt->execute([$uid, $thisMonth]);
$attendanceCount = $myAtt->fetchColumn();

$myPayroll = $pdo->prepare("SELECT net_salary, payment_status, payment_date FROM payroll WHERE user_id = ? ORDER BY year DESC, month DESC LIMIT 1");
$myPayroll->execute([$uid]);
$lastPayroll = $myPayroll->fetch();

$recentTasks = $pdo->prepare("SELECT id, title, priority, status, deadline FROM tasks WHERE assigned_to = ? ORDER BY created_at DESC LIMIT 5");
$recentTasks->execute([$uid]);
$recentTasks = $recentTasks->fetchAll();

// Attendance Status Chart Data
$attStats = $pdo->prepare("
    SELECT status, COUNT(*) as cnt 
    FROM attendance 
    WHERE user_id = ? AND DATE_FORMAT(date,'%Y-%m') = ? 
    GROUP BY status
");
$attStats->execute([$uid, $thisMonth]);
$attData = $attStats->fetchAll(PDO::FETCH_KEY_PAIR);

// Ensure all statuses have at least 0 if empty
$statuses = ['present', 'absent'];
foreach($statuses as $s) if(!isset($attData[$s])) $attData[$s] = 0;

// Employee of the Month
$eom = $pdo->query("
    SELECT eom.*, u.full_name, u.avatar, u.position 
    FROM employee_of_month eom
    JOIN users u ON eom.user_id = u.id
    ORDER BY year DESC, month DESC
    LIMIT 1
")->fetch();
?>
<style>
@keyframes float { 0% { transform: translateY(0px); } 50% { transform: translateY(-10px); } 100% { transform: translateY(0px); } }
@keyframes shine { 0% { left: -100%; } 100% { left: 100%; } }
@keyframes rotate-medal { from { transform: rotateY(0deg); } to { transform: rotateY(360deg); } }
.eom-card { position: relative; overflow: hidden; background: linear-gradient(135deg, var(--bg-dark) 0%, #0f172a 100%); border: 1px solid rgba(245, 158, 11, 0.3) !important; transition: 0.3s; }
body.light-mode .eom-card { background: linear-gradient(135deg, #fff 0%, #fef3c7 100%); border: 1px solid rgba(245, 158, 11, 0.4) !important; }
.eom-card::after { content: ""; position: absolute; top: 0; left: -100%; width: 50%; height: 100%; background: linear-gradient(to right, transparent, rgba(255,255,255,0.08), transparent); transform: skewX(-25deg); animation: shine 4s infinite; }
.eom-medal { color: #f59e0b; font-size: 2.5rem; animation: rotate-medal 5s linear infinite; filter: drop-shadow(0 0 10px rgba(245, 158, 11, 0.5)); }
.eom-avatar { width: 80px; height: 80px; border-radius: 50%; border: 3px solid #f59e0b; object-fit: cover; animation: float 3s ease-in-out infinite; box-shadow: 0 10px 20px rgba(0,0,0,0.5); }
.eom-name { color: #f59e0b; font-weight: 700; font-size: 1.4rem; margin: 10px 0 5px; }
.sparkle { position: absolute; width: 4px; height: 4px; background: #f59e0b; border-radius: 50%; opacity: 0; animation: sparkle-anim 2s linear infinite; }
@keyframes sparkle-anim { 0% { transform: scale(0) rotate(0deg); opacity: 0; } 50% { opacity: 1; } 100% { transform: scale(1) translateY(-50px) rotate(180deg); opacity: 0; } }
</style>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="dashboard-header" style="margin-bottom: 30px; display: flex; align-items: center; justify-content: space-between;">
    <div>
        <h2 style="font-size: 1.8rem; font-weight: 700;">Employee Portal</h2>
        <p class="muted">Hello, <?= htmlspecialchars($_SESSION['user_name']) ?>! Welcome back to your dashboard.</p>
    </div>
    <div class="header-actions" style="display: flex; gap: 12px;">
        <a href="<?= BASE_URL ?>/employee/leave.php" class="btn btn-primary" style="padding: 8px 16px; font-size: 0.85rem;">+ Request Leave</a>
        <a href="<?= BASE_URL ?>/employee/profile.php" class="btn btn-outline" style="padding: 8px 16px; font-size: 0.85rem;">Edit Profile</a>
    </div>
</div>

<?php if ($eom): ?>
<div class="card glass eom-card" style="margin-bottom: 30px; padding: 25px; display: flex; align-items: center; justify-content: space-between;">
    <div style="display: flex; align-items: center; gap: 25px;">
        <div style="position: relative;">
            <?php $avatarUrl = getAvatarUrl($eom['avatar']); ?>
            <?php if ($avatarUrl): ?>
                <img src="<?= $avatarUrl ?>" class="eom-avatar" alt="Winner">
            <?php else: ?>
                <div class="eom-avatar" style="background: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 2rem; color: white;">
                    <?= strtoupper(substr($eom['full_name'], 0, 1)) ?>
                </div>
            <?php endif; ?>
            <div style="position: absolute; bottom: -5px; right: -5px; background: #f59e0b; color: #fff; width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 2px solid var(--bg-dark); font-size: 1rem; font-weight: 700;">1</div>
        </div>
        <div class="eom-info" style="flex: 1;">
            <span style="background: rgba(245, 158, 11, 0.1); color: #f59e0b; padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; border: 1px solid rgba(245, 158, 11, 0.2);"><?= htmlspecialchars($eom['award_title']) ?></span>
            <h2 class="eom-name"><?= htmlspecialchars($eom['full_name']) ?></h2>
            <p class="muted" style="font-size: 0.9rem;"><?= htmlspecialchars($eom['position'] ?? 'Team Member') ?> • <span style="color: #f59e0b;"><?= date('F Y', mktime(0,0,0,$eom['month'],1, $eom['year'])) ?></span></p>
            <?php if ($eom['reason']): ?>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 10px; font-style: italic; max-width: 500px;">"<?= htmlspecialchars($eom['reason']) ?>"</p>
            <?php endif; ?>
        </div>
    </div>
    <div style="text-align: right; padding-right: 20px;">
        <div class="eom-medal"><i class="fas fa-medal"></i></div>
        <p style="color: #f59e0b; font-weight: 600; font-size: 0.8rem; margin-top: 10px; text-transform: uppercase;">Top Performance</p>
    </div>
    <!-- Scripted Sparkles -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const card = document.querySelector('.eom-card');
            for(let i=0; i<15; i++) {
                const s = document.createElement('div');
                s.className = 'sparkle';
                s.style.left = Math.random() * 100 + '%';
                s.style.top = Math.random() * 100 + '%';
                s.style.animationDelay = Math.random() * 2 + 's';
                card.appendChild(s);
            }
        });
    </script>
</div>
<?php endif; ?>

<div class="dashboard-grid">
    <div class="stat-cards" style="grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));">
        <div class="stat-card glass">
            <div class="stat-icon tasks">
                <i class="fas fa-list-check"></i>
            </div>
            <div class="stat-info">
                <span class="stat-value" data-target="<?= (int)$totalTasks ?>">0</span>
                <span class="stat-label">Assigned Tasks</span>
            </div>
        </div>
        <div class="stat-card glass">
            <div class="stat-icon completed">
                <i class="fas fa-circle-check"></i>
            </div>
            <div class="stat-info">
                <span class="stat-value" data-target="<?= (int)$completedTasks ?>">0</span>
                <span class="stat-label">Tasks Completed</span>
            </div>
        </div>
        <div class="stat-card glass">
            <div class="stat-icon pending">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-info">
                <span class="stat-value" data-target="<?= (int)$myPending ?>">0</span>
                <span class="stat-label">Tasks Pending</span>
            </div>
        </div>
        <div class="stat-card glass">
            <div class="stat-icon attendance">
                <i class="fas fa-user-clock"></i>
            </div>
            <div class="stat-info">
                <span class="stat-value" data-target="<?= (int)$attendanceCount ?>">0</span>
                <span class="stat-label">Days Present (<?= date('M') ?>)</span>
            </div>
        </div>
    </div>

    <div class="dashboard-row" style="grid-template-columns: 2fr 1fr; margin-top: 30px; gap: 24px;">
        <div class="card glass">
            <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h3>Recent Task Assignments</h3>
                <a href="<?= BASE_URL ?>/employee/tasks.php" class="btn-link" style="font-size: 0.8rem; color: var(--accent-1); text-decoration: none;">View All Tasks →</a>
            </div>
            <?php if (empty($recentTasks)): ?>
                <p class="empty-state">No tasks assigned yet.</p>
            <?php else: ?>
                <div class="table-responsive" style="border: none;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Task Title</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Deadline</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentTasks as $t): ?>
                            <tr>
                                <td style="font-weight: 500;"><?= htmlspecialchars($t['title']) ?></td>
                                <td><span class="badge priority-<?= $t['priority'] ?>"><?= ucfirst($t['priority']) ?></span></td>
                                <td><span class="badge status-<?= $t['status'] ?>"><?= str_replace('_',' ',$t['status']) ?></span></td>
                                <td class="muted"><?= $t['deadline'] ? date('M d', strtotime($t['deadline'])) : '—' ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="card glass">
            <div class="card-header">
                <h3>Office Announcements</h3>
            </div>
            <div class="notice-list" style="padding: 10px 15px;">
                <?php
                // Get holidays + notices (global ones OR targeted to current user)
                $stmtAnn = $pdo->prepare("
                    (SELECT 'mention' as type, title, content, created_at FROM notices WHERE is_active = 1 AND target_user = ?)
                    UNION
                    (SELECT 'notice' as type, title, content, created_at FROM notices WHERE is_active = 1 AND target_user IS NULL)
                    UNION
                    (SELECT 'holiday' as type, title, CONCAT('Office Holiday on ', DATE_FORMAT(holiday_date, '%M %d, %Y')) as content, created_at FROM holidays)
                    ORDER BY created_at DESC 
                    LIMIT 4
                ");
                $stmtAnn->execute([$uid]);
                $announcements = $stmtAnn->fetchAll();
                
                if (empty($announcements)): ?>
                    <p class="empty-state" style="padding: 20px;">No active announcements.</p>
                <?php else: 
                    foreach ($announcements as $a): 
                        $isMention = ($a['type'] === 'mention');
                        $isHoliday = ($a['type'] === 'holiday');
                        $bgColor = $isMention ? 'rgba(16, 185, 129, 0.08)' : ($isHoliday ? 'rgba(56, 189, 248, 0.08)' : 'rgba(255,255,255,0.03)');
                        $borderColor = $isMention ? 'rgba(16, 185, 129, 0.2)' : ($isHoliday ? 'rgba(56, 189, 248, 0.2)' : 'var(--glass-border)');
                        $titleColor = $isMention ? '#10b981' : ($isHoliday ? '#38bdf8' : 'var(--primary)');
                        $icon = $isMention ? '<i class="fas fa-user-tag"></i> ' : ($isHoliday ? '<i class="fas fa-calendar-star"></i> ' : '');
                    ?>
                        <div class="notice-item" style="padding: 15px; border-radius: 12px; margin-bottom: 12px; background: <?= $bgColor ?>; border: 1px solid <?= $borderColor ?>;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 5px;">
                                <h4 style="font-size: 0.9rem; font-weight: 600; color: <?= $titleColor ?>;">
                                    <?= $icon ?><?= htmlspecialchars($a['title']) ?>
                                    <?php if($isMention): ?> <span style="font-size: 0.7rem; background: #10b981; color: white; padding: 2px 6px; border-radius: 4px; margin-left: 5px;">FOR YOU</span> <?php endif; ?>
                                </h4>
                                <span style="font-size: 0.7rem; color: var(--text-muted);"><?= date('M d', strtotime($a['created_at'])) ?></span>
                            </div>
                            <p style="font-size: 0.8rem; line-height: 1.4; color: var(--text-muted);">
                                <?= nl2br(htmlspecialchars($a['content'])) ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="dashboard-row" style="grid-template-columns: 1fr 1fr; margin-top: 30px; gap: 24px;">
        <div class="card glass">
            <div class="card-header">
                <h3>Latest Payroll</h3>
            </div>
            <?php if ($lastPayroll): ?>
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 10px 20px;">
                    <div>
                        <span class="muted" style="display: block; font-size: 0.8rem;">Net Salary Received</span>
                        <h2 style="font-size: 2.2rem; font-weight: 700; margin: 4px 0;"><?= number_format($lastPayroll['net_salary'], 2) ?></h2>
                        <span class="badge status-<?= $lastPayroll['payment_status'] ?>" style="padding: 4px 12px;"><?= ucfirst($lastPayroll['payment_status']) ?></span>
                    </div>
                    <?php if ($lastPayroll['payment_status'] === 'paid' && $lastPayroll['payment_date']): ?>
                        <div style="text-align: right;">
                            <span class="muted" style="display: block; font-size: 0.75rem;">Disbursement Date</span>
                            <span style="font-weight: 600; font-size: 0.95rem;"><?= date('M d, Y', strtotime($lastPayroll['payment_date'])) ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <p class="empty-state">No payroll record yet.</p>
            <?php endif; ?>
        </div>

        <div class="card glass">
            <div class="card-header">
                <h3>Quick Actions</h3>
            </div>
            <div class="quick-actions-list" style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <a href="<?= BASE_URL ?>/employee/attendance.php" class="action-item glass" style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; padding: 15px; border-radius: 15px; text-decoration: none; transition: 0.2s; border: 1px solid var(--glass-border);">
                    <div style="width: 45px; height: 45px; border-radius: 12px; background: rgba(56, 189, 248, 0.15); color: #38bdf8; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;"><i class="fas fa-calendar-check"></i></div>
                    <span style="font-weight: 600; font-size: 0.85rem; color: var(--text-primary);">Attendance</span>
                </a>
                <a href="<?= BASE_URL ?>/employee/tasks.php" class="action-item glass" style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; padding: 15px; border-radius: 15px; text-decoration: none; transition: 0.2s; border: 1px solid var(--glass-border);">
                    <div style="width: 45px; height: 45px; border-radius: 12px; background: rgba(129, 140, 248, 0.15); color: #818cf8; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;"><i class="fas fa-tasks"></i></div>
                    <span style="font-weight: 600; font-size: 0.85rem; color: var(--text-primary);">My Tasks</span>
                </a>
                <a href="<?= BASE_URL ?>/employee/payroll.php" class="action-item glass" style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; padding: 15px; border-radius: 15px; text-decoration: none; transition: 0.2s; border: 1px solid var(--glass-border);">
                    <div style="width: 45px; height: 45px; border-radius: 12px; background: rgba(20, 184, 166, 0.15); color: #14b8a6; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;"><i class="fas fa-file-invoice-dollar"></i></div>
                    <span style="font-weight: 600; font-size: 0.85rem; color: var(--text-primary);">Payslips</span>
                </a>
                <a href="<?= BASE_URL ?>/employee/leave.php" class="action-item glass" style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; padding: 15px; border-radius: 15px; text-decoration: none; transition: 0.2s; border: 1px solid var(--glass-border);">
                    <div style="width: 45px; height: 45px; border-radius: 12px; background: rgba(245, 158, 11, 0.15); color: #f59e0b; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;"><i class="fas fa-house-user"></i></div>
                    <span style="font-weight: 600; font-size: 0.85rem; color: var(--text-primary);">Leave Info</span>
                </a>
            </div>
        </div>
    </div>
</div>

<style>
.action-item:hover {
    background: rgba(255, 255, 255, 0.08) !important;
    border-color: var(--accent-1) !important;
    transform: translateY(-4px);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {


    // Animate Counters
    const counters = document.querySelectorAll('.stat-value');
    counters.forEach(counter => {
        const target = +counter.getAttribute('data-target');
        const count = +counter.innerText;
        const inc = target / 50;
        if (target > 0) {
            const updateCount = () => {
                const current = +counter.innerText;
                if (current < target) {
                    counter.innerText = Math.ceil(current + inc);
                    setTimeout(updateCount, 20);
                } else {
                    counter.innerText = target;
                }
            };
            updateCount();
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
