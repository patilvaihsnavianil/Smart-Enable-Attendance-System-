<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
startSecureSession();
requireRole('admin');
$pageTitle = 'Manage Subjects';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'add':
            $sql = "INSERT INTO subjects (subject_code, subject_name, teacher_id, class_id, credits, lectures_per_week, status) VALUES (?, ?, ?, ?, ?, ?, 'active')";
            executeQuery($sql, [$_POST['subject_code'], $_POST['subject_name'], $_POST['teacher_id'], $_POST['class_id'], $_POST['credits'], $_POST['lectures_per_week']]);
            setFlashMessage('Subject added!', 'success');
            redirect(SITE_URL . '/admin/manage-subjects.php');
            break;
        case 'edit':
            $sql = "UPDATE subjects SET subject_code=?, subject_name=?, teacher_id=?, class_id=?, credits=?, lectures_per_week=?, status=? WHERE id=?";
            executeQuery($sql, [$_POST['subject_code'], $_POST['subject_name'], $_POST['teacher_id'], $_POST['class_id'], $_POST['credits'], $_POST['lectures_per_week'], $_POST['status'], $_POST['id']]);
            setFlashMessage('Subject updated!', 'success');
            redirect(SITE_URL . '/admin/manage-subjects.php');
            break;
        case 'delete':
            executeQuery("DELETE FROM subjects WHERE id=?", [$_POST['id']]);
            setFlashMessage('Subject deleted!', 'success');
            redirect(SITE_URL . '/admin/manage-subjects.php');
            break;
    }
}

$subjects = fetchAll("SELECT s.*, t.name as teacher_name, c.class_name FROM subjects s LEFT JOIN teachers t ON s.teacher_id = t.id LEFT JOIN classes c ON s.class_id = c.id ORDER BY s.created_at DESC");
$teachers = fetchAll("SELECT * FROM teachers WHERE status='active'");
$classes = fetchAll("SELECT * FROM classes WHERE status='active'");
include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between mb-4">
        <h1 class="h3"><i class="bi bi-book"></i> Manage Subjects</h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-circle"></i> Add Subject</button>
    </div>
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <table class="table datatable">
                <thead><tr><th>Code</th><th>Name</th><th>Teacher</th><th>Class</th><th>Credits</th><th>Lectures/Week</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($subjects as $sub): ?>
                    <tr>
                        <td><?= htmlspecialchars($sub['subject_code']) ?></td>
                        <td><?= htmlspecialchars($sub['subject_name']) ?></td>
                        <td><?= htmlspecialchars($sub['teacher_name']) ?></td>
                        <td><?= htmlspecialchars($sub['class_name']) ?></td>
                        <td><?= $sub['credits'] ?></td>
                        <td><?= $sub['lectures_per_week'] ?></td>
                        <td><?= getStatusBadge($sub['status']) ?></td>
                        <td>
                            <button class="btn btn-sm btn-info" onclick='editSubject(<?= json_encode($sub) ?>)'><i class="bi bi-pencil"></i></button>
                            <form method="POST" style="display:inline;"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $sub['id'] ?>"><button class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button></form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="modal fade" id="addModal"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5>Add Subject</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><form method="POST"><div class="modal-body"><input type="hidden" name="action" value="add"><div class="mb-3"><label>Code *</label><input class="form-control" name="subject_code" required></div><div class="mb-3"><label>Name *</label><input class="form-control" name="subject_name" required></div><div class="mb-3"><label>Teacher</label><select class="form-select" name="teacher_id"><option value="">None</option><?php foreach($teachers as $t): ?><option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['name']) ?></option><?php endforeach; ?></select></div><div class="mb-3"><label>Class *</label><select class="form-select" name="class_id" required><?php foreach($classes as $c): ?><option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['class_name']) ?></option><?php endforeach; ?></select></div><div class="mb-3"><label>Credits</label><input type="number" class="form-control" name="credits" value="3"></div><div class="mb-3"><label>Lectures/Week</label><input type="number" class="form-control" name="lectures_per_week" value="3"></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Add</button></div></form></div></div></div>
<div class="modal fade" id="editModal"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5>Edit Subject</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><form method="POST"><div class="modal-body"><input type="hidden" name="action" value="edit"><input type="hidden" name="id" id="e_id"><div class="mb-3"><label>Code</label><input class="form-control" name="subject_code" id="e_code" required></div><div class="mb-3"><label>Name</label><input class="form-control" name="subject_name" id="e_name" required></div><div class="mb-3"><label>Teacher</label><select class="form-select" name="teacher_id" id="e_teacher"><option value="">None</option><?php foreach($teachers as $t): ?><option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['name']) ?></option><?php endforeach; ?></select></div><div class="mb-3"><label>Class</label><select class="form-select" name="class_id" id="e_class" required><?php foreach($classes as $c): ?><option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['class_name']) ?></option><?php endforeach; ?></select></div><div class="mb-3"><label>Credits</label><input type="number" class="form-control" name="credits" id="e_credits"></div><div class="mb-3"><label>Lectures/Week</label><input type="number" class="form-control" name="lectures_per_week" id="e_lectures"></div><div class="mb-3"><label>Status</label><select class="form-select" name="status" id="e_status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Update</button></div></form></div></div></div>
<script>function editSubject(s){document.getElementById('e_id').value=s.id;document.getElementById('e_code').value=s.subject_code;document.getElementById('e_name').value=s.subject_name;document.getElementById('e_teacher').value=s.teacher_id||'';document.getElementById('e_class').value=s.class_id;document.getElementById('e_credits').value=s.credits;document.getElementById('e_lectures').value=s.lectures_per_week;document.getElementById('e_status').value=s.status;new bootstrap.Modal(document.getElementById('editModal')).show();}</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
