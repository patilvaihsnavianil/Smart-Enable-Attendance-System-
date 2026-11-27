<?php
// api/check-session.php — FULLY FIXED v2
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') errorResponse('Method not allowed', 405);

$apiKey     = $_GET['api_key']     ?? '';
$roomNumber = $_GET['room_number'] ?? '';

if (empty($apiKey) || empty($roomNumber))
    errorResponse('Missing required parameters', 400);

try {
    $device = verifyAPIKey($apiKey);
    if (!$device) errorResponse('Invalid API key', 401);

    // Update Pi heartbeat
    executeQuery(
        "UPDATE raspberry_pi_devices SET last_ping=NOW(), status='online' WHERE id=?",
        [$device['id']]
    );

    $currentTime = date('H:i:s');
    $currentDate = date('Y-m-d');
    $currentDay  = date('l');   // Monday, Tuesday …

    // ── 1. Look for manually-created active session ───────────────────────
    $activeSession = fetchOne(
        "SELECT asess.*, s.subject_name, s.subject_code,
                c.class_name, c.total_students, t.name AS teacher_name
         FROM attendance_sessions asess
         INNER JOIN subjects s   ON asess.subject_id = s.id
         INNER JOIN classes  c   ON asess.class_id   = c.id
         INNER JOIN teachers t   ON asess.teacher_id = t.id
         WHERE asess.room_number = ?
           AND asess.date        = ?
           AND asess.status      = 'active'
           AND ?                 BETWEEN asess.start_time AND asess.end_time
         LIMIT 1",
        [$roomNumber, $currentDate, $currentTime]
    );

    // ── 2. If none, check timetable and auto-create ───────────────────────
    if (!$activeSession) {
        $tt = fetchOne(
            "SELECT tt.*, s.subject_name, s.subject_code, s.id AS subject_id,
                    c.class_name, c.id AS class_id, c.total_students,
                    t.name AS teacher_name, t.id AS teacher_id
             FROM timetable tt
             INNER JOIN subjects s ON tt.subject_id = s.id
             INNER JOIN classes  c ON tt.class_id   = c.id
             INNER JOIN teachers t ON tt.teacher_id = t.id
             WHERE tt.room_number = ?
               AND tt.day_of_week = ?
               AND tt.status      = 'active'
               AND ?              BETWEEN tt.start_time AND tt.end_time
             LIMIT 1",
            [$roomNumber, $currentDay, $currentTime]
        );

        if ($tt) {
            // Check — don't create duplicate for same timetable+date
            $exists = fetchOne(
                "SELECT id FROM attendance_sessions
                 WHERE timetable_id=? AND date=? AND status IN ('active','completed')",
                [$tt['id'], $currentDate]
            );

            if (!$exists) {
                $dur = intval(getSetting('lecture_duration_minutes', DEFAULT_LECTURE_DURATION));
                $newId = insertAndGetId(
                    "INSERT INTO attendance_sessions
                        (subject_id,class_id,teacher_id,timetable_id,date,
                         start_time,end_time,lecture_duration_minutes,
                         raspberry_pi_id,room_number,status,total_students,created_at)
                     VALUES (?,?,?,?,?,?,?,?,?,?,'active',?,NOW())",
                    [
                        $tt['subject_id'], $tt['class_id'], $tt['teacher_id'],
                        $tt['id'], $currentDate,
                        $tt['start_time'], $tt['end_time'], $dur,
                        $device['id'], $roomNumber, $tt['total_students']
                    ]
                );

                if ($newId) {
                    _safeDeviceLog($device['id'], 'info',
                        "Auto-created session {$newId} for {$tt['subject_name']}");

                    $activeSession = fetchOne(
                        "SELECT asess.*, s.subject_name, s.subject_code,
                                c.class_name, c.total_students, t.name AS teacher_name
                         FROM attendance_sessions asess
                         INNER JOIN subjects s ON asess.subject_id = s.id
                         INNER JOIN classes  c ON asess.class_id   = c.id
                         INNER JOIN teachers t ON asess.teacher_id = t.id
                         WHERE asess.id = ?",
                        [$newId]
                    );
                }
            }
        }
    }

    // ── 3. Build response ─────────────────────────────────────────────────
    if (!$activeSession) {
        successResponse('No active session', [
            'has_active_session' => false,
            'message' => 'No lecture scheduled at this time',
        ]);
    }

    // Get ALL active students in the class
    $students = fetchAll(
        "SELECT id, student_id, name, face_encoding_path, photo_path
         FROM students
         WHERE class_id=? AND status='active'
         ORDER BY name",
        [$activeSession['class_id']]
    );

    // Find already-marked student IDs for this session
    $marked = fetchAll(
        "SELECT student_id FROM attendance_records WHERE session_id=?",
        [$activeSession['id']]
    );
    $markedIds = array_column($marked ?: [], 'student_id');

    $baseUrl = rtrim(SITE_URL, '/');

    // Build student list — pending students get encoding_url, marked ones get ✓ flag
    $studentList = [];
    foreach ($students as $s) {
        $hasEnc  = !empty($s['face_encoding_path']);
        $hasPic  = !empty($s['photo_path']);
        $already = in_array($s['id'], $markedIds);

        $studentList[] = [
            'id'           => $s['id'],
            'student_id'   => $s['student_id'],
            'name'         => $s['name'],
            'already_marked'=> $already,
            'has_encoding' => $hasEnc,
            'encoding_url' => ($hasEnc && !$already)
                              ? $baseUrl . '/' . $s['face_encoding_path'] : null,
            'photo_url'    => $hasPic
                              ? $baseUrl . '/' . $s['photo_path'] : null,
        ];
    }

    $pendingCount = count(array_filter($studentList, fn($s) => !$s['already_marked']));

    successResponse('Active session found', [
        'has_active_session' => true,
        'session' => [
            'session_id'       => $activeSession['id'],
            'subject_name'     => $activeSession['subject_name'],
            'subject_code'     => $activeSession['subject_code'],
            'class_name'       => $activeSession['class_name'],
            'teacher_name'     => $activeSession['teacher_name'],
            'start_time'       => $activeSession['start_time'],
            'end_time'         => $activeSession['end_time'],
            'duration_minutes' => $activeSession['lecture_duration_minutes'],
            'total_students'   => $activeSession['total_students'],
            'present_count'    => $activeSession['present_count'] ?? 0,
            'pending_students' => $pendingCount,
        ],
        'students' => $studentList,
    ]);

} catch (Exception $e) {
    error_log("check-session.php: " . $e->getMessage());
    errorResponse('Internal server error', 500);
}

function _safeDeviceLog($deviceId, $type, $msg) {
    if (!$deviceId) return;
    try {
        executeQuery(
            "INSERT INTO device_logs (device_id,log_type,message,ip_address,created_at)
             VALUES (?,?,?,?,NOW())",
            [$deviceId, $type, $msg, $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']
        );
    } catch (Exception $e) {
        error_log("device_log (non-fatal): " . $e->getMessage());
    }
}
?>
