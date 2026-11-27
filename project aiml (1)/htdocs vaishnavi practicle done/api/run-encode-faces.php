<?php
/**
 * api/run-encode-faces.php — v12
 */

// Catch ALL errors and return as JSON — never output HTML
set_time_limit(0);
ini_set('max_execution_time', 0);
ini_set('memory_limit', '512M');
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Buffer output so any stray HTML errors don't break JSON
ob_start();

// Custom error handler — converts PHP errors to JSON
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    ob_clean();
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'started' => false,
        'message' => "PHP Error [{$errno}]: {$errstr} in {$errfile} line {$errline}",
        'output'  => '',
    ]);
    exit();
});

// Catch fatal exceptions too
register_shutdown_function(function() {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        ob_clean();
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'started' => false,
            'message' => "PHP Fatal: {$err['message']} in {$err['file']} line {$err['line']}",
            'output'  => '',
        ]);
    }
});

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    ob_end_clean();
    http_response_code(200); exit();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

startSecureSession();
if (!hasRole('admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit();
}

$input     = json_decode(file_get_contents('php://input'), true) ?? [];
$action    = $input['action'] ?? 'encode';
$studentId = isset($input['student_id']) ? intval($input['student_id']) : null;
$forceFlag = !empty($input['force']) || $studentId;

$PYTHON    = 'C:\\Program Files\\Python313\\python.exe';
$SYS_SITE  = 'C:\\Program Files\\Python313\\Lib\\site-packages';
$USER_SITE = 'C:\\Users\\Pratik\\AppData\\Roaming\\Python\\Python313\\site-packages';
$pyQ       = '"' . $PYTHON . '"';
$tmpDir    = ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads';
$logFile   = $tmpDir . DIRECTORY_SEPARATOR . '_encode_log.txt';
$pidFile   = $tmpDir . DIRECTORY_SEPARATOR . '_encode_pid.txt';
$doneFile  = $tmpDir . DIRECTORY_SEPARATOR . '_encode_done.txt';

// ── CHECK DEPS ────────────────────────────────────────────────────────────────
if ($action === 'check_deps') {
    $missing = _getMissing($pyQ, $SYS_SITE, $USER_SITE, $tmpDir);
    ob_end_clean();
    echo json_encode([
        'success' => empty($missing),
        'missing' => $missing,
        'python'  => $PYTHON,
        'output'  => empty($missing) ? 'All packages found ✓' : 'Missing: ' . implode(', ', $missing),
    ]);
    exit();
}

// ── INSTALL DEPS ──────────────────────────────────────────────────────────────
if ($action === 'install_deps') {
    $pkgs = 'requests numpy opencv-python dlib face-recognition-models face-recognition setuptools';
    $out  = shell_exec("{$pyQ} -m pip install {$pkgs} --target \"{$SYS_SITE}\" --upgrade 2>&1") ?? '';
    ob_end_clean();
    echo json_encode([
        'success' => str_contains($out, 'Successfully installed') || str_contains($out, 'already satisfied'),
        'output'  => $out,
    ]);
    exit();
}

// ── GET STATUS (polled by frontend) ──────────────────────────────────────────
if ($action === 'get_status') {
    $log     = file_exists($logFile) ? file_get_contents($logFile) : '';
    $done    = file_exists($doneFile);
    $result  = $done ? json_decode(file_get_contents($doneFile), true) : null;

    ob_end_clean();
    echo json_encode([
        'running'  => !$done && file_exists($pidFile),
        'done'     => $done,
        'log'      => $log,
        'result'   => $result,
    ]);
    exit();
}

// ── PRE-FLIGHT CHECK ──────────────────────────────────────────────────────────
$missing = _getMissing($pyQ, $SYS_SITE, $USER_SITE, $tmpDir);
if (!empty($missing)) {
    ob_end_clean();
    echo json_encode([
        'success'      => false,
        'need_install' => true,
        'missing'      => $missing,
        'message'      => 'Missing: ' . implode(', ', $missing) . '. Click "Install Packages".',
        'output'       => 'Missing: ' . implode(', ', $missing),
    ]);
    exit();
}

// ── VERIFY FILES ─────────────────────────────────────────────────────────────
$scriptPath = ROOT_PATH . DIRECTORY_SEPARATOR . 'encode_faces.py';
if (!file_exists($scriptPath)) {
    echo json_encode(['success'=>false,'message'=>"encode_faces.py not found at: {$scriptPath}",'output'=>'']);
    exit();
}
$device = fetchOne("SELECT api_key FROM raspberry_pi_devices WHERE status!='maintenance' LIMIT 1");
$apiKey = $device['api_key'] ?? '';

// ── CLEAN UP PREVIOUS RUN ─────────────────────────────────────────────────────
@unlink($logFile);
@unlink($pidFile);
@unlink($doneFile);

// ── WRITE WRAPPER SCRIPT ──────────────────────────────────────────────────────
// This wrapper runs encode_faces.py and writes done file when finished
$wrapperFile = $tmpDir . DIRECTORY_SEPARATOR . '_encode_wrapper.py';
$logFileEsc  = str_replace('\\', '\\\\', $logFile);
$doneFileEsc = str_replace('\\', '\\\\', $doneFile);
$scriptEsc   = str_replace('\\', '\\\\', $scriptPath);
$sysSiteEsc  = str_replace('\\', '\\\\', $SYS_SITE);
$userSiteEsc = str_replace('\\', '\\\\', $USER_SITE);

$wrapper  = "import sys, os, json, subprocess, time\n";
$wrapper .= "\n";
$wrapper .= "sys.path.insert(0, r'{$userSiteEsc}')\n";
$wrapper .= "sys.path.insert(0, r'{$sysSiteEsc}')\n";
$wrapper .= "\n";
$wrapper .= "log_file  = r'{$logFileEsc}'\n";
$wrapper .= "done_file = r'{$doneFileEsc}'\n";
$wrapper .= "\n";
$wrapper .= "cmd = [\n";
$wrapper .= "    sys.executable,\n";
$wrapper .= "    r'{$scriptEsc}',\n";
$wrapper .= "    '--photos',    r'" . str_replace('\\','\\\\', STUDENT_PHOTO_PATH) . "',\n";
$wrapper .= "    '--encodings', r'" . str_replace('\\','\\\\', FACE_ENCODING_PATH) . "',\n";
$wrapper .= "    '--url',       '" . SITE_URL . "',\n";
$wrapper .= "    '--key',       '" . addslashes($apiKey) . "',\n";
if ($forceFlag) $wrapper .= "    '--force',\n";
$wrapper .= "]\n";
$wrapper .= "\n";
$wrapper .= "output = ''\n";
$wrapper .= "try:\n";
$wrapper .= "    proc = subprocess.Popen(cmd, stdout=subprocess.PIPE, stderr=subprocess.STDOUT,\n";
$wrapper .= "                            text=True, bufsize=1)\n";
$wrapper .= "    for line in proc.stdout:\n";
$wrapper .= "        output += line\n";
$wrapper .= "        with open(log_file, 'w', encoding='utf-8') as f:\n";
$wrapper .= "            f.write(output)\n";
$wrapper .= "    proc.wait()\n";
$wrapper .= "    exit_code = proc.returncode\n";
$wrapper .= "except Exception as e:\n";
$wrapper .= "    output += 'ERROR: ' + str(e)\n";
$wrapper .= "    exit_code = 1\n";
$wrapper .= "\n";
$wrapper .= "encoded = output.count('Saved')\n";
$wrapper .= "failed  = output.count('✗')\n";
$wrapper .= "skipped = output.count('[SKIP]')\n";
$wrapper .= "success = exit_code == 0 and 'Traceback' not in output and 'Please install' not in output\n";
$wrapper .= "\n";
$wrapper .= "result = {\n";
$wrapper .= "    'success': success,\n";
$wrapper .= "    'exit_code': exit_code,\n";
$wrapper .= "    'encoded': encoded,\n";
$wrapper .= "    'failed': failed,\n";
$wrapper .= "    'skipped': skipped,\n";
$wrapper .= "    'output': output,\n";
$wrapper .= "    'message': f'Done! {encoded} encoded, {failed} failed, {skipped} skipped.' if success else 'Finished with errors.',\n";
$wrapper .= "}\n";
$wrapper .= "with open(done_file, 'w', encoding='utf-8') as f:\n";
$wrapper .= "    json.dump(result, f)\n";

file_put_contents($wrapperFile, $wrapper);

// ── LAUNCH IN BACKGROUND ──────────────────────────────────────────────────────
// Windows: use 'start /B' to run detached from Apache's process
$bgCmd = 'start /B "" '
       . $pyQ . ' "' . $wrapperFile . '" '
       . '> "' . $logFile . '.startup.txt" 2>&1';

$launched = pclose(popen($bgCmd, 'r'));

// Give it a moment to start
sleep(1);

$started = file_exists($logFile) || file_exists($pidFile) || file_exists($wrapperFile);

ob_end_clean();
echo json_encode([
    'success'    => true,
    'started'    => true,
    'background' => true,
    'message'    => 'Encoding started in background. Progress will appear below...',
    'poll_url'   => SITE_URL . '/api/run-encode-faces.php',
]);

// ═══════════════════════════════════════════════════════════════════════════════
function _getMissing(string $pyQ, string $sysSite, string $userSite, string $tmpDir): array {
    $checkFile = $tmpDir . DIRECTORY_SEPARATOR . '_pkg_check.py';
    $code  = "import sys\n";
    $code .= "_s = r'" . $sysSite  . "'\n";
    $code .= "_u = r'" . $userSite . "'\n";
    $code .= "sys.path = [p for p in sys.path if p not in (_s, _u)]\n";
    $code .= "sys.path.insert(0, _u)\n";
    $code .= "sys.path.insert(0, _s)\n";
    $code .= "mods = ['requests','numpy','cv2','face_recognition']\n";
    $code .= "for m in mods:\n";
    $code .= "    try:\n";
    $code .= "        __import__(m)\n";
    $code .= "        print(m + '=ok')\n";
    $code .= "    except ImportError as e:\n";
    $code .= "        print(m + '=MISSING:' + str(e))\n";
    file_put_contents($checkFile, $code);

    $desc = [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']];
    $env  = [];
    foreach (getenv() as $k => $v) $env[] = "{$k}={$v}";
    $env[] = "PYTHONPATH={$sysSite};{$userSite}";
    $proc = @proc_open("{$pyQ} \"{$checkFile}\" 2>&1", $desc, $pipes, null, $env);
    if (is_resource($proc)) {
        fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]);
        fclose($pipes[1]); fclose($pipes[2]);
        proc_close($proc);
    } else {
        $out = shell_exec("{$pyQ} \"{$checkFile}\" 2>&1") ?? '';
    }
    @unlink($checkFile);

    $map     = ['requests'=>'requests','numpy'=>'numpy','cv2'=>'opencv-python','face_recognition'=>'face-recognition'];
    $missing = [];
    foreach ($map as $mod => $pkg) {
        if (!str_contains($out, $mod . '=ok')) $missing[] = $pkg;
    }
    return $missing;
}
