<?php
require_once __DIR__ . '/auth-guard.php';
require_teacher();

$apiRequest = $_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['view']);
if ($apiRequest) {
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  $respond = static function (array $payload, int $status = 200): never {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
  };
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
    $respond(['ok' => false, 'error' => 'Your session expired. Reload the page and try again.'], 403);
  }

  $view = (string) ($_GET['view'] ?? 'upload');
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && $view === 'upload') {
    $respond(['ok' => false, 'error' => 'Audio recording uploads are disabled.'], 410);
  }

  try {
    if (!is_file(__DIR__ . '/vendor/autoload.php')) {
      $respond(['ok' => false, 'error' => 'Cloud storage packages are not installed. Run Composer install in the ReadPilot project folder.'], 503);
    }
    require_once __DIR__ . '/storage.php';
    if (storage_setting('SUPABASE_BUCKET') === '') {
      $respond(['ok' => false, 'error' => 'Supabase Storage bucket is not configured. Set SUPABASE_BUCKET in the secrets file outside htdocs.'], 503);
    }
    foreach (['SUPABASE_S3_ENDPOINT', 'SUPABASE_S3_REGION', 'SUPABASE_S3_ACCESS_KEY', 'SUPABASE_S3_SECRET_KEY'] as $setting) {
      if (storage_setting($setting) === '') {
        $respond(['ok' => false, 'error' => 'Supabase Storage is not configured. Set the project S3 endpoint, region, access key, and secret in the secrets file outside htdocs.'], 503);
      }
    }
    $pdo = db();
    $teacherId = (int) current_user()['id'];
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $view === 'list') {
      $statement = $pdo->prepare(
        'SELECT sr.id, sr.student_id, sr.session_id, sr.bucket, sr.storage_key, sr.size_bytes, sr.etag, sr.created_at, s.name AS student, rs.book '
        . 'FROM session_recordings sr JOIN reading_sessions rs ON rs.id = sr.session_id AND rs.teacher_id = sr.teacher_id '
        . 'JOIN students s ON s.id = sr.student_id AND s.teacher_id = sr.teacher_id '
        . 'WHERE sr.teacher_id = ? ORDER BY sr.created_at DESC'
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
      $respond(['ok' => true]);
    }

    $respond(['ok' => false, 'error' => 'Unknown recording request.'], 400);
  } catch (Throwable $exception) {
    error_log('Recording API failure: ' . $exception->getMessage());
    $respond(['ok' => false, 'error' => 'Supabase Storage could not complete that request. Check the S3 credentials, bucket access, and Apache error log.'], 500);
  }
}
header('Location: reading.php');
exit;
