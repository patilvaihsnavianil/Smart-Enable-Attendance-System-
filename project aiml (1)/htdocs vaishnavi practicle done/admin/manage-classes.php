<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

startSecureSession();
requireRole('admin');
$pageTitle = 'Manage Classes';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'add':
            $sql = "INSERT INTO classes (class_name, semester, department, year, status) VALUES (?, ?, ?, ?, 'active')";
            executeQuery($sql, [$_POST['class_name'], $_POST['semester'], $_POST['department'], $_POST['year']]);
            setFlashMessage('Class added successfully!', 'success');
            redirect(SITE_URL . '/admin/manage-classes.php');
            break;
        case 'edit':
            $sql = "UPDATE classes SET class_name=?, semester=?, department=?, year=?, status=? WHERE id=?";
            executeQuery($sql, [$_POST['class_name'], $_POST['semester'], $_POST['department'], $_POST['year'], $_POST['status'], $_POST['id']]);
            setFlashMessage('Class updated successfully!', 'success');
            redirect(SITE_URL . '/admin/manage-classes.php');
            break;
        case 'delete':
            executeQuery("DELETE FROM classes WHERE id=?", [$_POST['id']]);
            setFlashMessage('Class deleted successfully!', 'success');
            redirect(SITE_URL . '/admin/manage-classes.php');
            break;
    }
}

$classes = fetchAll("SELECT * FROM classes ORDER BY created_at DESC");
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3"><i class="bi bi-door-open"></i> Manage Classes</h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="bi bi-plus-circle"></i> Add Class
        </button>
    </div>
    
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <table class="table table-hover datatable">
                <thead>
                    <tr>
                        <th>Class Name</th>
                        <th>Semester</th>
                        <th>Department</th>
                        <th>Year</th>
                        <th>Students</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($classes as $class): ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string)$class['class_name']); ?></td>
                        <td><?php echo htmlspecialchars((string)$class['semester']); ?></td>
                        <td><?php echo htmlspecialchars((string)$class['department']); ?></td>
                        <td><?php echo (string)$class['year']; ?></td>
                        <td><span class="badge bg-info"><?php echo $class['total_students']; ?></span></td>
                        <td><?php echo getStatusBadge($class['status']); ?></td>
                        <td>
                            <button class="btn btn-sm btn-info" onclick='editClass(<?php echo json_encode($class); ?>)'>
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $class['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="addModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5>Add Class</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3"><label>Class Name *</label><input type="text" class="form-control" name="class_name" required></div>
                    <div class="mb-3"><label>Semester *</label><input type="text" class="form-control" name="semester" required></div>
                    <div class="mb-3"><label>Department *</label><input type="text" class="form-control" name="department" required></div>
                    <div class="mb-3"><label>Year *</label><input type="number" class="form-control" name="year" required></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5>Edit Class</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="mb-3"><label>Class Name *</label><input type="text" class="form-control" name="class_name" id="edit_class_name" required></div>
                    <div class="mb-3"><label>Semester *</label><input type="text" class="form-control" name="semester" id="edit_semester" required></div>
                    <div class="mb-3"><label>Department *</label><input type="text" class="form-control" name="department" id="edit_department" required></div>
                    <div class="mb-3"><label>Year *</label><input type="number" class="form-control" name="year" id="edit_year" required></div>
                    <div class="mb-3">
                        <label>Status *</label>
                        <select class="form-select" name="status" id="edit_status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editClass(cls) {
    document.getElementById('edit_id').value = cls.id;
    document.getElementById('edit_class_name').value = cls.class_name;
    document.getElementById('edit_semester').value = cls.semester;
    document.getElementById('edit_department').value = cls.department;
    document.getElementById('edit_year').value = cls.year;
    document.getElementById('edit_status').value = cls.status;
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
