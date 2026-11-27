<?php
/**
 * Complete Diagnosis and Fix Script
 * Visit: http://localhost/attendance-system/diagnose.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>
<html>
<head>
    <title>Attendance System - Diagnosis</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 3px solid #4CAF50; padding-bottom: 10px; }
        h2 { color: #555; margin-top: 30px; }
        .success { color: #4CAF50; font-weight: bold; }
        .error { color: #f44336; font-weight: bold; }
        .warning { color: #ff9800; font-weight: bold; }
        .info { background: #e3f2fd; padding: 15px; border-left: 4px solid #2196F3; margin: 10px 0; }
        .box { background: #f9f9f9; padding: 15px; margin: 10px 0; border-radius: 5px; border: 1px solid #ddd; }
        pre { background: #263238; color: #aed581; padding: 15px; border-radius: 5px; overflow-x: auto; }
        .btn { background: #4CAF50; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; margin: 5px; }
        .btn:hover { background: #45a049; }
        .btn-fix { background: #ff9800; }
        .btn-fix:hover { background: #f57c00; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #4CAF50; color: white; }
    </style>
</head>
<body>
<div class='container'>";

echo "<h1>🔧 Attendance System Diagnostics</h1>";

// Step 1: Database Connection Test
echo "<h2>📊 Step 1: Database Connection</h2>";
$db_config = [
    'host' => 'localhost',
    'db' => 'attendance_system',
    'user' => 'root',
    'pass' => ''
];

try {
    $pdo = new PDO(
        "mysql:host={$db_config['host']};dbname={$db_config['db']}", 
        $db_config['user'], 
        $db_config['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "<p class='success'>✓ Database connection successful!</p>";
    
    // Check tables
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "<p class='success'>✓ Found " . count($tables) . " tables</p>";
    
    if (count($tables) < 10) {
        echo "<p class='error'>✗ Not enough tables! You need to import schema.sql</p>";
        echo "<div class='box'><strong>Fix:</strong><br>
        Open command prompt and run:<br>
        <pre>cd C:\\xampp\\htdocs\\attendance-system
C:\\xampp\\mysql\\bin\\mysql -u root &lt; schema.sql
C:\\xampp\\mysql\\bin\\mysql -u root &lt; seed.sql</pre></div>";
    }
    
} catch(PDOException $e) {
    echo "<p class='error'>✗ Database connection failed!</p>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "<div class='box'><strong>Possible fixes:</strong><br>
    1. Make sure MySQL is running in XAMPP Control Panel<br>
    2. Check if database 'attendance_system' exists<br>
    3. Verify credentials in config/database.php</div>";
    die("</div></body></html>");
}

// Step 2: Check Users
echo "<h2>👥 Step 2: User Accounts</h2>";
try {
    $users = $pdo->query("SELECT id, username, role, SUBSTRING(password_hash, 1, 30) as hash_preview FROM users")->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($users)) {
        echo "<p class='error'>✗ No users found! You need to import seed.sql</p>";
        echo "<div class='box'><pre>C:\\xampp\\mysql\\bin\\mysql -u root attendance_system &lt; seed.sql</pre></div>";
    } else {
        echo "<p class='success'>✓ Found " . count($users) . " users</p>";
        echo "<table>";
        echo "<tr><th>ID</th><th>Username</th><th>Role</th><th>Password Hash (preview)</th></tr>";
        foreach($users as $user) {
            echo "<tr><td>{$user['id']}</td><td>{$user['username']}</td><td>{$user['role']}</td><td>{$user['hash_preview']}...</td></tr>";
        }
        echo "</table>";
    }
} catch(PDOException $e) {
    echo "<p class='error'>✗ Error checking users: " . $e->getMessage() . "</p>";
}

// Step 3: Password Test
echo "<h2>🔐 Step 3: Password Verification Test</h2>";

$test_password = 'admin123';
$correct_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

echo "<div class='box'>";
echo "<strong>Testing password:</strong> $test_password<br>";
echo "<strong>Against hash:</strong> " . substr($correct_hash, 0, 30) . "...<br><br>";

if (password_verify($test_password, $correct_hash)) {
    echo "<p class='success'>✓ PHP password_verify() is working correctly!</p>";
} else {
    echo "<p class='error'>✗ PHP password_verify() is NOT working!</p>";
    echo "<p>This might be a PHP version issue. Your PHP version: " . phpversion() . "</p>";
}
echo "</div>";

// Step 4: Test Actual Login
echo "<h2>🔑 Step 4: Test Actual Login</h2>";

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute(['admin']);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "<div class='box'>";
        echo "<strong>Admin user found:</strong><br>";
        echo "Username: " . $admin['username'] . "<br>";
        echo "Role: " . $admin['role'] . "<br>";
        echo "Status: " . $admin['status'] . "<br>";
        echo "Hash (first 30 chars): " . substr($admin['password_hash'], 0, 30) . "...<br><br>";
        
        // Test password
        echo "<strong>Testing password 'admin123':</strong><br>";
        if (password_verify($test_password, $admin['password_hash'])) {
            echo "<p class='success'>✓✓✓ PASSWORD VERIFICATION SUCCESSFUL! ✓✓✓</p>";
            echo "<p>The password SHOULD work. If it doesn't work on login page, there might be an issue with includes/auth.php</p>";
        } else {
            echo "<p class='error'>✗✗✗ PASSWORD VERIFICATION FAILED! ✗✗✗</p>";
            echo "<p class='warning'>This is the problem! The password hash in database doesn't match.</p>";
            
            echo "<h3>🔧 AUTOMATIC FIX</h3>";
            
            if (isset($_GET['fix']) && $_GET['fix'] == 'yes') {
                // Fix the passwords
                $stmt = $pdo->prepare("UPDATE users SET password_hash = ?");
                $stmt->execute([$correct_hash]);
                
                echo "<p class='success'>✓ Passwords have been fixed for all users!</p>";
                echo "<p>All users now have password: <strong>admin123</strong></p>";
                echo "<a href='diagnose.php' class='btn'>Re-Run Diagnosis</a>";
                echo "<a href='index.php' class='btn' style='background:#2196F3;'>Go to Login Page</a>";
            } else {
                echo "<a href='diagnose.php?fix=yes' class='btn btn-fix'>Click Here to Fix All Passwords Automatically</a>";
            }
            
            echo "<h3>📋 Manual Fix (Alternative)</h3>";
            echo "<p>Run this SQL in phpMyAdmin:</p>";
            echo "<pre>UPDATE users SET password_hash = '$correct_hash';</pre>";
        }
        echo "</div>";
    } else {
        echo "<p class='error'>✗ Admin user not found in database!</p>";
        echo "<p>You need to import seed.sql</p>";
    }
} catch(PDOException $e) {
    echo "<p class='error'>Error: " . $e->getMessage() . "</p>";
}

// Step 5: Test All Users
echo "<h2>👨‍💼 Step 5: Test All User Passwords</h2>";

try {
    $all_users = $pdo->query("SELECT username, password_hash FROM users")->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table>";
    echo "<tr><th>Username</th><th>Password Test (admin123)</th><th>Status</th></tr>";
    
    foreach($all_users as $user) {
        $works = password_verify($test_password, $user['password_hash']);
        $status = $works ? "<span class='success'>✓ WORKS</span>" : "<span class='error'>✗ BROKEN</span>";
        echo "<tr><td>{$user['username']}</td><td>admin123</td><td>$status</td></tr>";
    }
    echo "</table>";
    
    $broken_count = 0;
    foreach($all_users as $user) {
        if (!password_verify($test_password, $user['password_hash'])) {
            $broken_count++;
        }
    }
    
    if ($broken_count > 0) {
        echo "<div class='info'>";
        echo "<strong>⚠️ Found $broken_count users with broken passwords!</strong><br>";
        echo "<a href='diagnose.php?fix=yes' class='btn btn-fix'>Fix All Passwords Now</a>";
        echo "</div>";
    } else {
        echo "<p class='success'>✓ All user passwords are working correctly!</p>";
    }
    
} catch(PDOException $e) {
    echo "<p class='error'>Error: " . $e->getMessage() . "</p>";
}

// Step 6: Test Auth Functions
echo "<h2>🧪 Step 6: Test Auth Functions</h2>";

if (file_exists(__DIR__ . '/includes/auth.php')) {
    echo "<p class='success'>✓ includes/auth.php exists</p>";
    
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/includes/auth.php';
    
    echo "<div class='box'>";
    echo "<strong>Testing authenticateUser() function:</strong><br><br>";
    
    $result = authenticateUser('admin', 'admin123');
    
    if ($result['success']) {
        echo "<p class='success'>✓✓✓ LOGIN FUNCTION WORKS! ✓✓✓</p>";
        echo "<p>You should be able to login now!</p>";
        echo "<a href='index.php' class='btn'>Go to Login Page</a>";
    } else {
        echo "<p class='error'>✗ Login function failed!</p>";
        echo "<p>Error message: " . $result['message'] . "</p>";
    }
    echo "</div>";
} else {
    echo "<p class='error'>✗ includes/auth.php not found!</p>";
}

// Summary
echo "<h2>📝 Summary & Next Steps</h2>";

$all_good = true;

// Check database
try {
    $pdo->query("SELECT 1 FROM users LIMIT 1");
} catch(Exception $e) {
    $all_good = false;
}

// Check passwords
try {
    $test_user = $pdo->query("SELECT password_hash FROM users WHERE username='admin' LIMIT 1")->fetch();
    if ($test_user && !password_verify('admin123', $test_user['password_hash'])) {
        $all_good = false;
    }
} catch(Exception $e) {
    $all_good = false;
}

if ($all_good) {
    echo "<div class='info' style='background:#c8e6c9; border-left-color:#4CAF50;'>";
    echo "<h3 style='color:#2e7d32; margin-top:0;'>✓ Everything looks good!</h3>";
    echo "<p>Your system should be working now.</p>";
    echo "<p><strong>Default Login Credentials:</strong></p>";
    echo "<ul>
        <li>Username: <strong>admin</strong></li>
        <li>Password: <strong>admin123</strong></li>
    </ul>";
    echo "<a href='index.php' class='btn'>Go to Login Page</a>";
    echo "</div>";
} else {
    echo "<div class='info' style='background:#ffebee; border-left-color:#f44336;'>";
    echo "<h3 style='color:#c62828; margin-top:0;'>⚠️ Issues Found</h3>";
    echo "<p><strong>Quick Fix:</strong></p>";
    if (isset($_GET['fix']) && $_GET['fix'] == 'yes') {
        echo "<p class='success'>Passwords have been fixed! Try logging in now.</p>";
        echo "<a href='index.php' class='btn'>Go to Login Page</a>";
    } else {
        echo "<a href='diagnose.php?fix=yes' class='btn btn-fix' style='font-size:18px; padding:15px 30px;'>CLICK HERE TO FIX EVERYTHING</a>";
    }
    echo "</div>";
}

echo "<h3>🆘 Still Not Working?</h3>";
echo "<div class='box'>";
echo "<p>If the automatic fix didn't work, try these manual steps:</p>";
echo "<ol>
    <li><strong>Open phpMyAdmin:</strong> http://localhost/phpmyadmin</li>
    <li><strong>Select database:</strong> attendance_system</li>
    <li><strong>Click SQL tab</strong></li>
    <li><strong>Run this command:</strong></li>
</ol>";
echo "<pre>UPDATE users SET password_hash = '$correct_hash';</pre>";
echo "<p>Then try logging in with: <strong>admin / admin123</strong></p>";
echo "</div>";

echo "<hr>";
echo "<p style='text-align:center; color:#999;'>Diagnosis Complete - Generated on " . date('Y-m-d H:i:s') . "</p>";

echo "</div></body></html>";
?>
