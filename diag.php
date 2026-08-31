<?php
try {
    $pdo = new PDO("mysql:host=localhost;charset=utf8mb4", 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->query("SHOW DATABASES LIKE 'employee_management'");
    if ($stmt->fetch()) {
        echo "Database exists.\n";
    } else {
        echo "Database NOT FOUND. Available databases:\n";
        foreach ($pdo->query("SHOW DATABASES") as $row) {
            echo $row[0] . "\n";
        }
        exit;
    }
    
    $pdo->exec("USE employee_management");
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    echo "Total users: " . $stmt->fetchColumn() . "\n";
    
    $stmt = $pdo->query("SELECT id, full_name FROM users LIMIT 10");
    echo "First 10 users:\n";
    while ($row = $stmt->fetch(PDO::ASSOC)) {
        echo "- ID: {$row['id']}, Name: {$row['full_name']}\n";
    }
} catch (PDOException $e) {
    echo "Connection error: " . $e->getMessage();
}
?>
