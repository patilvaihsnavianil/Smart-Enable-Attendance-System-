<?php
/**
 * admin/enroll-faces.php  — v2
 * Upgraded with "Generate Encodings" button that runs encode_faces.py directly.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

startSecureSession();
requireRole('admin');

$pageTitle = 'Face Enrollment';

// ── Handle photo upload (AJAX) ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_photo') {
    header('Content-Type: application/json');

    $studentDbId = intval($_POST['student_id'] ?? 0);
    if (!$studentDbId) { echo json_encode(['success'=>false,'message'=>'Invalid student ID']); exit(); }

    $student = fetchOne("SELECT * FROM students WHERE id = ?", [$studentDbId]);
    if (!$student) { echo json_encode(['success'=>false,'message'=>'Student not found']); exit(); }

    if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success'=>false,'message'=>'Upload error: '.($_FILES['photo']['error']??'no file')]);
        exit();
    }

    $angle = $_POST['angle'] ?? 'front';
    $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg','jpeg','png'])) {
        echo json_encode(['success'=>false,'message'=>'Invalid file type. Use jpg/jpeg/png']); exit();
    }
    if (!getimagesize($_FILES['photo']['tmp_name'])) {
        echo json_encode(['success'=>false,'message'=>'Not a valid image']); exit();
    }

    // Append both index and angle explicitly to the file name
    $existingPhotos = glob(STUDENT_PHOTO_PATH . '/' . $studentDbId . '_' . $student['student_id'] . '*.*');
    $count = is_array($existingPhotos) ? count($existingPhotos) + 1 : 1;
    $fileName = $studentDbId . '_' . $student['student_id'] . '_' . $count . '_' . $angle . '.' . $ext;
    $destPath = STUDENT_PHOTO_PATH . '/' . $fileName;

    // Remove old encoding so it is forced to recalculate the new facial average
    $encFile = FACE_ENCODING_PATH . '/' . $studentDbId . '_' . $student['student_id'] . '.npy';
    if (file_exists($encFile)) @unlink($encFile);

    if (!move_uploaded_file($_FILES['photo']['tmp_name'], $destPath)) {
        echo json_encode(['success'=>false,'message'=>'Failed to save photo']); exit();
    }

    $rel = 'uploads/student_photos/' . $fileName;
    executeQuery("UPDATE students SET photo_path=?, face_encoding_path=NULL WHERE id=?", [$rel, $studentDbId]);

    echo json_encode([
        'success'   => true,
        'message'   => 'Photo saved! Click "Generate Encodings" to encode all faces.',
        'photo_url' => SITE_URL . '/' . $rel,
    ]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_encoding') {
    header('Content-Type: application/json');
    $studentDbId = intval($_POST['student_id'] ?? 0);
    if (!$studentDbId) { echo json_encode(['success'=>false,'message'=>'Invalid student ID']); exit(); }

    $student = fetchOne("SELECT * FROM students WHERE id = ?", [$studentDbId]);
    if (!$student) { echo json_encode(['success'=>false,'message'=>'Student not found']); exit(); }

    // Completely wipe all associated raw photos from storage
    foreach (glob(STUDENT_PHOTO_PATH  . '/' . $studentDbId . '_' . $student['student_id'] . '*.*') as $f) @unlink($f);
    
    // Wipe matching encoded maths array
    $encFile = FACE_ENCODING_PATH . '/' . $studentDbId . '_' . $student['student_id'] . '.npy';
    if (file_exists($encFile)) @unlink($encFile);

    // Wipe UI links
    executeQuery("UPDATE students SET photo_path=NULL, face_encoding_path=NULL WHERE id=?", [$studentDbId]);

    echo json_encode(['success' => true, 'message' => 'Records safely destroyed!']);
    exit();
}

// ── Page data ─────────────────────────────────────────────────────────────────
$classes       = fetchAll("SELECT * FROM classes WHERE status='active' ORDER BY class_name");
$selectedClass = intval($_GET['class_id'] ?? 0);

$sql    = "SELECT s.*, c.class_name FROM students s LEFT JOIN classes c ON s.class_id=c.id WHERE s.status='active'";
$params = [];
if ($selectedClass) { $sql .= " AND s.class_id=?"; $params[] = $selectedClass; }
$sql .= " ORDER BY c.class_name, s.name";
$students = fetchAll($sql, $params);

$totalStudents   = count($students);
$encodedStudents = 0;
$photosOnly      = 0;
foreach ($students as $s) {
    $hasEnc  = !empty($s['face_encoding_path']) && file_exists(ROOT_PATH.'/'.$s['face_encoding_path']);
    $hasPic  = !empty($s['photo_path'])         && file_exists(ROOT_PATH.'/'.$s['photo_path']);
    if ($hasEnc) $encodedStudents++;
    elseif ($hasPic) $photosOnly++;
}
$pendingEncode = $photosOnly;   // photos uploaded but not yet encoded

include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">

    <!-- ── Header ─────────────────────────────────────────────────────────── -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h1 class="h3 mb-0"><i class="bi bi-camera-fill"></i> Face Enrollment</h1>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="badge bg-success fs-6"><?= $encodedStudents ?> Encoded</span>
            <span class="badge bg-warning text-dark fs-6"><?= $photosOnly ?> Photos Only</span>
            <span class="badge bg-danger fs-6"><?= $totalStudents - $encodedStudents - $photosOnly ?> No Photo</span>
            <span class="badge bg-secondary fs-6"><?= $totalStudents ?> Total</span>

            <!-- ★ INSTALL PACKAGES BUTTON ★ -->
            <button class="btn btn-outline-secondary btn-sm px-3" id="installBtn" onclick="installPackages()" title="Install required Python packages">
                <i class="bi bi-box-arrow-in-down me-1"></i>Install Packages
            </button>

            <!-- ★ GENERATE ENCODINGS BUTTON ★ -->
            <button class="btn btn-success btn-sm px-3 fw-semibold"
                    id="encodeAllBtn"
                    onclick="runEncoding(null)"
                    <?= $photosOnly == 0 ? 'title="No new photos to encode"' : '' ?>>
                <i class="bi bi-cpu-fill me-1"></i>
                Generate Encodings
                <?php if ($photosOnly > 0): ?>
                    <span class="badge bg-white text-success ms-1"><?= $photosOnly ?></span>
                <?php endif; ?>
            </button>
        </div>
    </div>

    <!-- ── Info banner ────────────────────────────────────────────────────── -->
    <div class="alert alert-info mb-4 d-flex align-items-start gap-3">
        <i class="bi bi-info-circle-fill fs-4 mt-1 flex-shrink-0"></i>
        <div>
            <strong>How to enroll faces:</strong>
            <ol class="mb-1 mt-1">
                <li>Upload or capture a photo for each student below.</li>
                <li>Click <strong>Generate Encodings</strong> to process all new photos at once.</li>
                <li>Green border = ready for recognition. Orange = photo uploaded, needs encoding.</li>
            </ol>
            <small class="text-muted">Photo tips: clear face, good lighting, front-facing, no glasses or mask.</small>
        </div>
    </div>

    <!-- ── Encoding progress panel (hidden until button clicked) ──────────── -->
    <div id="encodingPanel" class="card border-0 shadow mb-4" style="display:none!important;">
        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center py-2">
            <span><i class="bi bi-terminal-fill me-2"></i>Encoding Progress</span>
            <button class="btn btn-sm btn-outline-light" onclick="closeEncodePanel()">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <div class="card-body p-0">
            <!-- Progress bar -->
            <div class="p-3 border-bottom">
                <div class="d-flex justify-content-between mb-1">
                    <span id="encodeStatus" class="fw-semibold">Starting…</span>
                    <span id="encodeTimer" class="text-muted small">0s</span>
                </div>
                <div class="progress" style="height:8px;">
                    <div id="encodeProgressBar"
                         class="progress-bar progress-bar-striped progress-bar-animated bg-success"
                         style="width:100%"></div>
                </div>
            </div>
            <!-- Terminal output -->
            <pre id="encodeOutput"
                 style="background:#1e1e1e;color:#d4d4d4;font-size:0.78rem;
                        max-height:260px;overflow-y:auto;margin:0;padding:14px;
                        border-radius:0 0 8px 8px;"></pre>
        </div>
        <!-- Result summary -->
        <div id="encodeResult" class="card-footer d-none">
            <div class="row text-center g-2">
                <div class="col">
                    <div class="fw-bold text-success fs-4" id="resEncoded">—</div>
                    <div class="text-muted small">Encoded ✓</div>
                </div>
                <div class="col">
                    <div class="fw-bold text-danger fs-4" id="resFailed">—</div>
                    <div class="text-muted small">Failed ✗</div>
                </div>
                <div class="col">
                    <div class="fw-bold text-secondary fs-4" id="resSkipped">—</div>
                    <div class="text-muted small">Skipped</div>
                </div>
                <div class="col">
                    <div class="fw-bold text-primary fs-4" id="resPending">—</div>
                    <div class="text-muted small">Still Pending</div>
                </div>
                <div class="col">
                    <div class="fw-bold text-info fs-4" id="resTime">—</div>
                    <div class="text-muted small">Seconds</div>
                </div>
            </div>
            <div class="text-center mt-2">
                <button class="btn btn-sm btn-primary" onclick="location.reload()">
                    <i class="bi bi-arrow-clockwise me-1"></i>Refresh Page
                </button>
            </div>
        </div>
    </div>

    <!-- ── Class filter ───────────────────────────────────────────────────── -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" class="d-flex align-items-center gap-3">
                <label class="fw-bold mb-0">Filter:</label>
                <select name="class_id" class="form-select w-auto" onchange="this.form.submit()">
                    <option value="">All Classes</option>
                    <?php foreach ($classes as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $selectedClass==$c['id']?'selected':'' ?>>
                        <?= htmlspecialchars($c['class_name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <span class="text-muted small"><?= count($students) ?> students shown</span>
            </form>
        </div>
    </div>

    <!-- ── Student grid ───────────────────────────────────────────────────── -->
    <div class="row" id="studentsGrid">
    <?php foreach ($students as $s):
        $hasEnc  = !empty($s['face_encoding_path']) && file_exists(ROOT_PATH.'/'.$s['face_encoding_path']);
        $photosList = glob(STUDENT_PHOTO_PATH . '/' . $s['id'] . '_' . $s['student_id'] . '*.*');
        $photoCount = is_array($photosList) ? count($photosList) : 0;
        $hasPic  = $photoCount > 0;
        $photoUrl = $hasPic ? SITE_URL.'/'.$s['photo_path'] : null;
        $borderClass = $hasEnc ? 'border-success' : ($hasPic ? 'border-warning' : 'border-danger');
        
        $hasFront = count(glob(STUDENT_PHOTO_PATH . '/' . $s['id'] . '_' . $s['student_id'] . '_*front.*')) > 0;
        $hasLeft  = count(glob(STUDENT_PHOTO_PATH . '/' . $s['id'] . '_' . $s['student_id'] . '_*left.*')) > 0;
        $hasRight = count(glob(STUDENT_PHOTO_PATH . '/' . $s['id'] . '_' . $s['student_id'] . '_*right.*')) > 0;
        
        $angleMarks = "";
        if ($hasFront) $angleMarks .= "F ";
        if ($hasLeft)  $angleMarks .= "L ";
        if ($hasRight) $angleMarks .= "R ";

        $pLabel = $photoCount > 0 ? " ({$photoCount} pic" . ($photoCount > 1 ? 's' : '') . ($angleMarks ? " - $angleMarks" : "") . ")" : "";
        if ($hasEnc)       $badge = '<span class="badge bg-success">Encoded ✓' . $pLabel . '</span>';
        elseif ($hasPic)   $badge = '<span class="badge bg-warning text-dark">Encode pending' . $pLabel . '</span>';
        else               $badge = '<span class="badge bg-danger">No Photo</span>';
    ?>
    <div class="col-6 col-sm-4 col-md-3 col-xl-2 mb-3" id="wrap-<?= $s['id'] ?>">
        <div class="card border-2 <?= $borderClass ?> shadow-sm h-100" id="card-<?= $s['id'] ?>">
            <div class="card-img-top bg-light text-center" style="height:140px;overflow:hidden;cursor:pointer;"
                 onclick="openUpload(<?= $s['id'] ?>, '<?= htmlspecialchars($s['name'],ENT_QUOTES) ?>')">
                <?php if ($photoUrl): ?>
                <img src="<?= $photoUrl ?>?t=<?= time() ?>"
                     style="width:100%;height:140px;object-fit:cover;"
                     id="photo-<?= $s['id'] ?>"
                     alt="<?= htmlspecialchars($s['name']) ?>">
                <?php else: ?>
                <div class="d-flex flex-column align-items-center justify-content-center h-100 text-muted"
                     id="photo-<?= $s['id'] ?>">
                    <i class="bi bi-person-bounding-box fs-1"></i>
                    <small>Click to upload</small>
                </div>
                <?php endif; ?>
            </div>
            <div class="card-body p-2 text-center">
                <div class="fw-semibold small text-truncate" title="<?= htmlspecialchars($s['name']) ?>">
                    <?= htmlspecialchars($s['name']) ?>
                </div>
                <div class="text-muted" style="font-size:.72rem;"><?= htmlspecialchars($s['student_id']) ?></div>
                <div class="mt-1" id="status-<?= $s['id'] ?>"><?= $badge ?></div>
                <div class="mt-2 d-flex gap-1 justify-content-center">
                    <!-- Upload button -->
                    <button class="btn btn-sm btn-primary"
                            onclick="openUpload(<?= $s['id'] ?>, '<?= htmlspecialchars($s['name'],ENT_QUOTES) ?>')"
                            title="Upload photo">
                        <i class="bi bi-upload"></i>
                    </button>
                    <!-- Webcam button -->
                    <button class="btn btn-sm btn-secondary"
                            onclick="openWebcam(<?= $s['id'] ?>, '<?= htmlspecialchars($s['name'],ENT_QUOTES) ?>')"
                            title="Capture from webcam">
                        <i class="bi bi-webcam"></i>
                    </button>
                    <!-- ★ Per-student encode button (only if photo exists but not encoded) -->
                    <?php if ($hasPic && !$hasEnc): ?>
                    <button class="btn btn-sm btn-success"
                            onclick="runEncoding(<?= $s['id'] ?>)"
                            title="Generate encoding for this student"
                            id="encBtn-<?= $s['id'] ?>">
                        <i class="bi bi-cpu"></i>
                    </button>
                    <?php endif; ?>
                    <!-- Delete Button -->
                    <?php if ($hasPic || $hasEnc): ?>
                    <button class="btn btn-sm btn-danger"
                            onclick="if(confirm('Clear all photos and encodings for this student?')) deleteEncoding(<?= $s['id'] ?>)"
                            title="Delete photos and encodings">
                        <i class="bi bi-trash"></i>
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    </div>
</div>

<!-- Hidden file input -->
<input type="file" id="fileInput" accept="image/*" style="display:none;">

<!-- Webcam Modal -->
<div class="modal fade" id="webcamModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="webcamModalTitle">Capture Photo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" onclick="stopWebcam()"></button>
            </div>
            <div class="modal-body text-center">
                <div class="alert alert-info py-1 mb-2 text-start">
                    <small><i class="bi bi-info-circle"></i> For highest 3D accuracy, officially capture the <b>Front</b>, <b>Left</b>, and <b>Right</b> sides.</small>
                </div>
                <div class="input-group mb-3">
                    <span class="input-group-text bg-dark text-white border-secondary"><i class="bi bi-person-video"></i></span>
                    <select id="captureAngle" class="form-select bg-dark text-white border-secondary">
                        <option value="front">Front Angle (Looking straight)</option>
                        <option value="left">Left Angle (Look 20° left)</option>
                        <option value="right">Right Angle (Look 20° right)</option>
                    </select>
                </div>
                <select id="cameraSource" class="form-select bg-dark text-white mb-3 border-secondary" onchange="changeCamera()"></select>
                <video id="webcamVideo" autoplay playsinline
                       style="width:100%;max-height:400px;border-radius:8px;"></video>
                <canvas id="webcamCanvas" style="display:none;"></canvas>
                <div id="capturedPreview" style="display:none;">
                    <img id="capturedImg" style="width:100%;max-height:400px;border-radius:8px;">
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-danger" onclick="stopWebcam();bootstrap.Modal.getInstance(document.getElementById('webcamModal')).hide()">Cancel</button>
                <button class="btn btn-warning" id="retakeBtn" onclick="retakePhoto()" style="display:none">Retake</button>
                <button class="btn btn-primary" id="captureBtn" onclick="capturePhoto()">
                    <i class="bi bi-camera"></i> Capture Video Frame
                </button>
                <button class="btn btn-success" id="saveWebcamBtn" onclick="saveWebcamPhoto()" style="display:none">
                    <i class="bi bi-check-circle"></i> Save & Next
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Toast -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index:9999">
    <div id="uploadToast" class="toast">
        <div class="toast-header">
            <strong class="me-auto">Face Enrollment</strong>
            <button type="button" class="btn-close" data-bs-dismiss="toast"></button>
        </div>
        <div class="toast-body" id="uploadToastBody"></div>
    </div>
</div>

<script>
let currentStudentId = null;
let webcamStream     = null;
let capturedBlob     = null;
let encodeTimer      = null;
let encodeStart      = 0;

// ═══════════════════════════════════════════════════════════════
//  GENERATE ENCODINGS
// ═══════════════════════════════════════════════════════════════
let pollInterval = null;

function runEncoding(studentId) {
    const panel  = document.getElementById('encodingPanel');
    const output = document.getElementById('encodeOutput');
    const status = document.getElementById('encodeStatus');
    const bar    = document.getElementById('encodeProgressBar');
    const result = document.getElementById('encodeResult');
    const btn    = document.getElementById('encodeAllBtn');

    panel.style.display = 'block';
    output.textContent  = 'Starting... (dlib loads face models on first run — may take 1-3 min)';
    result.classList.add('d-none');
    bar.style.width = '100%';
    bar.className   = 'progress-bar progress-bar-striped progress-bar-animated bg-success';
    status.textContent = 'Starting encoding process...';
    status.className   = 'fw-semibold text-warning';
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Encoding…';
    if (studentId) { const s = document.getElementById('encBtn-'+studentId); if(s) s.disabled=true; }

    encodeStart = Date.now();
    encodeTimer = setInterval(() => {
        document.getElementById('encodeTimer').textContent =
            ((Date.now() - encodeStart)/1000).toFixed(0) + 's';
    }, 500);
    panel.scrollIntoView({ behavior: 'smooth', block: 'start' });

    const payload = {};
    if (studentId) payload.student_id = studentId;

    fetch('<?= SITE_URL ?>/api/run-encode-faces.php', {
        method: 'POST', headers: {'Content-Type':'application/json'},
        body: JSON.stringify(payload),
    })
    .then(r => r.json())
    .then(data => {
        if (data.need_install) {
            clearInterval(encodeTimer);
            bar.classList.remove('progress-bar-animated'); bar.classList.add('bg-warning');
            status.innerHTML = '⚠ Missing: <strong>'+(data.missing||[]).join(', ')+'</strong> — click Install Packages!';
            status.className = 'fw-semibold text-warning';
            output.textContent = data.output || '';
            _encFin(btn, studentId); return;
        }
        if (!data.started) {
            clearInterval(encodeTimer);
            bar.classList.remove('progress-bar-animated'); bar.classList.add('bg-danger');
            status.textContent = '✗ ' + (data.message || 'Failed to start');
            status.className = 'fw-semibold text-danger';
            output.textContent = data.output || '';
            _encFin(btn, studentId); return;
        }
        status.textContent = 'Encoding running — polling for progress...';
        if (pollInterval) clearInterval(pollInterval);
        pollInterval = setInterval(() => _poll(btn, studentId), 2000);
    })
    .catch(err => {
        clearInterval(encodeTimer);
        bar.classList.remove('progress-bar-animated'); bar.classList.add('bg-danger');
        status.textContent = '✗ Failed to start: ' + err;
        status.className = 'fw-semibold text-danger';
        _encFin(btn, studentId);
    });
}

function _poll(btn, studentId) {
    fetch('<?= SITE_URL ?>/api/run-encode-faces.php', {
        method: 'POST', headers: {'Content-Type':'application/json'},
        body: JSON.stringify({action:'get_status'}),
    })
    .then(r => r.json())
    .then(data => {
        const output = document.getElementById('encodeOutput');
        const status = document.getElementById('encodeStatus');
        const bar    = document.getElementById('encodeProgressBar');
        const result = document.getElementById('encodeResult');
        if (data.log) { output.textContent = data.log; output.scrollTop = output.scrollHeight; }
        if (!data.done) return;
        clearInterval(pollInterval); clearInterval(encodeTimer);
        bar.classList.remove('progress-bar-animated');
        const r = data.result || {};
        if (r.success) {
            bar.classList.add('bg-success');
            status.textContent = '✓ ' + r.message; status.className = 'fw-semibold text-success';
        } else {
            bar.classList.add('bg-danger');
            status.textContent = '✗ ' + (r.message||'Error'); status.className = 'fw-semibold text-danger';
        }
        output.textContent = r.output || '(no output)'; output.scrollTop = output.scrollHeight;
        document.getElementById('resEncoded').textContent = r.encoded ?? '—';
        document.getElementById('resFailed').textContent  = r.failed  ?? '—';
        document.getElementById('resSkipped').textContent = r.skipped ?? '—';
        document.getElementById('resPending').textContent = '—';
        document.getElementById('resTime').textContent    = ((Date.now()-encodeStart)/1000).toFixed(0)+'s';
        result.classList.remove('d-none');
        if (r.success && r.encoded > 0) updateCardsAfterEncoding();
        _encFin(btn, studentId);
    })
    .catch(() => {});
}

function _encFin(btn, studentId) {
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-cpu-fill me-1"></i> Generate Encodings';
    if (studentId) { const s = document.getElementById('encBtn-'+studentId); if(s) s.disabled=false; }
}
function updateCardsAfterEncoding() {
    fetch('<?= SITE_URL ?>/api/get-face-encodings.php?check_only=1&api_key=admin')
        .catch(() => {});
    // Simple approach: just reload after 1s
    setTimeout(() => location.reload(), 1200);
}

function closeEncodePanel() {
    document.getElementById('encodingPanel').style.display = 'none';
}

// ═══════════════════════════════════════════════════════════════
//  INSTALL PYTHON PACKAGES
// ═══════════════════════════════════════════════════════════════
function installPackages() {
    const btn    = document.getElementById('installBtn');
    const panel  = document.getElementById('encodingPanel');
    const output = document.getElementById('encodeOutput');
    const status = document.getElementById('encodeStatus');
    const bar    = document.getElementById('encodeProgressBar');
    const result = document.getElementById('encodeResult');

    panel.style.display = 'block';
    output.textContent  = '';
    result.classList.add('d-none');
    bar.style.width = '100%';
    bar.className   = 'progress-bar progress-bar-striped progress-bar-animated bg-warning';
    status.textContent = 'Installing Python packages… (this may take 2-5 minutes)';
    status.className   = 'fw-semibold text-warning';

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Installing…';

    panel.scrollIntoView({ behavior: 'smooth', block: 'start' });

    fetch('<?= SITE_URL ?>/api/run-encode-faces.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ action: 'install_deps' })
    })
    .then(r => r.json())
    .then(data => {
        bar.classList.remove('progress-bar-animated', 'bg-warning');
        output.textContent = data.output || '(no output)';
        output.scrollTop   = output.scrollHeight;

        if (data.success) {
            bar.classList.add('bg-success');
            status.textContent = '✓ Packages installed! Now click Generate Encodings.';
            status.className   = 'fw-semibold text-success';
            showToast('Packages installed successfully!', 'success');
        } else {
            bar.classList.add('bg-danger');
            status.textContent = '✗ Install failed — see output below.';
            status.className   = 'fw-semibold text-danger';
            showToast('Install failed — check output panel.', 'danger');
        }
    })
    .catch(err => {
        bar.classList.add('bg-danger');
        status.textContent = '✗ Request error: ' + err;
        output.textContent = String(err);
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-box-arrow-in-down me-1"></i>Install Packages';
    });
}



// ═══════════════════════════════════════════════════════════════
//  PHOTO UPLOAD
// ═══════════════════════════════════════════════════════════════
function openUpload(studentId, name) {
    currentStudentId = studentId;
    const fi = document.getElementById('fileInput');
    fi.value = '';
    fi.onchange = () => uploadPhoto(fi.files[0]);
    fi.click();
}

function uploadPhoto(file, blobOverride = null, explicitAngle = null) {
    const blob = blobOverride || file;
    if (!blob) return;

    let angle = explicitAngle;
    if (!angle) {
        const sel = document.getElementById('captureAngle');
        angle = sel ? sel.value : 'front';
    }

    const fd = new FormData();
    fd.append('action',     'upload_photo');
    fd.append('student_id', currentStudentId);
    fd.append('photo',      blob, 'photo.jpg');
    fd.append('angle',      angle);

    showToast('Uploading…', 'info');

    fetch(window.location.href, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');
                const sid = currentStudentId;
                // Update photo
                document.getElementById('photo-' + sid).outerHTML =
                    `<img src="${data.photo_url}?t=${Date.now()}"
                          style="width:100%;height:140px;object-fit:cover;"
                          id="photo-${sid}"
                          onclick="openUpload(${sid},'')">`;
                // Update badge
                document.getElementById('status-' + sid).innerHTML =
                    '<span class="badge bg-warning text-dark">Photo — Encode pending</span>';
                // Update border
                const card = document.getElementById('card-' + sid);
                card.classList.remove('border-danger','border-success');
                card.classList.add('border-warning');
                // Add per-student encode button if not already there
                const encBtnArea = card.querySelector('.d-flex.gap-1');
                if (encBtnArea && !document.getElementById('encBtn-' + sid)) {
                    encBtnArea.insertAdjacentHTML('beforeend',
                        `<button class="btn btn-sm btn-success" id="encBtn-${sid}"
                                 onclick="runEncoding(${sid})" title="Encode this student">
                             <i class="bi bi-cpu"></i>
                         </button>`);
                }
            } else {
                showToast('Error: ' + data.message, 'danger');
            }
        })
        .catch(err => showToast('Upload failed: ' + err, 'danger'));
}

function deleteEncoding(studentId) {
    const fd = new FormData();
    fd.append('action', 'delete_encoding');
    fd.append('student_id', studentId);

    showToast('Deleting records...', 'info');
    fetch(window.location.href, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast('Error: ' + data.message, 'danger');
            }
        })
        .catch(err => showToast('Failed: ' + err, 'danger'));
}

// ═══════════════════════════════════════════════════════════════
//  WEBCAM
// ═══════════════════════════════════════════════════════════════
let videoDevices = [];
let selectedDeviceId = null;

function loadCameras(callback) {
    navigator.mediaDevices.enumerateDevices().then(devices => {
        videoDevices = devices.filter(d => d.kind === 'videoinput');
        const sel = document.getElementById('cameraSource');
        sel.innerHTML = '';
        if (videoDevices.length === 0) {
            sel.innerHTML = '<option>No camera detected</option>';
            sel.disabled = true;
        } else {
            videoDevices.forEach((d, i) => {
                const opt = document.createElement('option');
                opt.value = d.deviceId;
                opt.text = d.label || `Camera ${i + 1}`;
                sel.appendChild(opt);
            });
            if (!selectedDeviceId) selectedDeviceId = videoDevices[0].deviceId;
            sel.value = selectedDeviceId;
            sel.disabled = false;
        }
        if (callback) callback();
    });
}

function startWebcamStream() {
    stopWebcam();
    const constraints = { video: { width: 640, height: 480 } };
    if (selectedDeviceId) constraints.video.deviceId = { exact: selectedDeviceId };
    else constraints.video.facingMode = 'user';

    navigator.mediaDevices.getUserMedia(constraints)
        .then(stream => { webcamStream = stream; document.getElementById('webcamVideo').srcObject = stream; })
        .catch(err => alert('Cannot access webcam: ' + err));
}

function changeCamera() {
    selectedDeviceId = document.getElementById('cameraSource').value;
    startWebcamStream();
}

function openWebcam(studentId, name) {
    currentStudentId = studentId;
    capturedBlob     = null;
    document.getElementById('webcamModalTitle').textContent = 'Capture — ' + name;
    document.getElementById('webcamVideo').style.display = 'block';
    document.getElementById('capturedPreview').style.display = 'none';
    document.getElementById('captureBtn').style.display = '';
    document.getElementById('retakeBtn').style.display  = 'none';
    document.getElementById('saveWebcamBtn').style.display = 'none';

    // Before we start recording, first load camera permissions so they populate the dropdown
    navigator.mediaDevices.getUserMedia({ video: true })
        .then(() => {
            loadCameras(() => { startWebcamStream(); });
        }).catch(err => alert('Please allow camera permissions: ' + err));

    new bootstrap.Modal(document.getElementById('webcamModal')).show();
}

function capturePhoto() {
    const v = document.getElementById('webcamVideo');
    const c = document.getElementById('webcamCanvas');
    c.width = v.videoWidth; c.height = v.videoHeight;
    c.getContext('2d').drawImage(v, 0, 0);
    c.toBlob(blob => {
        capturedBlob = blob;
        document.getElementById('capturedImg').src = URL.createObjectURL(blob);
        document.getElementById('webcamVideo').style.display    = 'none';
        document.getElementById('capturedPreview').style.display = 'block';
        document.getElementById('captureBtn').style.display    = 'none';
        document.getElementById('retakeBtn').style.display     = '';
        document.getElementById('saveWebcamBtn').style.display = '';
        stopWebcam();
    }, 'image/jpeg', 0.92);
}

function retakePhoto() {
    capturedBlob = null;
    document.getElementById('webcamVideo').style.display    = 'block';
    document.getElementById('capturedPreview').style.display = 'none';
    document.getElementById('captureBtn').style.display    = '';
    document.getElementById('retakeBtn').style.display     = 'none';
    document.getElementById('saveWebcamBtn').style.display = 'none';
    startWebcamStream();
}

function saveWebcamPhoto() {
    if (!capturedBlob) return;
    bootstrap.Modal.getInstance(document.getElementById('webcamModal')).hide();
    const selectedAngle = document.getElementById('captureAngle').value;
    uploadPhoto(null, capturedBlob, selectedAngle);
}

function stopWebcam() {
    if (webcamStream) { webcamStream.getTracks().forEach(t => t.stop()); webcamStream = null; }
}

// ═══════════════════════════════════════════════════════════════
//  TOAST
// ═══════════════════════════════════════════════════════════════
function showToast(msg, type='info') {
    const el   = document.getElementById('uploadToast');
    const body = document.getElementById('uploadToastBody');
    body.textContent = msg;
    el.classList.remove('bg-success','bg-danger','bg-info','text-white');
    if (type==='success') el.classList.add('bg-success','text-white');
    else if (type==='danger') el.classList.add('bg-danger','text-white');
    else el.classList.add('bg-info','text-white');
    new bootstrap.Toast(el, { delay: 4000 }).show();
}

document.getElementById('webcamModal').addEventListener('hidden.bs.modal', stopWebcam);
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
