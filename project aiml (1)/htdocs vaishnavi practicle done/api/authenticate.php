<?php
// api/authenticate.php — FULLY FIXED v2
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorResponse('Method not allowed', 405);

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) errorResponse('Invalid JSON input', 400);

foreach (['api_key','mac_address'] as $f) {
    if (empty($input[$f])) errorResponse("Missing: {$f}", 400);
}

$apiKey   = $input['api_key'];
$mac      = strtoupper(trim($input['mac_address']));
$ip       = $input['ip_address'] ?? ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
$firmware = $input['firmware_version'] ?? null;

try {
    $device = fetchOne(
        "SELECT * FROM raspberry_pi_devices WHERE api_key=? AND mac_address=? LIMIT 1",
        [$apiKey, $mac]
    );

    if (!$device) {
        // BUGFIX: log to file only — inserting device_id=0 into device_logs
        // causes FK constraint violation (device_id references raspberry_pi_devices.id)
        error_log("AUTH_FAIL ip={$ip} mac={$mac}");
        errorResponse('Invalid API key or MAC address', 401);
    }

    $sql    = "UPDATE raspberry_pi_devices SET status='online',last_ping=NOW(),ip_address=?";
    $params = [$ip];
    if ($firmware) { $sql .= ",firmware_version=?"; $params[] = $firmware; }
    $sql .= " WHERE id=?"; $params[] = $device['id'];
    executeQuery($sql, $params);

    _safeDeviceLog($device['id'], 'info', 'Device authenticated');

    successResponse('Authentication successful', [
        'device_id'     => $device['id'],
        'device_name'   => $device['device_name'],
        'location'      => $device['location'],
        'room_number'   => $device['room_number'],
        'status'        => 'online',
        'ping_interval' => DEVICE_PING_INTERVAL,
    ]);

} catch (Exception $e) {
    error_log("authenticate.php: " . $e->getMessage());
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
?>
