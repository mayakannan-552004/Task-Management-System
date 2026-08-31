<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $taskId = (int)($_POST['task_id'] ?? 0);
    $uid = $_SESSION['user_id'];

    if ($taskId <= 0 || !isset($_FILES['work_file'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid data']);
        exit;
    }

    // Verify task access
    $stmt = $pdo->prepare("SELECT id FROM tasks WHERE id = ? AND (assigned_to = ? OR ? = 'admin')");
    $stmt->execute([$taskId, $uid, $_SESSION['role']]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Access denied']);
        exit;
    }

    $file = $_FILES['work_file'];
    $fileName = $file['name'];
    $fileTmp = $file['tmp_name'];
    
    // Create unique filename
    $ext = pathinfo($fileName, PATHINFO_EXTENSION);
    $newFileName = 'task_' . $taskId . '_' . time() . '_' . uniqid() . '.' . $ext;
    $uploadDir = __DIR__ . '/../uploads/tasks/';
    
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $filePath = 'uploads/tasks/' . $newFileName;
    $dest = $uploadDir . $newFileName;

    if (move_uploaded_file($fileTmp, $dest)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO task_files (task_id, user_id, file_name, file_path) VALUES (?, ?, ?, ?)");
            $stmt->execute([$taskId, $uid, $fileName, $filePath]);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
