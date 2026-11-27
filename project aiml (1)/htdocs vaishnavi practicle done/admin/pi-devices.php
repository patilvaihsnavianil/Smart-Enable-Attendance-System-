<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
startSecureSession();
requireRole('admin');
$pageTitle = 'Raspberry Pi Devices';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $apiKey = bin2hex(random_bytes(32));
        $sql = "INSERT INTO raspberry_pi_devices (device_name, mac_address, location, room_number, api_key, status) VALUES (?, ?, ?, ?, ?, 'offline')";
        executeQuery($sql, [$_POST['device_name'], $_POST['mac_address'], $_POST['location'], $_POST['room_number'], $apiKey]);
        setFlashMessage('Device added! API Key: ' . $apiKey, 'success');
        redirect(SITE_URL . '/admin/pi-devices.php');
    }
}

$devices = fetchAll("SELECT * FROM raspberry_pi_devices ORDER BY created_at DESC");
include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between mb-4">
        <h1 class="h3"><i class="bi bi-cpu"></i> Raspberry Pi Devices</h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-circle"></i> Register Device</button>
    </div>
    <div class="row mb-3">
        <?php foreach($devices as $dev): 
            $statusClass = $dev['status'] === 'online' ? 'success' : 'danger';
            $icon = $dev['status'] === 'online' ? 'check-circle' : 'x-circle';
        ?>
        <div class="col-md-4 mb-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title"><?= htmlspecialchars($dev['device_name']) ?></h5>
                        <i class="bi bi-<?= $icon ?> text-<?= $statusClass ?> fs-2"></i>
                    </div>
                    <p class="text-muted small mb-2"><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($dev['location'] ?? '') ?> - <?= htmlspecialchars($dev['room_number'] ?? '') ?></p>
                    <p class="small mb-1"><strong>MAC:</strong> <?= htmlspecialchars($dev['mac_address'] ?? '') ?></p>
                    <p class="small mb-1"><strong>IP:</strong> <?= htmlspecialchars($dev['ip_address'] ?? '') ?></p>
                    <p class="small mb-1"><strong>Last Ping:</strong> <?= $dev['last_ping'] ? timeAgo($dev['last_ping']) : 'Never' ?></p>
                    <p class="small mb-2"><strong>Recognitions:</strong> <?= number_format($dev['total_recognitions']) ?></p>
                    <button class="btn btn-sm btn-info" onclick="showApiKey('<?= htmlspecialchars($dev['api_key']) ?>')"><i class="bi bi-key"></i> Show API Key</button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<div class="modal fade" id="addModal"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5>Register New Device</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><form method="POST"><div class="modal-body"><input type="hidden" name="action" value="add"><div class="mb-3"><label>Device Name *</label><input class="form-control" name="device_name" placeholder="RPI-R101" required></div><div class="mb-3"><label>MAC Address *</label><input class="form-control" name="mac_address" placeholder="B8:27:EB:A1:B2:C3" required></div><div class="mb-3"><label>Location *</label><input class="form-control" name="location" placeholder="Main Building - Ground Floor" required></div><div class="mb-3"><label>Room Number *</label><input class="form-control" name="room_number" placeholder="R101" required></div><div class="alert alert-info"><i class="bi bi-info-circle"></i> An API key will be generated automatically after registration.</div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Register</button></div></form></div></div></div>
<div class="modal fade" id="apiKeyModal"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5>API Key</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> Store this key securely! It will not be shown again.</div><div class="input-group"><input type="text" class="form-control" id="apiKeyDisplay" readonly><button class="btn btn-outline-secondary" onclick="copyApiKey()"><i class="bi bi-clipboard"></i></button></div></div></div></div></div>
<script>function showApiKey(key){document.getElementById('apiKeyDisplay').value=key;new bootstrap.Modal(document.getElementById('apiKeyModal')).show();}function copyApiKey(){const input=document.getElementById('apiKeyDisplay');input.select();document.execCommand('copy');showToast('API Key copied!','success');}</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
