-- ============================================================
-- Replace All Students with 5 Real Students
-- Run this in phpMyAdmin → attendance_system → SQL tab
-- ============================================================

USE `attendance_system`;

-- Step 1: Disable foreign key checks temporarily
SET FOREIGN_KEY_CHECKS = 0;

-- Step 2: Remove ALL old student data and related records
TRUNCATE TABLE `attendance_records`;
TRUNCATE TABLE `attendance_alerts`;
TRUNCATE TABLE `attendance_sessions`;
TRUNCATE TABLE `students`;

-- Step 3: Re-enable foreign key checks
SET FOREIGN_KEY_CHECKS = 1;

-- Step 4: Reset student auto-increment to start fresh
ALTER TABLE `students` AUTO_INCREMENT = 1;

-- Step 5: Insert your 5 real students (all in CS-A, class_id = 1)
INSERT INTO `students` (`student_id`, `name`, `email`, `phone`, `class_id`, `status`) VALUES
('CS2024001', 'Pratik Gaikwad',   'pratik.gaikwad@student.edu',   '9000000001', 1, 'active'),
('CS2024002', 'Vaishnavi Patil',  'vaishnavi.patil@student.edu',  '9000000002', 1, 'active'),
('CS2024003', 'Siddhi Patil',     'siddhi.patil@student.edu',     '9000000003', 1, 'active'),
('CS2024004', 'Shrutika Patil',   'shrutika.patil@student.edu',   '9000000004', 1, 'active'),
('CS2024005', 'Sharduli Kadam',   'sharduli.kadam@student.edu',   '9000000005', 1, 'active');

-- Step 6: Update class student count
UPDATE `classes` SET `total_students` = 5 WHERE `id` = 1;
UPDATE `classes` SET `total_students` = 0 WHERE `id` != 1;

-- Step 7: Verify
SELECT id, student_id, name, class_id, status FROM `students`;
-- ============================================================
