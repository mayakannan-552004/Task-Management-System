<?php
require_once 'c:/xampp/htdocs/employee/config/database.php';

$userIds = [2, 16, 10, 4, 13, 19, 15]; // maya, karna, mark, mahaprabhu, naruto, aafila, john
$dates = ['2026-04-01', '2026-04-02', '2026-04-03', '2026-04-04', '2026-04-05', '2026-04-06'];
$markedBy = 1; // System Admin

foreach ($userIds as $userId) {
    foreach ($dates as $date) {
        $stmt = $pdo->prepare("INSERT INTO attendance (user_id, date, status, check_in, check_out, marked_by) 
                               VALUES (?, ?, 'present', '09:00:00', '18:00:00', ?)
                               ON DUPLICATE KEY UPDATE status='present', check_in='09:00:00', check_out='18:00:00', marked_by=?");
        $stmt->execute([$userId, $date, $markedBy, $markedBy]);
        echo "Marked user $userId as present on $date\n";
    }
}
?>
