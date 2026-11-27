<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
startSecureSession();
requireRole('admin');
$pageTitle = 'Manage Timetable';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $conflict = checkTimetableConflict($_POST['class_id'], $_POST['teacher_id'], $_POST['day_of_week'], $_POST['start_time'], $_POST['end_time']);
        if (!$conflict['conflict']) {
            $sql = "INSERT INTO timetable (class_id, subject_id, teacher_id, day_of_week, start_time, end_time, room_number, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'active')";
            executeQuery($sql, [$_POST['class_id'], $_POST['subject_id'], $_POST['teacher_id'], $_POST['day_of_week'], $_POST['start_time'], $_POST['end_time'], $_POST['room_number']]);
            setFlashMessage('Timetable entry added!', 'success');
        } else {
            setFlashMessage('Conflict: ' . $conflict['message'], 'danger');
        }
        redirect(SITE_URL . '/admin/manage-timetable.php');
    } elseif ($_POST['action'] === 'delete') {
        executeQuery("DELETE FROM timetable WHERE id = ?", [$_POST['id']]);
        setFlashMessage('Entry deleted!', 'success');
        redirect(SITE_URL . '/admin/manage-timetable.php');
    }
}

$timetable = fetchAll("SELECT tt.*, s.subject_name, c.class_name, t.name as teacher_name FROM timetable tt INNER JOIN subjects s ON tt.subject_id = s.id INNER JOIN classes c ON tt.class_id = c.id INNER JOIN teachers t ON tt.teacher_id = t.id ORDER BY tt.day_of_week, tt.start_time");
$classes = fetchAll("SELECT * FROM classes WHERE status='active'");
$subjects = fetchAll("SELECT s.*, c.class_name FROM subjects s INNER JOIN classes c ON s.class_id = c.id WHERE s.status='active'");
$teachers = fetchAll("SELECT * FROM teachers WHERE status='active'");

include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between mb-4">
        <h1 class="h3"><i class="bi bi-calendar-week"></i> Manage Timetable</h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-circle"></i> Add Entry</button>
    </div>
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <table class="table datatable">
                <thead><tr><th>Class</th><th>Day</th><th>Time</th><th>Subject</th><th>Teacher</th><th>Room</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach($timetable as $tt): ?>
                    <tr>
                        <td><?= htmlspecialchars($tt['class_name']) ?></td>
                        <td><?= $tt['day_of_week'] ?></td>
                        <td><?= date('h:i A', strtotime($tt['start_time'])) ?> - <?= date('h:i A', strtotime($tt['end_time'])) ?></td>
                        <td><?= htmlspecialchars($tt['subject_name']) ?></td>
                        <td><?= htmlspecialchars($tt['teacher_name']) ?></td>
                        <td><?= htmlspecialchars($tt['room_number']) ?></td>
                        <td><form method="POST" style="display:inline;"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $tt['id'] ?>"><button class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button></form></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="modal fade" id="addModal"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header"><h5>Add Timetable Entry</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><form method="POST"><div class="modal-body"><input type="hidden" name="action" value="add"><div class="row g-3"><div class="col-md-6"><label>Class *</label><select class="form-select" name="class_id" required><?php foreach($classes as $c): ?><option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['class_name']) ?></option><?php endforeach; ?></select></div><div class="col-md-6"><label>Subject *</label><select class="form-select" name="subject_id" required><?php foreach($subjects as $s): ?><option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['subject_name']) ?> (<?= htmlspecialchars($s['class_name']) ?>)</option><?php endforeach; ?></select></div><div class="col-md-6"><label>Teacher *</label><select class="form-select" name="teacher_id" required><?php foreach($teachers as $t): ?><option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['name']) ?></option><?php endforeach; ?></select></div><div class="col-md-6"><label>Day *</label><select class="form-select" name="day_of_week" required><option value="Monday">Monday</option><option value="Tuesday">Tuesday</option><option value="Wednesday">Wednesday</option><option value="Thursday">Thursday</option><option value="Friday">Friday</option><option value="Saturday">Saturday</option></select></div><div class="col-md-4"><label>Start Time *</label><input type="time" class="form-control" name="start_time" required></div><div class="col-md-4"><label>End Time *</label><input type="time" class="form-control" name="end_time" required></div><div class="col-md-4"><label>Room</label><input class="form-control" name="room_number" placeholder="R101"></div></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Add</button></div></form></div></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
