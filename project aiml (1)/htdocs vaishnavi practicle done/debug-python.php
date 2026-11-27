<?php
/**
 * debug-python.php — temporary diagnostic page
 * Visit: http://localhost/debug-python.php
 * DELETE this file after debugging is done!
 */
header('Content-Type: text/plain');

$PYTHON = 'C:\\Program Files\\Python313\\python.exe';
$pyQ    = '"' . $PYTHON . '"';

$PATHS = [
    'C:\\Program Files\\Python313\\Lib\\site-packages',
    'C:\\Users\\Pratik\\AppData\\Roaming\\Python\\Python313\\site-packages',
];
$PYTHONPATH = implode(';', array_filter($PATHS, 'is_dir'));

echo "=== DEBUG PYTHON ENVIRONMENT ===\n\n";
echo "PHP OS:        " . PHP_OS . "\n";
echo "PHP user:      " . get_current_user() . "\n";
echo "Python:        " . $PYTHON . "\n";
echo "Python exists: " . (file_exists($PYTHON) ? "YES" : "NO") . "\n";
echo "PYTHONPATH:    " . $PYTHONPATH . "\n\n";

// Check each package path exists
echo "=== FOLDER CHECK ===\n";
foreach ($PATHS as $p) {
    echo is_dir($p) ? "EXISTS: " : "MISSING: ";
    echo $p . "\n";
    if (is_dir($p)) {
        // List face_recognition related files
        $files = glob($p . '\\face_recognition*');
        foreach ($files as $f) echo "  -> " . basename($f) . "\n";
        $dlibFiles = glob($p . '\\dlib*');
        foreach ($dlibFiles as $f) echo "  -> " . basename($f) . "\n";
    }
}

echo "\n=== PYTHON VERSION ===\n";
echo shell_exec("{$pyQ} --version 2>&1") . "\n";

echo "=== PYTHON SYS.PATH ===\n";
$fullEnv = [];
foreach (getenv() as $k => $v) $fullEnv[] = "{$k}={$v}";
$fullEnv[] = "PYTHONPATH={$PYTHONPATH}";
$fullEnv[] = "PYTHONUSERBASE=C:\\Users\\Pratik\\AppData\\Roaming\\Python";

$desc = [0=>['pipe','r'], 1=>['pipe','w'], 2=>['pipe','w']];
$proc = proc_open("{$pyQ} -c \"import sys; print('\\n'.join(sys.path))\" 2>&1", $desc, $pipes, null, $fullEnv);
if (is_resource($proc)) {
    fclose($pipes[0]);
    echo stream_get_contents($pipes[1]);
    fclose($pipes[1]); fclose($pipes[2]);
    proc_close($proc);
}

echo "\n=== IMPORT TEST: face_recognition ===\n";
$proc2 = proc_open("{$pyQ} -c \"import face_recognition; print('IMPORT OK - version:', face_recognition.__version__ if hasattr(face_recognition,'__version__') else 'unknown')\" 2>&1", $desc, $pipes, null, $fullEnv);
if (is_resource($proc2)) {
    fclose($pipes[0]);
    echo stream_get_contents($pipes[1]);
    fclose($pipes[1]); fclose($pipes[2]);
    proc_close($proc2);
}

echo "\n=== IMPORT TEST: dlib ===\n";
$proc3 = proc_open("{$pyQ} -c \"import dlib; print('IMPORT OK - dlib version:', dlib.__version__)\" 2>&1", $desc, $pipes, null, $fullEnv);
if (is_resource($proc3)) {
    fclose($pipes[0]);
    echo stream_get_contents($pipes[1]);
    fclose($pipes[1]); fclose($pipes[2]);
    proc_close($proc3);
}

echo "\n=== DIRECT shell_exec TEST ===\n";
$cmd = "SET PYTHONPATH={$PYTHONPATH} && SET PYTHONUSERBASE=C:\\Users\\Pratik\\AppData\\Roaming\\Python && {$pyQ} -c \"import face_recognition; print('shell_exec OK')\" 2>&1";
echo shell_exec($cmd) . "\n";

echo "\n=== PIP LIST (system) ===\n";
echo shell_exec("{$pyQ} -m pip list 2>&1") . "\n";

echo "\nDELETE THIS FILE after debugging: htdocs/debug-python.php\n";
?>
