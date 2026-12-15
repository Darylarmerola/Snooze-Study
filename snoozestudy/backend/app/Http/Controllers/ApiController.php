<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use PDO;
use Throwable;

class ApiController extends Controller
{
    /** Return a PDO connection using the database values from the Lumen .env file. */
    private function database(): PDO
    {
        return app('db')->connection()->getPdo();
    }

    /** Send a consistent JSON response to the Angular application. */
    private function send(array $payload, int $status = 200)
    {
        return response()->json($payload, $status);
    }

    /** Read the current user from the hashed bearer token. */
    private function authenticatedUser(Request $request): ?array
    {
        $header = $request->header('Authorization', '');
        if (!preg_match('/Bearer\s+(\S+)/', $header, $matches)) {
            return null;
        }

        $statement = $this->database()->prepare(
            'SELECT u.id,u.username,u.first_name,u.last_name,u.age,u.gender,u.role,u.student_number
             FROM api_tokens t JOIN users u ON u.id=t.user_id WHERE t.token_hash=?'
        );
        $statement->execute([hash('sha256', $matches[1])]);
        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** Enforce role access before allowing a protected operation. */
    private function hasRole(?array $user, string $role): bool
    {
        return $user !== null && $user['role'] === $role;
    }

    /** Allocate the lowest unused student number, so deleted numbers can be reused. */
    private function nextStudentNumber(PDO $pdo): int
    {
        $numbers = $pdo->query("SELECT student_number FROM users WHERE role='student' AND student_number IS NOT NULL ORDER BY student_number")
            ->fetchAll(PDO::FETCH_COLUMN);
        $next = 1;
        foreach ($numbers as $number) {
            if ((int) $number === $next) {
                $next++;
            } elseif ((int) $number > $next) {
                break;
            }
        }
        return $next;
    }

    /** Main API dispatcher. The action query parameter is retained for compatibility. */
    public function handle(Request $request)
    {
        date_default_timezone_set(env('APP_TIMEZONE', 'Asia/Manila'));
        $action = (string) $request->query('action', '');
        $method = $request->method();
        $data = $request->json()->all();
        if (empty($data)) $data = $request->all();

        try {
            // Keep connection failures inside the API error handler so the client
            // receives a JSON response instead of an unhandled PHP error page.
            $pdo = $this->database();

            // Simple diagnostic endpoint: confirms the API and database are reachable.
            if ($action === 'health' && $method === 'GET') {
                $pdo->query('SELECT 1');
                return $this->send(['status' => 'ok', 'database' => 'connected']);
            }

            // Public registration endpoint: only student accounts can be registered here.
            if ($action === 'register' && $method === 'POST') {
                foreach (['username', 'password', 'first_name', 'last_name'] as $field) {
                    if (empty($data[$field])) return $this->send(['message' => "$field is required."], 422);
                }
                if (!preg_match('/^(?=.*[A-Z])(?=.*\d).{8,}$/', $data['password'])) {
                    return $this->send(['message' => 'Password must be at least 8 characters and contain one uppercase letter and one number.'], 422);
                }
                $check = $pdo->prepare('SELECT id FROM users WHERE username=?');
                $check->execute([$data['username']]);
                if ($check->fetch()) return $this->send(['message' => 'Username is already taken.'], 409);

                $number = $this->nextStudentNumber($pdo);
                $insert = $pdo->prepare("INSERT INTO users(student_number,username,password_hash,first_name,last_name,age,gender,role) VALUES(?,?,?,?,?,?,?,'student')");
                $insert->execute([$number, $data['username'], password_hash($data['password'], PASSWORD_DEFAULT), $data['first_name'], $data['last_name'], ($data['age'] ?? null) ?: null, ($data['gender'] ?? null) ?: null]);
                return $this->send(['message' => 'Registration successful. Your student ID is STU-'.str_pad((string) $number, 5, '0', STR_PAD_LEFT).'.']);
            }

            // Login creates a random bearer token but stores only its SHA-256 hash.
            if ($action === 'login' && $method === 'POST') {
                $statement = $pdo->prepare('SELECT * FROM users WHERE username=?');
                $statement->execute([$data['username'] ?? '']);
                $user = $statement->fetch(PDO::FETCH_ASSOC);
                if (!$user || !password_verify($data['password'] ?? '', $user['password_hash'])) {
                    return $this->send(['message' => 'Incorrect username or password.'], 401);
                }
                $token = bin2hex(random_bytes(32));
                $pdo->prepare('INSERT INTO api_tokens(user_id,token_hash) VALUES(?,?)')->execute([$user['id'], hash('sha256', $token)]);
                unset($user['password_hash']);
                return $this->send(['token' => $token, 'user' => $user]);
            }

            $user = $this->authenticatedUser($request);
            if (!$user) return $this->send(['message' => 'Please log in or your session has expired.'], 401);

            if ($action === 'logout' && $method === 'POST') {
                $header = $request->header('Authorization', '');
                preg_match('/Bearer\s+(\S+)/', $header, $matches);
                if (!empty($matches[1])) $pdo->prepare('DELETE FROM api_tokens WHERE token_hash=?')->execute([hash('sha256', $matches[1])]);
                return $this->send(['message' => 'Logged out.']);
            }
            if ($action === 'me' && $method === 'GET') return $this->send(['user' => $user]);

            // Admin dashboard returns totals only; the account list is on its own page.
            if ($action === 'dashboard' && $method === 'GET' && $this->hasRole($user, 'admin')) {
                $students = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
                $admins = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
                return $this->send(['stats' => ['students' => $students, 'admins' => $admins, 'total_accounts' => $students + $admins]]);
            }

            // Admin account list is paginated on the server (20 records per page).
            if ($action === 'accounts') {
                if (!$this->hasRole($user, 'admin')) return $this->send(['message' => 'Administrator access required.'], 403);
                if ($method === 'GET') {
                    $perPage = 20;
                    $page = max(1, (int) $request->query('page', 1));
                    $total = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
                    $lastPage = max(1, (int) ceil($total / $perPage));
                    $page = min($page, $lastPage);
                    $offset = ($page - 1) * $perPage;
                    $query = $pdo->prepare("SELECT id,student_number,username,first_name,last_name,age,gender,role,created_at FROM users WHERE role='student' ORDER BY student_number LIMIT :limit OFFSET :offset");
                    $query->bindValue(':limit', $perPage, PDO::PARAM_INT);
                    $query->bindValue(':offset', $offset, PDO::PARAM_INT);
                    $query->execute();
                    $rows = $query->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($rows as &$row) $row['student_id'] = 'STU-'.str_pad((string) $row['student_number'], 5, '0', STR_PAD_LEFT);
                    return $this->send(['accounts' => $rows, 'total' => $total, 'per_page' => $perPage, 'current_page' => $page, 'last_page' => $lastPage]);
                }
                $id = (int) $request->query('id', 0);
                if ($method === 'PUT') {
                    $update = $pdo->prepare("UPDATE users SET first_name=?,last_name=?,username=?,age=?,gender=? WHERE id=? AND role='student'");
                    try {
                        $update->execute([$data['first_name'] ?? '', $data['last_name'] ?? '', $data['username'] ?? '', $data['age'] ?: null, $data['gender'] ?: null, $id]);
                    } catch (Throwable $error) {
                        if ((string) $error->getCode() === '23000') return $this->send(['message' => 'That username is already in use.'], 409);
                        throw $error;
                    }
                    return $this->send(['message' => 'Account updated.']);
                }
                if ($method === 'DELETE') {
                    $pdo->prepare("DELETE FROM users WHERE id=? AND role='student'")->execute([$id]);
                    return $this->send(['message' => 'Account deleted.']);
                }
            }

            if ($action === 'tasks') {
                if (!$this->hasRole($user, 'student')) return $this->send(['message' => 'Student access required.'], 403);
                if ($method === 'GET') {
                    $query = $pdo->prepare('SELECT * FROM tasks WHERE user_id=? ORDER BY deadline,created_at DESC');
                    $query->execute([$user['id']]);
                    return $this->send(['tasks' => $query->fetchAll(PDO::FETCH_ASSOC)]);
                }
                if ($method === 'POST') {
                    foreach (['subject', 'task_name', 'deadline', 'estimated_hours'] as $field) {
                        if (!isset($data[$field]) || trim((string) $data[$field]) === '') {
                            return $this->send(['message' => ucfirst(str_replace('_', ' ', $field)).' is required.'], 422);
                        }
                    }
                    if (!is_numeric($data['estimated_hours']) || (float) $data['estimated_hours'] <= 0) {
                        return $this->send(['message' => 'Estimated study hours must be greater than zero.'], 422);
                    }
                    $difficulty = $data['difficulty'] ?? 'Medium';
                    if (!in_array($difficulty, ['Easy', 'Medium', 'Hard'], true)) {
                        return $this->send(['message' => 'Choose a valid task difficulty.'], 422);
                    }
                    $status = $data['status'] ?? 'Pending';
                    if (!in_array($status, ['Pending', 'In Progress', 'Completed'], true)) $status = 'Pending';
                    $insert = $pdo->prepare('INSERT INTO tasks(user_id,subject,task_name,difficulty,deadline,estimated_hours,status) VALUES(?,?,?,?,?,?,?)');
                    $insert->execute([$user['id'], trim($data['subject']), trim($data['task_name']), $difficulty, $data['deadline'], (float) $data['estimated_hours'], $status]);
                    return $this->send(['message' => 'Task added.']);
                }
                $id = (int) $request->query('id', 0);
                if ($method === 'PUT') {
                    $update = $pdo->prepare('UPDATE tasks SET subject=?,task_name=?,difficulty=?,deadline=?,estimated_hours=?,status=? WHERE id=? AND user_id=?');
                    $update->execute([$data['subject'], $data['task_name'], $data['difficulty'], $data['deadline'], $data['estimated_hours'], $data['status'], $id, $user['id']]);
                    return $this->send(['message' => 'Task updated.']);
                }
                if ($method === 'DELETE') {
                    $pdo->prepare('DELETE FROM tasks WHERE id=? AND user_id=?')->execute([$id, $user['id']]);
                    return $this->send(['message' => 'Task deleted.']);
                }
            }

            if ($action === 'sleep') {
                if (!$this->hasRole($user, 'student')) return $this->send(['message' => 'Student access required.'], 403);
                if ($method === 'GET') {
                    $query = $pdo->prepare('SELECT * FROM sleep_logs WHERE user_id=? ORDER BY sleep_date DESC');
                    $query->execute([$user['id']]);
                    return $this->send(['logs' => $query->fetchAll(PDO::FETCH_ASSOC)]);
                }
                if ($method === 'POST') {
                    $start = strtotime($data['sleep_date'].' '.$data['bedtime']);
                    $end = strtotime($data['sleep_date'].' '.$data['wake_time']);
                    if ($end <= $start) $end += 86400;
                    $duration = round(($end - $start) / 3600, 2);
                    $save = $pdo->prepare('INSERT INTO sleep_logs(user_id,sleep_date,bedtime,wake_time,duration_hours) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE bedtime=VALUES(bedtime),wake_time=VALUES(wake_time),duration_hours=VALUES(duration_hours)');
                    $save->execute([$user['id'], $data['sleep_date'], $data['bedtime'], $data['wake_time'], $duration]);
                    return $this->send(['message' => 'Sleep record saved.', 'duration_hours' => $duration]);
                }
                if ($method === 'DELETE') {
                    $pdo->prepare('DELETE FROM sleep_logs WHERE id=? AND user_id=?')->execute([(int) $request->query('id', 0), $user['id']]);
                    return $this->send(['message' => 'Sleep record deleted.']);
                }
            }

            if ($action === 'dashboard' && $method === 'GET') {
                if (!$this->hasRole($user, 'student')) return $this->send(['message' => 'Student access required.'], 403);
                $summary = $pdo->prepare("SELECT COUNT(*) total, COALESCE(SUM(status='Completed'),0) completed, COALESCE(SUM(estimated_hours),0) study_hours FROM tasks WHERE user_id=? AND deadline >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND deadline <= CURDATE()");
                $summary->execute([$user['id']]);
                $taskStats = $summary->fetch(PDO::FETCH_ASSOC);
                $sleep = $pdo->prepare('SELECT duration_hours FROM sleep_logs WHERE user_id=? ORDER BY sleep_date DESC LIMIT 1');
                $sleep->execute([$user['id']]);
                $recent = $pdo->prepare('SELECT * FROM tasks WHERE user_id=? ORDER BY created_at DESC LIMIT 5');
                $recent->execute([$user['id']]);

                // Build seven daily values so the chart always has a full Monday-Sunday axis.
                $weeklyQuery = $pdo->prepare("SELECT deadline, SUM(estimated_hours) study_hours FROM tasks WHERE user_id=? AND deadline BETWEEN DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY) AND DATE_ADD(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 6 DAY) GROUP BY deadline ORDER BY deadline");
                $weeklyQuery->execute([$user['id']]);
                $weeklyRows = $weeklyQuery->fetchAll(PDO::FETCH_ASSOC);
                $byDate = [];
                foreach ($weeklyRows as $row) $byDate[$row['deadline']] = (float) $row['study_hours'];
                $monday = new \DateTime('monday this week');
                $weeklyStudy = [];
                for ($day = 0; $day < 7; $day++) {
                    $date = (clone $monday)->modify("+$day days");
                    $key = $date->format('Y-m-d');
                    $weeklyStudy[] = ['date' => $key, 'day_label' => $date->format('D'), 'study_hours' => $byDate[$key] ?? 0];
                }
                return $this->send([
                    'stats' => ['total_tasks' => (int) $taskStats['total'], 'completed' => (int) $taskStats['completed'], 'study_hours' => (float) $taskStats['study_hours'], 'sleep_hours' => (float) ($sleep->fetchColumn() ?: 0)],
                    'recent_tasks' => $recent->fetchAll(PDO::FETCH_ASSOC),
                    'weekly_study' => $weeklyStudy,
                ]);
            }

            if ($action === 'history' && $method === 'GET') {
                if (!$this->hasRole($user, 'student')) return $this->send(['message' => 'Student access required.'], 403);
                $query = $pdo->prepare('SELECT sleep_date,bedtime,wake_time,duration_hours FROM sleep_logs WHERE user_id=? ORDER BY sleep_date DESC LIMIT 60');
                $query->execute([$user['id']]);
                return $this->send(['sleep_history' => $query->fetchAll(PDO::FETCH_ASSOC)]);
            }

            if ($action === 'profile' && $method === 'PUT') {
                if (!$this->hasRole($user, 'student')) return $this->send(['message' => 'Student access required.'], 403);
                $update = $pdo->prepare('UPDATE users SET first_name=?,last_name=?,age=?,gender=? WHERE id=?');
                $update->execute([$data['first_name'], $data['last_name'], $data['age'] ?: null, $data['gender'] ?: null, $user['id']]);
                return $this->send(['message' => 'Profile updated.']);
            }

            if ($action === 'analytics' && $method === 'GET') {
                if (!$this->hasRole($user, 'student')) return $this->send(['message' => 'Student access required.'], 403);
                $study = $pdo->prepare("SELECT DATE_FORMAT(deadline,'%a') day_label, deadline, SUM(estimated_hours) study_hours FROM tasks WHERE user_id=? AND deadline >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND deadline <= CURDATE() GROUP BY deadline ORDER BY deadline");
                $study->execute([$user['id']]);
                $sleep = $pdo->prepare('SELECT sleep_date,duration_hours FROM sleep_logs WHERE user_id=? AND sleep_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) ORDER BY sleep_date');
                $sleep->execute([$user['id']]);
                return $this->send(['study' => $study->fetchAll(PDO::FETCH_ASSOC), 'sleep' => $sleep->fetchAll(PDO::FETCH_ASSOC)]);
            }

            return $this->send(['message' => 'Unknown API action.'], 404);
        } catch (Throwable $error) {
            // Keep detailed errors in the server log, not in the public API response.
            error_log($error->getMessage());
            return $this->send(['message' => 'The server could not complete the request. Check the Lumen log for details.'], 500);
        }
    }
}
