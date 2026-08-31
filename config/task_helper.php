<?php
/**
 * Task Helper - Handles overdue checks and notifications
 */

/**
 * Sync and process tasks for overdue status and notifications
 */
function processTaskStatus($pdo) {
    $today = date('Y-m-d');
    
    // 1. Mark tasks as 'overdue' if deadline passed and not completed/cancelled
    try {
        // Find tasks that just became overdue
        $stmt = $pdo->prepare("
            SELECT t.id, t.title, t.assigned_to, t.deadline, u.full_name as assignee_name
            FROM tasks t
            JOIN users u ON t.assigned_to = u.id
            WHERE t.deadline < ? 
            AND t.status NOT IN ('completed', 'cancelled', 'overdue')
            AND t.deadline IS NOT NULL
        ");
        $stmt->execute([$today]);
        $overdueTasks = $stmt->fetchAll();

        foreach ($overdueTasks as $task) {
            // Update status to overdue
            $pdo->prepare("UPDATE tasks SET status = 'overdue' WHERE id = ?")->execute([$task['id']]);

            // Notify Employee
            $notifMsg = "Task Overdue: \"" . $task['title'] . "\" (Deadline: " . ($task['deadline'] ?? 'Unknown') . ")";
            $pdo->prepare("INSERT INTO notifications (user_id, message, type, link) VALUES (?, ?, 'task_overdue', ?)")
                ->execute([$task['assigned_to'], $notifMsg, '/employee/task_view.php?id=' . $task['id']]);

            // Notify All Admins
            $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll(PDO::FETCH_COLUMN);
            $adminMsg = "Employee " . $task['assignee_name'] . " failed to complete task: \"" . $task['title'] . "\"";
            foreach ($admins as $adminId) {
                $pdo->prepare("INSERT INTO notifications (user_id, message, type, link) VALUES (?, ?, 'admin_alert', ?)")
                    ->execute([$adminId, $adminMsg, '/admin/tasks.php']);
            }
        }
    } catch (PDOException $e) {
        // Silently fail if DB issues
    }

    // 2. Warning messages for tasks due today or tomorrow
    try {
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $stmt = $pdo->prepare("
            SELECT id, title, assigned_to, deadline
            FROM tasks 
            WHERE (deadline = ? OR deadline = ?)
            AND status NOT IN ('completed', 'cancelled', 'overdue')
        ");
        $stmt->execute([$today, $tomorrow]);
        $dueSoon = $stmt->fetchAll();

        foreach ($dueSoon as $task) {
            $dateLabel = ($task['deadline'] === $today) ? "TODAY" : "TOMORROW";
            $notifMsg = "Warning: Task \"" . $task['title'] . "\" is due " . $dateLabel . "!";
            
            // Check if notification already sent for this task today to avoid spam
            $check = $pdo->prepare("SELECT id FROM notifications WHERE user_id = ? AND message = ? AND DATE(created_at) = CURDATE()");
            $check->execute([$task['assigned_to'], $notifMsg]);
            if (!$check->fetch()) {
                $pdo->prepare("INSERT INTO notifications (user_id, message, type, link) VALUES (?, ?, 'task_warning', ?)")
                    ->execute([$task['assigned_to'], $notifMsg, '/employee/task_view.php?id=' . $task['id']]);
            }
        }
    } catch (PDOException $e) {
        // Silently fail
    }
}
