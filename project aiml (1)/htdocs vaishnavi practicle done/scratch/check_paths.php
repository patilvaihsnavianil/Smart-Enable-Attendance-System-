<?php
require_once 'config/database.php';
$students = fetchAll("SELECT id, name, face_encoding_path FROM students");
foreach ($students as $s) {
    echo "ID: {$s['id']} | Name: {$s['name']} | Path: [{$s['face_encoding_path']}] | Exists: " . (file_exists($s['face_encoding_path']) ? 'YES' : 'NO') . "\n";
}
?>
