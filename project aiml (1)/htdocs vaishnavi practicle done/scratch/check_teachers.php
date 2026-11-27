<?php
require_once __DIR__ . '/../config/database.php';
$cols = fetchAll("DESCRIBE teachers");
print_r($cols);
?>
