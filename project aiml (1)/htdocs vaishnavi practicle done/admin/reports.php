<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
startSecureSession();
requireRole('admin');
$pageTitle = 'Reports';

$reportType = $_GET['type'] ?? 'overview';
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');

$reportData = [];

switch ($reportType) {
    case 'overview':
        $reportData = fetchAll("SELECT c.class_name, COUNT(DISTINCT s.id) as total_students, COUNT(DISTINCT asess.id) as total_sessions, ROUND(AVG((asess.present_count / NULLIF(asess.total_students, 0)) * 100), 2) as avg_attendance FROM classes c LEFT JOIN students s ON c.id = s.class_id AND s.status = 'active' LEFT JOIN attendance_sessions asess ON c.id = asess.class_id AND asess.status = 'completed' AND asess.date BETWEEN ? AND ? GROUP BY c.id", [$dateFrom, $dateTo]);
        break;
    case 'low_attendance':
        $threshold = intval($_GET['threshold'] ?? 75);
        $subjectId = intval($_GET['subject_id'] ?? 0);
        $where = "WHERE asess.status = 'completed' AND asess.date BETWEEN ? AND ?";
        $params = [$dateFrom, $dateTo];
        if($subjectId) { $where .= " AND asess.subject_id=?"; $params[] = $subjectId; }

        $reportData = fetchAll("SELECT s.student_id, s.name, c.class_name, 
                               COUNT(ar.id) as total_sessions, 
                               SUM(CASE WHEN ar.status = 'present' THEN 1 ELSE 0 END) as attended,
                               ROUND((SUM(CASE WHEN ar.status = 'present' THEN 1 ELSE 0 END) / COUNT(ar.id)) * 100, 2) as percentage
                               FROM students s 
                               INNER JOIN classes c ON s.class_id = c.id 
                               INNER JOIN attendance_records ar ON s.id = ar.student_id 
                               INNER JOIN attendance_sessions asess ON ar.session_id = asess.id 
                               $where
                               GROUP BY s.id 
                               HAVING percentage < $threshold 
                               ORDER BY percentage ASC", $params);
        break;
    case 'subject_wise':
        $reportData = fetchAll("SELECT sub.subject_name, sub.subject_code, c.class_name, t.name as teacher_name, 
                               COUNT(DISTINCT asess.id) as total_sessions, 
                               ROUND(AVG((asess.present_count / NULLIF(asess.total_students, 0)) * 100), 2) as avg_attendance,
                               (SELECT COUNT(DISTINCT s_inner.id) FROM students s_inner 
                                JOIN attendance_records ar_inner ON s_inner.id = ar_inner.student_id
                                JOIN attendance_sessions asess_inner ON ar_inner.session_id = asess_inner.id
                                WHERE asess_inner.subject_id = sub.id AND asess_inner.status='completed'
                                GROUP BY s_inner.id HAVING (SUM(ar_inner.status='present')/COUNT(ar_inner.id)*100) < 75 LIMIT 1) as defaulters_count
                               FROM subjects sub 
                               INNER JOIN classes c ON sub.class_id = c.id 
                               INNER JOIN teachers t ON sub.teacher_id = t.id 
                               LEFT JOIN attendance_sessions asess ON sub.id = asess.subject_id AND asess.status = 'completed' AND asess.date BETWEEN ? AND ? 
                               GROUP BY sub.id", [$dateFrom, $dateTo]);
        break;
    case 'detailed_student':
        $reportData = fetchAll("SELECT s.student_id, s.name, c.class_name, sub.subject_name, COUNT(DISTINCT asess.id) as total_sessions, SUM(CASE WHEN ar.status = 'present' THEN 1 ELSE 0 END) as attended_sessions, ROUND(IFNULL(SUM(CASE WHEN ar.status = 'present' THEN 1 ELSE 0 END) / NULLIF(COUNT(DISTINCT asess.id), 0) * 100, 0), 2) as percentage FROM students s INNER JOIN classes c ON s.class_id = c.id INNER JOIN subjects sub ON sub.class_id = c.id LEFT JOIN attendance_sessions asess ON asess.subject_id = sub.id AND asess.status = 'completed' AND asess.date BETWEEN ? AND ? LEFT JOIN attendance_records ar ON ar.session_id = asess.id AND ar.student_id = s.id WHERE s.status = 'active' GROUP BY s.id, sub.id ORDER BY s.name ASC, sub.subject_name ASC", [$dateFrom, $dateTo]);
        break;
    case 'student_matrix':
        $classId = intval($_GET['class_id'] ?? 0);
        $studentId = intval($_GET['student_id'] ?? 0);
        $where = "WHERE s.status='active'";
        $params = [$dateFrom, $dateTo];
        if($classId) { $where .= " AND s.class_id=?"; $params[] = $classId; }
        if($studentId) { $where .= " AND s.id=?"; $params[] = $studentId; }

        $reportData = fetchAll("SELECT s.id as sid, s.student_id, s.name, sub.id as subid, sub.subject_name, 
                               COUNT(DISTINCT asess.id) as total_held, 
                               SUM(CASE WHEN ar.status = 'present' THEN 1 ELSE 0 END) as total_attended
                               FROM students s
                               INNER JOIN subjects sub ON sub.class_id = s.class_id
                               LEFT JOIN attendance_sessions asess ON asess.subject_id = sub.id AND asess.status = 'completed' AND asess.date BETWEEN ? AND ?
                               LEFT JOIN attendance_records ar ON ar.session_id = asess.id AND ar.student_id = s.id
                               $where
                               GROUP BY s.id, sub.id ORDER BY s.name, sub.subject_name", $params);
        break;
}

$classesList = fetchAll("SELECT * FROM classes WHERE status='active' ORDER BY class_name");
$studentsList = fetchAll("SELECT id, name, student_id FROM students WHERE status='active' ORDER BY name");
$subjectsList = fetchAll("SELECT * FROM subjects WHERE status='active' ORDER BY subject_name");


if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=attendance_report_' . $reportType . '_' . date('Ymd') . '.csv');
    $output = fopen('php://output', 'w');

    // Column Headers
    if ($reportType == 'overview') {
        fputcsv($output, ['Class', 'Total Students', 'Total Sessions', 'Avg Attendance (%)']);
    } elseif ($reportType == 'low_attendance') {
        fputcsv($output, ['Student ID', 'Name', 'Class', 'Total Sessions', 'Attended', 'Percentage (%)']);
    } elseif ($reportType == 'subject_wise') {
        fputcsv($output, ['Subject', 'Code', 'Class', 'Teacher', 'Total Sessions', 'Avg Attendance (%)', 'Defaulters count']);
    } elseif ($reportType == 'detailed_student') {
        fputcsv($output, ['Student ID', 'Name', 'Class', 'Subject', 'Total Sessions', 'Attended', 'Percentage (%)']);
    } elseif ($reportType == 'student_matrix') {
        // Build matrix for CSV
        $subjects = array_unique(array_column($reportData, 'subject_name'));
        
        // Revised Header: ID, Name, [Sub1, Sub1 %], [Sub2, Sub2 %] ..., Overall %
        $header = ['Student ID', 'Student Name'];
        foreach($subjects as $sub) {
            $header[] = $sub . ' (Ratio)';
            $header[] = $sub . ' (%)';
        }
        $header[] = 'Overall Attendance (%)';
        fputcsv($output, $header);
        
        $pivoted = [];
        foreach($reportData as $r) {
            $sid = $r['sid'];
            if(!isset($pivoted[$sid])) {
                $pivoted[$sid] = [
                    'info' => [$r['student_id'], $r['name']],
                    'subs' => [],
                    'attended' => 0,
                    'held' => 0
                ];
            }
            $pivoted[$sid]['subs'][$r['subject_name']] = [
                'ratio' => $r['total_attended'] . '/' . $r['total_held'],
                'perc'  => ($r['total_held'] > 0 ? round(($r['total_attended']/$r['total_held'])*100, 1) : 0) . '%'
            ];
            $pivoted[$sid]['attended'] += $r['total_attended'];
            $pivoted[$sid]['held'] += $r['total_held'];
        }

        foreach($pivoted as $sid => $data) {
            $row = $data['info'];
            foreach($subjects as $sub) {
                $sData = $data['subs'][$sub] ?? ['ratio' => '0/0', 'perc' => '0%'];
                $row[] = $sData['ratio'];
                $row[] = $sData['perc'];
            }
            $overall = $data['held'] > 0 ? round(($data['attended']/$data['held'])*100, 2) : 0;
            $row[] = $overall . '%';
            fputcsv($output, $row);
        }
        fclose($output); exit();
    }

    foreach ($reportData as $row) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit();
}

include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid">
    <h1 class="h3 mb-4"><i class="bi bi-file-earmark-text"></i> Reports</h1>
    
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label>Report Type</label>
                    <select class="form-select" name="type" onchange="this.form.submit()">
                        <option value="overview" <?= $reportType == 'overview' ? 'selected' : '' ?>>Overview</option>
                        <option value="low_attendance" <?= $reportType == 'low_attendance' ? 'selected' : '' ?>>Low Attendance</option>
                        <option value="subject_wise" <?= $reportType == 'subject_wise' ? 'selected' : '' ?>>Subject-Wise</option>
                        <option value="detailed_student" <?= $reportType == 'detailed_student' ? 'selected' : '' ?>>Detailed Student (List)</option>
                        <option value="student_matrix" <?= $reportType == 'student_matrix' ? 'selected' : '' ?>>Attendance Matrix (Academic)</option>
                    </select>
                </div>
                <?php if(in_array($reportType, ['student_matrix', 'low_attendance'])): ?>
                <div class="col-md-2">
                    <label>Class</label>
                    <select class="form-select" name="class_id" onchange="this.form.submit()">
                        <option value="">All Classes</option>
                        <?php foreach($classesList as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= ($_GET['class_id']??0)==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['class_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label>Subject</label>
                    <select class="form-select" name="subject_id" onchange="this.form.submit()">
                        <option value="">All Subjects</option>
                        <?php foreach($subjectsList as $sub): ?>
                        <option value="<?= $sub['id'] ?>" <?= ($_GET['subject_id']??0)==$sub['id']?'selected':'' ?>><?= htmlspecialchars($sub['subject_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <?php if($reportType == 'low_attendance'): ?>
                <div class="col-md-1">
                    <label>Min %</label>
                    <input type="number" class="form-control" name="threshold" value="<?= $_GET['threshold'] ?? 75 ?>">
                </div>
                <?php endif; ?>
                <div class="col-md-2">
                    <label>From Date</label>
                    <input type="date" class="form-control" name="date_from" value="<?= $dateFrom ?>">
                </div>
                <div class="col-md-2">
                    <label>To Date</label>
                    <input type="date" class="form-control" name="date_to" value="<?= $dateTo ?>">
                </div>
                <div class="col-md-1">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i></button>
                </div>
            </form>
        </div>
    </div>
    
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><?= ucwords(str_replace('_', ' ', $reportType)) ?> Report</h5>
            <div>
                <a href="?type=<?= $reportType ?>&date_from=<?= $dateFrom ?>&date_to=<?= $dateTo ?>&export=excel" class="btn btn-sm btn-success me-2">
                    <i class="bi bi-file-earmark-excel"></i> Export to Excel
                </a>
                <button class="btn btn-sm btn-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
            </div>
        </div>
        <div class="card-body">
            <?php if (!empty($reportData)): ?>
                <?php if ($reportType == 'student_matrix'): 
                    // Pivot for Display
                    $subjects = array_unique(array_column($reportData, 'subject_name'));
                    $pivoted = [];
                    foreach($reportData as $r) {
                        $pivoted[$r['sid']]['id'] = $r['student_id'];
                        $pivoted[$r['sid']]['name'] = $r['name'];
                        $pivoted[$r['sid']]['subs'][$r['subject_name']] = [ 'at' => $r['total_attended'], 'held' => $r['total_held'] ];
                        $pivoted[$r['sid']]['total_at'] = ($pivoted[$r['sid']]['total_at']??0) + $r['total_attended'];
                        $pivoted[$r['sid']]['total_held'] = ($pivoted[$r['sid']]['total_held']??0) + $r['total_held'];
                    }
                ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Student</th>
                                <?php foreach($subjects as $sub): ?>
                                    <th class="text-center small"><?= htmlspecialchars($sub) ?></th>
                                <?php endforeach; ?>
                                <th class="text-center">Overall</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($pivoted as $sid => $data): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold"><?= htmlspecialchars($data['name']) ?></div>
                                    <div class="text-muted small"><?= $data['id'] ?></div>
                                </td>
                                <?php foreach($subjects as $sub): 
                                    $stats = $data['subs'][$sub] ?? ['at'=>0, 'held'=>0];
                                    $perc = $stats['held'] > 0 ? round(($stats['at']/$stats['held'])*100, 1) : 0;
                                    $color = $perc < 75 ? 'text-danger' : 'text-success';
                                ?>
                                    <td class="text-center">
                                        <div class="small fw-semibold"><?= $stats['at'] ?>/<?= $stats['held'] ?></div>
                                        <div class="<?= $color ?>" style="font-size:0.7rem;"><?= $perc ?>%</div>
                                    </td>
                                <?php endforeach; ?>
                                <td class="text-center">
                                    <?php 
                                        $overall = $data['total_held'] > 0 ? round(($data['total_at']/$data['total_held'])*100, 1) : 0;
                                        $oColor = $overall < 75 ? 'danger' : 'success';
                                    ?>
                                    <div class="badge bg-<?= $oColor ?> fs-6"><?= $overall ?>%</div>
                                    <div class="text-muted small"><?= $data['total_at'] ?>/<?= $data['total_held'] ?></div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <table class="table datatable">
                    <thead>
                        <?php if ($reportType == 'overview'): ?>
                            <tr><th>Class</th><th>Students</th><th>Sessions</th><th>Avg Attendance</th></tr>
                        <?php elseif ($reportType == 'low_attendance'): ?>
                            <tr><th>Student ID</th><th>Name</th><th>Class</th><th>Total Sessions</th><th>Attended</th><th>Percentage</th></tr>
                        <?php elseif ($reportType == 'subject_wise'): ?>
                            <tr><th>Subject</th><th>Code</th><th>Class</th><th>Teacher</th><th>Total Sessions</th><th>Avg Attendance</th><th>Critical (Defaulters)</th></tr>
                        <?php elseif ($reportType == 'detailed_student'): ?>
                            <tr><th>Student ID</th><th>Name</th><th>Class</th><th>Subject</th><th>Total Sessions</th><th>Sessions Attended</th><th>Percentage</th></tr>
                        <?php endif; ?>
                    </thead>
                    <tbody>
                        <?php foreach ($reportData as $row): ?>
                            <tr>
                                <?php foreach ($row as $key => $value): ?>
                                    <?php 
                                        $displayValue = htmlspecialchars($value ?? 'N/A'); 
                                        if (in_array((string)$key, ['percentage', 'avg_attendance']) && $value !== null) {
                                            $displayValue .= '%';
                                            if (floatval($value) < 75) {
                                                $displayValue = "<span class='text-danger fw-bold'>$displayValue <i class='bi bi-exclamation-triangle-fill'></i></span>";
                                            } else {
                                                $displayValue = "<span class='text-success fw-bold'>$displayValue</span>";
                                            }
                                        }
                                        if ($key === 'defaulters_count' && intval($value) > 0) {
                                            $displayValue = "<span class='badge bg-warning text-dark'>$value students needs focus</span>";
                                        }
                                    ?>
                                    <td><?= $displayValue ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            <?php else: ?>
                <p class="text-muted">No data available for the selected criteria.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
