<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    if (PHP_SAPI !== 'cli') {
        $handler = new class implements SessionHandlerInterface {
            public function open(string $path, string $name): bool { return true; }
            public function close(): bool { return true; }
            public function read(string $id): string|false {
                try {
                    $stmt = db()->prepare('SELECT data FROM php_sessions WHERE id = ? LIMIT 1');
                    $stmt->execute([$id]);
                    $data = $stmt->fetchColumn();
                    return $data === false ? '' : (string) $data;
                } catch (Throwable $e) {
                    return '';
                }
            }
            public function write(string $id, string $data): bool {
                try {
                    $stmt = db()->prepare(
                        'INSERT INTO php_sessions (id, data, updated_at) VALUES (?, ?, ?)
                         ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = VALUES(updated_at)'
                    );
                    return $stmt->execute([$id, $data, time()]);
                } catch (Throwable $e) {
                    return false;
                }
            }
            public function destroy(string $id): bool {
                try {
                    return db()->prepare('DELETE FROM php_sessions WHERE id = ?')->execute([$id]);
                } catch (Throwable $e) {
                    return false;
                }
            }
            public function gc(int $max_lifetime): int|false {
                try {
                    $stmt = db()->prepare('DELETE FROM php_sessions WHERE updated_at < ?');
                    $stmt->execute([time() - $max_lifetime]);
                    return $stmt->rowCount();
                } catch (Throwable $e) {
                    return false;
                }
            }
        };
        session_set_save_handler($handler, true);
    }
    ini_set('session.gc_maxlifetime', '86400');
    session_set_cookie_params([
        'lifetime' => 86400,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');

if (isset($_GET['keepalive']) && basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === 'auth-guard.php') {
    $_SESSION['last_keepalive'] = time();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => !empty($_SESSION['readpilot_user'])]);
    exit;
}

function log_audit(PDO $pdo, ?int $userId, string $action, string $details): void
{
    try {
        $pdo->prepare('INSERT INTO audit_logs (user_id, action, details) VALUES (?, ?, ?)')
            ->execute([
                $userId,
                mb_substr($action, 0, 80, 'UTF-8'),
                mb_substr($details, 0, 500, 'UTF-8'),
            ]);
    } catch (Throwable $e) {
        error_log('Audit log write failed: ' . $e->getMessage());
    }
}

function current_user(): ?array
{
    static $loaded = false;
    static $user = null;

    if ($loaded) {
        return $user;
    }

    $loaded = true;
    $user = $_SESSION['readpilot_user'] ?? null;
    if (!$user || empty($user['id'])) {
        return $user;
    }

    $statement = db()->prepare('SELECT full_name, profile_image FROM users WHERE id = ? LIMIT 1');
    $statement->execute([(int) $user['id']]);
    $account = $statement->fetch();

    if ($account) {
        $user['full_name'] = (string) $account['full_name'];
        $user['profile_image'] = (string) ($account['profile_image'] ?? '');
        $_SESSION['readpilot_user']['full_name'] = $user['full_name'];
        $_SESSION['readpilot_user']['profile_image'] = $user['profile_image'];
    }

    return $user;
}

function current_student(): ?array
{
    static $loaded = false;
    static $student = null;

    if ($loaded) {
        return $student;
    }

    $loaded = true;
    if (!empty($_SESSION['readpilot_user'])) {
        return null;
    }

    $sessionStudent = $_SESSION['readpilot_student'] ?? null;
    if (!is_array($sessionStudent) || empty($sessionStudent['id']) || empty($sessionStudent['classroom_id'])) {
        return null;
    }

    $statement = db()->prepare(
        'SELECT s.id, s.teacher_id, s.section_id, s.name, s.status,
                s.active_session_token, sec.name AS section_name
         FROM students s
         INNER JOIN sections sec ON sec.id = s.section_id AND sec.teacher_id = s.teacher_id
         INNER JOIN classroom_access_codes c
           ON c.id = ? AND c.teacher_id = s.teacher_id AND c.section_id = s.section_id
         INNER JOIN users u ON u.id = c.teacher_id AND u.status = \'active\'
         WHERE s.id = ? AND s.status <> \'inactive\'
           AND c.expires_at > NOW()
         LIMIT 1'
    );
    $statement->execute([(int) $sessionStudent['classroom_id'], (int) $sessionStudent['id']]);
    $student = $statement->fetch() ?: null;

    $sessionToken = (string) ($sessionStudent['session_token'] ?? '');
    if (
        !$student
        || $sessionToken === ''
        || empty($student['active_session_token'])
        || !hash_equals((string) $student['active_session_token'], $sessionToken)
    ) {
        unset($_SESSION['readpilot_student']);
        return null;
    }

    db()->prepare('UPDATE students SET active_session_seen_at = NOW() WHERE id = ?')
        ->execute([(int) $student['id']]);
    unset($student['active_session_token']);

    return $student;
}

function csrf_token(): string
{
    if (!isset($_SESSION['readpilot_csrf_token'])) {
        $_SESSION['readpilot_csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['readpilot_csrf_token'];
}

function csrf_token_is_valid(mixed $token): bool
{
    $expected = (string) ($_SESSION['readpilot_csrf_token'] ?? '');
    return $expected !== '' && is_string($token) && hash_equals($expected, $token);
}

function require_role(string $role): void
{
    $user = current_user();
    if (!$user || $user['role'] !== $role) {
        header('Location: login.php');
        exit;
    }
}

function require_teacher(): void
{
    require_role('teacher');
}

function require_student(): void
{
    if (!current_student()) {
        header('Location: student-join.php');
        exit;
    }
}

function require_reader(): void
{
    $user = current_user();
    if (($user['role'] ?? '') === 'teacher' || current_student()) {
        return;
    }

    header('Location: login.php');
    exit;
}

function require_admin(): void
{
    require_role('admin');
}

function redirect_for_role(string $role): void
{
    header('Location: ' . ($role === 'admin' ? 'admin.php' : 'index.php'));
    exit;
}
