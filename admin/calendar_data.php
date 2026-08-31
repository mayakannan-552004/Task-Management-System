<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/auth.php';

header('Content-Type: application/json');

if (!isAdmin()) {
    echo json_encode([]);
    exit;
}

$events = [];

try {
    // 1. Fetch All Tasks
    $stmtTasks = $pdo->query("
        SELECT t.id, t.title, t.deadline as start, t.status, t.priority, u.full_name as emp_name
        FROM tasks t
        LEFT JOIN users u ON t.assigned_to = u.id
        WHERE t.deadline IS NOT NULL
    ");
    $tasks = $stmtTasks->fetchAll();

    foreach ($tasks as $t) {
        $color = '#3b82f6';
        if ($t['status'] === 'completed') $color = '#10b981';
        elseif ($t['status'] === 'in_progress') $color = '#f59e0b';
        elseif ($t['priority'] === 'high') $color = '#ef4444';

        $events[] = [
            'id' => 'task_' . $t['id'],
            'title' => '📌 ' . ($t['emp_name'] ? $t['emp_name'].': ' : '') . $t['title'],
            'start' => $t['start'],
            'allDay' => true,
            'backgroundColor' => $color,
            'borderColor' => $color,
            'url' => BASE_URL . '/admin/task_view.php?id=' . $t['id'],
            'extendedProps' => ['type' => 'task']
        ];
    }

    // 3. Fetch All Absences (Leave and Absent are now the same)
    $stmtAbs = $pdo->query("
        SELECT a.id, a.date as start, u.full_name as emp_name 
        FROM attendance a
        JOIN users u ON a.user_id = u.id
        WHERE a.status IN ('leave', 'absent')
    ");
    foreach ($stmtAbs->fetchAll() as $l) {
        $events[] = [
            'id' => 'att_' . $l['id'],
            'title' => '❌ Absent: ' . $l['emp_name'],
            'start' => $l['start'],
            'allDay' => true,
            'backgroundColor' => '#ef4444', 
            'borderColor' => '#ef4444',
            'extendedProps' => ['type' => 'absent', 'emp' => $l['emp_name']]
        ];
    }

    echo json_encode($events);

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
