<?php

declare(strict_types=1);

require_once __DIR__ . '/auth-guard.php';
header('Content-Type: application/json; charset=utf-8');

function student_access_response(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['view'] ?? '') === 'roster') {
        $classCode = strtoupper(trim((string) ($_GET['class_code'] ?? '')));
        if (!preg_match('/^[A-Z0-9]{6}$/', $classCode)) {
            student_access_response(['error' => 'Enter the six-character class code.'], 422);
        }

        try {
            if (random_int(1, 100) === 1) {
                db()->prepare(
                    'DELETE FROM classroom_join_attempts WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)'
                )->execute();
            }

            $rosterClientHash = hash(
                'sha256',
                (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . "\0roster"
            );
            $attemptCount = db()->prepare(
                'SELECT COUNT(*) FROM classroom_join_attempts
                 WHERE client_hash = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)'
            );
            $attemptCount->execute([$rosterClientHash]);
            if ((int) $attemptCount->fetchColumn() >= 300) {
                student_access_response(['error' => 'Too many tries from this device. Wait a little and try again.'], 429);
            }
            db()->prepare('INSERT INTO classroom_join_attempts (client_hash) VALUES (?)')
                ->execute([$rosterClientHash]);

            $requestedTeacherId = filter_var($_GET['teacher'] ?? null, FILTER_VALIDATE_INT);
            $classroom = db()->prepare(
                'SELECT c.section_id, c.teacher_id
                 FROM classroom_access_codes c
                 INNER JOIN users u ON u.id = c.teacher_id AND u.status = \'active\'
                 INNER JOIN sections sec ON sec.id = c.section_id AND sec.teacher_id = c.teacher_id
                 WHERE c.code_hash = ? AND c.closed_at IS NULL AND c.expires_at > NOW()
                   AND (? IS NULL OR c.teacher_id = ?)
                 LIMIT 1'
            );
            $classroom->execute([
                hash('sha256', $classCode),
                $requestedTeacherId ?: null,
                $requestedTeacherId ?: null,
            ]);
            $activeClassroom = $classroom->fetch();
            if (!$activeClassroom) {
                student_access_response(['error' => 'That classroom code is not active. Ask your teacher for help.'], 404);
            }

            $students = db()->prepare(
                'SELECT s.id, s.name
                 FROM students s
                 INNER JOIN student_access_pins p ON p.student_id = s.id
                 WHERE s.teacher_id = ? AND s.section_id = ? AND s.status <> \'inactive\'
                 ORDER BY s.name, s.id'
            );
            $students->execute([(int) $activeClassroom['teacher_id'], (int) $activeClassroom['section_id']]);
            student_access_response(['ok' => true, 'students' => $students->fetchAll()]);
        } catch (Throwable $exception) {
            error_log('Student classroom roster lookup failed: ' . $exception->getMessage());
            student_access_response(['error' => 'Unable to load the class list right now. Please try again.'], 500);
        }
    }

    header('Allow: GET, POST');
    student_access_response(['error' => 'Method not allowed.'], 405);
}

if (!csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
    student_access_response(['error' => 'Refresh the page and try again.'], 403);
}

$classCode = strtoupper(trim((string) ($_POST['class_code'] ?? '')));
$studentId = filter_var($_POST['student_id'] ?? null, FILTER_VALIDATE_INT);
$pin = trim((string) ($_POST['pin'] ?? ''));
if (!preg_match('/^[A-Z0-9]{6}$/', $classCode)
    || !$studentId
    || $studentId < 1
    || !preg_match('/^\d{6}$/', $pin)
) {
    student_access_response(['error' => 'Choose your name and enter the six-character class code and PIN.'], 422);
}

$pdo = db();
$clientHash = hash(
    'sha256',
    (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . "\0student\0" . $studentId
);

try {
    if (random_int(1, 100) === 1) {
        $pdo->prepare(
            'DELETE FROM classroom_join_attempts WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)'
        )->execute();
    }

    $attemptCount = $pdo->prepare(
        'SELECT COUNT(*) FROM classroom_join_attempts
         WHERE client_hash = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)'
    );
    $attemptCount->execute([$clientHash]);
    if ((int) $attemptCount->fetchColumn() >= 300) {
        student_access_response(['error' => 'Too many tries from this device. Wait a little and try again.'], 429);
    }

    $requestedTeacherId = filter_var($_POST['teacher_id'] ?? null, FILTER_VALIDATE_INT);
    $lookup = $pdo->prepare(
        'SELECT s.id, s.teacher_id, c.id AS classroom_id, p.pin_hash,
                s.active_session_token,
                (s.active_session_token IS NOT NULL AND s.active_session_seen_at > DATE_SUB(NOW(), INTERVAL 35 SECOND)) AS has_active_session,
                EXISTS(
                    SELECT 1 FROM student_reading_activity sra
                    WHERE sra.student_id = s.id AND sra.status = \'reading\'
                      AND sra.updated_at > DATE_SUB(NOW(), INTERVAL 35 SECOND)
                ) AS is_actively_reading
         FROM classroom_access_codes c
         INNER JOIN users u ON u.id = c.teacher_id AND u.status = \'active\'
         INNER JOIN sections sec ON sec.id = c.section_id AND sec.teacher_id = c.teacher_id
         INNER JOIN students s ON s.section_id = sec.id AND s.teacher_id = sec.teacher_id
         INNER JOIN student_access_pins p ON p.student_id = s.id
         WHERE c.code_hash = ? AND c.closed_at IS NULL AND c.expires_at > NOW()
           AND (? IS NULL OR c.teacher_id = ?)
           AND s.status <> \'inactive\' AND s.id = ?
         LIMIT 1'
    );
    $lookup->execute([
        hash('sha256', $classCode),
        $requestedTeacherId ?: null,
        $requestedTeacherId ?: null,
        $studentId,
    ]);
    $account = $lookup->fetch();

    if (!$account || !password_verify($pin, (string) $account['pin_hash'])) {
        $pdo->prepare('INSERT INTO classroom_join_attempts (client_hash) VALUES (?)')
            ->execute([$clientHash]);
        student_access_response([
            'error' => 'That class code, name, or PIN is not correct, or the classroom is closed.',
        ], 401);
    }

    $currentSessionToken = (string) ($_SESSION['readpilot_student']['session_token'] ?? '');
    $sameDevice = $currentSessionToken !== ''
        && !empty($account['active_session_token'])
        && hash_equals((string) $account['active_session_token'], $currentSessionToken);

    if (!$sameDevice && (!empty($account['has_active_session']) || !empty($account['is_actively_reading']))) {
        student_access_response([
            'error' => 'This student is already active or conducting a reading on another device. Please sign out or finish there first.',
        ], 409);
    }

    $sessionToken = bin2hex(random_bytes(24));
    $pdo->prepare(
        'UPDATE students
         SET active_session_token = ?, active_session_seen_at = NOW()
         WHERE id = ?'
    )->execute([$sessionToken, (int) $account['id']]);

    session_regenerate_id(true);
    $_SESSION = [];
    $_SESSION['readpilot_student'] = [
        'id' => (int) $account['id'],
        'classroom_id' => (int) $account['classroom_id'],
        'class_code' => $classCode,
        'session_token' => $sessionToken,
    ];

    student_access_response(['ok' => true]);
} catch (Throwable $exception) {
    error_log('Student classroom sign-in failed: ' . $exception->getMessage());
    student_access_response(['error' => 'Unable to join the classroom right now. Please try again.'], 500);
}
