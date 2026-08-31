<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

header('Content-Type: text/plain');

$tables = ['users', 'tasks', 'notifications', 'task_comments', 'task_files'];

foreach ($tables as $table) {
    try {
        $stmt = $pdo->query("DESCRIBE `$table`");
        echo "Table '$table' exists.\n";
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "  - " . $row['Field'] . " (" . $row['Type'] . ")\n";
        }
    } catch (PDOException $e) {
        echo "Error checking table '$table': " . $e->getMessage() . "\n";
    }
    echo "---------------------------\n";
}

// Check for overdue tasks
try {
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE deadline < ? AND status NOT IN ('completed', 'cancelled')");
    $stmt->execute([$today]);
    $count = $stmt->fetchColumn();
    echo "Tasks that should be overdue (deadline < $today): $count\n";
} catch (PDOException $e) {
    echo "Error counting overdue tasks: " . $e->getMessage() . "\n";
}
