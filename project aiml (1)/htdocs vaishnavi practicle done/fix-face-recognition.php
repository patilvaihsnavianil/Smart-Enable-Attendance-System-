<?php
/**
 * fix-face-recognition.php
 * ------------------------
 * One-time fix: patches face_recognition/__init__.py to work on Python 3.13
 * Visit: http://localhost/fix-face-recognition.php
 * DELETE after running!
 */
header('Content-Type: text/plain');

$SYS_SITE  = 'C:\\Program Files\\Python313\\Lib\\site-packages';
$USER_SITE = 'C:\\Users\\Pratik\\AppData\\Roaming\\Python\\Python313\\site-packages';
$PYTHON    = '"C:\\Program Files\\Python313\\python.exe"';

echo "=== face_recognition Fix Tool ===\n\n";

// Find face_recognition __init__.py in both locations
$locations = [
    $SYS_SITE  . '\\face_recognition\\__init__.py',
    $USER_SITE . '\\face_recognition\\__init__.py',
];

foreach ($locations as $initFile) {
    echo "Checking: {$initFile}\n";
    if (!file_exists($initFile)) {
        echo "  -> NOT FOUND\n\n";
        continue;
    }

    $content = file_get_contents($initFile);
    echo "  -> EXISTS (" . strlen($content) . " bytes)\n";

    // Show the problematic import section
    $lines = explode("\n", $content);
    foreach ($lines as $i => $line) {
        if (str_contains($line, 'face_recognition_models') || str_contains($line, 'pkg_resources')) {
            echo "  Line " . ($i+1) . ": " . trim($line) . "\n";
        }
    }

    // Check what the actual error is
    $testScript = sys_get_temp_dir() . '\\fr_test.py';
    file_put_contents($testScript,
        "import sys\n" .
        "sys.path.insert(0, r'{$SYS_SITE}')\n" .
        "sys.path.insert(0, r'{$USER_SITE}')\n" .
        "import traceback\n" .
        "try:\n" .
        "    import face_recognition\n" .
        "    print('SUCCESS')\n" .
        "except Exception as e:\n" .
        "    traceback.print_exc()\n" .
        "    print('ERROR:', e)\n"
    );

    $desc = [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']];
    $env  = array_map(fn($k,$v) => "{$k}={$v}", array_keys(getenv()), getenv());
    $env[] = "PYTHONPATH={$SYS_SITE};{$USER_SITE}";
    $proc = proc_open("{$PYTHON} \"{$testScript}\" 2>&1", $desc, $pipes, null, $env);
    if (is_resource($proc)) {
        fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]);
        fclose($pipes[1]); fclose($pipes[2]);
        proc_close($proc);
        echo "\n  Full error traceback:\n";
        foreach (explode("\n", $out) as $l) echo "    $l\n";
    }
    @unlink($testScript);
    echo "\n";
}

// ── Now do the actual fix ──────────────────────────────────────────────────────
echo "\n=== APPLYING FIX ===\n\n";

// The fix: replace pkg_resources with importlib.metadata (pkg_resources removed in Python 3.13)
// Also fix the face_recognition_models import check
foreach ($locations as $initFile) {
    if (!file_exists($initFile)) continue;

    $original = file_get_contents($initFile);
    $fixed    = $original;

    // Fix 1: pkg_resources -> importlib.metadata (Python 3.13 removed pkg_resources from stdlib)
    $fixed = str_replace(
        "import pkg_resources",
        "try:\n    import pkg_resources\nexcept ImportError:\n    import importlib.metadata as pkg_resources",
        $fixed
    );

    // Fix 2: The actual broken check in face_recognition/__init__.py
    // It does: pkg_resources.require("face_recognition_models>=0.3.0")
    // which fails when pkg_resources isn't available. Replace with direct import check.
    $fixed = preg_replace(
        '/pkg_resources\.require\(["\']face_recognition_models[^"\']*["\']\)/',
        '__import__("face_recognition_models")',
        $fixed
    );

    if ($fixed !== $original) {
        // Backup original
        file_put_contents($initFile . '.bak', $original);
        file_put_contents($initFile, $fixed);
        echo "PATCHED: {$initFile}\n";
        echo "Backup:  {$initFile}.bak\n\n";
    } else {
        echo "No pkg_resources pattern found in {$initFile}\n";
        echo "Showing first 50 lines:\n";
        $lines = explode("\n", $original);
        foreach (array_slice($lines, 0, 50) as $i => $l) {
            echo "  " . ($i+1) . ": {$l}\n";
        }
        echo "\n";
    }
}

// ── Test after fix ────────────────────────────────────────────────────────────
echo "\n=== TEST AFTER FIX ===\n\n";
$testScript2 = sys_get_temp_dir() . '\\fr_test2.py';
file_put_contents($testScript2,
    "import sys\n" .
    "sys.path.insert(0, r'{$SYS_SITE}')\n" .
    "sys.path.insert(0, r'{$USER_SITE}')\n" .
    "try:\n" .
    "    import face_recognition\n" .
    "    print('face_recognition imported OK!')\n" .
    "    print('face_recognition_models location:', face_recognition.face_encodings.__module__)\n" .
    "except Exception as e:\n" .
    "    import traceback; traceback.print_exc()\n"
);
$desc = [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']];
$env  = array_map(fn($k,$v) => "{$k}={$v}", array_keys(getenv()), getenv());
$env[] = "PYTHONPATH={$SYS_SITE};{$USER_SITE}";
$proc = proc_open("{$PYTHON} \"{$testScript2}\" 2>&1", $desc, $pipes, null, $env);
if (is_resource($proc)) {
    fclose($pipes[0]);
    echo stream_get_contents($pipes[1]);
    fclose($pipes[1]); fclose($pipes[2]);
    proc_close($proc);
}
@unlink($testScript2);

echo "\n\nDELETE THIS FILE after use: htdocs/fix-face-recognition.php\n";
?>
