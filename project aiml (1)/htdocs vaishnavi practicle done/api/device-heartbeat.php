<?php
// api/device-heartbeat.php — FIXED v2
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
if (!$input || empty($input['api_key'])) errorResponse('Missing API key', 400);

$apiKey  = $input['api_key'];
$status  = $input['status']       ?? 'online';
$ip      = $input['ip_address']   ?? ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
$temp    = isset($input['cpu_temp'])     ? floatval($input['cpu_temp'])    : null;
$mem     = isset($input['memory_usage']) ? floatval($input['memory_usage']): null;
$uptime  = isset($input['uptime'])       ? intval($input['uptime'])        : null;

try {
    $device = verifyAPIKey($apiKey);
    if (!$device) errorResponse('Invalid API key', 401);

    executeQuery(
        "UPDATE raspberry_pi_devices SET status=?,last_ping=NOW(),ip_address=?,updated_at=NOW() WHERE id=?",
        [$status, $ip, $device['id']]
    );

    // Build log message with optional system stats
    $parts = ['Heartbeat'];
    if ($temp   !== null) $parts[] = "CPU:{$temp}°C";
    if ($mem    !== null) $parts[] = "Mem:{$mem}%";
    if ($uptime !== null) $parts[] = "Up:" . _fmtUptime($uptime);

    _safeDeviceLog($device['id'], 'info', implode(' | ', $parts));

    successResponse('Heartbeat received', [
        'device_id'    => $device['id'],
        'device_name'  => $device['device_name'],
        'server_time'  => date('Y-m-d H:i:s'),
        'ping_interval'=> DEVICE_PING_INTERVAL,
        'commands'     => [],   // future: remote commands
    ]);

} catch (Exception $e) {
    error_log("device-heartbeat.php: " . $e->getMessage());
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

function _fmtUptime($s) {
    $d = floor($s/86400); $h = floor(($s%86400)/3600); $m = floor(($s%3600)/60);
    $p = [];
    if ($d) $p[] = "{$d}d"; if ($h) $p[] = "{$h}h"; if ($m) $p[] = "{$m}m";
    return implode(' ', $p) ?: '0m';
}
?>
