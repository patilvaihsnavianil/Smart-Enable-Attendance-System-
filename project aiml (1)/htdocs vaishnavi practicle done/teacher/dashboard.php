<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
startSecureSession();
requireRole('teacher');
$pageTitle = 'Teacher Dashboard';
$user = getCurrentUser();
$teacherId = $user['teacher_id'];

$stats = [];
$stats['total_subjects'] = fetchOne("SELECT COUNT(*) as count FROM subjects WHERE teacher_id = ?", [$teacherId])['count'];
$stats['total_sessions'] = fetchOne("SELECT COUNT(*) as count FROM attendance_sessions WHERE teacher_id = ? AND date >= CURDATE() - INTERVAL 30 DAY", [$teacherId])['count'];
$stats['avg_attendance'] = fetchOne("SELECT ROUND(AVG((present_count / NULLIF(total_students, 0)) * 100), 2) as avg FROM attendance_sessions WHERE teacher_id = ? AND status = 'completed' AND date >= CURDATE() - INTERVAL 30 DAY", [$teacherId])['avg'] ?? 0;

$mySubjects = fetchAll("SELECT s.*, c.class_name FROM subjects s INNER JOIN classes c ON s.class_id = c.id WHERE s.teacher_id = ? AND s.status = 'active'", [$teacherId]);
$recentSessions = fetchAll("SELECT asess.*, s.subject_name, c.class_name, ROUND((asess.present_count / NULLIF(asess.total_students, 0)) * 100, 2) as attendance_pct FROM attendance_sessions asess INNER JOIN subjects s ON asess.subject_id = s.id INNER JOIN classes c ON asess.class_id = c.id WHERE asess.teacher_id = ? ORDER BY asess.date DESC, asess.start_time DESC LIMIT 10", [$teacherId]);

include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid">
    <h1 class="h3 mb-4"><i class="bi bi-speedometer2"></i> Teacher Dashboard</h1>
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div><p class="text-muted mb-1">My Subjects</p><h3><?= $stats['total_subjects'] ?></h3></div>
                        <div class="bg-primary bg-opacity-10 p-3 rounded"><i class="bi bi-book text-primary fs-2"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div><p class="text-muted mb-1">Sessions (30 Days)</p><h3><?= $stats['total_sessions'] ?></h3></div>
                        <div class="bg-success bg-opacity-10 p-3 rounded"><i class="bi bi-calendar-check text-success fs-2"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div><p class="text-muted mb-1">Avg Attendance</p><h3><?= number_format((float)($stats['avg_attendance'] ?? 0), 1) ?>%</h3></div>
                        <div class="bg-info bg-opacity-10 p-3 rounded"><i class="bi bi-graph-up text-info fs-2"></i></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><h5 class="mb-0"><i class="bi bi-book-half"></i> My Subjects</h5></div>
                <div class="card-body">
                    <?php if (!empty($mySubjects)): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach($mySubjects as $sub): ?>
                            <a href="view-attendance.php?subject_id=<?= $sub['id'] ?>" class="list-group-item list-group-item-action">
                                <div class="d-flex justify-content-between">
                                    <div><strong><?= htmlspecialchars($sub['subject_name']) ?></strong><br><small class="text-muted"><?= htmlspecialchars($sub['subject_code']) ?> - <?= htmlspecialchars($sub['class_name']) ?></small></div>
                                    <span class="badge bg-primary align-self-center"><?= $sub['credits'] ?> Credits</span>
                                </div>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">No subjects assigned yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Sessions</h5></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>Subject</th><th>Date</th><th>Attendance</th></tr></thead>
                            <tbody>
                                <?php foreach($recentSessions as $sess): ?>
                                <tr>
                                    <td><?= htmlspecialchars($sess['subject_name']) ?></td>
                                    <td><?= formatDate($sess['date']) ?></td>
                                    <td><span class="badge <?= ($sess['attendance_pct'] ?? 0) >= 75 ? 'bg-success' : 'bg-danger' ?>"><?= number_format((float)($sess['attendance_pct'] ?? 0), 1) ?>%</span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
