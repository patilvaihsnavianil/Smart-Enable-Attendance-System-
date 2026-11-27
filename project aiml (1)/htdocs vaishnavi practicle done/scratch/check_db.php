<?php
require_once __DIR__ . '/../config/database.php';

$tables = [
    'classes', 'subjects', 'teachers', 'students', 
    'raspberry_pi_devices', 'timetable', 
    'attendance_sessions', 'attendance_records'
];

echo "--- DB STATUS ---\n";
foreach ($tables as $t) {
    try {
        $count = fetchOne("SELECT COUNT(*) as c FROM $t")['c'];
        echo "Table $t: $count rows\n";
        
        if ($t === 'raspberry_pi_devices') {
            $devices = fetchAll("SELECT id, device_id, room_number, mac_address FROM $t");
            foreach ($devices as $d) {
                echo "  Device: ID={$d['id']}, NAME={$d['device_id']}, MAC={$d['mac_address']}, ROOM={$d['room_number']}\n";
            }
        }
        
    } catch (Exception $e) {
        echo "Table $t: ERROR (" . $e->getMessage() . ")\n";
    }
}
?>
