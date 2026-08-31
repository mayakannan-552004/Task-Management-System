<?php
/**
 * Attendance Helper - Handles auto-marking absent and leave
 * Attendance is only calculated from the employee's registration date onwards.
 */

function processMissingAttendance($pdo, $onlyUserId = null) {
    try {
        $today = date('Y-m-d');
        $daysToCheck = 90;
        $startDate = date('Y-m-d', strtotime("-$daysToCheck days"));
        
        // 1. Get active employees WITH their registration date (join date)
        if ($onlyUserId !== null) {
            $stmt = $pdo->prepare("SELECT id, DATE(created_at) as join_date FROM users WHERE id = ? AND role = 'employee' AND is_active = 1");
            $stmt->execute([$onlyUserId]);
        } else {
            $stmt = $pdo->prepare("SELECT id, DATE(created_at) as join_date FROM users WHERE role = 'employee' AND is_active = 1");
            $stmt->execute();
        }
        $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($employees)) {
            return;
        }

        // 2. Fetch all holidays in this range
        $hStmt = $pdo->prepare("SELECT holiday_date, title FROM holidays WHERE holiday_date BETWEEN ? AND ?");
        $hStmt->execute([$startDate, $today]);
        $holidaysList = $hStmt->fetchAll(PDO::FETCH_ASSOC);
        $holidays = [];
        foreach ($holidaysList as $h) {
            $holidays[$h['holiday_date']] = $h['title'];
        }

        // 3. Process each employee
        foreach ($employees as $emp) {
            $empId   = $emp['id'];
            $joinDate = $emp['join_date'];
            
            // Start checking from join date or 90 days ago, whichever is newer
            $empStartDate = ($joinDate > $startDate) ? $joinDate : $startDate;

            // Fetch existing attendance records for this employee in the range
            $attStmt = $pdo->prepare("SELECT id, date, status FROM attendance WHERE user_id = ? AND date BETWEEN ? AND ?");
            $attStmt->execute([$empId, $empStartDate, $today]);
            $attList = $attStmt->fetchAll(PDO::FETCH_ASSOC);
            $attendance = [];
            foreach ($attList as $a) {
                $attendance[$a['date']] = $a;
            }

            // Fetch approved leave requests in the range for this employee
            $leaveStmt = $pdo->prepare("
                SELECT from_date, to_date FROM leave_requests 
                WHERE user_id = ? 
                AND status = 'approved' 
                AND from_date <= ? 
                AND to_date >= ?
            ");
            $leaveStmt->execute([$empId, $today, $empStartDate]);
            $leaves = $leaveStmt->fetchAll(PDO::FETCH_ASSOC);

            // Generate dates to check using DateTime to safely handle month/year/DST transitions
            $currentDate = new DateTime($empStartDate);
            $endDate = new DateTime($today);

            while ($currentDate <= $endDate) {
                $checkDate = $currentDate->format('Y-m-d');
                $isPastDay = ($checkDate < $today);

                // Check if this date falls within any approved leave range
                $hasLeave = false;
                foreach ($leaves as $leave) {
                    if ($checkDate >= $leave['from_date'] && $checkDate <= $leave['to_date']) {
                        $hasLeave = true;
                        break;
                    }
                }

                $holidayTitle = isset($holidays[$checkDate]) ? $holidays[$checkDate] : null;
                $existingRecord = isset($attendance[$checkDate]) ? $attendance[$checkDate] : null;

                if ($holidayTitle !== null) {
                    // It's a holiday! Everyone should be marked 'present' (or a special holiday status if preferred)
                    if (!$existingRecord) {
                        $stmtIns = $pdo->prepare("INSERT INTO attendance (user_id, date, status, notes) VALUES (?, ?, 'present', ?)");
                        $stmtIns->execute([$empId, $checkDate, "Holiday: " . $holidayTitle]);
                    } elseif ($existingRecord['status'] !== 'present') {
                        $stmtUpd = $pdo->prepare("UPDATE attendance SET status = 'present', notes = ? WHERE id = ?");
                        $stmtUpd->execute(["Holiday: " . $holidayTitle, $existingRecord['id']]);
                    }
                } else {
                    // Not a holiday
                    if (!$existingRecord) {
                        if ($hasLeave) {
                            $stmtIns = $pdo->prepare("INSERT INTO attendance (user_id, date, status, notes) VALUES (?, ?, 'leave', 'Approved Leave')");
                            $stmtIns->execute([$empId, $checkDate]);
                        } elseif ($isPastDay) {
                            // Only auto-mark 'absent' for past days.
                            $stmtIns = $pdo->prepare("INSERT INTO attendance (user_id, date, status, notes) VALUES (?, ?, 'absent', 'Did not log in')");
                            $stmtIns->execute([$empId, $checkDate]);
                        }
                    } else {
                        // Update status if it was incorrectly marked
                        if ($hasLeave && $existingRecord['status'] !== 'leave') {
                            $stmtUpd = $pdo->prepare("UPDATE attendance SET status = 'leave', notes = 'Approved Leave' WHERE id = ?");
                            $stmtUpd->execute([$existingRecord['id']]);
                        }
                    }
                }

                $currentDate->modify('+1 day');
            }
        }
    } catch (Exception $e) {
        // Silently fail if DB issues
    }
}
