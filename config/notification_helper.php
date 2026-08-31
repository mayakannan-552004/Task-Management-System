<?php
/**
 * Notification Helper - Adds notifications to the database
 */

if (!function_exists('addNotification')) {
    function addNotification($pdo, $user_id, $message, $type = 'general', $link = null) {
        try {
            $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, type, link, is_read, created_at) VALUES (?, ?, ?, ?, 0, NOW())");
            return $stmt->execute([$user_id, $message, $type, $link]);
        } catch (Exception $e) {
            return false;
        }
    }
}

if (!function_exists('notifyAdmins')) {
    /**
     * Send notification to all admin users
     */
    function notifyAdmins($pdo, $message, $type = 'admin_alert', $link = null) {
        try {
            $stmt = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND is_active = 1");
            $admins = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, type, link, is_read, created_at) VALUES (?, ?, ?, ?, 0, NOW())");
            foreach ($admins as $adminId) {
                $stmt->execute([$adminId, $message, $type, $link]);
            }
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}
