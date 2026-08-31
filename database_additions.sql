-- Run this in phpMyAdmin if you already have the database (adds new tables + 10 departments)
USE employee_management;

-- Leave requests table
CREATE TABLE IF NOT EXISTS `leave_requests` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int(11) UNSIGNED NOT NULL,
  `from_date` date NOT NULL,
  `to_date` date NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `reviewed_by` int(11) UNSIGNED DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `status` (`status`),
  CONSTRAINT `leave_requests_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `leave_requests_reviewed_fk` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Attendance requests table
CREATE TABLE IF NOT EXISTS `attendance_requests` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int(11) UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `status` enum('present','absent','half_day','leave') NOT NULL DEFAULT 'present',
  `notes` text DEFAULT NULL,
  `request_status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `reviewed_by` int(11) UNSIGNED DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `request_status` (`request_status`),
  CONSTRAINT `attendance_requests_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `attendance_requests_reviewed_fk` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add 10 more departments (run once in phpMyAdmin)
INSERT INTO `departments` (`name`, `description`) VALUES
('Information Technology', 'IT infrastructure and support'),
('Sales', 'Sales and business development'),
('Customer Support', 'Customer service and support'),
('Research and Development', 'R&D and innovation'),
('Legal', 'Legal and compliance'),
('Quality Assurance', 'QA and testing'),
('Design', 'UI/UX and product design'),
('Supply Chain', 'Procurement and logistics'),
('Administration', 'General administration'),
('Training', 'Learning and development');
