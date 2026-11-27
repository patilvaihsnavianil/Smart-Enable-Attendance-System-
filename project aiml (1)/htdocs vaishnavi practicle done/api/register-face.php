<?php
/**
 * API: Register / Upload Face Photo for a Student
 * POST /api/register-face.php
 * 
 * Multipart form-data:
 *   api_key      : admin API key (use device key or add a dedicated admin key)
 *   student_id   : integer DB id of student
 *   photo        : image file (jpg/jpeg/png)
 *
 * Response:
 * {
 *   "success": true,
 *   "message": "Face photo uploaded successfully",
 *   "data": {
 *     "student_id": 1,
 *     "photo_path": "uploads/student_photos/1_abc123.jpg"
 *   }
 * }
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('Method not allowed', 405);
}

// Validate API key (device key or admin session)
$apiKey = $_POST['api_key'] ?? '';
if (empty($apiKey)) {
    errorResponse('Missing api_key', 400);
}

$device = verifyAPIKey($apiKey);
if (!$device) {
    errorResponse('Invalid API key', 401);
}

$studentDbId = intval($_POST['student_id'] ?? 0);
if (!$studentDbId) {
    errorResponse('Missing or invalid student_id', 400);
}

// Check student exists
$student = fetchOne("SELECT * FROM students WHERE id = ?", [$studentDbId]);
if (!$student) {
    errorResponse('Student not found', 404);
}

// Handle file upload
if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
    errorResponse('No photo uploaded or upload error: ' . ($_FILES['photo']['error'] ?? 'missing'), 400);
}

$allowedTypes = ['jpg', 'jpeg', 'png'];
$fileExt = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));

if (!in_array($fileExt, $allowedTypes)) {
    errorResponse('Invalid file type. Allowed: jpg, jpeg, png', 400);
}

// Check it's actually an image
$imageInfo = getimagesize($_FILES['photo']['tmp_name']);
if (!$imageInfo) {
    errorResponse('Uploaded file is not a valid image', 400);
}

// Save with student-specific filename (overwrite old photo)
$photoDir = STUDENT_PHOTO_PATH;
$fileName = $studentDbId . '_' . $student['student_id'] . '.' . $fileExt;
$destPath = $photoDir . '/' . $fileName;

// Remove old photos for this student
$oldPhotos = glob($photoDir . '/' . $studentDbId . '_*');
foreach ($oldPhotos as $oldFile) {
    @unlink($oldFile);
}

// Also remove old face encoding file so Python must regenerate
$encodingFile = FACE_ENCODING_PATH . '/' . $studentDbId . '_' . $student['student_id'] . '.npy';
if (file_exists($encodingFile)) {
    @unlink($encodingFile);
}

if (!move_uploaded_file($_FILES['photo']['tmp_name'], $destPath)) {
    errorResponse('Failed to save photo', 500);
}

// Relative path to store in DB
$relativePath = 'uploads/student_photos/' . $fileName;

// Update student record with photo path and clear old encoding path
$sql = "UPDATE students SET photo_path = ?, face_encoding_path = NULL WHERE id = ?";
executeQuery($sql, [$relativePath, $studentDbId]);

successResponse('Face photo uploaded successfully. Run the encode-faces script to generate encodings.', [
    'student_id'   => $studentDbId,
    'student_name' => $student['name'],
    'photo_path'   => $relativePath
]);
?>
