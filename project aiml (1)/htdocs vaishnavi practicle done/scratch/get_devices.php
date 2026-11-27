<?php
require_once __DIR__ . '/../config/database.php';
$devices = fetchAll("SELECT id, device_name, room_number, mac_address FROM raspberry_pi_devices");
print_r($devices);
?>
