<?php
/**
 * Header Template
 */

$currentUser = getCurrentUser();
$role = $currentUser['role'] ?? 'guest';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Dashboard'; ?> - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --sidebar-width: 260px;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        
        .wrapper {
            display: flex;
            width: 100%;
            align-items: stretch;
        }
        
        #sidebar {
            min-width: var(--sidebar-width);
            max-width: var(--sidebar-width);
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: #fff;
            transition: all 0.3s;
            min-height: 100vh;
            box-shadow: 3px 0 10px rgba(0,0,0,0.1);
        }
        
        #sidebar.active {
            margin-left: calc(-1 * var(--sidebar-width));
        }
        
        #sidebar .sidebar-header {
            padding: 20px;
            background: rgba(0, 0, 0, 0.1);
        }
        
        #sidebar ul.components {
            padding: 20px 0;
        }
        
        #sidebar ul li a {
            padding: 12px 20px;
            font-size: 15px;
            display: block;
            color: #fff;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        #sidebar ul li a:hover,
        #sidebar ul li a.active {
            background: rgba(255, 255, 255, 0.1);
            border-left: 4px solid #fff;
        }
        
        #sidebar ul li a i {
            margin-right: 10px;
            width: 20px;
        }
        
        #content {
            width: 100%;
            padding: 0;
            min-height: 100vh;
            transition: all 0.3s;
        }
        
        .navbar {
            background: #fff;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 15px 30px;
        }
        
        .main-content {
            padding: 30px;
        }
        
        .card {
            border: none;
            margin-bottom: 30px;
        }
        
        .card-header {
            background: #fff;
            border-bottom: 2px solid #f0f0f0;
            padding: 15px 20px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .status-online {
            color: #28a745;
        }
        
        .status-offline {
            color: #dc3545;
        }
        
        @media (max-width: 768px) {
            #sidebar {
                margin-left: calc(-1 * var(--sidebar-width));
            }
            #sidebar.active {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <nav id="sidebar">
            <div class="sidebar-header">
                <h3><i class="bi bi-camera-video"></i> <?php echo SITE_NAME; ?></h3>
                <small><?php echo ucfirst($role); ?> Panel</small>
            </div>
            
            <ul class="list-unstyled components">
                <?php if ($role === 'admin'): ?>
                    <li><a href="<?php echo SITE_URL; ?>/admin/dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/admin/manage-students.php"><i class="bi bi-people"></i> Students</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/admin/manage-teachers.php"><i class="bi bi-person-badge"></i> Teachers</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/admin/manage-classes.php"><i class="bi bi-door-open"></i> Classes</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/admin/manage-subjects.php"><i class="bi bi-book"></i> Subjects</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/admin/manage-timetable.php"><i class="bi bi-calendar-week"></i> Timetable</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/admin/generate-timetable.php"><i class="bi bi-magic"></i> Auto Generate</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/admin/pi-devices.php"><i class="bi bi-cpu"></i> Pi Devices</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/admin/enroll-faces.php"><i class="bi bi-camera-fill"></i> Face Enrollment</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/admin/reports.php"><i class="bi bi-file-earmark-text"></i> Reports</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/admin/settings.php"><i class="bi bi-gear"></i> Settings</a></li>
                <?php elseif ($role === 'teacher'): ?>
                    <li><a href="<?php echo SITE_URL; ?>/teacher/dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/teacher/view-attendance.php"><i class="bi bi-list-check"></i> View Attendance</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/teacher/manual-attendance.php"><i class="bi bi-pencil-square"></i> Mark Attendance</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/teacher/reports.php"><i class="bi bi-file-earmark-bar-graph"></i> Reports</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/teacher/profile.php"><i class="bi bi-person"></i> Profile</a></li>
                <?php elseif ($role === 'student'): ?>
                    <li><a href="<?php echo SITE_URL; ?>/student/dashboard.php"><i class="bi bi-speedometer2"></i> My Dashboard</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/student/view-attendance.php"><i class="bi bi-list-check"></i> Attendance History</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/student/profile.php"><i class="bi bi-person"></i> My Profile</a></li>
                <?php endif; ?>
            </ul>
            
            <div class="px-3 py-3">
                <a href="<?php echo SITE_URL; ?>/logout.php" class="btn btn-light w-100">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </nav>
        
        <!-- Page Content -->
        <div id="content">
            <!-- Top Navbar -->
            <nav class="navbar navbar-expand-lg navbar-light">
                <button type="button" id="sidebarCollapse" class="btn btn-primary">
                    <i class="bi bi-list"></i>
                </button>
                
                <div class="ms-auto d-flex align-items-center">
                    <span class="me-3">
                        <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($currentUser['name']); ?>
                    </span>
                    <span class="badge bg-primary"><?php echo ucfirst($role); ?></span>
                </div>
            </nav>
            
            <!-- Main Content -->
            <div class="main-content">
                <?php displayFlashMessage(); ?>
