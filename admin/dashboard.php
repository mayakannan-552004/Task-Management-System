<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';

// Stats
$totalEmployees = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'employee'")->fetchColumn();
$totalTasks = $pdo->query("SELECT COUNT(*) FROM tasks")->fetchColumn();
$completedTasks = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'completed'")->fetchColumn();
$pendingTasks = $totalTasks - $completedTasks;
$totalDepts = $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
$totalPayroll = $pdo->query("SELECT COUNT(*) FROM payroll")->fetchColumn();

// Attendance for current month
$thisMonth = date('Y-m');
$attendanceCount = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE DATE_FORMAT(date,'%Y-%m') = ? AND status = 'present'");
$attendanceCount->execute([$thisMonth]);
$attendanceCount = $attendanceCount->fetchColumn();

// Department analytics
$deptStats = $pdo->query("
    SELECT d.name, COUNT(u.id) as cnt
    FROM departments d
    LEFT JOIN users u ON u.department_id = d.id AND u.role = 'employee'
    GROUP BY d.id, d.name
    ORDER BY cnt DESC
")->fetchAll();

// Task status analytics
$statusStats = $pdo->query("SELECT status, COUNT(*) as cnt FROM tasks GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$allStatuses = ['pending', 'in_progress', 'completed', 'cancelled', 'overdue'];
foreach($allStatuses as $s) if(!isset($statusStats[$s])) $statusStats[$s] = 0;

// Urgent tasks
$urgentTasks = $pdo->query("
    SELECT t.id, t.title, t.deadline, t.priority, u.full_name
    FROM tasks t
    JOIN users u ON u.id = t.assigned_to
    WHERE t.priority = 'urgent' AND t.status NOT IN ('completed','cancelled')
    ORDER BY t.deadline ASC
    LIMIT 5
")->fetchAll();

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
        <h2 style="font-size: 1.8rem; font-weight: 700;">System Overview</h2>
        <p class="muted">Welcome back, <?= htmlspecialchars($_SESSION['user_name']) ?>! Here's what's happening today.</p>
    </div>
    <div class="header-actions" style="display: flex; gap: 12px;">
        <a href="<?= BASE_URL ?>/admin/tasks.php" class="btn btn-primary" style="padding: 8px 16px; font-size: 0.85rem;">+ Create Task</a>
        <a href="<?= BASE_URL ?>/admin/employees.php" class="btn btn-outline" style="padding: 8px 16px; font-size: 0.85rem;">+ Add Employee</a>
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
        <div class="eom-info">
            <span style="background: rgba(245, 158, 11, 0.1); color: #f59e0b; padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; border: 1px solid rgba(245, 158, 11, 0.2);"><?= htmlspecialchars($eom['award_title']) ?></span>
            <h2 class="eom-name"><?= htmlspecialchars($eom['full_name']) ?></h2>
            <p class="muted" style="font-size: 0.9rem;"><?= htmlspecialchars($eom['position'] ?? 'Team Member') ?> • <span style="color: #f59e0b;"><?= date('F Y', mktime(0,0,0,$eom['month'],1, $eom['year'])) ?></span></p>
            <?php if ($eom['reason']): ?>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 10px; font-style: italic; max-width: 400px;">"<?= htmlspecialchars($eom['reason']) ?>"</p>
            <?php endif; ?>
        </div>
    </div>
    <div style="text-align: right; padding-right: 20px;">
        <div class="eom-medal"><i class="fas fa-trophy"></i></div>
        <p style="color: #f59e0b; font-weight: 600; font-size: 0.8rem; margin-top: 10px; text-transform: uppercase;">Top Performer</p>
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
    <div class="stat-cards" style="grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));">
        <div class="stat-card glass">
            <div class="stat-icon employees">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <span class="stat-value" data-target="<?= (int)$totalEmployees ?>">0</span>
                <span class="stat-label">Total Employees</span>
            </div>
        </div>
        <div class="stat-card glass">
            <div class="stat-icon tasks">
                <i class="fas fa-list-check"></i>
            </div>
            <div class="stat-info">
                <span class="stat-value" data-target="<?= (int)$totalTasks ?>">0</span>
                <span class="stat-label">Total Tasks</span>
            </div>
        </div>
        <div class="stat-card glass">
            <div class="stat-icon completed">
                <i class="fas fa-circle-check"></i>
            </div>
            <div class="stat-info">
                <span class="stat-value" data-target="<?= (int)$completedTasks ?>">0</span>
                <span class="stat-label">Task Complete</span>
            </div>
        </div>
        <div class="stat-card glass">
            <div class="stat-icon pending">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-info">
                <span class="stat-value" data-target="<?= (int)$pendingTasks ?>">0</span>
                <span class="stat-label">Task Pending</span>
            </div>
        </div>
        <div class="stat-card glass">
            <div class="stat-icon payroll">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-info">
                <span class="stat-value" data-target="<?= (int)$totalPayroll ?>">0</span>
                <span class="stat-label">Total Payroll</span>
            </div>
        </div>
        <div class="stat-card glass">
            <div class="stat-icon departments">
                <i class="fas fa-building"></i>
            </div>
            <div class="stat-info">
                <span class="stat-value" data-target="<?= (int)$totalDepts ?>">0</span>
                <span class="stat-label">Total Department</span>
            </div>
        </div>
    </div>

    <div class="dashboard-row" style="grid-template-columns: 1fr 1fr; margin-top: 30px;">
        <div class="card glass">
            <div class="card-header">
                <h3>Department Distribution</h3>
            </div>
            <div style="height: 250px; position: relative;">
                <canvas id="deptChart"></canvas>
            </div>
        </div>
        <div class="card glass">
            <div class="card-header">
                <h3>Task Status Breakdown</h3>
            </div>
            <div style="height: 250px; position: relative;">
                <canvas id="statusChart"></canvas>
            </div>
        </div>
    </div>

    <div class="dashboard-row" style="grid-template-columns: 2fr 1fr; margin-top: 30px; gap: 24px;">
        <div class="card glass">
            <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h3>Urgent Priority Alerts</h3>
                <a href="<?= BASE_URL ?>/admin/tasks.php" class="btn-link" style="font-size: 0.8rem; color: var(--accent-1); text-decoration: none;">View All Tasks →</a>
            </div>
            <?php if (empty($urgentTasks)): ?>
                <p class="empty-state">No urgent tasks at the moment.</p>
            <?php else: ?>
                <div class="table-responsive" style="border: none;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Task Title</th>
                                <th>Assigned To</th>
                                <th>Deadline</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($urgentTasks as $t): ?>
                            <tr>
                                <td style="font-weight: 500;"><?= htmlspecialchars($t['title']) ?></td>
                                <td class="muted"><?= htmlspecialchars($t['full_name']) ?></td>
                                <td style="color: #ef4444;"><?= $t['deadline'] ? date('M d', strtotime($t['deadline'])) : '—' ?></td>
                                <td><a href="<?= BASE_URL ?>/admin/tasks.php?edit=<?= $t['id'] ?>" class="btn-icon">Manage</a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="card glass">
            <div class="card-header">
                <h3>Quick Actions</h3>
            </div>
            <div class="quick-actions-list" style="display: flex; flex-direction: column; gap: 12px;">
                <a href="<?= BASE_URL ?>/admin/payroll.php" class="action-item glass" style="display: flex; align-items: center; gap: 12px; padding: 12px; border-radius: 12px; text-decoration: none; transition: 0.2s; border: 1px solid var(--glass-border);">
                    <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(20, 184, 166, 0.15); color: #14b8a6; display: flex; align-items: center; justify-content: center; font-size: 1.1rem;"><i class="fas fa-money-check-dollar"></i></div>
                    <div>
                        <span style="display: block; font-weight: 600; font-size: 0.9rem; color: var(--text-primary);">Process Payroll</span>
                        <span class="muted" style="font-size: 0.75rem;"><?= $totalPayroll ?> total records</span>
                    </div>
                </a>
                <a href="<?= BASE_URL ?>/admin/attendance.php" class="action-item glass" style="display: flex; align-items: center; gap: 12px; padding: 12px; border-radius: 12px; text-decoration: none; transition: 0.2s; border: 1px solid var(--glass-border);">
                    <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(56, 189, 248, 0.15); color: #38bdf8; display: flex; align-items: center; justify-content: center; font-size: 1.1rem;"><i class="fas fa-clipboard-user"></i></div>
                    <div>
                        <span style="display: block; font-weight: 600; font-size: 0.9rem; color: var(--text-primary);">Attendance Logs</span>
                        <span class="muted" style="font-size: 0.75rem;">Check daily records</span>
                    </div>
                </a>
                <a href="<?= BASE_URL ?>/admin/reports.php" class="action-item glass" style="display: flex; align-items: center; gap: 12px; padding: 12px; border-radius: 12px; text-decoration: none; transition: 0.2s; border: 1px solid var(--glass-border);">
                    <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(245, 158, 11, 0.15); color: #f59e0b; display: flex; align-items: center; justify-content: center; font-size: 1.1rem;"><i class="fas fa-chart-pie"></i></div>
                    <div>
                        <span style="display: block; font-weight: 600; font-size: 0.9rem; color: var(--text-primary);">Analytics Reports</span>
                        <span class="muted" style="font-size: 0.75rem;">Generate summary</span>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>

<style>
.action-item:hover {
    background: rgba(255, 255, 255, 0.08) !important;
    border-color: var(--accent-1) !important;
    transform: translateX(4px);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Department Chart
    const deptCtx = document.getElementById('deptChart').getContext('2d');
    new Chart(deptCtx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_column($deptStats, 'name')) ?>,
            datasets: [{
                data: <?= json_encode(array_column($deptStats, 'cnt')) ?>,
                backgroundColor: ['#38bdf8', '#818cf8', '#c084fc', '#f472b6', '#fbbf24'],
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
                    labels: { color: '#94a3b8', font: { size: 11, family: "'Inter', sans-serif" }, usePointStyle: true, padding: 15 }
                }
            },
            cutout: '70%'
        }
    });

    // Task Status Chart
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    new Chart(statusCtx, {
        type: 'bar',
        data: {
            labels: ['Pending', 'Progress', 'Comp', 'Canc', 'Over'],
            datasets: [{
                label: 'Tasks',
                data: [
                    <?= (int)$statusStats['pending'] ?>,
                    <?= (int)$statusStats['in_progress'] ?>,
                    <?= (int)$statusStats['completed'] ?>,
                    <?= (int)$statusStats['cancelled'] ?>,
                    <?= (int)$statusStats['overdue'] ?>
                ],
                backgroundColor: ['#94a3b8', '#38bdf8', '#10b981', '#ef4444', '#f59e0b'],
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#94a3b8' } },
                x: { grid: { display: false }, ticks: { color: '#94a3b8' } }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });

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
