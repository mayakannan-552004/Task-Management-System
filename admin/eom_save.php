<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/auth.php';

requireAdmin();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'auto_eom') {
    $month = (int)($_GET['month'] ?? date('n'));
    $year = (int)($_GET['year'] ?? date('Y'));
    
    // Auto-Calculate logic:
    // 1. Completed tasks in that month
    // 2. Present days in that month
    $stmt = $pdo->prepare("
        SELECT u.id, u.full_name,
               (SELECT COUNT(*) FROM tasks t WHERE t.assigned_to = u.id AND t.status = 'completed' AND YEAR(t.completed_at) = ? AND MONTH(t.completed_at) = ?) as completed_tasks,
               (SELECT COUNT(*) FROM attendance a WHERE a.user_id = u.id AND YEAR(a.date) = ? AND MONTH(a.date) = ? AND (a.status = 'present' OR a.status = 'late')) as present_days
        FROM users u
        WHERE u.role = 'employee' AND u.is_active = 1
        ORDER BY completed_tasks DESC, present_days DESC
        LIMIT 1
    ");
    $stmt->execute([$year, $month, $year, $month]);
    $winner = $stmt->fetch();

    if ($winner) {
        $user_id = $winner['id'];
        $award_title = "Employee of the Month - " . date('F', mktime(0,0,0,$month,1));
        $reason = "Auto-Calculated: Outstanding performance with " . $winner['completed_tasks'] . " completed tasks and " . $winner['present_days'] . " present days for the month of " . date('F', mktime(0,0,0,$month,1)) . ".";

        // Insert or update
        $check = $pdo->prepare("SELECT id FROM employee_of_month WHERE month = ? AND year = ?");
        $check->execute([$month, $year]);
        if ($check->fetch()) {
            $pdo->prepare("UPDATE employee_of_month SET user_id = ?, award_title = ?, reason = ? WHERE month = ? AND year = ?")
                ->execute([$user_id, $award_title, $reason, $month, $year]);
        } else {
            $pdo->prepare("INSERT INTO employee_of_month (user_id, month, year, award_title, reason) VALUES (?, ?, ?, ?, ?)")
                ->execute([$user_id, $month, $year, $award_title, $reason]);
        }

        // Notify
        $notifMsg = "System Award: Congratulations " . $winner['full_name'] . "! You have been automatically selected as the " . $award_title . "!";
        $pdo->prepare("INSERT INTO notifications (user_id, message, type, link) VALUES (?, ?, 'award', '/employee/dashboard.php')")
            ->execute([$user_id, $notifMsg]);

        header('Location: ' . BASE_URL . '/admin/eom_manage.php?success=auto&winner=' . urlencode($winner['full_name']));
        exit;
    } else {
        header('Location: ' . BASE_URL . '/admin/eom_manage.php?error=no_data');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add_eom') {
        $user_id = (int)$_POST['user_id'];
        $month = (int)$_POST['month'];
        $year = (int)$_POST['year'];
        $award_title = trim($_POST['award_title']) ?: 'Employee of the Month';
        $reason = trim($_POST['reason']);

        try {
            // Check if award already exists for this month/year
            $check = $pdo->prepare("SELECT id FROM employee_of_month WHERE month = ? AND year = ?");
            $check->execute([$month, $year]);
            if ($check->fetch()) {
                // Update existing
                $stmt = $pdo->prepare("UPDATE employee_of_month SET user_id = ?, award_title = ?, reason = ? WHERE month = ? AND year = ?");
                $stmt->execute([$user_id, $award_title, $reason, $month, $year]);
            } else {
                // Insert new
                $stmt = $pdo->prepare("INSERT INTO employee_of_month (user_id, month, year, award_title, reason) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$user_id, $month, $year, $award_title, $reason]);
            }

            // Notify
            header('Location: ' . BASE_URL . '/admin/eom_manage.php?success=1');
            exit;
        } catch (PDOException $e) { die("Error: " . $e->getMessage()); }
    }
}

// Delete logic
if (isset($_GET['delete_id'])) {
    $id = (int)$_GET['delete_id'];
    $pdo->prepare("DELETE FROM employee_of_month WHERE id = ?")->execute([$id]);
    header('Location: ' . BASE_URL . '/admin/eom_manage.php?deleted=1');
    exit;
}

header('Location: ' . BASE_URL . '/admin/eom_manage.php');
exit;
