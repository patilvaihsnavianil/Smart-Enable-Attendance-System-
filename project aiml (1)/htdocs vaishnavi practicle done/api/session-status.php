<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    errorResponse('Method not allowed', 405);
}

$apiKey = $_GET['api_key'] ?? '';
$sessionId = $_GET['session_id'] ?? 0;

if (empty($apiKey) || empty($sessionId)) {
    errorResponse('Missing parameters', 400);
}

try {
    $device = fetchOne("SELECT * FROM raspberry_pi_devices WHERE api_key = ?", [$apiKey]);
    if (!$device) {
        errorResponse('Invalid API key', 401);
    }
    
    $session = fetchOne("SELECT asess.*, s.subject_name, c.class_name FROM attendance_sessions asess INNER JOIN subjects s ON asess.subject_id = s.id INNER JOIN classes c ON asess.class_id = c.id WHERE asess.id = ?", [$sessionId]);
    
    if (!$session) {
        errorResponse('Session not found', 404);
    }
    
    $attendanceCount = fetchOne("SELECT COUNT(*) as count FROM attendance_records WHERE session_id = ?", [$sessionId])['count'];
    
    successResponse('Session status retrieved', [
        'session_id' => $session['id'],
        'status' => $session['status'],
        'subject' => $session['subject_name'],
        'class' => $session['class_name'],
        'total_students' => $session['total_students'],
        'marked_count' => $attendanceCount,
        'pending_count' => $session['total_students'] - $attendanceCount
    ]);
} catch (Exception $e) {
    error_log("Session Status Error: " . $e->getMessage());
    errorResponse('Internal server error', 500);
}
?>
