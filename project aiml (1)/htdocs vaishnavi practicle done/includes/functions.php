<?php
/**
 * Helper Functions
 * Utility functions used throughout the application
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Format date
 */
function formatDate($date, $format = DATE_FORMAT) {
    if (empty($date)) return '';
    $timestamp = is_numeric($date) ? $date : strtotime($date);
    return date($format, $timestamp);
}

/**
 * Format time
 */
function formatTime($time, $format = TIME_FORMAT) {
    if (empty($time)) return '';
    $timestamp = is_numeric($time) ? $time : strtotime($time);
    return date($format, $timestamp);
}

/**
 * Format datetime
 */
function formatDateTime($datetime, $format = DATETIME_FORMAT) {
    if (empty($datetime)) return '';
    $timestamp = is_numeric($datetime) ? $datetime : strtotime($datetime);
    return date($format, $timestamp);
}

/**
 * Get time ago string
 */
function timeAgo($datetime) {
    $timestamp = is_numeric($datetime) ? $datetime : strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    if ($diff < 2592000) return floor($diff / 604800) . ' weeks ago';
    if ($diff < 31536000) return floor($diff / 2592000) . ' months ago';
    return floor($diff / 31536000) . ' years ago';
}

/**
 * Generate random string
 */
function generateRandomString($length = 10) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Redirect to URL
 */
function redirect($url, $statusCode = 303) {
    header('Location: ' . $url, true, $statusCode);
    exit();
}

/**
 * Set flash message
 */
function setFlashMessage($message, $type = 'info') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type; // success, info, warning, danger
}

/**
 * Get and clear flash message
 */
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = [
            'message' => $_SESSION['flash_message'],
            'type' => $_SESSION['flash_type'] ?? 'info'
        ];
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        return $message;
    }
    return null;
}

/**
 * Display flash message HTML
 */
function displayFlashMessage() {
    $flash = getFlashMessage();
    if ($flash) {
        $alertClass = 'alert-' . $flash['type'];
        echo "<div class='alert {$alertClass} alert-dismissible fade show' role='alert'>
                {$flash['message']}
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
              </div>";
    }
}

/**
 * JSON response
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

/**
 * Success response
 */
function successResponse($message, $data = null) {
    jsonResponse([
        'success' => true,
        'message' => $message,
        'data' => $data
    ]);
}

/**
 * Error response
 */
function errorResponse($message, $statusCode = 400, $errors = null) {
    jsonResponse([
        'success' => false,
        'message' => $message,
        'errors' => $errors
    ], $statusCode);
}

/**
 * Upload file
 */
function uploadFile($file, $destination, $allowedTypes = ['jpg', 'jpeg', 'png', 'gif']) {
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'message' => 'No file uploaded'];
    }
    
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($fileExtension, $allowedTypes)) {
        return ['success' => false, 'message' => 'File type not allowed'];
    }
    
    $fileName = uniqid() . '_' . time() . '.' . $fileExtension;
    $targetPath = $destination . '/' . $fileName;
    
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'filename' => $fileName, 'path' => $targetPath];
    }
    
    return ['success' => false, 'message' => 'Failed to upload file'];
}

/**
 * Delete file
 */
function deleteFile($filePath) {
    if (file_exists($filePath)) {
        return unlink($filePath);
    }
    return false;
}

/**
 * Calculate attendance percentage
 */
function calculateAttendancePercentage($studentId, $subjectId) {
    $sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN ar.status = 'present' THEN 1 ELSE 0 END) as present
            FROM attendance_records ar
            INNER JOIN attendance_sessions asess ON ar.session_id = asess.id
            WHERE ar.student_id = ? AND asess.subject_id = ? AND asess.status = 'completed'";
    
    $result = fetchOne($sql, [$studentId, $subjectId]);
    
    if ($result && $result['total'] > 0) {
        return round(($result['present'] / $result['total']) * 100, 2);
    }
    
    return 0;
}

/**
 * Get student attendance statistics
 */
function getStudentAttendanceStats($studentId, $subjectId = null) {
    $params = [$studentId];
    $subjectCondition = '';
    
    if ($subjectId) {
        $subjectCondition = ' AND asess.subject_id = ?';
        $params[] = $subjectId;
    }
    
    $sql = "SELECT 
                COUNT(*) as total_lectures,
                SUM(CASE WHEN ar.status = 'present' THEN 1 ELSE 0 END) as present_count,
                SUM(CASE WHEN ar.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
                SUM(CASE WHEN ar.status = 'late' THEN 1 ELSE 0 END) as late_count
            FROM attendance_records ar
            INNER JOIN attendance_sessions asess ON ar.session_id = asess.id
            WHERE ar.student_id = ? {$subjectCondition} AND asess.status = 'completed'";
    
    $result = fetchOne($sql, $params);
    
    if ($result) {
        $result['attendance_percentage'] = $result['total_lectures'] > 0 
            ? round(($result['present_count'] / $result['total_lectures']) * 100, 2) 
            : 0;
        return $result;
    }
    
    return [
        'total_lectures' => 0,
        'present_count' => 0,
        'absent_count' => 0,
        'late_count' => 0,
        'attendance_percentage' => 0
    ];
}

/**
 * Get class attendance summary
 */
function getClassAttendanceSummary($classId, $subjectId = null, $date = null) {
    $params = [$classId];
    $conditions = ['asess.class_id = ?', 'asess.status = "completed"'];
    
    if ($subjectId) {
        $conditions[] = 'asess.subject_id = ?';
        $params[] = $subjectId;
    }
    
    if ($date) {
        $conditions[] = 'asess.date = ?';
        $params[] = $date;
    }
    
    $whereClause = implode(' AND ', $conditions);
    
    $sql = "SELECT 
                COUNT(DISTINCT asess.id) as total_sessions,
                AVG(asess.present_count) as avg_present,
                AVG(asess.absent_count) as avg_absent,
                SUM(asess.present_count) as total_present,
                SUM(asess.absent_count) as total_absent
            FROM attendance_sessions asess
            WHERE {$whereClause}";
    
    return fetchOne($sql, $params);
}

/**
 * Get subject-wise attendance for student
 */
function getSubjectWiseAttendance($studentId) {
    $sql = "SELECT 
                s.id,
                s.subject_name,
                s.subject_code,
                COUNT(ar.id) as total_lectures,
                SUM(CASE WHEN ar.status = 'present' THEN 1 ELSE 0 END) as present_count,
                ROUND((SUM(CASE WHEN ar.status = 'present' THEN 1 ELSE 0 END) / COUNT(ar.id)) * 100, 2) as percentage
            FROM subjects s
            INNER JOIN attendance_sessions asess ON s.id = asess.subject_id
            LEFT JOIN attendance_records ar ON asess.id = ar.session_id AND ar.student_id = ?
            WHERE asess.status = 'completed'
            GROUP BY s.id
            ORDER BY s.subject_name";
    
    return fetchAll($sql, [$studentId]);
}

/**
 * Check if timetable has conflicts
 */
function checkTimetableConflict($classId, $teacherId, $dayOfWeek, $startTime, $endTime, $excludeId = null) {
    // Check class conflict
    $sql = "SELECT COUNT(*) as count FROM timetable 
            WHERE class_id = ? AND day_of_week = ? AND status = 'active'
            AND ((start_time < ? AND end_time > ?) OR (start_time < ? AND end_time > ?))";
    
    $params = [$classId, $dayOfWeek, $endTime, $startTime, $endTime, $startTime];
    
    if ($excludeId) {
        $sql .= " AND id != ?";
        $params[] = $excludeId;
    }
    
    $result = fetchOne($sql, $params);
    if ($result['count'] > 0) {
        return ['conflict' => true, 'message' => 'Time slot conflicts with existing class schedule'];
    }
    
    // Check teacher conflict
    $sql = "SELECT COUNT(*) as count FROM timetable 
            WHERE teacher_id = ? AND day_of_week = ? AND status = 'active'
            AND ((start_time < ? AND end_time > ?) OR (start_time < ? AND end_time > ?))";
    
    $params = [$teacherId, $dayOfWeek, $endTime, $startTime, $endTime, $startTime];
    
    if ($excludeId) {
        $sql .= " AND id != ?";
        $params[] = $excludeId;
    }
    
    $result = fetchOne($sql, $params);
    if ($result['count'] > 0) {
        return ['conflict' => true, 'message' => 'Teacher is already scheduled for another class at this time'];
    }
    
    return ['conflict' => false];
}

/**
 * Get active session for room
 */
function getActiveSession($roomNumber) {
    $currentTime = date('H:i:s');
    $currentDate = date('Y-m-d');
    
    $sql = "SELECT 
                asess.*,
                s.subject_name,
                s.subject_code,
                c.class_name,
                t.name as teacher_name
            FROM attendance_sessions asess
            INNER JOIN subjects s ON asess.subject_id = s.id
            INNER JOIN classes c ON asess.class_id = c.id
            INNER JOIN teachers t ON asess.teacher_id = t.id
            WHERE asess.room_number = ?
                AND asess.date = ?
                AND asess.status = 'active'
                AND ? BETWEEN asess.start_time AND asess.end_time
            LIMIT 1";
    
    return fetchOne($sql, [$roomNumber, $currentDate, $currentTime]);
}

/**
 * Format file size
 */
function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, 2) . ' ' . $units[$pow];
}

/**
 * Get pagination data
 */
function getPagination($totalRecords, $currentPage = 1, $recordsPerPage = RECORDS_PER_PAGE) {
    $totalPages = ceil($totalRecords / $recordsPerPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $recordsPerPage;
    
    return [
        'total_records' => $totalRecords,
        'total_pages' => $totalPages,
        'current_page' => $currentPage,
        'records_per_page' => $recordsPerPage,
        'offset' => $offset,
        'has_prev' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages
    ];
}

/**
 * Generate pagination HTML
 */
function generatePaginationHTML($pagination, $baseUrl) {
    if ($pagination['total_pages'] <= 1) return '';
    
    $html = '<nav><ul class="pagination justify-content-center">';
    
    // Previous button
    if ($pagination['has_prev']) {
        $prevPage = $pagination['current_page'] - 1;
        $html .= "<li class='page-item'><a class='page-link' href='{$baseUrl}?page={$prevPage}'>Previous</a></li>";
    } else {
        $html .= "<li class='page-item disabled'><span class='page-link'>Previous</span></li>";
    }
    
    // Page numbers
    $startPage = max(1, $pagination['current_page'] - 2);
    $endPage = min($pagination['total_pages'], $pagination['current_page'] + 2);
    
    if ($startPage > 1) {
        $html .= "<li class='page-item'><a class='page-link' href='{$baseUrl}?page=1'>1</a></li>";
        if ($startPage > 2) {
            $html .= "<li class='page-item disabled'><span class='page-link'>...</span></li>";
        }
    }
    
    for ($i = $startPage; $i <= $endPage; $i++) {
        $active = $i == $pagination['current_page'] ? 'active' : '';
        $html .= "<li class='page-item {$active}'><a class='page-link' href='{$baseUrl}?page={$i}'>{$i}</a></li>";
    }
    
    if ($endPage < $pagination['total_pages']) {
        if ($endPage < $pagination['total_pages'] - 1) {
            $html .= "<li class='page-item disabled'><span class='page-link'>...</span></li>";
        }
        $html .= "<li class='page-item'><a class='page-link' href='{$baseUrl}?page={$pagination['total_pages']}'>{$pagination['total_pages']}</a></li>";
    }
    
    // Next button
    if ($pagination['has_next']) {
        $nextPage = $pagination['current_page'] + 1;
        $html .= "<li class='page-item'><a class='page-link' href='{$baseUrl}?page={$nextPage}'>Next</a></li>";
    } else {
        $html .= "<li class='page-item disabled'><span class='page-link'>Next</span></li>";
    }
    
    $html .= '</ul></nav>';
    return $html;
}

/**
 * Export array to CSV
 */
function exportToCSV($data, $filename, $headers = []) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Write headers
    if (!empty($headers)) {
        fputcsv($output, $headers);
    } elseif (!empty($data)) {
        fputcsv($output, array_keys($data[0]));
    }
    
    // Write data
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit();
}

/**
 * Send email notification
 */
function sendEmail($to, $subject, $message, $isHTML = true) {
    // This is a basic implementation
    // In production, use PHPMailer or similar library
    $headers = "From: " . SITE_EMAIL . "\r\n";
    if ($isHTML) {
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    }
    
    return mail($to, $subject, $message, $headers);
}

/**
 * Send low attendance alert
 */
function sendLowAttendanceAlert($studentId, $subjectId, $percentage) {
    $student = fetchOne("SELECT * FROM students WHERE id = ?", [$studentId]);
    $subject = fetchOne("SELECT * FROM subjects WHERE id = ?", [$subjectId]);
    
    if (!$student || !$subject) return false;
    
    $alertThreshold = getSetting('alert_threshold', DEFAULT_MIN_ATTENDANCE);
    
    $message = "Dear {$student['name']},\n\n";
    $message .= "Your attendance in {$subject['subject_name']} ({$subject['subject_code']}) has fallen below the required threshold.\n\n";
    $message .= "Current Attendance: {$percentage}%\n";
    $message .= "Required Attendance: {$alertThreshold}%\n\n";
    $message .= "Please ensure regular attendance to meet the minimum requirement.\n\n";
    $message .= "Regards,\n" . SITE_NAME;
    
    return sendEmail($student['email'], "Low Attendance Alert - {$subject['subject_name']}", $message, false);
}

/**
 * Get day of week number
 */
function getDayOfWeekNumber($dayName) {
    $days = [
        'Monday' => 1,
        'Tuesday' => 2,
        'Wednesday' => 3,
        'Thursday' => 4,
        'Friday' => 5,
        'Saturday' => 6,
        'Sunday' => 7
    ];
    return $days[$dayName] ?? 0;
}

/**
 * Get status badge HTML
 */
function getStatusBadge($status) {
    $badges = [
        'active' => '<span class="badge bg-success">Active</span>',
        'inactive' => '<span class="badge bg-secondary">Inactive</span>',
        'online' => '<span class="badge bg-success">Online</span>',
        'offline' => '<span class="badge bg-danger">Offline</span>',
        'present' => '<span class="badge bg-success">Present</span>',
        'absent' => '<span class="badge bg-danger">Absent</span>',
        'late' => '<span class="badge bg-warning">Late</span>',
        'completed' => '<span class="badge bg-info">Completed</span>',
        'scheduled' => '<span class="badge bg-primary">Scheduled</span>',
        'cancelled' => '<span class="badge bg-secondary">Cancelled</span>'
    ];
    
    return $badges[strtolower($status)] ?? '<span class="badge bg-secondary">' . ucfirst($status) . '</span>';
}
?>
