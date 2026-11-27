<?php
require_once __DIR__ . '/../config/database.php';
echo "--- TEACHERS ---\n";
print_r(fetchAll("DESCRIBE teachers"));
echo "--- STUDENTS ---\n";
print_r(fetchAll("DESCRIBE students"));
?>
