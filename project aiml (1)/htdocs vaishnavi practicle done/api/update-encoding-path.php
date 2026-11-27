<?php
/**
 * API: Update face encoding path for a student (called by Python encode_faces.py)
 * POST /api/update-encoding-path.php
 *
 * Request JSON:
 * {
 *   "api_key":       "device_api_key",
 *   "student_db_id": 1,
 *   "encoding_path": "uploads/face_encodings/1_CS2024001.npy"
 * }
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { errorResponse('Method not allowed', 405); }

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) { errorResponse('Invalid JSON', 400); }

$apiKey       = $input['api_key']       ?? '';
$studentDbId  = intval($input['student_db_id']  ?? 0);
$encodingPath = trim($input['encoding_path'] ?? '');

if (empty($apiKey))      { errorResponse('Missing api_key', 400); }
if (!$studentDbId)       { errorResponse('Missing student_db_id', 400); }
if (empty($encodingPath)){ errorResponse('Missing encoding_path', 400); }

$device = verifyAPIKey($apiKey);
if (!$device) { errorResponse('Invalid API key', 401); }

$student = fetchOne("SELECT id, name, student_id FROM students WHERE id = ?", [$studentDbId]);
if (!$student) { errorResponse('Student not found', 404); }

executeQuery("UPDATE students SET face_encoding_path = ? WHERE id = ?", [$encodingPath, $studentDbId]);

successResponse('Encoding path updated', [
    'student_id'    => $studentDbId,
    'student_name'  => $student['name'],
    'encoding_path' => $encodingPath
]);
?>
