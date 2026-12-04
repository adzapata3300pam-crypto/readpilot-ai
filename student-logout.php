<?php

declare(strict_types=1);

require_once __DIR__ . '/auth-guard.php';

$sessionStudent = $_SESSION['readpilot_student'] ?? null;
if (is_array($sessionStudent) && !empty($sessionStudent['id'])) {
    try {
        $pdo = db();
        $token = (string) ($sessionStudent['session_token'] ?? '');
        if ($token !== '') {
            $pdo->prepare(
                'UPDATE students
                 SET active_session_token = NULL, active_session_seen_at = NULL
                 WHERE id = ? AND active_session_token = ?'
            )->execute([(int) $sessionStudent['id'], $token]);
        }
        $pdo->prepare(
            'UPDATE student_reading_activity
             SET status = \'left\', updated_at = NOW()
             WHERE student_id = ? AND status = \'reading\''
        )->execute([(int) $sessionStudent['id']]);
    } catch (Throwable $e) {
        error_log('Student logout cleanup failed: ' . $e->getMessage());
    }
}

unset($_SESSION['readpilot_student']);
if (isset($_GET['beacon'])) {
    http_response_code(204);
    exit;
}
session_regenerate_id(true);
header('Location: student-join.php');
exit;
