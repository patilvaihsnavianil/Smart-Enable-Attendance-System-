<?php
/**
 * API: Get Face Encodings for a Session/Class
 * GET /api/get-face-encodings.php
 *
 * Query Parameters:
 *   api_key    : Device API key (required)
 *   session_id : Attendance session ID (required)
 *
 * Response:
 * {
 *   "success": true,
 *   "data": {
 *     "session_id": 1,
 *     "class_id": 1,
 *     "students": [
 *       {
 *         "id": 1,
 *         "student_id": "CS2024001",
 *         "name": "Raj Kumar",
 *         "encoding_url": "http://localhost/uploads/face_encodings/1_CS2024001.npy",
 *         "photo_url": "http://localhost/uploads/student_photos/1_CS2024001.jpg",
 *         "has_encoding": true
 *       },
 *       ...
 *     ]
 *   }
 * }
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    errorResponse('Method not allowed', 405);
}

$apiKey    = $_GET['api_key'] ?? '';
$sessionId = intval($_GET['session_id'] ?? 0);

if (empty($apiKey)) {
    errorResponse('Missing api_key', 400);
}
if (!$sessionId) {
    errorResponse('Missing or invalid session_id', 400);
}

$device = verifyAPIKey($apiKey);
if (!$device) {
    errorResponse('Invalid API key', 401);
}

// Get session
$session = fetchOne("SELECT * FROM attendance_sessions WHERE id = ?", [$sessionId]);
if (!$session) {
    errorResponse('Session not found', 404);
}

// Get all active students in the class
$students = fetchAll(
    "SELECT id, student_id, name, face_encoding_path, photo_path
     FROM students
     WHERE class_id = ? AND status = 'active'
     ORDER BY name",
    [$session['class_id']]
);

$baseUrl = SITE_URL;

$result = [];
foreach ($students as $s) {
    $hasEncoding = !empty($s['face_encoding_path']) && file_exists(ROOT_PATH . '/' . $s['face_encoding_path']);
    $hasPhoto    = !empty($s['photo_path'])          && file_exists(ROOT_PATH . '/' . $s['photo_path']);

    $result[] = [
        'id'           => $s['id'],
        'student_id'   => $s['student_id'],
        'name'         => $s['name'],
        'has_encoding' => $hasEncoding,
        'has_photo'    => $hasPhoto,
        'encoding_url' => $hasEncoding ? $baseUrl . '/' . $s['face_encoding_path'] : null,
        'photo_url'    => $hasPhoto    ? $baseUrl . '/' . $s['photo_path']          : null,
    ];
}

successResponse('Face encodings list', [
    'session_id' => $sessionId,
    'class_id'   => $session['class_id'],
    'students'   => $result,
    'total'      => count($result),
    'with_encoding' => count(array_filter($result, fn($s) => $s['has_encoding']))
]);
?>
