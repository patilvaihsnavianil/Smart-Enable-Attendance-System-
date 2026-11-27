<?php
/**
 * Auto-Generate Timetable
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
startSecureSession();
requireRole('admin');
$pageTitle = 'Auto Generate Timetable';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $classId = intval($_POST['class_id']);
    $days = intval($_POST['days'] ?? 5);
    $startTime = $_POST['start_time'];
    $endTime = $_POST['end_time'];
    $lectureDuration = intval($_POST['lecture_duration']);
    $breakDuration = intval($_POST['break_duration']);
    $roomNumber = $_POST['room_number'] ?? '';
    
    // Get subjects for this class
    $subjects = fetchAll("SELECT s.*, t.id as teacher_id FROM subjects s INNER JOIN teachers t ON s.teacher_id = t.id WHERE s.class_id = ? AND s.status = 'active'", [$classId]);
    
    if (empty($subjects)) {
        setFlashMessage('No subjects found for this class', 'danger');
        redirect(SITE_URL . '/admin/generate-timetable.php');
    }
    
    $daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    $daysToUse = array_slice($daysOfWeek, 0, $days);
    
    $generated = 0;
    $errors = 0;
    
    foreach ($daysToUse as $day) {
        $currentTime = $startTime;
        
        foreach ($subjects as $index => $subject) {
            $start = date('H:i:s', strtotime($currentTime));
            $end = date('H:i:s', strtotime($currentTime . " + $lectureDuration minutes"));
            
            if (strtotime($end) > strtotime($endTime)) break;
            
            $conflict = checkTimetableConflict($classId, $subject['teacher_id'], $day, $start, $end);
            
            if (!$conflict['conflict']) {
                $sql = "INSERT INTO timetable (class_id, subject_id, teacher_id, day_of_week, start_time, end_time, room_number, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'active')";
                if (executeQuery($sql, [$classId, $subject['id'], $subject['teacher_id'], $day, $start, $end, $roomNumber])) {
                    $generated++;
                }
            } else {
                $errors++;
            }
            
            $currentTime = date('H:i:s', strtotime($end . " + $breakDuration minutes"));
        }
    }
    
    setFlashMessage("Generated $generated timetable entries. $errors conflicts skipped.", 'success');
    redirect(SITE_URL . '/admin/manage-timetable.php');
}

$classes = fetchAll("SELECT * FROM classes WHERE status = 'active'");
include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid">
    <h1 class="h3 mb-4"><i class="bi bi-magic"></i> Auto Generate Timetable</h1>
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="POST">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Select Class *</label>
                        <select class="form-select" name="class_id" required>
                            <option value="">-- Select Class --</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?= $class['id'] ?>"><?= htmlspecialchars($class['class_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Number of Days *</label>
                        <select class="form-select" name="days" required>
                            <option value="5">5 Days (Mon-Fri)</option>
                            <option value="6">6 Days (Mon-Sat)</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Start Time *</label>
                        <input type="time" class="form-control" name="start_time" value="09:00" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">End Time *</label>
                        <input type="time" class="form-control" name="end_time" value="16:00" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Lecture (min) *</label>
                        <input type="number" class="form-control" name="lecture_duration" value="60" min="30" max="120" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Break (min) *</label>
                        <input type="number" class="form-control" name="break_duration" value="15" min="5" max="60" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Room *</label>
                        <input type="text" class="form-control" name="room_number" value="R101" placeholder="e.g. R101" required>
                    </div>
                    <div class="col-12">
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> <strong>Note:</strong> The system will automatically distribute subjects across the week and check for conflicts.
                        </div>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-magic"></i> Generate Timetable</button>
                        <a href="manage-timetable.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
