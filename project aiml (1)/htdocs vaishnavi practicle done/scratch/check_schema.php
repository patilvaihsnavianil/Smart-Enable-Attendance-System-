<?php
require_once __DIR__ . '/../config/database.php';
$cols = fetchAll("DESCRIBE raspberry_pi_devices");
print_r($cols);
?>
