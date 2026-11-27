<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

startSecureSession();
requireRole('student');

$currentUser = getCurrentUser();
$studentId = fetchOne("SELECT id FROM students WHERE user_id = ?", [$currentUser['id']])['id'];
$pageTitle = 'Attendance History';

$history = fetchAll("
    SELECT ar.*, s.subject_name, ses.date, ses.start_time, ses.end_time, t.name as teacher_name
    FROM attendance_records ar
    INNER JOIN attendance_sessions ses ON ar.session_id = ses.id
    INNER JOIN subjects s ON ses.subject_id = s.id
    INNER JOIN teachers t ON ses.teacher_id = t.id
    WHERE ar.student_id = ?
    ORDER BY ses.date DESC, ses.start_time DESC
", [$studentId]);

include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Full Attendance History</h5>
            <button class="btn btn-sm btn-outline-secondary" onclick="window.print()">Print Report</button>
        </div>
        <div class="card-body">
            <table class="table table-hover datatable">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Subject</th>
                        <th>Teacher</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>Confidence</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($history): foreach($history as $row): ?>
                    <tr>
                        <td><?= date('d-m-Y', strtotime($row['date'])) ?></td>
                        <td><?= htmlspecialchars($row['subject_name']) ?></td>
                        <td><?= htmlspecialchars($row['teacher_name']) ?></td>
                        <td><?= date('H:i', strtotime($row['start_time'])) ?> - <?= date('H:i', strtotime($row['end_time'])) ?></td>
                        <td>
                            <?php 
                                $badge = $row['status'] == 'present' ? 'success' : ($row['status'] == 'late' ? 'warning text-dark' : 'danger');
                            ?>
                            <span class="badge bg-<?= $badge ?>"><?= strtoupper($row['status']) ?></span>
                        </td>
                        <td><?= $row['confidence_score'] ? $row['confidence_score'].'%' : 'Manual' ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
