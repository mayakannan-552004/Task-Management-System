<?php
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/config/auth.php';
require_once dirname(__DIR__, 2) . '/config/task_helper.php';
requireAdmin();
processTaskStatus($pdo);
$currentUser = getCurrentUser();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

// Fetch unread notifications
$unreadNotifs = [];
$unreadCount = 0;
try {
    // Get total count
    $cstmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $cstmt->execute([$currentUser['id']]);
    $unreadCount = $cstmt->fetchColumn();

    // Get recent 5
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$currentUser['id']]);
    $unreadNotifs = $stmt->fetchAll();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Admin') ?> - Employee Task Management</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dashboard-professional.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="particles-bg" id="particles"></div>
    <div class="app-wrapper">
        <aside class="sidebar">
            <div class="sidebar-brand">
                <div class="brand-icon">
                    <i class="fas fa-layer-group"></i>
                </div>
                <span class="brand-text">TaskFlow</span>
            </div>
            <nav class="sidebar-nav">
                <a href="<?= BASE_URL ?>/" class="nav-item">
                    <span class="nav-icon"><i class="fas fa-house"></i></span>
                    <span>Home</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/dashboard.php" class="nav-item <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                    <span class="nav-icon"><i class="fas fa-chart-line"></i></span>
                    <span>Dashboard</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/calendar.php" class="nav-item <?= $currentPage === 'calendar' ? 'active' : '' ?>">
                    <span class="nav-icon"><i class="fas fa-calendar-days"></i></span>
                    <span>Team Calendar</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/employees.php" class="nav-item <?= $currentPage === 'employees' ? 'active' : '' ?>">
                    <span class="nav-icon"><i class="fas fa-users"></i></span>
                    <span>Employees</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/tasks.php" class="nav-item <?= $currentPage === 'tasks' ? 'active' : '' ?>">
                    <span class="nav-icon"><i class="fas fa-list-check"></i></span>
                    <span>Tasks</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/attendance.php" class="nav-item <?= $currentPage === 'attendance' ? 'active' : '' ?>">
                    <span class="nav-icon"><i class="fas fa-calendar-alt"></i></span>
                    <span>Attendance</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/leave_requests.php" class="nav-item <?= $currentPage === 'leave_requests' ? 'active' : '' ?>">
                    <span class="nav-icon"><i class="fas fa-clipboard-list"></i></span>
                    <span>Leave Requests</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/payroll.php" class="nav-item <?= $currentPage === 'payroll' ? 'active' : '' ?>">
                    <span class="nav-icon"><i class="fas fa-file-invoice-dollar"></i></span>
                    <span>Payroll</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/reports.php" class="nav-item <?= $currentPage === 'reports' ? 'active' : '' ?>">
                    <span class="nav-icon"><i class="fas fa-chart-pie"></i></span>
                    <span>Reports</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/notices.php" class="nav-item <?= $currentPage === 'notices' ? 'active' : '' ?>">
                    <span class="nav-icon"><i class="fas fa-bullhorn"></i></span>
                    <span>Notice Board</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/eom_manage.php" class="nav-item <?= $currentPage === 'eom_manage' ? 'active' : '' ?>">
                    <span class="nav-icon"><i class="fas fa-medal"></i></span>
                    <span>Awards (EOM)</span>
                </a>

                <a href="<?= BASE_URL ?>/employee/profile.php" class="nav-item <?= $currentPage === 'profile' ? 'active' : '' ?>">
                    <span class="nav-icon"><i class="fas fa-user-circle"></i></span>
                    <span>My Profile</span>
                </a>
            </nav>
            <div class="sidebar-footer">
                <a href="<?= BASE_URL ?>/logout.php" class="nav-item logout">Logout</a>
            </div>
        </aside>
        <main class="main-content">
            <header class="topbar">
                <button type="button" class="sidebar-toggle" aria-label="Toggle menu">☰</button>
                <h1 class="page-title"><?= htmlspecialchars($pageTitle ?? 'Admin') ?></h1>
                
                <div class="topbar-actions" style="display: flex; align-items: center; gap: 20px;">

                    <!-- Notification Bell -->
                    <div class="notif-dropdown" style="position: relative;">
                        <button type="button" class="btn-icon" id="notifBell" style="font-size: 1.2rem; color: var(--text-muted); position: relative;">
                            <i class="fas fa-bell"></i>
                            <?php if ($unreadCount > 0): ?>
                                <span class="notif-badge" style="position: absolute; top: -5px; right: -5px; background: #ef4444; color: white; border-radius: 50%; width: 18px; height: 18px; font-size: 0.7rem; display: flex; align-items: center; justify-content: center; border: 2px solid var(--bg-dark);"><?= $unreadCount ?></span>
                            <?php endif; ?>
                        </button>
                        <div class="dropdown-menu glass" id="notifMenu" style="display: none; position: absolute; right: 0; top: 100%; width: 300px; background: var(--bg-sidebar); border: 1px solid var(--glass-border); border-radius: 12px; margin-top: 10px; padding: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.5); z-index: 1000;">
                            <h4 style="margin-bottom: 12px; font-size: 0.9rem; border-bottom: 1px solid var(--glass-border); padding-bottom: 8px;">Notifications</h4>
                            <?php if (empty($unreadNotifs)): ?>
                                <p class="muted" style="font-size: 0.85rem; padding: 10px; text-align: center;">No new notifications</p>
                            <?php else: ?>
                                <div class="notif-list" style="max-height: 300px; overflow-y: auto;">
                                    <?php foreach ($unreadNotifs as $n): ?>
                                        <div class="notif-item" style="padding: 10px; border-radius: 8px; margin-bottom: 8px; background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border);">
                                            <?php if ($n['link']): ?>
                                                <a href="<?= BASE_URL . $n['link'] ?>" style="text-decoration: none; color: inherit;">
                                                    <p style="font-size: 0.85rem; margin-bottom: 4px;"><?= htmlspecialchars($n['message']) ?></p>
                                                </a>
                                            <?php else: ?>
                                                <p style="font-size: 0.85rem; margin-bottom: 4px;"><?= htmlspecialchars($n['message']) ?></p>
                                            <?php endif; ?>
                                            <span style="font-size: 0.7rem; color: var(--text-muted);"><?= date('M d, H:i', strtotime($n['created_at'])) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="button" id="markAllRead" class="btn-icon" style="width: 100%; text-align: center; margin-top: 8px; font-size: 0.8rem;">Mark all as read</button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="topbar-user">
                    <?php
                    $avatarUrl = getAvatarUrl($currentUser['avatar'] ?? null);
                    if ($avatarUrl): ?>
                        <img src="<?= htmlspecialchars($avatarUrl) ?>" alt="" class="topbar-avatar">
                    <?php else: ?>
                        <span class="topbar-avatar topbar-avatar-initials"><?= strtoupper(substr($currentUser['name'], 0, 2)) ?></span>
                    <?php endif; ?>
                    <span class="user-name"><?= htmlspecialchars($currentUser['name']) ?></span>
                    <span class="user-badge admin">Admin</span>
                </div>
            </header>
            <div class="content-inner">
            <div class="content-inner">
