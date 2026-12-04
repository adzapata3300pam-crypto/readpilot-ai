<?php

declare(strict_types=1);

require_once __DIR__ . '/auth-guard.php';
require_once __DIR__ . '/ai-eval-helper.php';
if (PHP_SAPI !== 'cli') {
    require_teacher();
}

header('Content-Type: application/json; charset=utf-8');

function ai_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$pdo = db();
$user = current_user();
$teacherId = (int) ($user['id'] ?? 0);
if ($teacherId <= 0) {
    ai_response(['error' => 'Unauthorized'], 401);
}

try {
    if ($action === 'evaluate_session') {
        $sessionId = (int) ($_POST['session_id'] ?? 0);
        if ($sessionId <= 0) {
            ai_response(['error' => 'Valid session_id is required.'], 422);
        }

        $evaluation = evaluate_and_recommend_session($pdo, $teacherId, $sessionId);

        ai_response([
            'ok'         => true,
            'evaluation' => $evaluation,
        ]);
    }

    if ($action === 'get_evaluation') {
        $sessionId = (int) ($_GET['session_id'] ?? 0);
        $statement = $pdo->prepare('SELECT * FROM session_ai_evaluations WHERE session_id = ? AND teacher_id = ? LIMIT 1');
        $statement->execute([$sessionId, $teacherId]);
        $row = $statement->fetch();
        if (!$row) {
            ai_response(['evaluation' => null]);
        }
        $row['strengths'] = json_decode((string) $row['strengths_json'], true) ?: [];
        $row['struggles'] = json_decode((string) $row['struggles_json'], true) ?: [];
        unset($row['strengths_json'], $row['struggles_json']);
        ai_response(['evaluation' => $row]);
    }

    if ($action === 'get_student_evaluations') {
        $studentId = (int) ($_GET['student_id'] ?? 0);
        $statement = $pdo->prepare(
            'SELECT e.*, rs.book, rs.wpm, rs.accuracy, rs.duration_seconds, qa.score AS quiz_score, qa.total_questions AS quiz_total, UNIX_TIMESTAMP(e.created_at) * 1000 AS ts
             FROM session_ai_evaluations e
             INNER JOIN reading_sessions rs ON rs.id = e.session_id
             LEFT JOIN quiz_attempts qa ON qa.id = e.quiz_attempt_id
             WHERE e.student_id = ? AND e.teacher_id = ?
             ORDER BY e.created_at DESC'
        );
        $statement->execute([$studentId, $teacherId]);
        $rows = $statement->fetchAll();
        foreach ($rows as &$r) {
            $r['strengths'] = json_decode((string) $r['strengths_json'], true) ?: [];
            $r['struggles'] = json_decode((string) $r['struggles_json'], true) ?: [];
            unset($r['strengths_json'], $r['struggles_json']);
        }
        ai_response(['evaluations' => $rows]);
    }

    ai_response(['error' => 'Unknown AI action.'], 400);
} catch (RuntimeException $e) {
    ai_response(['error' => $e->getMessage()], 404);
} catch (Throwable $e) {
    error_log('AI API failure: ' . $e->getMessage());
    ai_response(['error' => 'AI processing failed. Please try again.'], 500);
}
