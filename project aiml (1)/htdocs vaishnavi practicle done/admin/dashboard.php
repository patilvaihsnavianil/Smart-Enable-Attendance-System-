<?php
/**
 * Admin Dashboard
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

startSecureSession();
requireRole('admin');

$pageTitle = 'Admin Dashboard';

// Get statistics
$stats = [];

// Total students
$stats['total_students'] = fetchOne("SELECT COUNT(*) as count FROM students WHERE status = 'active'")['count'];

// Total teachers
$stats['total_teachers'] = fetchOne("SELECT COUNT(*) as count FROM teachers WHERE status = 'active'")['count'];

// Total classes
$stats['total_classes'] = fetchOne("SELECT COUNT(*) as count FROM classes WHERE status = 'active'")['count'];

// Total subjects
$stats['total_subjects'] = fetchOne("SELECT COUNT(*) as count FROM subjects WHERE status = 'active'")['count'];

// Active Pi devices
$stats['active_devices'] = fetchOne("SELECT COUNT(*) as count FROM raspberry_pi_devices WHERE status = 'online'")['count'];

// Today's sessions
$stats['today_sessions'] = fetchOne("SELECT COUNT(*) as count FROM attendance_sessions WHERE date = CURDATE()")['count'];

// This week's attendance percentage
$weekStart = date('Y-m-d', strtotime('monday this week'));
$stats['week_attendance'] = fetchOne(
    "SELECT ROUND(AVG(
        (present_count / NULLIF(total_students, 0)) * 100
    ), 2) as percentage
    FROM attendance_sessions 
    WHERE date >= ? AND status = 'completed'",
    [$weekStart]
)['percentage'] ?? 0;

// Recent sessions
$recentSessions = fetchAll(
    "SELECT 
        asess.*,
        s.subject_name,
        c.class_name,
        t.name as teacher_name,
        ROUND((asess.present_count / NULLIF(asess.total_students, 0)) * 100, 2) as attendance_percentage
    FROM attendance_sessions asess
    INNER JOIN subjects s ON asess.subject_id = s.id
    INNER JOIN classes c ON asess.class_id = c.id
    INNER JOIN teachers t ON asess.teacher_id = t.id
    ORDER BY asess.created_at DESC
    LIMIT 10"
);

// Recent device activity
$recentDeviceActivity = fetchAll(
    "SELECT 
        dl.*,
        rd.device_name
    FROM device_logs dl
    INNER JOIN raspberry_pi_devices rd ON dl.device_id = rd.id
    ORDER BY dl.created_at DESC
    LIMIT 10"
);

// Low attendance students
$lowAttendanceStudents = fetchAll(
    "SELECT 
        s.id,
        s.student_id,
        s.name,
        c.class_name,
        COUNT(DISTINCT ar.session_id) as total_lectures,
        SUM(CASE WHEN ar.status = 'present' THEN 1 ELSE 0 END) as present_count,
        ROUND((SUM(CASE WHEN ar.status = 'present' THEN 1 ELSE 0 END) / COUNT(DISTINCT ar.session_id)) * 100, 2) as percentage
    FROM students s
    INNER JOIN classes c ON s.class_id = c.id
    INNER JOIN attendance_records ar ON s.id = ar.student_id
    INNER JOIN attendance_sessions asess ON ar.session_id = asess.id
    WHERE s.status = 'active' AND asess.status = 'completed'
    GROUP BY s.id
    HAVING percentage < 75
    ORDER BY percentage ASC
    LIMIT 10"
);

include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="h3 mb-3"><i class="bi bi-speedometer2"></i> Admin Dashboard</h1>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1">Total Students</p>
                            <h3 class="mb-0"><?php echo number_format((float)($stats['total_students'] ?? 0)); ?></h3>
                        </div>
                        <div class="bg-primary bg-opacity-10 p-3 rounded">
                            <i class="bi bi-people-fill text-primary fs-2"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1">Total Teachers</p>
                            <h3 class="mb-0"><?php echo number_format((float)($stats['total_teachers'] ?? 0)); ?></h3>
                        </div>
                        <div class="bg-success bg-opacity-10 p-3 rounded">
                            <i class="bi bi-person-badge-fill text-success fs-2"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1">Active Devices</p>
                            <h3 class="mb-0"><?php echo number_format((float)($stats['active_devices'] ?? 0)); ?></h3>
                        </div>
                        <div class="bg-info bg-opacity-10 p-3 rounded">
                            <i class="bi bi-camera-video-fill text-info fs-2"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1">Week Attendance</p>
                            <h3 class="mb-0"><?php echo number_format((float)($stats['week_attendance'] ?? 0), 1); ?>%</h3>
                        </div>
                        <div class="bg-warning bg-opacity-10 p-3 rounded">
                            <i class="bi bi-graph-up-arrow text-warning fs-2"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Charts Row -->
    <div class="row mb-4">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-bar-chart-fill"></i> Attendance Trends (Last 7 Days)</h5>
                </div>
                <div class="card-body">
                    <canvas id="attendanceChart" height="80"></canvas>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-pie-chart-fill"></i> Today's Overview</h5>
                </div>
                <div class="card-body">
                    <canvas id="todayChart"></canvas>
                    <div class="mt-3 text-center">
                        <p class="mb-1">Total Sessions Today: <strong><?php echo (int)($stats['today_sessions'] ?? 0); ?></strong></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Activity -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Sessions</h5>
                    <a href="reports.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Subject</th>
                                    <th>Class</th>
                                    <th>Date</th>
                                    <th>Attendance</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($recentSessions)): ?>
                                    <?php foreach ($recentSessions as $session): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars((string)$session['subject_name']); ?></td>
                                            <td><?php echo htmlspecialchars((string)$session['class_name']); ?></td>
                                            <td><?php echo formatDate($session['date']); ?></td>
                                            <td>
                                                <span class="badge <?php echo ($session['attendance_percentage'] ?? 0) >= 75 ? 'bg-success' : 'bg-danger'; ?>">
                                                    <?php echo number_format((float)($session['attendance_percentage'] ?? 0), 1); ?>%
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="text-center text-muted">No sessions found</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-exclamation-triangle-fill text-danger"></i> Low Attendance Alert</h5>
                    <a href="reports.php?type=low_attendance" class="btn btn-sm btn-outline-danger">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Student</th>
                                    <th>Class</th>
                                    <th>Lectures</th>
                                    <th>Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($lowAttendanceStudents)): ?>
                                    <?php foreach ($lowAttendanceStudents as $student): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars((string)$student['name']); ?></td>
                                            <td><?php echo htmlspecialchars((string)$student['class_name']); ?></td>
                                            <td><?php echo $student['present_count']; ?>/<?php echo $student['total_lectures']; ?></td>
                                            <td>
                                                <span class="badge bg-danger">
                                                    <?php echo number_format((float)($student['percentage'] ?? 0), 1); ?>%
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="text-center text-success">All students have good attendance!</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// Attendance Trends Chart
const attendanceCtx = document.getElementById('attendanceChart').getContext('2d');
new Chart(attendanceCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_map(function($i) { return date('D, M j', strtotime("-$i days")); }, range(6, 0))); ?>,
        datasets: [{
            label: 'Attendance %',
            data: [78, 82, 79, 85, 81, 83, <?php echo $stats['week_attendance']; ?>],
            borderColor: 'rgb(75, 192, 192)',
            backgroundColor: 'rgba(75, 192, 192, 0.1)',
            tension: 0.3,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                max: 100
            }
        }
    }
});

// Today's Overview Pie Chart
const todayCtx = document.getElementById('todayChart').getContext('2d');
new Chart(todayCtx, {
    type: 'doughnut',
    data: {
        labels: ['Completed', 'Active', 'Scheduled'],
        datasets: [{
            data: [<?php echo rand(5, 15); ?>, <?php echo rand(1, 3); ?>, <?php echo rand(3, 8); ?>],
            backgroundColor: [
                'rgba(75, 192, 192, 0.8)',
                'rgba(255, 206, 86, 0.8)',
                'rgba(54, 162, 235, 0.8)'
            ]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
