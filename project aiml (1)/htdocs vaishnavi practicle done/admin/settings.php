<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
startSecureSession();
requireRole('admin');
$pageTitle = 'System Settings';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach($_POST as $key => $value) {
        if ($key !== 'submit') {
            updateSetting($key, $value);
        }
    }
    setFlashMessage('Settings updated successfully!', 'success');
    redirect(SITE_URL . '/admin/settings.php');
}

$settings = getAllSettings();
include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid">
    <h1 class="h3 mb-4"><i class="bi bi-gear"></i> System Settings</h1>
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="POST">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Minimum Attendance Percentage (%)</label>
                        <input type="number" class="form-control" name="min_attendance_percentage" value="<?= $settings['min_attendance_percentage'] ?>" min="0" max="100" required>
                        <small class="text-muted">Students below this percentage will receive alerts</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Lecture Duration (minutes)</label>
                        <input type="number" class="form-control" name="lecture_duration_minutes" value="<?= $settings['lecture_duration_minutes'] ?>" min="1" required>
                        <small class="text-muted">Default duration for attendance marking</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Late Threshold (minutes)</label>
                        <input type="number" class="form-control" name="late_threshold_minutes" value="<?= $settings['late_threshold_minutes'] ?>" min="0" required>
                        <small class="text-muted">Minutes after start time to mark as late</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Session Timeout (seconds)</label>
                        <input type="number" class="form-control" name="session_timeout" value="<?= $settings['session_timeout'] ?>" min="60" required>
                        <small class="text-muted">User session timeout duration</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Alert Threshold (%)</label>
                        <input type="number" class="form-control" name="alert_threshold" value="<?= $settings['alert_threshold'] ?>" min="0" max="100" required>
                        <small class="text-muted">Send alert when attendance falls below this</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Device Ping Interval (seconds)</label>
                        <input type="number" class="form-control" name="device_ping_interval" value="<?= $settings['device_ping_interval'] ?>" min="30" required>
                        <small class="text-muted">Expected ping interval from Raspberry Pi devices</small>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label fw-bold">Enable Email Alerts</label>
                        <select class="form-select" name="enable_email_alerts">
                            <option value="1" <?= $settings['enable_email_alerts'] == '1' ? 'selected' : '' ?>>Enabled</option>
                            <option value="0" <?= $settings['enable_email_alerts'] == '0' ? 'selected' : '' ?>>Disabled</option>
                        </select>
                        <small class="text-muted">Send email notifications for low attendance</small>
                    </div>
                    <div class="col-12">
                        <button type="submit" name="submit" class="btn btn-primary"><i class="bi bi-save"></i> Save Settings</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
