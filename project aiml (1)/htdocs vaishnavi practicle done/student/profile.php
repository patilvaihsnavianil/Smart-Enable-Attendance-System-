<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

startSecureSession();
requireRole('student');

$currentUser = getCurrentUser();
$student = fetchOne("
    SELECT s.*, c.class_name 
    FROM students s 
    LEFT JOIN classes c ON s.class_id = c.id 
    WHERE s.user_id = ?
", [$currentUser['id']]);

$pageTitle = 'My Profile';
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center p-5">
                    <div class="mb-4">
                        <i class="bi bi-person-circle display-1 text-primary"></i>
                    </div>
                    <h3 class="mb-1"><?= htmlspecialchars($student['name']) ?></h3>
                    <p class="text-muted"><?= htmlspecialchars($student['student_id']) ?></p>
                    
                    <div class="row text-start mt-5">
                        <div class="col-6 mb-3">
                            <label class="text-muted small text-uppercase fw-bold">Email</label>
                            <div class="fw-semibold"><?= htmlspecialchars($student['email']) ?></div>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="text-muted small text-uppercase fw-bold">Class</label>
                            <div class="fw-semibold"><?= htmlspecialchars($student['class_name']) ?></div>
                        </div>
                        <div class="col-6">
                            <label class="text-muted small text-uppercase fw-bold">Status</label>
                            <div><span class="badge bg-success"><?= strtoupper($student['status']) ?></span></div>
                        </div>
                        <div class="col-6">
                            <label class="text-muted small text-uppercase fw-bold">Joined On</label>
                            <div class="fw-semibold"><?= date('M Y', strtotime($student['created_at'])) ?></div>
                        </div>
                    </div>
                    
                    <div class="mt-5">
                        <button class="btn btn-primary px-4" onclick="alert('Profile editing is disabled during demo mode.')">Edit Profile</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
