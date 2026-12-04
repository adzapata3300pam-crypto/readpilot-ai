<?php

declare(strict_types=1);

require_once __DIR__ . '/auth-guard.php';
require_once __DIR__ . '/ai-eval-helper.php';
header('Content-Type: application/json; charset=utf-8');

function student_portal_response(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function assign_beginner_starter_if_needed(PDO $pdo, int $teacherId, int $studentId): void
{
    try {
        $pdo->beginTransaction();

        $student = $pdo->prepare(
            'SELECT id FROM students
             WHERE id = ? AND teacher_id = ? AND status <> \'inactive\'
             FOR UPDATE'
        );
        $student->execute([$studentId, $teacherId]);
        if (!$student->fetchColumn()) {
            $pdo->rollBack();
            student_portal_response(['error' => 'This student account is inactive.'], 403);
        }

        $existing = $pdo->prepare(
            'SELECT 1 FROM resource_assignments
             WHERE teacher_id = ? AND student_id = ? LIMIT 1'
        );
        $existing->execute([$teacherId, $studentId]);
        if (!$existing->fetchColumn()) {
            $resources = $pdo->prepare(
                'SELECT id, lexile FROM resources
                 WHERE created_by IS NULL OR created_by = ?
                 ORDER BY title'
            );
            $resources->execute([$teacherId]);

            $starterId = null;
            $lowestLexile = PHP_INT_MAX;
            foreach ($resources->fetchAll() as $resource) {
                if (!preg_match('/\d+/', (string) $resource['lexile'], $matches)) {
                    continue;
                }

                $lexile = (int) $matches[0];
                if ($lexile <= 450 && $lexile < $lowestLexile) {
                    $lowestLexile = $lexile;
                    $starterId = (int) $resource['id'];
                }
            }

            if ($starterId !== null) {
                $assignment = $pdo->prepare(
                    'INSERT INTO resource_assignments (teacher_id, resource_id, student_id)
                     VALUES (?, ?, ?)'
                );
                $assignment->execute([$teacherId, $starterId, $studentId]);
            }
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Beginner starter assignment failed: ' . $exception->getMessage());
        student_portal_response(['error' => 'Unable to prepare your readings right now. Please try again.'], 500);
    }
}

$student = current_student();
if (!$student) {
    student_portal_response(['error' => 'Your classroom session expired. Join your class again.'], 401);
}

$pdo = db();
$studentId = (int) $student['id'];
$teacherId = (int) $student['teacher_id'];
$sectionId = (int) $student['section_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (($_GET['view'] ?? '') === 'practice') {
        $sessStmt = $pdo->prepare(
            'SELECT book, wpm, accuracy, tricky_words, reading_details, created_at
             FROM reading_sessions
             WHERE student_id = ? AND teacher_id = ?
             ORDER BY created_at DESC
             LIMIT 10'
        );
        $sessStmt->execute([$studentId, $teacherId]);
        $recentSessions = $sessStmt->fetchAll();

        $trickyCounts = [];
        $phonicsCounts = [];
        foreach ($recentSessions as $sess) {
            $details = json_decode((string) ($sess['reading_details'] ?? ''), true);
            if (is_array($details)) {
                if (!empty($details['words']) && is_array($details['words'])) {
                    foreach ($details['words'] as $w) {
                        $word = strtolower(trim((string) ($w['word'] ?? '')));
                        if ($word !== '') {
                            $trickyCounts[$word] = ($trickyCounts[$word] ?? 0) + max(1, (int) ($w['attempts'] ?? 1));
                        }
                    }
                }
                if (!empty($details['phonicsSummary']) && is_array($details['phonicsSummary'])) {
                    foreach ($details['phonicsSummary'] as $tag => $counts) {
                        $struggled = (int) ($counts['struggled'] ?? 0);
                        if ($struggled > 0) {
                            $phonicsCounts[$tag] = ($phonicsCounts[$tag] ?? 0) + $struggled;
                        }
                    }
                }
            }
            $rawTricky = preg_split('/[,;\n]+/', (string) ($sess['tricky_words'] ?? '')) ?: [];
            foreach ($rawTricky as $tw) {
                $word = strtolower(trim($tw));
                if ($word !== '' && !isset($trickyCounts[$word])) {
                    $trickyCounts[$word] = 1;
                }
            }
        }
        arsort($trickyCounts);
        arsort($phonicsCounts);

        $trickyList = [];
        foreach (array_slice($trickyCounts, 0, 20, true) as $word => $weight) {
            $trickyList[] = ['word' => $word, 'weight' => $weight];
        }

        student_portal_response([
            'student' => [
                'id' => $studentId,
                'name' => $student['name'],
                'section' => $student['section_name'],
            ],
            'tricky_words' => $trickyList,
            'phonics_focus' => $phonicsCounts,
            'session_count' => count($recentSessions),
        ]);
    }

    $resourceId = filter_var($_GET['resource_id'] ?? null, FILTER_VALIDATE_INT);
    if ($resourceId) {
        $reading = $pdo->prepare(
            'SELECT r.id, r.title, r.author, r.genre, r.level, r.lexile,
                    r.words, r.description, r.tags_json, r.story_json,
                    (SELECT rm.content_text
                     FROM resource_materials rm
                     WHERE rm.resource_id = r.id AND rm.teacher_id = ?
                     ORDER BY rm.id DESC LIMIT 1) AS content
             FROM resource_assignments ra
             INNER JOIN resources r ON r.id = ra.resource_id
             INNER JOIN students s ON s.id = ra.student_id AND s.teacher_id = ra.teacher_id
             WHERE ra.resource_id = ? AND ra.student_id = ? AND ra.teacher_id = ?
               AND s.status <> \'inactive\'
             LIMIT 1'
        );
        $reading->execute([$teacherId, $resourceId, $studentId, $teacherId]);
        $resource = $reading->fetch();
        if (!$resource) {
            student_portal_response(['error' => 'That reading is no longer assigned to you.'], 404);
        }

        $resource['id'] = (int) $resource['id'];
        $resource['words'] = (int) $resource['words'];
        $resource['tags'] = json_decode((string) $resource['tags_json'], true) ?: [];
        $resource['story'] = json_decode((string) ($resource['story_json'] ?? ''), true) ?: [];
        unset($resource['tags_json'], $resource['story_json']);
        student_portal_response(['resource' => $resource]);
    }

    $metricsStmt = $pdo->prepare('SELECT wpm, accuracy, sessions_count FROM students WHERE id = ? AND teacher_id = ? LIMIT 1');
    $metricsStmt->execute([$studentId, $teacherId]);
    $metrics = $metricsStmt->fetch() ?: ['wpm' => 0, 'accuracy' => 0, 'sessions_count' => 0];
    $sessionsCount = (int) ($metrics['sessions_count'] ?? 0);
    if ($sessionsCount > 0) {
        $proficiency = compute_proficiency_tier((int) $metrics['wpm'], (int) $metrics['accuracy']);
    } else {
        $proficiency = [
            'tier' => 'beginner',
            'label' => 'Beginner (Starter)',
            'guidance' => 'Start with your first reading to personalize your level.',
        ];
    }

    $statement = $pdo->prepare(
        'SELECT DISTINCT r.id, r.title, r.author, r.genre, r.level, r.lexile,
                r.words, r.description
         FROM resource_assignments ra
         INNER JOIN resources r ON r.id = ra.resource_id
         INNER JOIN students s ON s.id = ra.student_id AND s.teacher_id = ra.teacher_id
         WHERE ra.student_id = ? AND ra.teacher_id = ? AND s.status <> \'inactive\'
         ORDER BY r.title'
    );
    $statement->execute([$studentId, $teacherId]);
    $resources = $statement->fetchAll();

    $aiRecStmt = $pdo->prepare(
        'SELECT recommended_resource_id
         FROM recommendations
         WHERE student_id = ? AND teacher_id = ?
           AND recommended_resource_id IS NOT NULL
           AND status IN (\'approved\', \'applied\')
         ORDER BY COALESCE(applied_at, approved_at, created_at) DESC, id DESC
         LIMIT 1'
    );
    $aiRecStmt->execute([$studentId, $teacherId]);
    $aiRecommendedId = (int) ($aiRecStmt->fetchColumn() ?: 0);

    $assignedRecommended = false;
    foreach ($resources as &$resource) {
        $resource['id'] = (int) $resource['id'];
        $resource['words'] = (int) $resource['words'];
        $resTier = classify_resource_tier((string) ($resource['lexile'] ?? ''), (string) ($resource['level'] ?? ''));
        $resource['tier'] = $resTier['tier'];
        $resource['tier_label'] = $resTier['label'];
        if ($aiRecommendedId > 0) {
            $resource['is_recommended'] = ($resource['id'] === $aiRecommendedId);
        } elseif (!$assignedRecommended && $resTier['tier'] === $proficiency['tier']) {
            $resource['is_recommended'] = true;
            $assignedRecommended = true;
        } else {
            $resource['is_recommended'] = false;
        }
    }
    unset($resource);

    usort($resources, static function (array $a, array $b): int {
        return ($b['is_recommended'] <=> $a['is_recommended']) ?: strcmp($a['title'], $b['title']);
    });

    student_portal_response([
        'student' => [
            'id' => $studentId,
            'name' => $student['name'],
            'section' => $student['section_name'],
            'proficiency' => $proficiency,
        ],
        'resources' => $resources,
        'csrf_token' => csrf_token(),
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: GET, POST');
    student_portal_response(['error' => 'Method not allowed.'], 405);
}

if (!csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
    student_portal_response(['error' => 'Your page expired. Refresh and try again.'], 403);
}

$action = (string) ($_POST['action'] ?? '');
if (!in_array($action, ['start_reading', 'heartbeat', 'leave_reading', 'record_session', 'record_quiz'], true)) {
    student_portal_response(['error' => 'Unknown reading action.'], 400);
}

if ($action === 'record_quiz') {
    $title = trim((string) ($_POST['title'] ?? 'Quiz'));
    $score = max(0, (int) ($_POST['score'] ?? 0));
    $total = max(0, (int) ($_POST['total_questions'] ?? 0));
    $sessionId = filter_input(INPUT_POST, 'session_id', FILTER_VALIDATE_INT) ?: null;
    if ($total < 1) {
        student_portal_response(['error' => 'Quiz total questions must be at least 1.'], 422);
    }
    if (!$sessionId) {
        $recentSess = $pdo->prepare('SELECT id FROM reading_sessions WHERE teacher_id = ? AND student_id = ? AND (book = ? OR ? LIKE CONCAT(\'%\', book, \'%\')) ORDER BY created_at DESC LIMIT 1');
        $recentSess->execute([$teacherId, $studentId, $title, $title]);
        $foundSessionId = $recentSess->fetchColumn();
        if ($foundSessionId) {
            $sessionId = (int) $foundSessionId;
        }
    }
    $pdo->prepare('INSERT INTO quiz_attempts (teacher_id, student_id, session_id, title, score, total_questions) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$teacherId, $studentId, $sessionId, $title !== '' ? $title : 'Quiz', $score, $total]);
    $quizAttemptId = (int) $pdo->lastInsertId();
    student_portal_response(['ok' => true, 'quiz_report_id' => $quizAttemptId]);
}

$resourceId = filter_var($_POST['resource_id'] ?? null, FILTER_VALIDATE_INT);
if (!$resourceId || $resourceId < 1) {
    student_portal_response(['error' => 'Choose an assigned reading first.'], 422);
}

$assignment = $pdo->prepare(
    'SELECT r.title
     FROM resource_assignments ra
     INNER JOIN resources r ON r.id = ra.resource_id
     INNER JOIN students s ON s.id = ra.student_id AND s.teacher_id = ra.teacher_id
     WHERE ra.resource_id = ? AND ra.student_id = ? AND ra.teacher_id = ?
       AND s.status <> \'inactive\'
     LIMIT 1'
);
$assignment->execute([$resourceId, $studentId, $teacherId]);
$book = $assignment->fetchColumn();
if (!is_string($book)) {
    student_portal_response(['error' => 'That reading is no longer assigned to you.'], 403);
}

if ($action === 'start_reading') {
    $start = $pdo->prepare(
        'INSERT INTO student_reading_activity
         (student_id, teacher_id, section_id, resource_id, status, started_at, updated_at, completed_at)
         VALUES (?, ?, ?, ?, \'reading\', NOW(), NOW(), NULL)
         ON DUPLICATE KEY UPDATE
           teacher_id = VALUES(teacher_id), section_id = VALUES(section_id),
           resource_id = VALUES(resource_id), status = \'reading\',
           started_at = NOW(), updated_at = NOW(), completed_at = NULL'
    );
    $start->execute([$studentId, $teacherId, $sectionId, $resourceId]);
    student_portal_response(['ok' => true]);
}

if ($action === 'heartbeat') {
    $heartbeat = $pdo->prepare(
        'UPDATE student_reading_activity
         SET updated_at = NOW()
         WHERE student_id = ? AND teacher_id = ? AND resource_id = ? AND status = \'reading\''
    );
    $heartbeat->execute([$studentId, $teacherId, $resourceId]);
    student_portal_response(['ok' => true]);
}

if ($action === 'leave_reading') {
    $leave = $pdo->prepare(
        'UPDATE student_reading_activity
         SET status = \'left\', updated_at = NOW()
         WHERE student_id = ? AND teacher_id = ? AND resource_id = ? AND status = \'reading\''
    );
    $leave->execute([$studentId, $teacherId, $resourceId]);
    student_portal_response(['ok' => true]);
}

$wpm = min(65535, max(1, (int) ($_POST['wpm'] ?? 0)));
$accuracy = min(100, max(0, (int) ($_POST['accuracy'] ?? 0)));
$duration = min(4294967295, max(0, (int) ($_POST['duration_seconds'] ?? 0)));
$trickyWords = mb_substr((string) ($_POST['tricky_words'] ?? ''), 0, 1000, 'UTF-8');
$readingDetailsRaw = (string) ($_POST['reading_details'] ?? '');
$readingDetails = ($readingDetailsRaw !== '' && json_decode($readingDetailsRaw, true) !== null)
    ? mb_substr($readingDetailsRaw, 0, 65000, 'UTF-8')
    : null;

try {
    $pdo->beginTransaction();
    $studentStatement = $pdo->prepare(
        'SELECT wpm, accuracy, sessions_count, status
         FROM students WHERE id = ? AND teacher_id = ? FOR UPDATE'
    );
    $studentStatement->execute([$studentId, $teacherId]);
    $studentRecord = $studentStatement->fetch();
    if (!$studentRecord || $studentRecord['status'] === 'inactive') {
        $pdo->rollBack();
        student_portal_response(['error' => 'This student account is inactive.'], 403);
    }

    $insert = $pdo->prepare(
        'INSERT INTO reading_sessions
         (teacher_id, student_id, book, wpm, accuracy, duration_seconds, tricky_words, reading_details)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insert->execute([$teacherId, $studentId, $book, $wpm, $accuracy, $duration, $trickyWords, $readingDetails]);
    $sessionId = (int) $pdo->lastInsertId();

    $newCount = (int) $studentRecord['sessions_count'] + 1;
    $newWpm = (int) round(
        (((int) $studentRecord['wpm'] * (int) $studentRecord['sessions_count']) + $wpm) / $newCount
    );
    $newAccuracy = (int) round(
        (((int) $studentRecord['accuracy'] * (int) $studentRecord['sessions_count']) + $accuracy) / $newCount
    );
    $update = $pdo->prepare(
        'UPDATE students
         SET wpm = ?, accuracy = ?, sessions_count = ?,
             sessions_this_week = sessions_this_week + 1,
             last_active = NOW(), status = ?
         WHERE id = ? AND teacher_id = ?'
    );
    $update->execute([
        $newWpm,
        $newAccuracy,
        $newCount,
        $newAccuracy < 82 ? 'support' : 'ontrack',
        $studentId,
        $teacherId,
    ]);
    $activity = $pdo->prepare(
        'INSERT INTO student_reading_activity
         (student_id, teacher_id, section_id, resource_id, status, started_at, updated_at, completed_at)
         VALUES (?, ?, ?, ?, \'completed\', NOW(), NOW(), NOW())
         ON DUPLICATE KEY UPDATE
           teacher_id = VALUES(teacher_id), section_id = VALUES(section_id),
           resource_id = VALUES(resource_id), status = \'completed\',
           updated_at = NOW(), completed_at = NOW()'
    );
    $activity->execute([$studentId, $teacherId, $sectionId, $resourceId]);
    $pdo->commit();

    try {
        evaluate_and_recommend_session($pdo, $teacherId, $sessionId);
    } catch (Throwable $aiException) {
        error_log('Student portal AI evaluation skipped: ' . $aiException->getMessage());
    }

    student_portal_response(['ok' => true, 'session_id' => $sessionId]);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Student portal session save failed: ' . $exception->getMessage());
    student_portal_response(['error' => 'Unable to save your reading yet. Please try again.'], 500);
}
