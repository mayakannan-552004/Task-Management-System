<?php
require_once 'c:/xampp/htdocs/employee/config/database.php';

$names = ['maya', 'karna', 'mark', 'mahaprabhu', 'naruto', 'aafila', 'john'];
$users = [];

foreach ($names as $name) {
    $stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE full_name LIKE ?");
    $stmt->execute(["%$name%"]);
    $result = $stmt->fetchAll();
    if ($result) {
        foreach ($result as $row) {
            $users[] = $row;
        }
    } else {
        echo "User NOT FOUND: $name\n";
    }
}

echo "Found users:\n";
print_r($users);
?>
