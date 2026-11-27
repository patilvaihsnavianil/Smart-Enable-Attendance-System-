<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
startSecureSession();
requireRole('teacher');
$pageTitle = 'View Attendance';
$user = getCurrentUser();
$teacherId = $user['teacher_id'];

$mySubjects = fetchAll("SELECT * FROM subjects WHERE teacher_id = ?", [$teacherId]);
$selectedSubject = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;

$attendanceData = [];
if ($selectedSubject > 0) {
    $attendanceData = fetchAll("SELECT s.id, s.student_id, s.name, COUNT(ar.id) as total_lectures, SUM(CASE WHEN ar.status = 'present' THEN 1 ELSE 0 END) as present_count, ROUND((SUM(CASE WHEN ar.status = 'present' THEN 1 ELSE 0 END) / COUNT(ar.id)) * 100, 2) as percentage FROM students s INNER JOIN classes c ON s.class_id = c.id INNER JOIN attendance_sessions asess ON c.id = asess.class_id INNER JOIN attendance_records ar ON asess.id = ar.session_id AND s.id = ar.student_id WHERE asess.subject_id = ? AND asess.status = 'completed' GROUP BY s.id ORDER BY s.name", [$selectedSubject]);
}

include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid">
    <h1 class="h3 mb-4"><i class="bi bi-list-check"></i> View Attendance</h1>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Select Subject</label>
                    <select class="form-select" name="subject_id" onchange="this.form.submit()">
                        <option value="">-- Select Subject --</option>
                        <?php foreach($mySubjects as $sub): ?>
                        <option value="<?= $sub['id'] ?>" <?= $selectedSubject == $sub['id'] ? 'selected' : '' ?>><?= htmlspecialchars($sub['subject_name']) ?> (<?= htmlspecialchars($sub['subject_code']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        </div>
    </div>
    <?php if ($selectedSubject > 0 && !empty($attendanceData)): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between">
            <h5 class="mb-0">Student Attendance</h5>
            <button class="btn btn-sm btn-success" onclick="exportToExcel()"><i class="bi bi-file-excel"></i> Export</button>
        </div>
        <div class="card-body">
            <table class="table datatable">
                <thead>
                    <tr><th>Student ID</th><th>Name</th><th>Lectures</th><th>Present</th><th>Percentage</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach($attendanceData as $att): 
                        $statusClass = $att['percentage'] >= 75 ? 'success' : 'danger';
                        $statusText = $att['percentage'] >= 75 ? 'Good' : 'Low';
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($att['student_id']) ?></td>
                        <td><?= htmlspecialchars($att['name']) ?></td>
                        <td><?= $att['total_lectures'] ?></td>
                        <td><?= $att['present_count'] ?></td>
                        <td><strong><?= number_format((float)($att['percentage'] ?? 0), 2) ?>%</strong></td>
                        <td><span class="badge bg-<?= $statusClass ?>"><?= $statusText ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php elseif ($selectedSubject > 0): ?>
    <div class="alert alert-info">No attendance data available for this subject yet.</div>
    <?php endif; ?>
</div>
<script>function exportToExcel(){window.location.href='export-attendance.php?subject_id=<?= $selectedSubject ?>&format=excel';}</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
