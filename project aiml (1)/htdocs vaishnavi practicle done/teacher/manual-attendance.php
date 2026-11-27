<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
startSecureSession();
requireRole('teacher');
$pageTitle = 'Manual Attendance';
$user = getCurrentUser();
$teacherId = $user['teacher_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['attendance'])) {
    $sessionId = intval($_POST['session_id']);
    $attendance = $_POST['attendance'];
    
    foreach($attendance as $studentId => $status) {
        $sql = "INSERT INTO attendance_records (session_id, student_id, status, marked_by, created_at) VALUES (?, ?, ?, 'teacher', NOW()) ON DUPLICATE KEY UPDATE status = ?, marked_by = 'teacher'";
        executeQuery($sql, [$sessionId, $studentId, $status, $status]);
    }
    
    executeQuery("UPDATE attendance_sessions SET status = 'completed' WHERE id = ?", [$sessionId]);
    setFlashMessage('Attendance marked successfully!', 'success');
    redirect(SITE_URL . '/teacher/manual-attendance.php');
}

$mySubjects = fetchAll("SELECT * FROM subjects WHERE teacher_id = ?", [$teacherId]);
$students = [];
$sessionId = 0;

if (isset($_POST['load_students'])) {
    $classId = intval($_POST['class_id']);
    $subjectId = intval($_POST['subject_id']);
    $date = $_POST['date'];
    
    $sql = "INSERT INTO attendance_sessions (subject_id, class_id, teacher_id, date, start_time, end_time, status, created_at) VALUES (?, ?, ?, ?, '00:00:00', '23:59:59', 'active', NOW())";
    $sessionId = insertAndGetId($sql, [$subjectId, $classId, $teacherId, $date]);
    
    $students = fetchAll("SELECT * FROM students WHERE class_id = ? AND status = 'active' ORDER BY name", [$classId]);
}

include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid">
    <h1 class="h3 mb-4"><i class="bi bi-pencil-square"></i> Manual Attendance</h1>
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="POST">
                <div class="row g-3">
                    <div class="col-md-3"><label>Date *</label><input type="date" class="form-control" name="date" required value="<?= date('Y-m-d') ?>"></div>
                    <div class="col-md-4"><label>Subject *</label><select class="form-select" name="subject_id" id="subjectSelect" required><option value="">Select</option><?php foreach($mySubjects as $sub): ?><option value="<?= $sub['id'] ?>" data-class="<?= $sub['class_id'] ?>"><?= htmlspecialchars($sub['subject_name']) ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-3"><label>Class</label><input type="text" class="form-control" id="className" readonly></div>
                    <input type="hidden" name="class_id" id="classId">
                    <div class="col-md-2"><label>&nbsp;</label><button type="submit" name="load_students" class="btn btn-primary w-100">Load Students</button></div>
                </div>
            </form>
        </div>
    </div>
    <?php if (!empty($students)): ?>
    <div class="card border-0 shadow-sm mt-4">
        <div class="card-header bg-white"><h5 class="mb-0">Mark Attendance</h5></div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="session_id" value="<?= $sessionId ?>">
                <table class="table">
                    <thead><tr><th>Student ID</th><th>Name</th><th>Present</th><th>Absent</th><th>Late</th></tr></thead>
                    <tbody>
                        <?php foreach($students as $stu): ?>
                        <tr>
                            <td><?= htmlspecialchars($stu['student_id']) ?></td>
                            <td><?= htmlspecialchars($stu['name']) ?></td>
                            <td><input type="radio" name="attendance[<?= $stu['id'] ?>]" value="present" checked></td>
                            <td><input type="radio" name="attendance[<?= $stu['id'] ?>]" value="absent"></td>
                            <td><input type="radio" name="attendance[<?= $stu['id'] ?>]" value="late"></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <button type="submit" class="btn btn-success"><i class="bi bi-check-circle"></i> Submit Attendance</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>
<script>document.getElementById('subjectSelect').addEventListener('change',function(){var opt=this.options[this.selectedIndex];var classId=opt.dataset.class;document.getElementById('classId').value=classId;});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
