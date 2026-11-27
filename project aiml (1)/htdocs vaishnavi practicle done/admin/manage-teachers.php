<?php
/**
 * Admin - Manage Teachers
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

startSecureSession();
requireRole('admin');

$pageTitle = 'Manage Teachers';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'add':
            $username = sanitizeInput($_POST['username']);
            $name = sanitizeInput($_POST['name']);
            $email = sanitizeInput($_POST['email']);
            $phone = sanitizeInput($_POST['phone']);
            $password = $_POST['password'];
            
            beginTransaction();
            try {
                // Create user account
                $userSql = "INSERT INTO users (username, password_hash, role, name, email, phone, status) 
                            VALUES (?, ?, 'teacher', ?, ?, ?, 'active')";
                $userId = insertAndGetId($userSql, [$username, hashPassword($password), $name, $email, $phone]);
                
                // Create teacher record
                $teacherSql = "INSERT INTO teachers (user_id, name, email, phone, status) 
                               VALUES (?, ?, ?, ?, 'active')";
                executeQuery($teacherSql, [$userId, $name, $email, $phone]);
                
                commitTransaction();
                setFlashMessage('Teacher added successfully!', 'success');
            } catch (Exception $e) {
                rollbackTransaction();
                setFlashMessage('Failed to add teacher.', 'danger');
            }
            redirect(SITE_URL . '/admin/manage-teachers.php');
            break;
            
        case 'edit':
            $id = intval($_POST['id']);
            $name = sanitizeInput($_POST['name']);
            $email = sanitizeInput($_POST['email']);
            $phone = sanitizeInput($_POST['phone']);
            $status = sanitizeInput($_POST['status']);
            
            $sql = "UPDATE teachers SET name = ?, email = ?, phone = ?, status = ? WHERE id = ?";
            
            if (executeQuery($sql, [$name, $email, $phone, $status, $id])) {
                setFlashMessage('Teacher updated successfully!', 'success');
            } else {
                setFlashMessage('Failed to update teacher.', 'danger');
            }
            redirect(SITE_URL . '/admin/manage-teachers.php');
            break;
            
        case 'delete':
            $id = intval($_POST['id']);
            
            if (executeQuery("DELETE FROM teachers WHERE id = ?", [$id])) {
                setFlashMessage('Teacher deleted successfully!', 'success');
            } else {
                setFlashMessage('Failed to delete teacher.', 'danger');
            }
            redirect(SITE_URL . '/admin/manage-teachers.php');
            break;
    }
}

// Get all teachers with subject count
$teachers = fetchAll("
    SELECT 
        t.*,
        u.username,
        COUNT(DISTINCT s.id) as subject_count
    FROM teachers t
    INNER JOIN users u ON t.user_id = u.id
    LEFT JOIN subjects s ON t.id = s.teacher_id
    GROUP BY t.id
    ORDER BY t.created_at DESC
");

include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3"><i class="bi bi-person-badge"></i> Manage Teachers</h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="bi bi-plus-circle"></i> Add Teacher
        </button>
    </div>
    
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover datatable">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Subjects</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($teachers as $teacher): ?>
                        <tr>
                            <td><?php echo htmlspecialchars((string)$teacher['name']); ?></td>
                            <td><?php echo htmlspecialchars((string)$teacher['username']); ?></td>
                            <td><?php echo htmlspecialchars((string)$teacher['email']); ?></td>
                            <td><?php echo htmlspecialchars((string)$teacher['phone']); ?></td>
                            <td><span class="badge bg-primary"><?php echo $teacher['subject_count']; ?></span></td>
                            <td><?php echo getStatusBadge($teacher['status']); ?></td>
                            <td>
                                <button class="btn btn-sm btn-info" onclick="editTeacher(<?php echo htmlspecialchars(json_encode($teacher)); ?>)">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this teacher?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $teacher['id']; ?>">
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

<!-- Add Teacher Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Teacher</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="mb-3">
                        <label class="form-label">Username *</label>
                        <input type="text" class="form-control" name="username" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Password *</label>
                        <input type="password" class="form-control" name="password" required minlength="8">
                        <small class="text-muted">Minimum 8 characters</small>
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
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Teacher</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Teacher Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Teacher</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    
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
                        <label class="form-label">Status *</label>
                        <select class="form-select" name="status" id="edit_status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Teacher</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editTeacher(teacher) {
    document.getElementById('edit_id').value = teacher.id;
    document.getElementById('edit_name').value = teacher.name;
    document.getElementById('edit_email').value = teacher.email;
    document.getElementById('edit_phone').value = teacher.phone;
    document.getElementById('edit_status').value = teacher.status;
    
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
