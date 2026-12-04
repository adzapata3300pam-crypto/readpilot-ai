<?php

declare(strict_types=1);

/**
 * Shared AI evaluation, recommendation generation, and adaptive reading
 * proficiency helper used by ai-api.php and student-portal-api.php.
 */

function get_gemini_api_key(): string
{
    $key = getenv('GEMINI_API_KEY');
    if ($key !== false && $key !== '') {
        return (string) $key;
    }
    $secretsPaths = [
        dirname(__DIR__, 2) . '/readpilot-secrets.php',
    ];
    foreach ($secretsPaths as $path) {
        if (is_file($path)) {
            $secrets = (array) (require $path);
            if (!empty($secrets['GEMINI_API_KEY'])) {
                return (string) $secrets['GEMINI_API_KEY'];
            }
        }
    }
    return '';
}

function compute_proficiency_tier(int $wpm, int $accuracy): array
{
    if ($wpm < 45 || $accuracy < 75) {
        return [
            'tier' => 'foundational',
            'label' => 'Foundational (Grade 1–2 Bridge)',
            'lexile_min' => 0,
            'lexile_max' => 350,
            'guidance' => 'Below Grade 3 Beginner level. Step down to Grade 1–2 Foundational Bridge texts (short decodable CVC, blend, and sight-word sentences), use Automatic Follow-Along mode for guided modeling, and build to ≥80% accuracy before advancing to Grade 3 Beginner.',
        ];
    }
    if ($wpm < 70 || $accuracy < 85) {
        return [
            'tier' => 'beginner',
            'label' => 'Beginner (Grade 3)',
            'lexile_min' => 351,
            'lexile_max' => 475,
            'guidance' => 'Grade 3 Beginner level. Focus on accuracy, short-vowel/blend decoding, and repeated reading of 350L–475L passages.',
        ];
    }
    if ($wpm < 90 || $accuracy < 92) {
        return [
            'tier' => 'intermediate',
            'label' => 'Intermediate (Grade 3)',
            'lexile_min' => 476,
            'lexile_max' => 580,
            'guidance' => 'Grade 3 Intermediate level. Build smooth phrasing, multisyllabic decoding, and comprehension recall on 480L–580L stories.',
        ];
    }
    return [
        'tier' => 'advanced',
        'label' => 'Advanced (Grade 3+)',
        'lexile_min' => 581,
        'lexile_max' => 1200,
        'guidance' => 'Grade 3+ Advanced level. Challenge with longer informational texts, inferential comprehension, and expressive reading (590L+).',
    ];
}

function parse_resource_lexile(string $lexile): int
{
    if (preg_match('/\d+/', $lexile, $matches)) {
        return (int) $matches[0];
    }
    return 450;
}

function classify_resource_tier(string $lexile, string $level = ''): array
{
    $lex = parse_resource_lexile($lexile);
    if ($lex <= 350 || stripos($level, 'Grade 1') !== false || trim($level) === 'Grade 2') {
        return ['tier' => 'foundational', 'label' => 'Foundational (Grade 1–2)'];
    }
    if ($lex <= 475) {
        return ['tier' => 'beginner', 'label' => 'Beginner'];
    }
    if ($lex <= 580) {
        return ['tier' => 'intermediate', 'label' => 'Intermediate'];
    }
    return ['tier' => 'advanced', 'label' => 'Advanced'];
}

function sync_adaptive_reading_material(PDO $pdo, int $teacherId, int $studentId, int $wpm, int $accuracy): ?array
{
    $proficiency = compute_proficiency_tier($wpm, $accuracy);
    $targetTier = $proficiency['tier'];

    $stmt = $pdo->prepare(
        'SELECT r.id, r.title, r.level, r.lexile,
                EXISTS(
                    SELECT 1 FROM resource_assignments ra
                    WHERE ra.teacher_id = ? AND ra.student_id = ? AND ra.resource_id = r.id
                ) AS already_assigned
         FROM resources r
         WHERE r.created_by IS NULL OR r.created_by = ?
         ORDER BY r.id ASC'
    );
    $stmt->execute([$teacherId, $studentId, $teacherId]);
    $resources = $stmt->fetchAll();

    $bestMatch = null;
    $bestUnassigned = null;
    $targetMid = (int) (($proficiency['lexile_min'] + min($proficiency['lexile_max'], 700)) / 2);
    $bestDist = PHP_INT_MAX;
    $bestUnassignedDist = PHP_INT_MAX;

    foreach ($resources as $res) {
        $resTier = classify_resource_tier((string) ($res['lexile'] ?? ''), (string) ($res['level'] ?? ''));
        if ($resTier['tier'] !== $targetTier) {
            continue;
        }
        $lex = parse_resource_lexile((string) ($res['lexile'] ?? ''));
        $dist = abs($lex - $targetMid);
        if ($dist < $bestDist) {
            $bestDist = $dist;
            $bestMatch = $res;
        }
        if (empty($res['already_assigned']) && $dist < $bestUnassignedDist) {
            $bestUnassignedDist = $dist;
            $bestUnassigned = $res;
        }
    }

    $chosen = $bestUnassigned ?: $bestMatch;
    if ($chosen && empty($chosen['already_assigned'])) {
        $ins = $pdo->prepare(
            'INSERT IGNORE INTO resource_assignments (teacher_id, resource_id, student_id)
             VALUES (?, ?, ?)'
        );
        $ins->execute([$teacherId, (int) $chosen['id'], $studentId]);
    }

    return $chosen ? [
        'id' => (int) $chosen['id'],
        'title' => (string) $chosen['title'],
        'tier' => $proficiency['tier'],
        'label' => $proficiency['label'],
    ] : null;
}

function evaluate_session_heuristically(array $session, ?array $quiz, array $student, array $history): array
{
    $wpm = (int) ($session['wpm'] ?? 0);
    $accuracy = (int) ($session['accuracy'] ?? 0);
    $book = (string) ($session['book'] ?? 'Story');
    $trickyWordsRaw = (string) ($session['tricky_words'] ?? '');
    $trickyWords = array_values(array_filter(array_map('trim', explode(',', $trickyWordsRaw))));
    $prof = compute_proficiency_tier($wpm, $accuracy);

    $quizScore = $quiz ? (int) $quiz['score'] : null;
    $quizTotal = $quiz ? (int) $quiz['total_questions'] : null;
    $quizPct = ($quizScore !== null && $quizTotal > 0) ? round(($quizScore / $quizTotal) * 100) : null;

    if ($prof['tier'] === 'advanced') {
        $fluencyRating = 'advanced';
    } elseif ($prof['tier'] === 'intermediate') {
        $fluencyRating = 'proficient';
    } elseif ($prof['tier'] === 'beginner') {
        $fluencyRating = 'approaching';
    } else {
        $fluencyRating = 'emerging';
    }

    if ($quizPct === null) {
        $compRating = ($accuracy >= 90) ? 'good' : (($accuracy >= 75) ? 'partial' : 'needs_support');
    } elseif ($quizPct >= 90) {
        $compRating = 'excellent';
    } elseif ($quizPct >= 70) {
        $compRating = 'good';
    } elseif ($quizPct >= 50) {
        $compRating = 'partial';
    } else {
        $compRating = 'needs_support';
    }

    $prevAvgWpm = (float) ($history['avg_wpm'] ?? $wpm);
    $wpmDiff = $wpm - $prevAvgWpm;

    if ($fluencyRating === 'advanced' && in_array($compRating, ['excellent', 'good'], true)) {
        $overallStatus = ($wpmDiff >= 10) ? 'rapid_growth' : 'on_track';
    } elseif ($fluencyRating === 'proficient' && in_array($compRating, ['excellent', 'good', 'partial'], true)) {
        $overallStatus = 'on_track';
    } elseif ($fluencyRating === 'emerging' || $compRating === 'needs_support') {
        $overallStatus = 'needs_intervention';
    } else {
        $overallStatus = 'steady';
    }

    $name = htmlspecialchars((string) ($student['name'] ?? 'The student'), ENT_QUOTES, 'UTF-8');
    $narrativeParts = [];
    if ($prof['tier'] === 'advanced') {
        $narrativeParts[] = "{$name} demonstrated expressive, fluent oral reading on \"{$book}\" with {$accuracy}% accuracy at {$wpm} WPM ({$prof['label']}).";
    } elseif ($prof['tier'] === 'intermediate') {
        $narrativeParts[] = "{$name} read \"{$book}\" with solid pacing and decoding ({$accuracy}% accuracy, {$wpm} WPM — {$prof['label']}).";
    } elseif ($prof['tier'] === 'beginner') {
        $narrativeParts[] = "{$name} showed developing Grade 3 Beginner fluency on \"{$book}\" at {$wpm} WPM ({$accuracy}% accuracy).";
    } else {
        $narrativeParts[] = "{$name} is currently reading below Grade 3 Beginner level ({$accuracy}% accuracy at {$wpm} WPM on \"{$book}\") and needs Foundational Grade 1–2 Bridge scaffolding.";
    }

    if ($quizPct !== null) {
        $narrativeParts[] = "In comprehension testing, {$name} achieved {$quizScore}/{$quizTotal} ({$quizPct}%), showing " .
            ($quizPct >= 80 ? 'strong synthesis of the main ideas.' : ($quizPct >= 60 ? 'adequate recall with opportunities to deepen inference.' : 'difficulty with key recall and story details.'));
    }

    $details = !empty($session['reading_details']) ? (json_decode((string) $session['reading_details'], true) ?: []) : [];
    $detailWords = is_array($details['words'] ?? null) ? $details['words'] : [];
    $phonicsCounts = [];
    $attemptHighlights = [];
    foreach ($detailWords as $dw) {
        $w = (string) ($dw['word'] ?? '');
        $att = (int) ($dw['attempts'] ?? 1);
        $mistakes = is_array($dw['mistakes'] ?? null) ? $dw['mistakes'] : [];
        if ($w !== '') {
            $desc = "{$w} ({$att} " . ($att === 1 ? 'try' : 'tries');
            if (!empty($mistakes)) {
                $desc .= '; heard: ' . implode('/', array_slice($mistakes, 0, 2));
            }
            $desc .= ')';
            $attemptHighlights[] = $desc;
        }
        foreach ((array) ($dw['phonics'] ?? []) as $pTag) {
            $phonicsCounts[$pTag] = ($phonicsCounts[$pTag] ?? 0) + 1;
        }
    }
    arsort($phonicsCounts);

    if (!empty($attemptHighlights)) {
        $topPhonics = !empty($phonicsCounts) ? (' Focus phonics: ' . implode(', ', array_slice(array_keys($phonicsCounts), 0, 2)) . '.') : '';
        $phonicsInsight = 'Word-level decoding log: ' . implode(', ', array_slice($attemptHighlights, 0, 4)) . '.' . $topPhonics;
    } elseif (!empty($trickyWords)) {
        $sampleWords = implode(', ', array_slice($trickyWords, 0, 3));
        $phonicsInsight = "Hesitation noted on targeted vocabulary: {$sampleWords}. Recommend reinforcing syllable division and phonics patterns.";
    } else {
        $phonicsInsight = 'Smooth decoding across vocabulary with immediate self-monitoring.';
    }

    if ($quizPct !== null) {
        $compInsight = $quizPct >= 80
            ? 'Solid comprehension grasp; successfully identified plot sequence and character motivation.'
            : 'Literal recall was present, but inference and contextual deduction require reinforcement.';
    } else {
        $compInsight = 'Oral accuracy suggests receptive understanding; follow up with comprehension questions.';
    }

    $strengths = [];
    if ($accuracy >= 90) $strengths[] = "Strong sight word recognition and decoding automaticity ({$accuracy}%)";
    if ($wpm >= 70) $strengths[] = "Confident Grade 3 reading tempo ({$wpm} WPM)";
    if ($quizPct !== null && $quizPct >= 75) $strengths[] = "High comprehension accuracy on post-reading test ({$quizPct}%)";
    if (empty($strengths)) $strengths[] = 'Persistent effort reading aloud through unfamiliar words';

    $struggles = [];
    if (!empty($trickyWords)) {
        $struggles[] = 'Decoding specific vocabulary: ' . implode(', ', array_slice($trickyWords, 0, 4));
    }
    if (!empty($phonicsCounts)) {
        $struggles[] = 'Phonics patterns needing practice: ' . implode(', ', array_slice(array_keys($phonicsCounts), 0, 3));
    }
    if ($accuracy < 85) $struggles[] = "Word-level pronunciation accuracy was {$accuracy}% (target ≥85%)";
    if ($quizPct !== null && $quizPct < 70) $struggles[] = "Comprehension test score fell below target ({$quizPct}%)";
    if (empty($struggles)) $struggles[] = 'Minor pacing fluctuations on longer sentences';

    if ($prof['tier'] === 'foundational') {
        $nextStep = "Assign a Foundational (Grade 1–2 Bridge) passage (e.g., Short Vowel Sound Practice or Pat the Cat and the Red Hat).\nHave the student read first in Automatic Follow-Along mode, then practice struggle words in Manual mode until reaching ≥80% accuracy.";
    } elseif ($prof['tier'] === 'beginner') {
        $nextStep = "Keep the student in Grade 3 Beginner texts (350L–475L) and drill the tricky words from this session.\nRe-read the same story once more to build pacing toward 70+ WPM.";
    } elseif ($prof['tier'] === 'intermediate') {
        $nextStep = "Advance to Grade 3 Intermediate texts (480L–580L) focusing on smooth phrasing and comprehension recall.\nReview any retried phonics patterns before the next reading.";
    } else {
        $nextStep = "Assign Grade 3+ Advanced / Grade 4 enrichment passages (590L+) with deeper comprehension questions.";
    }

    return [
        'fluency_rating' => $fluencyRating,
        'comprehension_rating' => $compRating,
        'overall_progress_status' => $overallStatus,
        'progress_narrative' => implode(' ', $narrativeParts),
        'phonics_insight' => $phonicsInsight,
        'comprehension_insight' => $compInsight,
        'strengths_json' => $strengths,
        'struggles_json' => $struggles,
        'actionable_next_step' => $nextStep,
        'model_name' => 'heuristic-fallback',
    ];
}

function call_gemini_api(string $apiKey, array $session, ?array $quiz, array $student, array $history): ?array
{
    if ($apiKey === '' || preg_match('/[\r\n]/', $apiKey)) {
        return null;
    }

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent';

    $wpm = (int) ($session['wpm'] ?? 0);
    $accuracy = (int) ($session['accuracy'] ?? 0);
    $book = (string) ($session['book'] ?? 'Unknown Book');
    $duration = (int) ($session['duration_seconds'] ?? 0);
    $trickyWords = (string) ($session['tricky_words'] ?? 'None recorded');
    $grade = (string) ($student['grade_level'] ?? 'Grade 3');
    $prof = compute_proficiency_tier($wpm, $accuracy);

    $detailsSummary = 'None recorded';
    if (!empty($session['reading_details'])) {
        $decoded = json_decode((string) $session['reading_details'], true);
        if (is_array($decoded) && !empty($decoded['words'])) {
            $linesOut = [];
            foreach (array_slice($decoded['words'], 0, 15) as $dw) {
                $w = (string) ($dw['word'] ?? '');
                $att = (int) ($dw['attempts'] ?? 1);
                $mis = !empty($dw['mistakes']) ? implode(', ', array_slice((array) $dw['mistakes'], 0, 3)) : 'none';
                $ph = !empty($dw['phonics']) ? implode('/', (array) $dw['phonics']) : 'general';
                $linesOut[] = "{$w}: {$att} tries, misread as [{$mis}], phonics [{$ph}]";
            }
            $detailsSummary = implode('; ', $linesOut);
        }
    }

    $quizScore = $quiz ? (int) $quiz['score'] : 'N/A';
    $quizTotal = $quiz ? (int) $quiz['total_questions'] : 'N/A';
    $prevWpm = round((float) ($history['avg_wpm'] ?? $wpm));
    $prevAcc = round((float) ($history['avg_acc'] ?? $accuracy));

    $prompt = <<<EOT
You are an expert elementary literacy specialist and reading diagnostic evaluator for ReadPilot AI.
Analyze this primary student's reading session and comprehension test performance to dictate their progress report.

STUDENT PROFILE:
- Grade Level: {$grade}
- Detected Proficiency Tier: {$prof['label']}
- Book/Story Read: "{$book}"

PERFORMANCE DATA:
- Oral Reading Fluency: {$wpm} Words Per Minute (WPM)
- Oral Reading Accuracy: {$accuracy}%
- Session Duration: {$duration} seconds
- Tricky / Paused Words: {$trickyWords}
- Detailed Word Attempts & Phonics: {$detailsSummary}
- Comprehension Quiz Score: {$quizScore} out of {$quizTotal}
- Historical Baseline: {$prevWpm} avg WPM, {$prevAcc}% avg accuracy

Note: If the student is at Foundational (Grade 1–2 Bridge) level (<45 WPM or <75% accuracy), explicitly recommend stepping down to Grade 1–2 Foundational Bridge passages, using Automatic Follow-Along mode for guided modeling, and practicing CVC/phonics words before retrying Grade 3 Beginner.

Return a JSON object with EXACTLY this structure:
{
  "fluency_rating": "advanced" | "proficient" | "approaching" | "emerging",
  "comprehension_rating": "excellent" | "good" | "partial" | "needs_support",
  "overall_progress_status": "rapid_growth" | "on_track" | "steady" | "needs_intervention",
  "progress_narrative": "2 to 3 sentences dictating the student's progress and performance this session.",
  "phonics_insight": "Specific observation on decoding, pronunciation, and phonics patterns.",
  "comprehension_insight": "Specific observation on understanding, recall, and quiz result.",
  "strengths": ["Strength 1", "Strength 2"],
  "struggles": ["Struggle or tricky word pattern 1", "Struggle 2"],
  "actionable_next_step": "2 concrete actionable recommendations for the teacher to guide the student's next reading (put each step on its own line)."
}
EOT;

    $payload = [
        'contents' => [
            [
                'role' => 'user',
                'parts' => [['text' => $prompt]],
            ],
        ],
        'generationConfig' => [
            'temperature' => 0.2,
            'responseMimeType' => 'application/json',
        ],
    ];

    $ch = curl_init($url);
    if ($ch === false) {
        return null;
    }

    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'X-Goog-Api-Key: ' . $apiKey],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $httpCode !== 200) {
        return null;
    }

    $data = json_decode((string) $response, true);
    $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
    if (!$text) {
        return null;
    }

    $parsed = json_decode((string) $text, true);
    if (!is_array($parsed) || !isset($parsed['fluency_rating'], $parsed['progress_narrative'])) {
        return null;
    }

    $validFluency = ['advanced', 'proficient', 'approaching', 'emerging'];
    $validComp = ['excellent', 'good', 'partial', 'needs_support'];
    $validStatus = ['rapid_growth', 'on_track', 'steady', 'needs_intervention'];

    return [
        'fluency_rating'          => in_array($parsed['fluency_rating'], $validFluency, true) ? $parsed['fluency_rating'] : 'approaching',
        'comprehension_rating'    => in_array($parsed['comprehension_rating'] ?? '', $validComp, true) ? $parsed['comprehension_rating'] : 'partial',
        'overall_progress_status' => in_array($parsed['overall_progress_status'] ?? '', $validStatus, true) ? $parsed['overall_progress_status'] : 'steady',
        'progress_narrative'      => (string) ($parsed['progress_narrative'] ?? ''),
        'phonics_insight'         => (string) ($parsed['phonics_insight'] ?? ''),
        'comprehension_insight'   => (string) ($parsed['comprehension_insight'] ?? ''),
        'strengths_json'          => is_array($parsed['strengths'] ?? null) ? array_slice($parsed['strengths'], 0, 4) : [],
        'struggles_json'          => is_array($parsed['struggles'] ?? null) ? array_slice($parsed['struggles'], 0, 4) : [],
        'actionable_next_step'    => (string) ($parsed['actionable_next_step'] ?? ''),
        'model_name'              => 'gemini-3.5-flash-lite',
    ];
}

function evaluate_and_recommend_session(PDO $pdo, int $teacherId, int $sessionId): array
{
    $sessStmt = $pdo->prepare(
        'SELECT rs.*, s.name AS student_name
         FROM reading_sessions rs
         INNER JOIN students s ON s.id = rs.student_id
         WHERE rs.id = ? AND rs.teacher_id = ?
         LIMIT 1'
    );
    $sessStmt->execute([$sessionId, $teacherId]);
    $session = $sessStmt->fetch();
    if (!$session) {
        throw new RuntimeException('Reading session not found.');
    }

    $studentId = (int) $session['student_id'];

    $quizStmt = $pdo->prepare(
        'SELECT * FROM quiz_attempts
         WHERE teacher_id = ? AND student_id = ?
           AND (session_id = ? OR (session_id IS NULL AND title = ? AND created_at >= DATE_SUB(?, INTERVAL 2 HOUR)))
         ORDER BY created_at DESC LIMIT 1'
    );
    $quizStmt->execute([$teacherId, $studentId, $sessionId, $session['book'], $session['created_at']]);
    $quiz = $quizStmt->fetch() ?: null;

    $stuStmt = $pdo->prepare(
        'SELECT s.*, u.grade_level
         FROM students s
         LEFT JOIN users u ON u.id = s.teacher_id
         WHERE s.id = ? LIMIT 1'
    );
    $stuStmt->execute([$studentId]);
    $student = $stuStmt->fetch() ?: [];

    $histStmt = $pdo->prepare(
        'SELECT AVG(wpm) AS avg_wpm, AVG(accuracy) AS avg_acc
         FROM reading_sessions
         WHERE student_id = ? AND teacher_id = ? AND id <> ?'
    );
    $histStmt->execute([$studentId, $teacherId, $sessionId]);
    $history = $histStmt->fetch() ?: [];

    $apiKey = get_gemini_api_key();
    $evaluation = $apiKey !== '' ? call_gemini_api($apiKey, $session, $quiz, $student, $history) : null;
    if ($evaluation === null) {
        $evaluation = evaluate_session_heuristically($session, $quiz, $student, $history);
    }

    $upsertStmt = $pdo->prepare(
        'INSERT INTO session_ai_evaluations
         (teacher_id, student_id, session_id, quiz_attempt_id, fluency_rating, comprehension_rating,
          overall_progress_status, progress_narrative, phonics_insight, comprehension_insight,
          strengths_json, struggles_json, actionable_next_step, model_name)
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

    $quizAttemptId = $quiz ? (int) $quiz['id'] : null;
    $upsertStmt->execute([
        $teacherId,
        $studentId,
        $sessionId,
        $quizAttemptId,
        $evaluation['fluency_rating'],
        $evaluation['comprehension_rating'],
        $evaluation['overall_progress_status'],
        $evaluation['progress_narrative'],
        $evaluation['phonics_insight'],
        $evaluation['comprehension_insight'],
        json_encode($evaluation['strengths_json'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        json_encode($evaluation['struggles_json'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        $evaluation['actionable_next_step'],
        $evaluation['model_name'],
    ]);

    if ($quiz && empty($quiz['session_id'])) {
        $pdo->prepare('UPDATE quiz_attempts SET session_id = ? WHERE id = ?')->execute([$sessionId, $quiz['id']]);
    }

    // Always generate a recommendation for the completed reading session
    $wpm = (int) ($session['wpm'] ?? 0);
    $accuracy = (int) ($session['accuracy'] ?? 0);
    $prof = compute_proficiency_tier($wpm, $accuracy);
    $adaptiveAssigned = sync_adaptive_reading_material($pdo, $teacherId, $studentId, $wpm, $accuracy);

    $skillFocus = '[' . $prof['label'] . '] ' . (!empty($evaluation['struggles_json'][0])
        ? (string) $evaluation['struggles_json'][0]
        : 'Fluency & Comprehension Practice');
    $skillFocus = mb_substr($skillFocus, 0, 185, 'UTF-8');

    $notesLines = [
        (string) $evaluation['actionable_next_step'],
        (string) $evaluation['phonics_insight'],
    ];
    if ($adaptiveAssigned) {
        $notesLines[] = 'Adaptive next reading unlocked for student PIN portal: "' . $adaptiveAssigned['title'] . '" (' . $adaptiveAssigned['label'] . ').';
    }
    $practiceNotes = implode("\n", array_filter($notesLines));

    $existingRec = $pdo->prepare(
        'SELECT id FROM recommendations
         WHERE teacher_id = ? AND student_id = ? AND related_book = ? AND status = \'pending\'
         ORDER BY id DESC LIMIT 1'
    );
    $existingRec->execute([$teacherId, $studentId, $session['book']]);
    $existingRecId = $existingRec->fetchColumn();

    if ($existingRecId) {
        $updRec = $pdo->prepare(
            'UPDATE recommendations SET skill_focus = ?, practice_notes = ?, created_at = NOW()
             WHERE id = ? AND teacher_id = ?'
        );
        $updRec->execute([$skillFocus, $practiceNotes, (int) $existingRecId, $teacherId]);
    } else {
        $recStmt = $pdo->prepare(
            'INSERT INTO recommendations (teacher_id, student_id, source, status, related_book, skill_focus, practice_notes)
             VALUES (?, ?, \'ai\', \'pending\', ?, ?, ?)'
        );
        $recStmt->execute([$teacherId, $studentId, $session['book'], $skillFocus, $practiceNotes]);
    }

    return $evaluation;
}
