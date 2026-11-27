<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

echo "Adding new teachers and subjects...\n";

$newTeachers = [
    [
        'username' => 'mulla_sir',
        'name' => 'Dr. S.M. Mulla',
        'email' => 'sm.mulla@college.edu',
        'subject' => 'Database Management Systems',
        'code' => 'CS401'
    ],
    [
        'username' => 'kulkarni_sir',
        'name' => 'Kulkarni Sir',
        'email' => 'kulkarni.v@college.edu',
        'subject' => 'Computer Networks',
        'code' => 'CS402'
    ]
];

$classId = 1; // CS-A
$password = password_hash('password', PASSWORD_BCRYPT);

foreach ($newTeachers as $t) {
    // 1. Create User
    $userId = insertAndGetId(
        "INSERT INTO users (username, password_hash, role, name, email, status) VALUES (?, ?, 'teacher', ?, ?, 'active')",
        [$t['username'], $password, $t['name'], $t['email']]
    );
    
    // 2. Create Teacher Profile
    $teacherId = insertAndGetId(
        "INSERT INTO teachers (user_id, name, email, status) VALUES (?, ?, ?, 'active')",
        [$userId, $t['name'], $t['email']]
    );
    
    // 3. Create Subject
    insertAndGetId(
        "INSERT INTO subjects (subject_name, subject_code, class_id, teacher_id, status) VALUES (?, ?, ?, ?, 'active')",
        [$t['subject'], $t['code'], $classId, $teacherId]
    );
    
    echo "Added teacher {$t['name']} and subject {$t['subject']}\n";
}

echo "All teachers and subjects added successfully.\n";
?>
