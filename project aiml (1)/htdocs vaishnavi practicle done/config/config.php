<?php
/**
 * System Configuration
 * Smart Facial Recognition Attendance Management System
 */

// Site Configuration
define('SITE_NAME', 'Smart Attendance System');
define('SITE_URL', 'http://localhost:8080');
define('SITE_EMAIL', 'noreply@smartattendance.com');

// Path Configuration
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('FACE_ENCODING_PATH', UPLOAD_PATH . '/face_encodings');
define('STUDENT_PHOTO_PATH', UPLOAD_PATH . '/student_photos');
define('REPORTS_PATH', ROOT_PATH . '/reports');

// Create upload directories if they don't exist
if (!file_exists(UPLOAD_PATH)) mkdir(UPLOAD_PATH, 0755, true);
if (!file_exists(FACE_ENCODING_PATH)) mkdir(FACE_ENCODING_PATH, 0755, true);
if (!file_exists(STUDENT_PHOTO_PATH)) mkdir(STUDENT_PHOTO_PATH, 0755, true);
if (!file_exists(REPORTS_PATH)) mkdir(REPORTS_PATH, 0755, true);

// Session Configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
define('SESSION_TIMEOUT', 3600); // 1 hour

// Security Configuration
define('CSRF_TOKEN_NAME', 'csrf_token');
define('API_KEY_LENGTH', 64);
define('PASSWORD_MIN_LENGTH', 8);

// Attendance Configuration (These can be overridden from database)
define('DEFAULT_MIN_ATTENDANCE', 75);
define('DEFAULT_LECTURE_DURATION', 15); // minutes
define('DEFAULT_LATE_THRESHOLD', 10); // minutes
define('DEVICE_PING_INTERVAL', 120); // seconds

// Pagination
define('RECORDS_PER_PAGE', 25);

// Date/Time Configuration
date_default_timezone_set('Asia/Kolkata');
define('DATE_FORMAT', 'd-m-Y');
define('TIME_FORMAT', 'h:i A');
define('DATETIME_FORMAT', 'd-m-Y h:i A');

// Email Configuration (Update these with your SMTP settings)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-password');
define('SMTP_ENCRYPTION', 'tls');

// System Settings Cache
$GLOBALS['system_settings'] = [];

/**
 * Get system setting from database or cache
 */
function getSetting($key, $default = null) {
    if (isset($GLOBALS['system_settings'][$key])) {
        return $GLOBALS['system_settings'][$key];
    }
    
    require_once __DIR__ . '/database.php';
    $result = fetchOne("SELECT setting_value FROM system_settings WHERE setting_key = ?", [$key]);
    
    if ($result) {
        $GLOBALS['system_settings'][$key] = $result['setting_value'];
        return $result['setting_value'];
    }
    
    return $default;
}

/**
 * Update system setting
 */
function updateSetting($key, $value) {
    require_once __DIR__ . '/database.php';
    $sql = "UPDATE system_settings SET setting_value = ? WHERE setting_key = ?";
    $result = executeQuery($sql, [$value, $key]);
    
    if ($result) {
        $GLOBALS['system_settings'][$key] = $value;
        return true;
    }
    return false;
}

/**
 * Get all system settings
 */
function getAllSettings() {
    require_once __DIR__ . '/database.php';
    $settings = fetchAll("SELECT setting_key, setting_value FROM system_settings");
    $result = [];
    foreach ($settings as $setting) {
        $result[$setting['setting_key']] = $setting['setting_value'];
        $GLOBALS['system_settings'][$setting['setting_key']] = $setting['setting_value'];
    }
    return $result;
}

// Error Logging
ini_set('log_errors', 1);
ini_set('error_log', ROOT_PATH . '/logs/error.log');

// Create logs directory
if (!file_exists(ROOT_PATH . '/logs')) {
    mkdir(ROOT_PATH . '/logs', 0755, true);
}

// Development/Production Mode
define('DEVELOPMENT_MODE', true);

if (DEVELOPMENT_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

/**
 * Custom error handler
 */
function customErrorHandler($errno, $errstr, $errfile, $errline) {
    $message = "Error [$errno]: $errstr in $errfile on line $errline";
    error_log($message);
    
    if (DEVELOPMENT_MODE) {
        echo "<div style='background: #f44336; color: white; padding: 10px; margin: 10px;'>";
        echo "<strong>Error:</strong> $errstr<br>";
        echo "<strong>File:</strong> $errfile<br>";
        echo "<strong>Line:</strong> $errline";
        echo "</div>";
    }
}

set_error_handler("customErrorHandler");

/**
 * Autoloader for classes
 */
spl_autoload_register(function ($class_name) {
    $directories = [
        ROOT_PATH . '/includes/classes/',
        ROOT_PATH . '/includes/models/',
    ];
    
    foreach ($directories as $directory) {
        $file = $directory . $class_name . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});
?>
