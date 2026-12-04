<?php

declare(strict_types=1);

require_once __DIR__ . '/auth-guard.php';
require_once __DIR__ . '/ai-eval-helper.php';
header('Content-Type: application/json');

function recommendation_response(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

$user = current_user();
if (!$user || ($user['role'] ?? '') !== 'teacher') {
    recommendation_response([
        'error' => 'Your teacher session expired (or you signed in as a student in this same browser). Please sign in as a teacher again.',
    ], 401);
}

$pdo = db();
$teacherId = (int) $user['id'];

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS recommendations (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        teacher_id INT UNSIGNED NOT NULL,
        student_id INT UNSIGNED NOT NULL,
        source ENUM('ai', 'specialist', 'manual') NOT NULL DEFAULT 'manual',
        status ENUM('pending', 'approved', 'applied', 'dismissed') NOT NULL DEFAULT 'pending',
        related_book VARCHAR(190) NOT NULL DEFAULT '',
        skill_focus VARCHAR(190) NOT NULL DEFAULT '',
        practice_notes TEXT NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        approved_at DATETIME NULL,
        applied_at DATETIME NULL,
        INDEX idx_recommendations_teacher_status (teacher_id, status, created_at),
        CONSTRAINT fk_recommendation_teacher FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
        CONSTRAINT fk_recommendation_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Backfill recommendations for recent reading sessions that don't have an evaluation yet
        $missingStmt = $pdo->prepare(
            'SELECT rs.id
             FROM reading_sessions rs
             LEFT JOIN session_ai_evaluations e ON e.session_id = rs.id
             WHERE rs.teacher_id = ? AND e.id IS NULL
             ORDER BY rs.id DESC
             LIMIT 5'
        );
        $missingStmt->execute([$teacherId]);
        foreach ($missingStmt->fetchAll(PDO::FETCH_COLUMN) as $missingSessionId) {
            try {
                evaluate_and_recommend_session($pdo, $teacherId, (int) $missingSessionId);
            } catch (Throwable $e) {
                error_log('Recommendation backfill skipped for session ' . $missingSessionId . ': ' . $e->getMessage());
            }
        }

        $statement = $pdo->prepare(
            'SELECT r.id, r.student_id AS studentId, s.name AS studentName, s.color, sec.name AS sectionName, r.source, r.status,
                    r.related_book AS relatedBook, r.recommended_resource_id AS recommendedResourceId, res.title AS recommendedResourceTitle,
                    r.skill_focus AS skillFocus, r.practice_notes AS practiceNotes,
                    r.created_at AS createdAt, r.approved_at AS approvedAt, r.applied_at AS appliedAt
             FROM recommendations r INNER JOIN students s ON s.id = r.student_id
             INNER JOIN sections sec ON sec.id = s.section_id
             LEFT JOIN resources res ON res.id = r.recommended_resource_id
             WHERE r.teacher_id = ? ORDER BY r.created_at DESC'
        );
        $statement->execute([$teacherId]);
        $recommendations = $statement->fetchAll();
        $statsStatement = $pdo->prepare(
            "SELECT
                SUM(source = 'ai' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) AS aiThisWeek,
                SUM(status = 'pending') AS pending,
                SUM(status = 'approved') AS approved,
                SUM(status = 'applied') AS applied
             FROM recommendations WHERE teacher_id = ?"
        );
        $statsStatement->execute([$teacherId]);
        $stats = $statsStatement->fetch() ?: [];
        foreach (['aiThisWeek', 'pending', 'approved', 'applied'] as $key) $stats[$key] = (int) ($stats[$key] ?? 0);
        $progressStatement = $pdo->prepare(
            "SELECT
                SUM(progress.latestStatus IS NOT NULL) AS assessedCount,
                SUM(progress.latestStatus = 'needs_intervention') AS needsSupportCount
             FROM (
                SELECT s.id,
                    (SELECT e.overall_progress_status
                     FROM session_ai_evaluations e
                     INNER JOIN reading_sessions rs ON rs.id = e.session_id
                        AND rs.student_id = e.student_id AND rs.teacher_id = e.teacher_id
                     WHERE e.student_id = s.id AND e.teacher_id = s.teacher_id
                     ORDER BY rs.created_at DESC, rs.id DESC
                     LIMIT 1) AS latestStatus
                FROM students s
                INNER JOIN sections sec ON sec.id = s.section_id AND sec.teacher_id = s.teacher_id
                WHERE s.teacher_id = ?
             ) progress"
        );
        $progressStatement->execute([$teacherId]);
        $progressSummary = $progressStatement->fetch() ?: [];
        foreach (['assessedCount', 'needsSupportCount'] as $key) {
            $progressSummary[$key] = (int) ($progressSummary[$key] ?? 0);
        }
        recommendation_response([
            'recommendations' => $recommendations,
            'stats' => $stats,
            'progressSummary' => $progressSummary,
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') recommendation_response(['error' => 'Method not allowed'], 405);
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $studentCheck = $pdo->prepare('SELECT id FROM students WHERE id = ? AND teacher_id = ?');
        $studentCheck->execute([$studentId, $teacherId]);
        if (!$studentCheck->fetchColumn()) recommendation_response(['error' => 'Student not found'], 404);
        $skill = trim((string) ($_POST['skill_focus'] ?? ''));
        $notes = trim((string) ($_POST['practice_notes'] ?? ''));
        if ($skill === '' || $notes === '') recommendation_response(['error' => 'Skill focus and practice notes are required'], 422);
        $statement = $pdo->prepare('INSERT INTO recommendations (teacher_id, student_id, source, status, related_book, skill_focus, practice_notes) VALUES (?, ?, \'manual\', \'pending\', ?, ?, ?)');
        $statement->execute([$teacherId, $studentId, trim((string) ($_POST['related_book'] ?? '')), $skill, $notes]);
        log_audit($pdo, $teacherId, 'recommendation_created', 'Created manual recommendation for student #' . $studentId . ' (' . $skill . ')');
        recommendation_response(['ok' => true, 'id' => (int) $pdo->lastInsertId()]);
    }

    if (in_array($action, ['approve', 'apply', 'dismiss'], true)) {
        $id = (int) ($_POST['id'] ?? 0);
        $recLookup = $pdo->prepare('SELECT student_id, recommended_resource_id FROM recommendations WHERE id = ? AND teacher_id = ? LIMIT 1');
        $recLookup->execute([$id, $teacherId]);
        $recRow = $recLookup->fetch();
        if (!$recRow) recommendation_response(['error' => 'Recommendation not found'], 404);

        $status = $action === 'approve' ? 'approved' : ($action === 'apply' ? 'applied' : 'dismissed');
        $statement = $pdo->prepare("UPDATE recommendations SET status = ?, approved_at = CASE WHEN ? IN ('approved', 'applied') THEN COALESCE(approved_at, NOW()) ELSE approved_at END, applied_at = CASE WHEN ? = 'applied' THEN NOW() ELSE applied_at END WHERE id = ? AND teacher_id = ?");
        $statement->execute([$status, $status, $status, $id, $teacherId]);

        if ($action === 'approve' && !empty($recRow['recommended_resource_id'])) {
            $assignStmt = $pdo->prepare(
                'INSERT IGNORE INTO resource_assignments (teacher_id, resource_id, student_id) VALUES (?, ?, ?)'
            );
            $assignStmt->execute([$teacherId, (int) $recRow['recommended_resource_id'], (int) $recRow['student_id']]);
        }
        log_audit($pdo, $teacherId, 'recommendation_' . $status, 'Updated recommendation #' . $id . ' to ' . $status . ' for student #' . (int) $recRow['student_id']);
        recommendation_response(['ok' => true]);
    }

    recommendation_response(['error' => 'Unknown action'], 400);
} catch (Throwable $exception) {
    recommendation_response(['error' => 'Unable to load recommendations'], 500);
}