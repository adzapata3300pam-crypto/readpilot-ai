<?php

declare(strict_types=1);

require_once __DIR__ . '/auth-guard.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

function classroom_response(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

try {
    $user = current_user();
    if (!$user || ($user['role'] ?? '') !== 'teacher') {
        classroom_response(['error' => 'Sign in as a teacher to manage classroom access.'], 401);
    }

    $pdo = db();
    $teacherId = (int) $user['id'];

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if (($_GET['view'] ?? '') === 'activity') {
            $sectionId = filter_var($_GET['section_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$sectionId || $sectionId < 1) {
                classroom_response(['error' => 'Choose a section first.'], 422);
            }

            $section = $pdo->prepare(
                'SELECT id FROM sections WHERE id = ? AND teacher_id = ? LIMIT 1'
            );
            $section->execute([$sectionId, $teacherId]);
            if (!$section->fetchColumn()) {
                classroom_response(['error' => 'Section not found.'], 404);
            }

            $activity = $pdo->prepare(
                'SELECT s.id, s.name,
                        CASE
                          WHEN a.status = \'reading\' AND a.updated_at >= DATE_SUB(NOW(), INTERVAL 2 MINUTE) THEN \'reading\'
                          WHEN a.status = \'completed\' AND a.completed_at >= DATE_SUB(NOW(), INTERVAL 1 DAY) THEN \'completed\'
                          ELSE \'idle\'
                        END AS activity_status,
                        CASE
                          WHEN (a.status = \'reading\' AND a.updated_at >= DATE_SUB(NOW(), INTERVAL 2 MINUTE))
                            OR (a.status = \'completed\' AND a.completed_at >= DATE_SUB(NOW(), INTERVAL 1 DAY))
                          THEN r.title
                          ELSE NULL
                        END AS book,
                        a.updated_at
                 FROM students s
                 LEFT JOIN student_reading_activity a
                   ON a.student_id = s.id AND a.teacher_id = s.teacher_id AND a.section_id = s.section_id
                 LEFT JOIN resources r ON r.id = a.resource_id
                 WHERE s.teacher_id = ? AND s.section_id = ? AND s.status <> \'inactive\'
                 ORDER BY s.name'
            );
            $activity->execute([$teacherId, $sectionId]);
            classroom_response(['activity' => $activity->fetchAll()]);
        }

        $sections = $pdo->prepare(
            'SELECT id, name FROM sections WHERE teacher_id = ? ORDER BY name'
        );
        $sections->execute([$teacherId]);

        $activeCodes = $pdo->prepare(
            'SELECT c.id, c.section_id, c.expires_at
             FROM classroom_access_codes c
             WHERE c.teacher_id = ? AND c.closed_at IS NULL AND c.expires_at > NOW()'
        );
        $activeCodes->execute([$teacherId]);

        $students = $pdo->prepare(
            'SELECT s.id, s.section_id, s.name, s.status,
                    CASE WHEN p.student_id IS NULL THEN 0 ELSE 1 END AS has_pin
             FROM students s
             LEFT JOIN student_access_pins p ON p.student_id = s.id
             WHERE s.teacher_id = ?
             ORDER BY s.section_id, s.name, s.id'
        );
        $students->execute([$teacherId]);

        classroom_response([
            'sections' => $sections->fetchAll(),
            'active_classrooms' => $activeCodes->fetchAll(),
            'students' => $students->fetchAll(),
            'csrf_token' => csrf_token(),
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: GET, POST');
        classroom_response(['error' => 'Method not allowed.'], 405);
    }

    if (!csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
        classroom_response(['error' => 'Your page expired. Refresh and try again.'], 403);
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'generate_section_pins') {
        $sectionId = filter_var($_POST['section_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$sectionId || $sectionId < 1) {
            classroom_response(['error' => 'Choose a section first.'], 422);
        }

        $pdo->beginTransaction();
        $section = $pdo->prepare(
            'SELECT id FROM sections WHERE id = ? AND teacher_id = ? LIMIT 1 FOR UPDATE'
        );
        $section->execute([$sectionId, $teacherId]);
        if (!$section->fetchColumn()) {
            $pdo->rollBack();
            classroom_response(['error' => 'Section not found.'], 404);
        }

        $students = $pdo->prepare(
            'SELECT id, name FROM students
             WHERE teacher_id = ? AND section_id = ? AND status <> \'inactive\'
             ORDER BY name, id FOR UPDATE'
        );
        $students->execute([$teacherId, $sectionId]);
        $roster = $students->fetchAll();
        if (!$roster) {
            $pdo->rollBack();
            classroom_response(['error' => 'There are no active students in this section.'], 422);
        }

        $savePin = $pdo->prepare(
            'INSERT INTO student_access_pins (student_id, pin_hash)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE pin_hash = VALUES(pin_hash), updated_at = CURRENT_TIMESTAMP'
        );
        $generatedPins = [];
        $usedPins = [];
        foreach ($roster as $student) {
            do {
                $pin = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            } while (isset($usedPins[$pin]));
            $usedPins[$pin] = true;
            $pinHash = password_hash($pin, PASSWORD_DEFAULT);
            if (!is_string($pinHash)) {
                throw new RuntimeException('Unable to hash student access PIN.');
            }
            $savePin->execute([(int) $student['id'], $pinHash]);
            $generatedPins[] = [
                'student_id' => (int) $student['id'],
                'name' => (string) $student['name'],
                'pin' => $pin,
            ];
        }

        $pdo->commit();
        log_audit($pdo, $teacherId, 'classroom_pins_generated', 'Generated ' . count($generatedPins) . ' student PIN(s) for section #' . $sectionId);
        classroom_response(['ok' => true, 'students' => $generatedPins]);
    }

    if ($action === 'generate_pin') {
        $studentId = filter_var($_POST['student_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$studentId || $studentId < 1) {
            classroom_response(['error' => 'Choose an active student first.'], 422);
        }

        $student = $pdo->prepare(
            'SELECT id FROM students
             WHERE id = ? AND teacher_id = ? AND status <> \'inactive\'
             LIMIT 1'
        );
        $student->execute([$studentId, $teacherId]);
        if (!$student->fetchColumn()) {
            classroom_response(['error' => 'Student not found or inactive.'], 404);
        }

        $pin = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $pinHash = password_hash($pin, PASSWORD_DEFAULT);
        if (!is_string($pinHash)) {
            throw new RuntimeException('Unable to hash student access PIN.');
        }

        $savePin = $pdo->prepare(
            'INSERT INTO student_access_pins (student_id, pin_hash)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE pin_hash = VALUES(pin_hash), updated_at = CURRENT_TIMESTAMP'
        );
        $savePin->execute([$studentId, $pinHash]);
        log_audit($pdo, $teacherId, 'student_pin_generated', 'Generated 6-digit PIN for student #' . $studentId);

        classroom_response(['ok' => true, 'pin' => $pin]);
    }

    if ($action === 'open_classroom') {
        $sectionId = filter_var($_POST['section_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$sectionId || $sectionId < 1) {
            classroom_response(['error' => 'Choose a section first.'], 422);
        }

        $section = $pdo->prepare(
            'SELECT id FROM sections WHERE id = ? AND teacher_id = ? LIMIT 1'
        );
        $section->execute([$sectionId, $teacherId]);
        if (!$section->fetchColumn()) {
            classroom_response(['error' => 'Section not found.'], 404);
        }

        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ0123456789';
        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        $pdo->beginTransaction();
        $pdo->prepare(
            'UPDATE classroom_access_codes
             SET closed_at = NOW()
             WHERE teacher_id = ? AND section_id = ?
               AND closed_at IS NULL AND expires_at > NOW()'
        )->execute([$teacherId, $sectionId]);

        $save = $pdo->prepare(
            'INSERT INTO classroom_access_codes
             (teacher_id, section_id, code_hash, expires_at)
             VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 8 HOUR))'
        );
        $save->execute([$teacherId, $sectionId, hash('sha256', $code)]);
        $classroomId = (int) $pdo->lastInsertId();
        $pdo->commit();
        log_audit($pdo, $teacherId, 'classroom_opened', 'Opened 8-hour classroom access for section #' . $sectionId);

        classroom_response([
            'ok' => true,
            'classroom_id' => $classroomId,
            'teacher_id' => $teacherId,
            'code' => $code,
            'join_url' => (APP_URL !== '' ? APP_URL . '/' : '') . 'student-join.php?teacher=' . $teacherId . '&class=' . rawurlencode($code),
            'expires_in_hours' => 8,
        ]);
    }

    if ($action === 'close_classroom') {
        $classroomId = filter_var($_POST['classroom_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$classroomId || $classroomId < 1) {
            classroom_response(['error' => 'Classroom not found.'], 422);
        }

        $close = $pdo->prepare(
            'UPDATE classroom_access_codes
             SET closed_at = NOW()
             WHERE id = ? AND teacher_id = ? AND closed_at IS NULL'
        );
        $close->execute([$classroomId, $teacherId]);
        if ($close->rowCount() !== 1) {
            classroom_response(['error' => 'That classroom is already closed or unavailable.'], 404);
        }
        log_audit($pdo, $teacherId, 'classroom_closed', 'Closed classroom access #' . $classroomId);

        classroom_response(['ok' => true]);
    }

    classroom_response(['error' => 'Unknown classroom action.'], 400);
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        try {
            $pdo->rollBack();
        } catch (Throwable $rollbackException) {
            error_log('Classroom API rollback failed: ' . $rollbackException->getMessage());
        }
    }
    error_log('Classroom API request failed: ' . $exception->getMessage());
    classroom_response([
        'error' => 'The classroom service is unavailable. Check that MySQL is running and the classroom tables are installed.',
    ], 500);
}
