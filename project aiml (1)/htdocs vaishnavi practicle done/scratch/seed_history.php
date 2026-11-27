<?php
require_once __DIR__ . '/../config/database.php';

echo "Seeding historical data for teacher demo...\n";

$teacherId = 1; // Dr. Rajesh Sharma
$classId = 1;   // CS-A
$studentId = 1; // Pratik Gaikwad
$subjects = [1, 2]; // DSA, SE

// Create 5 days of history
for ($i = 5; $i >= 1; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    
    foreach ($subjects as $subId) {
        // 1. Create a completed session
        $sessionId = insertAndGetId(
            "INSERT INTO attendance_sessions 
            (subject_id, class_id, teacher_id, date, start_time, end_time, status, total_students, present_count, absent_count) 
            VALUES (?, ?, ?, ?, '09:00:00', '10:00:00', 'completed', 1, 1, 0)",
            [$subId, $classId, $teacherId, $date]
        );
        
        // 2. Mark student as present
        executeQuery(
            "INSERT INTO attendance_records (session_id, student_id, status, marked_by, confidence_score, marked_at) 
            VALUES (?, ?, 'present', 'system', 98.5, ?)",
            [$sessionId, $studentId, $date . ' 09:05:00']
        );
    }
}

echo "Seeding complete. 10 historical records added.\n";
?>
