<?php
// Main REST API. Angular sends JSON requests to this file.
require __DIR__.'/config.php';
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$data = input();

if ($action === 'register' && $method === 'POST') {
    $required = ['username','password','first_name','last_name'];
    foreach ($required as $field) if (empty($data[$field])) respond(['message'=>"$field is required."], 422);
    if (!preg_match('/^(?=.*[A-Z])(?=.*\d).{8,}$/', $data['password'])) respond(['message'=>'Password must be at least 8 characters and contain one uppercase letter and one number.'], 422);
    $check = $pdo->prepare('SELECT id FROM users WHERE username=?'); $check->execute([$data['username']]); if ($check->fetch()) respond(['message'=>'Username is already taken.'], 409);
    $number = student_number($pdo);
    $stmt = $pdo->prepare("INSERT INTO users (student_number,username,password_hash,first_name,last_name,age,gender,role) VALUES (?,?,?,?,?,?,?,'student')");
    $stmt->execute([$number,$data['username'],password_hash($data['password'], PASSWORD_DEFAULT),$data['first_name'],$data['last_name'],$data['age'] ?: null,$data['gender'] ?: null]);
    respond(['message'=>'Registration successful. Your student ID is STU-'.str_pad((string)$number,5,'0',STR_PAD_LEFT).'.']);
}
if ($action === 'login' && $method === 'POST') {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username=?'); $stmt->execute([$data['username'] ?? '']); $user = $stmt->fetch();
    if (!$user || !password_verify($data['password'] ?? '', $user['password_hash'])) respond(['message'=>'Incorrect username or password.'], 401);
    $token = bin2hex(random_bytes(32));
    $pdo->prepare('INSERT INTO api_tokens (user_id,token_hash) VALUES (?,?)')->execute([$user['id'],hash('sha256',$token)]);
    unset($user['password_hash']);
    respond(['token'=>$token,'user'=>$user]);
}
$user = current_user();
if ($action === 'logout' && $method === 'POST') { $pdo->prepare('DELETE FROM api_tokens WHERE token_hash=?')->execute([hash('sha256', preg_replace('/^Bearer\s+/','',$_SERVER['HTTP_AUTHORIZATION'] ?? '') )]); respond(['message'=>'Logged out.']); }
if ($action === 'me' && $method === 'GET') respond(['user'=>$user]);

if ($action === 'accounts') {
    require_admin($user);
    if ($method === 'GET') {
        $rows = $pdo->query("SELECT id,student_number,username,first_name,last_name,age,gender,role,created_at FROM users WHERE role='student' ORDER BY student_number")->fetchAll();
        foreach ($rows as &$row) $row['student_id'] = 'STU-'.str_pad((string)$row['student_number'],5,'0',STR_PAD_LEFT);
        respond(['accounts'=>$rows,'total'=>count($rows)]);
    }
    $id = (int)($_GET['id'] ?? 0);
    if ($method === 'PUT') {
        $stmt=$pdo->prepare("UPDATE users SET first_name=?,last_name=?,username=?,age=?,gender=? WHERE id=? AND role='student'");
        $stmt->execute([$data['first_name'],$data['last_name'],$data['username'],$data['age'] ?: null,$data['gender'] ?: null,$id]); respond(['message'=>'Account updated.']);
    }
    if ($method === 'DELETE') { $pdo->prepare("DELETE FROM users WHERE id=? AND role='student'")->execute([$id]); respond(['message'=>'Account deleted.']); }
}
if ($action === 'tasks') {
    require_student($user);
    if ($method === 'GET') { $s=$pdo->prepare('SELECT * FROM tasks WHERE user_id=? ORDER BY deadline'); $s->execute([$user['id']]); respond(['tasks'=>$s->fetchAll()]); }
    if ($method === 'POST') {
        $s=$pdo->prepare('INSERT INTO tasks(user_id,subject,task_name,difficulty,deadline,estimated_hours,status) VALUES(?,?,?,?,?,?,?)');
        $s->execute([$user['id'],$data['subject'],$data['task_name'],$data['difficulty'],$data['deadline'],$data['estimated_hours'],$data['status'] ?? 'Pending']); respond(['message'=>'Task added.']);
    }
    $id=(int)($_GET['id'] ?? 0);
    if ($method === 'PUT') { $s=$pdo->prepare('UPDATE tasks SET subject=?,task_name=?,difficulty=?,deadline=?,estimated_hours=?,status=? WHERE id=? AND user_id=?'); $s->execute([$data['subject'],$data['task_name'],$data['difficulty'],$data['deadline'],$data['estimated_hours'],$data['status'],$id,$user['id']]); respond(['message'=>'Task updated.']); }
    if ($method === 'DELETE') { $pdo->prepare('DELETE FROM tasks WHERE id=? AND user_id=?')->execute([$id,$user['id']]); respond(['message'=>'Task deleted.']); }
}
if ($action === 'sleep') {
    require_student($user);
    if ($method === 'GET') { $s=$pdo->prepare('SELECT * FROM sleep_logs WHERE user_id=? ORDER BY sleep_date DESC'); $s->execute([$user['id']]); respond(['logs'=>$s->fetchAll()]); }
    if ($method === 'POST') {
        $start=strtotime($data['sleep_date'].' '.$data['bedtime']); $end=strtotime($data['sleep_date'].' '.$data['wake_time']); if ($end <= $start) $end += 86400;
        $duration=round(($end-$start)/3600,2);
        $s=$pdo->prepare('INSERT INTO sleep_logs(user_id,sleep_date,bedtime,wake_time,duration_hours) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE bedtime=VALUES(bedtime),wake_time=VALUES(wake_time),duration_hours=VALUES(duration_hours)');
        $s->execute([$user['id'],$data['sleep_date'],$data['bedtime'],$data['wake_time'],$duration]); respond(['message'=>'Sleep record saved.','duration_hours'=>$duration]);
    }
    if ($method === 'DELETE') { $pdo->prepare('DELETE FROM sleep_logs WHERE id=? AND user_id=?')->execute([(int)($_GET['id'] ?? 0),$user['id']]); respond(['message'=>'Sleep record deleted.']); }
}
if ($action === 'dashboard' && $method === 'GET') {
    require_student($user);
    $s=$pdo->prepare("SELECT COUNT(*) total, SUM(status='Completed') completed, COALESCE(SUM(estimated_hours),0) study_hours FROM tasks WHERE user_id=? AND deadline >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)"); $s->execute([$user['id']]); $task=$s->fetch();
    $s=$pdo->prepare('SELECT duration_hours FROM sleep_logs WHERE user_id=? ORDER BY sleep_date DESC LIMIT 1'); $s->execute([$user['id']]); $sleep=$s->fetchColumn();
    $s=$pdo->prepare('SELECT * FROM tasks WHERE user_id=? ORDER BY created_at DESC LIMIT 5'); $s->execute([$user['id']]);
    respond(['stats'=>['total_tasks'=>(int)$task['total'],'completed'=>(int)$task['completed'],'study_hours'=>(float)$task['study_hours'],'sleep_hours'=>$sleep === false ? 0 : (float)$sleep],'recent_tasks'=>$s->fetchAll()]);
}
if ($action === 'history' && $method === 'GET') { require_student($user); $s=$pdo->prepare('SELECT sleep_date,bedtime,wake_time,duration_hours FROM sleep_logs WHERE user_id=? ORDER BY sleep_date DESC LIMIT 60'); $s->execute([$user['id']]); respond(['sleep_history'=>$s->fetchAll()]); }
if ($action === 'profile') {
    require_student($user);
    if ($method === 'PUT') { $s=$pdo->prepare('UPDATE users SET first_name=?,last_name=?,age=?,gender=? WHERE id=?'); $s->execute([$data['first_name'],$data['last_name'],$data['age'] ?: null,$data['gender'] ?: null,$user['id']]); respond(['message'=>'Profile updated.']); }
}
if ($action === 'analytics' && $method === 'GET') {
    require_student($user);
    $s=$pdo->prepare("SELECT DATE_FORMAT(t.deadline,'%a') day_label, SUM(t.estimated_hours) study_hours FROM tasks t WHERE t.user_id=? AND t.deadline >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY t.deadline ORDER BY t.deadline"); $s->execute([$user['id']]); $study=$s->fetchAll();
    $s=$pdo->prepare('SELECT sleep_date, duration_hours FROM sleep_logs WHERE user_id=? AND sleep_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) ORDER BY sleep_date'); $s->execute([$user['id']]); respond(['study'=>$study,'sleep'=>$s->fetchAll()]);
}
respond(['message'=>'Unknown API action.'],404);
