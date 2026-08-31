<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/auth.php';
requireLogin();

header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false]);
    exit;
}

$id = (int)($_POST['id'] ?? 0);
$status = in_array($_POST['status'] ?? '', ['pending','in_progress','completed']) ? $_POST['status'] : '';

if ($id < 1 || !$status) {
    echo json_encode(['success' => false]);
    exit;
}

$is_admin = isAdmin();
$sql = "UPDATE tasks SET status = ? WHERE id = ?";
$params = [$status, $id];

if (!$is_admin) {
    $sql .= " AND assigned_to = ?";
    $params[] = $_SESSION['user_id'];
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

if ($stmt->rowCount()) {
    // Fetch task title for notification
    $tstmt = $pdo->prepare("SELECT title, assigned_to FROM tasks WHERE id = ?");
    $tstmt->execute([$id]);
    $task = $tstmt->fetch();
    $taskTitle = $task['title'] ?? 'Task';
    
    if ($status === 'completed') {
        $pdo->prepare("UPDATE tasks SET completed_at = NOW() WHERE id = ?")->execute([$id]);
    }
    
    // Notify Admins about the status change
    $empName = $_SESSION['user_name'] ?? 'An employee';
    notifyAdmins($pdo, "$empName updated status of \"$taskTitle\" to " . strtoupper($status), "task_update", "/admin/tasks.php");
}

echo json_encode(['success' => true]);
?>
