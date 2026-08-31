<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

try {
    echo "Starting database updates...\n";

    // 1. tasks status enum
    try {
        $pdo->exec("ALTER TABLE `tasks` MODIFY `status` enum('pending','in_progress','completed','cancelled','overdue') NOT NULL DEFAULT 'pending'");
        echo "[SUCCESS] tasks table status enum updated.\n";
    } catch (PDOException $e) {
        echo "[ERROR] tasks table update: " . $e->getMessage() . "\n";
    }

    // 2. task_comments
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `task_comments` (
          `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
          `task_id` int(11) UNSIGNED NOT NULL,
          `user_id` int(11) UNSIGNED NOT NULL,
          `comment` text NOT NULL,
          `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
          PRIMARY KEY (`id`),
          KEY `task_id` (`task_id`),
          KEY `user_id` (`user_id`),
          CONSTRAINT `task_comments_task_fk` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
          CONSTRAINT `task_comments_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        echo "[SUCCESS] task_comments table verified.\n";
    } catch (PDOException $e) {
        echo "[ERROR] task_comments creation: " . $e->getMessage() . "\n";
    }

    // 3. task_files
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `task_files` (
          `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
          `task_id` int(11) UNSIGNED NOT NULL,
          `user_id` int(11) UNSIGNED NOT NULL,
          `file_name` varchar(255) NOT NULL,
          `file_path` varchar(255) NOT NULL,
          `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
          PRIMARY KEY (`id`),
          KEY `task_id` (`task_id`),
          KEY `user_id` (`user_id`),
          CONSTRAINT `task_files_task_fk` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
          CONSTRAINT `task_files_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        echo "[SUCCESS] task_files table verified.\n";
    } catch (PDOException $e) {
        echo "[ERROR] task_files creation: " . $e->getMessage() . "\n";
    }

    // 4. notifications
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `notifications` (
          `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
          `user_id` int(11) UNSIGNED NOT NULL,
          `message` text NOT NULL,
          `type` varchar(50) DEFAULT 'general',
          `link` varchar(255) DEFAULT NULL,
          `is_read` tinyint(1) NOT NULL DEFAULT 0,
          `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
          PRIMARY KEY (`id`),
          KEY `user_id` (`user_id`),
          KEY `is_read` (`is_read`),
          CONSTRAINT `notifications_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        echo "[SUCCESS] notifications table verified.\n";
    } catch (PDOException $e) {
        echo "[ERROR] notifications creation: " . $e->getMessage() . "\n";
    }

    // 5. employee_id to users
    try {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `employee_id` VARCHAR(50) DEFAULT NULL AFTER `id`");
        echo "[SUCCESS] employee_id column added to users.\n";
    } catch (PDOException $e) {
        // If the column already exists, this will just fail quietly (or we can ignore it)
        echo "[INFO] employee_id column might already exist: " . $e->getMessage() . "\n";
    }

    echo "Updates finished.\n";

} catch (PDOException $e) {
    echo "[CRITICAL ERROR] Main loop: " . $e->getMessage() . "\n";
}
}
