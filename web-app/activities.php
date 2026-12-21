<?php

// Resolve the MeasureMate app root from this student page's location.
$measuremateRoot = __DIR__;

require_once __DIR__ . '/check_login.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/glame_session_access.php';

$userId    = $_SESSION["user_id"] ?? 0;
$userName  = $_SESSION["user_name"] ?? "Student";
$userEmail = $_SESSION["user_email"] ?? "";
$userRole  = strtolower((string)($_SESSION["user_role"] ?? "student"));
$activitySessionNumber = max(1, min(8, (int)($_POST["week"] ?? $_GET["week"] ?? $_POST["session"] ?? $_GET["session"] ?? 1)));
glameRequireSessionAccess($conn, (int)$userId, $activitySessionNumber, "Activities");

// Same safe profile-photo lookup used by the student dashboard (index.php).
$userProfilePic = "";
if (isset($conn) && $conn instanceof mysqli && $userId) {
    $profileStmt = $conn->prepare("SELECT profile_pic FROM users WHERE id = ? LIMIT 1");
    if ($profileStmt) {
        $profileStmt->bind_param("i", $userId);
        if ($profileStmt->execute()) {
            $profileResult = $profileStmt->get_result();
            if ($profileResult && ($profileRow = $profileResult->fetch_assoc())) {
                $candidatePic = trim((string)($profileRow["profile_pic"] ?? ""));
                // Only allow a local relative image path from the app.
                if ($candidatePic !== "" && !preg_match('~^(?:https?:)?//~i', $candidatePic)
                    && strpos($candidatePic, "..") === false && strpos($candidatePic, "\0") === false) {
                    $userProfilePic = $candidatePic;
                }
            }
        }
        $profileStmt->close();
    }
}
$profileInitial = strtoupper(substr(trim((string)$userName), 0, 1));
if ($profileInitial === "") { $profileInitial = "S"; }


/*
|--------------------------------------------------------------------------
| TEACHER-CONTROLLED ACTIVITIES
|--------------------------------------------------------------------------
| Students only receive activities published and enabled by their assigned
| teacher. The same table is managed from the teacher dashboard.
*/
$activityManagementTableSql = "CREATE TABLE IF NOT EXISTS teacher_activities (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT UNSIGNED NOT NULL,
    session_id TINYINT(3) UNSIGNED DEFAULT NULL,
    title VARCHAR(180) NOT NULL,
    description TEXT DEFAULT NULL,
    category VARCHAR(100) NOT NULL DEFAULT 'General',
    difficulty VARCHAR(30) NOT NULL DEFAULT 'Medium',
    icon VARCHAR(50) NOT NULL DEFAULT '📝',
    questions_json LONGTEXT NOT NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    is_enabled TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_teacher_activity_visibility (teacher_id, is_published, is_enabled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
@mysqli_query($conn, $activityManagementTableSql);
// Add teacher-configured time limit to existing installations safely.
$timeLimitColumn = @mysqli_query($conn, "SHOW COLUMNS FROM teacher_activities LIKE 'time_limit_minutes'");
if ($timeLimitColumn && mysqli_num_rows($timeLimitColumn) === 0) {
    @mysqli_query($conn, "ALTER TABLE teacher_activities ADD COLUMN time_limit_minutes INT UNSIGNED NOT NULL DEFAULT 30 AFTER questions_json");
}
if ($timeLimitColumn) mysqli_free_result($timeLimitColumn);
$sessionColumn = @mysqli_query($conn, "SHOW COLUMNS FROM teacher_activities LIKE 'session_id'");
if ($sessionColumn && mysqli_num_rows($sessionColumn) === 0) {
    @mysqli_query($conn, "ALTER TABLE teacher_activities ADD COLUMN session_id TINYINT(3) UNSIGNED DEFAULT NULL AFTER teacher_id");
}
if ($sessionColumn) mysqli_free_result($sessionColumn);

$studentTeacherId = 0;
if ($userId > 0 && $userRole === "student") {
    $teacherLookup = $conn->prepare("SELECT teacher_id FROM users WHERE id = ? AND LOWER(COALESCE(role,'student')) = 'student' LIMIT 1");
    if ($teacherLookup) {
        $teacherLookup->bind_param("i", $userId);
        $teacherLookup->execute();
        $teacherLookup->bind_result($studentTeacherIdValue);
        if ($teacherLookup->fetch()) $studentTeacherId = (int)$studentTeacherIdValue;
        $teacherLookup->close();
    }
}
$activityAvailableSessions = array();
for ($availableActivitySession = 1; $availableActivitySession <= 8; $availableActivitySession++) {
    if (glameSessionIsUnlocked($conn, (int)$userId, $availableActivitySession)) {
        $activityAvailableSessions[] = $availableActivitySession;
    }
}


/* =========================================================
   SECURE ACTIVITY ATTEMPTS
   - Questions and answer choices are shuffled on the server per attempt.
   - Correct answers are never sent to the browser.
   - The server owns the clock, the saved answers and the final score.
   - An attempt lives in the PHP session (existing mechanism), so a page
     refresh RESUMES it instead of starting a new one.
========================================================= */

// Seconds of network tolerance for a submit that arrives right at the deadline.
const GLAME_SUBMIT_GRACE_SECONDS = 20;

function glame_e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function glame_attempts_init(): void
{
    if (!isset($_SESSION["glame_activity_attempts"]) || !is_array($_SESSION["glame_activity_attempts"])) {
        $_SESSION["glame_activity_attempts"] = [];
    }
}

function glame_attempt_deadline(array $attempt): int
{
    return (int)($attempt["created_at"] ?? 0) + (int)($attempt["time_limit_seconds"] ?? 1800);
}

function glame_json_flags(): int
{
    return JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT;
}

function glame_format_percentage($value): string
{
    $text = number_format((float)$value, 1, ".", "");
    return preg_replace('/\.0$/', '', $text);
}

function glame_format_minutes(int $minutes): string
{
    if ($minutes < 60) return $minutes . " min";
    $hours = intdiv($minutes, 60);
    $rest  = $minutes % 60;
    return $rest > 0 ? $hours . " hr " . $rest . " min" : $hours . " hr";
}

function glame_format_datetime($value): string
{
    $timestamp = strtotime((string)$value);
    return $timestamp ? date("M j, Y g:i A", $timestamp) : "";
}

/* Latest saved submission of this activity for this student (one-submission rule). */
function glame_find_progress(mysqli $conn, int $userId, string $activityType): ?array
{
    $stmt = $conn->prepare("SELECT id, score, total_questions, percentage, completed_at FROM activity_progress WHERE user_id = ? AND activity_type = ? ORDER BY id DESC LIMIT 1");
    if (!$stmt) return null;
    $stmt->bind_param("is", $userId, $activityType);
    $stmt->execute();
    $stmt->bind_result($rowId, $rowScore, $rowTotal, $rowPercentage, $rowCompletedAt);
    $row = null;
    if ($stmt->fetch()) {
        $row = [
            "id" => (int)$rowId,
            "score" => (int)$rowScore,
            "total" => (int)$rowTotal,
            "percentage" => (float)$rowPercentage,
            "completed_at" => (string)$rowCompletedAt
        ];
    }
    $stmt->close();
    return $row;
}

/* Result payload built from a saved database row (no answer keys involved). */
function glame_result_from_row(array $row, bool $timedOut = false): array
{
    return [
        "success" => true,
        "score" => (int)$row["score"],
        "total" => (int)$row["total"],
        "percentage" => (float)$row["percentage"],
        "correct" => (int)$row["score"],
        "id" => (int)$row["id"],
        "submitted_label" => glame_format_datetime($row["completed_at"]),
        "timed_out" => $timedOut
    ];
}

/* Named MySQL lock so two devices cannot insert the same submission twice.
   Returns 1 = acquired, 0 = timed out, -1 = locking unavailable. */
function glame_lock_acquire(mysqli $conn, string $name): int
{
    try {
        $stmt = $conn->prepare("SELECT GET_LOCK(?, 5)");
        if (!$stmt) return -1;
        $stmt->bind_param("s", $name);
        $stmt->execute();
        $stmt->bind_result($got);
        $stmt->fetch();
        $stmt->close();
        return ((int)$got === 1) ? 1 : 0;
    } catch (Throwable $error) {
        return -1;
    }
}

function glame_lock_release(mysqli $conn, string $name): void
{
    try {
        $stmt = $conn->prepare("SELECT RELEASE_LOCK(?)");
        if ($stmt) {
            $stmt->bind_param("s", $name);
            $stmt->execute();
            $stmt->close();
        }
    } catch (Throwable $error) {
        // Nothing else to do; MySQL releases the lock when the connection closes.
    }
}

/* Validates an answer list against this attempt's answer counts.
   Returns a clean list of int|null, or false when anything is invalid. */
function glame_clean_answers($raw, array $answerCounts)
{
    if (!is_array($raw) || count($raw) !== count($answerCounts)) return false;
    $clean = [];
    foreach (array_values($raw) as $index => $value) {
        if ($value === null || $value === "") { $clean[] = null; continue; }
        if (is_bool($value) || is_array($value)) return false;
        $number = filter_var($value, FILTER_VALIDATE_INT);
        if ($number === false || $number < 0 || $number >= (int)$answerCounts[$index]) return false;
        $clean[] = (int)$number;
    }
    return $clean;
}

/* Valid, owned attempt lookup. Returns the attempt array or null. */
function glame_get_attempt(string $token, int $userId, int $teacherId): ?array
{
    if (!preg_match('/^[a-f0-9]{48}$/', $token)) return null;
    glame_attempts_init();
    $attempt = $_SESSION["glame_activity_attempts"][$token] ?? null;
    if (!is_array($attempt)
        || (int)($attempt["student_id"] ?? 0) !== $userId
        || (int)($attempt["teacher_id"] ?? 0) !== $teacherId) {
        return null;
    }
    return $attempt;
}

/* Scores and saves an attempt exactly once. Used by manual submit, automatic
   submit on timeout, and the server-side expiry sweep. */
function glame_finalize_attempt(mysqli $conn, string $token, int $userId, array $answers, bool $timedOut): array
{
    global $activitySessionNumber;
    glame_attempts_init();
    $attempt = $_SESSION["glame_activity_attempts"][$token] ?? null;
    if (!is_array($attempt) || (int)($attempt["student_id"] ?? 0) !== $userId) {
        return ["success" => false, "status" => 400, "message" => "This attempt is invalid or has expired."];
    }

    // Already finalized (for example by another tab): return the stored result.
    if (!empty($attempt["submitted"]) && is_array($attempt["result"] ?? null)) {
        return array_merge($attempt["result"], ["success" => true, "already_submitted" => true]);
    }

    $expectedAnswers = $attempt["expected_answers"] ?? [];
    $answerCounts    = $attempt["answer_counts"] ?? [];
    $total           = count($expectedAnswers);
    if ($total < 1 || count($answers) !== $total || count($answerCounts) !== $total) {
        return ["success" => false, "status" => 422, "message" => "This attempt could not be scored."];
    }

    $activityId   = (int)$attempt["activity_id"];
    $attemptSessionNumber = max(1, min(8, (int)($attempt["session_id"] ?? $activitySessionNumber)));
    $activityType = "activity_" . $activityId;
    $activityName = (string)$attempt["activity_name"];
    $lockName     = "glame_act_" . $userId . "_" . $activityId;

    $lockState = glame_lock_acquire($conn, $lockName);
    if ($lockState === 0) {
        return ["success" => false, "status" => 503, "message" => "The server is busy saving your result. Please try again in a moment."];
    }

    try {
        // One-submission rule, enforced on the server at the moment of saving.
        $existing = glame_find_progress($conn, $userId, $activityType);
        if ($existing) {
            $result = glame_result_from_row($existing, $timedOut);
            $result["already_submitted"] = true;
            $_SESSION["glame_activity_attempts"][$token]["submitted"] = true;
            $_SESSION["glame_activity_attempts"][$token]["result"] = $result;
            return $result;
        }

        $score = 0;
        $answered = 0;
        foreach ($expectedAnswers as $index => $correctDisplayIndex) {
            $selected = $answers[$index] ?? null;
            if ($selected === null) continue;
            $answered++;
            if ((int)$selected === (int)$correctDisplayIndex) $score++;
        }
        $percentage = round(($score / $total) * 100, 2);

        $saveStmt = $conn->prepare("INSERT INTO activity_progress (user_id, activity_type, activity_name, score, total_questions, percentage, completed_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        if (!$saveStmt) {
            return ["success" => false, "status" => 500, "message" => "Unable to prepare the progress record."];
        }
        $saveStmt->bind_param("issiid", $userId, $activityType, $activityName, $score, $total, $percentage);
        $saved = $saveStmt->execute();
        $recordId = $saved ? (int)$saveStmt->insert_id : 0;
        $saveStmt->close();

        if (!$saved) {
            return ["success" => false, "status" => 500, "message" => "Unable to save your activity result. Please try again."];
        }

        // Store item-level evidence for teacher review and complete the A stage.
        $activityTaskNumber = $attemptSessionNumber;
        $attemptNumber = 1;
        $itemSave = @$conn->prepare(
            "INSERT INTO glame_activity_attempts
                (user_id, session_id, task_number, item_number, attempt_number,
                 answer_text, is_correct, points_awarded, feedback, attempted_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
        );
        if ($itemSave) {
            foreach ($expectedAnswers as $index => $correctDisplayIndex) {
                $selected = $answers[$index] ?? null;
                $isCorrect = ($selected !== null && (int)$selected === (int)$correctDisplayIndex) ? 1 : 0;
                $answerText = $selected === null ? "No answer" : (string)$selected;
                $itemNumber = (int)$index + 1;
                $pointsAwarded = $isCorrect ? 1.0 : 0.0;
                $feedbackText = $isCorrect ? "Correct" : "Review this item";
                $itemSave->bind_param("iiiiisids", $userId, $attemptSessionNumber, $activityTaskNumber, $itemNumber, $attemptNumber, $answerText, $isCorrect, $pointsAwarded, $feedbackText);
                @$itemSave->execute();
                // Preserve readable question, selected answer and correct answer for teacher review.
                $questionRecord = $attempt["client_questions"][$index] ?? [];
                $questionText = (string)($questionRecord["question"] ?? ("Question " . $itemNumber));
                $options = is_array($questionRecord["answers"] ?? null) ? $questionRecord["answers"] : [];
                $studentAnswerText = ($selected !== null && isset($options[(int)$selected])) ? (string)$options[(int)$selected] : "No answer";
                $correctAnswerText = isset($options[(int)$correctDisplayIndex]) ? (string)$options[(int)$correctDisplayIndex] : "Answer key unavailable";
                $optionsJson = json_encode($options, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?: "[]";
                $reviewSave = @$conn->prepare("INSERT INTO glame_answer_reviews (user_id, session_id, source_type, source_name, source_attempt_id, item_number, question_text, options_json, student_answer, correct_answer, is_correct, auto_points, max_points, submitted_at) VALUES (?, ?, 'activity', ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())");
                if ($reviewSave) {
                    $reviewSave->bind_param("iisiissssid", $userId, $attemptSessionNumber, $activityName, $recordId, $itemNumber, $questionText, $optionsJson, $studentAnswerText, $correctAnswerText, $isCorrect, $pointsAwarded);
                    @$reviewSave->execute();
                    $reviewSave->close();
                }
            }
            $itemSave->close();
        }
        if (function_exists("glameMarkStepProgress")) {
            glameMarkStepProgress($conn, $userId, $attemptSessionNumber, "A", (float)$percentage);
        }

        $timeSpent = max(0, min(time() - (int)$attempt["created_at"], (int)$attempt["time_limit_seconds"]));
        $result = [
            "success" => true,
            "message" => "Your activity result has been saved.",
            "id" => $recordId,
            "score" => $score,
            "total" => $total,
            "percentage" => $percentage,
            "correct" => $score,
            "incorrect" => $answered - $score,
            "unanswered" => $total - $answered,
            "timed_out" => $timedOut,
            "time_spent_seconds" => $timeSpent,
            "submitted_label" => date("M j, Y g:i A")
        ];
        $_SESSION["glame_activity_attempts"][$token]["submitted"] = true;
        $_SESSION["glame_activity_attempts"][$token]["result"] = $result;
        return $result;
    } catch (Throwable $error) {
        return ["success" => false, "status" => 500, "message" => "Unable to save your activity result. Please try again."];
    } finally {
        if ($lockState === 1) glame_lock_release($conn, $lockName);
    }
}

/* Any attempt whose teacher-defined time has run out is submitted here, on the
   server, using the answers that were saved while the student worked. This is
   what stops a student from gaining extra time by closing and reopening. */
function glame_sweep_expired_attempts(mysqli $conn, int $userId): void
{
    glame_attempts_init();
    foreach (array_keys($_SESSION["glame_activity_attempts"]) as $tokenKey) {
        $token = (string)$tokenKey;
        $attempt = $_SESSION["glame_activity_attempts"][$token] ?? null;
        if (!is_array($attempt) || (int)($attempt["student_id"] ?? 0) !== $userId) continue;

        if (!empty($attempt["submitted"])) {
            if (glame_attempt_deadline($attempt) + 86400 < time()) {
                unset($_SESSION["glame_activity_attempts"][$token]);
            }
            continue;
        }
        if (glame_attempt_deadline($attempt) >= time()) continue;

        $counts = $attempt["answer_counts"] ?? [];
        $draft  = glame_clean_answers($attempt["draft_answers"] ?? null, is_array($counts) ? $counts : []);
        if ($draft === false) $draft = array_fill(0, count($counts), null);

        $result = glame_finalize_attempt($conn, $token, $userId, $draft, true);
        if (!empty($result["success"]) && empty($result["already_submitted"])) {
            if (!isset($_SESSION["glame_activity_notices"]) || !is_array($_SESSION["glame_activity_notices"])) {
                $_SESSION["glame_activity_notices"] = [];
            }
            $_SESSION["glame_activity_notices"][] = [
                "title" => (string)$attempt["activity_name"],
                "score" => (int)$result["score"],
                "total" => (int)$result["total"]
            ];
        }
    }
}

if (empty($_SESSION["glame_activity_csrf"])) {
    $_SESSION["glame_activity_csrf"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["action"])) {
    header("Content-Type: application/json; charset=UTF-8");
    header("Cache-Control: no-store");

    $action = (string)($_POST["action"] ?? "");
    $postedCsrf = (string)($_POST["csrf_token"] ?? "");
    if (!hash_equals((string)($_SESSION["glame_activity_csrf"] ?? ""), $postedCsrf)) {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Your session expired. Refresh the page and try again."]);
        exit();
    }

    if ($userId <= 0 || $userRole !== "student" || $studentTeacherId <= 0) {
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Only an assigned student can access this activity."]);
        exit();
    }

    /* ---------- START OR RESUME AN ATTEMPT ---------- */
    if ($action === "start_activity_attempt") {
        $activityId = (int)($_POST["activity_id"] ?? 0);

        // Submit anything that already ran out of time before deciding what to allow.
        glame_sweep_expired_attempts($conn, (int)$userId);

        $activityStmt = $conn->prepare("SELECT title, questions_json, time_limit_minutes, session_id FROM teacher_activities WHERE id = ? AND (teacher_id = ? OR teacher_id = 0) AND is_published = 1 AND is_enabled = 1 LIMIT 1");
        if (!$activityStmt) {
            http_response_code(500);
            echo json_encode(["success" => false, "message" => "Unable to load this activity."]);
            exit();
        }

        $activityStmt->bind_param("ii", $activityId, $studentTeacherId);
        $activityStmt->execute();
        $activityStmt->bind_result($activityTitle, $questionsJson, $timeLimitMinutes, $activitySessionId);
        $foundActivity = $activityStmt->fetch();
        $activityStmt->close();

        $attemptSessionNumber = ($foundActivity && $activitySessionId !== null)
            ? max(1, min(8, (int)$activitySessionId))
            : $activitySessionNumber;
        if ($foundActivity && !glameSessionIsUnlocked($conn, (int)$userId, $attemptSessionNumber)) {
            http_response_code(403);
            echo json_encode(["success" => false, "message" => "This session is locked by your teacher."]);
            exit();
        }
        $questions = $foundActivity ? json_decode((string)$questionsJson, true) : null;
        if (!$foundActivity || !is_array($questions) || count($questions) < 1 || count($questions) > 100) {
            http_response_code(404);
            echo json_encode(["success" => false, "message" => "This activity is unavailable. Ask your teacher for help."]);
            exit();
        }

        glame_attempts_init();

        // One submission only: a saved result means this activity is closed for the student.
        $activityTypeCheck = "activity_" . $activityId;
        $alreadyRow = glame_find_progress($conn, (int)$userId, $activityTypeCheck);
        if ($alreadyRow) {
            http_response_code(409);
            echo json_encode([
                "success" => false,
                "completed" => true,
                "message" => "You have already submitted this activity. You can review your result, but you cannot take it again.",
                "result" => glame_result_from_row($alreadyRow)
            ], glame_json_flags());
            exit();
        }

        // Resume the running attempt instead of creating a new one (timer is NOT reset).
        foreach ($_SESSION["glame_activity_attempts"] as $resumeToken => $resumeAttempt) {
            if (!is_array($resumeAttempt)
                || (int)($resumeAttempt["student_id"] ?? 0) !== (int)$userId
                || (int)($resumeAttempt["activity_id"] ?? 0) !== $activityId
                || !empty($resumeAttempt["submitted"])
                || !is_array($resumeAttempt["client_questions"] ?? null)
                || glame_attempt_deadline($resumeAttempt) < time()) {
                continue;
            }
            echo json_encode([
                "success" => true,
                "resumed" => true,
                "attempt_token" => (string)$resumeToken,
                "title" => (string)$resumeAttempt["activity_name"],
                "time_limit_seconds" => (int)$resumeAttempt["time_limit_seconds"],
                "remaining_seconds" => max(0, glame_attempt_deadline($resumeAttempt) - time()),
                "answers" => is_array($resumeAttempt["draft_answers"] ?? null) ? array_values($resumeAttempt["draft_answers"]) : [],
                "questions" => $resumeAttempt["client_questions"]
            ], glame_json_flags());
            exit();
        }

        $timeLimitMinutes = max(1, min(600, (int)$timeLimitMinutes));
        shuffle($questions);
        $clientQuestions = [];
        $expectedAnswers = [];
        $answerCounts = [];
        foreach ($questions as $question) {
            if (!is_array($question)) continue;
            $questionText = trim((string)($question["question"] ?? ""));
            $answers = $question["answers"] ?? [];
            $correctIndex = filter_var($question["correct"] ?? null, FILTER_VALIDATE_INT);
            if ($questionText === "" || !is_array($answers) || count($answers) < 2 || count($answers) > 8 || $correctIndex === false || $correctIndex < 0 || $correctIndex >= count($answers)) {
                continue;
            }

            $answerOrder = array_keys(array_values($answers));
            shuffle($answerOrder);
            $shuffledAnswers = [];
            foreach ($answerOrder as $originalAnswerIndex) {
                $shuffledAnswers[] = (string)$answers[$originalAnswerIndex];
            }
            $correctDisplayIndex = array_search((int)$correctIndex, $answerOrder, true);
            if ($correctDisplayIndex === false) continue;

            $clientQuestions[] = ["question" => $questionText, "answers" => $shuffledAnswers];
            $expectedAnswers[] = (int)$correctDisplayIndex;
            $answerCounts[] = count($shuffledAnswers);
        }

        if (!$clientQuestions) {
            http_response_code(422);
            echo json_encode(["success" => false, "message" => "This activity does not contain valid questions."]);
            exit();
        }

        $attemptToken = bin2hex(random_bytes(24));
        $_SESSION["glame_activity_attempts"][$attemptToken] = [
            "student_id" => (int)$userId,
            "teacher_id" => (int)$studentTeacherId,
            "activity_id" => (int)$activityId,
            "session_id" => (int)$attemptSessionNumber,
            "activity_name" => (string)$activityTitle,
            "expected_answers" => $expectedAnswers,
            "answer_counts" => $answerCounts,
            "question_count" => count($clientQuestions),
            "client_questions" => $clientQuestions,
            "draft_answers" => array_fill(0, count($clientQuestions), null),
            "draft_seq" => 0,
            "created_at" => time(),
            "time_limit_seconds" => $timeLimitMinutes * 60,
            "submitted" => false
        ];

        echo json_encode([
            "success" => true,
            "resumed" => false,
            "attempt_token" => $attemptToken,
            "title" => (string)$activityTitle,
            "time_limit_seconds" => $timeLimitMinutes * 60,
            "remaining_seconds" => $timeLimitMinutes * 60,
            "answers" => array_fill(0, count($clientQuestions), null),
            "questions" => $clientQuestions
        ], glame_json_flags());
        exit();
    }

    /* ---------- AUTOSAVE SELECTED ANSWERS (no scoring, no submission) ---------- */
    if ($action === "save_activity_draft") {
        $attemptToken = (string)($_POST["attempt_token"] ?? "");
        $attempt = glame_get_attempt($attemptToken, (int)$userId, (int)$studentTeacherId);
        if (!$attempt) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "This attempt is invalid or has expired."]);
            exit();
        }

        if (!empty($attempt["submitted"])) {
            echo json_encode(array_merge(is_array($attempt["result"] ?? null) ? $attempt["result"] : [], ["success" => false, "finished" => true, "message" => "This activity has already been submitted."]), glame_json_flags());
            exit();
        }

        // Time is up: the saved answers are submitted now; new answers are ignored.
        if (glame_attempt_deadline($attempt) < time()) {
            $counts = $attempt["answer_counts"] ?? [];
            $draft = glame_clean_answers($attempt["draft_answers"] ?? null, $counts);
            if ($draft === false) $draft = array_fill(0, count($counts), null);
            $result = glame_finalize_attempt($conn, $attemptToken, (int)$userId, $draft, true);
            $result["finished"] = !empty($result["success"]);
            if (empty($result["success"])) http_response_code((int)($result["status"] ?? 500));
            echo json_encode($result, glame_json_flags());
            exit();
        }

        $clean = glame_clean_answers(json_decode((string)($_POST["answers_json"] ?? ""), true), $attempt["answer_counts"] ?? []);
        if ($clean === false) {
            http_response_code(422);
            echo json_encode(["success" => false, "message" => "One or more answers are invalid."]);
            exit();
        }

        $sequence = (int)($_POST["seq"] ?? 0);
        if ($sequence >= (int)($attempt["draft_seq"] ?? 0)) {
            $_SESSION["glame_activity_attempts"][$attemptToken]["draft_answers"] = $clean;
            $_SESSION["glame_activity_attempts"][$attemptToken]["draft_seq"] = $sequence;
        }

        echo json_encode([
            "success" => true,
            "remaining_seconds" => max(0, glame_attempt_deadline($attempt) - time())
        ]);
        exit();
    }

    /* ---------- FINAL SUBMISSION (manual or automatic on timeout) ---------- */
    if ($action === "save_activity_progress") {
        $attemptToken = (string)($_POST["attempt_token"] ?? "");
        $attempt = glame_get_attempt($attemptToken, (int)$userId, (int)$studentTeacherId);

        if (!$attempt) {
            // The attempt may already have been submitted and cleaned up (other tab / refresh).
            $fallbackActivityId = (int)($_POST["activity_id"] ?? 0);
            if ($fallbackActivityId > 0) {
                $fallbackRow = glame_find_progress($conn, (int)$userId, "activity_" . $fallbackActivityId);
                if ($fallbackRow) {
                    $fallback = glame_result_from_row($fallbackRow);
                    $fallback["already_submitted"] = true;
                    echo json_encode($fallback, glame_json_flags());
                    exit();
                }
            }
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "This attempt is invalid or has expired. Return to Activities and check its status."]);
            exit();
        }

        if (!empty($attempt["submitted"]) && is_array($attempt["result"] ?? null)) {
            echo json_encode(array_merge($attempt["result"], ["success" => true, "already_submitted" => true]), glame_json_flags());
            exit();
        }

        $answerCounts = $attempt["answer_counts"] ?? [];
        $remaining = glame_attempt_deadline($attempt) - time();
        $clientSaysTimedOut = (($_POST["timed_out"] ?? "0") === "1");

        // Expired on the server clock (small tolerance when the browser reports the timeout).
        $timeExpired = $remaining <= 0 || ($clientSaysTimedOut && $remaining <= 5);

        if ($remaining < -GLAME_SUBMIT_GRACE_SECONDS) {
            // Too late to trust new answers: only what was saved before the deadline counts.
            $answers = glame_clean_answers($attempt["draft_answers"] ?? null, $answerCounts);
            if ($answers === false) $answers = array_fill(0, count($answerCounts), null);
        } else {
            $answers = glame_clean_answers(json_decode((string)($_POST["answers_json"] ?? ""), true), $answerCounts);
            if ($answers === false) {
                http_response_code(422);
                echo json_encode(["success" => false, "message" => "One or more answers are invalid."]);
                exit();
            }
        }

        if (!$timeExpired) {
            $missing = [];
            foreach ($answers as $answerIndex => $answerValue) {
                if ($answerValue === null) $missing[] = $answerIndex + 1;
            }
            if ($missing) {
                http_response_code(422);
                echo json_encode(["success" => false, "message" => "Please answer every question before submitting.", "unanswered" => $missing]);
                exit();
            }
        }

        $result = glame_finalize_attempt($conn, $attemptToken, (int)$userId, $answers, $timeExpired);
        if (empty($result["success"])) http_response_code((int)($result["status"] ?? 500));
        echo json_encode($result, glame_json_flags());
        exit();
    }

    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Unknown activity action."]);
    exit();
}


/* =========================================================
   PAGE DATA (regular page load)
========================================================= */

header("Cache-Control: no-store");

// Submit any attempt whose time already ran out while the student was away.
if ($userId > 0 && $userRole === "student") {
    glame_sweep_expired_attempts($conn, (int)$userId);
}

$autoSubmitNotices = [];
if (!empty($_SESSION["glame_activity_notices"]) && is_array($_SESSION["glame_activity_notices"])) {
    $autoSubmitNotices = $_SESSION["glame_activity_notices"];
    unset($_SESSION["glame_activity_notices"]);
}

// Saved submissions for this student (latest one per activity).
$progressByActivity = [];
if ($userId > 0) {
    $progressStmt = $conn->prepare("SELECT activity_type, score, total_questions, percentage, completed_at FROM activity_progress WHERE user_id = ? ORDER BY id DESC");
    if ($progressStmt) {
        $progressStmt->bind_param("i", $userId);
        $progressStmt->execute();
        $progressStmt->bind_result($progType, $progScore, $progTotal, $progPercentage, $progCompletedAt);
        while ($progressStmt->fetch()) {
            if (strpos((string)$progType, "activity_") !== 0 || isset($progressByActivity[$progType])) continue;
            $progressByActivity[$progType] = [
                "score" => (int)$progScore,
                "total" => (int)$progTotal,
                "percentage" => (float)$progPercentage,
                "completed_at" => glame_format_datetime($progCompletedAt)
            ];
        }
        $progressStmt->close();
    }
}

// Attempts that are running right now (time not yet expired).
$inProgressByActivity = [];
glame_attempts_init();
foreach ($_SESSION["glame_activity_attempts"] as $runningAttempt) {
    if (!is_array($runningAttempt)
        || (int)($runningAttempt["student_id"] ?? 0) !== (int)$userId
        || !empty($runningAttempt["submitted"])) {
        continue;
    }
    $secondsLeft = glame_attempt_deadline($runningAttempt) - time();
    if ($secondsLeft > 0) {
        $inProgressByActivity[(int)$runningAttempt["activity_id"]] = $secondsLeft;
    }
}

$publishedActivities = [];
if ($studentTeacherId > 0) {
    $activityQuery = $conn->prepare("SELECT id, title, description, category, difficulty, icon, questions_json, time_limit_minutes, session_id
        FROM teacher_activities
        WHERE ((teacher_id = 0 AND session_id = ?) OR (teacher_id = ? AND COALESCE(session_id, 1) = ?))
          AND is_published = 1 AND is_enabled = 1
        ORDER BY teacher_id DESC, updated_at DESC, id DESC");
    if ($activityQuery) {
        $activityQuery->bind_param("iii", $activitySessionNumber, $studentTeacherId, $activitySessionNumber);
        $activityQuery->execute();
        $activityResult = $activityQuery->get_result();
        while ($activityRow = $activityResult->fetch_assoc()) {
            $decodedQuestions = json_decode((string)$activityRow["questions_json"], true);
            if (!is_array($decodedQuestions) || count($decodedQuestions) < 1) continue;
            $validQuestions = 0;
            foreach ($decodedQuestions as $question) {
                if (!is_array($question) || trim((string)($question["question"] ?? "")) === "") continue;
                $answers = $question["answers"] ?? [];
                $correct = filter_var($question["correct"] ?? null, FILTER_VALIDATE_INT);
                if (!is_array($answers) || count($answers) < 2 || $correct === false || $correct < 0 || $correct >= count($answers)) continue;
                $validQuestions++;
            }
            if ($validQuestions < 1) continue;

            $activityId = (int)$activityRow["id"];
            $savedResult = $progressByActivity["activity_" . $activityId] ?? null;
            $remainingSeconds = $inProgressByActivity[$activityId] ?? 0;

            if ($savedResult !== null) {
                $status = "submitted";
            } elseif ($remainingSeconds > 0) {
                $status = "in_progress";
            } else {
                $status = "available";
            }

            $publishedActivities[] = [
                "id" => $activityId,
                "session_id" => ($activityRow["session_id"] !== null ? (int)$activityRow["session_id"] : (int)$activitySessionNumber),
                "title" => (string)$activityRow["title"],
                "description" => (string)($activityRow["description"] ?? ""),
                "category" => (string)($activityRow["category"] ?? ""),
                "difficulty" => (string)($activityRow["difficulty"] ?? "Medium"),
                "icon" => (string)($activityRow["icon"] ?? "📝"),
                "time_limit_minutes" => max(1, (int)($activityRow["time_limit_minutes"] ?? 30)),
                "question_count" => $validQuestions,
                "status" => $status,
                "remaining_seconds" => $status === "in_progress" ? (int)$remainingSeconds : 0,
                "result" => $savedResult
            ];
        }
        $activityQuery->close();
    }
}

// Data for the page script. No questions, answers or answer keys are included.
$activityBootstrap = [];
$resumeActivityId = 0;
$resumeLowest = PHP_INT_MAX;
foreach ($publishedActivities as $bootActivity) {
    $activityBootstrap[(string)$bootActivity["id"]] = [
        "id" => $bootActivity["id"],
        "session_id" => $bootActivity["session_id"],
        "title" => $bootActivity["title"],
        "description" => $bootActivity["description"],
        "category" => $bootActivity["category"],
        "difficulty" => $bootActivity["difficulty"],
        "icon" => $bootActivity["icon"],
        "time_limit_minutes" => $bootActivity["time_limit_minutes"],
        "question_count" => $bootActivity["question_count"],
        "status" => $bootActivity["status"],
        "result" => $bootActivity["result"]
    ];
    if ($bootActivity["status"] === "in_progress" && $bootActivity["remaining_seconds"] < $resumeLowest) {
        $resumeLowest = $bootActivity["remaining_seconds"];
        $resumeActivityId = $bootActivity["id"];
    }
}

$activityCounts = ["available" => 0, "in_progress" => 0, "submitted" => 0];
foreach ($publishedActivities as $countActivity) { $status = (string)($countActivity["status"] ?? "available"); if (isset($activityCounts[$status])) $activityCounts[$status]++; }
?>
<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Activities - GLAME</title>

<style>
/* =========================================================
   GLAME ACTIVITIES — one consolidated stylesheet.
   Shell (header, sidebar, page header, cards, buttons) follows the
   student dashboard (index.php). Palette follows the GLAME login colors.
========================================================= */

:root {
    --ink: #17283f;
    --muted: #64748b;
    --navy: #173B63;
    --panel: #102B49;
    --teal: #43B5A0;
    --teal-dark: #218d87;
    --mint: #DCE8F2;
    --blue: #0878D1;
    --orange: #FFAA00;
    --red: #F3263E;
    --green: #00C878;
    --purple: #9639F5;

    --green-text: #0a7d4f;
    --orange-text: #8a5a00;
    --red-text: #c4162c;
    --purple-text: #7b2dd0;

    --paper: #f3f6fa;
    --surface: #ffffff;
    --soft: #f7f9fb;
    --border: #dce5ee;
    --shadow: 0 10px 28px rgba(23, 40, 63, .075);
    --shadow-sm: 0 7px 20px rgba(23, 40, 63, .055);

    --header-h: 70px;
    --menu-size: 42px;
    --sidebar-w: min(300px, 84vw);

    /* Aliases used by the header rules (they were referenced but never defined). */
    --glame-ink: var(--ink);
    --glame-muted: var(--muted);
    --glame-navy: var(--navy);
    --glame-border: var(--border);
}

*, *::before, *::after { box-sizing: border-box; }
[hidden] { display: none !important; }

html { background: var(--paper); }

body {
    margin: 0;
    min-height: 100vh;
    padding-top: var(--header-h);
    background: linear-gradient(135deg, #f5f7fb 0%, #edf3f7 100%);
    color: var(--ink);
    font-family: Inter, "Segoe UI", Roboto, Arial, sans-serif;
    font-size: 15px;
    line-height: 1.5;
    -webkit-font-smoothing: antialiased;
    overflow-x: hidden;
}

button, a, input { font-family: inherit; }
a { text-decoration: none; }
h1, h2, h3, p { margin: 0; }

:focus-visible { outline: 3px solid var(--teal); outline-offset: 2px; }

/* =====================================================
   HEADER (compact shared GLAME topbar)
===================================================== */
.top-header {
    position: fixed;
    top: 0; left: 0; right: 0;
    height: var(--header-h);
    padding: 10px 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255, 255, 255, .96);
    color: var(--glame-ink);
    border-bottom: 1px solid var(--glame-border);
    box-shadow: 0 4px 18px rgba(23, 40, 63, .045);
    -webkit-backdrop-filter: blur(12px);
    backdrop-filter: blur(12px);
    z-index: 1200;
}

.top-header .brand {
    position: absolute;
    left: 50%; top: 50%;
    transform: translate(-50%, -50%);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-width: 0;
    max-width: calc(100% - 190px);
    margin: 0;
    color: inherit;
    text-align: center;
    text-decoration: none;
}

.top-header .brand-logo {
    width: 44px; height: 44px;
    padding: 5px;
    flex: 0 0 44px;
    display: flex; align-items: center; justify-content: center;
    background: #eef5f8;
    border: 1px solid #d7e3ea;
    border-radius: 15px;
}

.top-header .brand-logo img {
    width: 100%; height: 100%;
    object-fit: contain;
    display: block;
}

.top-header .brand-text { min-width: 0; text-align: center; }

.top-header .brand-name {
    font-size: 22px;
    font-weight: 850;
    line-height: 1.2;
    letter-spacing: 1.5px;
    color: #218d87; /* fallback if background-clip:text is unsupported */
    background: linear-gradient(90deg, #1685d1, #218d87, #7b55cf);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
}

.top-header .brand-subtitle {
    margin-top: 2px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: .7px;
    line-height: 1.4;
    color: var(--glame-muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.top-header .header-actions {
    position: absolute;
    top: 50%; right: 24px;
    transform: translateY(-50%);
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 9px;
}

.top-header .header-button {
    width: 39px; height: 39px;
    flex: 0 0 auto;
    display: inline-flex; align-items: center; justify-content: center;
    overflow: hidden;
    padding: 0;
    border: 1px solid #dbe5ec;
    border-radius: 13px;
    background: #f0f5f8;
    color: var(--glame-navy);
    font-size: 19px;
    line-height: 1;
    text-decoration: none;
    cursor: pointer;
    transition: background .2s ease, border-color .2s ease, transform .2s ease;
}

.top-header .header-button:hover {
    background: #e5f4f1;
    border-color: #c7e6e0;
    transform: translateY(-1px);
}

.top-header .header-profile-avatar {
    width: 42px; height: 42px;
    flex: 0 0 auto;
    display: inline-flex; align-items: center; justify-content: center;
    overflow: hidden;
    border: 2px solid #d9e8eb;
    border-radius: 50%;
    background: linear-gradient(135deg, #218d87, #6bc7b6);
    color: #fff;
    font-size: 16px;
    font-weight: 800;
    line-height: 1;
    text-decoration: none;
}
.top-header .header-profile-avatar:hover { background: linear-gradient(135deg, #218d87, #6bc7b6); }

.header-profile-avatar img,
.sidebar-avatar img { display: block; width: 100%; height: 100%; object-fit: cover; }

/* =====================================================
   MENU BUTTON
===================================================== */
.index-menu-button {
    position: fixed;
    top: calc((var(--header-h) - var(--menu-size)) / 2.3);
    left: 16px;
    width: var(--menu-size); height: var(--menu-size);
    display: flex; align-items: center; justify-content: center;
    padding: 0;
    border: 1px solid rgba(23, 43, 67, .18);
    border-radius: 12px;
    background: linear-gradient(135deg, #D5EAF5 0%, #63C5B5 100%);
    color: #172B43;
    font-size: 23px;
    font-weight: 800;
    line-height: 1;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(23, 43, 67, .18);
    transition: background .2s ease, box-shadow .2s ease;
    z-index: 1210;
}
.index-menu-button::after { content: ""; position: absolute; inset: -4px; } /* larger tap area */

.index-menu-button:hover {
    background: linear-gradient(135deg, #B9DFED 0%, #42B6A7 100%);
    box-shadow: 0 5px 14px rgba(23, 43, 67, .22);
}

/* =========================================================
   SIDEBAR (same structure and behavior as index.php)
========================================================= */

.index-sidebar {
    position: fixed;
    top: var(--header-h); left: 0;
    width: var(--sidebar-w);
    height: calc(100vh - var(--header-h));
    height: calc(100dvh - var(--header-h));
    padding: 22px 16px calc(26px + env(safe-area-inset-bottom, 0px));
    background: #fff;
    color: var(--ink);
    border-right: 1px solid var(--border);
    border-radius: 0 18px 0 0;
    box-shadow: 12px 0 32px rgba(23, 40, 63, .08);
    overflow-y: auto;
    -webkit-overflow-scrolling: touch;
    overscroll-behavior: contain;
    transform: translateX(-105%);
    visibility: hidden;
    transition: transform .28s ease, visibility .28s ease;
    z-index: 1150;
}
.index-sidebar.open { transform: translateX(0); visibility: visible; }

.index-sidebar .sidebar-title {
    margin: 10px 12px 12px;
    color: #8493a4;
    font-size: 10px; font-weight: 800;
    letter-spacing: 1.4px;
    text-transform: uppercase;
}

.index-sidebar .sidebar-link {
    min-height: 46px;
    display: flex; align-items: center; gap: 12px;
    padding: 12px 14px;
    margin-bottom: 5px;
    color: #475a70;
    font-size: 13px; font-weight: 650;
    border: 1px solid transparent;
    border-radius: 11px;
    transition: all .2s ease;
}
.index-sidebar .sidebar-link:hover {
    color: var(--teal-dark);
    background: #eef8f6;
    border-color: #d9efea;
    transform: translateX(2px);
}
.index-sidebar .sidebar-link.active {
    color: #fff;
    background: linear-gradient(110deg, #1c304b, #315a70);
    border-color: transparent;
    box-shadow: 0 5px 12px rgba(28, 48, 75, .15);
}
.index-sidebar .sidebar-link-icon { width: 25px; text-align: center; font-size: 17px; flex: 0 0 25px; }

.index-sidebar .sidebar-logout {
    display: flex; align-items: center; gap: 10px;
    margin-top: 8px;
    padding: 10px 12px;
    color: #b64d4d;
    font-size: 14px; font-weight: 600;
    border: 1px solid transparent;
    border-radius: 10px;
}
.index-sidebar .sidebar-logout:hover { background: #fff1f0; border-color: #f8dedd; }

.index-sidebar .sidebar-profile { margin-top: 28px; padding-top: 18px; border-top: 1px solid #e9eef3; }
.sidebar-profile-link { display: block; color: inherit; border-radius: 14px; }
.sidebar-profile-link:hover .sidebar-profile-user { background: #eefaf8; }
.index-sidebar .sidebar-profile-user {
    display: flex; align-items: center; gap: 10px;
    padding: 12px; margin-top: 8px;
    background: #f7f9fb;
    border-radius: 12px;
}
.index-sidebar .sidebar-avatar {
    width: 42px; height: 42px; flex: 0 0 auto;
    display: inline-flex; align-items: center; justify-content: center;
    overflow: hidden;
    font-size: 16px; font-weight: 800;
    color: var(--teal-dark);
    background: linear-gradient(135deg, #e6f6f2, #e9f0f8);
    border: 1px solid #d6e8e5;
    border-radius: 50%;
}
.index-sidebar .sidebar-avatar img { display: block; width: 100%; height: 100%; object-fit: cover; }
.index-sidebar .sidebar-user-info { display: flex; flex-direction: column; min-width: 0; }
.index-sidebar .sidebar-user-info strong { color: var(--ink); font-size: 14px; overflow-wrap: anywhere; }
.index-sidebar .sidebar-user-info span { color: var(--muted); font-size: 12px; }

/* Overlay starts below the header and fades in/out */
.index-sidebar-overlay {
    position: fixed;
    inset: var(--header-h) 0 0 0;
    background: rgba(18, 32, 50, .42);
    -webkit-backdrop-filter: blur(2px);
    backdrop-filter: blur(2px);
    opacity: 0;
    pointer-events: none;
    transition: opacity .25s ease;
    z-index: 1100;
}
.index-sidebar-overlay.show { opacity: 1; pointer-events: auto; }

/* =========================================================
   MAIN CONTENT + PAGE HEADER
========================================================= */

.index-main-content {
    min-width: 0;
    min-height: calc(100vh - var(--header-h));
    padding: 30px 28px 48px;
}
.index-content-container { width: 100%; max-width: 1160px; margin: 0 auto; }

.index-page-header {
    position: relative;
    margin-bottom: 18px;
    padding: 25px 22px;
    text-align: center;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 18px;
    box-shadow: var(--shadow);
}
.index-page-header h1 {
    display: flex; align-items: center; justify-content: center; gap: 8px;
    margin-bottom: 7px;
    color: var(--ink);
    font-size: 24px; font-weight: 800;
    letter-spacing: -.35px;
}
.index-page-header p { color: var(--muted); font-size: 14px; }

/* =========================================================
   SHARED COMPONENTS
========================================================= */

.panel {
    padding: 24px;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 18px;
    box-shadow: var(--shadow);
}

.btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 8px;
    min-height: 44px;
    padding: 0 20px;
    font-size: 13px; font-weight: 800;
    line-height: 1.2;
    text-align: center;
    border: 1px solid transparent;
    border-radius: 10px;
    cursor: pointer;
    transition: transform .18s ease, background .18s ease, border-color .18s ease, box-shadow .18s ease;
}
.btn:hover:not(:disabled) { transform: translateY(-1px); }
.btn:disabled { opacity: .5; cursor: not-allowed; }

.btn-primary { color: #102c3b; background: linear-gradient(105deg, #d9edf0, #59bfae); }
.btn-primary:hover:not(:disabled) { background: linear-gradient(105deg, #cbe7e9, #43ad9d); }

.btn-dark { color: #fff; background: linear-gradient(110deg, #173B63, #315a70); box-shadow: 0 5px 12px rgba(23, 59, 99, .16); }
.btn-dark:hover:not(:disabled) { background: linear-gradient(110deg, #102B49, #28506a); }

.btn-ghost { color: var(--navy); background: #fff; border-color: var(--border); }
.btn-ghost:hover:not(:disabled) { background: #eef8f6; border-color: #c7e5df; }

.btn-lg { min-height: 50px; padding: 0 28px; font-size: 14px; }

.chip {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 4px 10px;
    color: #475a70;
    font-size: 12px; font-weight: 700;
    line-height: 1.3;
    background: #f0f5f8;
    border: 1px solid #dbe5ec;
    border-radius: 999px;
}
.chip-category { color: var(--purple-text); background: rgba(150, 57, 245, .08); border-color: rgba(150, 57, 245, .2); }
.chip-easy   { color: var(--green-text);  background: rgba(0, 200, 120, .10); border-color: rgba(0, 200, 120, .28); }
.chip-medium { color: var(--orange-text); background: rgba(255, 170, 0, .14); border-color: rgba(255, 170, 0, .38); }
.chip-hard   { color: var(--red-text);    background: rgba(243, 38, 62, .08); border-color: rgba(243, 38, 62, .25); }

.status-badge {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 5px 11px;
    font-size: 12px; font-weight: 800;
    line-height: 1.2;
    white-space: nowrap;
    border: 1px solid transparent;
    border-radius: 999px;
}
.status-badge::before { content: ""; width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
.status-badge--available   { color: var(--teal-dark);  background: rgba(67, 181, 160, .12); border-color: rgba(67, 181, 160, .35); }
.status-badge--in_progress { color: var(--blue);       background: rgba(8, 120, 209, .09);  border-color: rgba(8, 120, 209, .28); }
.status-badge--submitted   { color: var(--green-text); background: rgba(0, 200, 120, .11);  border-color: rgba(0, 200, 120, .32); }

.progress { height: 8px; overflow: hidden; background: #e7eef2; border-radius: 999px; }
.progress-fill { height: 100%; width: 0; background: linear-gradient(90deg, #218d87, #65c6b3); border-radius: inherit; transition: width .3s ease; }

.notice {
    display: flex; align-items: flex-start; gap: 10px;
    margin-bottom: 16px;
    padding: 13px 16px;
    font-size: 14px; line-height: 1.5;
    background: #eaf3fb;
    color: #0b4f8a;
    border: 1px solid rgba(8, 120, 209, .25);
    border-left: 4px solid var(--blue);
    border-radius: 12px;
}
.notice-warn { color: #6b4500; background: rgba(255, 170, 0, .12); border-color: rgba(255, 170, 0, .4); border-left-color: var(--orange); }
.notice-error { color: #8f0f20; background: rgba(243, 38, 62, .07); border-color: rgba(243, 38, 62, .25); border-left-color: var(--red); }
.notice-success { color: #08603d; background: rgba(0, 200, 120, .09); border-color: rgba(0, 200, 120, .3); border-left-color: var(--green); }

/* =========================================================
   ACTIVITY LIST
========================================================= */

.activities-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 17px;
}

.activity-card {
    position: relative;
    display: flex; flex-direction: column; gap: 12px;
    min-width: 0;
    padding: 22px;
    overflow: hidden;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 17px;
    box-shadow: var(--shadow-sm);
    transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
}
.activity-card::before { content: ""; position: absolute; top: 0; left: 0; right: 0; height: 3px; background: linear-gradient(90deg, #218d87, #77c9b9); }
.activity-card:hover { transform: translateY(-3px); border-color: #c7e5df; box-shadow: 0 13px 28px rgba(23, 40, 63, .09); }
.activity-card.status-in_progress::before { background: linear-gradient(90deg, #0878D1, #39a9f5); }
.activity-card.status-submitted::before { background: linear-gradient(90deg, #00a862, #00C878); }

.activity-card-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; }

.activity-icon {
    width: 51px; height: 51px; flex: 0 0 auto;
    display: flex; align-items: center; justify-content: center;
    font-size: 25px;
    color: var(--navy);
    background: linear-gradient(135deg, #e8f7f3, #edf3fa);
    border: 1px solid #d9ebe7;
    border-radius: 15px;
}

.activity-title { color: var(--ink); font-size: 17px; font-weight: 800; letter-spacing: -.2px; line-height: 1.3; overflow-wrap: anywhere; }
.activity-desc {
    color: var(--muted); font-size: 13px; line-height: 1.7;
    overflow-wrap: anywhere;
    display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;
}
.activity-meta { display: flex; flex-wrap: wrap; gap: 7px; }

.activity-state {
    padding: 12px 14px;
    font-size: 13px;
    background: var(--soft);
    border: 1px solid #e9eef3;
    border-radius: 13px;
}
.activity-state--progress { color: #0b4f8a; background: #eaf3fb; border-color: rgba(8, 120, 209, .2); }
.activity-state-row { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin-bottom: 8px; }
.activity-state-score { color: var(--ink); font-size: 18px; font-weight: 800; }
.activity-state-score small { color: var(--muted); font-size: 12px; font-weight: 700; }
.activity-state-pct { color: var(--green-text); font-weight: 800; }
.activity-state-note { margin-top: 8px; color: var(--muted); font-size: 12px; }

.activity-actions { margin-top: auto; padding-top: 4px; display: flex; }
.activity-actions .btn { width: 100%; }

.empty-state { grid-column: 1 / -1; align-items: center; text-align: center; padding: 38px 22px; }
.empty-state:hover { transform: none; }

/* Activity landing page refresh */
.activity-overview{display:flex;align-items:center;justify-content:space-between;gap:24px;margin:0 0 18px;padding:25px 28px;background:linear-gradient(120deg,#173b63 0%,#246d83 100%);color:#fff;border-radius:20px;box-shadow:0 12px 26px rgba(23,59,99,.14)}
.activity-overview-copy{max-width:520px}.overview-kicker{display:inline-block;margin-bottom:7px;font-size:10px;font-weight:800;letter-spacing:1.7px;color:#c7e8f4}.activity-overview h2{margin-bottom:7px;font-size:25px;font-weight:850;letter-spacing:-.4px}.activity-overview p{max-width:510px;color:#e3f0f7;font-size:13px;line-height:1.65}
.overview-counts{display:grid;grid-template-columns:repeat(4,minmax(76px,1fr));gap:9px;flex:0 0 auto}.overview-count{min-width:76px;padding:13px 11px;text-align:center;border:1px solid rgba(255,255,255,.2);background:rgba(255,255,255,.11);border-radius:13px}.count-number{display:block;font-size:22px;line-height:1.2;font-weight:850;color:#fff}.count-label{display:block;margin-top:4px;font-size:10px;font-weight:700;color:#e2f1f8;white-space:nowrap}
.activity-toolbar{display:flex;align-items:center;gap:12px;margin:0 0 17px;padding:12px;background:#fff;border:1px solid var(--border);border-radius:14px;box-shadow:var(--shadow-sm)}.activity-search-wrap{display:flex;align-items:center;gap:9px;flex:1;min-width:150px;padding:0 12px;height:43px;background:#f7f9fb;border:1px solid #e4ebf2;border-radius:10px;color:#8292a4}.activity-search-wrap span{font-size:22px;line-height:1}.activity-search-wrap input{width:100%;min-width:0;border:0;outline:0;background:transparent;color:var(--ink);font-size:13px}.activity-toolbar select{height:43px;min-width:155px;padding:0 12px;border:1px solid #e4ebf2;border-radius:10px;background:#f7f9fb;color:#34475f;font-size:13px;font-weight:650}.activity-filter-count{color:var(--muted);font-size:12px;font-weight:700;white-space:nowrap}
.activities-grid{gap:18px}.activity-card{padding:22px;border-radius:18px}.activity-card::before{height:4px}.activity-icon{width:56px;height:56px;border-radius:16px;font-size:27px}.activity-title{font-size:18px}.activity-desc{min-height:42px}.activity-actions .btn{min-height:46px;border-radius:12px}.activity-card[hidden]{display:none!important}.activity-no-filter-results{grid-column:1/-1;padding:30px;text-align:center;color:var(--muted);background:#fff;border:1px dashed #cbd8e5;border-radius:16px}
/* Activity list: five visible rows, with an expand/collapse control. */
.activity-card {
    background: linear-gradient(145deg, #f4fafc 0%, #edf5f8 100%);
    border-color: #d6e5ec;
}
.activity-card:hover {
    border-color: #acd4d0;
    box-shadow: 0 13px 28px rgba(23, 59, 99, .10);
}
.activity-card .activity-state {
    background: rgba(255,255,255,.72);
    border-color: #dce8ed;
}
.activity-list-controls {
    display: flex;
    justify-content: center;
    margin: 20px 0 4px;
}
.activity-toggle-button {
    min-width: 190px;
    min-height: 42px;
    color: #1c6570;
    background: #e8f4f5;
    border-color: #c7e1e3;
    font-weight: 800;
}
.activity-toggle-button:hover:not(:disabled) {
    background: #dceef0;
    border-color: #a9d2d5;
}
@media(max-width:650px) {
    .activity-card { background: linear-gradient(145deg, #f5fafc 0%, #edf5f8 100%); }
    .activity-list-controls { margin-top: 16px; }
    .activity-toggle-button { width: 100%; }
}
@media(max-width:900px){.activity-overview{align-items:flex-start;flex-direction:column}.overview-counts{width:100%}}@media(max-width:650px){.activity-overview{padding:20px 17px;gap:17px}.activity-overview h2{font-size:22px}.overview-counts{grid-template-columns:repeat(2,minmax(0,1fr))}.activity-toolbar{align-items:stretch;flex-direction:column}.activity-search-wrap,.activity-toolbar select{width:100%}.activity-filter-count{align-self:flex-end}}

/* =========================================================
   ACTIVITY VIEWS (intro, quiz, result)
========================================================= */

.back-link {
    display: inline-flex; align-items: center; gap: 6px;
    margin-bottom: 14px;
    padding: 8px 14px;
    color: var(--navy);
    font-size: 13px; font-weight: 800;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 10px;
    cursor: pointer;
    transition: background .18s ease, border-color .18s ease;
}
.back-link:hover { background: #eef8f6; border-color: #c7e5df; }

/* ----- Intro ----- */
.intro-head { display: flex; align-items: center; gap: 16px; margin-bottom: 20px; }
.intro-head h2 { color: var(--ink); font-size: 22px; font-weight: 800; letter-spacing: -.3px; line-height: 1.25; overflow-wrap: anywhere; }
.intro-head .activity-meta { margin-top: 9px; }

.section-label { margin-bottom: 8px; color: #8493a4; font-size: 11px; font-weight: 800; letter-spacing: 1.2px; text-transform: uppercase; }

.instructions-box {
    margin-bottom: 18px;
    padding: 16px 18px;
    background: linear-gradient(110deg, #edf8f6, #fff);
    border: 1px solid #d8ebe7;
    border-radius: 14px;
}
.instructions-box p { color: #2b3d55; font-size: 14px; line-height: 1.75; white-space: pre-line; overflow-wrap: anywhere; }

.info-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-bottom: 18px; }
.info-tile { padding: 14px 16px; background: var(--soft); border: 1px solid #e9eef3; border-radius: 14px; }
.info-tile .info-icon { font-size: 20px; }
.info-tile strong { display: block; margin-top: 4px; color: var(--ink); font-size: 18px; font-weight: 800; }
.info-tile span { color: var(--muted); font-size: 12px; font-weight: 600; }

.howto { margin: 0 0 22px; padding: 0; list-style: none; display: grid; gap: 9px; }
.howto li { display: flex; gap: 10px; color: #3b4d66; font-size: 13.5px; line-height: 1.6; }
.howto li::before { content: "✓"; flex: 0 0 22px; height: 22px; display: flex; align-items: center; justify-content: center; margin-top: 1px; color: var(--teal-dark); font-size: 12px; font-weight: 800; background: rgba(67, 181, 160, .14); border-radius: 50%; }

.intro-actions { display: flex; justify-content: flex-end; }

/* ----- Quiz ----- */
.quiz-bar {
    position: sticky;
    top: calc(var(--header-h) + 8px);
    z-index: 30;
    margin-bottom: 14px;
    padding: 14px 18px 16px;
    background: rgba(255, 255, 255, .97);
    border: 1px solid var(--border);
    border-radius: 16px;
    box-shadow: var(--shadow);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
}
.quiz-bar-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 10px; }
.quiz-bar-top h2 { min-width: 0; color: var(--ink); font-size: 17px; font-weight: 800; line-height: 1.3; overflow-wrap: anywhere; }
.quiz-bar-meta { display: flex; justify-content: space-between; gap: 10px; margin-bottom: 8px; color: var(--muted); font-size: 12.5px; font-weight: 700; }

.timer {
    flex: 0 0 auto;
    display: inline-flex; align-items: center; gap: 7px;
    padding: 7px 13px;
    color: var(--teal-dark);
    font-variant-numeric: tabular-nums;
    background: rgba(67, 181, 160, .12);
    border: 1px solid rgba(67, 181, 160, .35);
    border-radius: 12px;
}
.timer strong { font-size: 17px; font-weight: 800; letter-spacing: .5px; }
.timer.is-warning { color: var(--orange-text); background: rgba(255, 170, 0, .15); border-color: rgba(255, 170, 0, .5); }
.timer.is-danger  { color: var(--red-text);    background: rgba(243, 38, 62, .09);  border-color: rgba(243, 38, 62, .35); }

.question-panel { padding: 26px; }
.question-label { display: inline-block; margin-bottom: 10px; padding: 4px 11px; color: var(--navy); font-size: 12px; font-weight: 800; letter-spacing: .4px; background: var(--mint); border-radius: 999px; }
.question-text { margin-bottom: 20px; color: var(--ink); font-size: 20px; font-weight: 800; line-height: 1.5; overflow-wrap: anywhere; white-space: pre-line; }

.answers { display: grid; gap: 11px; }
.answer-option {
    display: grid; grid-template-columns: 36px minmax(0, 1fr) 24px; align-items: center; gap: 14px;
    width: 100%; min-height: 58px;
    padding: 12px 16px;
    color: var(--ink);
    font-size: 15px; font-weight: 600; line-height: 1.5;
    text-align: left;
    background: #fff;
    border: 1.5px solid var(--border);
    border-radius: 14px;
    cursor: pointer;
    transition: border-color .15s ease, background .15s ease, box-shadow .15s ease;
}
.answer-option:hover:not(:disabled) { border-color: #9fd4ca; background: #f7fbfa; }
.answer-letter { width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; color: var(--navy); font-size: 14px; font-weight: 800; background: var(--mint); border-radius: 10px; transition: background .15s ease, color .15s ease; }
.answer-text { min-width: 0; overflow-wrap: anywhere; }
.answer-check { width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; color: transparent; font-size: 13px; font-weight: 800; border: 2px solid #c6d3df; border-radius: 50%; transition: all .15s ease; }
.answer-option.selected { background: #eef8f6; border-color: var(--teal); box-shadow: 0 0 0 3px rgba(67, 181, 160, .16); }
.answer-option.selected .answer-letter { color: #fff; background: var(--teal-dark); }
.answer-option.selected .answer-check { color: #fff; background: var(--teal-dark); border-color: var(--teal-dark); }
.answer-option:disabled { cursor: not-allowed; }
.answer-option:disabled:not(.selected) { opacity: .6; }

.inline-status { min-height: 20px; margin-top: 14px; color: var(--muted); font-size: 12.5px; font-weight: 600; }
.inline-status.is-error { color: var(--red-text); }
.inline-status.is-warn { color: var(--orange-text); }
.inline-status.is-ok { color: var(--green-text); }

.controls { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin: 14px 0; }

.navigator-panel { padding: 20px 22px; }
.navigator-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px 16px; margin-bottom: 12px; }
.navigator-head h3 { color: var(--ink); font-size: 15px; font-weight: 800; }
.legend { display: flex; flex-wrap: wrap; gap: 12px; color: var(--muted); font-size: 12px; font-weight: 600; }
.legend span { display: inline-flex; align-items: center; gap: 6px; }
.legend i { width: 12px; height: 12px; border-radius: 4px; border: 1.5px solid #c6d3df; background: #fff; }
.legend i.answered { background: var(--teal-dark); border-color: var(--teal-dark); }
.legend i.current { border-color: var(--blue); box-shadow: 0 0 0 2px rgba(8, 120, 209, .25); }

.navigator { display: grid; grid-template-columns: repeat(auto-fill, minmax(44px, 1fr)); gap: 8px; }
.nav-dot {
    height: 44px;
    color: var(--navy);
    font-size: 14px; font-weight: 800;
    background: #fff;
    border: 1.5px solid #c6d3df;
    border-radius: 11px;
    cursor: pointer;
    transition: all .15s ease;
}
.nav-dot:hover:not(:disabled) { border-color: var(--teal); background: #f7fbfa; }
.nav-dot.answered { color: #fff; background: var(--teal-dark); border-color: var(--teal-dark); }
.nav-dot.current { border-color: var(--blue); box-shadow: 0 0 0 3px rgba(8, 120, 209, .25); }
.nav-dot:disabled { cursor: not-allowed; opacity: .6; }

.submit-row { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-top: 18px; padding-top: 16px; border-top: 1px solid #e9eef3; }
.submit-hint { flex: 1 1 200px; color: var(--muted); font-size: 13px; font-weight: 600; }
.submit-hint.is-error { color: var(--red-text); }
.submit-hint.is-ok { color: var(--green-text); }

.confirm-box { margin-top: 14px; padding: 16px 18px; background: #eaf3fb; border: 1px solid rgba(8, 120, 209, .25); border-left: 4px solid var(--blue); border-radius: 12px; }
.confirm-box strong { display: block; margin-bottom: 4px; color: #0b4f8a; font-size: 15px; }
.confirm-box p { color: #2b4d6e; font-size: 13.5px; line-height: 1.6; }
.confirm-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 10px; margin-top: 14px; }

/* ----- Result ----- */
.result-panel { max-width: 760px; margin: 0 auto; padding: 32px 26px; text-align: center; }
.result-status { display: inline-flex; align-items: center; gap: 7px; margin-bottom: 14px; padding: 6px 14px; color: var(--green-text); font-size: 12.5px; font-weight: 800; background: rgba(0, 200, 120, .11); border: 1px solid rgba(0, 200, 120, .32); border-radius: 999px; }
.result-status.is-timeout { color: var(--orange-text); background: rgba(255, 170, 0, .15); border-color: rgba(255, 170, 0, .45); }
.result-panel h2 { color: var(--ink); font-size: 24px; font-weight: 800; letter-spacing: -.35px; }
.result-activity { margin-top: 4px; color: var(--muted); font-size: 14px; font-weight: 600; overflow-wrap: anywhere; }

.score-ring { --pct: 0; width: 168px; height: 168px; margin: 24px auto 18px; display: flex; align-items: center; justify-content: center; border-radius: 50%; background: conic-gradient(var(--teal) calc(var(--pct) * 1%), #e7eef2 0); }
.score-ring-inner { width: 134px; height: 134px; display: flex; flex-direction: column; align-items: center; justify-content: center; background: #fff; border-radius: 50%; box-shadow: inset 0 0 0 1px #eef2f6; }
.score-ring-inner strong { color: var(--ink); font-size: 30px; font-weight: 800; line-height: 1.1; }
.score-ring-inner span { margin-top: 2px; color: var(--teal-dark); font-size: 15px; font-weight: 800; }

.result-message { max-width: 520px; margin: 0 auto 22px; color: #3b4d66; font-size: 15px; line-height: 1.65; }

.stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 12px; margin-bottom: 18px; text-align: left; }
.stat-tile { padding: 13px 15px; background: var(--soft); border: 1px solid #e9eef3; border-radius: 14px; }
.stat-tile span { display: block; color: var(--muted); font-size: 12px; font-weight: 700; }
.stat-tile strong { display: block; margin-top: 2px; color: var(--ink); font-size: 20px; font-weight: 800; overflow-wrap: anywhere; }
.stat-tile.is-correct { background: rgba(0, 200, 120, .08); border-color: rgba(0, 200, 120, .28); }
.stat-tile.is-correct strong { color: var(--green-text); }
.stat-tile.is-wrong { background: rgba(243, 38, 62, .06); border-color: rgba(243, 38, 62, .22); }
.stat-tile.is-wrong strong { color: var(--red-text); }
.stat-tile.is-skipped { background: rgba(255, 170, 0, .1); border-color: rgba(255, 170, 0, .35); }
.stat-tile.is-skipped strong { color: var(--orange-text); }

.result-panel .inline-status { margin: 0 0 18px; text-align: center; }

/* =========================================================
   RESPONSIVE (breakpoints follow index.php)
========================================================= */

@media (max-width: 900px) {
    .index-main-content { padding: 24px 18px 38px; }
}

@media (max-width: 650px) {
    :root { --header-h: 66px; --menu-size: 38px; }
    .top-header { padding: 8px 10px 8px 60px; }
    .top-header .brand {
        left: 60px; transform: translateY(-50%);
        justify-content: flex-start; gap: 7px;
        max-width: calc(100% - 160px);
    }
    .top-header .brand-logo { width: 37px; height: 37px; flex-basis: 37px; padding: 4px; border-radius: 12px; }
    .top-header .brand-name { font-size: 17px; }
    .top-header .brand-text { text-align: left; }
    .top-header .brand-subtitle { font-size: 8px; letter-spacing: .35px; max-width: 190px; }
    .top-header .header-actions { right: 9px; gap: 5px; }
    .top-header .header-button { width: 34px; height: 34px; border-radius: 10px; font-size: 15px; }
    .top-header .header-profile-avatar { width: 34px; height: 34px; font-size: 14px; }
    .index-menu-button { left: 10px; font-size: 22px; }
    .index-main-content { padding: 18px 12px 30px; }

    .index-page-header { padding: 20px 16px; }
    .index-page-header h1 { font-size: 21px; }

    .activities-grid { grid-template-columns: 1fr; }
    .activity-card { padding: 20px; }

    .panel { padding: 18px; }
    .question-panel { padding: 18px; }
    .question-text { font-size: 18px; }
    .info-grid { grid-template-columns: 1fr; }
    .intro-head { align-items: flex-start; gap: 13px; }
    .intro-head h2 { font-size: 19px; }
    .intro-actions .btn { width: 100%; }

    .quiz-bar { padding: 12px 14px 14px; }
    .quiz-bar-top h2 { font-size: 15px; }
    .timer { padding: 6px 11px; }
    .timer strong { font-size: 15px; }

    .answer-option { grid-template-columns: 32px minmax(0, 1fr) 22px; gap: 11px; padding: 11px 13px; font-size: 14.5px; min-height: 56px; }
    .answer-letter { width: 32px; height: 32px; }
    .answer-check { width: 22px; height: 22px; }

    .controls .btn { padding: 0 12px; }
    .navigator { grid-template-columns: repeat(auto-fill, minmax(42px, 1fr)); }
    .submit-row .btn { width: 100%; }
    .confirm-actions .btn { flex: 1 1 100%; }

    .result-panel { padding: 24px 16px; }
    .result-panel h2 { font-size: 21px; }
    .score-ring { width: 148px; height: 148px; }
    .score-ring-inner { width: 118px; height: 118px; }
    .score-ring-inner strong { font-size: 26px; }
    .stat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

@media (max-width: 380px) {
    .top-header .brand-subtitle { display: none; }
    .top-header .brand-name { font-size: 15px; }
    .top-header .header-actions { right: 6px; }
    .top-header .header-button { width: 30px; height: 30px; }
    .top-header .header-profile-avatar { width: 30px; height: 30px; }
    .controls { grid-template-columns: 1fr; }
}

@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { transition: none !important; animation: none !important; }
}
    

.logout-confirm-overlay {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 999999;
    background: rgba(18, 42, 55, 0.58);
    backdrop-filter: blur(5px);
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.logout-confirm-overlay.show {
    display: flex;
}

.logout-confirm-box {
    width: 100%;
    max-width: 390px;
    padding: 32px 28px;
    background: #ffffff;
    border: 1px solid #dcece6;
    border-radius: 18px;
    text-align: center;
    box-shadow: 0 18px 55px rgba(23, 63, 80, 0.16);
    animation: logoutPopupIn 0.22s ease;
}

.logout-confirm-icon {
    width: 62px;
    height: 62px;
    margin: 0 auto 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: #e5f5ef;
    color: #174b68;
    font-size: 27px;
}

.logout-confirm-box h3 {
    margin: 0 0 10px;
    color: #173f59;
    font-size: 21px;
    font-weight: 700;
}

.logout-confirm-box p {
    margin: 0;
    color: #718982;
    font-size: 14px;
    line-height: 1.7;
}

.logout-confirm-buttons {
    display: flex;
    gap: 12px;
    margin-top: 26px;
}

.logout-confirm-buttons button {
    flex: 1;
    height: 44px;
    border: none;
    border-radius: 9px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
}

.logout-cancel-btn {
    background: #eaf5f1;
    color: #37665d;
}

.logout-cancel-btn:hover {
    background: #dceee7;
}

.logout-yes-btn {
    background: linear-gradient(135deg, #173f63 0%, #174b68 55%, #69b99e 100%);
    color: #ffffff;
}

.logout-yes-btn:hover {
    background: linear-gradient(135deg, #10334f 0%, #174b68 55%, #55a88d 100%);
    box-shadow: 0 4px 12px rgba(23, 75, 104, 0.22);
}

@keyframes logoutPopupIn {
    from {
        opacity: 0;
        transform: translateY(12px) scale(0.97);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

@media (max-width: 420px) {
    .logout-confirm-box {
        padding: 27px 20px;
    }

    .logout-confirm-buttons {
        gap: 9px;
    }
}

</style>

</head>
    
    <div class="logout-confirm-overlay" id="logoutConfirm">
    <div class="logout-confirm-box">

        <div class="logout-confirm-icon">🚪</div>

        <h3>Confirm Logout</h3>

        <p>Are you sure you want to log out of your GLAME account?</p>

        <div class="logout-confirm-buttons">
            <button type="button"
                    class="logout-cancel-btn"
                    onclick="closeLogoutConfirmation()">
                Cancel
            </button>

            <button type="button"
                    class="logout-yes-btn"
                    id="confirmLogoutBtn">
                Log Out
            </button>
        </div>

    </div>
</div>

<body>

<!-- =========================================================
     HEADER
========================================================= -->
<header class="top-header">

    <a href="index.php?page=home" class="brand" aria-label="GLAME home">
        <div class="brand-icon brand-logo">
            <img src="./G-logo.png" alt="GLAME Logo">
        </div>
        <div class="brand-text">
            <div class="brand-name">GLAME</div>
            <div class="brand-subtitle">Games. Lessons. Activity. Measure. Explore.</div>
        </div>
    </a>

    <div class="header-actions">
        <button class="header-button" type="button" onclick="window.location.href='index.php?page=settings'" title="Settings" aria-label="Settings">⚙️</button>

        <a href="profile.php" class="header-profile-avatar" title="View profile" aria-label="Open your profile">
            <?php if ($userProfilePic !== ""): ?>
                <img src="<?= glame_e($userProfilePic) ?>" alt="Your profile photo">
            <?php else: ?>
                <?= glame_e($profileInitial) ?>
            <?php endif; ?>
        </a>
    </div>

</header>


<!-- =========================================================
     MENU BUTTON
========================================================= -->
<button class="index-menu-button" id="indexMenuButton" onclick="toggleIndexSidebar()" aria-label="Open navigation menu" aria-controls="indexSidebar" aria-expanded="false" type="button">☰</button>


<!-- =========================================================
     SIDEBAR
========================================================= -->
<aside class="index-sidebar" id="indexSidebar">

    <div class="sidebar-title">Student Learning</div>

    <a href="index.php?page=home" class="sidebar-link">
        <span class="sidebar-link-icon">🏠</span>
        <span>Home</span>
    </a>

    <a href="games.php" class="sidebar-link">
        <span class="sidebar-link-icon">🎮</span>
        <span>Games</span>
    </a>

    <a href="lessons.php" class="sidebar-link">
        <span class="sidebar-link-icon">📚</span>
        <span>Lessons</span>
    </a>

    <a href="activities.php" class="sidebar-link active" aria-current="page">
        <span class="sidebar-link-icon">📝</span>
        <span>Activities</span>
    </a>

    <a href="measure.php" class="sidebar-link">
        <span class="sidebar-link-icon">📏</span>
        <span>Measure</span>
    </a>

    <a href="investigate.php" class="sidebar-link">
        <span class="sidebar-link-icon">🔎</span>
        <span>Explore</span>
    </a>

    <div class="sidebar-title">Account</div>
    
    <a class="sidebar-link " href="progress.php"><span class="sidebar-link-icon">📊</span><span>My Progress</span></a>

    <a href="index.php?page=settings" class="sidebar-link">
        <span class="sidebar-link-icon">⚙️</span>
        <span>Settings</span>
    </a>

    <a href="logout.php" class="sidebar-logout"
   onclick="return showLogoutConfirmation(event, this);">
    <span aria-hidden="true">↪</span>
    <span>Logout</span>
</a>

    <div class="sidebar-profile">
        <a href="profile.php" class="sidebar-profile-link" aria-label="View your profile">
            <div class="sidebar-profile-user">
                <div class="sidebar-avatar">
                    <?php if ($userProfilePic !== ""): ?>
                        <img src="<?= glame_e($userProfilePic) ?>" alt="Your profile photo">
                    <?php else: ?>
                        <?= glame_e($profileInitial) ?>
                    <?php endif; ?>
                </div>
                <div class="sidebar-user-info">
                    <strong><?= glame_e($userName) ?></strong>
                    <span>Student · View profile</span>
                </div>
            </div>
        </a>
    </div>

</aside>

<div class="index-sidebar-overlay" id="indexSidebarOverlay" onclick="closeIndexSidebar()"></div>


<!-- =========================================================
     MAIN CONTENT
========================================================= -->
<main class="index-main-content">

    <div class="index-content-container">


        <div id="activityNotices">
            <?php foreach ($autoSubmitNotices as $notice): ?>
                <div class="notice notice-warn" role="status">
                    <span aria-hidden="true">⏱</span>
                    <span>Time ran out for <strong><?= glame_e($notice["title"]) ?></strong>. Your saved answers were submitted automatically — you scored <?= (int)$notice["score"] ?> / <?= (int)$notice["total"] ?>.</span>
                </div>
            <?php endforeach; ?>
        </div>

        <div id="pageNotice" role="status" aria-live="polite"></div>


        <section class="activity-overview" aria-label="Activity summary">
            <div class="activity-overview-copy"><span class="overview-kicker">YOUR CLASSROOM</span><h2>Learning activities</h2><p>Complete the practice task for this session to apply the science lesson. Your teacher may also share extra activities.</p></div>
            <div class="overview-counts">
                <div class="overview-count"><span class="count-number"><?= count($publishedActivities) ?></span><span class="count-label">Total</span></div>
                <div class="overview-count"><span class="count-number"><?= (int)$activityCounts["available"] ?></span><span class="count-label">Not started</span></div>
                <div class="overview-count"><span class="count-number"><?= (int)$activityCounts["in_progress"] ?></span><span class="count-label">In progress</span></div>
                <div class="overview-count"><span class="count-number"><?= (int)$activityCounts["submitted"] ?></span><span class="count-label">Completed</span></div>
            </div>
        </section>
        <nav class="activity-session-nav" aria-label="Choose GLAME session" style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:16px 0;">
            <strong style="margin-right:4px;">Choose session:</strong>
            <?php foreach ($activityAvailableSessions as $availableSession): ?>
                <a href="activities.php?week=<?= (int)$availableSession ?>"
                   aria-current="<?= $availableSession === $activitySessionNumber ? "page" : "false" ?>"
                   style="display:inline-flex;align-items:center;justify-content:center;padding:8px 13px;border-radius:999px;text-decoration:none;font-weight:700;font-size:13px;border:1px solid <?= $availableSession === $activitySessionNumber ? "#2563eb" : "#dbe3ed" ?>;background:<?= $availableSession === $activitySessionNumber ? "#eaf2ff" : "#fff" ?>;color:<?= $availableSession === $activitySessionNumber ? "#1d4ed8" : "#475569" ?>;">
                    Session <?= (int)$availableSession ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="activity-toolbar" aria-label="Find activities">
            <div class="activity-search-wrap"><span aria-hidden="true">⌕</span><input type="search" id="activitySearch" placeholder="Search activity or topic..." autocomplete="off"></div>
            <select id="activityStatusFilter" aria-label="Filter activities by status"><option value="all">All activities</option><option value="available">Not started</option><option value="in_progress">In progress</option><option value="submitted">Completed</option></select>
            <span class="activity-filter-count" id="activityFilterCount"><?= count($publishedActivities) ?> activities</span>
        </div>
        <!-- ============ ACTIVITY LIST ============ -->
        <section class="activities-grid" id="activitiesGrid">
        <?php if (!empty($publishedActivities)): ?>
            <?php foreach ($publishedActivities as $activity): ?>
                <?php
                    $difficultyKey = strtolower(trim($activity["difficulty"]));
                    $difficultyClass = in_array($difficultyKey, ["easy", "medium", "hard"], true) ? "chip-" . $difficultyKey : "";
                    $statusLabels = ["available" => "Not Started", "in_progress" => "In Progress", "submitted" => "Submitted"];
                ?>
                <article class="activity-card status-<?= glame_e($activity["status"]) ?>" data-activity-id="<?= (int)$activity["id"] ?>" data-status="<?= glame_e($activity["status"]) ?>" data-search="<?= glame_e(strtolower($activity["title"] . " " . $activity["category"] . " " . $activity["description"])) ?>">

                    <div class="activity-card-top">
                        <div class="activity-icon" aria-hidden="true"><?= glame_e($activity["icon"]) ?></div>
                        <span class="status-badge status-badge--<?= glame_e($activity["status"]) ?>"><?= glame_e($statusLabels[$activity["status"]]) ?></span>
                    </div>

                    <h2 class="activity-title"><?= glame_e($activity["title"]) ?></h2>

                    <?php if (trim($activity["description"]) !== ""): ?>
                        <p class="activity-desc"><?= glame_e($activity["description"]) ?></p>
                    <?php endif; ?>

                    <div class="activity-meta">
                        <?php if ($activity["category"] !== ""): ?>
                            <span class="chip chip-category"><?= glame_e($activity["category"]) ?></span>
                        <span class="chip">Session <?= (int)$activity["session_id"] ?></span>
                        <?php endif; ?>
                        <?php if (trim($activity["difficulty"]) !== ""): ?>
                            <span class="chip <?= glame_e($difficultyClass) ?>"><?= glame_e($activity["difficulty"]) ?></span>
                        <?php endif; ?>
                        <span class="chip">❓ <?= (int)$activity["question_count"] ?> question<?= (int)$activity["question_count"] === 1 ? "" : "s" ?></span>
                        <span class="chip">⏱ <?= glame_e(glame_format_minutes((int)$activity["time_limit_minutes"])) ?></span>
                    </div>

                    <?php if ($activity["status"] === "submitted" && is_array($activity["result"])): ?>
                        <div class="activity-state">
                            <div class="activity-state-row">
                                <span class="activity-state-score"><?= (int)$activity["result"]["score"] ?> <small>/ <?= (int)$activity["result"]["total"] ?> correct</small></span>
                                <span class="activity-state-pct"><?= glame_e(glame_format_percentage($activity["result"]["percentage"])) ?>%</span>
                            </div>
                            <div class="progress" aria-hidden="true"><div class="progress-fill" style="width: <?= (float)max(0, min(100, $activity["result"]["percentage"])) ?>%"></div></div>
                            <div class="activity-state-note">
                                <?= $activity["result"]["completed_at"] !== "" ? "Submitted " . glame_e($activity["result"]["completed_at"]) . " · " : "" ?>One submission only
                            </div>
                        </div>
                    <?php elseif ($activity["status"] === "in_progress"): ?>
                        <div class="activity-state activity-state--progress">
                            ⏱ Your attempt is running — about <strong><?= (int)ceil($activity["remaining_seconds"] / 60) ?> min</strong> left. Your saved answers are waiting for you.
                        </div>
                    <?php endif; ?>

                    <div class="activity-actions">
                        <?php if ($activity["status"] === "submitted"): ?>
                            <button class="btn btn-ghost" type="button" data-action="view-result" data-activity-id="<?= (int)$activity["id"] ?>">📊 View Result</button>
                        <?php elseif ($activity["status"] === "in_progress"): ?>
                            <button class="btn btn-primary" type="button" data-action="continue" data-activity-id="<?= (int)$activity["id"] ?>">▶ Continue Activity</button>
                        <?php else: ?>
                            <button class="btn btn-primary" type="button" data-action="open-intro" data-activity-id="<?= (int)$activity["id"] ?>">▶ Start Activity</button>
                        <?php endif; ?>
                    </div>

                </article>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="activity-card empty-state">
                <div class="activity-icon" aria-hidden="true">📝</div>
                <h2 class="activity-title">No activities available yet</h2>
                <p class="activity-desc">Your teacher has not published any activities for your class. Please check again later.</p>
            </div>
        <?php endif; ?>
        </section>

        <?php if (count($publishedActivities) > 10): ?>
            <div class="activity-list-controls" id="activityListControls">
                <button class="btn btn-ghost activity-toggle-button" type="button" id="activityToggleButton" aria-expanded="false">
                    Show All Activities
                </button>
            </div>
        <?php endif; ?>


        <!-- ============ INTRO / INSTRUCTIONS ============ -->
        <section class="activity-view" id="viewIntro" hidden>
            <button class="back-link" type="button" data-action="back-to-list">← Back to Activities</button>

            <div class="panel">
                <div class="intro-head">
                    <div class="activity-icon" id="introIcon" aria-hidden="true">📝</div>
                    <div>
                        <h2 id="introTitle">Activity</h2>
                        <div class="activity-meta" id="introChips"></div>
                    </div>
                </div>

                <div id="introInstructions" class="instructions-box" hidden>
                    <div class="section-label">Instructions from your teacher</div>
                    <p id="introDescription"></p>
                </div>

                <div class="info-grid">
                    <div class="info-tile"><div class="info-icon" aria-hidden="true">❓</div><strong id="introQuestions">–</strong><span>Questions</span></div>
                    <div class="info-tile"><div class="info-icon" aria-hidden="true">⏱</div><strong id="introTime">–</strong><span>Time limit</span></div>
                    <div class="info-tile"><div class="info-icon" aria-hidden="true">🔒</div><strong>1 attempt</strong><span>One submission only</span></div>
                </div>

                <div class="section-label">Before you begin</div>
                <ul class="howto">
                    <li>The timer starts when you press <strong>&nbsp;Begin Activity&nbsp;</strong> and keeps running if you refresh or leave the page.</li>
                    <li>Move between questions with Previous and Next, and change any answer until you submit.</li>
                    <li>Your selected answers are saved automatically while you work.</li>
                    <li>Answer every question before submitting. If time runs out, your saved answers are submitted for you.</li>
                    <li>You can submit only once. After that, your answers are locked.</li>
                </ul>

                <div class="intro-actions">
                    <button class="btn btn-primary btn-lg" type="button" id="beginButton" data-action="begin">▶ Begin Activity</button>
                </div>
            </div>
        </section>


        <!-- ============ QUESTIONS ============ -->
        <section class="activity-view" id="viewQuiz" hidden>

            <div class="quiz-bar">
                <div class="quiz-bar-top">
                    <h2 id="quizTitle">Activity</h2>
                    <div class="timer" id="quizTimer" role="timer" aria-label="Time remaining">
                        <span aria-hidden="true">⏱</span><strong id="timerText">--:--</strong>
                    </div>
                </div>
                <div class="quiz-bar-meta">
                    <span id="quizPosition">Question 1 of 1</span>
                    <span id="quizAnswered">0 answered</span>
                </div>
                <div class="progress" aria-hidden="true"><div class="progress-fill" id="quizProgress"></div></div>
            </div>

            <div class="panel question-panel">
                <div class="question-label" id="questionLabel">Question 1</div>
                <h3 class="question-text" id="questionText">Question</h3>
                <div class="answers" id="answerList" role="radiogroup" aria-labelledby="questionText"></div>
                <div class="inline-status" id="quizStatus" role="status" aria-live="polite"></div>
            </div>

            <div class="controls">
                <button class="btn btn-ghost" type="button" id="prevButton" data-action="prev">← Previous Question</button>
                <button class="btn btn-primary" type="button" id="nextButton" data-action="next">Next Question →</button>
            </div>

            <div class="panel navigator-panel">
                <div class="navigator-head">
                    <h3>Review your questions</h3>
                    <div class="legend" aria-hidden="true">
                        <span><i class="answered"></i> Answered</span>
                        <span><i></i> Not answered</span>
                        <span><i class="current"></i> Current</span>
                    </div>
                </div>
                <div class="navigator" id="questionNav"></div>

                <div class="submit-row">
                    <div class="submit-hint" id="submitHint">Answer every question to submit.</div>
                    <button class="btn btn-dark" type="button" id="submitButton" data-action="request-submit">Submit Activity</button>
                </div>

                <div class="confirm-box" id="confirmBox" role="alertdialog" aria-labelledby="confirmTitle" hidden>
                    <strong id="confirmTitle">Submit your answers?</strong>
                    <p>Once submitted, your answers are locked and you cannot retake this activity.</p>
                    <div class="confirm-actions">
                        <button class="btn btn-ghost" type="button" data-action="cancel-submit">Keep Reviewing</button>
                        <button class="btn btn-dark" type="button" id="confirmSubmitButton" data-action="confirm-submit">Yes, Submit</button>
                    </div>
                </div>
            </div>

        </section>


        <!-- ============ RESULT ============ -->
        <section class="activity-view" id="viewResult" hidden>
            <div class="panel result-panel">
                <div class="result-status" id="resultStatus">✓ Submitted</div>
                <h2 id="resultHeading">Activity Submitted</h2>
                <p class="result-activity" id="resultActivity"></p>

                <div class="score-ring" id="scoreRing" role="img" aria-label="Score">
                    <div class="score-ring-inner">
                        <strong id="scoreValue">0 / 0</strong>
                        <span id="scorePercent">0%</span>
                    </div>
                </div>

                <p class="result-message" id="resultMessage"></p>
                <div class="stat-grid" id="resultStats"></div>
                <div class="inline-status" id="resultSave" role="status" aria-live="polite"></div>

                <button class="btn btn-primary" type="button" data-action="back-to-page">← Back to Activities</button>
            </div>
        </section>

    </div>

</main>


<script>
/* =========================================================
   GLAME ACTIVITIES
   - The page only receives activity summaries (no questions, no answer keys).
   - Questions arrive when an attempt starts; the server shuffles them,
     owns the timer, stores the saved answers and scores the submission.
========================================================= */
(function () {
    "use strict";

    var ACTIVITIES = <?= json_encode($activityBootstrap, glame_json_flags()) ?>;
    var CSRF_TOKEN = <?= json_encode((string)($_SESSION["glame_activity_csrf"] ?? "")) ?>;
    var RESUME_ACTIVITY_ID = <?= (int)$resumeActivityId ?>;
    var CURRENT_SESSION = <?= (int)$activitySessionNumber ?>;

    var state = {
        activityId: null,
        token: "",
        title: "",
        questions: [],
        answers: [],
        current: 0,
        deadline: 0,
        limitSeconds: 0,
        timerId: null,
        draftTimerId: null,
        draftSeq: 0,
        submitting: false,
        finished: false,
        timeUp: false
    };

    function $(id) { return document.getElementById(id); }

    var grid = $("activitiesGrid");
    var views = { intro: $("viewIntro"), quiz: $("viewQuiz"), result: $("viewResult") };
    var activitySearch = $("activitySearch"), activityStatusFilter = $("activityStatusFilter"), activityFilterCount = $("activityFilterCount");
    var activityCards = grid ? Array.prototype.slice.call(grid.querySelectorAll(".activity-card[data-activity-id]")) : [];
    var activityListExpanded = false;
    var activityToggleButton = $("activityToggleButton");

    function getActivityInitialLimit() {
        return window.matchMedia && window.matchMedia("(max-width: 650px)").matches ? 5 : 10;
    }

    function filterActivityCards() {
        if (!grid) return;

        var term = (activitySearch ? activitySearch.value : "").trim().toLowerCase();
        var status = activityStatusFilter ? activityStatusFilter.value : "all";
        var matchingCards = [];

        activityCards.forEach(function(card) {
            var matchText = !term || (card.getAttribute("data-search") || "").indexOf(term) !== -1;
            var matchStatus = status === "all" || card.getAttribute("data-status") === status;
            if (matchText && matchStatus) matchingCards.push(card);
        });

        var totalMatching = matchingCards.length;
        var visibleLimit = activityListExpanded ? totalMatching : getActivityInitialLimit();

        activityCards.forEach(function(card) {
            card.hidden = true;
        });

        matchingCards.forEach(function(card, index) {
            card.hidden = index >= visibleLimit;
        });

        if (activityFilterCount) {
            activityFilterCount.textContent = totalMatching + (totalMatching === 1 ? " activity" : " activities");
        }

        if (activityToggleButton) {
            var needsToggle = totalMatching > getActivityInitialLimit();
            activityToggleButton.hidden = !needsToggle;
            activityToggleButton.textContent = activityListExpanded ? "Show Less" : "Show All Activities";
            activityToggleButton.setAttribute("aria-expanded", activityListExpanded ? "true" : "false");
        }

        var empty = $("activityNoFilterResults");
        if (totalMatching === 0 && activityCards.length) {
            if (!empty) {
                empty = el("div", "activity-no-filter-results", "No activities match your search. Try another keyword or filter.");
                empty.id = "activityNoFilterResults";
                grid.appendChild(empty);
            }
            empty.hidden = false;
        } else if (empty) {
            empty.hidden = true;
        }
    }

    if (activityToggleButton) {
        activityToggleButton.addEventListener("click", function() {
            activityListExpanded = !activityListExpanded;
            filterActivityCards();
            if (!activityListExpanded) {
                var listTop = grid.getBoundingClientRect().top + window.pageYOffset - 110;
                window.scrollTo({ top: Math.max(0, listTop), behavior: "smooth" });
            }
        });
    }

    window.addEventListener("resize", function() {
        if (!activityListExpanded) filterActivityCards();
    });
    if (activitySearch) activitySearch.addEventListener("input", filterActivityCards); if (activityStatusFilter) activityStatusFilter.addEventListener("change", filterActivityCards); filterActivityCards();

    /* ---------- helpers ---------- */

    function request(action, values, options) {
        var formData = new FormData();
        formData.append("action", action);
        formData.append("csrf_token", CSRF_TOKEN);
        var requestedActivityId = values && values.activity_id ? String(values.activity_id) : state.activityId;
        var requestedActivity = requestedActivityId && ACTIVITIES[requestedActivityId] ? ACTIVITIES[requestedActivityId] : null;
        var requestWeek = Number((values && (values.week || values.session || values.session_id)) ||
            (requestedActivity && requestedActivity.session_id) || CURRENT_SESSION || 1);
        formData.append("week", String(requestWeek));
        Object.keys(values || {}).forEach(function (key) { formData.append(key, values[key]); });
        return fetch("activities.php", {
            method: "POST",
            body: formData,
            credentials: "same-origin",
            keepalive: !!(options && options.keepalive)
        }).then(function (response) {
            return response.json().then(function (data) {
                return { ok: response.ok, status: response.status, data: data };
            }, function () {
                throw new Error("The server returned an invalid response.");
            });
        });
    }

    function formatMinutes(minutes) {
        minutes = Number(minutes) || 0;
        if (minutes < 60) return minutes + " min";
        var hours = Math.floor(minutes / 60), rest = minutes % 60;
        return rest ? hours + " hr " + rest + " min" : hours + " hr";
    }

    function formatDuration(seconds) {
        seconds = Math.max(0, Math.round(Number(seconds) || 0));
        var m = Math.floor(seconds / 60), s = seconds % 60;
        return m + " min " + String(s).padStart(2, "0") + " s";
    }

    function formatPercent(value) {
        return Number(value || 0).toFixed(1).replace(/\.0$/, "") + "%";
    }

    function clear(node) { while (node.firstChild) node.removeChild(node.firstChild); }

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }

    function showPageNotice(type, message) {
        var box = $("pageNotice");
        clear(box);
        if (!message) return;
        var notice = el("div", "notice notice-" + type);
        notice.setAttribute("role", "status");
        notice.appendChild(el("span", "", message));
        box.appendChild(notice);
    }

    function showView(name) {
        grid.hidden = (name !== null);
        var pageHeader = document.querySelector(".index-page-header");
        if (pageHeader) pageHeader.hidden = (name === "quiz");
        Object.keys(views).forEach(function (key) { views[key].hidden = (key !== name); });
        window.scrollTo(0, 0);
    }

    function showList() {
        showView(null);
    }

    /* ---------- intro ---------- */

    function openIntro(activityId) {
        var activity = ACTIVITIES[String(activityId)];
        if (!activity) return;
        showPageNotice("", "");
        state.activityId = String(activityId);

        $("introIcon").textContent = activity.icon || "📝";
        $("introTitle").textContent = activity.title;
        $("introQuestions").textContent = activity.question_count;
        $("introTime").textContent = formatMinutes(activity.time_limit_minutes);

        var chips = $("introChips");
        clear(chips);
        if (activity.category) chips.appendChild(el("span", "chip chip-category", activity.category));
        if (activity.difficulty) {
            var level = String(activity.difficulty).toLowerCase().trim();
            chips.appendChild(el("span", "chip" + (["easy", "medium", "hard"].indexOf(level) > -1 ? " chip-" + level : ""), activity.difficulty));
        }

        var hasDescription = String(activity.description || "").trim() !== "";
        $("introInstructions").hidden = !hasDescription;
        $("introDescription").textContent = activity.description || "";

        $("beginButton").disabled = false;
        showView("intro");
    }

    /* ---------- start / resume ---------- */

    function beginAttempt(activityId, quiet) {
        var key = String(activityId);
        if (!ACTIVITIES[key]) return Promise.resolve();

        var buttons = document.querySelectorAll("[data-action='begin'], [data-action='continue']");
        buttons.forEach(function (button) { button.disabled = true; });

        return request("start_activity_attempt", { activity_id: key }).then(function (response) {
            var data = response.data;

            if (data.completed && data.result) {
                // Already submitted: the server never reopens a submitted activity.
                ACTIVITIES[key].status = "submitted";
                ACTIVITIES[key].result = {
                    score: data.result.score, total: data.result.total,
                    percentage: data.result.percentage, completed_at: data.result.submitted_label || ""
                };
                state.activityId = key;
                renderResult(data.result, false);
                return;
            }

            if (!response.ok || !data.success || !Array.isArray(data.questions) || !data.questions.length) {
                throw new Error(data.message || "Unable to start this activity.");
            }

            state.activityId = key;
            state.token = data.attempt_token;
            state.title = data.title || ACTIVITIES[key].title;
            state.questions = data.questions;
            state.answers = data.questions.map(function (q, i) {
                var saved = Array.isArray(data.answers) ? data.answers[i] : null;
                return (typeof saved === "number") ? saved : null;
            });
            state.current = Math.max(0, state.answers.findIndex(function (a) { return a === null; }));
            state.draftSeq = 0;
            state.submitting = false;
            state.finished = false;
            state.timeUp = false;

            $("quizTitle").textContent = state.title;
            $("confirmBox").hidden = true;
            setStatus("", "");
            state.limitSeconds = Number(data.time_limit_seconds) || 0;
            startTimer(Number(data.remaining_seconds));
            showView("quiz");
            renderQuestion();
            renderNavigator();
            if (data.resumed) {
                setStatus("is-ok", "Welcome back — your saved answers and remaining time were restored.");
            }
        }).catch(function (error) {
            if (!quiet || document.visibilityState === "visible") {
                showList();
                showPageNotice("error", error.message || "Unable to start this activity. Please refresh and try again.");
            }
        }).then(function () {
            buttons.forEach(function (button) { button.disabled = false; });
        });
    }

    /* ---------- timer (server gives remaining seconds; browser only displays) ---------- */

    function remainingSeconds() {
        return Math.max(0, Math.ceil((state.deadline - Date.now()) / 1000));
    }

    function startTimer(remaining) {
        if (state.timerId) clearInterval(state.timerId);
        state.deadline = Date.now() + Math.max(0, remaining) * 1000;
        updateTimer();
        state.timerId = setInterval(updateTimer, 1000);
    }

    function stopTimer() {
        if (state.timerId) { clearInterval(state.timerId); state.timerId = null; }
    }

    function updateTimer() {
        var left = remainingSeconds();
        var minutes = Math.floor(left / 60), seconds = left % 60;
        $("timerText").textContent = String(minutes).padStart(2, "0") + ":" + String(seconds).padStart(2, "0");
        var timer = $("quizTimer");
        // Warning colours scale with the teacher's limit, so a short activity does not start in "warning".
        var limit = state.limitSeconds || 1800;
        var dangerAt = Math.min(60, limit * 0.1);
        var warningAt = Math.min(300, limit * 0.25);
        timer.classList.toggle("is-danger", left <= dangerAt);
        timer.classList.toggle("is-warning", left > dangerAt && left <= warningAt);
        if (left <= 0 && !state.timeUp && !state.finished) onTimeUp();
    }

    function syncDeadline(serverRemaining) {
        if (typeof serverRemaining !== "number" || state.finished) return;
        state.deadline = Date.now() + serverRemaining * 1000;
        updateTimer();
    }

    function onTimeUp() {
        state.timeUp = true;
        stopTimer();
        $("confirmBox").hidden = true;
        lockControls(true);
        setStatus("is-warn", "Time is up. Submitting your saved answers…");
        submitAttempt(true, 0);
    }

    /* ---------- quiz rendering ---------- */

    function setStatus(kind, message) {
        var box = $("quizStatus");
        box.className = "inline-status" + (kind ? " " + kind : "");
        box.textContent = message || "";
    }

    function answeredCount() {
        return state.answers.filter(function (a) { return a !== null; }).length;
    }

    function lockControls(locked) {
        $("prevButton").disabled = locked || state.current === 0;
        $("nextButton").disabled = locked;
        $("submitButton").disabled = locked;
        document.querySelectorAll("#answerList .answer-option, #questionNav .nav-dot").forEach(function (button) {
            button.disabled = locked;
        });
    }

    function renderQuestion() {
        var question = state.questions[state.current];
        if (!question) return;
        var total = state.questions.length;
        var letters = "ABCDEFGH";

        $("questionLabel").textContent = "Question " + (state.current + 1);
        $("questionText").textContent = question.question;

        var list = $("answerList");
        clear(list);
        question.answers.forEach(function (answer, index) {
            var button = el("button", "answer-option");
            button.type = "button";
            button.setAttribute("role", "radio");
            button.dataset.index = String(index);
            var selected = state.answers[state.current] === index;
            button.setAttribute("aria-checked", selected ? "true" : "false");
            if (selected) button.classList.add("selected");
            button.appendChild(el("span", "answer-letter", letters.charAt(index) || String(index + 1)));
            button.appendChild(el("span", "answer-text", answer));
            button.appendChild(el("span", "answer-check", "✓"));
            list.appendChild(button);
        });

        var last = state.current === total - 1;
        $("nextButton").textContent = last ? "Submit Activity" : "Next Question →";
        $("nextButton").classList.toggle("btn-dark", last);
        $("nextButton").classList.toggle("btn-primary", !last);

        updateProgress();
        lockControls(state.timeUp || state.submitting);
    }

    function updateProgress() {
        var total = state.questions.length;
        var answered = answeredCount();
        $("quizPosition").textContent = "Question " + (state.current + 1) + " of " + total;
        $("quizAnswered").textContent = answered + " of " + total + " answered";
        $("quizProgress").style.width = (total ? (answered / total) * 100 : 0) + "%";

        var hint = $("submitHint");
        var missing = total - answered;
        if (missing === 0) {
            hint.className = "submit-hint is-ok";
            hint.textContent = "All questions answered. You can still review and change answers before submitting.";
        } else {
            hint.className = "submit-hint";
            hint.textContent = missing + " question" + (missing === 1 ? "" : "s") + " still unanswered. Use the numbers above to review them.";
        }
    }

    function renderNavigator() {
        var nav = $("questionNav");
        clear(nav);
        state.questions.forEach(function (q, index) {
            var dot = el("button", "nav-dot", String(index + 1));
            dot.type = "button";
            dot.dataset.index = String(index);
            var isAnswered = state.answers[index] !== null;
            dot.classList.toggle("answered", isAnswered);
            dot.classList.toggle("current", index === state.current);
            dot.setAttribute("aria-label", "Question " + (index + 1) + (isAnswered ? ", answered" : ", not answered") + (index === state.current ? ", current question" : ""));
            if (index === state.current) dot.setAttribute("aria-current", "step");
            nav.appendChild(dot);
        });
        lockControls(state.timeUp || state.submitting);
    }

    function goTo(index) {
        if (state.submitting || state.timeUp || state.finished) return;
        if (index < 0 || index >= state.questions.length) return;
        state.current = index;
        $("confirmBox").hidden = true;
        setStatus("", "");
        renderQuestion();
        renderNavigator();
    }

    function selectAnswer(index) {
        if (state.submitting || state.timeUp || state.finished) return;
        state.answers[state.current] = index;
        document.querySelectorAll("#answerList .answer-option").forEach(function (button, i) {
            var on = (i === index);
            button.classList.toggle("selected", on);
            button.setAttribute("aria-checked", on ? "true" : "false");
        });
        $("confirmBox").hidden = true;
        setStatus("is-ok", "Answer saved. You can change it until you submit.");
        updateProgress();
        renderNavigator();
        scheduleDraftSave();
    }

    /* ---------- autosave (stores selections only; nothing is scored) ---------- */

    function scheduleDraftSave() {
        if (state.draftTimerId) clearTimeout(state.draftTimerId);
        state.draftTimerId = setTimeout(function () { saveDraft(false); }, 350);
    }

    function saveDraft(keepalive) {
        if (!state.token || state.finished || state.submitting) return Promise.resolve();
        if (state.draftTimerId) { clearTimeout(state.draftTimerId); state.draftTimerId = null; }
        state.draftSeq += 1;
        return request("save_activity_draft", {
            attempt_token: state.token,
            answers_json: JSON.stringify(state.answers),
            seq: state.draftSeq
        }, { keepalive: keepalive }).then(function (response) {
            var data = response.data;
            if (data && data.finished && typeof data.score === "number") {
                finishFromServer(data);
            } else if (data && data.success) {
                syncDeadline(data.remaining_seconds);
            }
        }).catch(function () { /* the next selection or the submit will retry */ });
    }

    function finishFromServer(result) {
        if (state.finished) return;
        stopTimer();
        renderResult(result, true);
    }

    /* ---------- submit ---------- */

    function requestSubmit() {
        if (state.submitting || state.timeUp || state.finished) return;
        var firstMissing = state.answers.findIndex(function (a) { return a === null; });
        if (firstMissing !== -1) {
            goTo(firstMissing);
            setStatus("is-error", "Question " + (firstMissing + 1) + " is not answered yet. Answer every question before submitting.");
            return;
        }
        $("confirmBox").hidden = false;
        $("confirmSubmitButton").focus();
    }

    function submitAttempt(timedOut, attemptNumber) {
        if (state.finished) return Promise.resolve();
        if (state.submitting && attemptNumber === undefined) return Promise.resolve();
        state.submitting = true;
        if (state.draftTimerId) { clearTimeout(state.draftTimerId); state.draftTimerId = null; }
        $("confirmBox").hidden = true;
        lockControls(true);
        if (!timedOut) setStatus("", "Submitting your answers…");

        return request("save_activity_progress", {
            attempt_token: state.token,
            activity_id: state.activityId,
            answers_json: JSON.stringify(state.answers),
            timed_out: timedOut ? "1" : "0"
        }).then(function (response) {
            var data = response.data;
            if (data && data.success && typeof data.score === "number") {
                stopTimer();
                renderResult(data, !!data.timed_out || timedOut);
                return;
            }
            if (response.status === 422 && !timedOut) {
                state.submitting = false;
                lockControls(false);
                var missing = Array.isArray(data.unanswered) && data.unanswered.length ? data.unanswered[0] - 1 : -1;
                if (missing >= 0) goTo(missing);
                setStatus("is-error", data.message || "Please answer every question before submitting.");
                return;
            }
            throw new Error((data && data.message) || "Unable to save your result.");
        }).catch(function (error) {
            var tries = attemptNumber || 0;
            if (timedOut && tries < 6) {
                setStatus("is-warn", "Time is up. Your saved answers are being submitted — reconnecting…");
                setTimeout(function () { submitAttempt(true, tries + 1); }, 3000);
                return;
            }
            state.submitting = false;
            if (timedOut) {
                setStatus("is-error", "We could not reach the server. Your answers are saved — reload this page to see your submitted result.");
            } else {
                lockControls(false);
                setStatus("is-error", error.message || "Your answers could not be submitted. Please try again.");
            }
        });
    }

    /* ---------- result ---------- */

    function statTile(label, value, extraClass) {
        var tile = el("div", "stat-tile" + (extraClass ? " " + extraClass : ""));
        tile.appendChild(el("span", "", label));
        tile.appendChild(el("strong", "", String(value)));
        return tile;
    }

    function renderResult(result, fresh) {
        state.finished = true;
        state.submitting = false;
        stopTimer();

        var activity = ACTIVITIES[state.activityId] || {};
        var score = Number(result.score || 0);
        var total = Number(result.total || 0);
        var percentage = Number(result.percentage || 0);
        var timedOut = !!result.timed_out;

        var status = $("resultStatus");
        status.className = "result-status" + (timedOut ? " is-timeout" : "");
        status.textContent = timedOut ? "⏱ Submitted automatically" : "✓ Submitted";
        $("resultHeading").textContent = timedOut ? "Time's Up" : "Activity Submitted";
        $("resultActivity").textContent = activity.title || state.title || "";

        $("scoreRing").style.setProperty("--pct", String(Math.max(0, Math.min(100, percentage))));
        $("scoreRing").setAttribute("aria-label", "Score " + score + " out of " + total + ", " + formatPercent(percentage));
        $("scoreValue").textContent = score + " / " + total;
        $("scorePercent").textContent = formatPercent(percentage);

        var message;
        if (timedOut) message = "Time ran out, so your saved answers were submitted automatically.";
        else if (total > 0 && score === total) message = "Perfect score! Excellent work! 🏆";
        else if (percentage >= 80) message = "Great job! You really know your stuff! 🎉";
        else if (percentage >= 60) message = "Good work! Keep practicing! 👍";
        else message = "Your activity has been submitted. Keep learning and practicing!";
        $("resultMessage").textContent = message;

        var stats = $("resultStats");
        clear(stats);
        stats.appendChild(statTile("Total questions", total));
        stats.appendChild(statTile("Correct", score, "is-correct"));
        if (typeof result.incorrect === "number") {
            stats.appendChild(statTile("Incorrect", result.incorrect, "is-wrong"));
            if (result.unanswered > 0) stats.appendChild(statTile("Unanswered", result.unanswered, "is-skipped"));
        } else {
            stats.appendChild(statTile("Not correct", Math.max(0, total - score), "is-wrong"));
        }
        if (typeof result.time_spent_seconds === "number") {
            stats.appendChild(statTile("Time used", formatDuration(result.time_spent_seconds)));
        }
        stats.appendChild(statTile("Status", "Completed"));

        var saveLine = $("resultSave");
        saveLine.className = "inline-status is-ok";
        saveLine.textContent = (result.submitted_label ? "✓ Submitted " + result.submitted_label + ". " : "✓ ")
            + "This activity is now locked and cannot be taken again.";

        // Keep the in-page data truthful so the list reflects the submission.
        if (state.activityId && ACTIVITIES[state.activityId]) {
            ACTIVITIES[state.activityId].status = "submitted";
            ACTIVITIES[state.activityId].result = { score: score, total: total, percentage: percentage, completed_at: result.submitted_label || "" };
        }

        showView("result");
    }

    function showSavedResult(activityId) {
        var activity = ACTIVITIES[String(activityId)];
        if (!activity || !activity.result) return;
        state.activityId = String(activityId);
        state.title = activity.title;
        renderResult({
            score: activity.result.score,
            total: activity.result.total,
            percentage: activity.result.percentage,
            submitted_label: activity.result.completed_at
        }, false);
    }

    /* ---------- events (registered once) ---------- */

    document.addEventListener("click", function (event) {
        var answer = event.target.closest(".answer-option");
        if (answer && $("answerList").contains(answer)) {
            selectAnswer(Number(answer.dataset.index));
            return;
        }
        var dot = event.target.closest(".nav-dot");
        if (dot && $("questionNav").contains(dot)) {
            goTo(Number(dot.dataset.index));
            return;
        }

        var trigger = event.target.closest("[data-action]");
        if (!trigger) return;
        var activityId = trigger.dataset.activityId;

        switch (trigger.dataset.action) {
            case "open-intro": openIntro(activityId); break;
            case "continue": beginAttempt(activityId, false); break;
            case "view-result": showSavedResult(activityId); break;
            case "begin": beginAttempt(state.activityId, false); break;
            case "back-to-list": showList(); break;
            case "back-to-page": window.location.href = "activities.php"; break;
            case "prev": goTo(state.current - 1); break;
            case "next":
                if (state.current >= state.questions.length - 1) requestSubmit();
                else goTo(state.current + 1);
                break;
            case "request-submit": requestSubmit(); break;
            case "cancel-submit": $("confirmBox").hidden = true; break;
            case "confirm-submit": submitAttempt(false); break;
        }
    });

    // Save selections right away when the student leaves or hides the page.
    document.addEventListener("visibilitychange", function () {
        if (document.visibilityState === "hidden") {
            saveDraft(true);
        } else if (state.token && !state.finished) {
            updateTimer();
        }
    });
    window.addEventListener("pagehide", function () { saveDraft(true); });

    // Resume a running attempt automatically after a refresh.
    if (RESUME_ACTIVITY_ID > 0) {
        beginAttempt(RESUME_ACTIVITY_ID, true);
    }

    /* ---------- sidebar (same behavior as index.php) ---------- */

    function setSidebar(open) {
        var sidebar = $("indexSidebar"), overlay = $("indexSidebarOverlay"), button = $("indexMenuButton");
        if (!sidebar || !overlay) return;
        sidebar.classList.toggle("open", open);
        overlay.classList.toggle("show", open);
        if (button) {
            button.setAttribute("aria-expanded", open ? "true" : "false");
            button.setAttribute("aria-label", open ? "Close navigation menu" : "Open navigation menu");
            button.textContent = open ? "×" : "☰";
        }
        document.body.style.overflow = open && window.innerWidth <= 900 ? "hidden" : "";
    }

    window.toggleIndexSidebar = function () {
        var sidebar = $("indexSidebar");
        setSidebar(!(sidebar && sidebar.classList.contains("open")));
    };
    window.closeIndexSidebar = function () { setSidebar(false); };

    document.querySelectorAll(".index-sidebar .sidebar-link").forEach(function (link) {
        link.addEventListener("click", function () { setSidebar(false); });
    });
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") setSidebar(false);
    });
    window.addEventListener("resize", function () {
        if (window.innerWidth > 900) setSidebar(false);
    });
})();
</script>
    
    <script>
let logoutDestination = 'logout.php';

function showLogoutConfirmation(event, link) {
    event.preventDefault();

    logoutDestination = link.href;

    document.getElementById('logoutConfirm')
        .classList.add('show');

    return false;
}

function closeLogoutConfirmation() {
    document.getElementById('logoutConfirm')
        .classList.remove('show');
}

document.getElementById('confirmLogoutBtn')
    .addEventListener('click', function () {
        window.location.href = logoutDestination;
    });

document.getElementById('logoutConfirm')
    .addEventListener('click', function (event) {
        if (event.target === this) {
            closeLogoutConfirmation();
        }
    });

document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
        closeLogoutConfirmation();
    }
});
</script>


<script src="glame-voice.js?v=1.3" defer></script>
</body>
</html>