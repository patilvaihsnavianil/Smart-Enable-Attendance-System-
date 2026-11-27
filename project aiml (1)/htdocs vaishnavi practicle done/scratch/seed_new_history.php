<?php
require_once __DIR__ . '/../config/database.php';

echo "Seeding history for new teachers...\n";

$teacherData = [
    ['teacher_id' => 2, 'subject_id' => 3], // Dr. S.M. Mulla
    ['teacher_id' => 3, 'subject_id' => 4]  // Kulkarni Sir
];

$classId = 1;
$studentId = 1;

foreach ($teacherData as $data) {
    for ($i = 3; $i >= 1; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $sessionId = insertAndGetId(
            "INSERT INTO attendance_sessions (subject_id, class_id, teacher_id, date, start_time, end_time, status, total_students, present_count) 
             VALUES (?, ?, ?, ?, '11:00:00', '12:00:00', 'completed', 1, 1)",
            [$data['subject_id'], $classId, $data['teacher_id'], $date]
        );
        executeQuery(
            "INSERT INTO attendance_records (session_id, student_id, status, marked_by, created_at) 
             VALUES (?, ?, 'present', 'system', NOW())",
            [$sessionId, $studentId]
        );
    }
}
echo "History seeded.\n";
?>
