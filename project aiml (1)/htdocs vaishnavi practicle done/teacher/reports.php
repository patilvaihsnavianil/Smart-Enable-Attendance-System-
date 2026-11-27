<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
startSecureSession();
requireRole('teacher');
$pageTitle = 'My Reports';
$user = getCurrentUser();
$teacherId = $user['teacher_id'];

$subjectId = $_GET['subject_id'] ?? 0;
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');

$mySubjects = fetchAll("SELECT * FROM subjects WHERE teacher_id = ?", [$teacherId]);
$reportData = [];

if ($subjectId > 0) {
    $reportData = fetchAll("SELECT s.student_id, s.name, COUNT(ar.id) as total_lectures, SUM(CASE WHEN ar.status = 'present' THEN 1 ELSE 0 END) as present_count, SUM(CASE WHEN ar.status = 'absent' THEN 1 ELSE 0 END) as absent_count, SUM(CASE WHEN ar.status = 'late' THEN 1 ELSE 0 END) as late_count, ROUND((SUM(CASE WHEN ar.status = 'present' THEN 1 ELSE 0 END) / COUNT(ar.id)) * 100, 2) as percentage FROM students s INNER JOIN attendance_records ar ON s.id = ar.student_id INNER JOIN attendance_sessions asess ON ar.session_id = asess.id WHERE asess.subject_id = ? AND asess.teacher_id = ? AND asess.date BETWEEN ? AND ? AND asess.status = 'completed' GROUP BY s.id ORDER BY s.name", [$subjectId, $teacherId, $dateFrom, $dateTo]);
    
    // Handle Excel Export
    if (isset($_GET['export']) && $_GET['export'] === 'excel') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=teacher_report_' . date('Ymd') . '.csv');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Student ID', 'Name', 'Total Lectures', 'Present', 'Absent', 'Late', 'Percentage (%)', 'Status']);
        foreach ($reportData as $row) {
            fputcsv($output, [
                $row['student_id'],
                $row['name'],
                $row['total_lectures'],
                $row['present_count'],
                $row['absent_count'],
                $row['late_count'],
                $row['percentage'] . '%',
                ($row['percentage'] >= 75 ? 'Good' : 'Low Attendance')
            ]);
        }
        fclose($output);
        exit();
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid">
    <h1 class="h3 mb-4"><i class="bi bi-file-earmark-bar-graph"></i> My Reports</h1>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label>Subject</label>
                    <select class="form-select" name="subject_id" required>
                        <option value="">Select Subject</option>
                        <?php foreach ($mySubjects as $sub): ?>
                            <option value="<?= $sub['id'] ?>" <?= $subjectId == $sub['id'] ? 'selected' : '' ?>><?= htmlspecialchars($sub['subject_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label>From</label>
                    <input type="date" class="form-control" name="date_from" value="<?= $dateFrom ?>">
                </div>
                <div class="col-md-3">
                    <label>To</label>
                    <input type="date" class="form-control" name="date_to" value="<?= $dateTo ?>">
                </div>
                <div class="col-md-2">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i> View</button>
                </div>
            </form>
        </div>
    </div>
    <?php if (!empty($reportData)): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Attendance Report</h5>
            <div>
                <a href="?<?= $_SERVER['QUERY_STRING'] ?>&export=excel" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel"></i> Export Excel</a>
                <button class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
            </div>
        </div>
        <div class="card-body">
            <table class="table datatable">
                <thead><tr><th>Student ID</th><th>Name</th><th>Total</th><th>Present</th><th>Absent</th><th>Late</th><th>Percentage</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($reportData as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['student_id']) ?></td>
                            <td><?= htmlspecialchars($row['name']) ?></td>
                            <td><?= $row['total_lectures'] ?></td>
                            <td><?= $row['present_count'] ?></td>
                            <td><?= $row['absent_count'] ?></td>
                            <td><?= $row['late_count'] ?></td>
                            <td><strong><?= number_format($row['percentage'], 2) ?>%</strong></td>
                            <td><?= $row['percentage'] >= 75 ? '<span class="badge bg-success">Good</span>' : '<span class="badge bg-danger">Low</span>' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
