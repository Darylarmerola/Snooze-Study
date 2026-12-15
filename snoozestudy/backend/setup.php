<?php

// Run this script after importing database/schema.sql and installing Composer packages.
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$pdo = $app->make('db')->connection()->getPdo();

// Create the five administrator accounts only when their usernames do not exist.
$admins = [
    ['Armerola', 'Daryl', 'Armerola', 'Daryl'],
    ['Galos', 'Carlo', 'Jay', 'Carlo Jay'],
    ['Azores', 'Jesebel', 'Azores', 'Jesebel'],
    ['Sumayod', 'Jules', 'Sumayod', 'Jules'],
    ['Magtabog', 'Ly An', 'Magtabog', 'Ly An'],
];

foreach ($admins as [$username, $firstName, $lastName, $password]) {
    $check = $pdo->prepare('SELECT id FROM users WHERE username=?');
    $check->execute([$username]);
    if (!$check->fetch()) {
        $insert = $pdo->prepare("INSERT INTO users(username,password_hash,first_name,last_name,role) VALUES(?,?,?,?, 'admin')");
        $insert->execute([$username, password_hash($password, PASSWORD_DEFAULT), $firstName, $lastName]);
    }
}

// Sample data is optional for demonstrations; existing usernames are never duplicated.
$firstNames = ['Alex', 'Jamie', 'Taylor', 'Morgan', 'Jordan', 'Casey', 'Riley', 'Avery', 'Cameron', 'Sam', 'Mika', 'Pat'];
$lastNames = ['Santos', 'Reyes', 'Cruz', 'Garcia', 'Mendoza', 'Dela Cruz', 'Ramos', 'Flores', 'Castillo', 'Aquino', 'Torres', 'Bautista'];

for ($i = 1; $i <= 200; $i++) {
    $username = 'student'.str_pad((string) $i, 3, '0', STR_PAD_LEFT);
    $check = $pdo->prepare('SELECT id FROM users WHERE username=?');
    $check->execute([$username]);
    if ($check->fetch()) continue;

    // Reuse the lowest free student ID, matching the registration endpoint.
    $numbers = $pdo->query("SELECT student_number FROM users WHERE role='student' AND student_number IS NOT NULL ORDER BY student_number")->fetchAll(PDO::FETCH_COLUMN);
    $studentNumber = 1;
    foreach ($numbers as $number) {
        if ((int) $number === $studentNumber) $studentNumber++;
        elseif ((int) $number > $studentNumber) break;
    }

    $first = $firstNames[($i - 1) % count($firstNames)];
    $last = $lastNames[($i * 3) % count($lastNames)];
    $insert = $pdo->prepare("INSERT INTO users(student_number,username,password_hash,first_name,last_name,age,gender,role) VALUES(?,?,?,?,?,?,?,'student')");
    $insert->execute([$studentNumber, $username, password_hash('Student123', PASSWORD_DEFAULT), $first, $last, 18 + ($i % 8), $i % 2 ? 'Female' : 'Male']);
}

echo "SnoozeStudy Lumen setup complete. Five admins and up to 200 demo students are ready.\n";
