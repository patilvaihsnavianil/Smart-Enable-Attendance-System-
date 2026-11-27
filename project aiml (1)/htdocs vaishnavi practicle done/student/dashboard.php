<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

startSecureSession();
requireRole('student');

$currentUser = getCurrentUser();
$studentId = fetchOne("SELECT id FROM students WHERE user_id = ?", [$currentUser['id']])['id'];

$pageTitle = 'My Dashboard';

// Get Attendance Statistics
$stats = fetchOne("
    SELECT 
        COUNT(ar.id) as total_sessions,
        SUM(CASE WHEN ar.status IN ('present', 'late') THEN 1 ELSE 0 END) as attended_sessions,
        ROUND(IFNULL(SUM(CASE WHEN ar.status IN ('present', 'late') THEN 1 ELSE 0 END) / NULLIF(COUNT(ar.id), 0) * 100, 0), 1) as percentage
    FROM attendance_records ar
    WHERE ar.student_id = ?
", [$studentId]);

// Recent History
$history = fetchAll("
    SELECT ar.*, s.subject_name, ses.date, ses.start_time
    FROM attendance_records ar
    INNER JOIN attendance_sessions ses ON ar.session_id = ses.id
    INNER JOIN subjects s ON ses.subject_id = s.id
    WHERE ar.student_id = ?
    ORDER BY ses.date DESC, ses.start_time DESC
    LIMIT 5
", [$studentId]);

include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-8">
            <h1 class="h3 mb-0">Welcome back, <?= htmlspecialchars($currentUser['name']) ?>!</h1>
            <p class="text-muted">Here is your attendance summary.</p>
        </div>
        <div class="col-md-4 text-end">
            <div class="badge bg-primary p-2 fs-6">
                <i class="bi bi-calendar3"></i> <?= date('l, jS F Y') ?>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-center p-4">
                <div class="display-4 fw-bold text-primary"><?= $stats['percentage'] ?>%</div>
                <div class="text-muted text-uppercase small fw-bold">Overall Attendance</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-center p-4">
                <div class="display-4 fw-bold text-success"><?= $stats['attended_sessions'] ?></div>
                <div class="text-muted text-uppercase small fw-bold">Lectures Attended</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-center p-4">
                <div class="display-4 fw-bold text-secondary"><?= $stats['total_sessions'] ?></div>
                <div class="text-muted text-uppercase small fw-bold">Total Lectures Held</div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Recent Attendance</h5>
                    <a href="view-attendance.php" class="btn btn-sm btn-link">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Subject</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($history): foreach($history as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['subject_name']) ?></td>
                                    <td><?= date('d M', strtotime($row['date'])) ?></td>
                                    <td>
                                        <?php 
                                            $badge = $row['status'] == 'present' ? 'bg-success' : ($row['status'] == 'late' ? 'bg-warning text-dark' : 'bg-danger');
                                        ?>
                                        <span class="badge <?= $badge ?>"><?= strtoupper($row['status']) ?></span>
                                    </td>
                                </tr>
                                <?php endforeach; else: ?>
                                <tr><td colspan="3" class="text-center p-4 text-muted">No attendance recorded yet.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-5">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Subject Wise Ratio</h5>
                </div>
                <div class="card-body">
                    <?php 
                    $subStats = fetchAll("
                        SELECT s.subject_name, 
                               COUNT(ar.id) as total,
                               SUM(CASE WHEN ar.status IN ('present', 'late') THEN 1 ELSE 0 END) as attended
                        FROM subjects s
                        INNER JOIN students stu ON s.class_id = stu.class_id
                        LEFT JOIN attendance_sessions ses ON ses.subject_id = s.id
                        LEFT JOIN attendance_records ar ON ar.session_id = ses.id AND ar.student_id = stu.id
                        WHERE stu.id = ?
                        GROUP BY s.id
                    ", [$studentId]);
                    
                    foreach($subStats as $s): 
                        $sp = $s['total'] > 0 ? ($s['attended']/$s['total'])*100 : 0;
                        $color = $sp < 75 ? 'danger' : 'success';
                    ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="small fw-bold"><?= htmlspecialchars($s['subject_name']) ?></span>
                                <span class="small text-muted"><?= $s['attended'] ?>/<?= $s['total'] ?> (<?= round($sp) ?>%)</span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-<?= $color ?>" style="width: <?= $sp ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
