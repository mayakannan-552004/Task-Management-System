<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode([]);
    exit;
}

$currentUser = getCurrentUser();
$uid = $currentUser['id'];
$events = [];

try {
    // 1. Fetch Tasks
    $stmtTasks = $pdo->prepare("
        SELECT id, title, deadline as start, status, priority 
        FROM tasks 
        WHERE assigned_to = ? AND deadline IS NOT NULL
    ");
    $stmtTasks->execute([$uid]);
    $tasks = $stmtTasks->fetchAll();

    foreach ($tasks as $t) {
        $color = '#3b82f6'; // Default blue
        if ($t['status'] === 'completed') $color = '#10b981'; // Green
        elseif ($t['status'] === 'in_progress') $color = '#f59e0b'; // Amber

        $events[] = [
            'id' => 'task_' . $t['id'],
            'title' => '📌 ' . $t['title'],
            'start' => $t['start'],
            'allDay' => true,
            'backgroundColor' => $color,
            'borderColor' => $color,
            'url' => BASE_URL . '/employee/task_view.php?id=' . $t['id'],
            'extendedProps' => ['type' => 'task', 'status' => $t['status']]
        ];
    }

    // 2. Fetch Absences (Unified for Leave and Absent)
    $stmtAbs = $pdo->prepare("
        SELECT id, date as start FROM attendance 
        WHERE user_id = ? AND status IN ('leave', 'absent')
    ");
    $stmtAbs->execute([$uid]);
    foreach ($stmtAbs->fetchAll() as $l) {
        $events[] = [
            'id' => 'att_' . $l['id'],
            'title' => '❌ Absent',
            'start' => $l['start'],
            'allDay' => true,
            'backgroundColor' => '#ef4444',
            'borderColor' => '#ef4444',
            'extendedProps' => ['type' => 'absent']
        ];
    }

    echo json_encode($events);

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
