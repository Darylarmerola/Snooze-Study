<?php
// Shared configuration: database connection, timezone, and CORS settings.
declare(strict_types=1);
date_default_timezone_set('Asia/Manila');

const DB_HOST = '127.0.0.1';
const DB_NAME = 'snoozestudy';
const DB_USER = 'root';
const DB_PASS = ''; // Change this if your MySQL root account has a password.

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:4200');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
// Check the request method safely.
// The default GET value prevents warnings when running PHP through CMD.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}
function input(): array {
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}
function respond($data, int $status = 200): never {
    http_response_code($status); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit;
}
function current_user(): array {
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/Bearer\s+(\S+)/', $header, $matches)) respond(['message'=>'Please log in.'], 401);
    $stmt = db()->prepare('SELECT u.id,u.username,u.first_name,u.last_name,u.age,u.gender,u.role,u.student_number FROM api_tokens t JOIN users u ON u.id=t.user_id WHERE t.token_hash=?');
    $stmt->execute([hash('sha256', $matches[1])]);
    $user = $stmt->fetch();
    if (!$user) respond(['message'=>'Your session has expired. Please log in again.'], 401);
    return $user;
}
function require_admin(array $user): void { if ($user['role'] !== 'admin') respond(['message'=>'Administrator access required.'], 403); }
function require_student(array $user): void { if ($user['role'] !== 'student') respond(['message'=>'Student access required.'], 403); }
function student_number(PDO $pdo): int {
    // Reuse the lowest available student number after an account is deleted.
    $used = $pdo->query("SELECT student_number FROM users WHERE role='student' AND student_number IS NOT NULL ORDER BY student_number")->fetchAll(PDO::FETCH_COLUMN);
    $next = 1;
    foreach ($used as $number) { if ((int)$number === $next) $next++; else if ((int)$number > $next) break; }
    return $next;
}
