<?php
/**
 * Cron Job - Auto Session Management
 * Run this every minute: * * * * * php /path/to/cron.php
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/config.php';

echo "Starting cron job at " . date('Y-m-d H:i:s') . "\n";

// Close expired sessions
$sql = "UPDATE attendance_sessions SET status = 'completed' WHERE status = 'active' AND TIMESTAMPDIFF(MINUTE, CONCAT(date, ' ', start_time), NOW()) > lecture_duration_minutes";
$result = executeQuery($sql);
echo "Closed expired sessions\n";

// Mark absent students for completed sessions
$completedSessions = fetchAll("SELECT id, class_id FROM attendance_sessions WHERE status = 'completed' AND id NOT IN (SELECT DISTINCT session_id FROM attendance_records)");

foreach ($completedSessions as $session) {
    $students = fetchAll("SELECT id FROM students WHERE class_id = ? AND status = 'active'", [$session['class_id']]);
    foreach ($students as $student) {
        $check = fetchOne("SELECT id FROM attendance_records WHERE session_id = ? AND student_id = ?", [$session['id'], $student['id']]);
        if (!$check) {
            executeQuery("INSERT INTO attendance_records (session_id, student_id, status, marked_by, created_at) VALUES (?, ?, 'absent', 'system', NOW())", [$session['id'], $student['id']]);
        }
    }
}
echo "Marked absent students\n";

// Check for offline devices
executeQuery("UPDATE raspberry_pi_devices SET status = 'offline' WHERE last_ping < DATE_SUB(NOW(), INTERVAL 5 MINUTE) AND status = 'online'");
echo "Updated device status\n";

echo "Cron job completed at " . date('Y-m-d H:i:s') . "\n";
?>
