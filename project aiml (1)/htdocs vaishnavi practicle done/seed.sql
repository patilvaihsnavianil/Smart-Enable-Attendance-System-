-- Sample Data for Testing
-- Run this after schema.sql

USE `attendance_system`;

-- --------------------------------------------------------
-- Insert sample admin user
-- Password: admin123 (hashed with bcrypt)
-- --------------------------------------------------------

INSERT INTO `users` (`username`, `password_hash`, `role`, `name`, `email`, `phone`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'System Administrator', 'admin@smartattendance.com', '+91-9876543210'),
('john_teacher', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'John Smith', 'john@smartattendance.com', '+91-9876543211'),
('jane_teacher', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'Jane Doe', 'jane@smartattendance.com', '+91-9876543212'),
('robert_teacher', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'Robert Johnson', 'robert@smartattendance.com', '+91-9876543213');

-- --------------------------------------------------------
-- Insert sample classes
-- --------------------------------------------------------

INSERT INTO `classes` (`class_name`, `semester`, `department`, `year`, `total_students`) VALUES
('CS-A', 'Semester 5', 'Computer Science', 2024, 0),
('CS-B', 'Semester 5', 'Computer Science', 2024, 0),
('IT-A', 'Semester 3', 'Information Technology', 2024, 0),
('ECE-A', 'Semester 7', 'Electronics & Communication', 2024, 0);

-- --------------------------------------------------------
-- Insert teachers
-- --------------------------------------------------------

INSERT INTO `teachers` (`user_id`, `name`, `email`, `phone`, `subjects_assigned`) VALUES
(2, 'John Smith', 'john@smartattendance.com', '+91-9876543211', 'Data Structures,Algorithms'),
(3, 'Jane Doe', 'jane@smartattendance.com', '+91-9876543212', 'Database Management,Web Development'),
(4, 'Robert Johnson', 'robert@smartattendance.com', '+91-9876543213', 'Operating Systems,Computer Networks');

-- --------------------------------------------------------
-- Insert subjects
-- --------------------------------------------------------

INSERT INTO `subjects` (`subject_code`, `subject_name`, `teacher_id`, `class_id`, `credits`, `lectures_per_week`) VALUES
('CS501', 'Data Structures', 1, 1, 4, 4),
('CS502', 'Algorithms', 1, 1, 4, 3),
('CS503', 'Database Management', 2, 1, 4, 4),
('CS504', 'Operating Systems', 3, 1, 4, 3),
('CS505', 'Computer Networks', 3, 1, 3, 3),
('IT301', 'Web Development', 2, 3, 4, 4),
('IT302', 'Programming in Java', 1, 3, 4, 4);

-- --------------------------------------------------------
-- Insert sample students for CS-A
-- --------------------------------------------------------

INSERT INTO `students` (`student_id`, `name`, `email`, `phone`, `class_id`) VALUES
('CS2024001', 'Raj Kumar', 'raj.kumar@student.edu', '+91-9111111111', 1),
('CS2024002', 'Priya Sharma', 'priya.sharma@student.edu', '+91-9111111112', 1),
('CS2024003', 'Amit Patel', 'amit.patel@student.edu', '+91-9111111113', 1),
('CS2024004', 'Sneha Singh', 'sneha.singh@student.edu', '+91-9111111114', 1),
('CS2024005', 'Vikram Reddy', 'vikram.reddy@student.edu', '+91-9111111115', 1),
('CS2024006', 'Anjali Gupta', 'anjali.gupta@student.edu', '+91-9111111116', 1),
('CS2024007', 'Rahul Verma', 'rahul.verma@student.edu', '+91-9111111117', 1),
('CS2024008', 'Pooja Desai', 'pooja.desai@student.edu', '+91-9111111118', 1),
('CS2024009', 'Arjun Nair', 'arjun.nair@student.edu', '+91-9111111119', 1),
('CS2024010', 'Deepika Menon', 'deepika.menon@student.edu', '+91-9111111120', 1),
('CS2024011', 'Karthik Iyer', 'karthik.iyer@student.edu', '+91-9111111121', 1),
('CS2024012', 'Meera Joshi', 'meera.joshi@student.edu', '+91-9111111122', 1),
('CS2024013', 'Sanjay Agarwal', 'sanjay.agarwal@student.edu', '+91-9111111123', 1),
('CS2024014', 'Kavita Rao', 'kavita.rao@student.edu', '+91-9111111124', 1),
('CS2024015', 'Nikhil Kapoor', 'nikhil.kapoor@student.edu', '+91-9111111125', 1);

-- --------------------------------------------------------
-- Insert students for CS-B
-- --------------------------------------------------------

INSERT INTO `students` (`student_id`, `name`, `email`, `phone`, `class_id`) VALUES
('CS2024016', 'Aditya Malhotra', 'aditya.malhotra@student.edu', '+91-9111111126', 2),
('CS2024017', 'Swati Bhatt', 'swati.bhatt@student.edu', '+91-9111111127', 2),
('CS2024018', 'Rohan Chauhan', 'rohan.chauhan@student.edu', '+91-9111111128', 2),
('CS2024019', 'Nisha Pandey', 'nisha.pandey@student.edu', '+91-9111111129', 2),
('CS2024020', 'Vivek Saxena', 'vivek.saxena@student.edu', '+91-9111111130', 2);

-- --------------------------------------------------------
-- Insert students for IT-A
-- --------------------------------------------------------

INSERT INTO `students` (`student_id`, `name`, `email`, `phone`, `class_id`) VALUES
('IT2024001', 'Aman Khan', 'aman.khan@student.edu', '+91-9111111131', 3),
('IT2024002', 'Ritu Varma', 'ritu.varma@student.edu', '+91-9111111132', 3),
('IT2024003', 'Suresh Pillai', 'suresh.pillai@student.edu', '+91-9111111133', 3),
('IT2024004', 'Tanvi Jain', 'tanvi.jain@student.edu', '+91-9111111134', 3),
('IT2024005', 'Manoj Tiwari', 'manoj.tiwari@student.edu', '+91-9111111135', 3);

-- --------------------------------------------------------
-- Insert sample timetable for CS-A (Monday to Friday)
-- --------------------------------------------------------

INSERT INTO `timetable` (`class_id`, `subject_id`, `teacher_id`, `day_of_week`, `start_time`, `end_time`, `room_number`) VALUES
-- Monday
(1, 1, 1, 'Monday', '09:00:00', '10:00:00', 'R101'),
(1, 3, 2, 'Monday', '10:15:00', '11:15:00', 'R101'),
(1, 4, 3, 'Monday', '11:30:00', '12:30:00', 'R101'),
(1, 5, 3, 'Monday', '13:30:00', '14:30:00', 'R101'),

-- Tuesday
(1, 2, 1, 'Tuesday', '09:00:00', '10:00:00', 'R101'),
(1, 1, 1, 'Tuesday', '10:15:00', '11:15:00', 'R101'),
(1, 3, 2, 'Tuesday', '11:30:00', '12:30:00', 'R101'),
(1, 5, 3, 'Tuesday', '13:30:00', '14:30:00', 'R101'),

-- Wednesday
(1, 4, 3, 'Wednesday', '09:00:00', '10:00:00', 'R101'),
(1, 2, 1, 'Wednesday', '10:15:00', '11:15:00', 'R101'),
(1, 1, 1, 'Wednesday', '11:30:00', '12:30:00', 'R101'),
(1, 3, 2, 'Wednesday', '13:30:00', '14:30:00', 'R101'),

-- Thursday
(1, 5, 3, 'Thursday', '09:00:00', '10:00:00', 'R101'),
(1, 4, 3, 'Thursday', '10:15:00', '11:15:00', 'R101'),
(1, 2, 1, 'Thursday', '11:30:00', '12:30:00', 'R101'),
(1, 3, 2, 'Thursday', '13:30:00', '14:30:00', 'R101'),

-- Friday
(1, 1, 1, 'Friday', '09:00:00', '10:00:00', 'R101'),
(1, 4, 3, 'Friday', '10:15:00', '11:15:00', 'R101'),
(1, 5, 3, 'Friday', '11:30:00', '12:30:00', 'R101');

-- --------------------------------------------------------
-- Insert sample Raspberry Pi devices
-- --------------------------------------------------------

INSERT INTO `raspberry_pi_devices` (`device_name`, `mac_address`, `ip_address`, `location`, `room_number`, `status`, `api_key`, `firmware_version`) VALUES
('RPI-R101', 'B8:27:EB:A1:B2:C3', '192.168.1.101', 'Main Building - Ground Floor', 'R101', 'offline', SHA2(CONCAT('RPI-R101', NOW()), 256), '1.0.0'),
('RPI-R102', 'B8:27:EB:A1:B2:C4', '192.168.1.102', 'Main Building - Ground Floor', 'R102', 'offline', SHA2(CONCAT('RPI-R102', NOW()), 256), '1.0.0'),
('RPI-R201', 'B8:27:EB:A1:B2:C5', '192.168.1.201', 'Main Building - First Floor', 'R201', 'offline', SHA2(CONCAT('RPI-R201', NOW()), 256), '1.0.0'),
('RPI-LAB1', 'B8:27:EB:A1:B2:C6', '192.168.1.151', 'Computer Lab 1', 'LAB1', 'offline', SHA2(CONCAT('RPI-LAB1', NOW()), 256), '1.0.0');

-- --------------------------------------------------------
-- Insert sample attendance sessions (past week)
-- --------------------------------------------------------

-- Monday session
INSERT INTO `attendance_sessions` (`subject_id`, `class_id`, `teacher_id`, `timetable_id`, `date`, `start_time`, `end_time`, `lecture_duration_minutes`, `raspberry_pi_id`, `room_number`, `status`, `total_students`) 
SELECT 1, 1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 7 DAY), '09:00:00', '10:00:00', 15, 1, 'R101', 'completed', 15;

-- Get the last inserted session ID
SET @last_session_id = LAST_INSERT_ID();

-- Insert attendance records for the session (12 present, 3 absent)
INSERT INTO `attendance_records` (`session_id`, `student_id`, `status`, `confidence_score`, `marked_by`) VALUES
(@last_session_id, 1, 'present', 98.50, 'system'),
(@last_session_id, 2, 'present', 97.80, 'system'),
(@last_session_id, 3, 'absent', NULL, 'system'),
(@last_session_id, 4, 'present', 99.20, 'system'),
(@last_session_id, 5, 'present', 96.50, 'system'),
(@last_session_id, 6, 'present', 98.00, 'system'),
(@last_session_id, 7, 'present', 97.30, 'system'),
(@last_session_id, 8, 'absent', NULL, 'system'),
(@last_session_id, 9, 'present', 99.50, 'system'),
(@last_session_id, 10, 'present', 98.90, 'system'),
(@last_session_id, 11, 'present', 97.60, 'system'),
(@last_session_id, 12, 'present', 98.40, 'system'),
(@last_session_id, 13, 'absent', NULL, 'system'),
(@last_session_id, 14, 'present', 99.10, 'system'),
(@last_session_id, 15, 'present', 98.70, 'system');

-- Insert more sessions for the past week
INSERT INTO `attendance_sessions` (`subject_id`, `class_id`, `teacher_id`, `date`, `start_time`, `end_time`, `status`, `room_number`, `total_students`) VALUES
(3, 1, 2, DATE_SUB(CURDATE(), INTERVAL 7 DAY), '10:15:00', '11:15:00', 'completed', 'R101', 15),
(4, 1, 3, DATE_SUB(CURDATE(), INTERVAL 7 DAY), '11:30:00', '12:30:00', 'completed', 'R101', 15),
(2, 1, 1, DATE_SUB(CURDATE(), INTERVAL 6 DAY), '09:00:00', '10:00:00', 'completed', 'R101', 15),
(1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 6 DAY), '10:15:00', '11:15:00', 'completed', 'R101', 15);

-- --------------------------------------------------------
-- Update class student counts
-- --------------------------------------------------------

UPDATE `classes` SET `total_students` = (SELECT COUNT(*) FROM `students` WHERE `class_id` = 1 AND `status` = 'active') WHERE `id` = 1;
UPDATE `classes` SET `total_students` = (SELECT COUNT(*) FROM `students` WHERE `class_id` = 2 AND `status` = 'active') WHERE `id` = 2;
UPDATE `classes` SET `total_students` = (SELECT COUNT(*) FROM `students` WHERE `class_id` = 3 AND `status` = 'active') WHERE `id` = 3;
UPDATE `classes` SET `total_students` = (SELECT COUNT(*) FROM `students` WHERE `class_id` = 4 AND `status` = 'active') WHERE `id` = 4;

-- --------------------------------------------------------
-- End of seed data
-- --------------------------------------------------------

-- IMPORTANT: Default login credentials
-- ---------------------------------
-- Admin:
--   Username: admin
--   Password: admin123
--
-- Teacher:
--   Username: john_teacher
--   Password: admin123
--
-- Note: Change these passwords after first login!
