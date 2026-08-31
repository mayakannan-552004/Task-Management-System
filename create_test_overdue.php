<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

try {
    // Find an employee
    $emp = $pdo->query("SELECT id FROM users WHERE role = 'employee' LIMIT 1")->fetch();
    if (!$emp) {
        die("No employee found to test with.");
    }
    $empId = $emp['id'];
    
    // Find an admin
    $admin = $pdo->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetch();
    $adminId = $admin ? $admin['id'] : 0;

    // Insert overdue task (deadline yesterday)
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $stmt = $pdo->prepare("INSERT INTO tasks (title, description, assigned_to, assigned_by, priority, status, deadline) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        "Test Overdue Task " . time(),
        "This task should be automatically marked as overdue.",
        $empId,
        $adminId,
        'high',
        'pending',
        $yesterday
    ]);
    
    echo "Test overdue task created for employee ID: $empId with deadline: $yesterday\n";
    echo "Now refresh any page (dashboard or tasks) to trigger the overdue processing.\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
