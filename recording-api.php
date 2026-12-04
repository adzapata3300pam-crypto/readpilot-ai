<?php
require_once __DIR__ . '/auth-guard.php';

$apiRequest = $_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['view']);
if ($apiRequest) {
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  $respond = static function (array $payload, int $status = 200): never {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
  };

  $teacherUser = current_user();
  $studentUser = current_student();
  $isTeacher = is_array($teacherUser) && ($teacherUser['role'] ?? '') === 'teacher';
  $isStudent = is_array($studentUser) && !empty($studentUser['id']);

  $view = (string) ($_GET['view'] ?? 'upload');
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && $view === 'upload') {
    if (!$isTeacher && !$isStudent) {
      $respond(['ok' => false, 'error' => 'Please sign in before uploading a recording.'], 401);
    }
  } elseif (!$isTeacher) {
    $respond(['ok' => false, 'error' => 'Teacher authentication required.'], 401);
  }

  if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
    $respond(['ok' => false, 'error' => 'Your session expired. Reload the page and try again.'], 403);
  }

  try {
    if (!is_file(__DIR__ . '/vendor/autoload.php')) {
      $respond(['ok' => false, 'error' => 'Cloud storage packages are not installed. Run Composer install in the ReadPilot project folder.'], 503);
    }
    require_once __DIR__ . '/storage.php';
    if (storage_setting('SUPABASE_BUCKET') === '') {
      $respond(['ok' => false, 'error' => 'Supabase Storage bucket is not configured.'], 503);
    }
    foreach (['SUPABASE_S3_ENDPOINT', 'SUPABASE_S3_REGION', 'SUPABASE_S3_ACCESS_KEY', 'SUPABASE_S3_SECRET_KEY'] as $setting) {
      if (storage_setting($setting) === '') {
        $respond(['ok' => false, 'error' => 'Supabase Storage S3 credentials are not configured.'], 503);
      }
    }

    $pdo = db();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $view === 'upload') {
      $sessionId = filter_input(INPUT_POST, 'session_id', FILTER_VALIDATE_INT);
      if (!$sessionId || $sessionId < 1) {
        $respond(['ok' => false, 'error' => 'Valid session_id is required.'], 422);
      }

      if (empty($_FILES['audio']) || !is_array($_FILES['audio'])) {
        $respond(['ok' => false, 'error' => 'No audio recording file was received.'], 422);
      }
      $file = $_FILES['audio'];
      if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $respond(['ok' => false, 'error' => 'Audio upload failed with error code ' . (int) ($file['error'] ?? -1)], 422);
      }
      $tmpPath = (string) ($file['tmp_name'] ?? '');
      $fileSize = (int) ($file['size'] ?? 0);
      if ($tmpPath === '' || !is_uploaded_file($tmpPath) || $fileSize <= 0 || $fileSize > 25 * 1024 * 1024) {
        $respond(['ok' => false, 'error' => 'Audio file must be between 1 byte and 25 MB.'], 422);
      }

      $teacherId = $isTeacher ? (int) $teacherUser['id'] : (int) $studentUser['teacher_id'];
      $sessStmt = $pdo->prepare(
        'SELECT rs.id, rs.teacher_id, rs.student_id, rs.duration_seconds,
                s.name AS student_name, sec.name AS section_name
         FROM reading_sessions rs
         INNER JOIN students s ON s.id = rs.student_id AND s.teacher_id = rs.teacher_id
         INNER JOIN sections sec ON sec.id = s.section_id AND sec.teacher_id = rs.teacher_id
         WHERE rs.id = ? AND rs.teacher_id = ?
         LIMIT 1'
      );
      $sessStmt->execute([$sessionId, $teacherId]);
      $sessionRow = $sessStmt->fetch();
      if (!$sessionRow) {
        $respond(['ok' => false, 'error' => 'Reading session not found.'], 404);
      }
      if ($isStudent && (int) $sessionRow['student_id'] !== (int) $studentUser['id']) {
        $respond(['ok' => false, 'error' => 'You cannot upload a recording for another student.'], 403);
      }

      $rawMime = strtolower(trim(explode(';', (string) ($file['type'] ?? 'audio/webm'))[0]));
      $extMap = [
        'audio/webm' => 'webm',
        'video/webm' => 'webm',
        'audio/ogg' => 'ogg',
        'audio/mp4' => 'm4a',
        'audio/x-m4a' => 'm4a',
        'audio/mpeg' => 'mp3',
        'audio/wav' => 'wav',
        'audio/x-wav' => 'wav',
      ];
      $ext = $extMap[$rawMime] ?? 'webm';
      $mime = $rawMime === 'video/webm' ? 'audio/webm' : ($extMap[$rawMime] ? $rawMime : 'audio/webm');

      $slug = static function (string $value, string $fallback): string {
        $clean = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $value), '-'));
        return $clean !== '' ? substr($clean, 0, 50) : $fallback;
      };
      $sectionSlug = $slug((string) $sessionRow['section_name'], 'section');
      $studentSlug = $slug((string) $sessionRow['student_name'], 'student-' . (int) $sessionRow['student_id']);
      $storageKey = sprintf(
        'recordings/teacher-%d/%s/%s-session-%d-%d.%s',
        $teacherId,
        $sectionSlug,
        $studentSlug,
        $sessionId,
        time(),
        $ext
      );

      upload_recording_object($tmpPath, $storageKey, $mime);
      $info = recording_object_info($storageKey);
      $bucket = recording_bucket();
      $durationSeconds = max(0, (int) ($_POST['duration_seconds'] ?? $sessionRow['duration_seconds'] ?? 0));

      $ins = $pdo->prepare(
        'INSERT INTO session_recordings
         (teacher_id, student_id, session_id, storage_key, bucket, mime_type, size_bytes, etag, verified_at, duration_seconds, consent_confirmed_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, NOW())'
      );
      $ins->execute([
        $teacherId,
        (int) $sessionRow['student_id'],
        $sessionId,
        $storageKey,
        $bucket,
        $mime,
        $info['size'] > 0 ? $info['size'] : $fileSize,
        (string) $info['etag'],
        $durationSeconds,
      ]);

      $respond([
        'ok' => true,
        'recording_id' => (int) $pdo->lastInsertId(),
        'storage_key' => $storageKey,
      ]);
    }

    $teacherId = (int) $teacherUser['id'];
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $view === 'list') {
      $statement = $pdo->prepare(
        'SELECT sr.id, sr.student_id, sr.session_id, sr.bucket, sr.storage_key, sr.size_bytes, sr.etag, sr.created_at,
                s.name AS student, sec.name AS section_name, rs.book
         FROM session_recordings sr
         JOIN reading_sessions rs ON rs.id = sr.session_id AND rs.teacher_id = sr.teacher_id
         JOIN students s ON s.id = sr.student_id AND s.teacher_id = sr.teacher_id
         LEFT JOIN sections sec ON sec.id = s.section_id AND sec.teacher_id = sr.teacher_id
         WHERE sr.teacher_id = ?
         ORDER BY sr.created_at DESC'
      );
      $statement->execute([$teacherId]);
      $respond(['ok' => true, 'recordings' => $statement->fetchAll()]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $view === 'selftest') {
      $respond(['ok' => true] + storage_selftest('teacher-' . $teacherId));
    }

    if (in_array($view, ['verify', 'play'], true) && $_SERVER['REQUEST_METHOD'] === 'GET') {
      $recordingId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
      $statement = $pdo->prepare('SELECT storage_key, size_bytes, etag FROM session_recordings WHERE id = ? AND teacher_id = ?');
      $statement->execute([(int) $recordingId, $teacherId]);
      $recording = $statement->fetch();
      if (!$recording) $respond(['ok' => false, 'error' => 'Recording not found.'], 404);

      if ($view === 'play') {
        $respond(['ok' => true, 'url' => recording_presigned_url((string) $recording['storage_key'])]);
      }

      $info = recording_object_info((string) $recording['storage_key']);
      $respond([
        'ok' => true,
        'exists' => true,
        'size_match' => $info['size'] === (int) $recording['size_bytes'],
        'size' => $info['size'],
        'etag' => $info['etag'],
        'modified' => $info['modified'],
      ]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $view === 'delete') {
      $recordingId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
      $statement = $pdo->prepare('SELECT storage_key FROM session_recordings WHERE id = ? AND teacher_id = ?');
      $statement->execute([(int) $recordingId, $teacherId]);
      $recording = $statement->fetch();
      if (!$recording) $respond(['ok' => false, 'error' => 'Recording not found.'], 404);
      delete_recording_object((string) $recording['storage_key']);
      $pdo->prepare('DELETE FROM session_recordings WHERE id = ? AND teacher_id = ?')->execute([(int) $recordingId, $teacherId]);
      log_audit($pdo, $teacherId, 'recording_deleted', 'Deleted cloud recording #' . (int) $recordingId);
      $respond(['ok' => true]);
    }

    $respond(['ok' => false, 'error' => 'Unknown recording request.'], 400);
  } catch (Throwable $exception) {
    error_log('Recording API failure: ' . $exception->getMessage());
    $respond(['ok' => false, 'error' => 'Supabase Storage could not complete that request. Check the S3 credentials and bucket access.'], 500);
  }
}
header('Location: reading.php');
exit;
