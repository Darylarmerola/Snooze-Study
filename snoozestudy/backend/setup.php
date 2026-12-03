<?php
// Run once after importing schema.sql to create the five administrators and 200 demo students.
require __DIR__.'/config.php';
$pdo = db();
$admins = [
 ['Armerola','Daryl','Armerola'], ['Galos','Carlo','Jay'], ['Azores','Jesebel','Azores'],
 ['Sumayod','Jules','Sumayod'], ['Magtabog','Ly An','Magtabog']
];
foreach ($admins as [$username,$first,$last]) {
    $check=$pdo->prepare('SELECT id FROM users WHERE username=?'); $check->execute([$username]);
    if (!$check->fetch()) { $password = ['Armerola'=>'Daryl','Galos'=>'Carlo Jay','Azores'=>'Jesebel','Sumayod'=>'Jules','Magtabog'=>'Ly An'][$username];
      $pdo->prepare("INSERT INTO users(username,password_hash,first_name,last_name,role) VALUES(?,?,?,?, 'admin')")->execute([$username,password_hash($password,PASSWORD_DEFAULT),$first,$last]); }
}
$firstNames=['Alex','Jamie','Taylor','Morgan','Jordan','Casey','Riley','Avery','Cameron','Sam','Mika','Pat'];
$lastNames=['Santos','Reyes','Cruz','Garcia','Mendoza','Dela Cruz','Ramos','Flores','Castillo','Aquino','Torres','Bautista'];
$subjects=['Database Management','Networking','Programming','Web Development','Mathematics','English'];
for ($i=1;$i<=200;$i++) {
  $username='student'.str_pad((string)$i,3,'0',STR_PAD_LEFT);
  $check=$pdo->prepare('SELECT id FROM users WHERE username=?'); $check->execute([$username]);
  if (!$check->fetch()) {
    $n = student_number($pdo); $first=$firstNames[($i-1)%count($firstNames)]; $last=$lastNames[($i*3)%count($lastNames)];
    $pdo->prepare("INSERT INTO users(student_number,username,password_hash,first_name,last_name,age,gender,role) VALUES(?,?,?,?,?,?,?,'student')")
      ->execute([$n,$username,password_hash('Student123',PASSWORD_DEFAULT),$first,$last,18+($i%8),$i%2?'Female':'Male']);
  }
}
echo "SnoozeStudy setup complete. Five admins and up to 200 demo students are ready.\n";
