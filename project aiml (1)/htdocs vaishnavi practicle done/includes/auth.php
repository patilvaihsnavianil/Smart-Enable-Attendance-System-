<?php
/**
 * Authentication Functions
 * Handles user login, session management, and access control
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';

/**
 * Start secure session
 */
function startSecureSession() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    
    // Regenerate session ID periodically
    if (!isset($_SESSION['last_regeneration'])) {
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    } elseif (time() - $_SESSION['last_regeneration'] > 300) { // Every 5 minutes
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    }
    
    // Check session timeout
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
        session_unset();
        session_destroy();
        header("Location: " . SITE_URL . "/index.php?timeout=1");
        exit();
    }
    
    $_SESSION['last_activity'] = time();
}

/**
 * Authenticate user login
 */
function authenticateUser($username, $password) {
    $sql = "SELECT u.*, t.id as teacher_id, s.id as student_id 
            FROM users u 
            LEFT JOIN teachers t ON u.id = t.user_id 
            LEFT JOIN students s ON u.id = s.user_id
            WHERE u.username = ? AND u.status = 'active' LIMIT 1";
    
    $user = fetchOne($sql, [$username]);
    
    if ($user && password_verify($password, $user['password_hash'])) {
        // Login successful
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['teacher_id'] = $user['teacher_id'] ?? null;
        $_SESSION['student_id'] = $user['student_id'] ?? null;
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
        
        // Log login activity
        logActivity($user['id'], 'login', 'User logged in successfully');
        
        return [
            'success' => true,
            'role' => $user['role'],
            'message' => 'Login successful'
        ];
    }
    
    // Log failed login attempt
    if ($user) {
        logActivity($user['id'], 'failed_login', 'Failed login attempt');
    }
    
    return [
        'success' => false,
        'message' => 'Invalid username or password'
    ];
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

/**
 * Check if user has specific role
 */
function hasRole($role) {
    return isLoggedIn() && $_SESSION['role'] === $role;
}

/**
 * Check if user has any of the specified roles
 */
function hasAnyRole($roles) {
    if (!isLoggedIn()) return false;
    return in_array($_SESSION['role'], $roles);
}

/**
 * Require login - redirect if not logged in
 */
function requireLogin() {
    startSecureSession();
    if (!isLoggedIn()) {
        header("Location: " . SITE_URL . "/index.php");
        exit();
    }
}

/**
 * Require specific role
 */
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        header("Location: " . SITE_URL . "/403.php");
        exit();
    }
}

/**
 * Require any of the specified roles
 */
function requireAnyRole($roles) {
    requireLogin();
    if (!hasAnyRole($roles)) {
        header("Location: " . SITE_URL . "/403.php");
        exit();
    }
}

/**
 * Get current user ID
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user info
 */
function getCurrentUser() {
    if (!isLoggedIn()) return null;
    
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'name' => $_SESSION['name'],
        'email' => $_SESSION['email'],
        'role' => $_SESSION['role'],
        'teacher_id' => $_SESSION['teacher_id'] ?? null,
        'student_id' => $_SESSION['student_id'] ?? null
    ];
}

/**
 * Logout user
 */
function logout() {
    if (isLoggedIn()) {
        logActivity(getCurrentUserId(), 'logout', 'User logged out');
    }
    
    session_unset();
    session_destroy();
    
    // Clear session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

/**
 * Generate API key for Raspberry Pi devices
 */
function generateAPIKey() {
    return bin2hex(random_bytes(API_KEY_LENGTH / 2));
}

/**
 * Verify API key
 */
function verifyAPIKey($apiKey) {
    $sql = "SELECT * FROM raspberry_pi_devices WHERE api_key = ? AND status != 'maintenance' LIMIT 1";
    $device = fetchOne($sql, [$apiKey]);
    return $device ? $device : false;
}

/**
 * Hash password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * Validate password strength
 */
function validatePassword($password) {
    $errors = [];
    
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors[] = "Password must be at least " . PASSWORD_MIN_LENGTH . " characters long";
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter";
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number";
    }
    
    return empty($errors) ? ['valid' => true] : ['valid' => false, 'errors' => $errors];
}

/**
 * Change user password
 */
function changePassword($userId, $oldPassword, $newPassword) {
    $user = fetchOne("SELECT password_hash FROM users WHERE id = ?", [$userId]);
    
    if (!$user) {
        return ['success' => false, 'message' => 'User not found'];
    }
    
    if (!password_verify($oldPassword, $user['password_hash'])) {
        return ['success' => false, 'message' => 'Current password is incorrect'];
    }
    
    $validation = validatePassword($newPassword);
    if (!$validation['valid']) {
        return ['success' => false, 'message' => implode(', ', $validation['errors'])];
    }
    
    $newHash = hashPassword($newPassword);
    $sql = "UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?";
    
    if (executeQuery($sql, [$newHash, $userId])) {
        logActivity($userId, 'password_change', 'Password changed successfully');
        return ['success' => true, 'message' => 'Password changed successfully'];
    }
    
    return ['success' => false, 'message' => 'Failed to update password'];
}

/**
 * Log user activity
 */
function logActivity($userId, $action, $description) {
    $sql = "INSERT INTO user_activity_logs (user_id, action, description, ip_address, user_agent, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())";
    
    // Create table if not exists
    $createTable = "CREATE TABLE IF NOT EXISTS user_activity_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        action VARCHAR(50),
        description TEXT,
        ip_address VARCHAR(45),
        user_agent VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX(user_id),
        INDEX(action),
        INDEX(created_at)
    )";
    
    try {
        executeQuery($createTable);
        executeQuery($sql, [
            $userId,
            $action,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
        ]);
    } catch (Exception $e) {
        error_log("Activity logging failed: " . $e->getMessage());
    }
}

/**
 * Check if user has permission to access resource
 */
function canAccessResource($resourceType, $resourceId) {
    $user = getCurrentUser();
    if (!$user) return false;
    
    // Admin has access to everything
    if ($user['role'] === 'admin') return true;
    
    // Teacher-specific access control
    if ($user['role'] === 'teacher') {
        switch ($resourceType) {
            case 'subject':
                $sql = "SELECT id FROM subjects WHERE id = ? AND teacher_id = ?";
                return (bool)fetchOne($sql, [$resourceId, $user['teacher_id']]);
            
            case 'class':
                $sql = "SELECT DISTINCT c.id FROM classes c
                        INNER JOIN subjects s ON c.id = s.class_id
                        WHERE c.id = ? AND s.teacher_id = ?";
                return (bool)fetchOne($sql, [$resourceId, $user['teacher_id']]);
            
            default:
                return false;
        }
    }
    
    return false;
}

/**
 * Sanitize input
 */
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number (Indian format)
 */
function validatePhone($phone) {
    $pattern = '/^[\+]?[(]?[0-9]{2,4}[)]?[-\s\.]?[(]?[0-9]{1,4}[)]?[-\s\.]?[0-9]{1,4}[-\s\.]?[0-9]{1,9}$/';
    return preg_match($pattern, $phone);
}
?>
