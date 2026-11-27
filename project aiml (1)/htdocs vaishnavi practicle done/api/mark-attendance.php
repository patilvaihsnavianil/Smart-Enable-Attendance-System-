<?php
// api/mark-attendance.php — FULLY FIXED v2
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorResponse('Method not allowed', 405);

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) errorResponse('Invalid JSON input', 400);

foreach (['api_key','session_id','student_id','confidence_score'] as $f) {
    if (!isset($input[$f])) errorResponse("Missing: {$f}", 400);
}

$apiKey    = $input['api_key'];
$sessionId = intval($input['session_id']);
$studentId = intval($input['student_id']);
$confidence = max(0.0, min(100.0, floatval($input['confidence_score'])));

// Sanitize timestamp — if missing/invalid, use NOW
$tsRaw  = $input['timestamp'] ?? null;
$tsUnix = $tsRaw ? strtotime($tsRaw) : false;
if (!$tsUnix || $tsUnix < (time() - 7200) || $tsUnix > (time() + 300)) {
    $tsUnix = time();
}
$timestamp = date('Y-m-d H:i:s', $tsUnix);

try {
    // 1. Verify device
    $device = verifyAPIKey($apiKey);
    if (!$device) errorResponse('Invalid API key', 401);

    // 2. Verify active session
    $session = fetchOne(
        "SELECT * FROM attendance_sessions WHERE id=? AND status='active'",
        [$sessionId]
    );
    if (!$session) errorResponse('Session not found or not active', 404);

    // 3. Verify student belongs to this class
    $student = fetchOne(
        "SELECT * FROM students WHERE id=? AND class_id=? AND status='active'",
        [$studentId, $session['class_id']]
    );
    if (!$student) errorResponse('Student not found or not in this class', 404);

    // 4. Already marked? — return 200 (not 400) so Pi stops retrying
    $existing = fetchOne(
        "SELECT id, status FROM attendance_records WHERE session_id=? AND student_id=?",
        [$sessionId, $studentId]
    );
    if ($existing) {
        successResponse('Already marked', [
            'student_name'   => $student['name'],
            'student_id'     => $student['student_id'],
            'status'         => $existing['status'],
            'already_marked' => true,
        ]);
    }

    // 5. Determine present / late
    $lateMin   = intval(getSetting('late_threshold_minutes', DEFAULT_LATE_THRESHOLD));
    $sessStart = strtotime($session['date'] . ' ' . $session['start_time']);
    $minsLate  = ($tsUnix - $sessStart) / 60;
    $status    = ($minsLate > $lateMin) ? 'late' : 'present';

    // 6. Insert attendance record
    $recordId = insertAndGetId(
        "INSERT INTO attendance_records
            (session_id, student_id, marked_at, status, confidence_score, marked_by, created_at)
         VALUES (?,?,?,?,?,'system',NOW())",
        [$sessionId, $studentId, $timestamp, $status, $confidence]
    );
    if (!$recordId) errorResponse('Failed to insert attendance record', 500);
    
    // 7. Update Session Stats (Real-time counts for reports/dashboard)
    executeQuery(
        "UPDATE attendance_sessions 
         SET present_count = (SELECT COUNT(*) FROM attendance_records WHERE session_id=? AND status IN ('present', 'late')),
             absent_count = (total_students - (SELECT COUNT(*) FROM attendance_records WHERE session_id=? AND status IN ('present', 'late')))
         WHERE id=?",
        [$sessionId, $sessionId, $sessionId]
    );

    // 8. Update device stats (safe — device is valid here)
    executeQuery(
        "UPDATE raspberry_pi_devices
         SET total_recognitions=total_recognitions+1, last_ping=NOW()
         WHERE id=?",
        [$device['id']]
    );

    // 9. Safe device log (never throws FK error)
    _safeDeviceLog($device['id'], 'recognition',
        "Marked {$status} for {$student['name']} (conf:{$confidence}%)");

    // 10. Close session only if past end_time (avoids expensive query on every mark)
    $sessEnd = strtotime($session['date'] . ' ' . $session['end_time']);
    if (time() > $sessEnd) _tryCloseSession($sessionId, $session);

    successResponse('Attendance marked', [
        'record_id'          => $recordId,
        'student_name'       => $student['name'],
        'student_id'         => $student['student_id'],
        'status'             => $status,
        'confidence_score'   => $confidence,
        'marked_at'          => $timestamp,
        'minutes_after_start'=> round($minsLate, 1),
        'already_marked'     => false,
    ]);

} catch (Exception $e) {
    error_log("mark-attendance.php: " . $e->getMessage());
    errorResponse('Internal server error', 500);
}

// ── Helpers ───────────────────────────────────────────────────────────────────

function _safeDeviceLog($deviceId, $type, $msg) {
    if (!$deviceId) return;   // BUGFIX: prevents FK violation with device_id=0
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

function _tryCloseSession($sessionId, $session) {
    try {
        // 1. Mark all remaining students as absent
        executeQuery(
            "INSERT INTO attendance_records (session_id, student_id, status, marked_by, created_at)
             SELECT ?, s.id, 'absent', 'system', NOW()
             FROM students s
             WHERE s.class_id = ? AND s.status = 'active'
               AND s.id NOT IN (SELECT student_id FROM attendance_records WHERE session_id = ?)",
            [$sessionId, $session['class_id'], $sessionId]
        );

        // 2. Final Sync of counts and mark as completed
        executeQuery(
            "UPDATE attendance_sessions 
             SET status = 'completed',
                 present_count = (SELECT COUNT(*) FROM attendance_records WHERE session_id = ? AND status IN ('present', 'late')),
                 absent_count  = (SELECT COUNT(*) FROM attendance_records WHERE session_id = ? AND status = 'absent')
             WHERE id = ?",
            [$sessionId, $sessionId, $sessionId]
        );
    } catch (Exception $e) {
        error_log("Session cleanup failed: " . $e->getMessage());
    }
}
?>
