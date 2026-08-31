<?php
require_once 'c:/xampp/htdocs/employee/config/database.php';

$stmt = $pdo->query("SELECT COUNT(*) FROM attendance WHERE date >= '2026-04-01' AND status='present' AND user_id IN (2, 16, 10, 4, 13, 19, 15)");
echo "Records found: " . $stmt->fetchColumn() . "\n";

$stmt = $pdo->query("SELECT u.full_name, COUNT(a.id) as days 
                     FROM users u 
                     JOIN attendance a ON u.id = a.user_id 
                     WHERE a.date >= '2026-04-01' 
                     AND a.user_id IN (2, 16, 10, 4, 13, 19, 15)
                     GROUP BY u.id");
while($row = $stmt->fetch()) {
    echo "{$row['full_name']}: {$row['days']} days\n";
}
?>
