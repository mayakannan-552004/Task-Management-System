<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/auth.php';

requireAdmin();

$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add_notice') {
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        $target_user = !empty($_POST['target_user']) ? (int)$_POST['target_user'] : null;
        $uid = $_SESSION['user_id'];

        try {
            $stmt = $pdo->prepare("INSERT INTO notices (title, content, created_by, target_user) VALUES (?, ?, ?, ?)");
            $stmt->execute([$title, $content, $uid, $target_user]);
            
            if ($target_user) {
                // Notify ONLY the mentioned employee
                $notifMsg = "You were mentioned in a custom announcement: \"" . $title . "\"";
                $pdo->prepare("INSERT INTO notifications (user_id, message, type, link) VALUES (?, ?, 'mention', '/employee/dashboard.php')")
                    ->execute([$target_user, $notifMsg]);
            } else {
                // Notify all employees
                $notifMsg = "New Office Announcement: " . $title;
                $emps = $pdo->query("SELECT id FROM users WHERE role = 'employee'")->fetchAll(PDO::FETCH_COLUMN);
                $nstmt = $pdo->prepare("INSERT INTO notifications (user_id, message, type, link) VALUES (?, ?, 'notice', '/employee/dashboard.php')");
                foreach($emps as $eid) $nstmt->execute([$eid, $notifMsg]);
            }

            header('Location: ' . BASE_URL . '/admin/notices.php?success=1');
            exit;
        } catch (PDOException $e) { die("Error: " . $e->getMessage()); }
    }

    if ($action === 'add_holiday') {
        $title = trim($_POST['title']);
        $date = $_POST['holiday_date'];
        $uid = $_SESSION['user_id'];

        try {
            $stmt = $pdo->prepare("INSERT INTO holidays (title, holiday_date) VALUES (?, ?)");
            $stmt->execute([$title, $date]);

            // Auto-post a notice about the holiday
            $content = "The office will be closed on " . date('M d, Y', strtotime($date)) . " (" . date('l', strtotime($date)) . ") for " . $title . ". This day will be considered as 'Present' for all employees.";
            $stmt2 = $pdo->prepare("INSERT INTO notices (title, content, created_by) VALUES (?, ?, ?)");
            $stmt2->execute(["Office Holiday: " . $title, $content, $uid]);

            // Notify all employees
            $notifMsg = "Upcoming Holiday: " . $title . " on " . date('M d', strtotime($date));
            $emps = $pdo->query("SELECT id FROM users WHERE role = 'employee'")->fetchAll(PDO::FETCH_COLUMN);
            $nstmt = $pdo->prepare("INSERT INTO notifications (user_id, message, type, link) VALUES (?, ?, 'holiday', '/employee/dashboard.php')");
            foreach($emps as $eid) $nstmt->execute([$eid, $notifMsg]);

            header('Location: ' . BASE_URL . '/admin/notices.php?holiday_success=1');
            exit;
        } catch (PDOException $e) { die("Error: " . $e->getMessage()); }
    }
}

// Delete logic
if (isset($_GET['delete_notice'])) {
    $id = (int)$_GET['delete_notice'];
    $pdo->prepare("DELETE FROM notices WHERE id = ?")->execute([$id]);
    header('Location: ' . BASE_URL . '/admin/notices.php?deleted=1');
    exit;
}

if (isset($_GET['delete_holiday'])) {
    $id = (int)$_GET['delete_holiday'];
    $pdo->prepare("DELETE FROM holidays WHERE id = ?")->execute([$id]);
    header('Location: ' . BASE_URL . '/admin/notices.php?holiday_deleted=1');
    exit;
}

header('Location: ' . BASE_URL . '/admin/notices.php');
exit;
