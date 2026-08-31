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
    $comment = trim($_POST['comment'] ?? '');
    $uid = $_SESSION['user_id'];

    if ($taskId <= 0 || empty($comment)) {
        echo json_encode(['success' => false, 'message' => 'Invalid data']);
        exit;
    }

    // Verify task belongs to user (or user is admin)
    $stmt = $pdo->prepare("SELECT id FROM tasks WHERE id = ? AND (assigned_to = ? OR ? = 'admin')");
    $stmt->execute([$taskId, $uid, $_SESSION['role']]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Access denied']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO task_comments (task_id, user_id, comment) VALUES (?, ?, ?)");
        $stmt->execute([$taskId, $uid, $comment]);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
