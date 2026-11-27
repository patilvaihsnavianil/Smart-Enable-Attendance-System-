<?php
/**
 * Admin - Manage Students
 * CRUD operations for students with bulk CSV import
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

startSecureSession();
requireRole('admin');

$pageTitle = 'Manage Students';
$message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $studentId = sanitizeInput($_POST['student_id']);
                $name = sanitizeInput($_POST['name']);
                $email = sanitizeInput($_POST['email']);
                $phone = sanitizeInput($_POST['phone']);
                $classId = intval($_POST['class_id']);
                
                $sql = "INSERT INTO students (student_id, name, email, phone, class_id, status) 
                        VALUES (?, ?, ?, ?, ?, 'active')";
                
                if (executeQuery($sql, [$studentId, $name, $email, $phone, $classId])) {
                    setFlashMessage('Student added successfully!', 'success');
                } else {
                    setFlashMessage('Failed to add student. Student ID or email may already exist.', 'danger');
                }
                redirect(SITE_URL . '/admin/manage-students.php');
                break;
                
            case 'edit':
                $id = intval($_POST['id']);
                $studentId = sanitizeInput($_POST['student_id']);
                $name = sanitizeInput($_POST['name']);
                $email = sanitizeInput($_POST['email']);
                $phone = sanitizeInput($_POST['phone']);
                $classId = intval($_POST['class_id']);
                $status = sanitizeInput($_POST['status']);
                
                $sql = "UPDATE students SET student_id = ?, name = ?, email = ?, phone = ?, 
                        class_id = ?, status = ? WHERE id = ?";
                
                if (executeQuery($sql, [$studentId, $name, $email, $phone, $classId, $status, $id])) {
                    setFlashMessage('Student updated successfully!', 'success');
                } else {
                    setFlashMessage('Failed to update student.', 'danger');
                }
                redirect(SITE_URL . '/admin/manage-students.php');
                break;
                
            case 'delete':
                $id = intval($_POST['id']);
                
                if (executeQuery("DELETE FROM students WHERE id = ?", [$id])) {
                    setFlashMessage('Student deleted successfully!', 'success');
                } else {
                    setFlashMessage('Failed to delete student.', 'danger');
                }
                redirect(SITE_URL . '/admin/manage-students.php');
                break;
        }
    }
}

// Handle CSV upload
if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === 0) {
    $file = $_FILES['csv_file']['tmp_name'];
    $handle = fopen($file, 'r');
    $header = fgetcsv($handle); // Skip header row
    
    $imported = 0;
    $errors = 0;
    
    while (($data = fgetcsv($handle)) !== false) {
        if (count($data) >= 5) {
            $sql = "INSERT INTO students (student_id, name, email, phone, class_id, status) 
                    VALUES (?, ?, ?, ?, ?, 'active')";
            
            if (executeQuery($sql, [$data[0], $data[1], $data[2], $data[3], $data[4]])) {
                $imported++;
            } else {
                $errors++;
            }
        }
    }
    fclose($handle);
    
    setFlashMessage("Imported $imported students. $errors errors.", 'success');
    redirect(SITE_URL . '/admin/manage-students.php');
}

// Get all students with class info
$students = fetchAll("
    SELECT s.*, c.class_name 
    FROM students s
    LEFT JOIN classes c ON s.class_id = c.id
    ORDER BY s.created_at DESC
");

// Get all classes for dropdown
$classes = fetchAll("SELECT * FROM classes WHERE status = 'active' ORDER BY class_name");

include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3"><i class="bi bi-people"></i> Manage Students</h1>
        <div>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#importModal">
                <i class="bi bi-upload"></i> Import CSV
            </button>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                <i class="bi bi-plus-circle"></i> Add Student
            </button>
        </div>
    </div>
    
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover datatable">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Class</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                        <tr>
                            <td><?php echo htmlspecialchars((string)$student['student_id']); ?></td>
                            <td><?php echo htmlspecialchars((string)$student['name']); ?></td>
                            <td><?php echo htmlspecialchars((string)$student['email']); ?></td>
                            <td><?php echo htmlspecialchars((string)$student['phone']); ?></td>
                            <td><?php echo htmlspecialchars((string)$student['class_name']); ?></td>
                            <td><?php echo getStatusBadge($student['status']); ?></td>
                            <td>
                                <button class="btn btn-sm btn-info" onclick="editStudent(<?php echo htmlspecialchars(json_encode($student)); ?>)">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this student?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $student['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Student Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="mb-3">
                        <label class="form-label">Student ID *</label>
                        <input type="text" class="form-control" name="student_id" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Name *</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Email *</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" class="form-control" name="phone">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Class *</label>
                        <select class="form-select" name="class_id" required>
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>">
                                    <?php echo htmlspecialchars($class['class_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Student Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Student ID *</label>
                        <input type="text" class="form-control" name="student_id" id="edit_student_id" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Name *</label>
                        <input type="text" class="form-control" name="name" id="edit_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Email *</label>
                        <input type="email" class="form-control" name="email" id="edit_email" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" class="form-control" name="phone" id="edit_phone">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Class *</label>
                        <select class="form-select" name="class_id" id="edit_class_id" required>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>">
                                    <?php echo htmlspecialchars($class['class_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Status *</label>
                        <select class="form-select" name="status" id="edit_status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="graduated">Graduated</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Import CSV Modal -->
<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Import Students from CSV</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <strong>CSV Format:</strong> student_id, name, email, phone, class_id<br>
                        <small>First row should be headers. Example:<br>
                        CS2024001,John Doe,john@student.edu,9876543210,1</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Select CSV File</label>
                        <input type="file" class="form-control" name="csv_file" accept=".csv" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Import</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editStudent(student) {
    document.getElementById('edit_id').value = student.id;
    document.getElementById('edit_student_id').value = student.student_id;
    document.getElementById('edit_name').value = student.name;
    document.getElementById('edit_email').value = student.email;
    document.getElementById('edit_phone').value = student.phone;
    document.getElementById('edit_class_id').value = student.class_id;
    document.getElementById('edit_status').value = student.status;
    
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
