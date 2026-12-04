<?php

declare(strict_types=1);

// Never let PHP warnings/notices print HTML into a JSON response.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ob_start(); // swallow stray output (whitespace, warnings) from includes

set_exception_handler(function (Throwable $e): void {
    error_log('student-api uncaught: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (ob_get_length()) ob_clean();
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    // Detail is included to help you debug; remove it once everything works.
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
});

require_once __DIR__ . '/auth-guard.php';
header('Content-Type: application/json; charset=utf-8');

function json_response(array $data, int $status = 200): never
{
    if (ob_get_length()) ob_clean();
    http_response_code($status);
    echo json_encode($data);
    exit;
}

$user = current_user();
if (!$user || ($user['role'] ?? '') !== 'teacher') {
    json_response(['error' => 'Your session expired. Please sign in again.'], 401);
}
$pdo = db();

function owned_student(PDO $pdo, int $teacherId, int $studentId): array
{
    $statement = $pdo->prepare('SELECT * FROM students WHERE id = ? AND teacher_id = ? LIMIT 1');
    $statement->execute([$studentId, $teacherId]);
    $student = $statement->fetch();
    if (!$student) {
        json_response(['error' => 'Student not found'], 404);
    }
    return $student;
}

function student_ids_with_protected_records(PDO $pdo, int $teacherId, array $studentIds = []): array
{
    $idFilter = '';
    $parameters = [$teacherId];
    if ($studentIds) {
        $idFilter = ' AND s.id IN (' . implode(',', array_fill(0, count($studentIds), '?')) . ')';
        $parameters = array_merge($parameters, $studentIds);
    }
    $statement = $pdo->prepare(
        'SELECT s.id
         FROM students s
         WHERE s.teacher_id = ?
           AND (
             EXISTS (SELECT 1 FROM reading_sessions WHERE student_id = s.id)
             OR EXISTS (SELECT 1 FROM quiz_attempts WHERE student_id = s.id)
             OR EXISTS (SELECT 1 FROM resource_assignments WHERE student_id = s.id)
             OR EXISTS (SELECT 1 FROM recommendations WHERE student_id = s.id)
             OR EXISTS (SELECT 1 FROM student_reading_activity WHERE student_id = s.id)
             OR EXISTS (SELECT 1 FROM student_access_pins WHERE student_id = s.id)
           )' . $idFilter
    );
    $statement->execute($parameters);
    return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
}

function student_import_xml_document(string $content): DOMDocument
{
    if (stripos($content, '<!DOCTYPE') !== false || stripos($content, '<!ENTITY') !== false) {
        throw new InvalidArgumentException('This spreadsheet contains unsupported XML declarations.');
    }

    $document = new DOMDocument();
    $previousErrorMode = libxml_use_internal_errors(true);
    try {
        $loaded = $document->loadXML($content, LIBXML_NONET | LIBXML_COMPACT);
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorMode);
    }
    if (!$loaded) {
        throw new InvalidArgumentException('The Excel workbook is damaged or could not be read.');
    }
    return $document;
}

function student_import_zip_xml(ZipArchive $zip, string $path): string
{
    $entry = $zip->statName($path);
    if (!$entry || (int) $entry['size'] > 25000000) {
        throw new InvalidArgumentException('The Excel workbook contains an invalid or oversized worksheet.');
    }
    $content = $zip->getFromName($path);
    if (!is_string($content)) {
        throw new InvalidArgumentException('The Excel workbook is missing required worksheet data.');
    }
    return $content;
}

function student_import_spreadsheet_rows(string $filePath, string $extension): array
{
    $rows = [];
    if ($extension === 'csv') {
        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            throw new InvalidArgumentException('The CSV file could not be opened.');
        }

        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);
            throw new InvalidArgumentException('The file is empty.');
        }
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);
        $rowNumber = 0;
        while (($cells = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            $rowNumber++;
            if (isset($cells[0])) {
                $cells[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $cells[0]);
            }
            if (count(array_filter($cells, static fn($value): bool => trim((string) $value) !== '')) > 0) {
                $rows[] = ['row_number' => $rowNumber, 'cells' => $cells];
            }
            if (count($rows) > 501) {
                fclose($handle);
                throw new InvalidArgumentException('A file can contain at most 500 students.');
            }
        }
        fclose($handle);
        return $rows;
    }

    if ($extension !== 'xlsx' || !class_exists('ZipArchive') || !class_exists('DOMDocument')) {
        throw new InvalidArgumentException('Upload an .xlsx or .csv file. Excel workbook support is unavailable on this server.');
    }

    $zip = new ZipArchive();
    if ($zip->open($filePath) !== true) {
        throw new InvalidArgumentException('The Excel workbook is damaged or could not be opened.');
    }

    try {
        $workbook = student_import_xml_document(student_import_zip_xml($zip, 'xl/workbook.xml'));
        $workbookXPath = new DOMXPath($workbook);
        $firstSheet = $workbookXPath->query('//*[local-name()="sheets"]/*[local-name()="sheet"]')->item(0);
        if (!$firstSheet instanceof DOMElement) {
            throw new InvalidArgumentException('The Excel workbook does not contain a worksheet.');
        }
        $relationshipId = $firstSheet->getAttributeNS(
            'http://schemas.openxmlformats.org/officeDocument/2006/relationships',
            'id'
        );
        $relationships = student_import_xml_document(student_import_zip_xml($zip, 'xl/_rels/workbook.xml.rels'));
        $relationshipXPath = new DOMXPath($relationships);
        $relationship = null;
        foreach ($relationshipXPath->query('//*[local-name()="Relationship"]') as $candidate) {
            if ($candidate instanceof DOMElement && $candidate->getAttribute('Id') === $relationshipId) {
                $relationship = $candidate;
                break;
            }
        }
        if (!$relationship instanceof DOMElement) {
            throw new InvalidArgumentException('The first worksheet could not be found in the Excel workbook.');
        }

        $worksheetPath = ltrim($relationship->getAttribute('Target'), '/');
        if (strpos($worksheetPath, 'xl/') !== 0) {
            $worksheetPath = 'xl/' . $worksheetPath;
        }
        if (!preg_match('~^xl/worksheets/[^/]+\.xml$~', $worksheetPath)) {
            throw new InvalidArgumentException('The first worksheet uses an unsupported workbook layout.');
        }
        $worksheet = student_import_xml_document(student_import_zip_xml($zip, $worksheetPath));
        $worksheetXPath = new DOMXPath($worksheet);

        $sharedStrings = [];
        if ($zip->locateName('xl/sharedStrings.xml') !== false) {
            $sharedStringDocument = student_import_xml_document(
                student_import_zip_xml($zip, 'xl/sharedStrings.xml')
            );
            $sharedStringXPath = new DOMXPath($sharedStringDocument);
            foreach ($sharedStringXPath->query('//*[local-name()="si"]') as $sharedString) {
                $text = '';
                foreach ($sharedStringXPath->query('.//*[local-name()="t"]', $sharedString) as $textNode) {
                    $text .= $textNode->textContent;
                }
                $sharedStrings[] = $text;
            }
        }

        foreach ($worksheetXPath->query('//*[local-name()="sheetData"]/*[local-name()="row"]') as $rowNode) {
            if (!$rowNode instanceof DOMElement) {
                continue;
            }
            $cells = [];
            $maxColumn = -1;
            foreach ($worksheetXPath->query('./*[local-name()="c"]', $rowNode) as $cell) {
                if (!$cell instanceof DOMElement
                    || !preg_match('/^([A-Z]+)/i', $cell->getAttribute('r'), $columnMatch)
                ) {
                    continue;
                }
                $columnIndex = 0;
                foreach (str_split(strtoupper($columnMatch[1])) as $letter) {
                    $columnIndex = $columnIndex * 26 + ord($letter) - 64;
                }
                $columnIndex--;
                if ($columnIndex > 99) {
                    throw new InvalidArgumentException('The spreadsheet has too many columns. Keep it to 100 columns or fewer.');
                }
                $maxColumn = max($maxColumn, $columnIndex);

                $valueNode = $worksheetXPath->query('./*[local-name()="v"]', $cell)->item(0);
                $value = $valueNode ? $valueNode->textContent : '';
                if ($cell->getAttribute('t') === 's') {
                    $sharedStringIndex = filter_var($value, FILTER_VALIDATE_INT);
                    $value = $sharedStringIndex !== false && isset($sharedStrings[$sharedStringIndex])
                        ? $sharedStrings[$sharedStringIndex]
                        : '';
                } elseif ($cell->getAttribute('t') === 'inlineStr') {
                    $value = '';
                    foreach ($worksheetXPath->query('.//*[local-name()="t"]', $cell) as $textNode) {
                        $value .= $textNode->textContent;
                    }
                }
                $cells[$columnIndex] = $value;
            }

            if ($maxColumn < 0) {
                continue;
            }
            for ($columnIndex = 0; $columnIndex <= $maxColumn; $columnIndex++) {
                $cells[$columnIndex] = $cells[$columnIndex] ?? '';
            }
            ksort($cells);
            $cells = array_values($cells);
            if (count(array_filter($cells, static fn($value): bool => trim((string) $value) !== '')) > 0) {
                $rows[] = [
                    'row_number' => max(1, (int) $rowNode->getAttribute('r')),
                    'cells' => $cells,
                ];
            }
            if (count($rows) > 501) {
                throw new InvalidArgumentException('A file can contain at most 500 students.');
            }
        }
    } finally {
        $zip->close();
    }

    return $rows;
}

function student_import_name_column_candidates(array $rows): array
{
    $columnValues = [];
    foreach ($rows as $row) {
        foreach ($row['cells'] as $index => $value) {
            $value = trim((string) preg_replace('/\s+/u', ' ', (string) $value));
            if ($value !== '') {
                $columnValues[$index][] = $value;
            }
        }
    }

    $candidates = [];
    foreach ($columnValues as $index => $values) {
        $validNames = array_values(array_filter($values, static function (string $value): bool {
            return mb_strlen($value, 'UTF-8') >= 2
                && mb_strlen($value, 'UTF-8') <= 120
                && preg_match('/^[\p{L}\p{M}][\p{L}\p{M}\s.,\'\x{2019}-]*$/u', $value) === 1;
        }));
        if (count($validNames) < 2 || count($validNames) / count($values) < 0.75) {
            continue;
        }

        $uniqueNames = array_unique(array_map(
            static fn(string $value): string => mb_strtolower($value, 'UTF-8'),
            $validNames
        ));
        $uniqueness = count($uniqueNames) / count($validNames);
        if ($uniqueness < 0.5) {
            continue;
        }
        $multiWordNames = count(array_filter(
            $validNames,
            static fn(string $value): bool => preg_match('/\s/u', $value) === 1
        ));
        $score = (count($validNames) / count($values)) * 0.7
            + ($multiWordNames / count($validNames)) * 0.2
            + $uniqueness * 0.1;
        $candidates[] = ['index' => (int) $index, 'score' => $score];
    }

    usort($candidates, static fn(array $left, array $right): int => $right['score'] <=> $left['score']);
    return array_values(array_filter(
        $candidates,
        static fn(array $candidate): bool => $candidate['score'] >= 0.75
    ));
}

function student_import_guess_name_column(array $rows): ?int
{
    $candidates = student_import_name_column_candidates($rows);
    if (!$candidates) {
        return null;
    }
    if (isset($candidates[1]) && $candidates[0]['score'] - $candidates[1]['score'] < 0.1) {
        return null;
    }
    return $candidates[0]['index'];
}

function student_import_grouped_name_columns(array $allRows, array $dataRows): array
{
    $groupHeadingColumns = [];
    foreach ($allRows as $row) {
        foreach ($row['cells'] as $index => $value) {
            $heading = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '', (string) $value)));
            if (in_array($heading, ['boy', 'boys', 'girl', 'girls', 'male', 'female'], true)) {
                $groupHeadingColumns[(int) $index] = true;
            }
        }
    }

    $groupedColumns = [];
    foreach (student_import_name_column_candidates($dataRows) as $candidate) {
        $column = (int) $candidate['index'];
        if (!isset($groupHeadingColumns[$column]) && !isset($groupHeadingColumns[$column - 1])) {
            continue;
        }

        $commaNames = 0;
        $nonEmptyNames = 0;
        foreach ($dataRows as $row) {
            $value = trim((string) ($row['cells'][$column] ?? ''));
            if ($value === '') {
                continue;
            }
            $nonEmptyNames++;
            if (strpos($value, ',') !== false) {
                $commaNames++;
            }
        }
        if ($commaNames >= 2 && $commaNames / max(1, $nonEmptyNames) >= 0.2) {
            $groupedColumns[] = $column;
        }
    }
    sort($groupedColumns);
    return $groupedColumns;
}

$teacherId = (int) $user['id'];
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (($_GET['view'] ?? '') === 'sessions') {
        $statement = $pdo->prepare(
            'SELECT rs.id, rs.student_id AS studentId, rs.book, rs.wpm, rs.accuracy, rs.duration_seconds, rs.tricky_words, rs.reading_details, UNIX_TIMESTAMP(rs.created_at) * 1000 AS ts,
                    e.overall_progress_status AS ai_status, e.fluency_rating AS ai_fluency, e.comprehension_rating AS ai_comprehension,
                    e.progress_narrative AS ai_narrative, e.phonics_insight AS ai_phonics, e.comprehension_insight AS ai_comprehension_insight,
                    e.actionable_next_step AS ai_next_step, e.strengths_json, e.struggles_json,
                    qa.score AS quiz_score, qa.total_questions AS quiz_total
             FROM reading_sessions rs 
             LEFT JOIN session_ai_evaluations e ON e.session_id = rs.id
             LEFT JOIN quiz_attempts qa ON qa.session_id = rs.id OR (qa.id = e.quiz_attempt_id)
             WHERE rs.teacher_id = ? ORDER BY rs.created_at DESC'
        );
        $statement->execute([$teacherId]);
        $sessions = $statement->fetchAll();
        $studentStatement = $pdo->prepare('SELECT s.id, s.name, s.color, s.book, sec.name AS section FROM students s INNER JOIN sections sec ON sec.id = s.section_id WHERE s.teacher_id = ? ORDER BY s.name');
        $studentStatement->execute([$teacherId]);
        $roster = $studentStatement->fetchAll();
        $quizStatement = $pdo->prepare(
            'SELECT qa.id AS attempt_id, qa.student_id AS studentId, qa.title, qa.score, qa.total_questions,
                    UNIX_TIMESTAMP(qa.created_at) * 1000 AS ts
             FROM quiz_attempts qa
             INNER JOIN students s ON s.id = qa.student_id AND s.teacher_id = qa.teacher_id
             WHERE qa.teacher_id = ? ORDER BY qa.created_at DESC'
        );
        $quizStatement->execute([$teacherId]);
        $quizReports = $quizStatement->fetchAll();
        foreach ($quizReports as &$quizReport) {
            $quizReport['attempt_id'] = (int) $quizReport['attempt_id'];
            $quizReport['studentId'] = (int) $quizReport['studentId'];
            $quizReport['score'] = (int) $quizReport['score'];
            $quizReport['total_questions'] = (int) $quizReport['total_questions'];
            $quizReport['ts'] = (int) $quizReport['ts'];
        }
        unset($quizReport);
        foreach ($sessions as &$session) {
            $session['id'] = (int) $session['id'];
            $session['studentId'] = (int) $session['studentId'];
            $session['wpm'] = (int) $session['wpm'];
            $session['accuracy'] = (int) $session['accuracy'];
            $session['duration_seconds'] = (int) ($session['duration_seconds'] ?? 0);
            $session['ts'] = (int) $session['ts'];
            $session['quiz_score'] = $session['quiz_score'] !== null ? (int) $session['quiz_score'] : null;
            $session['quiz_total'] = $session['quiz_total'] !== null ? (int) $session['quiz_total'] : null;
            $session['strengths'] = !empty($session['strengths_json']) ? (json_decode((string)$session['strengths_json'], true) ?: []) : [];
            $session['struggles'] = !empty($session['struggles_json']) ? (json_decode((string)$session['struggles_json'], true) ?: []) : [];
            unset($session['strengths_json'], $session['struggles_json']);
        }

        foreach ($roster as &$student) {
            $student['id'] = (int) $student['id'];
        }
        json_response(['students' => $roster, 'sessions' => $sessions, 'quiz_reports' => $quizReports]);
    }
    if (($_GET['view'] ?? '') === 'reports') {
        $sectionStatement = $pdo->prepare('SELECT id, name FROM sections WHERE teacher_id = ? ORDER BY name');
        $sectionStatement->execute([$teacherId]);
        $reportSections = $sectionStatement->fetchAll();
        $studentStatement = $pdo->prepare(
            'SELECT s.id, s.name, s.color, s.wpm, s.accuracy, sec.name AS section,
                    (SELECT e.overall_progress_status FROM session_ai_evaluations e WHERE e.student_id = s.id AND e.teacher_id = s.teacher_id ORDER BY e.created_at DESC, e.id DESC LIMIT 1) AS ai_progress_status,
                    (SELECT e.progress_narrative FROM session_ai_evaluations e WHERE e.student_id = s.id AND e.teacher_id = s.teacher_id ORDER BY e.created_at DESC, e.id DESC LIMIT 1) AS ai_narrative,
                    (SELECT e.phonics_insight FROM session_ai_evaluations e WHERE e.student_id = s.id AND e.teacher_id = s.teacher_id ORDER BY e.created_at DESC, e.id DESC LIMIT 1) AS ai_phonics,
                    (SELECT e.comprehension_insight FROM session_ai_evaluations e WHERE e.student_id = s.id AND e.teacher_id = s.teacher_id ORDER BY e.created_at DESC, e.id DESC LIMIT 1) AS ai_comprehension_insight,
                    (SELECT e.comprehension_rating FROM session_ai_evaluations e WHERE e.student_id = s.id AND e.teacher_id = s.teacher_id ORDER BY e.created_at DESC, e.id DESC LIMIT 1) AS ai_comprehension_rating,
                    (SELECT e.fluency_rating FROM session_ai_evaluations e WHERE e.student_id = s.id AND e.teacher_id = s.teacher_id ORDER BY e.created_at DESC, e.id DESC LIMIT 1) AS ai_fluency,
                    (SELECT e.struggles_json FROM session_ai_evaluations e WHERE e.student_id = s.id AND e.teacher_id = s.teacher_id ORDER BY e.created_at DESC, e.id DESC LIMIT 1) AS ai_struggles_json,
                    (SELECT e.actionable_next_step FROM session_ai_evaluations e WHERE e.student_id = s.id AND e.teacher_id = s.teacher_id ORDER BY e.created_at DESC, e.id DESC LIMIT 1) AS ai_next_step
             FROM students s 
             INNER JOIN sections sec ON sec.id = s.section_id AND sec.teacher_id = s.teacher_id
             WHERE s.teacher_id = ? ORDER BY s.name'
        );
        $studentStatement->execute([$teacherId]);
        $studentRows = $studentStatement->fetchAll();
        $sessionStatement = $pdo->prepare(
            'SELECT rs.id, rs.student_id AS studentId, rs.book, rs.wpm, rs.accuracy, rs.duration_seconds, rs.reading_details, rs.tricky_words, UNIX_TIMESTAMP(rs.created_at) * 1000 AS ts,
                    e.overall_progress_status AS ai_status, e.fluency_rating AS ai_fluency, e.comprehension_rating AS ai_comprehension_rating,
                    e.progress_narrative AS ai_narrative, e.phonics_insight AS ai_phonics, e.comprehension_insight AS ai_comprehension_insight,
                    e.struggles_json AS ai_struggles_json, e.actionable_next_step AS ai_next_step
             FROM reading_sessions rs 
             LEFT JOIN session_ai_evaluations e ON e.session_id = rs.id AND e.teacher_id = rs.teacher_id AND e.student_id = rs.student_id
             WHERE rs.teacher_id = ? ORDER BY rs.created_at DESC'
        );
        $sessionStatement->execute([$teacherId]);
        $reportSessions = $sessionStatement->fetchAll();
        $quizReportStatement = $pdo->prepare(
            'SELECT qa.id AS attempt_id, qa.student_id AS studentId, qa.title, qa.score, qa.total_questions,
                    UNIX_TIMESTAMP(qa.created_at) * 1000 AS ts
             FROM quiz_attempts qa
             INNER JOIN students s ON s.id = qa.student_id AND s.teacher_id = qa.teacher_id
             WHERE qa.teacher_id = ? ORDER BY qa.created_at DESC'
        );
        $quizReportStatement->execute([$teacherId]);
        $quizReports = $quizReportStatement->fetchAll();
        foreach ($quizReports as &$quizReport) {
            $quizReport['attempt_id'] = (int) $quizReport['attempt_id'];
            $quizReport['studentId'] = (int) $quizReport['studentId'];
            $quizReport['score'] = (int) $quizReport['score'];
            $quizReport['total_questions'] = (int) $quizReport['total_questions'];
            $quizReport['ts'] = (int) $quizReport['ts'];
        }
        unset($quizReport);
        foreach ($reportSessions as &$session) {
            $session['id'] = (int) $session['id'];
            $session['studentId'] = (int) $session['studentId'];
            $session['wpm'] = (int) $session['wpm'];
            $session['accuracy'] = (int) $session['accuracy'];
            $session['duration_seconds'] = (int) ($session['duration_seconds'] ?? 0);
            $decodedDetails = json_decode((string) ($session['reading_details'] ?? ''), true);
            $session['words_read'] = is_array($decodedDetails) ? (int) ($decodedDetails['totalWords'] ?? 0) : 0;
            unset($session['reading_details']);
            $session['ts'] = (int) $session['ts'];
            $session['ai_struggles'] = json_decode((string) ($session['ai_struggles_json'] ?? ''), true) ?: [];
            unset($session['ai_struggles_json']);
        }
        foreach ($studentRows as &$student) {
            $student['id'] = (int) $student['id'];
            $student['ai_struggles'] = json_decode((string) ($student['ai_struggles_json'] ?? ''), true) ?: [];
            unset($student['ai_struggles_json']);
        }
        unset($student);
        $resourceStatement = $pdo->prepare(
            'SELECT id, title, genre, level, lexile, words, description, tags_json
             FROM resources WHERE created_by IS NULL OR created_by = ? ORDER BY title'
        );
        $resourceStatement->execute([$teacherId]);
        $recommendationResources = $resourceStatement->fetchAll();
        foreach ($recommendationResources as &$resource) {
            $resource['id'] = (int) $resource['id'];
            $resource['words'] = (int) $resource['words'];
            $resource['tags'] = json_decode((string) $resource['tags_json'], true) ?: [];
            unset($resource['tags_json']);
        }
        unset($resource);
        json_response([
            'students' => $studentRows,
            'sessions' => $reportSessions,
            'quiz_reports' => $quizReports,
            'sections' => $reportSections,
            'recommendation_resources' => $recommendationResources
        ]);
    }

    if (($_GET['view'] ?? '') === 'resources') {
        $statement = $pdo->prepare('SELECT r.id, r.title, r.author, r.genre, r.level, r.lexile, r.words, r.description AS `desc`, r.tags_json, r.story_json, COUNT(ra.id) AS assigned, (SELECT rm.content_text FROM resource_materials rm WHERE rm.resource_id = r.id AND rm.teacher_id = ? ORDER BY rm.id DESC LIMIT 1) AS content FROM resources r LEFT JOIN resource_assignments ra ON ra.resource_id = r.id AND ra.teacher_id = ? WHERE r.created_by IS NULL OR r.created_by = ? GROUP BY r.id ORDER BY r.title');
        $statement->execute([$teacherId, $teacherId, $teacherId]);
        $resources = $statement->fetchAll();
        foreach ($resources as &$resource) {
            $resource['id'] = (int) $resource['id'];
            $resource['words'] = (int) $resource['words'];
            $resource['assigned'] = (int) $resource['assigned'];
            $resource['canDelete'] = true;
            $resource['tags'] = json_decode($resource['tags_json'], true) ?: [];
            $resource['story'] = json_decode((string) ($resource['story_json'] ?? ''), true) ?: [];
            unset($resource['tags_json'], $resource['story_json']);
        }
        json_response(['resources' => $resources]);
    }
    if (($_GET['view'] ?? '') === 'quizzes') {
        $statement = $pdo->prepare('SELECT id, resource_id, title, questions_json FROM teacher_quizzes WHERE teacher_id = ? ORDER BY title');
        $statement->execute([$teacherId]);
        $quizzes = $statement->fetchAll();
        foreach ($quizzes as &$quiz) {
            $quiz['id'] = (int) $quiz['id'];
            $quiz['resource_id'] = $quiz['resource_id'] === null ? null : (int) $quiz['resource_id'];
            $quiz['questions'] = json_decode($quiz['questions_json'], true) ?: [];
            unset($quiz['questions_json']);
        }
        json_response(['quizzes' => $quizzes]);
    }
    if (($_GET['view'] ?? '') === 'dashboard') {
        $studentStatement = $pdo->prepare('SELECT id, name, color, status FROM students WHERE teacher_id = ?');
        $studentStatement->execute([$teacherId]);
        $sessionStatement = $pdo->prepare('SELECT rs.id, rs.student_id AS studentId, s.name AS studentName, s.color, rs.book, rs.wpm, rs.accuracy, UNIX_TIMESTAMP(rs.created_at) * 1000 AS ts FROM reading_sessions rs INNER JOIN students s ON s.id = rs.student_id AND s.teacher_id = rs.teacher_id WHERE rs.teacher_id = ? ORDER BY rs.created_at DESC LIMIT 5');
        $sessionStatement->execute([$teacherId]);
        $summaryStatement = $pdo->prepare('SELECT COUNT(*) AS total, COALESCE(ROUND(AVG(wpm)), 0) AS average_wpm FROM reading_sessions WHERE teacher_id = ?');
        $summaryStatement->execute([$teacherId]);
        json_response(['students' => $studentStatement->fetchAll(), 'sessions' => $sessionStatement->fetchAll(), 'summary' => $summaryStatement->fetch()]);
    }
    if (($_GET['view'] ?? '') === 'struggle') {
        $statement = $pdo->prepare('SELECT rs.tricky_words, s.name AS student_name, s.color FROM reading_sessions rs INNER JOIN students s ON s.id = rs.student_id WHERE rs.teacher_id = ? AND rs.tricky_words <> \'\'');
        $statement->execute([$teacherId]);
        $words = [];
        foreach ($statement->fetchAll() as $row) {
            foreach (array_filter(array_map('trim', explode(',', (string) $row['tricky_words']))) as $word) {
                $key = strtolower($word);
                if (!isset($words[$key])) $words[$key] = ['word' => $word, 'count' => 0, 'students' => [], 'recent' => true];
                $words[$key]['count']++;
                if (!in_array($row['student_name'], $words[$key]['students'], true)) $words[$key]['students'][] = $row['student_name'];
            }
        }
        json_response(['words' => array_values($words)]);
    }
    $sections = $pdo->prepare('SELECT id, name FROM sections WHERE teacher_id = ? ORDER BY id');
    $sections->execute([$teacherId]);
    $students = $pdo->prepare(
        'SELECT s.id, s.name, s.color, s.book, s.wpm, s.accuracy, s.sessions_count AS sessions, s.sessions_this_week AS sessionsThisWeek, s.books_completed AS booksCompleted, s.status, s.last_active AS lastActive, s.notes, sec.name AS section
         FROM students s INNER JOIN sections sec ON sec.id = s.section_id
         WHERE s.teacher_id = ? ORDER BY s.name'
    );
    $students->execute([$teacherId]);
    $rows = $students->fetchAll();
    $protectedStudentIds = student_ids_with_protected_records($pdo, $teacherId);
    $protectedStudentLookup = array_fill_keys($protectedStudentIds, true);
    foreach ($rows as &$row) {
        $row['id'] = (int) $row['id'];
        $row['canDelete'] = !isset($protectedStudentLookup[(int) $row['id']]);
        $row['wpm'] = (int) $row['wpm'];
        $row['accuracy'] = (int) $row['accuracy'];
        $row['sessions'] = (int) $row['sessions'];
        $row['sessionsThisWeek'] = (int) $row['sessionsThisWeek'];
        $row['booksCompleted'] = (int) $row['booksCompleted'];
        $logStatement = $pdo->prepare('SELECT book, DATE_FORMAT(created_at, \'%b %e · %l:%i %p\') AS date, wpm, accuracy FROM reading_sessions WHERE teacher_id = ? AND student_id = ? ORDER BY created_at DESC LIMIT 5');
        $logStatement->execute([$teacherId, $row['id']]);
        $row['log'] = $logStatement->fetchAll();
    }
    $resStatement = $pdo->prepare(
        'SELECT id, title, level, lexile FROM resources WHERE created_by IS NULL OR created_by = ? ORDER BY title'
    );
    $resStatement->execute([$teacherId]);
    json_response([
        'sections' => $sections->fetchAll(),
        'students' => $rows,
        'resources' => $resStatement->fetchAll(),
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed'], 405);
}

$action = $_POST['action'] ?? '';
try {
    if ($action === 'import_students') {
        $upload = $_FILES['student_file'] ?? null;
        if (!is_array($upload) || (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            json_response(['error' => 'Choose an Excel (.xlsx) or CSV file to upload.'], 422);
        }
        if ((int) ($upload['size'] ?? 0) < 1 || (int) $upload['size'] > 5000000) {
            json_response(['error' => 'The file must be smaller than 5 MB.'], 422);
        }
        $extension = strtolower(pathinfo((string) ($upload['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($extension, ['xlsx', 'csv'], true)) {
            json_response(['error' => 'Upload an Excel workbook (.xlsx) or a CSV file.'], 422);
        }

        try {
            $spreadsheetRows = student_import_spreadsheet_rows((string) $upload['tmp_name'], $extension);
        } catch (InvalidArgumentException $exception) {
            json_response(['error' => $exception->getMessage()], 422);
        }
        if (!$spreadsheetRows) {
            json_response(['error' => 'The spreadsheet is empty.'], 422);
        }

        $header = $spreadsheetRows[0]['cells'];
        $nameColumns = [];
        $sectionColumn = null;
        $firstNameColumn = null;
        $lastNameColumn = null;
        $recognizedHeader = false;
        $nameHeaders = [
            'name', 'names', 'student', 'students', 'studentname', 'studentsname',
            'fullname', 'fullnames', 'studentfullname', 'studentsfullname', 'fullnamestudent',
            'fullnameofstudent', 'nameofstudent', 'nameofthestudent', 'namesofstudents', 'studentnameslist',
            'studentlist', 'listofstudents', 'studentroster', 'studentsroster',
            'learner', 'learners', 'learnername', 'learnersname', 'learnerfullname', 'learnersfullname',
            'fullnameoflearner', 'nameoflearner', 'nameoflearners', 'nameofthestudentlearner',
            'learnerdetails', 'learnerlist', 'listoflearners', 'learnerroster',
            'pupil', 'pupils', 'pupilname', 'pupilsname', 'pupilfullname', 'pupilsfullname',
            'fullnameofpupil', 'nameofpupil', 'nameofpupils', 'nameofchild',
            'pupillist', 'listofpupils', 'pupilroster',
            'child', 'children', 'childname', 'childrenname', 'childrenfullname', 'nameofchildren',
            'nameofthechild', 'listofchildren', 'childlist', 'participantsname', 'participantname',
            'enrolleename', 'namamurid',
        ];
        $sectionHeaders = ['section', 'sectionname', 'class', 'classname', 'classroom', 'classsection', 'group', 'groupname', 'homeroom'];
        $otherHeaders = [
            'grade', 'gradelevel', 'age', 'gender', 'sex', 'rollno', 'rollnumber',
            'roll', 'admission', 'admissionno', 'admissionnumber', 'admissionid', 'studentid', 'studentnumber',
            'id', 'dob', 'dateofbirth', 'status', 'number', 'no', 'serialnumber', 'registrationno',
            'firstname', 'givenname', 'lastname', 'surname', 'familyname',
        ];
        foreach ($header as $index => $value) {
            $key = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '', (string) $value)));
            $isNameHeader = in_array($key, $nameHeaders, true)
                || preg_match('/(student|learner|pupil|child).*(name|fullname)/', $key) === 1
                || preg_match('/(name|fullname).*(student|learner|pupil|child)/', $key) === 1;
            if ($isNameHeader) {
                $nameColumns = [$index];
                $recognizedHeader = true;
            } elseif (in_array($key, ['firstname', 'givenname'], true)) {
                $firstNameColumn = $index;
                $recognizedHeader = true;
            } elseif (in_array($key, ['lastname', 'surname', 'familyname'], true)) {
                $lastNameColumn = $index;
                $recognizedHeader = true;
            } elseif (in_array($key, $sectionHeaders, true)) {
                $sectionColumn = $index;
                $recognizedHeader = true;
            } elseif (in_array($key, $otherHeaders, true)) {
                $recognizedHeader = true;
            }
        }
        if (!$nameColumns && $firstNameColumn !== null && $lastNameColumn !== null) {
            $nameColumns = [$firstNameColumn, $lastNameColumn];
        } elseif (!$nameColumns && $firstNameColumn !== null) {
            $nameColumns = [$firstNameColumn];
        } elseif (!$nameColumns && $lastNameColumn !== null) {
            $nameColumns = [$lastNameColumn];
        }
        $hasHeader = $recognizedHeader;
        $importRows = $hasHeader ? array_slice($spreadsheetRows, 1) : $spreadsheetRows;
        $multipleNameColumns = false;
        $commaNameFormat = false;
        $groupedNameColumns = student_import_grouped_name_columns($spreadsheetRows, $importRows);
        if (count($groupedNameColumns) >= 2) {
            $nameColumns = $groupedNameColumns;
            $multipleNameColumns = true;
            $commaNameFormat = true;
        }
        if (!$nameColumns) {
            $inferredColumn = student_import_guess_name_column($importRows);
            if ($inferredColumn === null) {
                json_response([
                    'error' => 'We could not confidently identify the student names. Try a “Student Name” heading, or put names in one clear column and upload again.',
                ], 422);
            }
            $nameColumns = [$inferredColumn];
        }
        if (!$importRows) {
            json_response(['error' => 'The spreadsheet needs at least one student below its heading row.'], 422);
        }
        if (!$commaNameFormat && !$recognizedHeader && count($nameColumns) === 1) {
            $commaNames = 0;
            $nonEmptyNames = 0;
            foreach ($importRows as $row) {
                $candidateName = trim((string) ($row['cells'][$nameColumns[0]] ?? ''));
                if ($candidateName === '') {
                    continue;
                }
                $nonEmptyNames++;
                if (strpos($candidateName, ',') !== false) {
                    $commaNames++;
                }
            }
            $commaNameFormat = $commaNames >= 3 && $commaNames / max(1, $nonEmptyNames) >= 0.6;
        }

        $defaultSectionId = filter_var($_POST['default_section_id'] ?? null, FILTER_VALIDATE_INT);
        $sectionQuery = $pdo->prepare('SELECT id, name FROM sections WHERE teacher_id = ?');
        $sectionQuery->execute([$teacherId]);
        $sectionsByName = [];
        $sectionsById = [];
        foreach ($sectionQuery->fetchAll() as $section) {
            $sectionId = (int) $section['id'];
            $sectionName = (string) $section['name'];
            $sectionsByName[mb_strtolower($sectionName, 'UTF-8')] = $sectionId;
            $sectionsById[$sectionId] = $sectionName;
        }
        if (!$sectionsById) {
            json_response(['error' => 'Create a section before importing students.'], 422);
        }
        if ($defaultSectionId === false || !isset($sectionsById[(int) $defaultSectionId])) {
            json_response(['error' => 'Choose a valid default section before importing students.'], 422);
        }

        if (count($importRows) > 500) {
            json_response(['error' => 'A file can contain at most 500 students.'], 422);
        }
        $errors = [];
        $studentsToInsert = [];
        $seenNames = [];
        $existingNameQuery = $pdo->prepare(
            'SELECT id FROM students WHERE teacher_id = ? AND LOWER(name) = LOWER(?) LIMIT 1'
        );
        foreach ($importRows as $row) {
            $rowNumber = (int) $row['row_number'];
            $cells = $row['cells'];
            $nameParts = [];
            foreach ($nameColumns as $nameColumn) {
                $part = trim((string) preg_replace('/\s+/u', ' ', (string) ($cells[$nameColumn] ?? '')));
                if ($part !== '' && (!$commaNameFormat || strpos($part, ',') !== false)) {
                    $nameParts[] = $part;
                }
            }
            $names = $multipleNameColumns ? $nameParts : [implode(' ', $nameParts)];
            $names = array_values(array_filter($names, static fn(string $name): bool => $name !== ''));
            if (!$names) {
                continue;
            }

            $sectionName = $sectionColumn === null ? '' : trim((string) ($cells[$sectionColumn] ?? ''));
            $sectionId = $sectionName === ''
                ? (int) $defaultSectionId
                : ($sectionsByName[mb_strtolower($sectionName, 'UTF-8')] ?? 0);
            if ($sectionId < 1 || !isset($sectionsById[$sectionId])) {
                $errors[] = $sectionName === ''
                    ? 'Row ' . $rowNumber . ': select a default section or add a section name.'
                    : 'Row ' . $rowNumber . ': section "' . $sectionName . '" does not match one of your sections.';
                continue;
            }

            foreach ($names as $name) {
                if (in_array(mb_strtolower($name, 'UTF-8'), ['boys', 'girls', 'male', 'female', 'total', 'grand total'], true)) {
                    continue;
                }
                if (mb_strlen($name, 'UTF-8') > 120) {
                    $errors[] = 'Row ' . $rowNumber . ': student names must be 120 characters or fewer.';
                    continue;
                }

                $nameKey = mb_strtolower($name, 'UTF-8');
                if (isset($seenNames[$nameKey])) {
                    $errors[] = 'Row ' . $rowNumber . ': "' . $name . '" appears more than once in the spreadsheet.';
                    continue;
                }
                $seenNames[$nameKey] = true;
                $existingNameQuery->execute([$teacherId, $name]);
                if ($existingNameQuery->fetchColumn()) {
                    $errors[] = 'Row ' . $rowNumber . ': a student named "' . $name . '" already exists.';
                    continue;
                }
                $studentsToInsert[] = ['name' => $name, 'section_id' => $sectionId];
            }
        }
        if ($errors) {
            $shownErrors = array_slice($errors, 0, 6);
            if (count($errors) > count($shownErrors)) {
                $remainingErrors = count($errors) - count($shownErrors);
                $shownErrors[] = 'And ' . $remainingErrors . ' more issue(s).';
            }
            json_response([
                'error' => 'No students were imported. ' . implode(' ', $shownErrors),
            ], 422);
        }
        if (!$studentsToInsert) {
            json_response(['error' => 'No student rows were found in the spreadsheet.'], 422);
        }

        $pdo->beginTransaction();
        $insertStudent = $pdo->prepare(
            'INSERT INTO students (teacher_id, section_id, name, color, book, notes) VALUES (?, ?, ?, ?, ?, ?)'
        );
        foreach ($studentsToInsert as $student) {
            $insertStudent->execute([$teacherId, $student['section_id'], $student['name'], '#6fbf5a', '', '']);
        }
        $pdo->commit();
        log_audit($pdo, $teacherId, 'import_students', 'Imported ' . count($studentsToInsert) . ' student(s) from spreadsheet');
        json_response(['ok' => true, 'imported' => count($studentsToInsert)]);
    }

    if ($action === 'save_student') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $sectionId = (int) ($_POST['section_id'] ?? 0);
        $color = trim((string) ($_POST['color'] ?? '#6fbf5a'));
        $book = trim((string) ($_POST['book'] ?? ''));
        if ($name === '' || $sectionId < 1) json_response(['error' => 'Name and section are required'], 422);
        $duplicateCheck = $pdo->prepare('SELECT id FROM students WHERE teacher_id = ? AND name = ? AND id <> ? LIMIT 1');
        $duplicateCheck->execute([$teacherId, $name, $id]);
        if ($duplicateCheck->fetchColumn()) json_response(['error' => 'A student with this name already exists'], 409);
        $check = $pdo->prepare('SELECT id FROM sections WHERE id = ? AND teacher_id = ?');
        $check->execute([$sectionId, $teacherId]);
        if (!$check->fetchColumn()) json_response(['error' => 'Section does not belong to this teacher'], 403);
        if ($id > 0) {
            owned_student($pdo, $teacherId, $id);
            $statement = $pdo->prepare('UPDATE students SET name = ?, section_id = ?, color = ?, book = ? WHERE id = ? AND teacher_id = ?');
            $statement->execute([$name, $sectionId, $color, $book, $id, $teacherId]);
        } else {
            if ($book === '') {
                $starterStmt = $pdo->prepare(
                    "SELECT title FROM resources
                     WHERE (created_by IS NULL OR created_by = ?)
                       AND lexile REGEXP '^[0-9]+L?$'
                       AND CAST(REGEXP_SUBSTR(lexile, '[0-9]+') AS UNSIGNED) BETWEEN 350 AND 475
                     ORDER BY CAST(REGEXP_SUBSTR(lexile, '[0-9]+') AS UNSIGNED) ASC, id ASC
                     LIMIT 1"
                );
                $starterStmt->execute([$teacherId]);
                $starterTitle = $starterStmt->fetchColumn();
                if ($starterTitle) {
                    $book = (string) $starterTitle;
                }
            }
            $statement = $pdo->prepare('INSERT INTO students (teacher_id, section_id, name, color, book, notes) VALUES (?, ?, ?, ?, ?, ?)');
            $statement->execute([$teacherId, $sectionId, $name, $color, $book, '']);
            $id = (int) $pdo->lastInsertId();
        }
        if ($book !== '') {
            $resIdStmt = $pdo->prepare('SELECT id FROM resources WHERE title = ? AND (created_by IS NULL OR created_by = ?) LIMIT 1');
            $resIdStmt->execute([$book, $teacherId]);
            $resId = $resIdStmt->fetchColumn();
            if ($resId) {
                $pdo->prepare('INSERT IGNORE INTO resource_assignments (teacher_id, resource_id, student_id) VALUES (?, ?, ?)')
                    ->execute([$teacherId, (int) $resId, $id]);
            }
        }
        log_audit($pdo, $teacherId, 'student_saved', 'Saved student "' . $name . '" (reading: ' . ($book !== '' ? $book : 'Not set') . ')');
        json_response(['ok' => true, 'id' => $id, 'book' => $book]);
    }
    if ($action === 'update_student_book') {
        $id = (int) ($_POST['id'] ?? 0);
        $book = trim((string) ($_POST['book'] ?? ''));
        if ($id < 1) json_response(['error' => 'Student not found'], 422);
        owned_student($pdo, $teacherId, $id);
        $pdo->prepare('UPDATE students SET book = ? WHERE id = ? AND teacher_id = ?')->execute([$book, $id, $teacherId]);
        if ($book !== '') {
            $resIdStmt = $pdo->prepare('SELECT id FROM resources WHERE title = ? AND (created_by IS NULL OR created_by = ?) LIMIT 1');
            $resIdStmt->execute([$book, $teacherId]);
            $resId = $resIdStmt->fetchColumn();
            if ($resId) {
                $pdo->prepare('INSERT IGNORE INTO resource_assignments (teacher_id, resource_id, student_id) VALUES (?, ?, ?)')
                    ->execute([$teacherId, (int) $resId, $id]);
            }
        }
        log_audit($pdo, $teacherId, 'student_book_updated', 'Set currently reading for student #' . $id . ' to "' . ($book !== '' ? $book : 'Not set') . '"');
        json_response(['ok' => true, 'id' => $id, 'book' => $book]);
    }
    // NEW: rename a student (name only). Used by the "Edit name" button in the student profile pop-up.
    if ($action === 'update_student') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) preg_replace('/\s+/u', ' ', (string) ($_POST['name'] ?? '')));
        if ($id < 1) json_response(['error' => 'Student not found'], 422);
        if ($name === '') json_response(['error' => 'Student name is required'], 422);
        if (mb_strlen($name, 'UTF-8') > 120) json_response(['error' => 'Student name is too long (120 characters max)'], 422);
        owned_student($pdo, $teacherId, $id);
        $duplicateCheck = $pdo->prepare('SELECT id FROM students WHERE teacher_id = ? AND name = ? AND id <> ? LIMIT 1');
        $duplicateCheck->execute([$teacherId, $name, $id]);
        if ($duplicateCheck->fetchColumn()) json_response(['error' => 'A student with this name already exists'], 409);
        $pdo->prepare('UPDATE students SET name = ? WHERE id = ? AND teacher_id = ?')->execute([$name, $id, $teacherId]);
        json_response(['ok' => true, 'id' => $id, 'name' => $name]);
    }
    if ($action === 'delete_students' || $action === 'delete_student') {
        json_response([
            'error' => 'Student records cannot be deleted to protect student data. Use Deactivate Student instead.',
        ], 403);
    }

    if ($action === 'deactivate_student') {
        $id = (int) ($_POST['id'] ?? 0);
        $reason = trim((string) ($_POST['reason'] ?? ''));
        $student = owned_student($pdo, $teacherId, $id);
        if ($reason === '') json_response(['error' => 'A reason is required before deactivating a student'], 422);
        $note = trim((string) $student['notes']);
        $deactivationNote = 'Deactivated ' . date('Y-m-d H:i') . ': ' . $reason;
        $notes = $note === '' ? $deactivationNote : $note . "\n" . $deactivationNote;
        $pdo->prepare('UPDATE students SET status = \'inactive\', notes = ? WHERE id = ? AND teacher_id = ?')->execute([$notes, $id, $teacherId]);
        log_audit($pdo, $teacherId, 'student_deactivated', 'Deactivated student #' . $id . ($reason !== '' ? ' (' . $reason . ')' : ''));
        json_response(['ok' => true]);
    }
    if ($action === 'update_sections') {
        $names = json_decode((string) ($_POST['names'] ?? '[]'), true);
        if (!is_array($names) || count($names) !== 3 || count(array_unique(array_map('strtolower', $names))) !== 3) json_response(['error' => 'Three unique section names are required'], 422);
        $current = $pdo->prepare('SELECT id FROM sections WHERE teacher_id = ? ORDER BY id');
        $current->execute([$teacherId]);
        $ids = $current->fetchAll(PDO::FETCH_COLUMN);
        if (count($ids) !== 3) json_response(['error' => 'Renaming supports exactly three sections'], 409);
        $pdo->beginTransaction();
        $update = $pdo->prepare('UPDATE sections SET name = ? WHERE id = ? AND teacher_id = ?');
        foreach ($ids as $index => $sectionId) $update->execute([trim((string) $names[$index]), $sectionId, $teacherId]);
        $pdo->commit();
        json_response(['ok' => true]);
    }
    if ($action === 'add_section') {
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') json_response(['error' => 'Section name is required'], 422);
        if (mb_strlen($name) > 80) json_response(['error' => 'Section name is too long'], 422);
        $duplicate = $pdo->prepare('SELECT id FROM sections WHERE teacher_id = ? AND LOWER(name) = LOWER(?)');
        $duplicate->execute([$teacherId, $name]);
        if ($duplicate->fetchColumn()) json_response(['error' => 'That section already exists'], 409);
        $statement = $pdo->prepare('INSERT INTO sections (teacher_id, name) VALUES (?, ?)');
        $statement->execute([$teacherId, $name]);
        log_audit($pdo, $teacherId, 'section_added', 'Created section "' . $name . '"');
        json_response(['ok' => true, 'id' => (int) $pdo->lastInsertId()]);
    }
    if ($action === 'save_note') {
        $id = (int) ($_POST['id'] ?? 0);
        owned_student($pdo, $teacherId, $id);
        $pdo->prepare('UPDATE students SET notes = ? WHERE id = ? AND teacher_id = ?')->execute([(string) ($_POST['notes'] ?? ''), $id, $teacherId]);
        json_response(['ok' => true]);
    }
    if ($action === 'record_session') {
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $student = owned_student($pdo, $teacherId, $studentId);
        if ($student['status'] === 'inactive') json_response(['error' => 'Inactive student records cannot receive new sessions'], 409);
        $wpm = max(1, (int) ($_POST['wpm'] ?? 0));
        $accuracy = min(100, max(0, (int) ($_POST['accuracy'] ?? 0)));
        $book = trim((string) ($_POST['book'] ?? 'Free Reading'));
        $readingDetailsRaw = (string) ($_POST['reading_details'] ?? '');
        $readingDetails = ($readingDetailsRaw !== '' && json_decode($readingDetailsRaw, true) !== null)
            ? mb_substr($readingDetailsRaw, 0, 65000, 'UTF-8')
            : null;
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO reading_sessions (teacher_id, student_id, book, wpm, accuracy, duration_seconds, tricky_words, reading_details) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')->execute([$teacherId, $studentId, $book, $wpm, $accuracy, (int) ($_POST['duration_seconds'] ?? 0), (string) ($_POST['tricky_words'] ?? ''), $readingDetails]);
        $sessionId = (int) $pdo->lastInsertId(); // NEW: needed so the recording can be linked to this session
        $newCount = (int) $student['sessions_count'] + 1;
        $newWpm = (int) round((((int) $student['wpm'] * (int) $student['sessions_count']) + $wpm) / $newCount);
        $newAccuracy = (int) round((((int) $student['accuracy'] * (int) $student['sessions_count']) + $accuracy) / $newCount);
        $pdo->prepare('UPDATE students SET wpm = ?, accuracy = ?, sessions_count = ?, sessions_this_week = sessions_this_week + 1, last_active = NOW(), status = ? WHERE id = ? AND teacher_id = ?')->execute([$newWpm, $newAccuracy, $newCount, $newAccuracy < 82 ? 'support' : 'ontrack', $studentId, $teacherId]);
        $pdo->commit();
        json_response(['ok' => true, 'session_id' => $sessionId]); // CHANGED: now returns session_id
    }
    if ($action === 'record_quiz') {
        $studentId = (int) ($_POST['student_id'] ?? 0);
        owned_student($pdo, $teacherId, $studentId);
        $title = trim((string) ($_POST['title'] ?? 'Quiz'));
        $score = max(0, (int) ($_POST['score'] ?? 0));
        $total = max(0, (int) ($_POST['total_questions'] ?? 0));
        $sessionId = filter_input(INPUT_POST, 'session_id', FILTER_VALIDATE_INT) ?: null;

        // Auto-match session if not explicitly passed
        if (!$sessionId) {
            $recentSess = $pdo->prepare('SELECT id FROM reading_sessions WHERE teacher_id = ? AND student_id = ? AND (book = ? OR ? LIKE CONCAT(\'%\', book, \'%\')) ORDER BY created_at DESC LIMIT 1');
            $recentSess->execute([$teacherId, $studentId, $title, $title]);
            $foundSessionId = $recentSess->fetchColumn();
            if ($foundSessionId) {
                $sessionId = (int) $foundSessionId;
            }
        }

        $pdo->prepare('INSERT INTO quiz_attempts (teacher_id, student_id, session_id, title, score, total_questions) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$teacherId, $studentId, $sessionId, $title, $score, $total]);
        $quizAttemptId = (int) $pdo->lastInsertId();

        // If we have a linked session, re-trigger AI evaluation so quiz + reading performance are synthesized
        if ($sessionId) {
            try {
                require_once __DIR__ . '/ai-api.php';
                $sessStmt = $pdo->prepare('SELECT * FROM reading_sessions WHERE id = ? AND teacher_id = ? LIMIT 1');
                $sessStmt->execute([$sessionId, $teacherId]);
                $sessionRow = $sessStmt->fetch();
                if ($sessionRow) {
                    $stuStmt = $pdo->prepare('SELECT s.*, u.grade_level FROM students s LEFT JOIN users u ON u.id = s.teacher_id WHERE s.id = ?');
                    $stuStmt->execute([$studentId]);
                    $stuRow = $stuStmt->fetch() ?: [];

                    $histStmt = $pdo->prepare('SELECT AVG(wpm) AS avg_wpm, AVG(accuracy) AS avg_acc FROM reading_sessions WHERE student_id = ? AND teacher_id = ? AND id <> ?');
                    $histStmt->execute([$studentId, $teacherId, $sessionId]);
                    $histRow = $histStmt->fetch() ?: [];

                    $quizData = ['id' => $quizAttemptId, 'score' => $score, 'total_questions' => $total];
                    $apiKey = get_gemini_api_key();
                    $evaluation = ($apiKey !== '') ? call_gemini_api($apiKey, $sessionRow, $quizData, $stuRow, $histRow) : null;
                    if ($evaluation === null) {
                        $evaluation = evaluate_session_heuristically($sessionRow, $quizData, $stuRow, $histRow);
                    }

                    $upsert = $pdo->prepare(
                        'INSERT INTO session_ai_evaluations 
                         (teacher_id, student_id, session_id, quiz_attempt_id, fluency_rating, comprehension_rating, overall_progress_status, progress_narrative, phonics_insight, comprehension_insight, strengths_json, struggles_json, actionable_next_step, model_name)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE 
                            quiz_attempt_id = VALUES(quiz_attempt_id),
                            fluency_rating = VALUES(fluency_rating),
                            comprehension_rating = VALUES(comprehension_rating),
                            overall_progress_status = VALUES(overall_progress_status),
                            progress_narrative = VALUES(progress_narrative),
                            phonics_insight = VALUES(phonics_insight),
                            comprehension_insight = VALUES(comprehension_insight),
                            strengths_json = VALUES(strengths_json),
                            struggles_json = VALUES(struggles_json),
                            actionable_next_step = VALUES(actionable_next_step),
                            model_name = VALUES(model_name)'
                    );
                    $upsert->execute([
                        $teacherId, $studentId, $sessionId, $quizAttemptId,
                        $evaluation['fluency_rating'], $evaluation['comprehension_rating'], $evaluation['overall_progress_status'],
                        $evaluation['progress_narrative'], $evaluation['phonics_insight'], $evaluation['comprehension_insight'],
                        json_encode($evaluation['strengths_json'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                        json_encode($evaluation['struggles_json'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                        $evaluation['actionable_next_step'], $evaluation['model_name']
                    ]);
                }
            } catch (Throwable $e) {
                error_log('Quiz AI evaluation trigger error: ' . $e->getMessage());
            }
        }

        require_once __DIR__ . '/quiz-report-helper.php';
        ensure_quiz_ai_report($pdo, $teacherId, $quizAttemptId);
        json_response(['ok' => true, 'id' => $quizAttemptId, 'session_id' => $sessionId, 'quiz_report_id' => $quizAttemptId]);
    }

    if ($action === 'delete_session') {
        $sessionId = (int) ($_POST['id'] ?? 0);
        if ($sessionId < 1) json_response(['error' => 'Session not found'], 422);

        // NEW: look up the cloud recording (if any) before the session row goes away
        $recordingLookup = $pdo->prepare('SELECT storage_key FROM session_recordings WHERE session_id = ? AND teacher_id = ?');
        $recordingLookup->execute([$sessionId, $teacherId]);
        $recordingKey = $recordingLookup->fetchColumn();

        $statement = $pdo->prepare('DELETE FROM reading_sessions WHERE id = ? AND teacher_id = ?');
        $statement->execute([$sessionId, $teacherId]);
        if ($statement->rowCount() !== 1) json_response(['error' => 'Session not found'], 404);

        // NEW: remove the recording row and the file in the bucket too
        if ($recordingKey) {
            $pdo->prepare('DELETE FROM session_recordings WHERE session_id = ? AND teacher_id = ?')->execute([$sessionId, $teacherId]);
            try {
                require_once __DIR__ . '/storage.php';
                delete_recording_object((string) $recordingKey);
            } catch (Throwable $storageError) {
                // Session is already deleted; don't fail the request if the cloud delete hiccups.
            }
        }
        json_response(['ok' => true]);
    }
    if ($action === 'assign_resources_to_students') {
        $resourceId = filter_var($_POST['resource_id'] ?? null, FILTER_VALIDATE_INT);
        $rawStudentIds = json_decode((string) ($_POST['student_ids'] ?? ''), true);
        if (!$resourceId || $resourceId < 1) json_response(['error' => 'Choose a reading first'], 422);
        if (!is_array($rawStudentIds) || !$rawStudentIds || count($rawStudentIds) > 500) {
            json_response(['error' => 'Choose between 1 and 500 students'], 422);
        }

        $studentIds = [];
        foreach ($rawStudentIds as $rawStudentId) {
            $studentId = filter_var($rawStudentId, FILTER_VALIDATE_INT);
            if (!$studentId || $studentId < 1) {
                json_response(['error' => 'The selected student list is invalid'], 422);
            }
            $studentIds[] = (int) $studentId;
        }
        $studentIds = array_values(array_unique($studentIds));

        $resourceCheck = $pdo->prepare(
            'SELECT id FROM resources
             WHERE id = ? AND (created_by IS NULL OR created_by = ?)'
        );
        $resourceCheck->execute([$resourceId, $teacherId]);
        if (!$resourceCheck->fetchColumn()) json_response(['error' => 'Resource not found'], 404);

        $placeholders = implode(',', array_fill(0, count($studentIds), '?'));
        $studentsCheck = $pdo->prepare(
            'SELECT id FROM students
             WHERE teacher_id = ? AND status <> \'inactive\' AND id IN (' . $placeholders . ')'
        );
        $studentsCheck->execute(array_merge([$teacherId], $studentIds));
        $validStudentIds = array_map('intval', $studentsCheck->fetchAll(PDO::FETCH_COLUMN));
        if (count($validStudentIds) !== count($studentIds)) {
            json_response(['error' => 'Some selected students are inactive or do not belong to this classroom'], 403);
        }

        try {
            $pdo->beginTransaction();
            $existingAssignment = $pdo->prepare(
                'SELECT 1 FROM resource_assignments
                 WHERE teacher_id = ? AND resource_id = ? AND student_id = ? LIMIT 1'
            );
            $assignment = $pdo->prepare(
                'INSERT INTO resource_assignments (teacher_id, resource_id, student_id)
                 VALUES (?, ?, ?)'
            );
            $assignedCount = 0;
            foreach ($studentIds as $studentId) {
                $existingAssignment->execute([$teacherId, $resourceId, $studentId]);
                if ($existingAssignment->fetchColumn()) {
                    continue;
                }
                $assignment->execute([$teacherId, $resourceId, $studentId]);
                $assignedCount++;
            }
            $pdo->commit();
            json_response([
                'ok' => true,
                'assigned_count' => $assignedCount,
                'already_assigned_count' => count($studentIds) - $assignedCount,
            ]);
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Bulk reading assignment failed: ' . $exception->getMessage());
            json_response(['error' => 'Unable to assign this reading right now. Please try again.'], 500);
        }
    }
    if ($action === 'assign_resource') {
        $resourceId = (int) ($_POST['resource_id'] ?? 0);
        $studentId = (int) ($_POST['student_id'] ?? 0);
        owned_student($pdo, $teacherId, $studentId);
        $resourceCheck = $pdo->prepare('SELECT id FROM resources WHERE id = ?');
        $resourceCheck->execute([$resourceId]);
        if (!$resourceCheck->fetchColumn()) json_response(['error' => 'Resource not found'], 404);
        $pdo->prepare('INSERT INTO resource_assignments (teacher_id, resource_id, student_id) VALUES (?, ?, ?)')->execute([$teacherId, $resourceId, $studentId]);
        log_audit($pdo, $teacherId, 'resource_assigned', 'Assigned resource #' . $resourceId . ' to student #' . $studentId);
        json_response(['ok' => true]);
    }
    if ($action === 'delete_resource') {
        $resourceId = (int) ($_POST['resource_id'] ?? 0);
        if ($resourceId < 1) json_response(['error' => 'Resource not found'], 422);
        $check = $pdo->prepare('SELECT created_by FROM resources WHERE id = ? LIMIT 1');
        $check->execute([$resourceId]);
        if ($check->fetchColumn() === false) json_response(['error' => 'Resource not found'], 404);
        $delete = $pdo->prepare('DELETE FROM resources WHERE id = ?');
        $delete->execute([$resourceId]);
        if ($delete->rowCount() !== 1) json_response(['error' => 'Resource could not be removed'], 409);
        json_response(['ok' => true]);
    }
    if ($action === 'save_resource') {
        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title === '') json_response(['error' => 'Resource title is required'], 422);
        $content = trim((string) ($_POST['content'] ?? ''));
        if ($content === '') json_response(['error' => 'No readable text was extracted from this file'], 422);
        if (mb_strlen($content, 'UTF-8') > 1000000) json_response(['error' => 'Extracted text is too long. Please upload a smaller document.'], 413);
        $baseTitle = mb_substr($title, 0, 190, 'UTF-8');
        $pdo->beginTransaction();
        $titleCheck = $pdo->prepare('SELECT 1 FROM resources WHERE title = ? LIMIT 1');
        $savedTitle = $baseTitle;
        $suffix = 2;
        while (true) {
            $titleCheck->execute([$savedTitle]);
            if (!$titleCheck->fetchColumn()) break;
            $suffixText = ' (' . $suffix++ . ')';
            $savedTitle = mb_substr($baseTitle, 0, 190 - mb_strlen($suffixText, 'UTF-8'), 'UTF-8') . $suffixText;
        }
        $statement = $pdo->prepare('INSERT INTO resources (title, author, genre, level, lexile, words, description, tags_json, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $statement->execute([$savedTitle, trim((string) ($_POST['author'] ?? 'Uploaded material')), trim((string) ($_POST['genre'] ?? 'Uploaded')), trim((string) ($_POST['level'] ?? '')), trim((string) ($_POST['lexile'] ?? '')), max(0, (int) ($_POST['words'] ?? 0)), trim((string) ($_POST['description'] ?? '')), '[]', $teacherId]);
        $resourceId = (int) $pdo->lastInsertId();
        $material = $pdo->prepare('INSERT INTO resource_materials (resource_id, teacher_id, file_name, mime_type, content_text) VALUES (?, ?, ?, ?, ?)');
        $material->execute([$resourceId, $teacherId, trim((string) ($_POST['file_name'] ?? $title)), trim((string) ($_POST['mime_type'] ?? 'text/plain')), $content]);
        $pdo->commit();
        log_audit($pdo, $teacherId, 'resource_uploaded', 'Uploaded reading resource "' . $savedTitle . '"');
        json_response(['ok' => true, 'id' => $resourceId, 'title' => $savedTitle]);
    }
    if ($action === 'save_quiz') {
        $resourceId = (int) ($_POST['resource_id'] ?? 0);
        $resourceId = $resourceId > 0 ? $resourceId : null;
        $title = trim((string) ($_POST['title'] ?? ''));
        $questions = json_decode((string) ($_POST['questions'] ?? '[]'), true);
        if ($title === '' || !is_array($questions) || !$questions) json_response(['error' => 'Quiz title and questions are required'], 422);
        if ($resourceId !== null) {
            $check = $pdo->prepare('SELECT id FROM resources WHERE id = ? AND (created_by IS NULL OR created_by = ?)');
            $check->execute([$resourceId, $teacherId]);
            if (!$check->fetchColumn()) json_response(['error' => 'Resource does not belong to this teacher'], 403);
        }
        $statement = $pdo->prepare('INSERT INTO teacher_quizzes (teacher_id, resource_id, title, questions_json) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE title = VALUES(title), questions_json = VALUES(questions_json)');
        $statement->execute([$teacherId, $resourceId, $title, json_encode($questions)]);
        json_response(['ok' => true]);
    }
    json_response(['error' => 'Unknown action'], 400);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $actionName = is_string($action) ? $action : 'unknown';
    error_log('Student API action "' . $actionName . '" failed: ' . $exception->getMessage());
    $message = $actionName === 'save_resource' ? 'Unable to save resource. Please try again.' : 'Unable to save student data';
    json_response(['error' => $message], 500);
}