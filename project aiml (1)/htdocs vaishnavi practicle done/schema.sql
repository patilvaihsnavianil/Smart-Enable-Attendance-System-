-- Smart Facial Recognition Attendance Management System
-- Database Schema
-- MySQL 5.7+ / MariaDB Compatible

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS `attendance_system` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `attendance_system`;

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','teacher','student') NOT NULL DEFAULT 'student',
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_role` (`role`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `classes`
-- --------------------------------------------------------

CREATE TABLE `classes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `class_name` varchar(100) NOT NULL,
  `semester` varchar(20) NOT NULL,
  `department` varchar(100) NOT NULL,
  `year` int(11) NOT NULL,
  `total_students` int(11) DEFAULT 0,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_class_name` (`class_name`),
  KEY `idx_semester` (`semester`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `students`
-- --------------------------------------------------------

CREATE TABLE `students` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `student_id` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `class_id` int(11) NOT NULL,
  `face_encoding_path` varchar(255) DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive','graduated') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_id` (`student_id`),
  UNIQUE KEY `email` (`email`),
  KEY `fk_student_user` (`user_id`),
  KEY `fk_student_class` (`class_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_student_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_student_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `teachers`
-- --------------------------------------------------------

CREATE TABLE `teachers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `subjects_assigned` text,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `fk_teacher_user` (`user_id`),
  CONSTRAINT `fk_teacher_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `subjects`
-- --------------------------------------------------------

CREATE TABLE `subjects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `subject_code` varchar(20) NOT NULL,
  `subject_name` varchar(100) NOT NULL,
  `teacher_id` int(11) DEFAULT NULL,
  `class_id` int(11) NOT NULL,
  `credits` int(11) DEFAULT 3,
  `lectures_per_week` int(11) DEFAULT 3,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subject_code` (`subject_code`),
  KEY `fk_subject_teacher` (`teacher_id`),
  KEY `fk_subject_class` (`class_id`),
  CONSTRAINT `fk_subject_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_subject_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `timetable`
-- --------------------------------------------------------

CREATE TABLE `timetable` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `class_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `room_number` varchar(20) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_timetable_class` (`class_id`),
  KEY `fk_timetable_subject` (`subject_id`),
  KEY `fk_timetable_teacher` (`teacher_id`),
  KEY `idx_day_time` (`day_of_week`, `start_time`),
  CONSTRAINT `fk_timetable_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_timetable_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_timetable_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `raspberry_pi_devices`
-- --------------------------------------------------------

CREATE TABLE `raspberry_pi_devices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `device_name` varchar(100) NOT NULL,
  `mac_address` varchar(17) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `room_number` varchar(20) DEFAULT NULL,
  `status` enum('online','offline','maintenance') DEFAULT 'offline',
  `last_ping` timestamp NULL DEFAULT NULL,
  `api_key` varchar(64) NOT NULL,
  `firmware_version` varchar(20) DEFAULT NULL,
  `total_recognitions` int(11) DEFAULT 0,
  `success_rate` decimal(5,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mac_address` (`mac_address`),
  UNIQUE KEY `api_key` (`api_key`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `attendance_sessions`
-- --------------------------------------------------------

CREATE TABLE `attendance_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `subject_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `timetable_id` int(11) DEFAULT NULL,
  `date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `lecture_duration_minutes` int(11) DEFAULT 15,
  `raspberry_pi_id` int(11) DEFAULT NULL,
  `room_number` varchar(20) DEFAULT NULL,
  `status` enum('scheduled','active','completed','cancelled') DEFAULT 'scheduled',
  `total_students` int(11) DEFAULT 0,
  `present_count` int(11) DEFAULT 0,
  `absent_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_session_subject` (`subject_id`),
  KEY `fk_session_class` (`class_id`),
  KEY `fk_session_teacher` (`teacher_id`),
  KEY `fk_session_pi` (`raspberry_pi_id`),
  KEY `fk_session_timetable` (`timetable_id`),
  KEY `idx_date_status` (`date`, `status`),
  CONSTRAINT `fk_session_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_session_pi` FOREIGN KEY (`raspberry_pi_id`) REFERENCES `raspberry_pi_devices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_session_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_session_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_session_timetable` FOREIGN KEY (`timetable_id`) REFERENCES `timetable` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `attendance_records`
-- --------------------------------------------------------

CREATE TABLE `attendance_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `marked_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` enum('present','absent','late') DEFAULT 'absent',
  `confidence_score` decimal(5,2) DEFAULT NULL,
  `marked_by` enum('system','manual','teacher') DEFAULT 'system',
  `remarks` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_session_student` (`session_id`, `student_id`),
  KEY `fk_record_session` (`session_id`),
  KEY `fk_record_student` (`student_id`),
  KEY `idx_status` (`status`),
  KEY `idx_marked_at` (`marked_at`),
  CONSTRAINT `fk_record_session` FOREIGN KEY (`session_id`) REFERENCES `attendance_sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_record_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `attendance_alerts`
-- --------------------------------------------------------

CREATE TABLE `attendance_alerts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `alert_type` enum('low_attendance','absent_streak','critical') NOT NULL,
  `threshold_value` decimal(5,2) NOT NULL,
  `current_value` decimal(5,2) NOT NULL,
  `message` text,
  `sent_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `is_read` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `fk_alert_student` (`student_id`),
  KEY `fk_alert_subject` (`subject_id`),
  KEY `idx_sent_at` (`sent_at`),
  CONSTRAINT `fk_alert_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_alert_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `device_logs`
-- --------------------------------------------------------

CREATE TABLE `device_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `device_id` int(11) NOT NULL,
  `log_type` enum('info','warning','error','recognition') NOT NULL,
  `message` text NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_log_device` (`device_id`),
  KEY `idx_log_type` (`log_type`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_log_device` FOREIGN KEY (`device_id`) REFERENCES `raspberry_pi_devices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `system_settings`
-- --------------------------------------------------------

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text NOT NULL,
  `description` text,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Insert default system settings
-- --------------------------------------------------------

INSERT INTO `system_settings` (`setting_key`, `setting_value`, `description`) VALUES
('min_attendance_percentage', '75', 'Minimum attendance percentage required'),
('lecture_duration_minutes', '15', 'Default lecture duration for attendance marking'),
('late_threshold_minutes', '10', 'Minutes after start time to mark as late'),
('session_timeout', '3600', 'User session timeout in seconds'),
('alert_threshold', '75', 'Send alert when attendance falls below this percentage'),
('device_ping_interval', '120', 'Expected ping interval from devices in seconds'),
('site_name', 'Smart Attendance System', 'Website name'),
('enable_email_alerts', '1', 'Enable email alerts for low attendance');

-- --------------------------------------------------------
-- Create views for reporting
-- --------------------------------------------------------

CREATE OR REPLACE VIEW `v_student_attendance_summary` AS
SELECT 
    s.id AS student_id,
    s.student_id AS enrollment_no,
    s.name AS student_name,
    c.class_name,
    sub.subject_name,
    sub.subject_code,
    COUNT(ar.id) AS total_lectures,
    SUM(CASE WHEN ar.status = 'present' THEN 1 ELSE 0 END) AS present_count,
    SUM(CASE WHEN ar.status = 'absent' THEN 1 ELSE 0 END) AS absent_count,
    SUM(CASE WHEN ar.status = 'late' THEN 1 ELSE 0 END) AS late_count,
    ROUND((SUM(CASE WHEN ar.status = 'present' THEN 1 ELSE 0 END) / COUNT(ar.id)) * 100, 2) AS attendance_percentage
FROM students s
INNER JOIN classes c ON s.class_id = c.id
INNER JOIN attendance_sessions asess ON asess.class_id = c.id
INNER JOIN subjects sub ON asess.subject_id = sub.id
LEFT JOIN attendance_records ar ON ar.session_id = asess.id AND ar.student_id = s.id
WHERE s.status = 'active' AND asess.status = 'completed'
GROUP BY s.id, sub.id;

-- --------------------------------------------------------
-- Create stored procedures
-- --------------------------------------------------------

DELIMITER $$

CREATE PROCEDURE `sp_calculate_attendance_percentage`(
    IN p_student_id INT,
    IN p_subject_id INT,
    OUT p_percentage DECIMAL(5,2)
)
BEGIN
    SELECT 
        ROUND((SUM(CASE WHEN ar.status = 'present' THEN 1 ELSE 0 END) / COUNT(ar.id)) * 100, 2)
        INTO p_percentage
    FROM attendance_records ar
    INNER JOIN attendance_sessions asess ON ar.session_id = asess.id
    WHERE ar.student_id = p_student_id 
        AND asess.subject_id = p_subject_id
        AND asess.status = 'completed';
    
    IF p_percentage IS NULL THEN
        SET p_percentage = 0;
    END IF;
END$$

CREATE PROCEDURE `sp_get_active_session`(
    IN p_room_number VARCHAR(20),
    IN p_current_time TIME
)
BEGIN
    SELECT 
        asess.*,
        s.subject_name,
        s.subject_code,
        c.class_name,
        t.name AS teacher_name
    FROM attendance_sessions asess
    INNER JOIN subjects s ON asess.subject_id = s.id
    INNER JOIN classes c ON asess.class_id = c.id
    INNER JOIN teachers t ON asess.teacher_id = t.id
    WHERE asess.room_number = p_room_number
        AND asess.date = CURDATE()
        AND asess.status = 'active'
        AND p_current_time BETWEEN asess.start_time AND asess.end_time
    LIMIT 1;
END$$

DELIMITER ;

-- --------------------------------------------------------
-- Create triggers
-- --------------------------------------------------------

DELIMITER $$

CREATE TRIGGER `tr_update_session_counts` AFTER INSERT ON `attendance_records`
FOR EACH ROW
BEGIN
    UPDATE attendance_sessions
    SET 
        present_count = (SELECT COUNT(*) FROM attendance_records WHERE session_id = NEW.session_id AND status = 'present'),
        absent_count = (SELECT COUNT(*) FROM attendance_records WHERE session_id = NEW.session_id AND status = 'absent')
    WHERE id = NEW.session_id;
END$$

CREATE TRIGGER `tr_update_class_student_count` AFTER INSERT ON `students`
FOR EACH ROW
BEGIN
    UPDATE classes
    SET total_students = (SELECT COUNT(*) FROM students WHERE class_id = NEW.class_id AND status = 'active')
    WHERE id = NEW.class_id;
END$$

CREATE TRIGGER `tr_check_low_attendance` AFTER INSERT ON `attendance_records`
FOR EACH ROW
BEGIN
    DECLARE v_percentage DECIMAL(5,2);
    DECLARE v_threshold DECIMAL(5,2);
    
    SELECT setting_value INTO v_threshold FROM system_settings WHERE setting_key = 'alert_threshold';
    
    CALL sp_calculate_attendance_percentage(NEW.student_id, 
        (SELECT subject_id FROM attendance_sessions WHERE id = NEW.session_id), 
        v_percentage);
    
    IF v_percentage < v_threshold THEN
        INSERT INTO attendance_alerts (student_id, subject_id, alert_type, threshold_value, current_value, message)
        VALUES (
            NEW.student_id,
            (SELECT subject_id FROM attendance_sessions WHERE id = NEW.session_id),
            'low_attendance',
            v_threshold,
            v_percentage,
            CONCAT('Attendance has fallen below ', v_threshold, '%. Current: ', v_percentage, '%')
        );
    END IF;
END$$

DELIMITER ;

-- --------------------------------------------------------
-- Create indexes for optimization
-- --------------------------------------------------------

CREATE INDEX idx_attendance_search ON attendance_records(student_id, session_id, status);
CREATE INDEX idx_session_search ON attendance_sessions(date, class_id, subject_id, status);
CREATE INDEX idx_device_status ON raspberry_pi_devices(status, last_ping);

-- --------------------------------------------------------
-- End of schema
-- --------------------------------------------------------
