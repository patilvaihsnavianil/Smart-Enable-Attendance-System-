<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
startSecureSession();
requireRole('teacher');
$pageTitle = 'My Profile';
$user = getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $result = changePassword($user['id'], $_POST['old_password'], $_POST['new_password']);
    setFlashMessage($result['message'], $result['success'] ? 'success' : 'danger');
    redirect(SITE_URL . '/teacher/profile.php');
}

$teacher = fetchOne("SELECT t.*, COUNT(DISTINCT s.id) as subject_count FROM teachers t LEFT JOIN subjects s ON t.id = s.teacher_id WHERE t.user_id = ? GROUP BY t.id", [$user['id']]);
$mySubjects = fetchAll("SELECT s.*, c.class_name FROM subjects s INNER JOIN classes c ON s.class_id = c.id WHERE s.teacher_id = ?", [$teacher['id']]);

include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid">
    <h1 class="h3 mb-4"><i class="bi bi-person"></i> My Profile</h1>
    <div class="row">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center">
                    <i class="bi bi-person-circle text-primary" style="font-size: 80px;"></i>
                    <h4 class="mt-3"><?= htmlspecialchars($teacher['name']) ?></h4>
                    <p class="text-muted"><?= htmlspecialchars($teacher['email']) ?></p>
                    <hr>
                    <div class="d-flex justify-content-around">
                        <div><h5><?= $teacher['subject_count'] ?></h5><small class="text-muted">Subjects</small></div>
                        <div><h5><?= count($mySubjects) ?></h5><small class="text-muted">Active</small></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white"><h5 class="mb-0">Profile Information</h5></div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr><th width="150">Name:</th><td><?= htmlspecialchars($teacher['name']) ?></td></tr>
                        <tr><th>Email:</th><td><?= htmlspecialchars($teacher['email']) ?></td></tr>
                        <tr><th>Phone:</th><td><?= htmlspecialchars($teacher['phone']) ?></td></tr>
                        <tr><th>Username:</th><td><?= htmlspecialchars($user['username']) ?></td></tr>
                        <tr><th>Status:</th><td><?= getStatusBadge($teacher['status']) ?></td></tr>
                    </table>
                </div>
            </div>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white"><h5 class="mb-0">My Subjects</h5></div>
                <div class="card-body">
                    <div class="list-group">
                        <?php foreach($mySubjects as $sub): ?>
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between">
                                <div><strong><?= htmlspecialchars($sub['subject_name']) ?></strong><br><small><?= htmlspecialchars($sub['subject_code']) ?> - <?= htmlspecialchars($sub['class_name']) ?></small></div>
                                <span class="badge bg-primary"><?= $sub['credits'] ?> Credits</span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><h5 class="mb-0">Change Password</h5></div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label>Current Password</label>
                            <input type="password" class="form-control" name="old_password" required>
                        </div>
                        <div class="mb-3">
                            <label>New Password</label>
                            <input type="password" class="form-control" name="new_password" required minlength="8">
                            <small class="text-muted">Minimum 8 characters</small>
                        </div>
                        <button type="submit" name="change_password" class="btn btn-primary"><i class="bi bi-key"></i> Change Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
