<?php
ob_start();
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/auth.php';
requireAdminJson();
ob_end_clean();
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false]);
    exit;
}

$id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$assigned_to = (int)($_POST['assigned_to'] ?? 0);
$priority = in_array($_POST['priority'] ?? '', ['low','medium','high','urgent']) ? $_POST['priority'] : 'medium';
$status_input = $_POST['status'] ?? '';
$status = in_array($status_input, ['pending','in_progress', 'completed', 'cancelled']) ? $status_input : 'pending';
$deadline = !empty($_POST['deadline']) ? $_POST['deadline'] : null;
$user_id = $_SESSION['user_id'];

if (strlen($title) < 1) {
    echo json_encode(['success' => false, 'message' => 'Title required.']);
    exit;
}
if ($assigned_to < 1) {
    echo json_encode(['success' => false, 'message' => 'Assign to an employee.']);
    exit;
}

if ($id) {
    // Admin should not update status. Status update only by employee.
    $stmt = $pdo->prepare("UPDATE tasks SET title=?, description=?, assigned_to=?, priority=?, deadline=? WHERE id=?");
    $stmt->execute([$title, $description, $assigned_to, $priority, $deadline, $id]);
    
    // We remove the auto-completion based on status here because admin can't set it to 'completed' anymore.
    /*
    if ($status === 'completed') {
        $pdo->prepare("UPDATE tasks SET completed_at = NOW() WHERE id = ?")->execute([$id]);
    }
    */
    $taskId = $id;
    $message = 'Task updated.';
} else {
    // New tasks always start as 'pending'. Admin cannot set other statuses.
    $status = 'pending';
    $stmt = $pdo->prepare("INSERT INTO tasks (title, description, assigned_to, assigned_by, priority, status, deadline) VALUES (?,?,?,?,?,?,?)");
    $stmt->execute([$title, $description, $assigned_to, $user_id, $priority, $status, $deadline]);
    $taskId = $pdo->lastInsertId();
    $message = 'Task created.';
}

// Handle optional file upload
if ($taskId && isset($_FILES['task_file']) && $_FILES['task_file']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['task_file'];
    $fileName = $file['name'];
    $fileTmp = $file['tmp_name'];
    $ext = pathinfo($fileName, PATHINFO_EXTENSION);
    $newFileName = 'task_' . $taskId . '_adm_' . time() . '_' . uniqid() . '.' . $ext;
    $uploadDir = BASE_PATH . '/uploads/tasks/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
    $filePath = 'uploads/tasks/' . $newFileName;
    if (move_uploaded_file($fileTmp, $uploadDir . $newFileName)) {
        $stmt = $pdo->prepare("INSERT INTO task_files (task_id, user_id, file_name, file_path) VALUES (?, ?, ?, ?)");
        $stmt->execute([$taskId, $user_id, $fileName, $filePath]);
    }
}

echo json_encode(['success' => true, 'message' => $message]);

// Create Notification for the assigned employee
if ($taskId) {
    $notifMsg = $id ? "Task Updated: " . $title : "New Task Assigned: " . $title;
    addNotification($pdo, $assigned_to, $notifMsg, 'task', '/employee/task_view.php?id=' . $taskId);
}
