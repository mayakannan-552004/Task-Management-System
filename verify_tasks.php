<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/task_helper.php';

echo "Before processing:\n";
$stmt = $pdo->query("SELECT id, title, status, deadline FROM tasks WHERE status != 'completed'");
while($row = $stmt->fetch()) {
    echo "ID: {$row['id']} | Title: {$row['title']} | Status: {$row['status']} | Deadline: {$row['deadline']}\n";
}

echo "\nProcessing tasks...\n";
processTaskStatus($pdo);

echo "\nAfter processing:\n";
$stmt = $pdo->query("SELECT id, title, status, deadline FROM tasks WHERE status != 'completed'");
while($row = $stmt->fetch()) {
    echo "ID: {$row['id']} | Title: {$row['title']} | Status: {$row['status']} | Deadline: {$row['deadline']}\n";
}

echo "\nNotifications created:\n";
$stmt = $pdo->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 5");
while($row = $stmt->fetch()) {
    echo "User ID: {$row['user_id']} | Msg: {$row['message']} | Type: {$row['type']}\n";
}
