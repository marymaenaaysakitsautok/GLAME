<?php

/*
|--------------------------------------------------------------------------
| GLAME - TEACHER DASHBOARD
|--------------------------------------------------------------------------
| Application:
| GLAME
| Games • Lessons • Activities • Measure • Explore
|
| Database:
| Existing MeasureMate database is preserved.
|
| Existing tables used:
| users
| lessons
| lesson_progress
| student_progress
| activity_progress
| badges
| student_badges
|--------------------------------------------------------------------------
*/


/*
|--------------------------------------------------------------------------
| DATABASE + LOGIN
|--------------------------------------------------------------------------
*/

require_once "config.php";
require_once "check_login.php";
require_once __DIR__ . "/glame_session_access.php";


/*
|--------------------------------------------------------------------------
| MYSQLI ERROR REPORTING
|--------------------------------------------------------------------------
*/

mysqli_report(MYSQLI_REPORT_OFF);


/*
|--------------------------------------------------------------------------
| TEACHER ROLE PROTECTION
|--------------------------------------------------------------------------
*/

$userRole = strtolower(trim($_SESSION["user_role"] ?? "student"));

if ($userRole !== "teacher") {
    header("Location: index.php?page=home");
    exit();
}


/*
|--------------------------------------------------------------------------
| TEACHER INFORMATION
|--------------------------------------------------------------------------
*/

$teacherName  = $_SESSION["user_name"] ?? "Teacher";
$teacherEmail = $_SESSION["user_email"] ?? "";
$teacherId = (int)($_SESSION["user_id"] ?? 0);
$teacherProfilePhoto = '';
try {
    if (tableExists($conn, "users")) {
        $teacherPhotoColumns = getTableColumns($conn, "users");
        if (in_array("profile_pic", $teacherPhotoColumns, true)) {
            $teacherPhotoStmt = $conn->prepare("SELECT profile_pic FROM users WHERE id = ? LIMIT 1");
            $teacherPhotoStmt->bind_param("i", $teacherId);
            $teacherPhotoStmt->execute();
            $teacherPhotoRow = $teacherPhotoStmt->get_result()->fetch_assoc();
            $teacherProfilePhoto = (string)($teacherPhotoRow["profile_pic"] ?? "");
            $teacherPhotoStmt->close();
        }
    }
} catch (Throwable $teacherPhotoError) { $teacherProfilePhoto = ''; }

if ($teacherId <= 0) {
    session_destroy();
    header("Location: login.php?type=teacher");
    exit();
}

$userColumnsForIsolation = tableExists($conn, "users")
    ? getTableColumns($conn, "users")
    : [];
$hasTeacherOwnership = hasColumn($userColumnsForIsolation, "teacher_id");

// Lessons are shared curriculum unless the schema has a teacher-owner field.
$lessonOwnerColumn = null;
if (tableExists($conn, "lessons")) {
    $lessonSchemaColumns = getTableColumns($conn, "lessons");
    foreach (["teacher_id", "created_by", "user_id"] as $ownerCandidate) {
        if (hasColumn($lessonSchemaColumns, $ownerCandidate)) {
            $lessonOwnerColumn = $ownerCandidate;
            break;
        }
    }
}


/*
|--------------------------------------------------------------------------
| PAGE / TAB
|--------------------------------------------------------------------------
*/

$activeTab = $_GET["tab"] ?? "overview";

$allowedTabs = [
    "overview",
    "student_progress",
    "session_access",
    "students",
    "create_student",
    "activities",
    "games",
    "measure",
    "investigations",
    "content",
    "settings",
    "share"
];

if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = "overview";
}
if ($activeTab === "create_student") {
    header("Location: teacher_students.php");
    exit();
}


/*
|--------------------------------------------------------------------------
| HELPER FUNCTIONS
|--------------------------------------------------------------------------
*/

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}


/*
|--------------------------------------------------------------------------
| CHECK IF A TABLE EXISTS
|--------------------------------------------------------------------------
*/

function tableExists($conn, $table)
{
    $table = mysqli_real_escape_string($conn, $table);

    $result = mysqli_query(
        $conn,
        "SHOW TABLES LIKE '$table'"
    );

    return $result && mysqli_num_rows($result) > 0;
}


/*
|--------------------------------------------------------------------------
| GET TABLE COLUMNS
|--------------------------------------------------------------------------
*/

function getTableColumns($conn, $table)
{
    $columns = [];

    $tableSafe = preg_replace('/[^a-zA-Z0-9_]/', '', $table);

    $result = mysqli_query(
        $conn,
        "SHOW COLUMNS FROM `$tableSafe`"
    );

    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $columns[] = $row["Field"];
        }
    }

    return $columns;
}


/*
|--------------------------------------------------------------------------
| CHECK COLUMN
|--------------------------------------------------------------------------
*/

function hasColumn($columns, $column)
{
    return in_array($column, $columns, true);
}

/* Teacher-only view of submitted digital journals and saved measurements. */
$teacherJournalRows = [];
$teacherMeasurementRows = [];
$teacherDataTableRows = [];
if ($teacherId > 0 && tableExists($conn, "glame_journals")) {
    $journalStmt = @$conn->prepare(
        "SELECT j.id, j.user_id, j.session_id, j.problem, j.hypothesis, j.materials,
                j.procedure_text, j.variables_json, j.conclusion, j.self_check_json,
                j.graph_settings_json, j.analysis_answers_json, j.data_table_json,
                j.rubric_score, j.submitted_at, j.created_at, j.updated_at,
                u.name AS student_name, u.username
         FROM glame_journals j
         INNER JOIN users u ON u.id = j.user_id
         WHERE u.teacher_id = ? AND LOWER(COALESCE(u.role,'student')) = 'student'
         ORDER BY COALESCE(j.submitted_at, j.updated_at, j.created_at) DESC
         LIMIT 40"
    );
    if ($journalStmt) {
        $journalStmt->bind_param("i", $teacherId);
        if ($journalStmt->execute()) {
            $journalResult = $journalStmt->get_result();
            while ($journalResult && ($journalRow = $journalResult->fetch_assoc())) $teacherJournalRows[] = $journalRow;
        }
        $journalStmt->close();
    }
}
if ($teacherId > 0 && tableExists($conn, "glame_measurement_logs")) {
    $measureStmt = @$conn->prepare(
        "SELECT m.id, m.user_id, m.session_id, m.tool_name, m.object_name,
                m.reading_value, m.unit, m.trial_number, m.is_simulated,
                m.tolerance_value, m.is_accepted, m.measured_at,
                u.name AS student_name
         FROM glame_measurement_logs m
         INNER JOIN users u ON u.id = m.user_id
         WHERE u.teacher_id = ? AND LOWER(COALESCE(u.role,'student')) = 'student'
         ORDER BY m.measured_at DESC, m.id DESC
         LIMIT 60"
    );
    if ($measureStmt) {
        $measureStmt->bind_param("i", $teacherId);
        if ($measureStmt->execute()) {
            $measureResult = $measureStmt->get_result();
            while ($measureResult && ($measureRow = $measureResult->fetch_assoc())) $teacherMeasurementRows[] = $measureRow;
        }
        $measureStmt->close();
    }
}
if ($teacherId > 0 && tableExists($conn, "glame_student_data_tables")) {
    $dataTableStmt = @$conn->prepare(
        "SELECT d.id, d.user_id, d.session_id, d.table_title, d.column1_heading,
                d.column2_heading, d.unit, d.rows_json, d.average_value,
                d.source_sessions_json, d.created_at, u.name AS student_name
         FROM glame_student_data_tables d
         INNER JOIN users u ON u.id = d.user_id
         WHERE u.teacher_id = ? AND LOWER(COALESCE(u.role,'student')) = 'student'
         ORDER BY d.created_at DESC, d.id DESC
         LIMIT 30"
    );
    if ($dataTableStmt) {
        $dataTableStmt->bind_param("i", $teacherId);
        if ($dataTableStmt->execute()) {
            $dataTableResult = $dataTableStmt->get_result();
            while ($dataTableResult && ($dataTableRow = $dataTableResult->fetch_assoc())) $teacherDataTableRows[] = $dataTableRow;
        }
        $dataTableStmt->close();
    }
}


/* -------------------------------------------------------------------------
   STUDENT-SIDE EVIDENCE TRACKING
   These queries mirror the exact tables written by the student pages:
   Games -> activity_progress + glame_game_attempts
   Lessons -> lesson_progress + glame_quickcheck_attempts
   Activities -> activity_progress + glame_activity_attempts
   Measure -> glame_measurement_logs + glame_student_data_tables
   Explore -> glame_journals + glame_investigation_submissions
   ------------------------------------------------------------------------- */
$teacherStudentProgressRows = [];
$teacherStepProgressRows = [];
$teacherGameRows = [];
$teacherGameAttemptRows = [];
$teacherLessonRows = [];
$teacherQuickCheckRows = [];
$teacherActivityItemRows = [];
$teacherExploreSubmissionRows = [];

if ($teacherId > 0 && tableExists($conn, "users") && $hasTeacherOwnership && tableExists($conn, "glame_step_progress")) {
    $progressSummaryStmt = @$conn->prepare(
        "SELECT u.id AS student_id, u.name AS student_name, u.username,
                SUM(CASE WHEN sp.status = 'done' THEN 1 ELSE 0 END) AS completed_steps,
                SUM(CASE WHEN sp.step_code = 'G' AND sp.status = 'done' THEN 1 ELSE 0 END) AS games_done,
                SUM(CASE WHEN sp.step_code = 'L' AND sp.status = 'done' THEN 1 ELSE 0 END) AS lessons_done,
                SUM(CASE WHEN sp.step_code = 'A' AND sp.status = 'done' THEN 1 ELSE 0 END) AS activities_done,
                SUM(CASE WHEN sp.step_code = 'M' AND sp.status = 'done' THEN 1 ELSE 0 END) AS measure_done,
                SUM(CASE WHEN sp.step_code = 'E' AND sp.status = 'done' THEN 1 ELSE 0 END) AS explore_done,
                MAX(sp.updated_at) AS last_progress_update
         FROM users u
         LEFT JOIN glame_step_progress sp ON sp.user_id = u.id
         WHERE u.teacher_id = ? AND LOWER(COALESCE(u.role,'student')) = 'student'
         GROUP BY u.id, u.name, u.username
         ORDER BY u.name ASC"
    );
    if ($progressSummaryStmt) {
        $progressSummaryStmt->bind_param("i", $teacherId);
        if ($progressSummaryStmt->execute()) {
            $progressSummaryResult = $progressSummaryStmt->get_result();
            while ($progressSummaryResult && ($progressSummaryRow = $progressSummaryResult->fetch_assoc())) {
                $progressSummaryRow["completed_steps"] = (int)($progressSummaryRow["completed_steps"] ?? 0);
                $progressSummaryRow["progress_percent"] = round(($progressSummaryRow["completed_steps"] / 40) * 100, 1);
                foreach (["games_done","lessons_done","activities_done","measure_done","explore_done"] as $countKey) $progressSummaryRow[$countKey] = (int)($progressSummaryRow[$countKey] ?? 0);
                $teacherStudentProgressRows[] = $progressSummaryRow;
            }
        }
        $progressSummaryStmt->close();
    }

    $stepStmt = @$conn->prepare(
        "SELECT sp.user_id, sp.session_id, sp.step_code, sp.status, sp.best_score,
                sp.last_score, sp.attempts, sp.completed_at, sp.updated_at,
                u.name AS student_name, u.username
         FROM glame_step_progress sp
         INNER JOIN users u ON u.id = sp.user_id
         WHERE u.teacher_id = ? AND LOWER(COALESCE(u.role,'student')) = 'student'
         ORDER BY sp.updated_at DESC, u.name ASC, sp.session_id ASC"
    );
    if ($stepStmt) {
        $stepStmt->bind_param("i", $teacherId);
        if ($stepStmt->execute()) {
            $stepResult = $stepStmt->get_result();
            while ($stepResult && ($stepRow = $stepResult->fetch_assoc())) $teacherStepProgressRows[] = $stepRow;
        }
        $stepStmt->close();
    }
}

if ($teacherId > 0 && tableExists($conn, "activity_progress") && tableExists($conn, "users")) {
    $gameStmt = @$conn->prepare(
        "SELECT ap.id, ap.user_id, ap.activity_name, ap.score, ap.total_questions,
                ap.percentage, ap.completed_at, u.name AS student_name, u.username
         FROM activity_progress ap
         INNER JOIN users u ON u.id = ap.user_id
         WHERE u.teacher_id = ? AND LOWER(COALESCE(u.role,'student')) = 'student'
           AND LOWER(ap.activity_type) = 'game'
         ORDER BY ap.completed_at DESC, ap.id DESC LIMIT 250"
    );
    if ($gameStmt) {
        $gameStmt->bind_param("i", $teacherId);
        if ($gameStmt->execute()) {
            $gameResult = $gameStmt->get_result();
            while ($gameResult && ($gameRow = $gameResult->fetch_assoc())) $teacherGameRows[] = $gameRow;
        }
        $gameStmt->close();
    }
}

if ($teacherId > 0 && tableExists($conn, "glame_game_attempts") && tableExists($conn, "users")) {
    $gameAttemptStmt = @$conn->prepare(
        "SELECT ga.id, ga.user_id, ga.session_id, ga.attempt_type, ga.score,
                ga.max_score, ga.percentage, ga.played_at,
                u.name AS student_name, u.username
         FROM glame_game_attempts ga
         INNER JOIN users u ON u.id = ga.user_id
         WHERE u.teacher_id = ? AND LOWER(COALESCE(u.role,'student')) = 'student'
         ORDER BY ga.played_at DESC, ga.id DESC LIMIT 250"
    );
    if ($gameAttemptStmt) {
        $gameAttemptStmt->bind_param("i", $teacherId);
        if ($gameAttemptStmt->execute()) {
            $gameAttemptResult = $gameAttemptStmt->get_result();
            while ($gameAttemptResult && ($gameAttemptRow = $gameAttemptResult->fetch_assoc())) $teacherGameAttemptRows[] = $gameAttemptRow;
        }
        $gameAttemptStmt->close();
    }
}

if ($teacherId > 0 && tableExists($conn, "lesson_progress") && tableExists($conn, "users") && tableExists($conn, "lessons")) {
    $lessonStmt = @$conn->prepare(
        "SELECT lp.id, lp.user_id, lp.lesson_id, lp.completed, lp.completed_at,
                l.title AS lesson_title, l.category, u.name AS student_name, u.username
         FROM lesson_progress lp
         INNER JOIN users u ON u.id = lp.user_id
         LEFT JOIN lessons l ON l.id = lp.lesson_id
         WHERE u.teacher_id = ? AND LOWER(COALESCE(u.role,'student')) = 'student'
         ORDER BY COALESCE(lp.completed_at, lp.created_at) DESC, lp.id DESC LIMIT 250"
    );
    if ($lessonStmt) {
        $lessonStmt->bind_param("i", $teacherId);
        if ($lessonStmt->execute()) {
            $lessonResult = $lessonStmt->get_result();
            while ($lessonResult && ($lessonRow = $lessonResult->fetch_assoc())) $teacherLessonRows[] = $lessonRow;
        }
        $lessonStmt->close();
    }
}

if ($teacherId > 0 && tableExists($conn, "glame_quickcheck_attempts") && tableExists($conn, "users")) {
    $quickCheckStmt = @$conn->prepare(
        "SELECT q.id, q.user_id, q.session_id, q.score, q.max_score,
                q.answers_json, q.attempted_at, u.name AS student_name, u.username
         FROM glame_quickcheck_attempts q
         INNER JOIN users u ON u.id = q.user_id
         WHERE u.teacher_id = ? AND LOWER(COALESCE(u.role,'student')) = 'student'
         ORDER BY q.attempted_at DESC, q.id DESC LIMIT 250"
    );
    if ($quickCheckStmt) {
        $quickCheckStmt->bind_param("i", $teacherId);
        if ($quickCheckStmt->execute()) {
            $quickCheckResult = $quickCheckStmt->get_result();
            while ($quickCheckResult && ($quickCheckRow = $quickCheckResult->fetch_assoc())) $teacherQuickCheckRows[] = $quickCheckRow;
        }
        $quickCheckStmt->close();
    }
}

if ($teacherId > 0 && tableExists($conn, "glame_activity_attempts") && tableExists($conn, "users")) {
    $activityItemStmt = @$conn->prepare(
        "SELECT aa.id, aa.user_id, aa.session_id, aa.task_number, aa.item_number,
                aa.attempt_number, aa.answer_text, aa.is_correct, aa.points_awarded,
                aa.feedback, aa.attempted_at, u.name AS student_name, u.username
         FROM glame_activity_attempts aa
         INNER JOIN users u ON u.id = aa.user_id
         WHERE u.teacher_id = ? AND LOWER(COALESCE(u.role,'student')) = 'student'
         ORDER BY aa.attempted_at DESC, aa.id DESC LIMIT 300"
    );
    if ($activityItemStmt) {
        $activityItemStmt->bind_param("i", $teacherId);
        if ($activityItemStmt->execute()) {
            $activityItemResult = $activityItemStmt->get_result();
            while ($activityItemResult && ($activityItemRow = $activityItemResult->fetch_assoc())) $teacherActivityItemRows[] = $activityItemRow;
        }
        $activityItemStmt->close();
    }
}

if ($teacherId > 0 && tableExists($conn, "glame_investigation_submissions") && tableExists($conn, "users")) {
    $exploreStmt = @$conn->prepare(
        "SELECT s.id, s.user_id, s.investigation_key, s.activity_name, s.answers_json,
                s.score, s.total_questions, s.percentage, s.submitted_at,
                u.name AS student_name, u.username
         FROM glame_investigation_submissions s
         INNER JOIN users u ON u.id = s.user_id
         WHERE u.teacher_id = ? AND LOWER(COALESCE(u.role,'student')) = 'student'
         ORDER BY s.submitted_at DESC, s.id DESC LIMIT 150"
    );
    if ($exploreStmt) {
        $exploreStmt->bind_param("i", $teacherId);
        if ($exploreStmt->execute()) {
            $exploreResult = $exploreStmt->get_result();
            while ($exploreResult && ($exploreRow = $exploreResult->fetch_assoc())) $teacherExploreSubmissionRows[] = $exploreRow;
        }
        $exploreStmt->close();
    }
}


/*
|--------------------------------------------------------------------------
| FORMAT NUMBER
|--------------------------------------------------------------------------
*/

function numberFormat($number)
{
    return number_format((float)$number);
}


/*
|--------------------------------------------------------------------------
| FLASH MESSAGE
|--------------------------------------------------------------------------
*/

$successMessage = "";
$errorMessage   = "";

if (empty($_SESSION["teacher_journal_review_csrf"])) {
    $_SESSION["teacher_journal_review_csrf"] = bin2hex(random_bytes(32));
}
$journalReviewCsrf = (string)$_SESSION["teacher_journal_review_csrf"];

if (isset($_GET["review"]) && $_GET["review"] === "saved") {
    $successMessage = "Teacher rubric score saved successfully.";
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_journal_rubric"])) {
    $postedReviewToken = (string)($_POST["journal_review_csrf"] ?? "");
    $journalId = (int)($_POST["journal_id"] ?? 0);
    $rubricScore = isset($_POST["rubric_score"]) ? (float)$_POST["rubric_score"] : -1;
    if (!hash_equals($journalReviewCsrf, $postedReviewToken)) {
        $errorMessage = "Your journal review form expired. Refresh the page and try again.";
    } elseif (!(bool)($_SESSION["glame_teacher_unlocked"] ?? false)) {
        $errorMessage = "Unlock the Teacher Dashboard before reviewing student journals.";
    } elseif ($journalId <= 0 || $teacherId <= 0) {
        $errorMessage = "The selected journal could not be found.";
    } else {
        $journalLookup = @$conn->prepare(
            "SELECT j.session_id
             FROM glame_journals j
             INNER JOIN users u ON u.id = j.user_id
             WHERE j.id = ? AND u.teacher_id = ?
               AND LOWER(COALESCE(u.role,'student')) = 'student'
             LIMIT 1"
        );
        $journalSessionNumber = 0;
        if ($journalLookup) {
            $journalLookup->bind_param("ii", $journalId, $teacherId);
            if ($journalLookup->execute()) {
                $journalLookup->bind_result($journalSessionNumber);
                $journalLookup->fetch();
            }
            $journalLookup->close();
        }
        $maxRubricScore = ((int)$journalSessionNumber === 8) ? 25 : 4;
        if ($journalSessionNumber <= 0 || $rubricScore < 0 || $rubricScore > $maxRubricScore) {
            $errorMessage = "Enter a valid teacher rubric score from 0 to " . $maxRubricScore . ".";
        } else {
            $reviewSave = @$conn->prepare(
                "UPDATE glame_journals j
                 INNER JOIN users u ON u.id = j.user_id
                 SET j.rubric_score = ?
                 WHERE j.id = ? AND u.teacher_id = ?
                   AND LOWER(COALESCE(u.role,'student')) = 'student'"
            );
            if ($reviewSave) {
                $reviewSave->bind_param("dii", $rubricScore, $journalId, $teacherId);
                $reviewed = $reviewSave->execute();
                $reviewSave->close();
                if ($reviewed) {
                    header("Location: teacher.php?tab=investigations&review=saved#journals");
                    exit;
                }
            }
            $errorMessage = "The rubric score could not be saved. Please try again.";
        }
    }
}

if (empty($_SESSION["student_manage_csrf"])) {
    $_SESSION["student_manage_csrf"] = bin2hex(random_bytes(32));
}

/* -------------------------------------------------------------------------
   CENTRAL GLAME SESSION ACCESS — teacher controls all five components
   ------------------------------------------------------------------------- */
if (empty($_SESSION["glame_session_access_csrf"])) {
    $_SESSION["glame_session_access_csrf"] = bin2hex(random_bytes(32));
}
$sessionAccessCsrf = (string)$_SESSION["glame_session_access_csrf"];
$teacherSessionAccess = glameGetSessionAccess($conn, (int)$teacherId);

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_glame_session_access"])) {
    $postedToken = (string)($_POST["glame_session_access_csrf"] ?? "");
    if (!hash_equals($sessionAccessCsrf, $postedToken)) {
        $errorMessage = "Your session access form expired. Refresh the page and try again.";
    } elseif (!(bool)($_SESSION["glame_teacher_unlocked"] ?? false)) {
        $errorMessage = "Unlock the teacher dashboard before changing student session access.";
    } elseif (!glameEnsureSessionAccessTable($conn)) {
        $errorMessage = "The session access table could not be created. Check database permissions.";
    } else {
        $saveAccess = $conn->prepare("INSERT INTO glame_teacher_sessions (teacher_id, session_number, is_unlocked, updated_by) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE is_unlocked = VALUES(is_unlocked), updated_by = VALUES(updated_by)");
        if (!$saveAccess) {
            $errorMessage = "Unable to prepare the session access update.";
        } else {
            $allSaved = true;
            for ($sessionNo = 1; $sessionNo <= 8; $sessionNo++) {
                $isOpen = isset($_POST["session_" . $sessionNo]) ? 1 : 0;
                $saveAccess->bind_param("iiii", $teacherId, $sessionNo, $isOpen, $teacherId);
                if (!$saveAccess->execute()) $allSaved = false;
            }
            $saveAccess->close();
            $teacherSessionAccess = glameGetSessionAccess($conn, (int)$teacherId);
            if ($allSaved) {
                $successMessage = "GLAME session access has been updated. Students can now open only the sessions you unlocked.";
            } else {
                $errorMessage = "Some session settings could not be saved. Please review the settings and try again.";
            }
        }
    }
}


/*
|--------------------------------------------------------------------------
| TEACHER-CONTROLLED ACTIVITY BANK
|--------------------------------------------------------------------------
| This is the single source of activities displayed to assigned students.
*/
$activityBankReady = @mysqli_query($conn, "CREATE TABLE IF NOT EXISTS teacher_activities (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    description TEXT DEFAULT NULL,
    category VARCHAR(100) NOT NULL DEFAULT 'General',
    difficulty VARCHAR(30) NOT NULL DEFAULT 'Medium',
    icon VARCHAR(50) NOT NULL DEFAULT '📝',
    questions_json LONGTEXT NOT NULL,
    time_limit_minutes INT UNSIGNED NOT NULL DEFAULT 30,
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    is_enabled TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_teacher_activity_visibility (teacher_id, is_published, is_enabled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$activityBankReady = (bool)$activityBankReady;
// Add the configurable student time limit to an existing activity table.
if ($activityBankReady) {
    $timeLimitColumn = @mysqli_query($conn, "SHOW COLUMNS FROM teacher_activities LIKE 'time_limit_minutes'");
    if ($timeLimitColumn && mysqli_num_rows($timeLimitColumn) === 0) {
        @mysqli_query($conn, "ALTER TABLE teacher_activities ADD COLUMN time_limit_minutes INT UNSIGNED NOT NULL DEFAULT 30 AFTER questions_json");
    }
    if ($timeLimitColumn) mysqli_free_result($timeLimitColumn);
}

$activityEditRecord = null;
$activityEditId = (int)($_GET["edit_activity"] ?? 0);
if ($activityEditId > 0 && $activityBankReady) {
    $editActivityStmt = mysqli_prepare($conn, "SELECT * FROM teacher_activities WHERE id = ? AND teacher_id = ? LIMIT 1");
    if ($editActivityStmt) {
        mysqli_stmt_bind_param($editActivityStmt, "ii", $activityEditId, $teacherId);
        mysqli_stmt_execute($editActivityStmt);
        $editActivityResult = mysqli_stmt_get_result($editActivityStmt);
        $activityEditRecord = $editActivityResult ? mysqli_fetch_assoc($editActivityResult) : null;
        mysqli_stmt_close($editActivityStmt);
    }
}


/* -------------------------------------------------------------------------
 | PERMANENT TEACHER CLASSROOM SHARE CODE
 | Stored in the database so it does not change when the teacher logs out.
 -------------------------------------------------------------------------- */
$shareCodeTableReady = false;
$shareCode = "";

$shareTableSql = "CREATE TABLE IF NOT EXISTS teacher_classroom_codes (
    teacher_id INT UNSIGNED NOT NULL PRIMARY KEY,
    code VARCHAR(24) NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
if (@mysqli_query($conn, $shareTableSql)) {
    $shareCodeTableReady = true;
}


function glameGenerateTeacherCode($conn) {
    do {
        $candidate = "GLAME-" . strtoupper(bin2hex(random_bytes(3)));
        $check = mysqli_prepare($conn, "SELECT teacher_id FROM teacher_classroom_codes WHERE code = ? LIMIT 1");
        if (!$check) return "";
        mysqli_stmt_bind_param($check, "s", $candidate);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);
        $exists = mysqli_stmt_num_rows($check) > 0;
        mysqli_stmt_close($check);
    } while ($exists);
    return $candidate;
}


if ($shareCodeTableReady) {
    // Ensure every teacher has a persistent classroom code.
    $codeCheck = mysqli_prepare($conn, "SELECT code FROM teacher_classroom_codes WHERE teacher_id = ? LIMIT 1");
    if ($codeCheck) {
        mysqli_stmt_bind_param($codeCheck, "i", $teacherId);
        mysqli_stmt_execute($codeCheck);
        mysqli_stmt_bind_result($codeCheck, $existingCode);
        if (mysqli_stmt_fetch($codeCheck)) {
            $shareCode = (string)$existingCode;
        }
        mysqli_stmt_close($codeCheck);
    }
    if ($shareCode === "") {
        $newCode = glameGenerateTeacherCode($conn);
        if ($newCode !== "") {
            $insertCode = mysqli_prepare($conn, "INSERT IGNORE INTO teacher_classroom_codes (teacher_id, code) VALUES (?, ?)");
            if ($insertCode) {
                mysqli_stmt_bind_param($insertCode, "is", $teacherId, $newCode);
                mysqli_stmt_execute($insertCode);
                mysqli_stmt_close($insertCode);
            }
            // Read back in case another request inserted a code concurrently.
            $readCode = mysqli_prepare($conn, "SELECT code FROM teacher_classroom_codes WHERE teacher_id = ? LIMIT 1");
            if ($readCode) {
                mysqli_stmt_bind_param($readCode, "i", $teacherId);
                mysqli_stmt_execute($readCode);
                mysqli_stmt_bind_result($readCode, $persistedCode);
                if (mysqli_stmt_fetch($readCode)) $shareCode = (string)$persistedCode;
                mysqli_stmt_close($readCode);
            }
        }
    }
}


// Regenerate classroom code only after CSRF validation and only for this teacher.
if (isset($_POST["regenerate_share_code"])) {
    $postedToken = (string)($_POST["student_manage_csrf"] ?? "");
    if (!hash_equals((string)$_SESSION["student_manage_csrf"], $postedToken)) {
        $errorMessage = "Invalid request token. Please reload and try again.";
    } elseif (!$shareCodeTableReady) {
        $errorMessage = "Classroom code storage is not available. Please check the database.";
    } else {
        $newCode = glameGenerateTeacherCode($conn);
        if ($newCode !== "") {
            $regenerate = mysqli_prepare($conn, "UPDATE teacher_classroom_codes SET code = ? WHERE teacher_id = ?");
            if ($regenerate) {
                mysqli_stmt_bind_param($regenerate, "si", $newCode, $teacherId);
                $done = mysqli_stmt_execute($regenerate);
                mysqli_stmt_close($regenerate);
                if ($done) {
                    $shareCode = $newCode;
                    $successMessage = "Classroom code regenerated. Students using the previous code can no longer join.";
                } else {
                    $errorMessage = "Unable to regenerate the classroom code.";
                }
            }
        }
    }
}


/*
|--------------------------------------------------------------------------
| SESSION PIN
|--------------------------------------------------------------------------
|
| The PIN is stored only in the current teacher session.
| Default PIN: 1234
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION["glame_teacher_pin"])) {
    $_SESSION["glame_teacher_pin"] = "1234";
}

if (!isset($_SESSION["glame_teacher_unlocked"])) {
    $_SESSION["glame_teacher_unlocked"] = false;
}


/*
|--------------------------------------------------------------------------
| HANDLE DASHBOARD LOCK
|--------------------------------------------------------------------------
*/

if (isset($_POST["lock_dashboard"])) {

    $_SESSION["glame_teacher_unlocked"] = false;

    header("Location: teacher.php?tab=settings");
    exit();
}


/*
|--------------------------------------------------------------------------
| HANDLE DASHBOARD UNLOCK
|--------------------------------------------------------------------------
*/

if (isset($_POST["unlock_dashboard"])) {

    $enteredPin = trim($_POST["teacher_pin"] ?? "");

    if ($enteredPin === $_SESSION["glame_teacher_pin"]) {

        $_SESSION["glame_teacher_unlocked"] = true;

        header("Location: teacher.php?tab=overview");
        exit();

    } else {

        $errorMessage = "Incorrect teacher PIN.";
    }
}


/*
|--------------------------------------------------------------------------
| HANDLE PIN CHANGE
|--------------------------------------------------------------------------
*/

if (isset($_POST["change_pin"])) {

    $currentPin = trim($_POST["current_pin"] ?? "");
    $newPin     = trim($_POST["new_pin"] ?? "");
    $confirmPin = trim($_POST["confirm_pin"] ?? "");

    if ($currentPin !== $_SESSION["glame_teacher_pin"]) {

        $errorMessage = "Current PIN is incorrect.";

    } elseif (strlen($newPin) < 4) {

        $errorMessage = "New PIN must contain at least 4 characters.";

    } elseif ($newPin !== $confirmPin) {

        $errorMessage = "New PIN and confirmation PIN do not match.";

    } else {

        $_SESSION["glame_teacher_pin"] = $newPin;

        $successMessage = "Teacher PIN successfully changed.";
    }
}


/*
|--------------------------------------------------------------------------
| HANDLE LESSON DELETE
|--------------------------------------------------------------------------
*/

if (isset($_POST["delete_lesson"])) {

    $lessonId = (int)($_POST["lesson_id"] ?? 0);

    if ($lessonId > 0 && tableExists($conn, "lessons") && $lessonOwnerColumn !== null) {

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM lessons WHERE id = ? AND `" . $lessonOwnerColumn . "` = ?"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "ii",
                $lessonId,
                $teacherId
            );

            if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {

                $successMessage = "Lesson deleted successfully.";

            } else {

                $errorMessage = "Unable to delete the lesson. It may still be connected to student records.";
            }

            mysqli_stmt_close($stmt);
        }
    } else {
        $errorMessage = "This lesson is shared curriculum or the lessons table has no teacher ownership field. Shared lessons cannot be deleted by individual teachers.";
    }
}


/*
|--------------------------------------------------------------------------
| HANDLE ADD / UPDATE LESSON
|--------------------------------------------------------------------------
*/

if (isset($_POST["save_lesson"])) {

    $lessonId = (int)($_POST["lesson_id"] ?? 0);

    $title       = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $content     = trim($_POST["content"] ?? "");
    $image       = trim($_POST["image"] ?? "");
    $category    = trim($_POST["category"] ?? "");
    $difficulty  = trim($_POST["difficulty"] ?? "");

    if ($title === "") {

        $errorMessage = "Lesson title is required.";

    } elseif (!tableExists($conn, "lessons")) {

        $errorMessage = "The lessons table could not be found.";

    } elseif ($lessonOwnerColumn === null) {

        $errorMessage = "The lessons table has no teacher ownership field. To keep teachers' content separate, add teacher_id (or created_by/user_id) to the lessons table before creating or editing lessons.";

    } else {

        $lessonColumns = getTableColumns($conn, "lessons");

        /*
        |--------------------------------------------------------------------------
        | POSSIBLE LESSON FIELDS
        |--------------------------------------------------------------------------
        */

        $availableFields = [];

        $fieldValues = [
            "title"       => $title,
            "description" => $description,
            "content"     => $content,
            "image"       => $image,
            "category"    => $category,
            "difficulty"  => $difficulty
        ];

        foreach ($fieldValues as $field => $value) {

            if (hasColumn($lessonColumns, $field)) {

                $availableFields[$field] = $value;
            }
        }


        /*
        |--------------------------------------------------------------------------
        | UPDATE LESSON
        |--------------------------------------------------------------------------
        */

        if ($lessonId > 0) {

            if (count($availableFields) > 0) {

                $setParts = [];
                $values   = [];
                $types    = "";

                foreach ($availableFields as $field => $value) {

                    $setParts[] = "`$field` = ?";
                    $values[]   = $value;
                    $types      .= "s";
                }

                $values[] = $lessonId;
                $types    .= "i";
                $values[] = $teacherId;
                $types    .= "i";

                $sql = "UPDATE lessons SET "
                    . implode(", ", $setParts)
                    . " WHERE id = ? AND `" . $lessonOwnerColumn . "` = ?";

                $stmt = mysqli_prepare($conn, $sql);

                if ($stmt) {

                    mysqli_stmt_bind_param(
                        $stmt,
                        $types,
                        ...$values
                    );

                    if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) >= 0) {

                        $successMessage = "Lesson updated successfully.";

                    } else {

                        $errorMessage = "Unable to update lesson.";

                    }

                    mysqli_stmt_close($stmt);
                }
            }


        /*
        |--------------------------------------------------------------------------
        | ADD NEW LESSON
        |--------------------------------------------------------------------------
        */

        } else {

            if (count($availableFields) > 0) {

                $availableFields[$lessonOwnerColumn] = $teacherId;
                $fields       = array_keys($availableFields);
                $placeholders = array_fill(
                    0,
                    count($fields),
                    "?"
                );

                $values = array_values($availableFields);
                $types  = str_repeat("s", count($values) - 1) . "i";

                $fieldNames = "`" . implode(
                    "`, `",
                    $fields
                ) . "`";

                $sql = "INSERT INTO lessons ($fieldNames)
                        VALUES (" . implode(
                            ", ",
                            $placeholders
                        ) . ")";

                $stmt = mysqli_prepare($conn, $sql);

                if ($stmt) {

                    mysqli_stmt_bind_param(
                        $stmt,
                        $types,
                        ...$values
                    );

                    if (mysqli_stmt_execute($stmt)) {

                        $successMessage = "New lesson created successfully.";

                    } else {

                        $errorMessage = "Unable to create lesson.";
                    }

                    mysqli_stmt_close($stmt);
                }
            }
        }
    }
}


/*
|--------------------------------------------------------------------------
| CREATE STUDENT ACCOUNT
|--------------------------------------------------------------------------
| Teachers can create student logins directly in the existing users table.
| Passwords are always stored as password_hash() values and role is fixed
| to student so this form cannot create a teacher account.
*/

if (isset($_POST["create_student_account"])) {
    $token = $_POST["student_manage_csrf"] ?? "";

    if (!(bool)($_SESSION["glame_teacher_unlocked"] ?? false)) {
        $errorMessage = "Unlock the teacher dashboard before creating student accounts.";
    } elseif (!is_string($token) || !hash_equals($_SESSION["student_manage_csrf"] ?? "", $token)) {
        $errorMessage = "Your session token expired. Refresh the page and try again.";
    } elseif (!tableExists($conn, "users")) {
        $errorMessage = "The users table was not found in the connected database.";
    } else {
        $userColumns = getTableColumns($conn, "users");
        $newName = trim($_POST["new_student_name"] ?? "");
        $newEmail = strtolower(trim($_POST["new_student_email"] ?? ""));
        $newPassword = (string)($_POST["new_student_password"] ?? "");
        $newPhone = trim($_POST["new_student_phone"] ?? "");
        $newBirthdate = trim($_POST["new_student_birthdate"] ?? "");
        $newGender = trim($_POST["new_student_gender"] ?? "");
        $newAddress = trim($_POST["new_student_address"] ?? "");

        if ($newName === "" || mb_strlen($newName) > 100) {
            $errorMessage = "Enter the student's full name (maximum 100 characters).";
        } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($newEmail) > 150) {
            $errorMessage = "Enter a valid email address (maximum 150 characters).";
        } elseif (strlen($newPassword) < 8) {
            $errorMessage = "The temporary password must be at least 8 characters long.";
        } elseif ($newBirthdate !== "" && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $newBirthdate) || !checkdate((int)substr($newBirthdate, 5, 2), (int)substr($newBirthdate, 8, 2), (int)substr($newBirthdate, 0, 4)))) {
            $errorMessage = "Choose a valid birthdate.";
        } elseif (mb_strlen($newPhone) > 20 || mb_strlen($newGender) > 20 || mb_strlen($newAddress) > 2000) {
            $errorMessage = "Phone, gender, or address exceeds the allowed length.";
        } elseif (!hasColumn($userColumns, "teacher_id")) {
            $errorMessage = "Student accounts cannot be safely assigned because the users table is missing the teacher_id column. Add this column before creating students.";
        } elseif (!hasColumn($userColumns, "name") || !hasColumn($userColumns, "email") || !hasColumn($userColumns, "password") || !hasColumn($userColumns, "role")) {
            $errorMessage = "The users table is missing a required account column.";
        } else {
            $emailCheck = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? LIMIT 1");
            $emailTaken = false;
            if ($emailCheck) {
                mysqli_stmt_bind_param($emailCheck, "s", $newEmail);
                mysqli_stmt_execute($emailCheck);
                $emailCheckResult = mysqli_stmt_get_result($emailCheck);
                $emailTaken = $emailCheckResult && mysqli_num_rows($emailCheckResult) > 0;
                mysqli_stmt_close($emailCheck);
            }

            if ($emailTaken) {
                $errorMessage = "An account with that email address already exists.";
            } else {
                $newAccountFields = [
                    "name" => $newName,
                    "email" => $newEmail,
                    "password" => password_hash($newPassword, PASSWORD_DEFAULT),
                    "role" => "student"
                ];
                 $newAccountFields["teacher_id"] = $teacherId;
                if (hasColumn($userColumns, "phone")) $newAccountFields["phone"] = $newPhone;
                if (hasColumn($userColumns, "birthdate")) $newAccountFields["birthdate"] = ($newBirthdate === "" ? null : $newBirthdate);
                if (hasColumn($userColumns, "gender")) $newAccountFields["gender"] = $newGender;
                if (hasColumn($userColumns, "address")) $newAccountFields["address"] = $newAddress;
                if (hasColumn($userColumns, "complete_address")) $newAccountFields["complete_address"] = $newAddress;

                $insertFields = array_keys($newAccountFields);
                $insertValues = array_values($newAccountFields);
                $insertTypes = str_repeat("s", count($insertValues));
                $fieldSql = "`" . implode("`, `", $insertFields) . "`";
                $placeholderSql = implode(", ", array_fill(0, count($insertFields), "?"));
                $insertStmt = mysqli_prepare($conn, "INSERT INTO users ($fieldSql) VALUES ($placeholderSql)");

                if (!$insertStmt) {
                    $errorMessage = "Could not prepare the new student account. Check the users table structure.";
                } else {
                    mysqli_stmt_bind_param($insertStmt, $insertTypes, ...$insertValues);
                    if (mysqli_stmt_execute($insertStmt)) {
                        $successMessage = "Student account created successfully. The student can now sign in using their email and temporary password.";
                        $_SESSION["student_manage_csrf"] = bin2hex(random_bytes(32));
                    } else {
                        $errorMessage = "Unable to create the student account. Check that the email is unique and try again.";
                    }
                    mysqli_stmt_close($insertStmt);
                }
            }
        }
    }
}


/*
|--------------------------------------------------------------------------
| HANDLE STUDENT INFORMATION UPDATE
|--------------------------------------------------------------------------
| Only a logged-in teacher can reach this file. This handler updates
| student profile fields in the existing users table. Student role is
| intentionally fixed so a teacher form cannot accidentally grant admin access.
*/

if (isset($_POST["save_student_information"])) {

    $token = $_POST["student_manage_csrf"] ?? "";
    $studentId = (int)($_POST["student_id"] ?? 0);

    if (!(bool)($_SESSION["glame_teacher_unlocked"] ?? false)) {
        $errorMessage = "Unlock the teacher dashboard before managing student information.";
    } elseif (!is_string($token) || !hash_equals($_SESSION["student_manage_csrf"], $token)) {
        $errorMessage = "Your session token expired. Refresh the page and try again.";
    } elseif ($studentId <= 0 || !tableExists($conn, "users")) {
        $errorMessage = "The selected student account could not be found.";
    } elseif (!hasColumn(getTableColumns($conn, "users"), "teacher_id")) {
        $errorMessage = "Student ownership cannot be verified because the users table is missing teacher_id.";
    } else {
        $userColumns = getTableColumns($conn, "users");
        $studentName = trim($_POST["student_name"] ?? "");
        $studentEmail = trim($_POST["student_email"] ?? "");
        $studentPhone = trim($_POST["student_phone"] ?? "");
        $studentBirthdate = trim($_POST["student_birthdate"] ?? "");
        $studentGender = trim($_POST["student_gender"] ?? "");
        $studentAddress = trim($_POST["student_address"] ?? "");

        if ($studentName === "" || mb_strlen($studentName) > 150) {
            $errorMessage = "Please enter a valid student name (maximum 150 characters).";
        } elseif (!filter_var($studentEmail, FILTER_VALIDATE_EMAIL)) {
            $errorMessage = "Please enter a valid email address.";
        } elseif (mb_strlen($studentEmail) > 190) {
            $errorMessage = "The email address is too long.";
        } elseif ($studentBirthdate !== "" && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $studentBirthdate)) {
            $errorMessage = "Please select a valid birthdate.";
        } elseif ($studentBirthdate !== "" && !checkdate((int)substr($studentBirthdate, 5, 2), (int)substr($studentBirthdate, 8, 2), (int)substr($studentBirthdate, 0, 4))) {
            $errorMessage = "Please select a valid calendar date for the birthdate.";
        } elseif (mb_strlen($studentPhone) > 40 || mb_strlen($studentGender) > 40 || mb_strlen($studentAddress) > 2000) {
            $errorMessage = "One or more fields exceed the allowed length.";
        } else {
            // Check email uniqueness, excluding the selected student.
            $emailTaken = false;
            $checkEmail = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1");
            if ($checkEmail) {
                mysqli_stmt_bind_param($checkEmail, "si", $studentEmail, $studentId);
                mysqli_stmt_execute($checkEmail);
                $emailResult = mysqli_stmt_get_result($checkEmail);
                $emailTaken = $emailResult && mysqli_num_rows($emailResult) > 0;
                mysqli_stmt_close($checkEmail);
            }

            if ($emailTaken) {
                $errorMessage = "That email address is already used by another account.";
            } else {
                // Build an update using only fields that actually exist in this database.
                $editableFields = [
                    "name" => $studentName,
                    "email" => $studentEmail,
                    "phone" => $studentPhone,
                    "birthdate" => $studentBirthdate,
                    "gender" => $studentGender,
                    "address" => $studentAddress,
                    "complete_address" => $studentAddress
                ];
                $setParts = [];
                $values = [];
                $types = "";

                foreach ($editableFields as $field => $value) {
                    if (hasColumn($userColumns, $field)) {
                        $setParts[] = "`" . $field . "` = ?";
                        $values[] = $value;
                        $types .= "s";
                    }
                }

                if (!$setParts || !hasColumn($userColumns, "role")) {
                    $errorMessage = "The users table is missing required profile columns.";
                } else {
                    $values[] = $studentId;
                    $types .= "i";
                    $sql = "UPDATE users SET " . implode(", ", $setParts)
                        . " WHERE id = ? AND LOWER(COALESCE(role, 'student')) = 'student'"
                        . " AND teacher_id = " . $teacherId . " LIMIT 1";
                    $updateStmt = mysqli_prepare($conn, $sql);

                    if (!$updateStmt) {
                        $errorMessage = "Could not prepare the student update. Please check the users table columns.";
                    } else {
                        mysqli_stmt_bind_param($updateStmt, $types, ...$values);
                        if (mysqli_stmt_execute($updateStmt)) {
                            if (mysqli_stmt_affected_rows($updateStmt) >= 0) {
                                $successMessage = "Student information saved successfully.";
                                $_SESSION["student_manage_csrf"] = bin2hex(random_bytes(32));
                            } else {
                                $errorMessage = "No student record was updated.";
                            }
                        } else {
                            $errorMessage = "Unable to save student information. Please check the email and database columns.";
                        }
                        mysqli_stmt_close($updateStmt);
                    }
                }
            }
        }
    }
}



/*
|--------------------------------------------------------------------------
| SAVE / UPDATE TEACHER ACTIVITY
|--------------------------------------------------------------------------
*/
if (isset($_POST["save_teacher_activity"])) {
    $postedToken = (string)($_POST["student_manage_csrf"] ?? "");
    $editId = (int)($_POST["activity_id"] ?? 0);
    $title = trim((string)($_POST["activity_title"] ?? ""));
    $description = trim((string)($_POST["activity_description"] ?? ""));
    $category = trim((string)($_POST["activity_category"] ?? ""));
    $difficulty = trim((string)($_POST["activity_difficulty"] ?? "Medium"));
    $icon = trim((string)($_POST["activity_icon"] ?? "📝"));
    $questionsRaw = trim((string)($_POST["activity_questions"] ?? ""));
    $timeLimitMinutes = (int)($_POST["activity_time_limit"] ?? 30);
    $publish = isset($_POST["activity_published"]) ? 1 : 0;
    $enabled = isset($_POST["activity_enabled"]) ? 1 : 0;

    if (!(bool)($_SESSION["glame_teacher_unlocked"] ?? false)) {
        $errorMessage = "Unlock the teacher dashboard before managing activities.";
    } elseif (!hash_equals((string)($_SESSION["student_manage_csrf"] ?? ""), $postedToken)) {
        $errorMessage = "Your session token expired. Refresh and try again.";
    } elseif (!$activityBankReady) {
        $errorMessage = "Activity storage is unavailable. Please check the database.";
    } elseif ($title === "" || mb_strlen($title) > 180) {
        $errorMessage = "Enter an activity title (maximum 180 characters).";
    } elseif (mb_strlen($description) > 5000 || mb_strlen($category) > 100 || mb_strlen($icon) > 50) {
        $errorMessage = "One or more activity fields exceed the allowed length.";
    } elseif (!in_array($difficulty, ["Easy", "Medium", "Hard"], true)) {
        $errorMessage = "Choose a valid difficulty.";
    } elseif ($timeLimitMinutes < 1 || $timeLimitMinutes > 600) {
        $errorMessage = "Set a time limit between 1 and 600 minutes.";
    } else {
        $questions = json_decode($questionsRaw, true);
        $validQuestions = is_array($questions) && count($questions) > 0 && count($questions) <= 100;
        if ($validQuestions) {
            foreach ($questions as $question) {
                $answers = $question["answers"] ?? null;
                $correct = filter_var($question["correct"] ?? null, FILTER_VALIDATE_INT);
                if (!is_array($question) || trim((string)($question["question"] ?? "")) === ""
                    || !is_array($answers) || count($answers) < 2 || count($answers) > 8
                    || $correct === false || $correct < 0 || $correct >= count($answers)) {
                    $validQuestions = false;
                    break;
                }
                foreach ($answers as $answer) {
                    if (!is_scalar($answer) || trim((string)$answer) === "") {
                        $validQuestions = false;
                        break 2;
                    }
                }
            }
        }
        if (!$validQuestions) {
            $errorMessage = "Questions must be valid JSON. Each question needs a question, 2–8 answers, and a correct answer index starting at 0.";
        } else {
            $questionsJson = json_encode($questions, JSON_UNESCAPED_UNICODE);
            if ($editId > 0) {
                $saveStmt = mysqli_prepare($conn, "UPDATE teacher_activities SET title=?, description=?, category=?, difficulty=?, icon=?, questions_json=?, time_limit_minutes=?, is_published=?, is_enabled=? WHERE id=? AND teacher_id=?");
                if ($saveStmt) {
                    mysqli_stmt_bind_param($saveStmt, "ssssssiiiii", $title, $description, $category, $difficulty, $icon, $questionsJson, $timeLimitMinutes, $publish, $enabled, $editId, $teacherId);
                    $saved = mysqli_stmt_execute($saveStmt);
                    mysqli_stmt_close($saveStmt);
                    if ($saved) {
                        $successMessage = "Activity updated. Student access now follows its publish and enable settings.";
                        $_SESSION["student_manage_csrf"] = bin2hex(random_bytes(32));
                        $activityEditRecord = null;
                    } else $errorMessage = "Unable to update this activity.";
                }
            } else {
                $saveStmt = mysqli_prepare($conn, "INSERT INTO teacher_activities (teacher_id,title,description,category,difficulty,icon,questions_json,time_limit_minutes,is_published,is_enabled) VALUES (?,?,?,?,?,?,?,?,?,?)");
                if ($saveStmt) {
                    mysqli_stmt_bind_param($saveStmt, "issssssiii", $teacherId, $title, $description, $category, $difficulty, $icon, $questionsJson, $timeLimitMinutes, $publish, $enabled);
                    $saved = mysqli_stmt_execute($saveStmt);
                    mysqli_stmt_close($saveStmt);
                    if ($saved) {
                        $successMessage = "Activity created successfully.";
                        $_SESSION["student_manage_csrf"] = bin2hex(random_bytes(32));
                    } else $errorMessage = "Unable to create this activity.";
                }
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| DELETE TEACHER ACTIVITY
|--------------------------------------------------------------------------
*/
if (isset($_POST["delete_teacher_activity"])) {
    $postedToken = (string)($_POST["student_manage_csrf"] ?? "");
    $deleteId = (int)($_POST["activity_id"] ?? 0);
    if (!(bool)($_SESSION["glame_teacher_unlocked"] ?? false)) {
        $errorMessage = "Unlock the teacher dashboard before managing activities.";
    } elseif (!hash_equals((string)($_SESSION["student_manage_csrf"] ?? ""), $postedToken)) {
        $errorMessage = "Your session token expired. Refresh and try again.";
    } elseif ($deleteId <= 0 || !$activityBankReady) {
        $errorMessage = "The selected activity could not be found.";
    } else {
        $deleteStmt = mysqli_prepare($conn, "DELETE FROM teacher_activities WHERE id=? AND teacher_id=?");
        if ($deleteStmt) {
            mysqli_stmt_bind_param($deleteStmt, "ii", $deleteId, $teacherId);
            $deleted = mysqli_stmt_execute($deleteStmt) && mysqli_stmt_affected_rows($deleteStmt) > 0;
            mysqli_stmt_close($deleteStmt);
            if ($deleted) {
                $successMessage = "Activity deleted. Students can no longer open it.";
                $_SESSION["student_manage_csrf"] = bin2hex(random_bytes(32));
            } else $errorMessage = "Unable to delete this activity.";
        }
    }
}

/*
|--------------------------------------------------------------------------
| DASHBOARD STATISTICS
|--------------------------------------------------------------------------
*/

$totalStudents = 0;
$totalLessons  = 0;
$totalAttempts = 0;
$totalBadges   = 0;
$averageProgress = 0;


/*
|--------------------------------------------------------------------------
| TOTAL STUDENTS
|--------------------------------------------------------------------------
*/

if (tableExists($conn, "users") && $hasTeacherOwnership) {

    $result = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total
         FROM users
         WHERE LOWER(COALESCE(role, 'student')) = 'student'
           AND teacher_id = " . $teacherId
    );

    if ($result) {

        $row = mysqli_fetch_assoc($result);

        $totalStudents = (int)($row["total"] ?? 0);
    }
}


/*
|--------------------------------------------------------------------------
| TOTAL LESSONS
|--------------------------------------------------------------------------
*/

if (tableExists($conn, "lessons")) {

    $result = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM lessons"
        . ($lessonOwnerColumn !== null
            ? " WHERE (`" . $lessonOwnerColumn . "` = " . $teacherId . " OR `" . $lessonOwnerColumn . "` IS NULL)"
            : "")
    );

    if ($result) {

        $row = mysqli_fetch_assoc($result);

        $totalLessons = (int)($row["total"] ?? 0);
    }
}


/*
|--------------------------------------------------------------------------
| TOTAL ACTIVITY ATTEMPTS
|--------------------------------------------------------------------------
*/

if (tableExists($conn, "activity_progress") && tableExists($conn, "users") && $hasTeacherOwnership) {

    $activityCountColumns = getTableColumns($conn, "activity_progress");
    $activityStudentKey = hasColumn($activityCountColumns, "student_id") ? "student_id" : (hasColumn($activityCountColumns, "user_id") ? "user_id" : null);
    $result = $activityStudentKey !== null ? mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM activity_progress ap
         INNER JOIN users u ON u.id = ap.`" . $activityStudentKey . "`
         WHERE LOWER(COALESCE(u.role, 'student')) = 'student' AND u.teacher_id = " . $teacherId
    ) : false;

    if ($result) {

        $row = mysqli_fetch_assoc($result);

        $totalAttempts = (int)($row["total"] ?? 0);
    }
}


/*
|--------------------------------------------------------------------------
| TOTAL BADGES
|--------------------------------------------------------------------------
*/

if (tableExists($conn, "badges")) {

    $result = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total
         FROM badges"
    );

    if ($result) {

        $row = mysqli_fetch_assoc($result);

        $totalBadges = (int)($row["total"] ?? 0);
    }
}


/*
|--------------------------------------------------------------------------
| AVERAGE STUDENT PROGRESS
|--------------------------------------------------------------------------
*/

if (
    tableExists($conn, "student_progress") &&
    tableExists($conn, "users") &&
    $hasTeacherOwnership
) {

    $progressColumns = getTableColumns(
        $conn,
        "student_progress"
    );

    if (hasColumn($progressColumns, "overall_progress")) {

        $result = mysqli_query(
            $conn,
            "SELECT AVG(COALESCE(sp.overall_progress, 0)) AS avg_progress
             FROM student_progress sp
             INNER JOIN users u ON u.id = sp.user_id
             WHERE LOWER(COALESCE(u.role, 'student')) = 'student'
               AND u.teacher_id = " . $teacherId
        );

        if ($result) {

            $row = mysqli_fetch_assoc($result);

            $averageProgress = round(
                (float)($row["avg_progress"] ?? 0)
            );
        }
    }
}


/*
|--------------------------------------------------------------------------
| LOAD LESSONS
|--------------------------------------------------------------------------
*/

$lessons = [];

if (tableExists($conn, "lessons")) {

    $lessonColumns = getTableColumns(
        $conn,
        "lessons"
    );

    $selectFields = ["id"];
    if ($lessonOwnerColumn !== null) {
        $selectFields[] = "`" . $lessonOwnerColumn . "`";
    }

    $possibleLessonFields = [
        "title",
        "description",
        "content",
        "image",
        "category",
        "difficulty",
        "created_at"
    ];

    foreach ($possibleLessonFields as $field) {

        if (hasColumn($lessonColumns, $field)) {

            $selectFields[] = $field;
        }
    }

    $lessonSql = "SELECT "
        . implode(", ", $selectFields)
        . " FROM lessons";

    if ($lessonOwnerColumn !== null) {
        $lessonSql .= " WHERE (`" . $lessonOwnerColumn . "` = " . $teacherId
            . " OR `" . $lessonOwnerColumn . "` IS NULL)";
    }

    if (hasColumn($lessonColumns, "id")) {
        $lessonSql .= " ORDER BY id DESC";
    }

    $result = mysqli_query(
        $conn,
        $lessonSql
    );

    if ($result) {

        while ($row = mysqli_fetch_assoc($result)) {

            $lessons[] = $row;
        }
    }
}


/*
|--------------------------------------------------------------------------
| LOAD STUDENTS
|--------------------------------------------------------------------------
*/

$students = [];

if (tableExists($conn, "users") && $hasTeacherOwnership) {

    $studentSql = "
        SELECT
            u.id,
            u.name,
            u.email,
            u.role
    ";

    $studentUserColumns = getTableColumns($conn, "users");
    foreach (["phone", "birthdate", "gender", "profile_pic", "created_at"] as $optionalStudentField) {
        if (hasColumn($studentUserColumns, $optionalStudentField)) {
            $studentSql .= ", u.`" . $optionalStudentField . "`";
        }
    }

    // Normalize either supported address column to the `address` key used by the UI.
    $hasCompleteAddress = hasColumn($studentUserColumns, "complete_address");
    $hasAddress = hasColumn($studentUserColumns, "address");
    if ($hasCompleteAddress && $hasAddress) {
        $studentSql .= ", COALESCE(NULLIF(u.`complete_address`, ''), u.`address`) AS address";
    } elseif ($hasCompleteAddress) {
        $studentSql .= ", u.`complete_address` AS address";
    } elseif ($hasAddress) {
        $studentSql .= ", u.`address` AS address";
    }

    if (
        tableExists($conn, "student_progress")
    ) {

        $progressColumns = getTableColumns(
            $conn,
            "student_progress"
        );

        if (hasColumn($progressColumns, "overall_progress")) {

            $studentSql .= ",
                COALESCE(sp.overall_progress, 0)
                AS overall_progress";
        } else {

            $studentSql .= ",
                0 AS overall_progress";
        }

        if (hasColumn($progressColumns, "games_completed")) {

            $studentSql .= ",
                COALESCE(sp.games_completed, 0)
                AS games_completed";
        } else {

            $studentSql .= ",
                0 AS games_completed";
        }

        if (hasColumn($progressColumns, "total_points")) {

            $studentSql .= ",
                COALESCE(sp.total_points, 0)
                AS total_points";
        } else {

            $studentSql .= ",
                0 AS total_points";
        }

        $studentSql .= "
            FROM users u
            LEFT JOIN student_progress sp
                ON sp.user_id = u.id
            WHERE LOWER(COALESCE(u.role, 'student')) = 'student'
              AND u.teacher_id = " . (int)$_SESSION["user_id"] . "
            ORDER BY u.name ASC
        ";

    } else {

        $studentSql .= ",
            0 AS overall_progress,
            0 AS games_completed,
            0 AS total_points
            FROM users u
            WHERE LOWER(COALESCE(u.role, 'student')) = 'student'
              AND u.teacher_id = " . (int)$_SESSION["user_id"] . "
            ORDER BY u.name ASC
        ";
    }

    $result = mysqli_query(
        $conn,
        $studentSql
    );

    if ($result) {

        while ($row = mysqli_fetch_assoc($result)) {

            $students[] = $row;
        }
    }
}


/*
|--------------------------------------------------------------------------
| LOAD STUDENT FOR EDITING
|--------------------------------------------------------------------------
*/

$editStudent = null;
$editStudentId = (int)($_GET["edit_student"] ?? 0);

if ($editStudentId > 0 && tableExists($conn, "users") && $hasTeacherOwnership) {
    $userColumnsForEdit = getTableColumns($conn, "users");
    $editSelectFields = [];
    foreach (["id", "name", "email", "phone", "birthdate", "gender", "profile_pic", "role"] as $field) {
        if (hasColumn($userColumnsForEdit, $field)) {
            $editSelectFields[] = "`" . $field . "`";
        }
    }

    $editHasCompleteAddress = hasColumn($userColumnsForEdit, "complete_address");
    $editHasAddress = hasColumn($userColumnsForEdit, "address");
    if ($editHasCompleteAddress && $editHasAddress) {
        $editSelectFields[] = "COALESCE(NULLIF(`complete_address`, ''), `address`) AS `address`";
    } elseif ($editHasCompleteAddress) {
        $editSelectFields[] = "`complete_address` AS `address`";
    } elseif ($editHasAddress) {
        $editSelectFields[] = "`address`";
    }

    if (in_array("id", $userColumnsForEdit, true) && in_array("name", $userColumnsForEdit, true) && in_array("email", $userColumnsForEdit, true)) {
        $editSql = "SELECT " . implode(", ", $editSelectFields)
            . " FROM users WHERE id = ? AND teacher_id = " . (int)$_SESSION["user_id"] . " AND LOWER(COALESCE(role, 'student')) = 'student' LIMIT 1";
        $editStmt = mysqli_prepare($conn, $editSql);
        if ($editStmt) {
            mysqli_stmt_bind_param($editStmt, "i", $editStudentId);
            mysqli_stmt_execute($editStmt);
            $editResult = mysqli_stmt_get_result($editStmt);
            if ($editResult) {
                $editStudent = mysqli_fetch_assoc($editResult) ?: null;
            }
            mysqli_stmt_close($editStmt);
        }
    }

    if (!$editStudent && $errorMessage === "") {
        $errorMessage = "That student could not be found, or the account is not a student account.";
    }
}


/*
|--------------------------------------------------------------------------
| ACTIVITY SUMMARY
|--------------------------------------------------------------------------
*/

$gameAttempts = 0;
$investigationAttempts = 0;
$activityAttempts = 0;

if (tableExists($conn, "activity_progress")) {

    $activityColumns = getTableColumns(
        $conn,
        "activity_progress"
    );

    $activityStudentKey = hasColumn($activityColumns, "student_id") ? "student_id" : (hasColumn($activityColumns, "user_id") ? "user_id" : null);
    if (hasColumn($activityColumns, "activity_type") && $activityStudentKey !== null && $hasTeacherOwnership) {

        $result = mysqli_query(
            $conn,
            "SELECT LOWER(ap.activity_type) AS activity_type, COUNT(*) AS total
             FROM activity_progress ap
             INNER JOIN users u ON u.id = ap.`" . $activityStudentKey . "`
             WHERE LOWER(COALESCE(u.role, 'student')) = 'student'
               AND u.teacher_id = " . $teacherId . "
             GROUP BY LOWER(ap.activity_type)"
        );

        if ($result) {

            while ($row = mysqli_fetch_assoc($result)) {

                $type = strtolower(
                    trim($row["activity_type"] ?? "")
                );

                $count = (int)(
                    $row["total"] ?? 0
                );

                if ($type === "game") {

                    $gameAttempts += $count;

                } elseif (
                    $type === "investigation" ||
                    $type === "investigate"
                ) {

                    $investigationAttempts += $count;

                } else {

                    $activityAttempts += $count;
                }
            }
        }
    }
}


/*
|--------------------------------------------------------------------------
| RECENT STUDENT ACTIVITY
|--------------------------------------------------------------------------
*/

$recentActivities = [];

if (
    tableExists($conn, "activity_progress") &&
    tableExists($conn, "users") &&
    $hasTeacherOwnership
) {

    $activityColumns = getTableColumns(
        $conn,
        "activity_progress"
    );

    $recentActivityStudentKey = hasColumn($activityColumns, "user_id") ? "user_id" : (hasColumn($activityColumns, "student_id") ? "student_id" : null);
    if (
        $recentActivityStudentKey !== null &&
        hasColumn($activityColumns, "activity_name")
    ) {

        $select = "
            SELECT
                ap.`" . $recentActivityStudentKey . "` AS student_id,
                ap.activity_name,
                u.name AS student_name
        ";

        if (hasColumn($activityColumns, "activity_type")) {

            $select .= ",
                ap.activity_type";
        } else {

            $select .= ",
                '' AS activity_type";
        }

        if (hasColumn($activityColumns, "score")) {

            $select .= ",
                ap.score";
        } else {

            $select .= ",
                0 AS score";
        }

        if (hasColumn($activityColumns, "percentage")) {

            $select .= ",
                ap.percentage";
        } else {

            $select .= ",
                0 AS percentage";
        }

        if (hasColumn($activityColumns, "created_at")) {

            $select .= ",
                ap.created_at";
        } else {

            $select .= ",
                NULL AS created_at";
        }

        $select .= "
            FROM activity_progress ap
            INNER JOIN users u
                ON u.id = ap.`" . $recentActivityStudentKey . "`
            WHERE LOWER(COALESCE(u.role, 'student')) = 'student'
              AND u.teacher_id = " . $teacherId . "
            ORDER BY ap.id DESC
            LIMIT 10
        ";

        $result = mysqli_query(
            $conn,
            $select
        );

        if ($result) {

            while ($row = mysqli_fetch_assoc($result)) {

                $recentActivities[] = $row;
            }
        }
    }
}


/*
|--------------------------------------------------------------------------
| TEACHER ACTIVITIES PAGE RECORDS
|--------------------------------------------------------------------------
| Load completed activity attempts for this teacher's own students.
| Supports activity_progress.user_id or activity_progress.student_id.
*/
$activityRecords = [];
$activityRecordTotal = 0;
$activityUniqueStudents = 0;
$activityAveragePercent = 0;

if (tableExists($conn, "activity_progress") && tableExists($conn, "users") && $hasTeacherOwnership) {
    $activityPageColumns = getTableColumns($conn, "activity_progress");
    $activityPageStudentKey = hasColumn($activityPageColumns, "user_id") ? "user_id" : (hasColumn($activityPageColumns, "student_id") ? "student_id" : null);
    if ($activityPageStudentKey !== null && hasColumn($activityPageColumns, "activity_name")) {
        $selectParts = [
            "ap.`" . $activityPageStudentKey . "` AS student_id",
            "u.name AS student_name",
            "ap.activity_name"
        ];
        $selectParts[] = hasColumn($activityPageColumns, "activity_type") ? "ap.activity_type" : "'Activity' AS activity_type";
        $selectParts[] = hasColumn($activityPageColumns, "score") ? "ap.score" : "0 AS score";
        $selectParts[] = hasColumn($activityPageColumns, "total_questions") ? "ap.total_questions" : (hasColumn($activityPageColumns, "total") ? "ap.total AS total_questions" : "0 AS total_questions");
        $selectParts[] = hasColumn($activityPageColumns, "percentage") ? "ap.percentage" : "0 AS percentage";
        $dateColumn = hasColumn($activityPageColumns, "completed_at") ? "completed_at" : (hasColumn($activityPageColumns, "created_at") ? "created_at" : null);
        $selectParts[] = $dateColumn ? "ap.`" . $dateColumn . "` AS activity_date" : "NULL AS activity_date";
        $orderColumn = hasColumn($activityPageColumns, "id") ? "ap.id DESC" : ($dateColumn ? "ap.`" . $dateColumn . "` DESC" : "ap.activity_name ASC");
        $activityPageFilter = hasColumn($activityPageColumns, "activity_type") ? " AND LEFT(LOWER(ap.activity_type), 9) = 'activity_'" : "";
        $activityPageSql = "SELECT " . implode(", ", $selectParts) . " FROM activity_progress ap INNER JOIN users u ON u.id = ap.`" . $activityPageStudentKey . "` WHERE LOWER(COALESCE(u.role, 'student')) = 'student' AND u.teacher_id = " . (int)$teacherId . $activityPageFilter . " ORDER BY " . $orderColumn . " LIMIT 200";
        $activityPageResult = mysqli_query($conn, $activityPageSql);
        if ($activityPageResult) {
            while ($activityRow = mysqli_fetch_assoc($activityPageResult)) $activityRecords[] = $activityRow;
        }
        // Aggregate statistics are calculated across all matching attempts, not just the displayed 200 rows.
        $activityRecordTotal = count($activityRecords);
        $activityUniqueStudents = count(array_unique(array_map(static function($row) { return (int)$row["student_id"]; }, $activityRecords)));
        if ($activityRecordTotal > 0) $activityAveragePercent = round(array_sum(array_map(static function($row) { return (float)$row["percentage"]; }, $activityRecords)) / $activityRecordTotal);
        $aggregatePercentExpr = hasColumn($activityPageColumns, "percentage") ? "AVG(ap.percentage)" : "0";
        $aggregateSql = "SELECT COUNT(*) AS attempt_count, COUNT(DISTINCT ap.`" . $activityPageStudentKey . "`) AS student_count, " . $aggregatePercentExpr . " AS avg_percent FROM activity_progress ap INNER JOIN users u ON u.id = ap.`" . $activityPageStudentKey . "` WHERE LOWER(COALESCE(u.role, 'student')) = 'student' AND u.teacher_id = " . (int)$teacherId . $activityPageFilter;
        $aggregateResult = mysqli_query($conn, $aggregateSql);
        if ($aggregateResult && ($aggregateRow = mysqli_fetch_assoc($aggregateResult)) ) {
            $activityRecordTotal = (int)($aggregateRow["attempt_count"] ?? 0);
            $activityUniqueStudents = (int)($aggregateRow["student_count"] ?? 0);
            $activityAveragePercent = round((float)($aggregateRow["avg_percent"] ?? 0));
        }
    }
}


/*
|--------------------------------------------------------------------------
| ACTIVITY-LEVEL AND STUDENT-LEVEL PERFORMANCE INSIGHTS
|--------------------------------------------------------------------------
*/
$activityPerformance = [];
$studentActivitySummary = [];
$studentsNeedingSupport = 0;
$studentsNotStarted = 0;

if (tableExists($conn, "activity_progress") && tableExists($conn, "users") && $hasTeacherOwnership) {
    $performanceColumns = getTableColumns($conn, "activity_progress");
    $performanceStudentKey = hasColumn($performanceColumns, "user_id") ? "user_id" : (hasColumn($performanceColumns, "student_id") ? "student_id" : null);
    if ($performanceStudentKey !== null && hasColumn($performanceColumns, "activity_name")) {
        $performancePercentExpr = hasColumn($performanceColumns, "percentage") ? "AVG(ap.percentage)" : "0";
        $performanceDateColumn = hasColumn($performanceColumns, "completed_at") ? "completed_at" : (hasColumn($performanceColumns, "created_at") ? "created_at" : null);
        $performanceLatestExpr = $performanceDateColumn ? "MAX(ap.`" . $performanceDateColumn . "`)" : "NULL";

        $activitySummarySql = "SELECT ap.activity_name, COUNT(*) AS attempts, COUNT(DISTINCT ap.`" . $performanceStudentKey . "`) AS students, " . $performancePercentExpr . " AS average_percent, " . $performanceLatestExpr . " AS latest_attempt FROM activity_progress ap INNER JOIN users u ON u.id = ap.`" . $performanceStudentKey . "` WHERE LOWER(COALESCE(u.role,'student'))='student' AND u.teacher_id=" . (int)$teacherId . " AND LEFT(LOWER(ap.activity_type), 9) = 'activity_' GROUP BY ap.activity_name ORDER BY attempts DESC, ap.activity_name ASC";
        $activitySummaryResult = mysqli_query($conn, $activitySummarySql);
        if ($activitySummaryResult) {
            while ($summaryRow = mysqli_fetch_assoc($activitySummaryResult)) $activityPerformance[] = $summaryRow;
        }

        $studentEmailSelect = hasColumn($userColumnsForIsolation, "email") ? "u.email AS student_email" : "'' AS student_email";
        $studentAggregateDate = $performanceDateColumn ? "MAX(`" . $performanceDateColumn . "`)" : "NULL";
        $studentAggregateSql = "SELECT `" . $performanceStudentKey . "` AS student_id, COUNT(*) AS attempts, " . (hasColumn($performanceColumns, "percentage") ? "AVG(percentage)" : "0") . " AS average_percent, " . $studentAggregateDate . " AS latest_activity FROM activity_progress WHERE LEFT(LOWER(activity_type), 9) = 'activity_' GROUP BY `" . $performanceStudentKey . "`";
        $studentSummarySql = "SELECT u.id AS student_id, u.name AS student_name, " . $studentEmailSelect . ", COALESCE(p.attempts,0) AS attempts, COALESCE(p.average_percent,0) AS average_percent, p.latest_activity FROM users u LEFT JOIN (" . $studentAggregateSql . ") p ON p.student_id=u.id WHERE LOWER(COALESCE(u.role,'student'))='student' AND u.teacher_id=" . (int)$teacherId . " ORDER BY CASE WHEN COALESCE(p.attempts,0)=0 THEN 0 WHEN COALESCE(p.average_percent,0)<60 THEN 1 WHEN COALESCE(p.average_percent,0)<80 THEN 2 ELSE 3 END, average_percent ASC, u.name ASC";
        $studentSummaryResult = mysqli_query($conn, $studentSummarySql);
        if ($studentSummaryResult) {
            while ($studentRow = mysqli_fetch_assoc($studentSummaryResult)) {
                $studentRow["attempts"] = (int)($studentRow["attempts"] ?? 0);
                $studentRow["average_percent"] = (float)($studentRow["average_percent"] ?? 0);
                if ($studentRow["attempts"] === 0) $studentsNotStarted++;
                elseif ($studentRow["average_percent"] < 60) $studentsNeedingSupport++;
                $studentActivitySummary[] = $studentRow;
            }
        }
    }
}

/* Load this teacher's own activity definitions for the management list. */
$teacherManagedActivities = [];
if ($activityBankReady) {
    $managedStmt = mysqli_prepare($conn, "SELECT id,title,category,difficulty,time_limit_minutes,is_published,is_enabled,updated_at FROM teacher_activities WHERE teacher_id=? ORDER BY updated_at DESC,id DESC");
    if ($managedStmt) {
        mysqli_stmt_bind_param($managedStmt, "i", $teacherId);
        mysqli_stmt_execute($managedStmt);
        $managedResult = mysqli_stmt_get_result($managedStmt);
        while ($managedResult && ($managedRow = mysqli_fetch_assoc($managedResult))) $teacherManagedActivities[] = $managedRow;
        mysqli_stmt_close($managedStmt);
    }
}


/*
|--------------------------------------------------------------------------
| BADGE AWARDS
|--------------------------------------------------------------------------
*/

$badgeAwards = [];

if (
    tableExists($conn, "student_badges") &&
    tableExists($conn, "badges") &&
    tableExists($conn, "users") &&
    $hasTeacherOwnership
) {

    $result = mysqli_query(
        $conn,
        "SELECT
            sb.student_id,
            u.name AS student_name,
            b.name AS badge_name
         FROM student_badges sb
         INNER JOIN users u
            ON u.id = sb.student_id
         INNER JOIN badges b
            ON b.id = sb.badge_id
         WHERE LOWER(COALESCE(u.role, 'student')) = 'student'
           AND u.teacher_id = " . $teacherId . "
         ORDER BY sb.student_id DESC
         LIMIT 12"
    );

    if ($result) {

        while ($row = mysqli_fetch_assoc($result)) {

            $badgeAwards[] = $row;
        }
    }
}


/*
|--------------------------------------------------------------------------
| EDIT LESSON
|--------------------------------------------------------------------------
*/

$editLesson = null;

if (
    isset($_GET["edit"]) &&
    (int)$_GET["edit"] > 0 &&
    tableExists($conn, "lessons") &&
    $lessonOwnerColumn !== null
) {

    $editId = (int)$_GET["edit"];

    $lessonColumns = getTableColumns(
        $conn,
        "lessons"
    );

    $selectFields = ["id"];

    foreach (
        [
            "title",
            "description",
            "content",
            "image",
            "category",
            "difficulty"
        ] as $field
    ) {

        if (hasColumn($lessonColumns, $field)) {

            $selectFields[] = $field;
        }
    }

    $stmt = mysqli_prepare(
        $conn,
        "SELECT "
        . implode(", ", $selectFields)
        . " FROM lessons WHERE id = ? AND `" . $lessonOwnerColumn . "` = ? LIMIT 1"
    );

    if ($stmt) {

        mysqli_stmt_bind_param(
            $stmt,
            "ii",
            $editId,
            $teacherId
        );

        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        if ($result) {

            $editLesson = mysqli_fetch_assoc($result);
        }

        mysqli_stmt_close($stmt);
    }
}


/*
|--------------------------------------------------------------------------
| LOCKED DASHBOARD
|--------------------------------------------------------------------------
*/

$isUnlocked = (bool)(
    $_SESSION["glame_teacher_unlocked"] ?? false
);


/*
|--------------------------------------------------------------------------
| PAGE TITLE
|--------------------------------------------------------------------------
*/

$pageTitle = "GLAME Teacher Dashboard";

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="theme-color"
        content="#173B63"
    >

    <title>
        <?= h($pageTitle) ?>
    </title>


    <style>

        /*
        |--------------------------------------------------------------------------
        | ROOT
        |--------------------------------------------------------------------------
        */

                :root {
            /* GLAME palette matched to the login page */
            --navy: #173B63;
            --navy-dark: #102B49;
            --blue: #0878D1;
            --blue-light: #DCE8F2;
            --teal: #43B5A0;
            --teal-light: #E5F6F2;
            --green: #16856F;
            --green-light: #E8F7F2;
            --orange: #C77B25;
            --orange-light: #FFF4E5;
            --red: #C94747;
            --red-light: #FDECEC;
            --purple: #526F9C;
            --purple-light: #EAF0F8;
            --background: #F2F6FA;
            --surface: #FFFFFF;
            --text: #19324D;
            --muted: #647B91;
            --border: #D7E3EE;
            --shadow: 0 8px 25px rgba(16, 43, 73, 0.08);
            --shadow-small: 0 3px 12px rgba(16, 43, 73, 0.06);
            --radius: 16px;
            --sidebar-width: 255px;
        }


        /*
        |--------------------------------------------------------------------------
        | RESET
        |--------------------------------------------------------------------------
        */

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            scroll-behavior: smooth;
        }

        body {

            font-family:
                Inter,
                -apple-system,
                BlinkMacSystemFont,
                "Segoe UI",
                Roboto,
                Arial,
                sans-serif;

            background: var(--background);

            color: var(--text);

            min-height: 100vh;
        }

        button,
        input,
        textarea,
        select {
            font: inherit;
        }

        button {
            cursor: pointer;
        }

        a {
            color: inherit;
            text-decoration: none;
        }


        /*
        |--------------------------------------------------------------------------
        | SIDEBAR
        |--------------------------------------------------------------------------
        */

        .sidebar {

            position: fixed;

            left: 0;
            top: 0;

            width: var(--sidebar-width);
            height: 100vh;

            background: var(--navy);

            color: white;

            display: flex;
            flex-direction: column;

            z-index: 1000;
        }


        .brand {

            padding: 25px 22px;

            border-bottom:
                1px solid
                rgba(255,255,255,0.10);
        }


        .brand-row {

            display: flex;

            align-items: center;

            gap: 12px;
        }


        .brand-icon {

            width: 44px;
            height: 44px;

            display: flex;
            align-items: center;
            justify-content: center;

            border-radius: 12px;

            background: rgba(255,255,255,0.10);

            font-size: 22px;
        }


        .brand-title {

            font-size: 20px;

            font-weight: 800;

            letter-spacing: 0.5px;
        }


        .brand-subtitle {

            margin-top: 5px;

            font-size: 11px;

            line-height: 1.4;

            color:
                rgba(255,255,255,0.65);
        }


        .sidebar-section {

            padding: 20px 14px 7px;

            font-size: 10px;

            font-weight: 800;

            letter-spacing: 1px;

            color:
                rgba(255,255,255,0.42);

            text-transform: uppercase;
        }


        .nav {

            padding: 0 12px;

            overflow-y: auto;
        }


        .nav-link {

            display: flex;

            align-items: center;

            gap: 12px;

            padding: 12px 13px;

            margin-bottom: 4px;

            border-radius: 11px;

            color:
                rgba(255,255,255,0.75);

            font-size: 14px;

            font-weight: 600;

            transition:
                background 0.2s ease,
                color 0.2s ease;
        }


        .nav-link:hover {

            background:
                rgba(255,255,255,0.08);

            color: white;
        }


        .nav-link.active {

            background: white;

            color: var(--navy);
        }


        .nav-icon {

            width: 22px;

            text-align: center;

            font-size: 17px;
        }


        .sidebar-footer {

            margin-top: auto;

            padding: 16px;

            border-top:
                1px solid
                rgba(255,255,255,0.10);
        }


        .teacher-mini {

            display: flex;

            align-items: center;

            gap: 10px;

            padding: 10px;

            border-radius: 12px;

            background:
                rgba(255,255,255,0.06);
        }


        .teacher-avatar {

            width: 38px;
            height: 38px;

            border-radius: 50%;

            background: white;

            color: var(--navy);

            display: flex;
            align-items: center;
            justify-content: center;

            font-weight: 800;
        }


        .teacher-mini-info {

            min-width: 0;
        }


        .teacher-mini-name {

            font-size: 13px;

            font-weight: 700;

            white-space: nowrap;

            overflow: hidden;

            text-overflow: ellipsis;
        }


        .teacher-mini-role {

            font-size: 11px;

            color:
                rgba(255,255,255,0.55);
        }


        /*
        |--------------------------------------------------------------------------
        | MAIN
        |--------------------------------------------------------------------------
        */

        .main {

            margin-left: var(--sidebar-width);

            min-height: 100vh;
        }


        /*
        |--------------------------------------------------------------------------
        | TOPBAR
        |--------------------------------------------------------------------------
        */

        .topbar {

            position: sticky;

            top: 0;

            z-index: 900;

            height: 72px;

            background:
                rgba(255,255,255,0.95);

            backdrop-filter:
                blur(10px);

            border-bottom:
                1px solid var(--border);

            display: flex;

            align-items: center;

            justify-content: space-between;

            padding:
                0 30px;
        }


        .topbar-left {

            display: flex;

            align-items: center;

            gap: 12px;
        }


        .mobile-menu {

            display: none;

            border: 0;

            background: var(--blue-light);

            color: var(--blue);

            width: 40px;
            height: 40px;

            border-radius: 10px;

            font-size: 19px;
        }


        .top-title {

            font-size: 17px;

            font-weight: 800;

            color: var(--navy);
        }


        .top-subtitle {

            font-size: 12px;

            color: var(--muted);

            margin-top: 2px;
        }


        .topbar-right {

            display: flex;

            align-items: center;

            gap: 12px;
        }


        .teacher-top {

            display: flex;

            align-items: center;

            gap: 10px;
        }


        .top-avatar {

            width: 38px;
            height: 38px;

            border-radius: 50%;

            display: flex;
            align-items: center;
            justify-content: center;

            background: var(--blue-light);

            color: var(--blue);

            font-weight: 800;
        }


        .top-name {

            font-size: 13px;

            font-weight: 700;
        }


        .top-role {

            font-size: 11px;

            color: var(--muted);
        }


        /*
        |--------------------------------------------------------------------------
        | CONTENT
        |--------------------------------------------------------------------------
        */

        .content {

            padding: 30px;

            max-width: 1600px;

            margin: 0 auto;
        }


        /*
        |--------------------------------------------------------------------------
        | FLASH MESSAGES
        |--------------------------------------------------------------------------
        */

        .alert {

            padding: 14px 16px;

            border-radius: 12px;

            margin-bottom: 20px;

            font-size: 14px;

            font-weight: 600;

            border: 1px solid;
        }


        .alert-success {

            background: var(--green-light);

            color: var(--green);

            border-color:
                #BBF7D0;
        }


        .alert-error {

            background: var(--red-light);

            color: var(--red);

            border-color:
                #FECACA;
        }


        /*
        |--------------------------------------------------------------------------
        | PAGE HEADER
        |--------------------------------------------------------------------------
        */

        .page-header {

            display: flex;

            align-items: flex-start;

            justify-content: space-between;

            gap: 20px;

            margin-bottom: 25px;
        }


        .page-header h1 {

            font-size: 27px;

            color: var(--navy);

            margin-bottom: 7px;
        }


        .page-header p {

            font-size: 14px;

            color: var(--muted);

            max-width: 700px;

            line-height: 1.6;
        }


        .header-actions {

            display: flex;

            gap: 10px;

            flex-wrap: wrap;
        }


        /*
        |--------------------------------------------------------------------------
        | BUTTONS
        |--------------------------------------------------------------------------
        */

        .btn {

            border: 0;

            border-radius: 10px;

            padding: 10px 15px;

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 8px;

            font-size: 13px;

            font-weight: 700;

            transition:
                transform 0.15s ease,
                box-shadow 0.15s ease,
                background 0.15s ease;
        }


        .btn:hover {

            transform: translateY(-1px);
        }


        .btn-primary {

            background: var(--blue);

            color: white;

            box-shadow:
                0 5px 12px
                rgba(37,99,235,0.16);
        }


        .btn-primary:hover {

            background: #1D4ED8;
        }


        .btn-secondary {

            background: #E2E8F0;

            color: var(--text);
        }


        .btn-success {

            background: var(--green);

            color: white;
        }


        .btn-warning {

            background: var(--orange);

            color: white;
        }


        .btn-danger {

            background: var(--red);

            color: white;
        }


        .btn-light {

            background: #F8FAFC;

            color: var(--text);

            border: 1px solid var(--border);
        }


        /*
        |--------------------------------------------------------------------------
        | STAT CARDS
        |--------------------------------------------------------------------------
        */

        .stats-grid {

            display: grid;

            grid-template-columns:
                repeat(5, minmax(0, 1fr));

            gap: 15px;

            margin-bottom: 24px;
        }


        .stat-card {

            background: var(--surface);

            border:
                1px solid var(--border);

            border-radius: var(--radius);

            padding: 18px;

            box-shadow: var(--shadow-small);
        }


        .stat-top {

            display: flex;

            align-items: center;

            justify-content: space-between;

            margin-bottom: 14px;
        }


        .stat-icon {

            width: 42px;
            height: 42px;

            display: flex;

            align-items: center;
            justify-content: center;

            border-radius: 11px;

            font-size: 19px;
        }


        .stat-blue {
            background: var(--blue-light);
            color: var(--blue);
        }


        .stat-green {
            background: var(--green-light);
            color: var(--green);
        }


        .stat-orange {
            background: var(--orange-light);
            color: var(--orange);
        }


        .stat-purple {
            background: var(--purple-light);
            color: var(--purple);
        }


        .stat-teal {
            background: var(--teal-light);
            color: var(--teal);
        }


        .stat-label {

            font-size: 12px;

            color: var(--muted);

            font-weight: 600;
        }


        .stat-value {

            font-size: 27px;

            font-weight: 800;

            color: var(--navy);

            line-height: 1;
        }


        /*
        |--------------------------------------------------------------------------
        | CARDS
        |--------------------------------------------------------------------------
        */

        .card {

            background: var(--surface);

            border:
                1px solid var(--border);

            border-radius: var(--radius);

            box-shadow: var(--shadow-small);

            overflow: hidden;
        }


        .card-header {

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 15px;

            padding: 18px 20px;

            border-bottom:
                1px solid var(--border);
        }


        .card-title {

            font-size: 16px;

            font-weight: 800;

            color: var(--navy);
        }


        .card-subtitle {

            font-size: 12px;

            color: var(--muted);

            margin-top: 3px;
        }


        .card-body {

            padding: 20px;
        }


        /*
        |--------------------------------------------------------------------------
        | GRID
        |--------------------------------------------------------------------------
        */

        .two-column {

            display: grid;

            grid-template-columns:
                1.4fr 1fr;

            gap: 20px;

            margin-bottom: 20px;
        }


        .three-column {

            display: grid;

            grid-template-columns:
                repeat(3, minmax(0, 1fr));

            gap: 18px;
        }


        /*
        |--------------------------------------------------------------------------
        | QUICK ACTIONS
        |--------------------------------------------------------------------------
        */

        .quick-grid {

            display: grid;

            grid-template-columns:
                repeat(4, 1fr);

            gap: 12px;
        }


        .quick-action {

            display: flex;

            align-items: center;

            gap: 12px;

            padding: 14px;

            border:
                1px solid var(--border);

            border-radius: 12px;

            transition:
                border-color 0.2s ease,
                transform 0.2s ease;

            background: #fff;
        }


        .quick-action:hover {

            border-color:
                #CBD5E1;

            transform: translateY(-2px);
        }


        .quick-icon {

            width: 40px;
            height: 40px;

            border-radius: 10px;

            display: flex;

            align-items: center;
            justify-content: center;

            font-size: 18px;
        }


        .quick-title {

            font-size: 13px;

            font-weight: 800;

            margin-bottom: 3px;
        }


        .quick-text {

            font-size: 11px;

            color: var(--muted);
        }


        /*
        |--------------------------------------------------------------------------
        | TABLE
        |--------------------------------------------------------------------------
        */

        .table-wrap {

            overflow-x: auto;
        }


        table {

            width: 100%;

            border-collapse: collapse;

            min-width: 650px;
        }


        th {

            text-align: left;

            padding: 12px 14px;

            background: #F8FAFC;

            color: var(--muted);

            font-size: 11px;

            font-weight: 800;

            text-transform: uppercase;

            letter-spacing: 0.4px;

            border-bottom:
                1px solid var(--border);
        }


        td {

            padding: 13px 14px;

            border-bottom:
                1px solid #F1F5F9;

            font-size: 13px;

            vertical-align: middle;
        }


        tr:last-child td {

            border-bottom: 0;
        }


        .student-cell {

            display: flex;

            align-items: center;

            gap: 10px;
        }


        .student-avatar {

            width: 34px;
            height: 34px;

            border-radius: 50%;

            background: var(--blue-light);

            color: var(--blue);

            display: flex;

            align-items: center;
            justify-content: center;

            font-size: 12px;

            font-weight: 800;

            flex-shrink: 0;
        }


        .student-name {

            font-weight: 700;

            color: var(--text);
        }


        .student-email {

            font-size: 11px;

            color: var(--muted);

            margin-top: 2px;
        }


        /*
        |--------------------------------------------------------------------------
        | BADGES
        |--------------------------------------------------------------------------
        */

        .badge {

            display: inline-flex;

            align-items: center;

            padding: 5px 9px;

            border-radius: 999px;

            font-size: 10px;

            font-weight: 800;
        }


        .badge-blue {

            color: var(--blue);

            background: var(--blue-light);
        }


        .badge-green {

            color: var(--green);

            background: var(--green-light);
        }


        .badge-orange {

            color: var(--orange);

            background: var(--orange-light);
        }


        .badge-purple {

            color: var(--purple);

            background: var(--purple-light);
        }


        .badge-gray {

            color: var(--muted);

            background: #F1F5F9;
        }


        /*
        |--------------------------------------------------------------------------
        | PROGRESS
        |--------------------------------------------------------------------------
        */

        .progress-row {

            margin-bottom: 14px;
        }


        .progress-label {

            display: flex;

            align-items: center;

            justify-content: space-between;

            margin-bottom: 6px;

            font-size: 12px;

            font-weight: 700;
        }


        .progress-label span:last-child {

            color: var(--blue);
        }


        .progress {

            height: 8px;

            background: #E2E8F0;

            border-radius: 999px;

            overflow: hidden;
        }


        .progress-bar {

            height: 100%;

            background: var(--blue);

            border-radius: 999px;

            transition: width 0.3s ease;
        }


        /*
        |--------------------------------------------------------------------------
        | LESSON GRID
        |--------------------------------------------------------------------------
        */

        .lesson-grid {

            display: grid;

            grid-template-columns:
                repeat(3, minmax(0, 1fr));

            gap: 16px;
        }


        .lesson-card {

            border:
                1px solid var(--border);

            border-radius: 14px;

            overflow: hidden;

            background: white;

            transition:
                transform 0.2s ease,
                box-shadow 0.2s ease;
        }


        .lesson-card:hover {

            transform: translateY(-3px);

            box-shadow: var(--shadow);
        }


        .lesson-cover {

            height: 125px;

            background:
                linear-gradient(
                    135deg,
                    #EFF6FF,
                    #F8FAFC
                );

            display: flex;

            align-items: center;
            justify-content: center;

            font-size: 35px;

            color: var(--blue);
        }


        .lesson-content {

            padding: 16px;
        }


        .lesson-title {

            font-size: 15px;

            font-weight: 800;

            color: var(--navy);

            margin-bottom: 7px;
        }


        .lesson-description {

            font-size: 12px;

            line-height: 1.5;

            color: var(--muted);

            min-height: 36px;

            margin-bottom: 12px;
        }


        .lesson-meta {

            display: flex;

            gap: 6px;

            flex-wrap: wrap;

            margin-bottom: 13px;
        }


        .lesson-actions {

            display: flex;

            gap: 7px;

            flex-wrap: wrap;
        }


        .small-btn {

            padding: 7px 10px;

            border-radius: 8px;

            border: 0;

            font-size: 11px;

            font-weight: 700;
        }


        /*
        |--------------------------------------------------------------------------
        | FORMS
        |--------------------------------------------------------------------------
        */

        .form-grid {

            display: grid;

            grid-template-columns:
                repeat(2, minmax(0, 1fr));

            gap: 15px;
        }


        .form-group {

            margin-bottom: 15px;
        }


        .form-group.full {

            grid-column: 1 / -1;
        }


        .form-label {

            display: block;

            font-size: 12px;

            font-weight: 800;

            color: var(--text);

            margin-bottom: 7px;
        }


        .form-control {

            width: 100%;

            border:
                1px solid var(--border);

            border-radius: 10px;

            background: white;

            color: var(--text);

            padding: 11px 12px;

            outline: none;

            transition:
                border-color 0.2s ease,
                box-shadow 0.2s ease;
        }


        .form-control:focus {

            border-color: var(--blue);

            box-shadow:
                0 0 0 3px
                rgba(37,99,235,0.10);
        }


        textarea.form-control {

            min-height: 130px;

            resize: vertical;

            line-height: 1.5;
        }


        .form-help {

            margin-top: 5px;

            font-size: 11px;

            color: var(--muted);
        }


        /*
        |--------------------------------------------------------------------------
        | EMPTY STATE
        |--------------------------------------------------------------------------
        */

        .empty {

            padding: 40px 20px;

            text-align: center;

            color: var(--muted);
        }


        .empty-icon {

            font-size: 35px;

            margin-bottom: 10px;
        }


        .empty-title {

            font-size: 15px;

            font-weight: 800;

            color: var(--text);

            margin-bottom: 5px;
        }


        .empty-text {

            font-size: 12px;

            line-height: 1.5;
        }


        /*
        |--------------------------------------------------------------------------
        | LOCK SCREEN
        |--------------------------------------------------------------------------
        */

        .lock-screen {

            min-height:
                calc(100vh - 72px);

            display: flex;

            align-items: center;

            justify-content: center;

            padding: 30px;
        }


        .lock-card {

            width: 100%;

            max-width: 440px;

            background: white;

            border:
                1px solid var(--border);

            border-radius: 20px;

            box-shadow: var(--shadow);

            padding: 35px;

            text-align: center;
        }


        .lock-icon {

            width: 70px;
            height: 70px;

            margin: 0 auto 18px;

            border-radius: 18px;

            background: var(--blue-light);

            color: var(--blue);

            display: flex;

            align-items: center;
            justify-content: center;

            font-size: 30px;
        }


        .lock-card h2 {

            font-size: 22px;

            color: var(--navy);

            margin-bottom: 8px;
        }


        .lock-card p {

            font-size: 13px;

            color: var(--muted);

            line-height: 1.6;

            margin-bottom: 20px;
        }


        /*
        |--------------------------------------------------------------------------
        | INFO PANEL
        |--------------------------------------------------------------------------
        */

        .info-panel {

            padding: 16px;

            border-radius: 12px;

            background: var(--blue-light);

            border:
                1px solid #DBEAFE;

            color: #1E40AF;

            font-size: 13px;

            line-height: 1.6;
        }


        .info-panel strong {

            display: block;

            margin-bottom: 4px;
        }


        /*
        |--------------------------------------------------------------------------
        | SETTINGS
        |--------------------------------------------------------------------------
        */

        .setting-row {

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 20px;

            padding: 17px 0;

            border-bottom:
                1px solid #F1F5F9;
        }


        .setting-row:last-child {

            border-bottom: 0;
        }


        .setting-title {

            font-size: 14px;

            font-weight: 800;

            margin-bottom: 3px;
        }


        .setting-description {

            font-size: 11px;

            color: var(--muted);

            line-height: 1.5;
        }


        /*
        |--------------------------------------------------------------------------
        | SHARE CODE
        |--------------------------------------------------------------------------
        */

        .share-box {

            background: #F8FAFC;

            border:
                1px dashed #CBD5E1;

            border-radius: 14px;

            padding: 20px;

            text-align: center;
        }


        .share-code {

            font-size: 25px;

            letter-spacing: 3px;

            font-weight: 900;

            color: var(--navy);

            margin: 12px 0;
        }


        /*
        |--------------------------------------------------------------------------
        | MOBILE BOTTOM NAV
        |--------------------------------------------------------------------------
        */

        .mobile-bottom-nav {

            display: none;

            position: fixed;

            left: 0;
            right: 0;
            bottom: 0;

            height: 68px;

            background: white;

            border-top:
                1px solid var(--border);

            z-index: 1200;

            box-shadow:
                0 -5px 18px
                rgba(15,23,42,0.06);
        }


        .mobile-bottom-inner {

            display: grid;

            grid-template-columns:
                repeat(5, 1fr);

            height: 100%;
        }


        .mobile-nav-link {

            display: flex;

            flex-direction: column;

            align-items: center;

            justify-content: center;

            gap: 4px;

            color: var(--muted);

            font-size: 9px;

            font-weight: 700;
        }


        .mobile-nav-link span:first-child {

            font-size: 18px;
        }


        .mobile-nav-link.active {

            color: var(--blue);
        }


        /*
        |--------------------------------------------------------------------------
        | OVERLAY
        |--------------------------------------------------------------------------
        */

        .sidebar-overlay {

            display: none;

            position: fixed;

            inset: 0;

            background:
                rgba(15,23,42,0.45);

            z-index: 999;
        }


        /*
        |--------------------------------------------------------------------------
        | RESPONSIVE
        |--------------------------------------------------------------------------
        */

        .student-create-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 8px;
        }

        .student-create-card .form-control {
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }

        .student-create-card textarea.form-control {
            resize: vertical;
            min-height: 86px;
        }

        @media (max-width: 1200px) {

            .stats-grid {

                grid-template-columns:
                    repeat(3, minmax(0, 1fr));
            }

            .lesson-grid {

                grid-template-columns:
                    repeat(2, minmax(0, 1fr));
            }

            .quick-grid {

                grid-template-columns:
                    repeat(2, 1fr);
            }
        }


        @media (max-width: 900px) {

            .sidebar {

                transform:
                    translateX(-100%);

                transition:
                    transform 0.25s ease;
            }

            .sidebar.open {

                transform:
                    translateX(0);
            }

            .sidebar-overlay.open {

                display: block;
            }

            .main {

                margin-left: 0;
            }

            .mobile-menu {

                display: inline-flex;

                align-items: center;

                justify-content: center;
            }

            .two-column {

                grid-template-columns: 1fr;
            }

            .three-column {

                grid-template-columns: 1fr 1fr;
            }

            .mobile-bottom-nav {

                display: block;
            }

            .content {

                padding-bottom: 95px;
            }
        }


        @media (max-width: 650px) {

            .topbar {

                padding:
                    0 15px;

                height: 64px;
            }

            .top-title {

                font-size: 15px;
            }

            .top-subtitle {

                display: none;
            }

            .top-name,
            .top-role {

                display: none;
            }

            .content {

                padding:
                    20px 15px 95px;
            }

            .page-header {

                flex-direction: column;
            }

            .page-header h1 {

                font-size: 23px;
            }

            .header-actions {

                width: 100%;
            }

            .header-actions .btn {

                flex: 1;
            }

            .stats-grid {

                grid-template-columns:
                    repeat(2, 1fr);

                gap: 10px;
            }

            .stat-card {

                padding: 14px;
            }

            .stat-value {

                font-size: 23px;
            }

            .stat-icon {

                width: 37px;
                height: 37px;

                font-size: 17px;
            }

            .three-column {

                grid-template-columns: 1fr;
            }

            .quick-grid {

                grid-template-columns: 1fr;
            }

            .lesson-grid {

                grid-template-columns: 1fr;
            }

            .form-grid {

                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
            }

            .student-create-actions {
                flex-direction: column;
            }

            .student-create-actions .btn {
                width: 100%;
                justify-content: center;
            }

            .student-table-wrap {
                overflow-x: visible;
                padding: 0 12px 12px;
            }

            .student-list-table {
                min-width: 0;
                width: 100%;
                border-collapse: separate;
                border-spacing: 0 10px;
            }

            .student-list-table thead {
                display: none;
            }

            .student-list-table tbody,
            .student-list-table tbody tr,
            .student-list-table tbody td {
                display: block;
                width: 100%;
            }

            .student-list-table tbody tr {
                background: #fff;
                border: 1px solid #E2E8F0;
                border-radius: 12px;
                overflow: hidden;
                box-shadow: 0 3px 10px rgba(15, 23, 42, 0.04);
            }

            .student-list-table tbody td {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                gap: 12px;
                padding: 11px 12px;
                border-bottom: 1px solid #F1F5F9;
                text-align: right;
                overflow-wrap: anywhere;
            }

            .student-list-table tbody td:last-child {
                border-bottom: 0;
            }

            .student-list-table tbody td::before {
                content: attr(data-label);
                flex: 0 0 82px;
                text-align: left;
                color: #64748B;
                font-size: 10px;
                font-weight: 800;
                text-transform: uppercase;
                letter-spacing: .03em;
            }

            .student-list-table tbody td:first-child {
                text-align: left;
            }

            .student-list-table tbody td:first-child .student-cell {
                min-width: 0;
                flex: 1;
            }

            .student-list-table tbody td:first-child::before {
                padding-top: 3px;
            }

            .student-list-table .progress-label {
                font-size: 11px;
            }

            .student-list-table td[style*="min-width"] {
                min-width: 0 !important;
            }

            .student-list-table .small-btn {
                display: inline-block !important;
                margin-left: auto;
            }

            .card-header,
            .card-body {

                padding: 15px;
            }

            .lock-screen {

                padding: 15px;
            }

            .lock-card {

                padding: 25px 20px;
            }
        }

    

        /* =========================================================
           GLAME PROFESSIONAL THEME — MATCHES index.php
           Visual-only overrides; existing PHP logic and forms remain.
        ========================================================= */
        :root {
            --navy: #102a43;
            --navy-dark: #0b2035;
            --blue: #0f8b8d;
            --blue-light: #e8f6f3;
            --teal: #0f8b8d;
            --teal-light: #e8f6f3;
            --green: #087477;
            --green-light: #eaf7f3;
            --background: #f4f7f8;
            --surface: #ffffff;
            --text: #172b3a;
            --muted: #667887;
            --border: #e2eaf0;
            --shadow: 0 12px 34px rgba(16,42,67,.075);
            --shadow-small: 0 5px 16px rgba(40,70,100,.10);
            --radius: 18px;
            --sidebar-width: 260px;
        }

        html { scroll-behavior: smooth; }
        body {
            background:
                radial-gradient(ellipse at 8% 0%, rgba(15,139,141,.06), transparent 32%),
                radial-gradient(ellipse at 95% 15%, rgba(74,125,167,.06), transparent 30%),
                var(--background);
            color: var(--text);
            -webkit-font-smoothing: antialiased;
        }

        .sidebar {
            background: linear-gradient(180deg, #102a43 0%, #12364e 100%);
            box-shadow: 8px 0 28px rgba(16,42,67,.08);
            border-right: 1px solid rgba(255,255,255,.07);
        }
        .brand { padding: 25px 21px; border-bottom-color: rgba(255,255,255,.10); }
        .brand-icon {
            border-radius: 14px;
            background: linear-gradient(145deg, rgba(15,139,141,.34), rgba(255,255,255,.09));
            box-shadow: inset 0 0 0 1px rgba(255,255,255,.12);
        }
        .brand-title { letter-spacing: 1.5px; font-size: 21px; }
        .brand-subtitle { color: #c7e5e4; }
        .sidebar-section {
            color: #a8c0ce;
            letter-spacing: 1.25px;
            padding-top: 23px;
        }
        .nav { padding: 0 13px; }
        .nav-link {
            min-height: 45px;
            border: 1px solid transparent;
            border-radius: 12px;
            color: rgba(255,255,255,.78);
            transition: background .2s ease, color .2s ease, transform .2s ease;
        }
        .nav-link:hover {
            background: rgba(255,255,255,.09);
            color: #fff;
            transform: translateX(2px);
        }
        .nav-link.active {
            color: #fff;
            background: linear-gradient(135deg, #0f8b8d, #176b8a);
            box-shadow: 0 7px 18px rgba(15,139,141,.22);
        }
        .sidebar-footer { border-top-color: rgba(255,255,255,.12); }
        .teacher-mini { background: rgba(255,255,255,.075); }
        .teacher-avatar {
            background: linear-gradient(145deg, #e8f6f3, #e8f0fb);
            color: #087477;
        }

        .main { min-width: 0; }
        .topbar {
            min-height: 76px;
            height: auto;
            padding: 14px clamp(16px, 3vw, 34px);
            background: rgba(255,255,255,.92);
            border-bottom: 1px solid rgba(226,234,240,.95);
            box-shadow: 0 4px 18px rgba(16,42,67,.035);
        }
        .top-title { color: #102a43; font-size: clamp(16px, 1.5vw, 19px); letter-spacing: -.25px; }
        .top-subtitle { color: #667887; line-height: 1.5; }
        .top-avatar, .mobile-menu {
            background: #e8f6f3;
            color: #087477;
        }
        .top-avatar { border: 1px solid #d7eee8; }
        .mobile-menu { border-radius: 12px; border: 1px solid #d7eee8; }
        .mobile-menu:hover { background: #d9f0eb; }

        .content {
            width: 100%;
            max-width: 1600px;
            padding: clamp(17px, 2.6vw, 34px);
        }
        .page-header {
            gap: 18px;
            margin-bottom: 22px;
            align-items: center;
        }
        .page-header h1 {
            color: #102a43;
            letter-spacing: -.6px;
            font-size: clamp(23px, 2vw, 30px);
            line-height: 1.25;
        }
        .page-header p { color: #667887; line-height: 1.65; margin-top: 6px; }
        .card, .stat-card, .lock-card, .empty {
            border: 1px solid rgba(226,234,240,.95);
            border-radius: 18px;
            background: #fff;
            box-shadow: 0 8px 25px rgba(16,42,67,.045);
            transition: box-shadow .2s ease, border-color .2s ease, transform .2s ease;
        }
        .card:hover { border-color: #d4e7e5; box-shadow: 0 12px 30px rgba(16,42,67,.075); }
        .card-header {
            border-bottom: 1px solid #edf2f5;
            background: linear-gradient(180deg, #fff, #fcfefe);
            border-radius: 18px 18px 0 0;
        }
        .card-title { color: #102a43; font-weight: 800; letter-spacing: -.2px; }
        .card-subtitle { color: #667887; line-height: 1.6; }
        .card-body { min-width: 0; }
        .btn {
            border-radius: 11px;
            min-height: 41px;
            font-weight: 700;
            transition: transform .18s ease, box-shadow .18s ease, background .18s ease;
        }
        .btn:hover { transform: translateY(-1px); }
        .btn-primary {
            background: linear-gradient(135deg, #0f8b8d, #176b8a);
            border-color: transparent;
            color: #fff;
            box-shadow: 0 5px 13px rgba(15,139,141,.16);
        }
        .btn-primary:hover { background: linear-gradient(135deg, #087477, #145c78); }
        .btn-light, .btn-secondary {
            border-color: #dfe8ed;
            background: #f8fbfc;
            color: #314b5b;
        }
        .form-control, input.form-control, select.form-control, textarea.form-control {
            width: 100%;
            max-width: 100%;
            min-height: 43px;
            border: 1px solid #dce6eb;
            border-radius: 11px;
            background: #fff;
            color: #172b3a;
            padding: 11px 13px;
            transition: border-color .18s ease, box-shadow .18s ease;
        }
        textarea.form-control { min-height: 100px; resize: vertical; }
        .form-control:focus, input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #0f8b8d;
            box-shadow: 0 0 0 3px rgba(15,139,141,.12);
        }
        .form-label { color: #314b5b; font-weight: 700; margin-bottom: 7px; }
        .form-help { color: #718391; line-height: 1.5; }
        .alert { border-radius: 12px; padding: 13px 15px; line-height: 1.5; }
        .table-wrap, .student-table-wrap { max-width: 100%; overflow-x: auto; border-radius: 13px; }
        table { border-collapse: separate; border-spacing: 0; }
        thead th {
            background: #f4f8f9;
            color: #526b78;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .55px;
            font-weight: 800;
            white-space: nowrap;
        }
        tbody td { border-bottom-color: #edf1f4 !important; vertical-align: middle; }
        tbody tr:hover td { background: #fbfefe; }
        .lock-screen { min-height: calc(100vh - 76px); }
        .lock-card { max-width: 490px; border-radius: 22px; padding: clamp(24px, 4vw, 40px); }
        .lock-icon {
            background: linear-gradient(145deg, #e8f6f3, #edf5fb);
            border: 1px solid #d8ebe8;
            border-radius: 18px;
        }
        .lock-card h2 { color: #102a43; letter-spacing: -.45px; }
        .lock-card p { color: #667887; line-height: 1.7; }
        .empty { box-shadow: none; border-style: dashed; background: #fcfefe; padding: 30px 18px; }
        .empty-title { color: #102a43; font-weight: 800; }
        .empty-text { color: #718391; line-height: 1.6; }

        img, video, iframe { max-width: 100%; }
        .form-grid > *, .two-column > *, .three-column > *, .four-column > *,
        .stats-grid > *, .stat-grid > *, .dashboard-grid > * { min-width: 0; }
        .content > * { max-width: 100%; }
        button, a, input, select, textarea { touch-action: manipulation; }
        :focus-visible { outline: 3px solid rgba(15,139,141,.32); outline-offset: 2px; }

        @media (max-width: 1100px) {
            :root { --sidebar-width: 245px; }
            .content { padding: 24px 20px; }
            .topbar { padding-left: 20px; padding-right: 20px; }
        }
        @media (max-width: 900px) {
            .sidebar {
                width: min(285px, 86vw);
                transform: translateX(-105%);
                transition: transform .25s ease;
                z-index: 1200;
                box-shadow: 16px 0 38px rgba(16,42,67,.2);
            }
            .sidebar.open { transform: translateX(0); }
            .main { margin-left: 0 !important; width: 100%; }
            .mobile-menu { display: inline-flex; align-items: center; justify-content: center; flex: 0 0 42px; }
            .sidebar-overlay { z-index: 1100; background: rgba(9,28,45,.48); backdrop-filter: blur(2px); }
            .content { padding: 22px 18px 32px; }
            .topbar { min-height: 70px; }
        }
        @media (max-width: 650px) {
            .topbar { padding: 12px 13px; gap: 10px; }
            .topbar-left { gap: 9px; min-width: 0; }
            .top-title { font-size: 15px; }
            .top-subtitle { font-size: 11px; max-width: 54vw; }
            .teacher-top > div:not(.top-avatar) { display: none; }
            .top-avatar { width: 37px; height: 37px; }
            .content { padding: 18px 12px 28px; }
            .page-header { align-items: flex-start; flex-direction: column; }
            .page-header h1 { font-size: 24px; }
            .card { border-radius: 15px; }
            .card-header, .card-body { padding: 16px; }
            .form-grid { grid-template-columns: minmax(0, 1fr) !important; }
            .form-grid .full { grid-column: auto !important; }
            .student-create-actions { flex-direction: column; }
            .student-create-actions .btn { width: 100%; justify-content: center; }
            .three-column, .four-column, .stats-grid, .stat-grid, .dashboard-grid {
                grid-template-columns: minmax(0, 1fr) !important;
            }
            .two-column { grid-template-columns: minmax(0, 1fr) !important; }
            .student-table-wrap { overflow-x: visible; }
            .student-list-table { min-width: 0; width: 100%; }
            .btn { max-width: 100%; }
            .lock-screen { min-height: calc(100vh - 70px); padding: 14px; }
            .lock-card { padding: 25px 19px; }
        }
        @media (max-width: 380px) {
            .top-subtitle { display: none; }
            .top-title { font-size: 14px; }
            .content { padding-left: 10px; padding-right: 10px; }
        }


        /* MOBILE SPACE OPTIMIZATION: compact split layouts and real student table */
        @media (max-width: 650px) {
            .content {
                padding: 12px 8px 84px !important;
                width: 100%;
                max-width: 100%;
            }
            .topbar {
                padding: 9px 10px !important;
                min-height: 58px;
            }
            .page-header {
                gap: 8px !important;
                margin-bottom: 12px !important;
            }
            .page-header h1 { font-size: 21px !important; line-height: 1.2; }
            .page-header p, .page-header .subtitle { font-size: 12px; line-height: 1.4; }
            .card {
                margin-bottom: 12px !important;
                border-radius: 12px !important;
            }
            .card-header, .card-body { padding: 11px !important; }
            .card-title { font-size: 15px !important; }
            .card-subtitle { font-size: 11px !important; line-height: 1.4 !important; }

            /* Split compact dashboard/stat panels into two columns on phones. */
            .three-column, .four-column, .stats-grid, .stat-grid, .dashboard-grid,
            .quick-grid, .lesson-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                gap: 8px !important;
            }
            .two-column { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; gap: 8px !important; }
            .form-grid { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; gap: 10px !important; }
            .form-grid > *, .two-column > *, .three-column > *, .four-column > *,
            .stats-grid > *, .stat-grid > *, .dashboard-grid > *, .quick-grid > *, .lesson-grid > * {
                min-width: 0 !important;
            }
            .form-grid .full, .form-group.full, .full-width, .span-full { grid-column: 1 / -1 !important; }
            .form-label { font-size: 12px !important; margin-bottom: 4px !important; }
            .form-control, input.form-control, select.form-control, textarea.form-control {
                min-height: 38px !important;
                padding: 8px 9px !important;
                font-size: 13px !important;
                border-radius: 8px !important;
            }
            textarea.form-control { min-height: 70px !important; }
            .btn { min-height: 36px !important; padding: 8px 10px !important; font-size: 12px !important; }
            .student-create-actions { flex-direction: row !important; flex-wrap: wrap; gap: 8px; }
            .student-create-actions .btn { width: auto !important; flex: 1 1 140px; }

            /* Keep students in a compact, semantic table instead of tall mobile cards. */
            .student-table-wrap {
                display: block !important;
                width: 100% !important;
                max-width: 100% !important;
                overflow-x: auto !important;
                overflow-y: hidden !important;
                padding: 0 !important;
                border-radius: 8px !important;
                -webkit-overflow-scrolling: touch;
            }
            .student-list-table {
                display: table !important;
                width: 100% !important;
                min-width: 650px !important;
                table-layout: auto !important;
                border-collapse: collapse !important;
                border-spacing: 0 !important;
                font-size: 11px !important;
            }
            .student-list-table thead { display: table-header-group !important; }
            .student-list-table tbody { display: table-row-group !important; }
            .student-list-table thead tr, .student-list-table tbody tr { display: table-row !important; }
            .student-list-table th, .student-list-table td {
                display: table-cell !important;
                width: auto !important;
                max-width: 220px;
                padding: 8px 7px !important;
                text-align: left !important;
                vertical-align: middle !important;
                white-space: normal;
                overflow-wrap: anywhere;
            }
            .student-list-table thead th {
                position: sticky;
                top: 0;
                z-index: 2;
                font-size: 9px !important;
                padding: 9px 7px !important;
                white-space: nowrap;
            }
            .student-list-table tbody tr {
                background: #fff !important;
                border: 0 !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                overflow: visible !important;
            }
            .student-list-table tbody td { border-bottom: 1px solid #edf1f4 !important; }
            .student-list-table tbody td::before { display: none !important; content: none !important; }
            .student-list-table tbody td:first-child { min-width: 190px; }
            .student-list-table .student-cell { display: flex !important; align-items: center; gap: 7px !important; min-width: 0; }
            .student-list-table .student-avatar { flex: 0 0 29px; width: 29px !important; height: 29px !important; }
            .student-list-table .student-name { font-size: 11px !important; line-height: 1.25; }
            .student-list-table .student-email { font-size: 10px !important; line-height: 1.25; overflow-wrap: anywhere; }
            .student-list-table .form-help { display: none !important; }
            .student-list-table .progress-label { display: flex; gap: 5px; font-size: 10px !important; white-space: nowrap; }
            .student-list-table .progress { min-width: 75px; height: 5px !important; margin-top: 4px; }
            .student-list-table td[style*="min-width"] { min-width: 100px !important; }
            .student-list-table .small-btn { padding: 6px 8px !important; font-size: 10px !important; }

            /* Avoid horizontal page overflow; scroll only the table when needed. */
            .main, .content, .card, .card-body, .card-header { min-width: 0 !important; }
            .table-wrap:not(.student-table-wrap) { max-width: 100%; overflow-x: auto; }
            .mobile-bottom-nav { padding-bottom: env(safe-area-inset-bottom); }
        }
        @media (max-width: 390px) {
            .content { padding-left: 6px !important; padding-right: 6px !important; }
            .card-header, .card-body { padding: 9px !important; }
            .three-column, .four-column, .stats-grid, .stat-grid, .dashboard-grid,
            .quick-grid, .lesson-grid { gap: 6px !important; }
            .top-title { font-size: 13px !important; }
            .student-list-table { min-width: 620px !important; }
        }
        @media (min-width: 651px) and (max-width: 900px) {
            .content { padding: 16px !important; }
            .three-column, .four-column, .stats-grid, .stat-grid, .dashboard-grid,
            .quick-grid, .lesson-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

    
        /* GLAME login-page color alignment: navy, blue and teal */
        .sidebar { background: #102B49 !important; }
        .nav-link.active { background: #43B5A0 !important; color: #102B49 !important; }
        .nav-link:hover { background: rgba(67,181,160,.16) !important; color: #FFFFFF !important; }
        .brand-icon { background: rgba(67,181,160,.18) !important; color: #DCE8F2 !important; }
        .teacher-avatar { color: #102B49 !important; background: #43B5A0 !important; }
        .topbar { background: rgba(255,255,255,.96) !important; }
        .top-title, .page-header h1, .card-title, .stat-value { color: #173B63 !important; }
        .btn-primary { background: #0878D1 !important; color: #FFFFFF !important; }
        .btn-primary:hover { background: #0667B5 !important; }
        .btn-success { background: #16856F !important; }
        .progress-bar { background: #43B5A0 !important; }
        .progress-label span:last-child { color: #0878D1 !important; }
        .stat-blue, .student-avatar, .top-avatar, .mobile-menu {
            background: #DCE8F2 !important; color: #0878D1 !important;
        }
        .stat-teal, .quick-icon { }
        .quick-action:hover { border-color: #8ACFC3 !important; }
        input:focus, textarea:focus, select:focus {
            border-color: #43B5A0 !important;
            box-shadow: 0 0 0 3px rgba(67,181,160,.16) !important;
            outline: none;
        }
        a:focus-visible, button:focus-visible {
            outline: 3px solid rgba(67,181,160,.55);
            outline-offset: 2px;
        }


        /* =========================================================
           GLAME OVERVIEW — PROFESSIONAL NAVY / TEAL VISUAL SYSTEM
           Visual-only overrides; preserve existing layout and behavior.
        ========================================================= */
        body {
            background:
                radial-gradient(ellipse at 88% 2%, rgba(67,181,160,.11), transparent 30%),
                linear-gradient(145deg, #edf3f8 0%, #f4f7fb 48%, #e8f0f7 100%);
        }
        .sidebar {
            background: linear-gradient(180deg, #102B49 0%, #173B63 72%, #102B49 100%);
            box-shadow: 8px 0 28px rgba(16,43,73,.12);
        }
        .nav-link.active {
            background: linear-gradient(110deg, #DCE8F2, #ffffff);
            color: #102B49;
            box-shadow: inset 3px 0 0 #43B5A0, 0 4px 14px rgba(5,20,36,.12);
        }
        .topbar {
            background: rgba(247,250,253,.92);
            border-bottom-color: rgba(16,43,73,.12);
            box-shadow: 0 4px 18px rgba(16,43,73,.035);
        }
        .content:has(.stats-grid) > .page-header {
            position: relative;
            isolation: isolate;
            overflow: hidden;
            padding: 30px 32px;
            margin-bottom: 24px;
            border: 1px solid rgba(255,255,255,.16);
            border-radius: 22px;
            color: #fff;
            background:
                radial-gradient(circle at 88% 15%, rgba(67,181,160,.28), transparent 28%),
                linear-gradient(120deg, #102B49 0%, #173B63 62%, #155b78 100%);
            box-shadow: 0 16px 34px rgba(16,43,73,.18);
        }
        .content:has(.stats-grid) > .page-header::after {
            content: "GLAME  •  TEACHER WORKSPACE";
            display: block;
            position: absolute;
            right: 28px;
            bottom: 15px;
            color: rgba(255,255,255,.14);
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 2px;
            pointer-events: none;
        }
        .content:has(.stats-grid) > .page-header h1 {
            color: #fff;
            font-size: clamp(25px, 2.2vw, 32px);
            letter-spacing: -.5px;
        }
        .content:has(.stats-grid) > .page-header p {
            max-width: 650px;
            color: #d4e3ef;
            font-size: 13px;
            line-height: 1.75;
        }
        .content:has(.stats-grid) > .page-header .btn-primary {
            background: #43B5A0;
            color: #102B49;
            border: 1px solid rgba(255,255,255,.22);
            box-shadow: 0 7px 18px rgba(0,0,0,.14);
        }
        .content:has(.stats-grid) > .page-header .btn-primary:hover {
            background: #65cbb8;
            transform: translateY(-1px);
        }
        .content:has(.stats-grid) > .page-header .btn-light {
            color: #f4f8fb;
            background: rgba(255,255,255,.09);
            border-color: rgba(255,255,255,.2);
        }
        .stats-grid .stat-card {
            position: relative;
            overflow: hidden;
            border-radius: 17px;
            border-color: rgba(16,43,73,.08);
            box-shadow: 0 8px 20px rgba(16,43,73,.055);
            transition: transform .2s ease, box-shadow .2s ease;
        }
        .stats-grid .stat-card::before {
            content: "";
            position: absolute;
            inset: 0 0 auto;
            height: 4px;
            background: #0878D1;
        }
        .stats-grid .stat-card:nth-child(1) { background: linear-gradient(145deg,#fff 0%,#eaf3fc 100%); }
        .stats-grid .stat-card:nth-child(1)::before { background:#0878D1; }
        .stats-grid .stat-card:nth-child(2) { background: linear-gradient(145deg,#fff 0%,#e6f6f1 100%); }
        .stats-grid .stat-card:nth-child(2)::before { background:#43B5A0; }
        .stats-grid .stat-card:nth-child(3) { background: linear-gradient(145deg,#fff 0%,#fff2e4 100%); }
        .stats-grid .stat-card:nth-child(3)::before { background:#d9953f; }
        .stats-grid .stat-card:nth-child(4) { background: linear-gradient(145deg,#fff 0%,#edf0fa 100%); }
        .stats-grid .stat-card:nth-child(4)::before { background:#7185bd; }
        .stats-grid .stat-card:nth-child(5) { background: linear-gradient(145deg,#fff 0%,#e4f5f2 100%); }
        .stats-grid .stat-card:nth-child(5)::before { background:#168f83; }
        .stats-grid .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 13px 26px rgba(16,43,73,.10);
        }
        .stat-label { color: #526b82; font-weight: 700; letter-spacing: .15px; }
        .stat-value { color: #102B49; font-weight: 800; letter-spacing: -.6px; }
        .stat-icon { box-shadow: inset 0 0 0 1px rgba(16,43,73,.04); }
        .content:has(.stats-grid) .card {
            overflow: hidden;
            border-color: rgba(16,43,73,.10);
            border-radius: 19px;
            background: linear-gradient(150deg, #ffffff 0%, #f7fafc 100%);
            box-shadow: 0 9px 24px rgba(16,43,73,.055);
        }
        .content:has(.stats-grid) .card-header {
            background: linear-gradient(105deg, #e7eff7 0%, #f3f8fb 72%, #e4f4f0 100%);
            border-bottom-color: #d8e4ee;
        }
        .content:has(.stats-grid) .card-title { color: #173B63; letter-spacing: -.15px; }
        .content:has(.stats-grid) .card-subtitle { color: #61798e; }
        .content:has(.stats-grid) .quick-action {
            background: linear-gradient(145deg, #ffffff, #f1f6fa);
            border-color: #d8e4ed;
            box-shadow: 0 3px 10px rgba(16,43,73,.025);
        }
        .content:has(.stats-grid) .quick-action:hover {
            border-color: #43B5A0;
            background: linear-gradient(145deg, #ffffff, #e9f7f4);
            box-shadow: 0 8px 18px rgba(16,43,73,.08);
            transform: translateY(-2px);
        }
        .content:has(.stats-grid) .quick-title { color: #173B63; }
        .content:has(.stats-grid) .quick-text { color: #647b91; }
        .content:has(.stats-grid) table thead th {
            background: #e8f0f7;
            color: #385773;
            border-bottom: 1px solid #d6e2ec;
        }
        .content:has(.stats-grid) table tbody tr:nth-child(even) { background: #f7fafc; }
        .content:has(.stats-grid) table tbody tr:hover { background: #eaf6f3; }
        .content:has(.stats-grid) .btn-light {
            background: #e7eff7;
            color: #173B63;
            border-color: #d1dfeb;
        }
        .content:has(.stats-grid) .btn-light:hover { background: #dce8f2; }
        @media (max-width: 700px) {
            .content:has(.stats-grid) > .page-header { padding: 23px 20px; border-radius: 17px; }
            .content:has(.stats-grid) > .page-header::after { display: none; }
        }
        @media (prefers-reduced-motion: reduce) {
            .stats-grid .stat-card, .content:has(.stats-grid) .quick-action { transition: none; }
        }



        /* =========================================================
           GLAME MOBILE FINISH — responsive visual polish
           Styling only: no PHP, queries, routes or interactions changed.
        ========================================================= */
        @media (max-width: 650px) {
            html { -webkit-text-size-adjust: 100%; scroll-behavior: smooth; }
            body {
                background: linear-gradient(180deg, #eaf1f7 0%, #f4f7fb 240px, #edf3f8 100%) !important;
                overflow-x: hidden;
            }
            .main { min-width: 0 !important; width: 100% !important; }
            .topbar {
                position: sticky;
                top: 0;
                z-index: 100;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 9px;
                min-height: 62px !important;
                padding: 9px 12px !important;
                background: rgba(255,255,255,.94) !important;
                border-bottom: 1px solid rgba(23,59,99,.12) !important;
                box-shadow: 0 5px 18px rgba(16,43,73,.08) !important;
                backdrop-filter: blur(14px);
                -webkit-backdrop-filter: blur(14px);
            }
            .topbar-left { display:flex; align-items:center; gap:10px !important; min-width:0; flex:1; }
            .topbar-left > div:last-child { min-width:0; }
            .mobile-menu {
                display: inline-flex;
                flex: 0 0 40px;
                width: 40px !important;
                height: 40px !important;
                align-items: center;
                justify-content: center;
                border: 1px solid #c8d9e8 !important;
                border-radius: 12px !important;
                background: #e8f2fa !important;
                color: #173B63 !important;
                box-shadow: 0 3px 8px rgba(16,43,73,.07);
                font-size: 20px !important;
            }
            .top-title { font-size: 14px !important; line-height: 1.25; font-weight: 800 !important; letter-spacing: -.2px; }
            .top-subtitle { display: block !important; margin-top: 2px; font-size: 10px !important; line-height: 1.25; color: #6b8298 !important; }
            .topbar-right { display:flex; align-items:center; gap:6px; min-width:0; }
            .topbar-right > * { max-width: 42vw; }
            .content {
                padding: 14px 10px calc(28px + env(safe-area-inset-bottom)) !important;
                width: 100% !important;
                max-width: 100% !important;
            }
            .page-header {
                display:flex;
                flex-wrap:wrap;
                align-items:flex-start;
                gap:12px !important;
                padding: 19px 16px !important;
                margin: 0 0 15px !important;
                border-radius: 18px !important;
                box-shadow: 0 10px 24px rgba(16,43,73,.13) !important;
            }
            .content:has(.stats-grid) > .page-header {
                padding: 21px 17px !important;
                background:
                    radial-gradient(circle at 95% 0%, rgba(67,181,160,.25), transparent 35%),
                    linear-gradient(135deg, #102B49 0%, #173B63 70%, #155b78 100%) !important;
            }
            .page-header h1 { width:100%; font-size:22px !important; line-height:1.2 !important; letter-spacing:-.45px; overflow-wrap:anywhere; }
            .page-header p, .page-header .subtitle { margin-top:5px !important; font-size:12px !important; line-height:1.55 !important; }
            .page-header .btn, .page-header .btn-primary, .page-header .btn-light { min-height:39px !important; border-radius:11px !important; }
            .stats-grid, .stat-grid, .dashboard-grid, .quick-grid, .lesson-grid,
            .three-column, .four-column, .two-column {
                align-items:stretch;
                gap:9px !important;
            }
            .stats-grid .stat-card, .stat-grid .stat-card, .stat-card {
                min-width:0 !important;
                padding:13px 11px !important;
                border:1px solid rgba(23,59,99,.08) !important;
                border-radius:15px !important;
                box-shadow:0 5px 14px rgba(16,43,73,.055) !important;
                overflow-wrap:anywhere;
            }
            .stat-value { font-size:clamp(19px, 6vw, 25px) !important; line-height:1.1 !important; }
            .stat-label { font-size:10px !important; line-height:1.35 !important; }
            .stat-icon { width:34px !important; height:34px !important; border-radius:11px !important; }
            .card {
                background:rgba(255,255,255,.94) !important;
                border:1px solid rgba(23,59,99,.085) !important;
                border-radius:15px !important;
                box-shadow:0 6px 18px rgba(16,43,73,.055) !important;
                overflow:hidden;
            }
            .card-header { gap:8px !important; border-bottom:1px solid #e8eef4 !important; background:linear-gradient(180deg,#fff,#f9fbfd) !important; }
            .card-title { font-size:14px !important; line-height:1.35 !important; font-weight:800 !important; }
            .card-subtitle { color:#71869a !important; }
            .card-body { min-width:0 !important; }
            .quick-action {
                min-width:0 !important;
                padding:12px 10px !important;
                border:1px solid #e0eaf2 !important;
                border-radius:13px !important;
                background:linear-gradient(145deg,#fff,#f5f9fc) !important;
                box-shadow:0 3px 10px rgba(16,43,73,.035);
            }
            .quick-icon { border-radius:11px !important; }
            .quick-title { font-size:12px !important; line-height:1.3 !important; }
            .quick-text { font-size:10px !important; line-height:1.45 !important; }
            .btn, button, input, select, textarea { max-width:100%; }
            .btn { border-radius:10px !important; font-weight:700 !important; }
            .btn-primary { box-shadow:0 4px 10px rgba(8,120,209,.16); }
            .form-group { min-width:0 !important; }
            .form-control, input, select, textarea {
                max-width:100% !important;
                border-color:#d5e1eb !important;
                background-color:#fbfdff;
            }
            .table-wrap:not(.student-table-wrap) {
                overflow-x:auto !important;
                overscroll-behavior-x:contain;
                border:1px solid #e5edf4;
                border-radius:10px;
                -webkit-overflow-scrolling:touch;
            }
            table:not(.student-list-table) { min-width:520px; font-size:11px !important; }
            table:not(.student-list-table) thead th { background:#eaf2f8 !important; color:#173B63 !important; font-size:10px !important; white-space:nowrap; }
            table:not(.student-list-table) th, table:not(.student-list-table) td { padding:9px 8px !important; }
            .sidebar {
                width:min(290px, 86vw) !important;
                max-width:86vw !important;
                box-shadow:18px 0 42px rgba(8,25,44,.28) !important;
                padding-bottom:calc(16px + env(safe-area-inset-bottom));
            }
            .sidebar-overlay { backdrop-filter:blur(2px); -webkit-backdrop-filter:blur(2px); }
            .nav-link { min-height:43px; border-radius:10px !important; }
            .nav-link.active { background:linear-gradient(100deg,#dce8f2,#fff) !important; color:#102B49 !important; }
            .empty-state, .lock-card { border-radius:16px !important; }
            img, svg, canvas, video { max-width:100%; }
        }
        @media (max-width: 390px) {
            .top-subtitle { display:none !important; }
            .topbar { padding:8px 9px !important; }
            .content { padding-left:8px !important; padding-right:8px !important; }
            .page-header { padding:16px 13px !important; }
            .page-header h1 { font-size:20px !important; }
            .stats-grid, .stat-grid, .dashboard-grid, .quick-grid, .lesson-grid,
            .three-column, .four-column, .two-column { gap:7px !important; }
            .stat-card { padding:11px 9px !important; }
            .stat-value { font-size:19px !important; }
            .card-header, .card-body { padding:10px !important; }
        }
        @media (hover:none) and (max-width:650px) {
            .stats-grid .stat-card:hover, .quick-action:hover { transform:none !important; }
        }

    

        /* =========================================================
           GLAME TEACHER DASHBOARD — FINAL UI POLISH
           Refined visual layer only. Existing PHP, database logic,
           navigation, forms and JavaScript remain unchanged.
        ========================================================= */
        :root {
            --navy: #173B63;
            --navy-dark: #102B49;
            --blue: #0878D1;
            --teal: #43B5A0;
            --background: #F3F7FB;
            --surface: #FFFFFF;
            --text: #1B3550;
            --muted: #6B8094;
            --border: #DCE6EF;
            --radius: 18px;
            --shadow: 0 10px 28px rgba(16,43,73,.065);
            --shadow-small: 0 4px 14px rgba(16,43,73,.045);
        }

        body {
            background:
                radial-gradient(ellipse at 88% 0%, rgba(67,181,160,.10), transparent 28%),
                linear-gradient(135deg,#F4F8FC 0%,#EDF3F8 100%) !important;
            color: var(--text);
            letter-spacing: -.08px;
        }

        .sidebar {
            background: linear-gradient(180deg,#102B49 0%,#14395D 58%,#102B49 100%) !important;
            border-right: 1px solid rgba(255,255,255,.07);
            box-shadow: 8px 0 30px rgba(12,35,58,.10);
        }
        .brand { padding: 25px 21px 23px; border-bottom-color:rgba(255,255,255,.09); }
        .brand-icon {
            width:46px;height:46px;border-radius:14px;
            background:rgba(67,181,160,.16) !important;
            color:#BDECE3 !important;
            border:1px solid rgba(111,215,196,.20);
        }
        .brand-title { font-size:21px; letter-spacing:1.1px; }
        .brand-subtitle { color:rgba(231,242,250,.66); line-height:1.55; }
        .sidebar-section {
            padding:22px 17px 9px;
            color:rgba(207,225,239,.48);
            font-size:9px;letter-spacing:1.25px;
        }
        .nav { padding:0 11px; }
        .nav-link {
            min-height:44px;padding:11px 13px;margin-bottom:5px;
            border:1px solid transparent;border-radius:12px;
            color:rgba(240,247,252,.76);
            transition:background .18s ease,border-color .18s ease,transform .18s ease;
        }
        .nav-link:hover {
            background:rgba(67,181,160,.12) !important;
            border-color:rgba(67,181,160,.12);
            color:#fff !important;transform:translateX(2px);
        }
        .nav-link.active {
            background:linear-gradient(100deg,#43B5A0,#72CEBC) !important;
            color:#102B49 !important;
            box-shadow:0 6px 16px rgba(30,157,137,.20);
            font-weight:800;
        }
        .nav-icon { width:23px;font-size:16px; }
        .sidebar-footer { border-top-color:rgba(255,255,255,.09); }
        .teacher-mini {
            padding:11px;border:1px solid rgba(255,255,255,.08);
            background:rgba(255,255,255,.055);
        }
        .teacher-avatar {
            background:#43B5A0 !important;color:#102B49 !important;
            box-shadow:0 3px 10px rgba(0,0,0,.12);
        }

        .main { min-width:0; }
        .topbar {
            height:auto;min-height:76px;padding:13px 32px;
            background:rgba(255,255,255,.91) !important;
            border-bottom:1px solid rgba(220,230,239,.9);
            box-shadow:0 4px 18px rgba(16,43,73,.035);
            backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);
        }
        .top-title { color:#173B63 !important;font-size:16px;font-weight:800;letter-spacing:-.25px; }
        .top-subtitle { color:#73889B;font-size:11px; }
        .top-avatar {
            background:#E2F3EF !important;color:#167B70 !important;
            border:1px solid #C9E8E1;
        }
        .top-name { color:#173B63;font-weight:800; }
        .top-role { color:#7A8EA1; }

        .content { padding:30px 32px 42px;max-width:1540px; }
        .page-header {
            position:relative;overflow:hidden;
            padding:28px 30px;margin-bottom:22px;
            border-radius:20px;
            background:
                radial-gradient(circle at 92% 8%,rgba(67,181,160,.23),transparent 28%),
                linear-gradient(125deg,#102B49 0%,#173B63 65%,#1B5571 100%);
            box-shadow:0 13px 30px rgba(16,43,73,.15);
        }
        .page-header::after {
            content:"GLAME  •  TEACHER WORKSPACE";
            position:absolute;right:27px;bottom:17px;
            color:rgba(255,255,255,.15);font-size:9px;
            font-weight:800;letter-spacing:1.8px;pointer-events:none;
        }
        .page-header h1 {
            color:#fff !important;font-size:clamp(24px,2.1vw,31px);
            font-weight:850;letter-spacing:-.65px;margin-bottom:7px;
        }
        .page-header p {
            color:#D4E3EF !important;font-size:13px;line-height:1.7;
            max-width:700px;
        }
        .page-header .btn-primary {
            background:#43B5A0 !important;color:#102B49 !important;
            border:1px solid rgba(255,255,255,.2);
            box-shadow:0 6px 15px rgba(0,0,0,.13);
        }
        .page-header .btn-primary:hover { background:#65CBB8 !important; }
        .page-header .btn-light {
            color:#fff !important;background:rgba(255,255,255,.10) !important;
            border-color:rgba(255,255,255,.2) !important;
        }

        .stats-grid { gap:16px;margin-bottom:22px; }
        .stat-card {
            position:relative;overflow:hidden;
            padding:19px;border:1px solid #E1EAF2 !important;
            border-radius:17px !important;background:#fff !important;
            box-shadow:var(--shadow-small) !important;
            transition:transform .2s ease,box-shadow .2s ease;
        }
        .stat-card::before {
            content:"";position:absolute;inset:0 0 auto;height:3px;
            background:linear-gradient(90deg,#0878D1,#43B5A0);
        }
        .stat-card:hover { transform:translateY(-3px);box-shadow:var(--shadow) !important; }
        .stat-label { color:#70859A;font-size:11px;font-weight:700; }
        .stat-value { color:#173B63 !important;font-size:27px;font-weight:850;letter-spacing:-.8px; }
        .stat-icon { border-radius:13px; }

        .card {
            border:1px solid #E0E9F1 !important;border-radius:18px !important;
            background:#fff !important;box-shadow:var(--shadow-small) !important;
        }
        .card-header {
            padding:18px 21px;
            background:linear-gradient(180deg,#fff 0%,#F8FBFD 100%);
            border-bottom:1px solid #E8EEF4 !important;
        }
        .card-title { color:#173B63 !important;font-size:15px;font-weight:800;letter-spacing:-.2px; }
        .card-subtitle { color:#7A8EA1;font-size:11px;line-height:1.5; }
        .card-body { padding:21px; }

        .quick-grid { gap:13px; }
        .quick-action {
            min-height:72px;padding:14px;
            border:1px solid #E2EAF1 !important;border-radius:14px;
            background:linear-gradient(145deg,#fff,#F7FAFC) !important;
            transition:transform .18s ease,border-color .18s ease,box-shadow .18s ease;
        }
        .quick-action:hover {
            border-color:#9BD8CC !important;
            background:linear-gradient(145deg,#fff,#EFF9F6) !important;
            box-shadow:0 8px 18px rgba(16,43,73,.07);
            transform:translateY(-2px);
        }
        .quick-title { color:#173B63;font-size:12px;font-weight:800; }
        .quick-text { color:#7A8EA1;font-size:10px;line-height:1.45; }

        .btn {
            min-height:38px;padding:10px 15px;border-radius:11px;
            font-size:12px;font-weight:750;letter-spacing:.05px;
        }
        .btn-primary { background:#0878D1 !important;box-shadow:0 5px 13px rgba(8,120,209,.16); }
        .btn-primary:hover { background:#0667B5 !important; }
        .btn-success { background:#16856F !important; }
        .btn-secondary,.btn-light { background:#EDF3F8 !important;color:#23435F !important;border:1px solid #DCE6EF !important; }
        .btn-danger { background:#C94747 !important; }

        .form-label { color:#36536E;font-size:12px;font-weight:750;margin-bottom:7px; }
        .form-control,input,select,textarea {
            border:1px solid #D8E3EC !important;border-radius:11px !important;
            background:#FBFDFF !important;color:#19324D;
            min-height:42px;padding:10px 12px;
            transition:border-color .18s ease,box-shadow .18s ease;
        }
        .form-control:focus,input:focus,select:focus,textarea:focus {
            border-color:#43B5A0 !important;
            box-shadow:0 0 0 3px rgba(67,181,160,.14) !important;
            outline:none;
        }
        textarea.form-control { min-height:100px; }
        .alert { border-radius:12px;line-height:1.55; }

        table { border-collapse:separate;border-spacing:0; }
        table thead th {
            background:#EDF4F8 !important;color:#385773 !important;
            font-size:10px;font-weight:800;letter-spacing:.35px;
            text-transform:uppercase;border-bottom:1px solid #DCE6EF !important;
        }
        table tbody td { color:#435D75;border-bottom:1px solid #EDF1F5; }
        table tbody tr:nth-child(even) { background:#FAFCFD; }
        table tbody tr:hover { background:#F0F8F6 !important; }

        .lock-screen {
            min-height:calc(100vh - 76px);
            display:flex;align-items:center;justify-content:center;
            padding:32px;background:
                radial-gradient(circle at 15% 15%,rgba(67,181,160,.12),transparent 28%),
                linear-gradient(135deg,#F1F6FA,#EAF1F7);
        }
        .lock-card {
            width:min(100%,470px);padding:36px;
            border:1px solid #DCE7EF;border-radius:23px;
            background:rgba(255,255,255,.96);
            box-shadow:0 20px 55px rgba(16,43,73,.13);
            text-align:center;
        }
        .lock-icon {
            width:68px;height:68px;margin:0 auto 19px;
            display:flex;align-items:center;justify-content:center;
            border-radius:20px;background:#E4F4F0;color:#167B70;
            font-size:27px;box-shadow:inset 0 0 0 1px #CBE9E2;
        }
        .lock-card h2 { color:#173B63;font-size:23px;font-weight:850;letter-spacing:-.5px;margin-bottom:9px; }
        .lock-card p { color:#71869A;font-size:13px;line-height:1.7;margin-bottom:23px; }
        .lock-card form { max-width:340px;margin:0 auto; }
        .lock-card .btn { width:100%;margin-top:8px; }

        .empty-state {
            border:1px dashed #CBD9E5 !important;border-radius:15px;
            background:#F8FBFD !important;color:#71869A;
        }
        .progress-bar { background:linear-gradient(90deg,#0878D1,#43B5A0) !important;border-radius:99px; }
        a { transition:color .15s ease; }
        :focus-visible { outline:3px solid rgba(67,181,160,.45);outline-offset:3px; }

        @media (max-width:1100px) {
            .content { padding:24px 22px 34px; }
            .topbar { padding-left:22px;padding-right:22px; }
            .stats-grid { grid-template-columns:repeat(3,minmax(0,1fr)); }
        }
        @media (max-width:900px) {
            .content { padding:20px 17px 30px; }
            .topbar { padding:12px 17px; }
            .sidebar { background:linear-gradient(180deg,#102B49,#173B63) !important; }
        }
        @media (max-width:650px) {
            body { background:#F1F6FA !important; }
            .topbar { min-height:64px;padding:9px 12px !important; }
            .top-title { font-size:14px !important; }
            .top-subtitle { font-size:10px !important; }
            .content { padding:14px 11px 28px !important; }
            .page-header {
                padding:21px 17px !important;margin-bottom:15px !important;
                border-radius:16px !important;
            }
            .page-header::after { display:none; }
            .page-header h1 { font-size:22px !important; }
            .page-header p { font-size:11px !important; }
            .stats-grid { grid-template-columns:repeat(2,minmax(0,1fr)) !important;gap:9px !important; }
            .stat-card { padding:13px 11px !important;border-radius:14px !important; }
            .stat-value { font-size:22px !important; }
            .card { border-radius:15px !important; }
            .card-header,.card-body { padding:14px !important; }
            .quick-grid { grid-template-columns:repeat(2,minmax(0,1fr)) !important;gap:9px !important; }
            .quick-action { padding:11px 9px !important;min-width:0; }
            .two-column,.three-column,.four-column { grid-template-columns:1fr !important; }
            .lock-screen { min-height:calc(100vh - 64px);padding:14px !important; }
            .lock-card { padding:26px 19px !important;border-radius:18px !important; }
            .lock-card h2 { font-size:20px; }
            .table-wrap { max-width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch; }
            .sidebar { width:min(290px,86vw) !important; }
        }
        @media (max-width:390px) {
            .content { padding-left:8px !important;padding-right:8px !important; }
            .stats-grid { gap:7px !important; }
            .stat-card { padding:11px 9px !important; }
            .stat-value { font-size:20px !important; }
            .quick-grid { gap:7px !important; }
        }
        @media (prefers-reduced-motion:reduce) {
            *,*::before,*::after { scroll-behavior:auto !important;transition:none !important;animation:none !important; }
        }


        /* Student Progress analytics */
        .progress-overview-stats { grid-template-columns:repeat(5,minmax(0,1fr)); }
        .progress-stat-note { color:#7a8da0;font-size:11px;margin-top:5px;line-height:1.4; }
        .progress-analytics-grid { display:grid;grid-template-columns:minmax(0,1.55fr) minmax(280px,.85fr);gap:18px;margin-bottom:20px; }
        .progress-chart-card,.progress-health-card,.progress-student-card,.progress-module-card,.progress-stage-card { min-width:0; }
        .progress-chart-tag,.module-count { display:inline-flex;align-items:center;white-space:nowrap;border-radius:999px;padding:6px 10px;background:#edf5fb;color:#3d668b;font-size:10px;font-weight:800; }
        .progress-chart-body { padding:22px 24px 18px; }
        .module-chart-row { display:grid;grid-template-columns:150px minmax(80px,1fr) 48px;gap:13px;align-items:center;margin:0 0 21px; }
        .module-chart-label { display:flex;align-items:center;gap:8px;min-width:0;color:#29445f;font-size:12px; }
        .module-chart-label strong { white-space:nowrap; }
        .module-chart-label>span:last-child { color:#8a9aab;font-size:10px;margin-left:auto;white-space:nowrap; }
        .module-chart-icon { font-size:16px; }
        .module-chart-track { height:12px;border-radius:99px;background:#edf2f7;overflow:hidden; }
        .module-chart-fill { height:100%;border-radius:99px;min-width:0;transition:width .5s ease; }
        .module-chart-percent { color:#29445f;font-size:12px;text-align:right; }
        .chart-footnote { border-top:1px solid #edf1f5;padding-top:13px;color:#8494a5;font-size:10px;line-height:1.6; }
        .progress-record-list { padding:8px 18px 16px; }
        .progress-record-list>div { display:flex;align-items:center;gap:11px;padding:12px 2px;border-bottom:1px solid #edf1f5; }
        .progress-record-list>div:last-child { border-bottom:0; }
        .record-icon { width:34px;height:34px;display:grid;place-items:center;background:#f0f5fa;border-radius:11px;font-size:16px; }
        .progress-record-list>div>span:nth-child(2) { display:flex;flex-direction:column;gap:3px;flex:1; }
        .progress-record-list strong { color:#29445f;font-size:12px; }
        .progress-record-list small { color:#8a9aab;font-size:10px; }
        .progress-record-list b { color:#1b3b5b;font-size:15px; }
        .progress-student-card { margin-bottom:20px; }
        .progress-student-table { min-width:780px; }
        .progress-student-table td { vertical-align:middle; }
        .progress-student-table td small { color:#8192a3;font-size:10px; }
        .mini-progress { height:5px;background:#edf2f7;border-radius:99px;overflow:hidden;margin-top:5px;min-width:45px; }
        .mini-progress span { display:block;height:100%;border-radius:99px; }
        .progress-module-grid { display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;margin-bottom:20px; }
        .progress-module-card .card-header { display:flex;align-items:center;justify-content:space-between;gap:10px; }
        .progress-module-card .table-wrap { max-width:100%;overflow-x:auto; }
        .progress-module-card table { min-width:520px;font-size:11px; }
        .progress-module-card th,.progress-module-card td { padding:10px 11px; }
        .progress-module-card td { color:#536a80;vertical-align:top; }
        .progress-module-card td small { display:block;color:#8a9aab;font-size:10px;margin-top:3px; }
        .answer-cell { max-width:210px;white-space:normal;overflow-wrap:anywhere; }
        .module-empty { padding:24px 20px;color:#8293a4;font-size:12px;text-align:center;background:#fbfdff;border-top:1px solid #edf1f5; }
        .progress-stage-card { margin-bottom:18px; }
        @media(max-width:1100px) {
            .progress-overview-stats { grid-template-columns:repeat(3,minmax(0,1fr)); }
            .progress-analytics-grid { grid-template-columns:1fr; }
        }
        @media(max-width:700px) {
            .progress-overview-stats { grid-template-columns:repeat(2,minmax(0,1fr)); }
            .progress-module-grid { grid-template-columns:1fr;gap:13px; }
            .progress-chart-body { padding:17px 13px; }
            .module-chart-row { grid-template-columns:112px minmax(55px,1fr) 40px;gap:8px;margin-bottom:17px; }
            .module-chart-label { font-size:10px;gap:5px; }
            .module-chart-label>span:last-child { display:none; }
            .module-chart-percent { font-size:10px; }
            .progress-record-list { padding:5px 13px 12px; }
        }

    
        /* Cleaner Student Progress layout and expandable record sections */
        .progress-overview-stats { gap:13px; margin-bottom:18px; }
        .progress-overview-stats .stat-card { border:1px solid #e4ebf2; box-shadow:0 5px 18px rgba(20,48,78,.045); }
        .progress-analytics-grid { gap:15px; margin-bottom:17px; }
        .progress-chart-card,.progress-health-card,.progress-student-card,.progress-module-card,.progress-stage-card { border:1px solid #e3eaf1; box-shadow:0 6px 22px rgba(25,52,80,.045); border-radius:17px; overflow:hidden; }
        .progress-chart-card .card-header,.progress-health-card .card-header,.progress-student-card .card-header { padding:17px 20px; }
        .progress-chart-body { padding:19px 21px 15px; }
        .module-chart-row { margin-bottom:17px; }
        .progress-student-card { margin-bottom:16px; }
        .progress-student-card .table-wrap { max-height:360px; overflow:auto; }
        .progress-student-table { min-width:800px; }
        .progress-student-table thead th { position:sticky; top:0; z-index:2; }
        .progress-expand-card { margin:0 0 14px; border:1px solid #dfe8f0; border-radius:17px; background:#fff; box-shadow:0 6px 22px rgba(25,52,80,.045); overflow:hidden; }
        .progress-expand-card > summary { list-style:none; display:flex; align-items:center; gap:13px; padding:17px 19px; cursor:pointer; user-select:none; }
        .progress-expand-card > summary::-webkit-details-marker { display:none; }
        .progress-expand-card > summary:hover { background:#f8fbfd; }
        .expand-summary-icon { width:40px; height:40px; flex:0 0 40px; display:grid; place-items:center; border-radius:12px; background:#edf5fb; color:#176b9f; font-size:19px; font-weight:800; }
        .expand-summary-copy { display:flex; flex-direction:column; gap:4px; min-width:0; flex:1; }
        .expand-summary-copy strong { color:#193b5b; font-size:13px; font-weight:850; }
        .expand-summary-copy small { color:#8192a3; font-size:11px; line-height:1.45; }
        .expand-summary-count { color:#58718a; background:#f0f5f9; border:1px solid #e4ebf1; padding:6px 9px; border-radius:20px; font-size:10px; font-weight:800; white-space:nowrap; }
        .expand-summary-action { display:flex; align-items:center; gap:8px; color:#0878a8; font-size:11px; font-weight:850; white-space:nowrap; }
        .expand-summary-action b { display:grid; place-items:center; width:24px; height:24px; border-radius:8px; background:#edf6fa; font-size:17px; transition:transform .2s ease; }
        .progress-expand-card[open] > summary { border-bottom:1px solid #e8eef3; }
        .progress-expand-card[open] .expand-summary-action b { transform:rotate(180deg); }
        .when-open { display:none; }
        .progress-expand-card[open] .when-open { display:inline; }
        .progress-expand-card[open] .when-closed { display:none; }
        .progress-expand-content { padding:17px; background:#fbfcfe; }
        .progress-expand-content .progress-module-grid { margin:0; gap:14px; }
        .progress-expand-content .progress-stage-card { margin:0; }
        .progress-module-card { box-shadow:none; }
        .progress-module-card .card-header { padding:15px 16px; }
        .progress-module-card .table-wrap { max-height:300px; overflow:auto; }
        .progress-module-card thead th { position:sticky; top:0; z-index:1; }
        .progress-stage-expand { margin-bottom:24px; }
        @media(max-width:700px) {
            .progress-expand-card > summary { padding:13px 12px; gap:9px; }
            .expand-summary-icon { width:35px; height:35px; flex-basis:35px; }
            .expand-summary-count { display:none; }
            .expand-summary-copy strong { font-size:12px; }
            .expand-summary-copy small { font-size:10px; }
            .expand-summary-action { font-size:10px; gap:4px; }
            .progress-expand-content { padding:10px; }
            .progress-student-card .table-wrap { max-height:300px; }
        }


/* Student Activities page — cleaner hierarchy and expandable detail area */
.activity-more{margin:0 0 24px;border:1px solid #D7E3EE;border-radius:16px;background:#fff;box-shadow:0 8px 25px rgba(16,43,73,.06);overflow:hidden}
.activity-more>summary{list-style:none;display:flex;align-items:center;justify-content:space-between;gap:16px;padding:19px 22px;cursor:pointer;background:linear-gradient(135deg,#fff,#F5F9FC)}
.activity-more>summary::-webkit-details-marker{display:none}
.activity-more>summary>span:first-child{display:flex;flex-direction:column;gap:4px;color:#19324D}
.activity-more>summary strong{font-size:14px;font-weight:800}
.activity-more>summary small{font-size:12px;color:#647B91}
.activity-more-toggle{flex-shrink:0;padding:9px 14px;border-radius:9px;background:#DCE8F2;color:#0878D1;font-size:12px;font-weight:800}
.activity-more[open] .activity-more-toggle{background:#E5F6F2;color:#16856F}
.activity-more-toggle:after{content:""}
.activity-more-content{padding:0 18px 18px}
.activity-more-content>.card{box-shadow:none;border:1px solid #E4EBF2;border-radius:13px;margin-top:16px!important}
.activity-more-content .table-wrap{max-height:460px;overflow:auto}
.activity-more-content table{min-width:760px}
@media(max-width:700px){
 .activity-more>summary{padding:15px;align-items:flex-start}
 .activity-more-toggle{font-size:11px;padding:8px 10px}
 .activity-more-content{padding:0 10px 12px}
}

.activity-more .less-label{display:none}.activity-more[open] .more-label{display:none}.activity-more[open] .less-label{display:inline}


/* Sidebar teacher profile shortcut */
.teacher-mini-profile-link{color:inherit;text-decoration:none;cursor:pointer;transition:background .18s ease,border-color .18s ease,transform .18s ease}
.teacher-mini-profile-link:hover{background:rgba(67,181,160,.15);border-color:rgba(67,181,160,.28);transform:translateY(-1px)}
.teacher-mini-profile-link:focus-visible{outline:2px solid #72cebc;outline-offset:3px}
.teacher-mini-profile-link .teacher-avatar{overflow:hidden;flex:0 0 38px}
.teacher-mini-profile-link .teacher-avatar img{width:100%;height:100%;display:block;object-fit:cover;border-radius:50%}
.teacher-mini-profile-link .teacher-mini-info{flex:1}
.teacher-mini-profile-link .teacher-mini-role{white-space:nowrap}
.teacher-mini-edit{font-size:13px;color:#72cebc;flex:0 0 auto}

/* Teacher profile shortcut */
.teacher-profile-link{display:flex;align-items:center;gap:10px;color:inherit;text-decoration:none;border-radius:14px;padding:5px 8px;transition:background .18s ease}
.teacher-profile-link:hover{background:#f0f5fa}
.top-avatar{overflow:hidden}
.top-avatar img{width:100%;height:100%;object-fit:cover;border-radius:50%;display:block}
.profile-edit-icon{font-size:14px;color:#66819a;margin-left:2px}

/* Teacher Activities page - polished activity builder and expandable library */
/* Compact activity workspace: less vertical stacking, tighter form and card-based library. */
.activity-builder,.activity-manage-card{overflow:hidden;border:1px solid #e5eaf2;border-radius:15px;box-shadow:0 5px 18px rgba(25,45,80,.045)}
.activity-builder-heading{display:flex;align-items:center;gap:13px;padding:17px 21px;background:#f7f9fd;border-bottom:1px solid #e8edf4}
.activity-builder-icon{width:42px;height:42px;flex:0 0 42px;border-radius:12px;display:grid;place-items:center;background:#e8efff;color:#3159a5;font-size:21px}
.activity-builder-titlegroup{min-width:0;flex:1}.activity-eyebrow{font-size:9px;font-weight:800;letter-spacing:1.1px;color:#5270a5;margin-bottom:3px}.activity-builder-titlegroup h2{font-size:18px;line-height:1.2;margin:0;color:#172b4d;font-weight:800}.activity-builder-titlegroup p{font-size:12px;line-height:1.4;color:#718096;margin:4px 0 0}
.activity-builder-tag{white-space:nowrap;padding:6px 10px;border:1px solid #dce6f7;background:#fff;border-radius:30px;color:#526783;font-size:10px;font-weight:700}.activity-builder-tag span{display:inline-block;width:6px;height:6px;border-radius:50%;background:#35a477;margin-right:5px}
.activity-builder-body{padding:17px 21px 19px!important}.activity-create-form{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px 14px}.activity-form-section-title{grid-column:1/-1;display:flex;align-items:center;gap:9px;padding:0;margin:3px 0 0}.activity-form-section-title>span{width:23px;height:23px;border-radius:7px;background:#edf3ff;color:#315da8;display:grid;place-items:center;font-size:10px;font-weight:800}.activity-form-section-title strong{display:block;font-size:12px;color:#263b5b}.activity-form-section-title small{display:inline;margin-left:7px;color:#8793a5;font-size:10px}.activity-create-form .form-group{min-width:0;margin:0}.activity-create-form .form-group label{display:block;font-size:11px;font-weight:700;color:#34445e;margin-bottom:5px}.activity-create-form input:not([type=checkbox]),.activity-create-form select,.activity-create-form textarea{width:100%;min-height:37px;padding:8px 10px;border:1px solid #dce3ed;border-radius:8px;background:#fff;color:#26364e;font-size:12px;box-sizing:border-box}.activity-create-form textarea{resize:vertical;line-height:1.45}.activity-create-form input:focus,.activity-create-form select:focus,.activity-create-form textarea:focus{outline:none;border-color:#7295d5;box-shadow:0 0 0 2px rgba(70,115,190,.10)}.activity-create-form .form-group small{display:block;color:#8290a3;font-size:10px;line-height:1.4;margin-top:5px}.activity-description-field,.activity-question-field{grid-column:1/-1}.activity-description-field textarea{min-height:55px}.activity-question-field textarea{min-height:145px;font-family:ui-monospace,SFMono-Regular,Consolas,monospace;font-size:11px;background:#fbfcfe}.activity-publish-options{padding:9px 12px;border:1px solid #e5eaf2;border-radius:9px;background:#f8faff}.activity-publish-options label{font-size:11px!important;color:#43536b!important;margin:0!important}.activity-publish-options input{accent-color:#315da8}.activity-form-actions{padding-top:0}.activity-form-actions .btn-primary{min-height:37px;padding:0 16px;border-radius:8px;font-size:12px;font-weight:700}
.activity-manage-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:15px 19px;border-bottom:1px solid #edf0f5}.activity-library-count{padding:6px 10px;border-radius:9px;background:#f1f5fb;color:#233b60;font-size:13px;font-weight:800;white-space:nowrap}.activity-library-count span{font-size:10px;font-weight:600;color:#718098}.activity-list-viewport{max-height:355px;overflow:hidden;transition:max-height .25s ease;padding:12px}.activity-list-viewport.is-expanded{max-height:4000px;overflow:visible}.activity-cards-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.activity-library-item{min-width:0;border:1px solid #e8edf4;border-radius:11px;padding:11px 12px;background:#fff;display:flex;flex-direction:column;gap:8px}.activity-library-item-top{display:flex;align-items:flex-start;justify-content:space-between;gap:10px}.activity-library-item-title{font-size:12px;font-weight:800;color:#243653;line-height:1.35;overflow-wrap:anywhere}.activity-library-item-category{font-size:10px;color:#8793a5;margin-top:3px}.activity-library-item-meta{display:flex;align-items:center;flex-wrap:wrap;gap:5px}.activity-library-chip{display:inline-flex;align-items:center;padding:4px 7px;border-radius:6px;background:#f4f6fa;color:#5d6b80;font-size:9px;font-weight:700}.activity-library-chip.status-live{background:#eaf7ef;color:#237a49}.activity-library-chip.status-off{background:#fff4e5;color:#9b6417}.activity-library-item-bottom{display:flex;align-items:center;justify-content:space-between;gap:8px;padding-top:7px;border-top:1px solid #f0f2f6}.activity-library-date{font-size:9px;color:#8994a5}.activity-library-actions{display:flex;align-items:center;gap:5px}.activity-library-actions .btn{min-height:27px;padding:3px 9px;font-size:10px;border-radius:6px}.activity-list-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 16px;border-top:1px solid #edf0f5;background:#fbfcfe;color:#8591a3;font-size:10px}.activity-show-toggle{border:0;background:transparent;color:#315da8;font-size:11px;font-weight:800;cursor:pointer;padding:6px 8px;border-radius:7px}.activity-show-toggle:hover{background:#edf3ff}.activity-show-toggle span{display:inline-block;margin-left:5px;transition:transform .2s}.activity-show-toggle[aria-expanded=true] span{transform:rotate(180deg)}
@media(max-width:850px){.activity-create-form{grid-template-columns:repeat(2,minmax(0,1fr))}.activity-cards-grid{grid-template-columns:1fr}}
@media(max-width:600px){.activity-builder-heading{padding:14px;align-items:flex-start;gap:10px;flex-wrap:wrap}.activity-builder-icon{width:37px;height:37px;flex-basis:37px}.activity-builder-titlegroup h2{font-size:16px}.activity-builder-tag{margin-left:47px}.activity-builder-body{padding:14px!important}.activity-create-form{grid-template-columns:1fr;gap:11px}.activity-create-form .form-group,.activity-form-section-title,.activity-publish-options,.activity-form-actions{grid-column:1/-1!important}.activity-form-section-title small{display:block;margin:2px 0 0}.activity-manage-heading{padding:13px;align-items:flex-start}.activity-library-count{font-size:11px}.activity-list-viewport{padding:9px;max-height:390px}.activity-list-footer{align-items:center}.activity-question-field textarea{min-height:125px}}



/* Stacked activity-builder redesign: intentionally avoids the crowded horizontal header row. */
.activity-builder-heading-stacked{
    display:flex!important; flex-direction:column!important; align-items:flex-start!important;
    justify-content:flex-start!important; gap:7px!important; padding:24px 26px 21px!important;
    background:linear-gradient(135deg,#f7f9ff 0%,#ffffff 76%); border-bottom:1px solid #e8edf5;
}
.activity-builder-mark{
    width:44px;height:44px;display:grid;place-items:center;border-radius:13px;
    background:#e8efff;color:#3159a5;font-size:22px;margin-bottom:5px;
    box-shadow:inset 0 0 0 1px rgba(49,89,165,.07);
}
.activity-builder-heading-stacked .activity-eyebrow{margin:0;font-size:10px;letter-spacing:1.35px;color:#5874a5}
.activity-builder-heading-stacked h2{margin:0;font-size:23px;line-height:1.25;font-weight:800;letter-spacing:-.35px;color:#172b4d}
.activity-builder-heading-stacked p{max-width:620px;margin:1px 0 5px;font-size:13px;line-height:1.65;color:#718096}
.activity-builder-heading-stacked .activity-builder-tag{margin:0;display:inline-flex;align-items:center;padding:6px 11px;background:#fff;border-color:#dfe7f2;font-size:10px}
.activity-builder-body{padding:22px 26px 24px!important}
.activity-create-form{grid-template-columns:repeat(2,minmax(0,1fr));gap:17px 18px}
.activity-form-section-title{padding:11px 13px;margin:4px 0 0;background:#f7f9fc;border:1px solid #e9eef5;border-radius:10px;align-items:flex-start}
.activity-form-section-title>span{width:25px;height:25px;flex:0 0 25px;border-radius:8px;font-size:10px}
.activity-form-section-title strong{font-size:13px;line-height:1.35}
.activity-form-section-title small{display:block;margin:3px 0 0;font-size:11px;line-height:1.45;color:#8491a3}
.activity-create-form .form-group label{font-size:12px;margin-bottom:7px;color:#34445e}
.activity-create-form input:not([type=checkbox]),.activity-create-form select{min-height:43px;padding:10px 12px;border-radius:9px;font-size:13px}
.activity-create-form textarea{padding:11px 12px;border-radius:9px;font-size:13px}
.activity-description-field,.activity-question-field{grid-column:1/-1}
.activity-description-field textarea{min-height:88px}
.activity-question-field textarea{min-height:205px;padding:14px;background:#fbfcff;font-size:12px;line-height:1.6}
.activity-create-form .form-group small{font-size:11px;line-height:1.55;margin-top:7px}
.activity-publish-options{display:flex!important;flex-direction:column;align-items:flex-start;gap:12px!important;padding:15px 17px;background:#f8faff;border-radius:10px}
.activity-publish-options label{display:flex!important;align-items:center;gap:10px!important;font-size:12px!important}
.activity-publish-options input{width:16px;height:16px}
.activity-form-actions{display:flex!important;align-items:center;gap:10px!important;padding-top:4px}
.activity-form-actions .btn-primary{min-height:42px;padding:0 19px;border-radius:9px;font-size:13px}
@media(max-width:700px){
 .activity-builder-heading-stacked{padding:19px 17px 17px!important}
 .activity-builder-heading-stacked h2{font-size:20px}
 .activity-builder-heading-stacked p{font-size:12px}
 .activity-builder-body{padding:17px!important}
 .activity-create-form{grid-template-columns:1fr;gap:13px}
 .activity-create-form .form-group,.activity-form-section-title,.activity-publish-options,.activity-form-actions{grid-column:1/-1!important}
 .activity-question-field textarea{min-height:175px}
 .activity-form-actions{align-items:stretch!important;flex-direction:column}
 .activity-form-actions .btn{width:100%;justify-content:center}
}


/* Games overview — compact, responsive teacher workspace */
.games-page{display:flex;flex-direction:column;gap:22px;min-width:0}
.games-page-heading{display:flex;align-items:center;justify-content:space-between;gap:18px;padding:25px 28px;background:linear-gradient(120deg,#f5f8ff 0%,#fff 76%);border:1px solid #e5ebf4;border-radius:17px}
.games-heading-copy{min-width:0}.games-eyebrow,.games-section-kicker{display:block;color:#5575a8;font-size:10px;font-weight:800;letter-spacing:1.25px}
.games-page-heading h1{margin:6px 0 5px;color:#172b4d;font-size:25px;line-height:1.2;font-weight:800;letter-spacing:-.45px}
.games-page-heading p{max-width:680px;margin:0;color:#718096;font-size:13px;line-height:1.6}
.games-heading-mark{width:54px;height:54px;flex:0 0 54px;display:grid;place-items:center;border-radius:16px;background:#e9efff;font-size:27px}
.games-summary-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px}
.games-summary-card{display:flex;align-items:flex-start;gap:12px;min-width:0;padding:17px 16px;background:#fff;border:1px solid #e7edf4;border-radius:13px;box-shadow:0 3px 12px rgba(25,45,80,.035)}
.games-summary-icon{width:39px;height:39px;flex:0 0 39px;display:grid;place-items:center;border-radius:11px;font-size:18px}
.games-icon-blue{background:#eaf1ff}.games-icon-violet{background:#f0edff}.games-icon-orange{background:#fff2e5}.games-icon-green{background:#e9f7ef}
.games-summary-content{display:flex;flex-direction:column;gap:3px;min-width:0}
.games-summary-content>span{color:#718096;font-size:10px;font-weight:700;line-height:1.35}
.games-summary-content strong{color:#1b3151;font-size:23px;line-height:1.2;font-weight:800}
.games-summary-content small{color:#95a0af;font-size:9px;line-height:1.4}
.games-feature-card{display:flex;align-items:center;gap:17px;padding:20px 22px;border:1px solid #dfe9f6;border-radius:15px;background:linear-gradient(105deg,#f6f9ff 0%,#fff 78%);box-shadow:0 3px 12px rgba(25,45,80,.025)}
.games-feature-icon{width:50px;height:50px;flex:0 0 50px;display:grid;place-items:center;border-radius:14px;background:#e7efff;font-size:25px}
.games-feature-copy{flex:1;min-width:0}.games-feature-copy h2{margin:4px 0 4px;color:#1d3558;font-size:17px;font-weight:800}
.games-feature-copy p{margin:0;color:#718096;font-size:12px;line-height:1.55}
.games-feature-status{display:inline-flex;align-items:center;gap:7px;white-space:nowrap;padding:8px 11px;border:1px solid #d5ebdc;border-radius:30px;background:#f1faf4;color:#28764a;font-size:10px;font-weight:800}
.games-feature-status span{width:7px;height:7px;border-radius:50%;background:#36a66a}
.games-section,.games-record-section{min-width:0;padding:20px;background:#fff;border:1px solid #e7edf4;border-radius:15px;box-shadow:0 3px 12px rgba(25,45,80,.03)}
.games-section-heading,.games-record-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:16px}
.games-section-heading h2,.games-record-heading h2{margin:4px 0 4px;color:#1b3151;font-size:18px;font-weight:800;letter-spacing:-.2px}
.games-section-heading p,.games-record-heading p{margin:0;color:#8290a3;font-size:11px;line-height:1.5}
.games-roadmap-count{display:flex;align-items:baseline;gap:5px;white-space:nowrap;padding:8px 11px;border-radius:9px;background:#f3f6fb;color:#6e7e94}
.games-roadmap-count strong{color:#284c82;font-size:18px;font-weight:800}.games-roadmap-count span{font-size:10px;font-weight:700}
.games-roadmap-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
.games-roadmap-card{display:flex;flex-direction:column;min-width:0;min-height:160px;padding:13px;border:1px solid #e9edf3;border-radius:11px;background:#fff}
.games-roadmap-card.is-available{border-color:#cfe8d8;background:linear-gradient(145deg,#f4fbf6,#fff 75%)}
.games-roadmap-top{display:flex;align-items:center;justify-content:space-between;margin-bottom:10px}
.games-week-label{color:#8492a5;font-size:9px;font-weight:800;letter-spacing:.7px}
.games-roadmap-icon{width:29px;height:29px;display:grid;place-items:center;border-radius:8px;background:#f1f4f9;font-size:15px}
.games-roadmap-card.is-available .games-roadmap-icon{background:#e5f5e9}
.games-roadmap-card h3{margin:0 0 5px;color:#263b5b;font-size:12px;line-height:1.35;font-weight:800}
.games-roadmap-card p{margin:0 0 12px;color:#8491a2;font-size:10px;line-height:1.5}
.games-roadmap-bottom{display:flex;align-items:flex-end;justify-content:space-between;gap:6px;margin-top:auto;padding-top:9px;border-top:1px solid #edf0f4}
.games-focus{color:#8793a4;font-size:9px;line-height:1.35}
.games-status{flex:0 0 auto;padding:4px 7px;border-radius:20px;font-size:9px;font-weight:800}
.status-available{background:#e8f6ed;color:#28764a}.status-planned{background:#f1f3f6;color:#788596}
.games-record-heading{align-items:center;margin-bottom:14px}
.games-record-count{flex:0 0 auto;padding:6px 9px;border-radius:8px;background:#f2f5fa;color:#526783;font-size:10px;font-weight:800;white-space:nowrap}
.games-table-wrap{width:100%;overflow-x:auto;border:1px solid #edf0f4;border-radius:10px}
.games-data-table{width:100%;min-width:700px;border-collapse:collapse;text-align:left}
.games-data-table thead th{padding:11px 13px;background:#f7f9fc;color:#78879a;font-size:9px;font-weight:800;letter-spacing:.55px;text-transform:uppercase;white-space:nowrap;border-bottom:1px solid #e9edf3}
.games-data-table tbody td{padding:12px 13px;color:#53647b;font-size:11px;vertical-align:middle;border-bottom:1px solid #eff2f6}
.games-data-table tbody tr:last-child td{border-bottom:0}
.games-data-table tbody tr:hover{background:#fbfcfe}
.games-data-table td strong{color:#293e5d;font-weight:800}
.games-data-table td small{display:block;margin-top:3px;color:#97a1af;font-size:9px}
.games-game-name{color:#314969;font-weight:700}
.games-score-total{color:#9aa4b1;font-size:10px}
.games-performance{display:flex;align-items:center;gap:9px;min-width:125px}
.games-performance>strong{min-width:35px;color:#314969;font-size:11px}
.games-progress-track{height:6px;flex:1;overflow:hidden;border-radius:10px;background:#edf1f6}
.games-progress-track i{display:block;height:100%;border-radius:10px;background:#5a8acb}
.games-empty-state{display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:150px;padding:22px;text-align:center}
.games-empty-state>div{width:42px;height:42px;display:grid;place-items:center;margin-bottom:9px;border-radius:13px;background:#f1f5fb;font-size:20px}
.games-empty-state strong{color:#334966;font-size:13px;font-weight:800}
.games-empty-state p{max-width:420px;margin:5px 0 0;color:#8b97a7;font-size:11px;line-height:1.55}
.games-attempts-panel{overflow:hidden;border:1px solid #e7edf4;border-radius:14px;background:#fff}
.games-attempts-panel>summary{display:flex;align-items:center;gap:12px;padding:15px 17px;cursor:pointer;list-style:none}
.games-attempts-panel>summary::-webkit-details-marker{display:none}
.games-attempts-symbol{width:37px;height:37px;flex:0 0 37px;display:grid;place-items:center;border-radius:10px;background:#f1f4fa;font-size:17px}
.games-attempts-copy{display:flex;flex:1;flex-direction:column;gap:3px;min-width:0}
.games-attempts-copy strong{color:#293e5d;font-size:12px;font-weight:800}
.games-attempts-copy small{color:#8b97a7;font-size:10px;line-height:1.4}
.games-expand-label{color:#416ca8;font-size:10px;font-weight:800;white-space:nowrap}
.games-attempts-panel[open] .games-expand-label{font-size:0}
.games-attempts-panel[open] .games-expand-label:after{content:"Hide records";font-size:10px}
.games-attempts-panel .games-table-wrap{margin:0 15px 15px;width:calc(100% - 30px)}
.games-empty-compact{min-height:125px}
.games-attempt-type{display:inline-flex;padding:5px 8px;border-radius:7px;background:#eef3fb;color:#496b9d;font-size:10px;font-weight:800}
@media(max-width:1050px){.games-summary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.games-roadmap-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:650px){
 .games-page{gap:15px}.games-page-heading{padding:19px 17px;border-radius:13px}.games-page-heading h1{font-size:21px}.games-page-heading p{font-size:11px}.games-heading-mark{width:43px;height:43px;flex-basis:43px;font-size:22px}
 .games-summary-grid{gap:8px}.games-summary-card{gap:9px;padding:12px 10px}.games-summary-icon{width:32px;height:32px;flex-basis:32px;font-size:15px}.games-summary-content>span{font-size:9px}.games-summary-content strong{font-size:19px}.games-summary-content small{font-size:8px}
 .games-feature-card{align-items:flex-start;flex-wrap:wrap;padding:15px;gap:11px}.games-feature-icon{width:41px;height:41px;flex-basis:41px;font-size:21px}.games-feature-copy{flex:1 1 calc(100% - 55px)}.games-feature-status{margin-left:52px;font-size:9px}
 .games-section,.games-record-section{padding:14px;border-radius:12px}.games-section-heading h2,.games-record-heading h2{font-size:16px}.games-section-heading p,.games-record-heading p{font-size:10px}.games-roadmap-count{padding:6px 8px}.games-roadmap-count strong{font-size:15px}.games-roadmap-count span{font-size:9px}
 .games-roadmap-grid{gap:8px}.games-roadmap-card{min-height:170px;padding:10px}.games-roadmap-card h3{font-size:11px}.games-roadmap-card p{font-size:9px}.games-focus{font-size:8px}.games-status{font-size:8px;padding:4px 6px}
 .games-attempts-panel>summary{gap:8px;padding:13px 11px}.games-attempts-symbol{width:32px;height:32px;flex-basis:32px}.games-attempts-copy strong{font-size:10px}.games-attempts-copy small{font-size:9px}.games-attempts-panel .games-record-count{display:none}.games-expand-label{font-size:9px}
}
@media(max-width:390px){.games-roadmap-grid{grid-template-columns:1fr}.games-roadmap-card{min-height:0}.games-roadmap-card p{margin-bottom:9px}}

        
       .logout-confirm-overlay {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 999999;
    background: rgba(12, 22, 42, 0.58);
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
    border: 1px solid #e5eaf2;
    border-radius: 18px;
    text-align: center;
    box-shadow: 0 18px 55px rgba(15, 32, 60, 0.18);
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
    background: #edf2fa;
    color: #263f68;
    font-size: 27px;
}

.logout-confirm-box h3 {
    margin: 0 0 10px;
    color: #1e3152;
    font-size: 21px;
    font-weight: 700;
}

.logout-confirm-box p {
    margin: 0;
    color: #778397;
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
    background: #eef1f6;
    color: #526078;
}

.logout-cancel-btn:hover {
    background: #e1e7f0;
}

.logout-yes-btn {
    background: #263f68;
    color: #ffffff;
}

.logout-yes-btn:hover {
    background: #1b3053;
    box-shadow: 0 4px 12px rgba(38, 63, 104, 0.22);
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
            <button type="button" class="logout-cancel-btn" onclick="closeLogoutConfirmation()">
                Cancel
            </button>

            <button type="button" class="logout-yes-btn" id="confirmLogoutBtn">
                Log Out
            </button>
        </div>
    </div>
</div>
<body>


<!--
|--------------------------------------------------------------------------
| SIDEBAR
|--------------------------------------------------------------------------
-->

<aside
    class="sidebar"
    id="sidebar"
>

    <div class="brand">

        <div class="brand-row">

            <div class="brand-icon">
                🎓
            </div>

            <div>

                <div class="brand-title">
                    GLAME
                </div>

                <div class="brand-subtitle">
                    Games • Lessons • Activities<br>
                    Measure • Explore
                </div>

            </div>

        </div>

    </div>


    <div class="sidebar-section">
        Teacher Workspace
    </div>


    <nav class="nav">

        <a
            href="teacher.php?tab=overview"
            class="nav-link <?= $activeTab === "overview" ? "active" : "" ?>"
        >

            <span class="nav-icon">📊</span>

            <span>Overview</span>

        </a>




        <a href="teacher.php?tab=session_access" class="nav-link <?= $activeTab === "session_access" ? "active" : "" ?>">
            <span class="nav-icon">🔐</span>
            <span>GLAME Session Access</span>
        </a>

        <a
            href="teacher_students.php"
            class="nav-link <?= $activeTab === "students" ? "active" : "" ?>"
        >

            <span class="nav-icon">👨‍🎓</span>

            <span>Manage Students</span>

        </a>


    <div class="sidebar-section">
        Student Overview
    </div>
        
                <a href="teacher.php?tab=student_progress" class="nav-link <?= $activeTab === "student_progress" ? "active" : "" ?>">
            <span class="nav-icon">📈</span>
            <span>Student Progress</span>
        </a>

        <a
            href="teacher.php?tab=games"
            class="nav-link <?= $activeTab === "games" ? "active" : "" ?>"
        >

            <span class="nav-icon">🎮</span>

            <span>Games Overview</span>

        </a>
        
                <a
            href="teacher.php?tab=content"
            class="nav-link <?= $activeTab === "content" ? "active" : "" ?>"
        >

            <span class="nav-icon">📚</span>

            <span>Lesson Management</span>

        </a>
        
                <a
            href="teacher.php?tab=activities"
            class="nav-link <?= $activeTab === "activities" ? "active" : "" ?>"
        >
            <span class="nav-icon">📝</span>
            <span>Student Activities</span>
        </a>


        <a href="teacher.php?tab=measure" class="nav-link <?= $activeTab === "measure" ? "active" : "" ?>">
            <span class="nav-icon">📏</span>
            <span>Measure Tracking</span>
        </a>

        <a
            href="teacher.php?tab=investigations"
            class="nav-link <?= $activeTab === "investigations" ? "active" : "" ?>"
        >

            <span class="nav-icon">🔬</span>

            <span>Explore Overview</span>

        </a>


        <div class="sidebar-section">
            Learning Content
        </div>





        <a
            href="teacher.php?tab=share"
            class="nav-link <?= $activeTab === "share" ? "active" : "" ?>"
        >

            <span class="nav-icon">🔗</span>

            <span>Share</span>

        </a>


        <div class="sidebar-section">
            Administration
        </div>


        <a
            href="teacher.php?tab=settings"
            class="nav-link <?= $activeTab === "settings" ? "active" : "" ?>"
        >

            <span class="nav-icon">⚙️</span>

            <span>Settings</span>

        </a>


<a href="logout.php" class="nav-link" onclick="return showLogoutConfirmation(event, this);">
    <span class="nav-icon">🚪</span>
    <span>Logout</span>
</a>
    </nav>


    <div class="sidebar-footer">

        <a class="teacher-mini teacher-mini-profile-link" href="teacher_profile.php"
           title="Open teacher profile settings" aria-label="Open teacher profile settings">

            <div class="teacher-avatar">
                <?php if (!empty($teacherProfilePhoto)): ?>
                    <img src="<?= h($teacherProfilePhoto) ?>" alt="Teacher profile photo">
                <?php else: ?>
                    <?= h(strtoupper(substr($teacherName, 0, 1))) ?>
                <?php endif; ?>
            </div>

            <div class="teacher-mini-info">
                <div class="teacher-mini-name"><?= h($teacherName) ?></div>
                <div class="teacher-mini-role">Teacher Account · Profile Settings</div>
            </div>

            <span class="teacher-mini-edit" aria-hidden="true">⚙</span>

        </a>

    </div>

</aside>


<div
    class="sidebar-overlay"
    id="sidebarOverlay"
    onclick="closeSidebar()"
></div>


<!--
|--------------------------------------------------------------------------
| MAIN
|--------------------------------------------------------------------------
-->

<main class="main">


    <!-- TOPBAR -->

    <header class="topbar">

        <div class="topbar-left">

            <button
                class="mobile-menu"
                type="button"
                onclick="toggleSidebar()"
            >
                ☰
            </button>


            <div>

                <div class="top-title">
                    GLAME Teacher Dashboard
                </div>

                <div class="top-subtitle">
                    Monitor learning, manage lessons, and support students.
                </div>

            </div>

        </div>


        <div class="topbar-right">

            <a class="teacher-top teacher-profile-link" href="teacher_profile.php" title="Open teacher profile settings" aria-label="Open teacher profile settings">
                <div class="top-avatar">
                    <?php if (!empty($teacherProfilePhoto)): ?>
                        <img src="<?= h($teacherProfilePhoto) ?>" alt="Teacher profile photo">
                    <?php else: ?>
                        <?= h(strtoupper(substr($teacherName, 0, 1))) ?>
                    <?php endif; ?>
                </div>
                <div>
                    <div class="top-name"><?= h($teacherName) ?></div>
                    <div class="top-role">Teacher · Profile settings</div>
                </div>
                <span class="profile-edit-icon" aria-hidden="true">⚙</span>
            </a>

        </div>

    </header>


<?php if (!$isUnlocked): ?>

    <!--
    |--------------------------------------------------------------------------
    | LOCKED DASHBOARD
    |--------------------------------------------------------------------------
    -->

    <section class="lock-screen">

        <div class="lock-card">

            <div class="lock-icon">
                🔒
            </div>

            <h2>
                Teacher Dashboard Locked
            </h2>

            <p>
                Enter your teacher PIN to access student progress,
                lessons, games, investigations, and dashboard settings.
            </p>


            <?php if ($errorMessage !== ""): ?>

                <div class="alert alert-error">
                    <?= h($errorMessage) ?>
                </div>

            <?php endif; ?>


            <form method="POST">

                <div
                    class="form-group"
                    style="text-align:left;"
                >

                    <label class="form-label">
                        Teacher PIN
                    </label>

                    <input
                        type="password"
                        name="teacher_pin"
                        class="form-control"
                        placeholder="Enter teacher PIN"
                        required
                        autofocus
                    >

                </div>


                <button
                    type="submit"
                    name="unlock_dashboard"
                    class="btn btn-primary"
                    style="width:100%;"
                >

                    🔓 Unlock Dashboard

                </button>

            </form>


            <div
                style="
                    margin-top:16px;
                    font-size:11px;
                    color:#94A3B8;
                "
            >
                Teacher security is enabled for this session.
            </div>

        </div>

    </section>


<?php else: ?>


    <!--
    |--------------------------------------------------------------------------
    | CONTENT
    |--------------------------------------------------------------------------
    -->

    <section class="content">


        <?php if ($successMessage !== ""): ?>

            <div class="alert alert-success">
                ✅ <?= h($successMessage) ?>
            </div>

        <?php endif; ?>


        <?php if ($errorMessage !== ""): ?>

            <div class="alert alert-error">
                ⚠️ <?= h($errorMessage) ?>
            </div>

        <?php endif; ?>


        <!--
        |--------------------------------------------------------------------------
        | OVERVIEW
        |--------------------------------------------------------------------------
        -->

        <?php if ($activeTab === "session_access"): ?>
            <div class="page-header">
                <div>
                    <h1>GLAME Session Access</h1>
                    <p>Unlock or lock each complete session. One setting controls Games, Lessons, Activities, Measure, and Investigate for your students.</p>
                </div>
            </div>
            <div class="card" style="margin-bottom:22px;">
                <div class="card-body">
                    <div style="display:flex;gap:12px;align-items:flex-start;background:#f3f7fb;border:1px solid #dce5ee;padding:16px;border-radius:12px;margin-bottom:18px;">
                        <span style="font-size:24px;">ℹ️</span>
                        <div><strong>How session access works</strong><p style="margin:5px 0 0;color:#64748b;line-height:1.6;">Sessions start locked. Students cannot open a locked session, even by entering its page address directly. Unlocking a session makes all five GLAME parts available for that session.</p></div>
                    </div>
                    <?php if (!(bool)($_SESSION["glame_teacher_unlocked"] ?? false)): ?>
                        <p style="color:#a15c00;font-weight:700;">Please unlock your teacher dashboard first before changing session access.</p>
                    <?php endif; ?>
                    <form method="post" action="teacher.php?tab=session_access">
                        <input type="hidden" name="glame_session_access_csrf" value="<?= h($sessionAccessCsrf) ?>">
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:14px;">
                        <?php
                        $glameSessionTitles = [1=>"The Case of the Different Rulers",2=>"Thumb–Index Finger Span vs. Ruler",3=>"Bigger Means Heavier?",4=>"Which Stone Takes Up More Space?",5=>"How Fast Does Hot Water Cool?",6=>"Whose Measurement Can We Trust?",7=>"Measuring and Comparing Plant Heights",8=>"My Investigation Report"];
                        for ($sessionNo = 1; $sessionNo <= 8; $sessionNo++):
                            $sessionOpen = !empty($teacherSessionAccess[$sessionNo]);
                        ?>
                            <label style="display:flex;align-items:center;gap:12px;padding:16px;border:1px solid #dce5ee;border-radius:13px;background:#fff;cursor:pointer;">
                                <input type="checkbox" name="session_<?= $sessionNo ?>" value="1" <?= $sessionOpen ? "checked" : "" ?> <?= !(bool)($_SESSION["glame_teacher_unlocked"] ?? false) ? "disabled" : "" ?> style="width:20px;height:20px;accent-color:#218d87;">
                                <span style="flex:1;min-width:0;"><strong>Session <?= $sessionNo ?></strong><span style="display:block;color:#64748b;font-size:13px;margin-top:4px;"><?= h($glameSessionTitles[$sessionNo]) ?></span></span>
                                <span style="font-size:12px;font-weight:800;padding:6px 9px;border-radius:20px;background:<?= $sessionOpen ? "#e7f7ef;color:#18794e" : "#fff2e7;color:#a15c00" ?>;"> <?= $sessionOpen ? "UNLOCKED" : "LOCKED" ?> </span>
                            </label>
                        <?php endfor; ?>
                        </div>
                        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:20px;align-items:center;">
                            <button type="submit" name="save_glame_session_access" value="1" class="btn btn-primary" <?= !(bool)($_SESSION["glame_teacher_unlocked"] ?? false) ? "disabled" : "" ?>>Save Session Access</button>
                            <span style="color:#64748b;font-size:13px;">Checked = unlocked · Unchecked = locked</span>
                        </div>
                    </form>
                </div>
            </div>

        <?php elseif ($activeTab === "student_progress"): ?>
            <?php
                $moduleDefinitions = [
                    "Games" => ["key" => "games_done", "icon" => "🎮", "color" => "#3987D7"],
                    "Lessons" => ["key" => "lessons_done", "icon" => "📚", "color" => "#7A67D8"],
                    "Activities" => ["key" => "activities_done", "icon" => "📝", "color" => "#E39A38"],
                    "Measure" => ["key" => "measure_done", "icon" => "📏", "color" => "#20A58A"],
                    "Explore" => ["key" => "explore_done", "icon" => "🔬", "color" => "#D66A9A"]
                ];
                $moduleTotals = [];
                $moduleRates = [];
                $totalCompletedStages = 0;
                foreach ($moduleDefinitions as $moduleName => $moduleInfo) {
                    $completed = 0;
                    foreach ($teacherStudentProgressRows as $studentProgress) {
                        $completed += (int)($studentProgress[$moduleInfo["key"]] ?? 0);
                    }
                    $moduleTotals[$moduleName] = $completed;
                    $moduleRates[$moduleName] = count($teacherStudentProgressRows) > 0
                        ? round(($completed / (count($teacherStudentProgressRows) * 8)) * 100, 1) : 0;
                    $totalCompletedStages += $completed;
                }
                $totalPossibleStages = count($teacherStudentProgressRows) * 40;
                $overallCompletion = $totalPossibleStages > 0
                    ? round(($totalCompletedStages / $totalPossibleStages) * 100, 1) : 0;
                // games.php writes the same completed play to both tables; prefer the
                // detailed attempt table so the headline count does not double-count it.
                $gameRecordCount = count($teacherGameAttemptRows) > 0
                    ? count($teacherGameAttemptRows) : count($teacherGameRows);
                $lessonRecordCount = count($teacherLessonRows) + count($teacherQuickCheckRows);
                $activityRecordCount = count($teacherActivityItemRows);
                $measureRecordCount = count($teacherMeasurementRows) + count($teacherDataTableRows);
                $exploreRecordCount = count($teacherJournalRows) + count($teacherExploreSubmissionRows);
            ?>
            <div class="page-header">
                <div>
                    <h1>Student Progress</h1>
                    <p>A complete view of student participation and saved learning records across Games, Lessons, Activities, Measure, and Explore.</p>
                </div>
                <a href="teacher.php?tab=overview" class="btn btn-light">Back to Overview</a>
            </div>

            <div class="stats-grid progress-overview-stats">
                <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Assigned Students</div><div class="stat-value"><?= numberFormat(count($teacherStudentProgressRows)) ?></div><div class="progress-stat-note">Students linked to your account</div></div><div class="stat-icon stat-blue">👨‍🎓</div></div></div>
                <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Overall Completion</div><div class="stat-value"><?= numberFormat($overallCompletion) ?>%</div><div class="progress-stat-note"><?= numberFormat($totalCompletedStages) ?> of <?= numberFormat($totalPossibleStages) ?> stages completed</div></div><div class="stat-icon stat-green">📈</div></div></div>
                <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Games Records</div><div class="stat-value"><?= numberFormat($gameRecordCount) ?></div><div class="progress-stat-note">Saved game attempts</div></div><div class="stat-icon stat-blue">🎮</div></div></div>
                <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Lessons Records</div><div class="stat-value"><?= numberFormat($lessonRecordCount) ?></div><div class="progress-stat-note">Lesson and quick-check records</div></div><div class="stat-icon stat-orange">📚</div></div></div>
                <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Activities Records</div><div class="stat-value"><?= numberFormat($activityRecordCount) ?></div><div class="progress-stat-note">Saved activity answers</div></div><div class="stat-icon stat-green">📝</div></div></div>
            </div>

            <div class="progress-analytics-grid">
                <div class="card progress-chart-card">
                    <div class="card-header">
                        <div><div class="card-title">GLAME Completion Analytics</div><div class="card-subtitle">Completion rate by learning area, based on saved stage records for up to eight sessions per student.</div></div>
                        <span class="progress-chart-tag">Class performance</span>
                    </div>
                    <div class="progress-chart-body">
                        <?php if ($teacherStudentProgressRows): ?>
                            <?php foreach ($moduleDefinitions as $moduleName => $moduleInfo): ?>
                                <div class="module-chart-row">
                                    <div class="module-chart-label"><span class="module-chart-icon"><?= $moduleInfo["icon"] ?></span><strong><?= h($moduleName) ?></strong><span><?= numberFormat($moduleTotals[$moduleName]) ?>/<?= numberFormat(count($teacherStudentProgressRows) * 8) ?></span></div>
                                    <div class="module-chart-track"><div class="module-chart-fill" style="width:<?= max(0,min(100,$moduleRates[$moduleName])) ?>%;background:<?= h($moduleInfo["color"]) ?>;"></div></div>
                                    <strong class="module-chart-percent"><?= numberFormat($moduleRates[$moduleName]) ?>%</strong>
                                </div>
                            <?php endforeach; ?>
                            <div class="chart-footnote">The chart uses the five GLAME stage completion counts stored in <code>glame_step_progress</code>. Detailed saved work is listed below for each learning area.</div>
                        <?php else: ?>
                            <div class="empty"><div class="empty-icon">📊</div><div class="empty-title">No class progress to chart yet</div><div class="empty-text">Assigned students and their stage completion records will appear here as they begin GLAME.</div></div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card progress-health-card">
                    <div class="card-header"><div><div class="card-title">Learning Records</div><div class="card-subtitle">Saved evidence across the five learning areas.</div></div></div>
                    <div class="progress-record-list">
                        <div><span class="record-icon">🎮</span><span><strong>Games</strong><small>Game attempts</small></span><b><?= numberFormat($gameRecordCount) ?></b></div>
                        <div><span class="record-icon">📚</span><span><strong>Lessons</strong><small>Completions and quick checks</small></span><b><?= numberFormat($lessonRecordCount) ?></b></div>
                        <div><span class="record-icon">📝</span><span><strong>Activities</strong><small>Individual answer records</small></span><b><?= numberFormat($activityRecordCount) ?></b></div>
                        <div><span class="record-icon">📏</span><span><strong>Measure</strong><small>Measurements and data tables</small></span><b><?= numberFormat($measureRecordCount) ?></b></div>
                        <div><span class="record-icon">🔬</span><span><strong>Explore</strong><small>Investigations and journals</small></span><b><?= numberFormat($exploreRecordCount) ?></b></div>
                    </div>
                </div>
            </div>

            <div class="card progress-student-card">
                <div class="card-header"><div><div class="card-title">Student-by-Student Progress</div><div class="card-subtitle">Compare each student's completion across all five GLAME learning areas.</div></div></div>
                <?php if ($teacherStudentProgressRows): ?>
                    <div class="table-wrap"><table class="progress-student-table"><thead><tr><th>Student</th><th>Overall</th><th>Games</th><th>Lessons</th><th>Activities</th><th>Measure</th><th>Explore</th><th>Last Activity</th></tr></thead><tbody>
                    <?php foreach ($teacherStudentProgressRows as $progressStudent): ?>
                        <tr>
                            <td><strong><?= h($progressStudent["student_name"] ?? "Student") ?></strong><br><small><?= h($progressStudent["username"] ?? "") ?></small></td>
                            <td><strong><?= numberFormat($progressStudent["completed_steps"]) ?>/40</strong><div class="progress"><div class="progress-bar" style="width:<?= max(0,min(100,(float)$progressStudent["progress_percent"])) ?>%;"></div></div><small><?= numberFormat($progressStudent["progress_percent"]) ?>%</small></td>
                            <?php foreach ($moduleDefinitions as $moduleInfo): ?>
                                <td><strong><?= (int)($progressStudent[$moduleInfo["key"]] ?? 0) ?>/8</strong><div class="mini-progress"><span style="width:<?= max(0,min(100,((int)($progressStudent[$moduleInfo["key"]] ?? 0)/8)*100)) ?>%;background:<?= h($moduleInfo["color"]) ?>;"></span></div></td>
                            <?php endforeach; ?>
                            <td><?= !empty($progressStudent["last_progress_update"]) ? h(date("M j, Y g:i A", strtotime((string)$progressStudent["last_progress_update"]))) : "Not started" ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody></table></div>
                <?php else: ?><div class="empty"><div class="empty-icon">👨‍🎓</div><div class="empty-title">No assigned students found</div><div class="empty-text">Students created or assigned to your teacher account will be shown here.</div></div><?php endif; ?>
            </div>

            <details class="progress-expand-card">
                <summary>
                    <span class="expand-summary-icon">▤</span>
                    <span class="expand-summary-copy"><strong>Detailed learning records</strong><small>Open the saved work for Games, Lessons, Activities, Measure, and Explore.</small></span>
                    <span class="expand-summary-count"><?= numberFormat($gameRecordCount + $lessonRecordCount + $activityRecordCount + $measureRecordCount + $exploreRecordCount) ?> records</span>
                    <span class="expand-summary-action"><span class="when-closed">Show more</span><span class="when-open">Show less</span><b>⌄</b></span>
                </summary>
                <div class="progress-expand-content">
            <div class="progress-module-grid">
                <div class="card progress-module-card">
                    <div class="card-header"><div><div class="card-title">🎮 Games</div><div class="card-subtitle">Game attempts and scores saved by students.</div></div><span class="module-count"><?= numberFormat($gameRecordCount) ?> records</span></div>
                    <?php if ($teacherGameAttemptRows || $teacherGameRows): ?>
                        <div class="table-wrap"><table><thead><tr><th>Student</th><th>Game</th><th>Score</th><th>Result</th><th>Date</th></tr></thead><tbody>
                        <?php if ($teacherGameAttemptRows): foreach ($teacherGameAttemptRows as $record): ?>
                            <tr><td><?= h($record["student_name"] ?? "Student") ?></td><td><?= h($record["attempt_type"] ?? "Game attempt") ?> <small>· Session <?= (int)($record["session_id"] ?? 0) ?></small></td><td><?= numberFormat($record["score"] ?? 0) ?>/<?= numberFormat($record["max_score"] ?? 0) ?></td><td><strong><?= numberFormat($record["percentage"] ?? 0) ?>%</strong></td><td><?= !empty($record["played_at"]) ? h(date("M j, Y",strtotime($record["played_at"]))) : "—" ?></td></tr>
                        <?php endforeach; else: foreach ($teacherGameRows as $record): ?>
                            <tr><td><?= h($record["student_name"] ?? "Student") ?></td><td><?= h($record["activity_name"] ?? "Game") ?></td><td><?= numberFormat($record["score"] ?? 0) ?>/<?= numberFormat($record["total_questions"] ?? 0) ?></td><td><strong><?= numberFormat($record["percentage"] ?? 0) ?>%</strong></td><td><?= !empty($record["completed_at"]) ? h(date("M j, Y",strtotime($record["completed_at"]))) : "—" ?></td></tr>
                        <?php endforeach; endif; ?>
                        </tbody></table></div>
                    <?php else: ?><div class="module-empty">No saved game attempts yet.</div><?php endif; ?>
                </div>

                <div class="card progress-module-card">
                    <div class="card-header"><div><div class="card-title">📚 Lessons</div><div class="card-subtitle">Lesson completion and quick-check performance.</div></div><span class="module-count"><?= numberFormat($lessonRecordCount) ?> records</span></div>
                    <?php if ($teacherLessonRows || $teacherQuickCheckRows): ?>
                        <div class="table-wrap"><table><thead><tr><th>Student</th><th>Lesson / Check</th><th>Status / Score</th><th>Date</th></tr></thead><tbody>
                        <?php foreach ($teacherLessonRows as $record): ?>
                            <tr><td><?= h($record["student_name"] ?? "Student") ?></td><td><?= h($record["lesson_title"] ?? ("Lesson #".(int)$record["lesson_id"])) ?></td><td><span class="badge <?= !empty($record["completed"]) ? "badge-green" : "badge-orange" ?>"><?= !empty($record["completed"]) ? "Completed" : "In progress" ?></span></td><td><?= !empty($record["completed_at"]) ? h(date("M j, Y",strtotime($record["completed_at"]))) : "—" ?></td></tr>
                        <?php endforeach; foreach ($teacherQuickCheckRows as $record): ?>
                            <tr><td><?= h($record["student_name"] ?? "Student") ?></td><td>Session <?= (int)($record["session_id"] ?? 0) ?> quick check</td><td><strong><?= numberFormat($record["score"] ?? 0) ?>/<?= numberFormat($record["max_score"] ?? 0) ?></strong></td><td><?= !empty($record["attempted_at"]) ? h(date("M j, Y",strtotime($record["attempted_at"]))) : "—" ?></td></tr>
                        <?php endforeach; ?>
                        </tbody></table></div>
                    <?php else: ?><div class="module-empty">No lesson completions or quick-check attempts yet.</div><?php endif; ?>
                </div>

                <div class="card progress-module-card">
                    <div class="card-header"><div><div class="card-title">📝 Activities</div><div class="card-subtitle">Student answers, correctness, points, and feedback.</div></div><span class="module-count"><?= numberFormat($activityRecordCount) ?> answers</span></div>
                    <?php if ($teacherActivityItemRows): ?>
                        <div class="table-wrap"><table><thead><tr><th>Student</th><th>Session / Task</th><th>Answer</th><th>Result</th><th>Date</th></tr></thead><tbody>
                        <?php foreach ($teacherActivityItemRows as $record): ?>
                            <tr><td><?= h($record["student_name"] ?? "Student") ?></td><td>S<?= (int)($record["session_id"] ?? 0) ?> · Task <?= (int)($record["task_number"] ?? 0) ?> · Item <?= (int)($record["item_number"] ?? 0) ?></td><td class="answer-cell"><?= h($record["answer_text"] ?? "—") ?></td><td><span class="badge <?= !empty($record["is_correct"]) ? "badge-green" : "badge-orange" ?>"><?= !empty($record["is_correct"]) ? "Correct" : "Needs review" ?></span><small><?= numberFormat($record["points_awarded"] ?? 0) ?> pts</small></td><td><?= !empty($record["attempted_at"]) ? h(date("M j, Y",strtotime($record["attempted_at"]))) : "—" ?></td></tr>
                        <?php endforeach; ?>
                        </tbody></table></div>
                    <?php else: ?><div class="module-empty">No individual activity answers have been saved yet.</div><?php endif; ?>
                </div>

                <div class="card progress-module-card">
                    <div class="card-header"><div><div class="card-title">📏 Measure</div><div class="card-subtitle">Saved measurement readings and student data tables.</div></div><span class="module-count"><?= numberFormat($measureRecordCount) ?> records</span></div>
                    <?php if ($teacherMeasurementRows || $teacherDataTableRows): ?>
                        <div class="table-wrap"><table><thead><tr><th>Student</th><th>Measurement / Table</th><th>Reading / Average</th><th>Accepted</th><th>Date</th></tr></thead><tbody>
                        <?php foreach ($teacherMeasurementRows as $record): ?>
                            <tr><td><?= h($record["student_name"] ?? "Student") ?></td><td><?= h($record["tool_name"] ?? "Measurement") ?> · <?= h($record["object_name"] ?? "") ?></td><td><strong><?= h($record["reading_value"] ?? "—") ?> <?= h($record["unit"] ?? "") ?></strong></td><td><?= isset($record["is_accepted"]) ? (!empty($record["is_accepted"]) ? "Yes" : "No") : "—" ?></td><td><?= !empty($record["measured_at"]) ? h(date("M j, Y",strtotime($record["measured_at"]))) : "—" ?></td></tr>
                        <?php endforeach; foreach ($teacherDataTableRows as $record): ?>
                            <tr><td><?= h($record["student_name"] ?? "Student") ?></td><td><?= h($record["table_title"] ?? "Data table") ?></td><td><strong><?= h($record["average_value"] ?? "—") ?></strong></td><td>Data saved</td><td><?= !empty($record["created_at"]) ? h(date("M j, Y",strtotime($record["created_at"]))) : "—" ?></td></tr>
                        <?php endforeach; ?>
                        </tbody></table></div>
                    <?php else: ?><div class="module-empty">No measurements or student data tables have been saved yet.</div><?php endif; ?>
                </div>

                <div class="card progress-module-card">
                    <div class="card-header"><div><div class="card-title">🔬 Explore</div><div class="card-subtitle">Investigation submissions, journal work, and rubric scores.</div></div><span class="module-count"><?= numberFormat($exploreRecordCount) ?> records</span></div>
                    <?php if ($teacherExploreSubmissionRows || $teacherJournalRows): ?>
                        <div class="table-wrap"><table><thead><tr><th>Student</th><th>Investigation / Journal</th><th>Score / Rubric</th><th>Date</th></tr></thead><tbody>
                        <?php foreach ($teacherExploreSubmissionRows as $record): ?>
                            <tr><td><?= h($record["student_name"] ?? "Student") ?></td><td><?= h($record["activity_name"] ?? $record["investigation_key"] ?? "Investigation") ?></td><td><strong><?= numberFormat($record["score"] ?? 0) ?>/<?= numberFormat($record["total_questions"] ?? 0) ?></strong> · <?= numberFormat($record["percentage"] ?? 0) ?>%</td><td><?= !empty($record["submitted_at"]) ? h(date("M j, Y",strtotime($record["submitted_at"]))) : "—" ?></td></tr>
                        <?php endforeach; foreach ($teacherJournalRows as $record): ?>
                            <tr><td><?= h($record["student_name"] ?? "Student") ?></td><td>Journal · Session <?= (int)($record["session_id"] ?? 0) ?></td><td><strong><?= $record["rubric_score"] !== null ? numberFormat($record["rubric_score"]) : "Not reviewed" ?></strong></td><td><?= !empty($record["submitted_at"]) ? h(date("M j, Y",strtotime($record["submitted_at"]))) : "—" ?></td></tr>
                        <?php endforeach; ?>
                        </tbody></table></div>
                    <?php else: ?><div class="module-empty">No investigation submissions or journals have been saved yet.</div><?php endif; ?>
                </div>
            </div>
                </div>
            </details>

            <details class="progress-expand-card progress-stage-expand">
                <summary>
                    <span class="expand-summary-icon">◷</span>
                    <span class="expand-summary-copy"><strong>Session-by-session stage records</strong><small>Review saved status, scores, and attempts for each student.</small></span>
                    <span class="expand-summary-count"><?= numberFormat(count($teacherStepProgressRows)) ?> entries</span>
                    <span class="expand-summary-action"><span class="when-closed">Show more</span><span class="when-open">Show less</span><b>⌄</b></span>
                </summary>
                <div class="progress-expand-content">
            <div class="card progress-stage-card">
                <div class="card-header"><div><div class="card-title">Session-by-Session Stage Records</div><div class="card-subtitle">Saved status, scores, and attempts for each student's five GLAME stages.</div></div></div>
                <?php if ($teacherStepProgressRows): ?>
                    <div class="table-wrap"><table><thead><tr><th>Student</th><th>Session</th><th>Stage</th><th>Status</th><th>Last Score</th><th>Best Score</th><th>Attempts</th><th>Updated</th></tr></thead><tbody>
                    <?php foreach ($teacherStepProgressRows as $stepRow): ?>
                        <tr><td><?= h($stepRow["student_name"] ?? "Student") ?></td><td>Session <?= (int)$stepRow["session_id"] ?></td><td><strong><?= h($stepRow["step_code"]) ?></strong></td><td><span class="badge <?= ($stepRow["status"] ?? "") === "done" ? "badge-green" : "badge-orange" ?>"><?= h(ucwords(str_replace("_"," ",(string)$stepRow["status"]))) ?></span></td><td><?= $stepRow["last_score"] !== null ? numberFormat($stepRow["last_score"]) . "%" : "—" ?></td><td><?= $stepRow["best_score"] !== null ? numberFormat($stepRow["best_score"]) . "%" : "—" ?></td><td><?= (int)$stepRow["attempts"] ?></td><td><?= !empty($stepRow["updated_at"]) ? h(date("M j, Y g:i A", strtotime((string)$stepRow["updated_at"]))) : "—" ?></td></tr>
                    <?php endforeach; ?>
                    </tbody></table></div>
                <?php else: ?><div class="module-empty">No detailed stage records have been saved yet.</div><?php endif; ?>
            </div>
                </div>
            </details>

        <?php elseif ($activeTab === "overview"): ?>


            <div class="page-header">

                <div>

                    <h1>
                        Welcome, <?= h($teacherName) ?> 👋
                    </h1>

                    <p>
                        Manage your GLAME learning environment and
                        monitor how students are progressing through
                        Games, Lessons, Activities, Measure, and Explore.
                    </p>

                </div>


                <div class="header-actions">

                    <a href="teacher.php?tab=student_progress" class="btn btn-primary">📈 Track Student Progress</a>
                    <a
                        href="teacher.php?tab=content"
                        class="btn btn-light"
                    >
                        📚 Manage Lessons
                    </a>

                    <form
                        method="POST"
                        style="display:inline;"
                    >

                        <button
                            type="submit"
                            name="lock_dashboard"
                            class="btn btn-light"
                        >
                            🔒 Lock
                        </button>

                    </form>

                </div>

            </div>


            <!-- STATS -->

            <div class="stats-grid">


                <div class="stat-card">

                    <div class="stat-top">

                        <div>

                            <div class="stat-label">
                                Total Students
                            </div>

                            <div class="stat-value">
                                <?= numberFormat($totalStudents) ?>
                            </div>

                        </div>

                        <div class="stat-icon stat-blue">
                            👨‍🎓
                        </div>

                    </div>

                </div>


                <div class="stat-card">

                    <div class="stat-top">

                        <div>

                            <div class="stat-label">
                                Lessons
                            </div>

                            <div class="stat-value">
                                <?= numberFormat($totalLessons) ?>
                            </div>

                        </div>

                        <div class="stat-icon stat-green">
                            📚
                        </div>

                    </div>

                </div>


                <div class="stat-card">

                    <div class="stat-top">

                        <div>

                            <div class="stat-label">
                                Activity Attempts
                            </div>

                            <div class="stat-value">
                                <?= numberFormat($totalAttempts) ?>
                            </div>

                        </div>

                        <div class="stat-icon stat-orange">
                            📝
                        </div>

                    </div>

                </div>


                <div class="stat-card">

                    <div class="stat-top">

                        <div>

                            <div class="stat-label">
                                Badges
                            </div>

                            <div class="stat-value">
                                <?= numberFormat($totalBadges) ?>
                            </div>

                        </div>

                        <div class="stat-icon stat-purple">
                            🏆
                        </div>

                    </div>

                </div>


                <div class="stat-card">

                    <div class="stat-top">

                        <div>

                            <div class="stat-label">
                                Avg. Progress
                            </div>

                            <div class="stat-value">
                                <?= numberFormat($averageProgress) ?>%
                            </div>

                        </div>

                        <div class="stat-icon stat-teal">
                            📈
                        </div>

                    </div>

                </div>

            </div>


            <!-- QUICK ACTIONS -->

            <div class="card" style="margin-bottom:20px;">

                <div class="card-header">

                    <div>

                        <div class="card-title">
                            Teacher Quick Actions
                        </div>

                        <div class="card-subtitle">
                            Common tasks for managing the learning space.
                        </div>

                    </div>

                </div>


                <div class="card-body">

                    <div class="quick-grid">


                        <a
                            href="teacher_students.php"
                            class="quick-action"
                        >

                            <div
                                class="quick-icon"
                                style="
                                    background:#EFF6FF;
                                    color:#2563EB;
                                "
                            >
                                👨‍🎓
                            </div>

                            <div>

                                <div class="quick-title">
                                    Students
                                </div>

                                <div class="quick-text">
                                    View learner progress
                                </div>

                            </div>

                        </a>


                        <a
                            href="teacher.php?tab=content"
                            class="quick-action"
                        >

                            <div
                                class="quick-icon"
                                style="
                                    background:#F0FDF4;
                                    color:#15803D;
                                "
                            >
                                📚
                            </div>

                            <div>

                                <div class="quick-title">
                                    Lessons
                                </div>

                                <div class="quick-text">
                                    Create learning content
                                </div>

                            </div>

                        </a>


                        <a
                            href="teacher.php?tab=games"
                            class="quick-action"
                        >

                            <div
                                class="quick-icon"
                                style="
                                    background:#FFF7ED;
                                    color:#D97706;
                                "
                            >
                                🎮
                            </div>

                            <div>

                                <div class="quick-title">
                                    Games
                                </div>

                                <div class="quick-text">
                                    Monitor game performance
                                </div>

                            </div>

                        </a>


                        <a
                            href="teacher.php?tab=investigations"
                            class="quick-action"
                        >

                            <div
                                class="quick-icon"
                                style="
                                    background:#ECFDF5;
                                    color:#0F766E;
                                "
                            >
                                🔬
                            </div>

                            <div>

                                <div class="quick-title">
                                    Investigations
                                </div>

                                <div class="quick-text">
                                    Track scientific activities
                                </div>

                            </div>

                        </a>


                    </div>

                </div>

            </div>


            <!-- TWO COLUMN -->

            <div class="two-column">


                <!-- RECENT ACTIVITY -->

                <div class="card">

                    <div class="card-header">

                        <div>

                            <div class="card-title">
                                Recent Student Activity
                            </div>

                            <div class="card-subtitle">
                                Latest recorded activity attempts.
                            </div>

                        </div>

                        <a
                            href="teacher_students.php"
                            class="btn btn-light"
                        >
                            View Students
                        </a>

                    </div>


                    <?php if (count($recentActivities) > 0): ?>

                        <div class="table-wrap">

                            <table>

                                <thead>

                                    <tr>

                                        <th>
                                            Student
                                        </th>

                                        <th>
                                            Activity
                                        </th>

                                        <th>
                                            Type
                                        </th>

                                        <th>
                                            Score
                                        </th>

                                    </tr>

                                </thead>

                                <tbody>

                                <?php foreach (
                                    $recentActivities
                                    as $activity
                                ): ?>

                                    <tr>

                                        <td>

                                            <div class="student-cell">

                                                <div class="student-avatar">

                                                    <?= h(
                                                        strtoupper(
                                                            substr(
                                                                $activity["student_name"] ?? "S",
                                                                0,
                                                                1
                                                            )
                                                        )
                                                    ) ?>

                                                </div>

                                                <div>

                                                    <div class="student-name">

                                                        <?= h(
                                                            $activity["student_name"]
                                                            ?? "Student"
                                                        ) ?>

                                                    </div>

                                                </div>

                                            </div>

                                        </td>


                                        <td>

                                            <?= h(
                                                $activity["activity_name"]
                                                ?? "Activity"
                                            ) ?>

                                        </td>


                                        <td>

                                            <span class="badge badge-blue">

                                                <?= h(
                                                    ucfirst(
                                                        $activity["activity_type"]
                                                        ?? "activity"
                                                    )
                                                ) ?>

                                            </span>

                                        </td>


                                        <td>

                                            <strong>

                                                <?= numberFormat(
                                                    $activity["score"]
                                                    ?? 0
                                                ) ?>

                                            </strong>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php else: ?>

                        <div class="empty">

                            <div class="empty-icon">
                                📝
                            </div>

                            <div class="empty-title">
                                No activity records yet
                            </div>

                            <div class="empty-text">
                                Student activities will appear here
                                once learners begin using GLAME.
                            </div>

                        </div>

                    <?php endif; ?>

                </div>


                <!-- PROGRESS -->

                <div class="card">

                    <div class="card-header">

                        <div>

                            <div class="card-title">
                                Learning Progress
                            </div>

                            <div class="card-subtitle">
                                Overall student progress.
                            </div>

                        </div>

                    </div>


                    <div class="card-body">


                        <div class="progress-row">

                            <div class="progress-label">

                                <span>
                                    Average Student Progress
                                </span>

                                <span>
                                    <?= numberFormat(
                                        $averageProgress
                                    ) ?>%
                                </span>

                            </div>

                            <div class="progress">

                                <div
                                    class="progress-bar"
                                    style="
                                        width:
                                        <?= min(
                                            100,
                                            max(
                                                0,
                                                $averageProgress
                                            )
                                        ) ?>%;
                                    "
                                ></div>

                            </div>

                        </div>


                        <div class="progress-row">

                            <div class="progress-label">

                                <span>
                                    Game Attempts
                                </span>

                                <span>
                                    <?= numberFormat(
                                        $gameAttempts
                                    ) ?>
                                </span>

                            </div>

                            <div class="progress">

                                <div
                                    class="progress-bar"
                                    style="
                                        width:
                                        <?= min(
                                            100,
                                            $gameAttempts > 0
                                                ? 100
                                                : 0
                                        ) ?>%;
                                        background:#D97706;
                                    "
                                ></div>

                            </div>

                        </div>


                        <div class="progress-row">

                            <div class="progress-label">

                                <span>
                                    Investigation Attempts
                                </span>

                                <span>
                                    <?= numberFormat(
                                        $investigationAttempts
                                    ) ?>
                                </span>

                            </div>

                            <div class="progress">

                                <div
                                    class="progress-bar"
                                    style="
                                        width:
                                        <?= min(
                                            100,
                                            $investigationAttempts > 0
                                                ? 100
                                                : 0
                                        ) ?>%;
                                        background:#0F766E;
                                    "
                                ></div>

                            </div>

                        </div>


                        <div class="progress-row">

                            <div class="progress-label">

                                <span>
                                    Other Activities
                                </span>

                                <span>
                                    <?= numberFormat(
                                        $activityAttempts
                                    ) ?>
                                </span>

                            </div>

                            <div class="progress">

                                <div
                                    class="progress-bar"
                                    style="
                                        width:
                                        <?= min(
                                            100,
                                            $activityAttempts > 0
                                                ? 100
                                                : 0
                                        ) ?>%;
                                        background:#7C3AED;
                                    "
                                ></div>

                            </div>

                        </div>


                    </div>

                </div>

            </div>


            <!-- BADGE AWARDS -->

            <div class="card">

                <div class="card-header">

                    <div>

                        <div class="card-title">
                            Recent Badge Awards
                        </div>

                        <div class="card-subtitle">
                            Student achievements recorded by GLAME.
                        </div>

                    </div>

                </div>


                <?php if (count($badgeAwards) > 0): ?>

                    <div class="table-wrap">

                        <table>

                            <thead>

                                <tr>

                                    <th>
                                        Student
                                    </th>

                                    <th>
                                        Badge
                                    </th>

                                    <th>
                                        Achievement
                                    </th>

                                </tr>

                            </thead>

                            <tbody>

                            <?php foreach (
                                $badgeAwards
                                as $award
                            ): ?>

                                <tr>

                                    <td>
                                        <?= h(
                                            $award["student_name"]
                                            ?? "Student"
                                        ) ?>
                                    </td>

                                    <td>

                                        <span
                                            class="badge badge-orange"
                                        >
                                            🏆
                                            <?= h(
                                                $award["badge_name"]
                                                ?? "Badge"
                                            ) ?>
                                        </span>

                                    </td>

                                    <td>

                                        <span
                                            class="badge badge-green"
                                        >
                                            Earned
                                        </span>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <div class="empty">

                        <div class="empty-icon">
                            🏆
                        </div>

                        <div class="empty-title">
                            No badges awarded yet
                        </div>

                        <div class="empty-text">
                            Student achievements will appear here
                            when badges are unlocked.
                        </div>

                    </div>

                <?php endif; ?>

            </div>


<?php elseif ($activeTab === "create_student"): ?>

            <div class="page-header">
                <div>
                    <h1>Create Student Account</h1>
                    <p>Create a student login. Student accounts are saved to the existing MeasureMate database.</p>
                </div>
                <a href="teacher_students.php" class="btn btn-light">👨‍🎓 Manage Students</a>
            </div>

            <div class="card student-create-card" style="margin-bottom:22px;">
                <div class="card-header">
                    <div>
                        <div class="card-title">➕ Create Student Account</div>
                        <div class="card-subtitle">Create a student login that is saved directly to your MeasureMate database.</div>
                    </div>
                </div>
                <div class="card-body">
                    <form method="POST" action="create_student.php" autocomplete="off">
                        <input type="hidden" name="student_manage_csrf" value="<?= h($_SESSION["student_manage_csrf"]) ?>">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label" for="new_student_name">Student Full Name *</label>
                                <input class="form-control" type="text" id="new_student_name" name="new_student_name" maxlength="100" placeholder="Enter full name" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="new_student_email">Email Address *</label>
                                <input class="form-control" type="email" id="new_student_email" name="new_student_email" maxlength="150" placeholder="student@example.com" autocomplete="off" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="new_student_password">Temporary Password *</label>
                                <input class="form-control" type="password" id="new_student_password" name="new_student_password" minlength="8" placeholder="At least 8 characters" autocomplete="new-password" required>
                                <div class="form-help">Give this password to the student securely.</div>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="new_student_phone">Phone Number</label>
                                <input class="form-control" type="tel" id="new_student_phone" name="new_student_phone" maxlength="20" placeholder="Optional">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="new_student_birthdate">Birthdate</label>
                                <input class="form-control" type="date" id="new_student_birthdate" name="new_student_birthdate">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="new_student_gender">Gender</label>
                                <select class="form-control" id="new_student_gender" name="new_student_gender">
                                    <option value="">Prefer not to say / not provided</option>
                                    <option value="Female">Female</option>
                                    <option value="Male">Male</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="form-group full">
                                <label class="form-label" for="new_student_address">Complete Address</label>
                                <textarea class="form-control" id="new_student_address" name="new_student_address" maxlength="2000" rows="3" placeholder="House / street, barangay, municipality/city, province, postal code"></textarea>
                            </div>
                        </div>
                        <div class="student-create-actions">
                            <button type="submit" name="create_student_account" class="btn btn-primary">➕ Create Student Account</button>
                            <button type="reset" class="btn btn-light">Clear Form</button>
                        </div>
                    </form>
                </div>
            </div>


        <!--
        |--------------------------------------------------------------------------
        | STUDENTS
        |--------------------------------------------------------------------------
        -->

        <?php elseif ($activeTab === "students"): ?>

            <div class="page-header">
                <div>
                    <h1>Student Management</h1>
                    <p>View student profiles and update their saved account information.</p>
                </div>
                <?php if ($editStudent): ?>
                    <a href="teacher_students.php" class="btn btn-light">✕ Cancel Editing</a>
                <?php endif; ?>
            </div>


            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-top">
                        <div><div class="stat-label">Students</div><div class="stat-value"><?= numberFormat($totalStudents) ?></div></div>
                        <div class="stat-icon stat-blue">👨‍🎓</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-top">
                        <div><div class="stat-label">Average Progress</div><div class="stat-value"><?= numberFormat($averageProgress) ?>%</div></div>
                        <div class="stat-icon stat-green">📈</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-top">
                        <div><div class="stat-label">Game Attempts</div><div class="stat-value"><?= numberFormat($gameAttempts) ?></div></div>
                        <div class="stat-icon stat-orange">🎮</div>
                    </div>
                </div>
            </div>

            <?php if ($editStudent): ?>
                <div class="card" style="margin-bottom:22px;">
                    <div class="card-header">
                        <div>
                            <div class="card-title">✏️ Edit Student Information</div>
                            <div class="card-subtitle">Changes are saved to the MeasureMate users table and will appear on the student's read-only profile.</div>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($editStudent["profile_pic"])): ?>
                            <div style="display:flex;align-items:center;gap:14px;margin-bottom:20px;">
                                <img src="<?= h($editStudent["profile_pic"]) ?>" alt="Student profile photo" style="width:66px;height:66px;border-radius:50%;object-fit:cover;border:3px solid #E2E8F0;">
                                <div><strong><?= h($editStudent["name"] ?? "Student") ?></strong><div class="form-help">Current profile photo. Students can change their own photo from their profile.</div></div>
                            </div>
                        <?php endif; ?>
                        <form method="POST" action="manage_students.php?edit_student=<?= (int)$editStudent["id"] ?>">
                            <input type="hidden" name="student_manage_csrf" value="<?= h($_SESSION["student_manage_csrf"]) ?>">
                            <input type="hidden" name="student_id" value="<?= (int)$editStudent["id"] ?>">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label" for="student_name">Full Name</label>
                                    <input class="form-control" type="text" id="student_name" name="student_name" maxlength="150" value="<?= h($editStudent["name"] ?? "") ?>" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="student_email">Email Address</label>
                                    <input class="form-control" type="email" id="student_email" name="student_email" maxlength="190" value="<?= h($editStudent["email"] ?? "") ?>" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="student_phone">Phone Number</label>
                                    <input class="form-control" type="text" id="student_phone" name="student_phone" maxlength="40" value="<?= h($editStudent["phone"] ?? "") ?>" placeholder="Not provided">
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="student_birthdate">Birthdate</label>
                                    <input class="form-control" type="date" id="student_birthdate" name="student_birthdate" value="<?= h($editStudent["birthdate"] ?? "") ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="student_gender">Gender</label>
                                    <input class="form-control" type="text" id="student_gender" name="student_gender" maxlength="40" value="<?= h($editStudent["gender"] ?? "") ?>" placeholder="Not provided">
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="student_role">Account Role</label>
                                    <input class="form-control" type="text" id="student_role" value="Student" disabled>
                                    <div class="form-help">Role changes are disabled here to protect teacher-only access.</div>
                                </div>
                                <div class="form-group full">
                                    <label class="form-label" for="student_address">Complete Address</label>
                                    <textarea class="form-control" id="student_address" name="student_address" maxlength="2000" placeholder="House / street, barangay, municipality/city, province, postal code"><?= h($editStudent["address"] ?? "") ?></textarea>
                                </div>
                            </div>
                            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:10px;">
                                <button type="submit" name="save_student_information" class="btn btn-primary">💾 Save Student Information</button>
                                <a href="teacher_students.php" class="btn btn-light">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <div>
                        <div class="card-title">Student Accounts</div>
                        <div class="card-subtitle">Select Manage to edit a student's personal details. Student profile pages remain read-only.</div>
                    </div>
                </div>

                <?php if (count($students) > 0): ?>
                    <div class="table-wrap student-table-wrap">
                        <table class="student-list-table">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Phone</th>
                                    <th>Birthdate</th>
                                    <th>Progress</th>
                                    <th>Games</th>
                                    <th>Points</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($students as $student): ?>
                                <?php
                                    $studentProgress = max(0, min(100, (float)($student["overall_progress"] ?? 0)));
                                    $studentBirthdate = trim((string)($student["birthdate"] ?? ""));
                                    $studentBirthdateDisplay = "Not provided";
                                    if ($studentBirthdate !== "" && $studentBirthdate !== "0000-00-00") {
                                        $parsedBirthdate = DateTime::createFromFormat("!Y-m-d", $studentBirthdate);
                                        if ($parsedBirthdate) $studentBirthdateDisplay = $parsedBirthdate->format("M d, Y");
                                    }
                                    $studentInitial = strtoupper(substr(trim((string)($student["name"] ?? "S")) ?: "S", 0, 1));
                                ?>
                                <tr>
                                    <td data-label="Student">
                                        <div class="student-cell">
                                            <div class="student-avatar">
                                                <?php if (!empty($student["profile_pic"])): ?>
                                                    <img src="<?= h($student["profile_pic"]) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;">
                                                <?php else: ?>
                                                    <?= h($studentInitial) ?>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <div class="student-name"><?= h($student["name"] ?? "Student") ?></div>
                                                <div class="student-email"><?= h($student["email"] ?? "") ?></div>
                                                <div class="form-help"><?= h($student["address"] ?? "Address not provided") ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Phone"><?= h(($student["phone"] ?? "") !== "" ? $student["phone"] : "Not provided") ?></td>
                                    <td data-label="Birthdate"><?= h($studentBirthdateDisplay) ?></td>
                                    <td data-label="Progress" style="min-width:150px;">
                                        <div class="progress-label"><span>Progress</span><span><?= numberFormat($studentProgress) ?>%</span></div>
                                        <div class="progress"><div class="progress-bar" style="width:<?= $studentProgress ?>%;"></div></div>
                                    </td>
                                    <td data-label="Games"><?= numberFormat($student["games_completed"] ?? 0) ?></td>
                                    <td data-label="Points"><strong><?= numberFormat($student["total_points"] ?? 0) ?></strong></td>
                                    <td data-label="Action"><a href="manage_students.php?edit_student=<?= (int)$student["id"] ?>" class="small-btn" style="display:inline-block;background:#EFF6FF;color:#2563EB;text-decoration:none;white-space:nowrap;">✏️ Manage</a></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty">
                        <div class="empty-icon">👨‍🎓</div>
                        <div class="empty-title">No students found</div>
                        <div class="empty-text">Student accounts will appear here after they register.</div>
                    </div>
                <?php endif; ?>
            </div>

        <!--
        |--------------------------------------------------------------------------
        | GAMES
        |--------------------------------------------------------------------------
        -->

        <?php elseif ($activeTab === "activities"): ?>
            <div class="page-header">
                <div>
                    <h1>Student Activities</h1>
                    <p>Review activity attempts, scores, and completion records from students assigned to your classroom.</p>
                </div>
            </div>


            <?php if (!empty($successMessage)): ?>
                <div class="alert alert-success" role="status"><?= h($successMessage) ?></div>
            <?php endif; ?>
            <?php if (!empty($errorMessage)): ?>
                <div class="alert alert-error" role="alert"><?= h($errorMessage) ?></div>
            <?php endif; ?>

            <section class="activity-builder card" style="margin-bottom:24px;">
                <div class="activity-builder-heading activity-builder-heading-stacked">
                    <div class="activity-builder-mark">✦</div>
                    <div class="activity-eyebrow"><?= $activityEditRecord ? "ACTIVITY EDITOR" : "TEACHER WORKSPACE" ?></div>
                    <h2><?= $activityEditRecord ? "Edit your activity" : "Create a learning activity" ?></h2>
                    <p>Build a clear, engaging activity for your students. Add the details, prepare your questions, then choose whether to publish it.</p>
                    <div class="activity-builder-tag"><span></span><?= $activityEditRecord ? "Editing activity" : "Activity builder" ?></div>
                </div>
                <div class="card-body activity-builder-body">
                    <?php if (!(bool)($_SESSION["glame_teacher_unlocked"] ?? false)): ?>
                        <div class="empty">
                            <div class="empty-icon">🔒</div>
                            <div class="empty-title">Teacher workspace is locked</div>
                            <div class="empty-text">Unlock the teacher dashboard in Settings before adding, editing, publishing, or deleting activities.</div>
                        </div>
                    <?php else: ?>
                        <form method="POST" action="teacher.php?tab=activities" class="form-grid activity-create-form">
                            <input type="hidden" name="student_manage_csrf" value="<?= h($_SESSION["student_manage_csrf"]) ?>">
                            <input type="hidden" name="activity_id" value="<?= (int)($activityEditRecord["id"] ?? 0) ?>">
                            <div class="activity-form-section-title"><span>01</span><div><strong>Activity details</strong><small>Give your activity a name and set its learning focus.</small></div></div>
                            <div class="form-group">
                                <label>Activity title</label>
                                <input type="text" name="activity_title" maxlength="180" required value="<?= h($activityEditRecord["title"] ?? "") ?>" placeholder="e.g. Session 1 — Physical Quantities">
                            </div>
                            <div class="form-group">
                                <label>Category / topic</label>
                                <input type="text" name="activity_category" maxlength="100" value="<?= h($activityEditRecord["category"] ?? "") ?>" placeholder="e.g. Measurement">
                            </div>
                            <div class="form-group">
                                <label>Icon</label>
                                <input type="text" name="activity_icon" maxlength="50" value="<?= h($activityEditRecord["icon"] ?? "📝") ?>" placeholder="📝">
                            </div>
                            <div class="form-group">
                                <label>Difficulty</label>
                                <select name="activity_difficulty">
                                    <?php foreach (["Easy","Medium","Hard"] as $level): ?>
                                        <option value="<?= h($level) ?>" <?= (($activityEditRecord["difficulty"] ?? "Medium") === $level) ? "selected" : "" ?>><?= h($level) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="activity_time_limit">Student time limit (minutes)</label>
                                <input type="number" id="activity_time_limit" name="activity_time_limit" min="1" max="600" step="1" required value="<?= (int)($activityEditRecord["time_limit_minutes"] ?? 30) ?>">
                                <small>Students have this amount of time after starting. The timer is enforced when they submit.</small>
                            </div>
                            <div class="form-group activity-description-field" style="grid-column:1/-1;">
                                <label>Description</label>
                                <textarea name="activity_description" rows="2" maxlength="5000" placeholder="Describe what students will practice."><?= h($activityEditRecord["description"] ?? "") ?></textarea>
                            </div>
                            <div class="activity-form-section-title question-section-title"><span>02</span><div><strong>Question bank</strong><small>Add the questions and answer choices students will work through.</small></div></div>
                            <div class="form-group activity-question-field" style="grid-column:1/-1;">
                                <label>Questions (JSON format)</label>
                                <textarea name="activity_questions" rows="12" required spellcheck="false" placeholder='[{"question":"What is the SI unit of length?","answers":["Meter","Gram","Liter","Second"],"correct":0}]'><?= h($activityEditRecord["questions_json"] ?? '[{"question":"Sample question?","answers":["Choice A","Choice B","Choice C","Choice D"],"correct":0}]') ?></textarea>
                                <small>Enter a JSON array. Each question needs a question, 2–8 answer choices, and a correct index starting at 0. Students receive randomized question and answer order; the answer key is checked securely on the server.</small>
                            </div>
                            <div class="activity-form-section-title question-section-title"><span>03</span><div><strong>Publishing settings</strong><small>Control when students can see and open this activity.</small></div></div>
                            <div class="activity-publish-options" style="grid-column:1/-1;display:flex;gap:20px;flex-wrap:wrap;">
                                <label style="display:flex;align-items:center;gap:8px;"><input type="checkbox" name="activity_published" value="1" <?= !empty($activityEditRecord["is_published"]) ? "checked" : "" ?>> Published (visible to students)</label>
                                <label style="display:flex;align-items:center;gap:8px;"><input type="checkbox" name="activity_enabled" value="1" <?= !isset($activityEditRecord["is_enabled"]) || !empty($activityEditRecord["is_enabled"]) ? "checked" : "" ?>> Enabled (students can open it)</label>
                            </div>
                            <div class="activity-form-actions" style="grid-column:1/-1;display:flex;gap:10px;flex-wrap:wrap;">
                                <button type="submit" name="save_teacher_activity" class="btn btn-primary"><?= $activityEditRecord ? "Save Activity Changes" : "Create Activity" ?></button>
                                <?php if ($activityEditRecord): ?><a class="btn" href="teacher.php?tab=activities">Cancel edit</a><?php endif; ?>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </section>

            <div class="card activity-manage-card" style="margin-bottom:22px;">
                <div class="card-header activity-manage-heading">
                    <div><div class="card-title">Manage Your Activities</div><div class="card-subtitle">Keep your activity library organized. Edit details or control which activities students can access.</div></div>
                    <div class="activity-library-count"><?= numberFormat(count($teacherManagedActivities)) ?> <span>activities</span></div>
                </div>
                <?php if ($teacherManagedActivities): ?>
                    <div class="activity-list-viewport" id="teacherActivityListViewport">
                        <div class="activity-cards-grid">
                        <?php foreach ($teacherManagedActivities as $managed): ?>
                            <article class="activity-library-item">
                                <div class="activity-library-item-top">
                                    <div style="min-width:0;">
                                        <div class="activity-library-item-title"><?= h($managed["title"]) ?></div>
                                        <div class="activity-library-item-category"><?= h($managed["category"] ?? "General activity") ?></div>
                                    </div>
                                    <span class="activity-library-chip"><?= h($managed["difficulty"]) ?></span>
                                </div>
                                <div class="activity-library-item-meta">
                                    <span class="activity-library-chip"><?= (int)($managed["time_limit_minutes"] ?? 30) ?> min</span>
                                    <?php if ((int)$managed["is_published"] === 1 && (int)$managed["is_enabled"] === 1): ?>
                                        <span class="activity-library-chip status-live">Published · Enabled</span>
                                    <?php elseif ((int)$managed["is_published"] !== 1): ?>
                                        <span class="activity-library-chip status-off">Unpublished</span>
                                    <?php else: ?>
                                        <span class="activity-library-chip status-off">Disabled</span>
                                    <?php endif; ?>
                                </div>
                                <div class="activity-library-item-bottom">
                                    <span class="activity-library-date">Updated <?= !empty($managed["updated_at"]) ? h(date("M j, Y", strtotime($managed["updated_at"]))) : "—" ?></span>
                                    <div class="activity-library-actions">
                                        <a class="btn btn-sm" href="teacher.php?tab=activities&amp;edit_activity=<?= (int)$managed["id"] ?>">Edit</a>
                                        <?php if ((bool)($_SESSION["glame_teacher_unlocked"] ?? false)): ?>
                                            <form method="POST" action="teacher.php?tab=activities" style="display:inline;" onsubmit="return confirm('Delete this activity? Students will no longer be able to access it.');">
                                                <input type="hidden" name="student_manage_csrf" value="<?= h($_SESSION["student_manage_csrf"]) ?>">
                                                <input type="hidden" name="activity_id" value="<?= (int)$managed["id"] ?>">
                                                <button type="submit" name="delete_teacher_activity" class="btn btn-sm" style="color:#b42318;">Delete</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                        </div>
                    </div>
                    <?php if (count($teacherManagedActivities) > 5): ?>
                        <div class="activity-list-footer"><span>Showing your activity library</span><button type="button" class="activity-show-toggle" id="teacherActivityShowToggle" aria-expanded="false" aria-controls="teacherActivityListViewport">Show more activities <span>⌄</span></button></div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="empty"><div class="empty-icon">📝</div><div class="empty-title">No activities created yet</div><div class="empty-text">Create your first activity above. It will only appear to students after you publish and enable it.</div></div>
                <?php endif; ?>
            </div>

            <div class="stats-grid">
                <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Recorded Attempts</div><div class="stat-value"><?= numberFormat($activityRecordTotal) ?></div></div><div class="stat-icon stat-blue">📝</div></div></div>
                <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Students With Records</div><div class="stat-value"><?= numberFormat($activityUniqueStudents) ?></div></div><div class="stat-icon stat-green">👨‍🎓</div></div></div>
                <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Average Score</div><div class="stat-value"><?= numberFormat($activityAveragePercent) ?>%</div></div><div class="stat-icon stat-orange">📈</div></div></div>
                <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Need Extra Support</div><div class="stat-value"><?= numberFormat($studentsNeedingSupport) ?></div></div><div class="stat-icon stat-orange">🎯</div></div><div class="card-subtitle">Students averaging below 60% on recorded activities.</div></div>
                <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Not Started Yet</div><div class="stat-value"><?= numberFormat($studentsNotStarted) ?></div></div><div class="stat-icon stat-blue">⏳</div></div><div class="card-subtitle">Assigned students with no saved activity attempts.</div></div>
            </div>

            <div class="card" style="margin-bottom:22px;">
                <div class="card-header">
                    <div><div class="card-title">Activity Performance Overview</div><div class="card-subtitle">Compare participation and average scores for each activity assigned to your students.</div></div>
                </div>
                <?php if ($activityPerformance): ?>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Activity</th><th>Attempts</th><th>Students</th><th>Average Score</th><th>Latest Attempt</th></tr></thead>
                            <tbody>
                            <?php foreach ($activityPerformance as $performance):
                                $performancePercent = max(0, min(100, (float)($performance["average_percent"] ?? 0)));
                                $performanceDate = !empty($performance["latest_attempt"]) ? date("M j, Y g:i A", strtotime((string)$performance["latest_attempt"])) : "—";
                            ?>
                                <tr>
                                    <td><strong><?= h($performance["activity_name"] ?? "Activity") ?></strong></td>
                                    <td><?= numberFormat($performance["attempts"] ?? 0) ?></td>
                                    <td><?= numberFormat($performance["students"] ?? 0) ?></td>
                                    <td><div class="progress-label"><strong><?= numberFormat($performancePercent) ?>%</strong></div><div class="progress"><div class="progress-bar" style="width:<?= $performancePercent ?>%;"></div></div></td>
                                    <td><?= h($performanceDate) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty"><div class="empty-icon">📊</div><div class="empty-title">No activity performance yet</div><div class="empty-text">Once students complete published activities, their average scores and participation will appear here.</div></div>
                <?php endif; ?>
            </div>

            <details class="activity-more">
                <summary>
                    <span><strong>Show more activity details</strong><small>Student summaries, saved results, and individual answers</small></span>
                    <span class="activity-more-toggle"><span class="more-label">Show more</span><span class="less-label">Show less</span></span>
                </summary>
                <div class="activity-more-content">
            <div class="card" style="margin-bottom:22px;">
                <div class="card-header">
                    <div><div class="card-title">Student Learning Progress</div><div class="card-subtitle">Students are listed by average activity score. Use this overview to identify who may need additional guidance.</div></div>
                </div>
                <?php if ($studentActivitySummary): ?>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Student</th><th>Completed Attempts</th><th>Average Score</th><th>Latest Activity</th><th>Progress Status</th></tr></thead>
                            <tbody>
                            <?php foreach ($studentActivitySummary as $studentSummary):
                                $studentPercent = max(0, min(100, (float)$studentSummary["average_percent"]));
                                $studentLatest = !empty($studentSummary["latest_activity"]) ? date("M j, Y g:i A", strtotime((string)$studentSummary["latest_activity"])) : "—";
                                $studentInitial = strtoupper(substr(trim((string)($studentSummary["student_name"] ?? "Student")) ?: "S", 0, 1));
                            ?>
                                <tr>
                                    <td><div class="student-cell"><div class="student-avatar"><?= h($studentInitial) ?></div><div><div class="student-name"><?= h($studentSummary["student_name"] ?? "Student") ?></div><div class="student-email"><?= h($studentSummary["student_email"] ?? "") ?></div></div></div></td>
                                    <td><?= numberFormat($studentSummary["attempts"] ?? 0) ?></td>
                                    <td><div class="progress-label"><strong><?= numberFormat($studentPercent) ?>%</strong></div><div class="progress"><div class="progress-bar" style="width:<?= $studentPercent ?>%;"></div></div></td>
                                    <td><?= h($studentLatest) ?></td>
                                    <td><?php if ((int)($studentSummary["attempts"] ?? 0) === 0): ?><span class="badge badge-orange">Not started</span><?php elseif ($studentPercent < 60): ?><span class="badge badge-orange">Needs support</span><?php elseif ($studentPercent < 80): ?><span class="badge badge-blue">Developing</span><?php else: ?><span class="badge badge-green">On track</span><?php endif; ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty"><div class="empty-icon">👨‍🎓</div><div class="empty-title">No student progress records yet</div><div class="empty-text">Student-level progress will appear here after the first activity result is saved.</div></div>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-header">
                    <div><div class="card-title">Activity Results</div><div class="card-subtitle">Showing the latest saved records (up to 200) from your students.</div></div>
                </div>
                <?php if (!empty($activityRecords)): ?>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Student</th><th>Activity</th><th>Type</th><th>Score</th><th>Percentage</th><th>Date</th></tr></thead>
                            <tbody>
                            <?php foreach ($activityRecords as $record):
                                $percent = max(0, min(100, (float)($record["percentage"] ?? 0)));
                                $activityDateText = "—";
                                if (!empty($record["activity_date"])) { $activityDateText = date("M j, Y g:i A", strtotime((string)$record["activity_date"])); }
                                $initial = strtoupper(substr(trim((string)($record["student_name"] ?? "Student")) ?: "S", 0, 1));
                            ?>
                                <tr>
                                    <td><div class="student-cell"><div class="student-avatar"><?= h($initial) ?></div><div><div class="student-name"><?= h($record["student_name"] ?? "Student") ?></div><div class="student-email">Student ID: <?= (int)$record["student_id"] ?></div></div></div></td>
                                    <td><?= h($record["activity_name"] ?? "Activity") ?></td>
                                    <td><span class="badge badge-blue"><?= h(ucfirst((string)($record["activity_type"] ?? "Activity"))) ?></span></td>
                                    <td><strong><?= h($record["score"] ?? 0) ?> / <?= h($record["total_questions"] ?? 0) ?></strong></td>
                                    <td><div class="progress-label"><span><?= numberFormat($percent) ?>%</span></div><div class="progress"><div class="progress-bar" style="width:<?= $percent ?>%;"></div></div></td>
                                    <td><?= h($activityDateText) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty"><div class="empty-icon">📝</div><div class="empty-title">No activity records yet</div><div class="empty-text">When your students finish activities and their scores are saved, the results will appear here.</div></div>
                <?php endif; ?>
            </div>

            <div class="card" style="margin-top:22px;">
                <div class="card-header"><div><div class="card-title">Activity Item-Level Evidence</div><div class="card-subtitle">Individual answer records saved by Activities. The student page stores the selected option index, correctness, points, and feedback for each item.</div></div><span class="badge"><?= numberFormat(count($teacherActivityItemRows)) ?> item records</span></div>
                <?php if ($teacherActivityItemRows): ?><div class="table-wrap"><table><thead><tr><th>Student</th><th>Session</th><th>Task</th><th>Item</th><th>Selected Option</th><th>Result</th><th>Points</th><th>Feedback</th><th>Attempted</th></tr></thead><tbody>
                    <?php foreach ($teacherActivityItemRows as $itemRow): ?><tr><td><?= h($itemRow["student_name"] ?? "Student") ?></td><td>Session <?= (int)$itemRow["session_id"] ?></td><td><?= (int)$itemRow["task_number"] ?></td><td><?= (int)$itemRow["item_number"] ?></td><td><?= h($itemRow["answer_text"] ?? "No answer") ?></td><td><?= (int)$itemRow["is_correct"] === 1 ? '<span class="badge badge-green">Correct</span>' : '<span class="badge badge-orange">Review</span>' ?></td><td><?= h($itemRow["points_awarded"] ?? 0) ?></td><td><?= h($itemRow["feedback"] ?? "") ?></td><td><?= h($itemRow["attempted_at"] ?? "") ?></td></tr><?php endforeach; ?>
                </tbody></table></div><?php else: ?><div class="empty"><div class="empty-icon">🧩</div><div class="empty-title">No item-level activity records yet</div><div class="empty-text">These details appear for submitted Activities that save individual item responses.</div></div><?php endif; ?>
            </div>
                </div>
            </details>

<?php elseif ($activeTab === "games"): ?>

            <?php
                $gameRoadmap = [
                    [1, "Unit Match Blast", "Match quantities, standard units, and measuring tools.", "Physical quantities and measurement tools", "🎮", "Available"],
                    [2, "Ruler Rush", "Build confidence in measuring and comparing length.", "Length and standard units", "📏", "Planned"],
                    [3, "Balance the Scale", "Explore how to compare and measure the mass of objects.", "Mass and weighing tools", "⚖️", "Planned"],
                    [4, "Fill It Up!", "Practice estimating and measuring liquid capacity.", "Volume and capacity", "🧪", "Planned"],
                    [5, "Time Trial & Thermo Challenge", "Work with time and temperature in practical situations.", "Time and temperature", "⏱️", "Planned"],
                    [6, "Bullseye Lab", "Apply careful measurement and improve accuracy.", "Measurement accuracy", "🎯", "Planned"],
                    [7, "Graph Gurus", "Organize results and interpret simple data displays.", "Organizing and reading data", "📊", "Planned"],
                    [8, "Measure Master – Final Challenge", "Bring measurement skills together in a final challenge.", "Integrated measurement skills", "🏆", "Planned"]
                ];

                $gameResultCount = count($teacherGameRows);
                $structuredGameAttemptCount = count($teacherGameAttemptRows);
                $gameStudentIds = [];
                $gamePercentages = [];
                foreach ($teacherGameRows as $gameMetricRow) {
                    $gameStudentIds[(int)($gameMetricRow["user_id"] ?? 0)] = true;
                    if (isset($gameMetricRow["percentage"]) && is_numeric($gameMetricRow["percentage"])) {
                        $gamePercentages[] = max(0, min(100, (float)$gameMetricRow["percentage"]));
                    }
                }
                foreach ($teacherGameAttemptRows as $gameMetricRow) {
                    $gameStudentIds[(int)($gameMetricRow["user_id"] ?? 0)] = true;
                }
                unset($gameStudentIds[0]);
                $gameStudentsTracked = count($gameStudentIds);
                $gameAverageScore = $gamePercentages ? array_sum($gamePercentages) / count($gamePercentages) : null;
            ?>

            <section class="games-page">
                <header class="games-page-heading">
                    <div class="games-heading-copy">
                        <span class="games-eyebrow">GLAME · TEACHER WORKSPACE</span>
                        <h1>Games Overview</h1>
                        <p>Track student game participation, review saved scores, and follow the planned measurement game sequence.</p>
                    </div>
                    <div class="games-heading-mark" aria-hidden="true">🎮</div>
                </header>

                <div class="games-summary-grid">
                    <article class="games-summary-card">
                        <div class="games-summary-icon games-icon-blue">👥</div>
                        <div class="games-summary-content">
                            <span>Students with game records</span>
                            <strong><?= numberFormat($gameStudentsTracked) ?></strong>
                            <small>Unique students in the records below</small>
                        </div>
                    </article>
                    <article class="games-summary-card">
                        <div class="games-summary-icon games-icon-violet">🎮</div>
                        <div class="games-summary-content">
                            <span>Saved game results</span>
                            <strong><?= numberFormat($gameResultCount) ?></strong>
                            <small>Completed results from student games</small>
                        </div>
                    </article>
                    <article class="games-summary-card">
                        <div class="games-summary-icon games-icon-orange">🏁</div>
                        <div class="games-summary-content">
                            <span>Structured attempts</span>
                            <strong><?= numberFormat($structuredGameAttemptCount) ?></strong>
                            <small>Pre-test, practice, and replay records</small>
                        </div>
                    </article>
                    <article class="games-summary-card">
                        <div class="games-summary-icon games-icon-green">📈</div>
                        <div class="games-summary-content">
                            <span>Average saved score</span>
                            <strong><?= $gameAverageScore !== null ? numberFormat($gameAverageScore) . "%" : "—" ?></strong>
                            <small><?= $gameAverageScore !== null ? "Across recorded game results" : "Appears when students submit results" ?></small>
                        </div>
                    </article>
                </div>

                <section class="games-feature-card">
                    <div class="games-feature-icon">🎯</div>
                    <div class="games-feature-copy">
                        <span class="games-section-kicker">CURRENTLY AVAILABLE</span>
                        <h2>Unit Match Blast</h2>
                        <p>A memory-matching game where students connect physical quantities, standard units, and measuring tools.</p>
                    </div>
                    <div class="games-feature-status"><span></span> Available to students</div>
                </section>

                <section class="games-section">
                    <div class="games-section-heading">
                        <div>
                            <span class="games-section-kicker">LEARNING SEQUENCE</span>
                            <h2>8-Week Game Roadmap</h2>
                            <p>A planned progression of measurement games, from basic unit matching to an integrated final challenge.</p>
                        </div>
                        <div class="games-roadmap-count"><strong>1</strong><span>of 8 available</span></div>
                    </div>
                    <div class="games-roadmap-grid">
                        <?php foreach ($gameRoadmap as $roadmapGame): ?>
                            <article class="games-roadmap-card <?= $roadmapGame[5] === "Available" ? "is-available" : "is-planned" ?>">
                                <div class="games-roadmap-top">
                                    <span class="games-week-label">WEEK <?= (int)$roadmapGame[0] ?></span>
                                    <span class="games-roadmap-icon"><?= h($roadmapGame[4]) ?></span>
                                </div>
                                <h3><?= h($roadmapGame[1]) ?></h3>
                                <p><?= h($roadmapGame[2]) ?></p>
                                <div class="games-roadmap-bottom">
                                    <span class="games-focus"><?= h($roadmapGame[3]) ?></span>
                                    <span class="games-status <?= $roadmapGame[5] === "Available" ? "status-available" : "status-planned" ?>">
                                        <?= h($roadmapGame[5]) ?>
                                    </span>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="games-record-section" id="game-results">
                    <div class="games-record-heading">
                        <div>
                            <span class="games-section-kicker">STUDENT PERFORMANCE</span>
                            <h2>Student Game Results</h2>
                            <p>Completed game scores saved from the student-side games page.</p>
                        </div>
                        <span class="games-record-count"><?= numberFormat($gameResultCount) ?> results</span>
                    </div>
                    <?php if ($teacherGameRows): ?>
                        <div class="games-table-wrap">
                            <table class="games-data-table">
                                <thead><tr><th>Student</th><th>Game</th><th>Score</th><th>Performance</th><th>Date completed</th></tr></thead>
                                <tbody>
                                <?php foreach ($teacherGameRows as $gameRow): $gamePct = max(0, min(100, (float)($gameRow["percentage"] ?? 0))); ?>
                                    <tr>
                                        <td><strong><?= h($gameRow["student_name"] ?? "Student") ?></strong><small><?= h($gameRow["username"] ?? "") ?></small></td>
                                        <td><span class="games-game-name"><?= h($gameRow["activity_name"] ?? "Game") ?></span></td>
                                        <td><strong><?= h($gameRow["score"] ?? 0) ?></strong><span class="games-score-total"> / <?= h($gameRow["total_questions"] ?? 0) ?></span></td>
                                        <td><div class="games-performance"><strong><?= numberFormat($gamePct) ?>%</strong><span class="games-progress-track"><i style="width:<?= $gamePct ?>%"></i></span></div></td>
                                        <td><?= !empty($gameRow["completed_at"]) ? h(date("M j, Y · g:i A", strtotime((string)$gameRow["completed_at"]))) : "—" ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="games-empty-state">
                            <div>🎮</div><strong>No saved game results yet</strong>
                            <p>When an assigned student completes and submits a GLAME game, the saved score will appear here.</p>
                        </div>
                    <?php endif; ?>
                </section>

                <details class="games-attempts-panel" id="game-attempts">
                    <summary>
                        <span class="games-attempts-symbol">📋</span>
                        <span class="games-attempts-copy"><strong>Pre-Test, Practice & Replay Tracking</strong><small>Review each structured game attempt, its score, and when the student played.</small></span>
                        <span class="games-record-count"><?= numberFormat($structuredGameAttemptCount) ?> attempts</span>
                        <span class="games-expand-label">View records</span>
                    </summary>
                    <?php if ($teacherGameAttemptRows): ?>
                        <div class="games-table-wrap">
                            <table class="games-data-table">
                                <thead><tr><th>Student</th><th>Session</th><th>Attempt type</th><th>Score</th><th>Percentage</th><th>Date played</th></tr></thead>
                                <tbody>
                                <?php foreach ($teacherGameAttemptRows as $structuredGame): $structuredPct = max(0, min(100, (float)($structuredGame["percentage"] ?? 0))); ?>
                                    <tr>
                                        <td><strong><?= h($structuredGame["student_name"] ?? "Student") ?></strong><small><?= h($structuredGame["username"] ?? "") ?></small></td>
                                        <td>Session <?= (int)$structuredGame["session_id"] ?></td>
                                        <td><span class="games-attempt-type"><?= h(ucfirst((string)$structuredGame["attempt_type"])) ?></span></td>
                                        <td><strong><?= h($structuredGame["score"] ?? 0) ?></strong><span class="games-score-total"> / <?= h($structuredGame["max_score"] ?? 0) ?></span></td>
                                        <td><strong><?= numberFormat($structuredPct) ?>%</strong></td>
                                        <td><?= !empty($structuredGame["played_at"]) ? h(date("M j, Y · g:i A", strtotime((string)$structuredGame["played_at"]))) : "—" ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="games-empty-state games-empty-compact">
                            <div>🏁</div><strong>No structured attempts recorded yet</strong>
                            <p>Pre-test, practice, and replay records will appear here after students submit a game attempt.</p>
                        </div>
                    <?php endif; ?>
                </details>
            </section>

<?php elseif ($activeTab === "measure"): ?>
            <div class="page-header"><div><h1>Measure Tracking</h1><p>Review actual and simulated readings, trials, measurement checks, and student-built data tables saved from the Measure page.</p></div></div>
            <div class="stats-grid">
                <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Measurement Records</div><div class="stat-value"><?= numberFormat(count($teacherMeasurementRows)) ?></div></div><div class="stat-icon stat-blue">📏</div></div></div>
                <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Actual Readings</div><div class="stat-value"><?= numberFormat(count(array_filter($teacherMeasurementRows, static function($r){ return (int)($r["is_simulated"] ?? 0) === 0; }))) ?></div></div><div class="stat-icon stat-green">🧪</div></div></div>
                <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Simulated Readings</div><div class="stat-value"><?= numberFormat(count(array_filter($teacherMeasurementRows, static function($r){ return (int)($r["is_simulated"] ?? 0) === 1; }))) ?></div></div><div class="stat-icon stat-orange">💻</div></div></div>
                <div class="stat-card"><div class="stat-top"><div><div class="stat-label">Student Data Tables</div><div class="stat-value"><?= numberFormat(count($teacherDataTableRows)) ?></div></div><div class="stat-icon stat-blue">📊</div></div></div>
            </div>
            <div class="card" style="margin-bottom:22px;"><div class="card-header"><div><div class="card-title">All Student Measurement Readings</div><div class="card-subtitle">Includes readings saved by measure_api.php and experiment measurements saved by investigate.php.</div></div></div>
                <?php if ($teacherMeasurementRows): ?><div class="table-wrap"><table><thead><tr><th>Student</th><th>Session</th><th>Tool</th><th>Object</th><th>Reading</th><th>Trial</th><th>Source</th><th>Accepted</th><th>Date</th></tr></thead><tbody>
                    <?php foreach ($teacherMeasurementRows as $measurement): ?><tr><td><strong><?= h($measurement["student_name"] ?? "Student") ?></strong></td><td>Session <?= (int)$measurement["session_id"] ?></td><td><?= h($measurement["tool_name"] ?? "") ?></td><td><?= h($measurement["object_name"] ?? "—") ?></td><td><strong><?= h($measurement["reading_value"] ?? "") ?> <?= h($measurement["unit"] ?? "") ?></strong></td><td><?= (int)($measurement["trial_number"] ?? 1) ?></td><td><?= !empty($measurement["is_simulated"]) ? '<span class="badge badge-orange">Simulated</span>' : '<span class="badge badge-green">Actual</span>' ?></td><td><?= $measurement["is_accepted"] === null ? "Not assessed" : ((int)$measurement["is_accepted"] === 1 ? "Accepted" : "Needs review") ?></td><td><?= h($measurement["measured_at"] ?? "") ?></td></tr><?php endforeach; ?>
                </tbody></table></div><?php else: ?><div class="empty"><div class="empty-icon">📏</div><div class="empty-title">No measurement readings saved yet</div><div class="empty-text">Student readings will appear here after they save them in Measure or submit an Explore investigation.</div></div><?php endif; ?>
            </div>
            <div class="card"><div class="card-header"><div><div class="card-title">Student Data Table Builder Submissions</div><div class="card-subtitle">Tables saved by students from their recorded measurement readings.</div></div></div>
                <?php if ($teacherDataTableRows): ?><div class="table-wrap"><table><thead><tr><th>Student</th><th>Session</th><th>Title</th><th>Average</th><th>Data</th><th>Saved</th></tr></thead><tbody>
                    <?php foreach ($teacherDataTableRows as $dataTable): $measureTableRows=json_decode((string)($dataTable["rows_json"] ?? "[]"),true); if(!is_array($measureTableRows)) $measureTableRows=[]; $measureSources=json_decode((string)($dataTable["source_sessions_json"] ?? "[]"),true); if(!is_array($measureSources)) $measureSources=[]; ?><tr><td><?= h($dataTable["student_name"] ?? "Student") ?></td><td>Session <?= (int)$dataTable["session_id"] ?></td><td><strong><?= h($dataTable["table_title"] ?? "Data Table") ?></strong><br><small><?= h($dataTable["column1_heading"] ?? "") ?> · <?= h($dataTable["column2_heading"] ?? "") ?></small></td><td><?= h($dataTable["average_value"] ?? "—") ?> <?= h($dataTable["unit"] ?? "") ?></td><td><details><summary>View <?= count($measureTableRows) ?> rows</summary><pre style="white-space:pre-wrap;max-width:420px;overflow:auto;background:#f8fafc;padding:10px;border-radius:8px;"><?= h(json_encode($measureTableRows,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)) ?></pre><small>Source sessions: <?= h(implode(", ",array_map("intval",$measureSources))) ?></small></details></td><td><?= h($dataTable["created_at"] ?? "") ?></td></tr><?php endforeach; ?>
                </tbody></table></div><?php else: ?><div class="empty"><div class="empty-icon">📊</div><div class="empty-title">No student data tables yet</div><div class="empty-text">Saved data tables will appear here after students complete the Data Table Builder.</div></div><?php endif; ?>
            </div>

        <?php elseif ($activeTab === "investigations"): ?>


            <div class="page-header">

                <div>

                    <h1>
                        Investigations
                    </h1>

                    <p>
                        Monitor the scientific investigation stage
                        of the GLAME learning flow.
                    </p>

                </div>

            </div>


            <div class="stats-grid">

                <div class="stat-card">

                    <div class="stat-top">

                        <div>

                            <div class="stat-label">
                                Investigation Attempts
                            </div>

                            <div class="stat-value">
                                <?= numberFormat(
                                    $investigationAttempts
                                ) ?>
                            </div>

                        </div>

                        <div class="stat-icon stat-teal">
                            🔬
                        </div>

                    </div>

                </div>

            </div>


            <div class="card" id="journals">
                <div class="card-header">
                    <div>
                        <div class="card-title">Student Digital Science Journals</div>
                        <div class="card-subtitle">Review saved investigation reports from students assigned to your teacher account.</div>
                    </div>
                    <span class="badge"><?= numberFormat(count($teacherJournalRows)) ?> submissions</span>
                </div>
                <div class="card-body">
                    <?php if (count($teacherJournalRows) > 0): ?>
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th>Student</th><th>Session</th><th>Investigation</th><th>Conclusion</th><th>Submitted</th><th>Journal Answers</th><th>Teacher Rubric</th></tr></thead>
                                <tbody>
                                <?php foreach ($teacherJournalRows as $journal): ?>
                                    <tr>
                                        <td><strong><?= h($journal["student_name"] ?? "Student") ?></strong><br><small><?= h($journal["username"] ?? "") ?></small></td>
                                        <td>Week <?= (int)$journal["session_id"] ?></td>
                                        <td><?= h($journal["problem"] ?? "Science investigation") ?></td>
                                        <td><?= h($journal["conclusion"] ?? "No conclusion entered") ?></td>
                                        <td><?= h($journal["submitted_at"] ?? "Saved") ?></td>
                                        <td>
                                            <details>
                                                <summary>View complete journal</summary>
                                                <?php $journalFullDetails = [
                                                    "Problem" => $journal["problem"] ?? "",
                                                    "Hypothesis" => $journal["hypothesis"] ?? "",
                                                    "Materials" => $journal["materials"] ?? "",
                                                    "Procedure" => json_decode((string)($journal["procedure_text"] ?? "[]"), true) ?? ($journal["procedure_text"] ?? ""),
                                                    "Variables" => json_decode((string)($journal["variables_json"] ?? "{}"), true) ?? ($journal["variables_json"] ?? ""),
                                                    "Data Table / Student Entries" => json_decode((string)($journal["data_table_json"] ?? "{}"), true) ?? ($journal["data_table_json"] ?? ""),
                                                    "Graph Settings" => json_decode((string)($journal["graph_settings_json"] ?? "{}"), true) ?? ($journal["graph_settings_json"] ?? ""),
                                                    "Analysis Answers" => json_decode((string)($journal["analysis_answers_json"] ?? "{}"), true) ?? ($journal["analysis_answers_json"] ?? ""),
                                                    "Conclusion" => $journal["conclusion"] ?? "",
                                                    "Self Check" => json_decode((string)($journal["self_check_json"] ?? "{}"), true) ?? ($journal["self_check_json"] ?? "")
                                                ]; ?>
                                                <pre style="white-space:pre-wrap;overflow-wrap:anywhere;max-width:520px;max-height:360px;overflow:auto;font-size:12px;background:#f8fafc;padding:12px;border-radius:8px;"><?= h(json_encode($journalFullDetails, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                                            </details>
                                        </td>
                                        <td>
                                            <?php $journalMaxScore = ((int)$journal["session_id"] === 8) ? 25 : 4; ?>
                                            <form method="post" style="display:flex;flex-direction:column;gap:6px;min-width:110px;">
                                                <input type="hidden" name="save_journal_rubric" value="1">
                                                <input type="hidden" name="journal_id" value="<?= (int)$journal["id"] ?>">
                                                <input type="hidden" name="journal_review_csrf" value="<?= h($journalReviewCsrf) ?>">
                                                <label style="font-size:11px;color:#64748b;">Score (0–<?= $journalMaxScore ?>)</label>
                                                <input type="number" name="rubric_score" min="0" max="<?= $journalMaxScore ?>" step="1" value="<?= $journal["rubric_score"] !== null ? h($journal["rubric_score"]) : "" ?>" required style="width:90px;">
                                                <button type="submit" class="btn btn-sm">Save score</button>
                                            </form>
                                            <small>Current: <?= $journal["rubric_score"] !== null ? h($journal["rubric_score"]) . " / " . $journalMaxScore : "Not reviewed" ?></small>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="empty-state">No Digital Science Journals have been submitted by your students yet.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <div class="card-title">Student Measurement Records</div>
                        <div class="card-subtitle">Actual learner entries and simulated practice readings saved from the Measure section.</div>
                    </div>
                    <span class="badge"><?= numberFormat(count($teacherMeasurementRows)) ?> readings</span>
                </div>
                <div class="card-body">
                    <?php if (count($teacherMeasurementRows) > 0): ?>
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th>Student</th><th>Week</th><th>Measuring Tool</th><th>Reading</th><th>Source</th><th>Date</th></tr></thead>
                                <tbody>
                                <?php foreach ($teacherMeasurementRows as $measurement): ?>
                                    <tr>
                                        <td><?= h($measurement["student_name"] ?? "Student") ?></td>
                                        <td>Week <?= (int)$measurement["session_id"] ?></td>
                                        <td><?= h($measurement["tool_name"] ?? "") ?></td>
                                        <td><strong><?= h($measurement["reading_value"] ?? "") ?> <?= h($measurement["unit"] ?? "") ?></strong></td>
                                        <td><?= !empty($measurement["is_simulated"]) ? "Simulated practice" : "Learner entry" ?></td>
                                        <td><?= h($measurement["measured_at"] ?? "") ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="empty-state">No saved measurement readings are available yet.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <div class="card-title">Student Data Table Builder Submissions</div>
                        <div class="card-subtitle">Review the tables students created from saved measurements in Sessions 2–6.</div>
                    </div>
                    <span class="badge"><?= numberFormat(count($teacherDataTableRows)) ?> tables</span>
                </div>
                <div class="card-body">
                    <?php if (count($teacherDataTableRows) > 0): ?>
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th>Student</th><th>Table</th><th>Sources</th><th>Average</th><th>Saved Data</th><th>Date</th></tr></thead>
                                <tbody>
                                <?php foreach ($teacherDataTableRows as $dataTable): ?>
                                    <?php
                                        $dataRows = json_decode((string)$dataTable["rows_json"], true);
                                        if (!is_array($dataRows)) $dataRows = array();
                                        $sourceSessions = json_decode((string)($dataTable["source_sessions_json"] ?? "[]"), true);
                                        if (!is_array($sourceSessions)) $sourceSessions = array();
                                    ?>
                                    <tr>
                                        <td><?= h($dataTable["student_name"] ?? "Student") ?></td>
                                        <td><strong><?= h($dataTable["table_title"] ?? "Data Table") ?></strong><br><small><?= h($dataTable["column1_heading"] ?? "") ?> · <?= h($dataTable["column2_heading"] ?? "") ?></small></td>
                                        <td><?= h(implode(", ", array_map("intval", $sourceSessions))) ?></td>
                                        <td><strong><?= h($dataTable["average_value"] ?? "") ?> <?= h($dataTable["unit"] ?? "") ?></strong></td>
                                        <td>
                                            <details>
                                                <summary>View table</summary>
                                                <table style="margin-top:8px;">
                                                    <thead><tr><th><?= h($dataTable["column1_heading"] ?? "Measurement") ?></th><th><?= h($dataTable["column2_heading"] ?? "Reading") ?></th></tr></thead>
                                                    <tbody>
                                                    <?php foreach ($dataRows as $dataRow): ?>
                                                        <tr>
                                                            <td><?= h($dataRow["label"] ?? "") ?></td>
                                                            <td><?= h($dataRow["reading"] ?? "") ?> <?= h($dataRow["unit"] ?? "") ?><?= !empty($dataRow["simulated"]) ? " (Simulated)" : "" ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </details>
                                        </td>
                                        <td><?= h($dataTable["created_at"] ?? "") ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="empty-state">No student data tables have been submitted yet.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card" style="margin-bottom:22px;">
                <div class="card-header"><div><div class="card-title">Explore Investigation Scores</div><div class="card-subtitle">Scored investigation submissions saved by investigate.php, linked to the assigned student and session.</div></div><span class="badge"><?= numberFormat(count($teacherExploreSubmissionRows)) ?> submissions</span></div>
                <?php if ($teacherExploreSubmissionRows): ?><div class="table-wrap"><table><thead><tr><th>Student</th><th>Investigation</th><th>Key</th><th>Score</th><th>Percentage</th><th>Submitted</th><th>Answers</th></tr></thead><tbody>
                    <?php foreach ($teacherExploreSubmissionRows as $exploreRow): $explorePct=max(0,min(100,(float)$exploreRow["percentage"])); ?><tr><td><strong><?= h($exploreRow["student_name"] ?? "Student") ?></strong><br><small><?= h($exploreRow["username"] ?? "") ?></small></td><td><?= h($exploreRow["activity_name"] ?? "Investigation") ?></td><td><?= h($exploreRow["investigation_key"] ?? "") ?></td><td><?= h($exploreRow["score"] ?? 0) ?> / <?= h($exploreRow["total_questions"] ?? 0) ?></td><td><?= numberFormat($explorePct) ?>%</td><td><?= h($exploreRow["submitted_at"] ?? "") ?></td><td><details><summary>View responses</summary><pre style="white-space:pre-wrap;max-width:380px;overflow:auto;background:#f8fafc;padding:10px;border-radius:8px;"><?= h(json_encode(json_decode((string)($exploreRow["answers_json"] ?? "{}"),true),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)) ?></pre></details></td></tr><?php endforeach; ?>
                </tbody></table></div><?php else: ?><div class="empty"><div class="empty-icon">🔬</div><div class="empty-title">No scored Explore submissions yet</div><div class="empty-text">Students' saved investigation answers and scores will appear here after they submit Explore.</div></div><?php endif; ?>
            </div>

            <div class="card">

                <div class="card-header">

                    <div>

                        <div class="card-title">
                            Investigation Roadmap
                        </div>

                        <div class="card-subtitle">
                            Scientific investigation activities across the
                            learning sequence.
                        </div>

                    </div>

                </div>


                <div class="card-body">

                    <?php

                    $investigations = [

                        [
                            1,
                            "Science Journal – The Case of the Different Rulers"
                        ],

                        [
                            2,
                            "Thumb–Index Finger Span vs. Ruler"
                        ],

                        [
                            3,
                            "Mass Investigation"
                        ],

                        [
                            4,
                            "Volume Investigation"
                        ],

                        [
                            5,
                            "Time and Temperature Investigation"
                        ],

                        [
                            6,
                            "Whose Measurement Can We Trust?"
                        ],

                        [
                            7,
                            "Measuring and Comparing Plant Heights"
                        ],

                        [
                            8,
                            "Plan Your Investigation – Final Challenge"
                        ]

                    ];

                    ?>


                    <div class="lesson-grid">

                        <?php foreach (
                            $investigations
                            as $investigation
                        ): ?>

                            <div class="lesson-card">

                                <div
                                    class="lesson-cover"
                                    style="
                                        background:
                                        linear-gradient(
                                            135deg,
                                            #ECFDF5,
                                            #F0FDFA
                                        );
                                        color:#0F766E;
                                    "
                                >
                                    🔬
                                </div>

                                <div class="lesson-content">

                                    <div class="lesson-title">

                                        Week <?= h(
                                            $investigation[0]
                                        ) ?>

                                        —
                                        <?= h(
                                            $investigation[1]
                                        ) ?>

                                    </div>

                                    <div class="lesson-description">

                                        Students apply measurement,
                                        data organization, observation,
                                        and scientific reasoning.

                                    </div>

                                    <span
                                        class="badge badge-teal"
                                        style="
                                            background:#ECFDF5;
                                            color:#0F766E;
                                        "
                                    >
                                        Investigation
                                    </span>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>

            </div>


        <!--
        |--------------------------------------------------------------------------
        | CONTENT / LESSONS
        |--------------------------------------------------------------------------
        -->

        <?php elseif ($activeTab === "content"): ?>


            <div class="page-header">

                <div>

                    <h1>
                        Lesson Management
                    </h1>

                    <p>
                        Create, update, and organize learning content
                        for GLAME students.
                    </p>

                </div>


                <?php if ($editLesson): ?>

                    <a
                        href="teacher.php?tab=content"
                        class="btn btn-light"
                    >
                        ✕ Cancel Editing
                    </a>

                <?php endif; ?>

            </div>


            <div class="card" style="margin-bottom:22px;">
                <div class="card-header"><div><div class="card-title">Student Lesson Completion</div><div class="card-subtitle">Completion is read from lesson_progress, linked to the actual lesson title and assigned student.</div></div><span class="badge"><?= numberFormat(count(array_filter($teacherLessonRows, static function($r){ return (int)($r["completed"] ?? 0) === 1; }))) ?> completed records</span></div>
                <?php if ($teacherLessonRows): ?><div class="table-wrap"><table><thead><tr><th>Student</th><th>Lesson</th><th>Category</th><th>Status</th><th>Completed At</th></tr></thead><tbody>
                    <?php foreach ($teacherLessonRows as $lessonRow): ?><tr><td><strong><?= h($lessonRow["student_name"] ?? "Student") ?></strong><br><small><?= h($lessonRow["username"] ?? "") ?></small></td><td><?= h($lessonRow["lesson_title"] ?? ("Lesson #" . (int)$lessonRow["lesson_id"])) ?></td><td><?= h($lessonRow["category"] ?? "GLAME") ?></td><td><?= (int)$lessonRow["completed"] === 1 ? '<span class="badge badge-green">Completed</span>' : '<span class="badge badge-orange">In progress</span>' ?></td><td><?= !empty($lessonRow["completed_at"]) ? h(date("M j, Y g:i A", strtotime((string)$lessonRow["completed_at"]))) : "—" ?></td></tr><?php endforeach; ?>
                </tbody></table></div><?php else: ?><div class="empty"><div class="empty-icon">📚</div><div class="empty-title">No lesson completion records yet</div><div class="empty-text">When students pass a Quick Check, their lesson completion will appear here.</div></div><?php endif; ?>
            </div>

            <div class="card" style="margin-bottom:22px;">
                <div class="card-header"><div><div class="card-title">Student Quick Check Results</div><div class="card-subtitle">Every saved Quick Check attempt from Lessons, including attempts that need another try.</div></div><span class="badge"><?= numberFormat(count($teacherQuickCheckRows)) ?> attempts</span></div>
                <?php if ($teacherQuickCheckRows): ?><div class="table-wrap"><table><thead><tr><th>Student</th><th>Session</th><th>Score</th><th>Result</th><th>Answers</th><th>Attempted</th></tr></thead><tbody>
                    <?php foreach ($teacherQuickCheckRows as $quickRow): $quickMax = max(1,(float)$quickRow["max_score"]); $quickPercent = max(0,min(100,((float)$quickRow["score"]/$quickMax)*100)); ?>
                    <tr><td><strong><?= h($quickRow["student_name"] ?? "Student") ?></strong><br><small><?= h($quickRow["username"] ?? "") ?></small></td><td>Session <?= (int)$quickRow["session_id"] ?></td><td><strong><?= h($quickRow["score"]) ?> / <?= h($quickRow["max_score"]) ?></strong></td><td><?= numberFormat($quickPercent) ?>%</td><td><details><summary>View answers</summary><pre style="white-space:pre-wrap;max-width:360px;overflow:auto;background:#f8fafc;padding:10px;border-radius:8px;"><?= h(json_encode(json_decode((string)($quickRow["answers_json"] ?? "[]"), true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre></details></td><td><?= h($quickRow["attempted_at"] ?? "") ?></td></tr>
                    <?php endforeach; ?>
                </tbody></table></div><?php else: ?><div class="empty"><div class="empty-icon">🧠</div><div class="empty-title">No Quick Check attempts yet</div><div class="empty-text">Student scores and answer selections will appear here after submission.</div></div><?php endif; ?>
            </div>

            <!-- LESSON FORM -->

            <div
                class="card"
                style="margin-bottom:22px;"
            >

                <div class="card-header">

                    <div>

                        <div class="card-title">

                            <?= $editLesson
                                ? "Edit Lesson"
                                : "Create New Lesson" ?>

                        </div>

                        <div class="card-subtitle">

                            <?= $editLesson
                                ? "Update the selected learning lesson."
                                : "Add new learning content to GLAME." ?>

                        </div>

                    </div>

                </div>


                <div class="card-body">

                    <form method="POST">

                        <input
                            type="hidden"
                            name="lesson_id"
                            value="<?= h(
                                $editLesson["id"] ?? 0
                            ) ?>"
                        >


                        <div class="form-grid">


                            <div class="form-group">

                                <label class="form-label">
                                    Lesson Title
                                </label>

                                <input
                                    type="text"
                                    name="title"
                                    class="form-control"
                                    value="<?= h(
                                        $editLesson["title"] ?? ""
                                    ) ?>"
                                    placeholder="Example: Why Do We Measure?"
                                    required
                                >

                            </div>


                            <div class="form-group">

                                <label class="form-label">
                                    Category
                                </label>

                                <input
                                    type="text"
                                    name="category"
                                    class="form-control"
                                    value="<?= h(
                                        $editLesson["category"] ?? ""
                                    ) ?>"
                                    placeholder="Example: Measurement"
                                >

                            </div>


                            <div class="form-group">

                                <label class="form-label">
                                    Difficulty
                                </label>

                                <select
                                    name="difficulty"
                                    class="form-control"
                                >

                                    <option value="">
                                        Select difficulty
                                    </option>

                                    <option
                                        value="Beginner"
                                        <?= (
                                            ($editLesson["difficulty"] ?? "")
                                            === "Beginner"
                                        )
                                            ? "selected"
                                            : "" ?>
                                    >
                                        Beginner
                                    </option>

                                    <option
                                        value="Intermediate"
                                        <?= (
                                            ($editLesson["difficulty"] ?? "")
                                            === "Intermediate"
                                        )
                                            ? "selected"
                                            : "" ?>
                                    >
                                        Intermediate
                                    </option>

                                    <option
                                        value="Advanced"
                                        <?= (
                                            ($editLesson["difficulty"] ?? "")
                                            === "Advanced"
                                        )
                                            ? "selected"
                                            : "" ?>
                                    >
                                        Advanced
                                    </option>

                                </select>

                            </div>


                            <div class="form-group">

                                <label class="form-label">
                                    Image
                                </label>

                                <input
                                    type="text"
                                    name="image"
                                    class="form-control"
                                    value="<?= h(
                                        $editLesson["image"] ?? ""
                                    ) ?>"
                                    placeholder="Image URL or filename"
                                >

                            </div>


                            <div class="form-group full">

                                <label class="form-label">
                                    Description
                                </label>

                                <textarea
                                    name="description"
                                    class="form-control"
                                    placeholder="Short description of the lesson..."
                                ><?= h(
                                    $editLesson["description"] ?? ""
                                ) ?></textarea>

                            </div>


                            <div class="form-group full">

                                <label class="form-label">
                                    Lesson Content
                                </label>

                                <textarea
                                    name="content"
                                    class="form-control"
                                    style="min-height:220px;"
                                    placeholder="Enter the complete lesson content here..."
                                ><?= h(
                                    $editLesson["content"] ?? ""
                                ) ?></textarea>

                                <div class="form-help">
                                    You can enter the lesson explanation,
                                    examples, instructions, and learning
                                    material here.
                                </div>

                            </div>


                        </div>


                        <div
                            style="
                                display:flex;
                                gap:10px;
                                justify-content:flex-end;
                                flex-wrap:wrap;
                            "
                        >

                            <?php if ($editLesson): ?>

                                <a
                                    href="teacher.php?tab=content"
                                    class="btn btn-light"
                                >
                                    Cancel
                                </a>

                            <?php endif; ?>


                            <button
                                type="submit"
                                name="save_lesson"
                                class="btn btn-primary"
                            >

                                <?= $editLesson
                                    ? "💾 Update Lesson"
                                    : "➕ Create Lesson" ?>

                            </button>

                        </div>

                    </form>

                </div>

            </div>


            <!-- LESSON LIST -->

            <div class="card">

                <div class="card-header">

                    <div>

                        <div class="card-title">
                            Existing Lessons
                        </div>

                        <div class="card-subtitle">
                            <?= numberFormat(
                                count($lessons)
                            ) ?>
                            lesson(s) currently stored.
                        </div>

                    </div>

                </div>


                <div class="card-body">


                    <?php if (count($lessons) > 0): ?>

                        <div class="lesson-grid">

                            <?php foreach (
                                $lessons
                                as $lesson
                            ): ?>

                                <div class="lesson-card">


                                    <div class="lesson-cover">

                                        <?php

                                        $imageValue =
                                            trim(
                                                $lesson["image"]
                                                ?? ""
                                            );

                                        if (
                                            $imageValue !== ""
                                        ):

                                        ?>

                                            <img
                                                src="<?= h(
                                                    $imageValue
                                                ) ?>"
                                                alt="<?= h(
                                                    $lesson["title"]
                                                    ?? "Lesson"
                                                ) ?>"
                                                style="
                                                    width:100%;
                                                    height:100%;
                                                    object-fit:cover;
                                                "
                                                onerror="
                                                    this.style.display='none';
                                                    this.nextElementSibling.style.display='flex';
                                                "
                                            >

                                            <span
                                                style="
                                                    display:none;
                                                    align-items:center;
                                                    justify-content:center;
                                                    width:100%;
                                                    height:100%;
                                                "
                                            >
                                                📚
                                            </span>

                                        <?php else: ?>

                                            📚

                                        <?php endif; ?>

                                    </div>


                                    <div class="lesson-content">

                                        <div class="lesson-title">

                                            <?= h(
                                                $lesson["title"]
                                                ?? "Untitled Lesson"
                                            ) ?>

                                        </div>


                                        <div class="lesson-description">

                                            <?= h(
                                                $lesson["description"]
                                                ?? "No description available."
                                            ) ?>

                                        </div>


                                        <div class="lesson-meta">

                                            <?php if (
                                                !empty(
                                                    $lesson["category"]
                                                )
                                            ): ?>

                                                <span
                                                    class="badge badge-blue"
                                                >
                                                    <?= h(
                                                        $lesson["category"]
                                                    ) ?>
                                                </span>

                                            <?php endif; ?>


                                            <?php if (
                                                !empty(
                                                    $lesson["difficulty"]
                                                )
                                            ): ?>

                                                <span
                                                    class="badge badge-purple"
                                                >
                                                    <?= h(
                                                        $lesson["difficulty"]
                                                    ) ?>
                                                </span>

                                            <?php endif; ?>

                                        </div>


                                        <div class="lesson-actions">

                                            <?php if (
                                                $lessonOwnerColumn !== null &&
                                                isset($lesson[$lessonOwnerColumn]) &&
                                                (int)$lesson[$lessonOwnerColumn] === $teacherId
                                            ): ?>

                                            <a
                                                href="
                                                    teacher.php?tab=content
                                                    &edit=<?= (int)(
                                                        $lesson["id"]
                                                    ) ?>
                                                "
                                                class="small-btn"
                                                style="
                                                    background:#EFF6FF;
                                                    color:#2563EB;
                                                "
                                            >
                                                ✏️ Edit
                                            </a>


                                            <form
                                                method="POST"
                                                style="display:inline;"
                                                onsubmit="
                                                    return confirm(
                                                        'Delete this lesson? This action cannot be undone.'
                                                    );
                                                "
                                            >

                                                <input
                                                    type="hidden"
                                                    name="lesson_id"
                                                    value="<?= (int)(
                                                        $lesson["id"]
                                                    ) ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    name="delete_lesson"
                                                    class="small-btn"
                                                    style="
                                                        background:#FEF2F2;
                                                        color:#DC2626;
                                                    "
                                                >
                                                    🗑️ Delete
                                                </button>

                                            </form>

                                            <?php else: ?>
                                                <span class="badge badge-gray">Shared curriculum</span>
                                            <?php endif; ?>

                                        </div>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="empty">

                            <div class="empty-icon">
                                📚
                            </div>

                            <div class="empty-title">
                                No lessons yet
                            </div>

                            <div class="empty-text">
                                Create your first lesson using
                                the form above.
                            </div>

                        </div>

                    <?php endif; ?>


                </div>

            </div>


        <!--
        |--------------------------------------------------------------------------
        | SETTINGS
        |--------------------------------------------------------------------------
        -->

        <?php elseif ($activeTab === "settings"): ?>


            <div class="page-header">

                <div>

                    <h1>
                        Teacher Settings
                    </h1>

                    <p>
                        Manage teacher security and dashboard preferences.
                    </p>

                </div>

            </div>


            <div class="two-column">


                <!-- SECURITY -->

                <div class="card">

                    <div class="card-header">

                        <div>

                            <div class="card-title">
                                Dashboard Security
                            </div>

                            <div class="card-subtitle">
                                Protect teacher-only information.
                            </div>

                        </div>

                    </div>


                    <div class="card-body">


                        <div class="info-panel">

                            <strong>
                                🔐 Teacher PIN Protection
                            </strong>

                            Your teacher dashboard uses a session-based
                            PIN before allowing access to management
                            features.

                        </div>


                        <div
                            style="
                                height:20px;
                            "
                        ></div>


                        <form method="POST">


                            <div class="form-group">

                                <label class="form-label">
                                    Current PIN
                                </label>

                                <input
                                    type="password"
                                    name="current_pin"
                                    class="form-control"
                                    placeholder="Current PIN"
                                    required
                                >

                            </div>


                            <div class="form-group">

                                <label class="form-label">
                                    New PIN
                                </label>

                                <input
                                    type="password"
                                    name="new_pin"
                                    class="form-control"
                                    placeholder="New PIN"
                                    minlength="4"
                                    required
                                >

                            </div>


                            <div class="form-group">

                                <label class="form-label">
                                    Confirm New PIN
                                </label>

                                <input
                                    type="password"
                                    name="confirm_pin"
                                    class="form-control"
                                    placeholder="Confirm new PIN"
                                    minlength="4"
                                    required
                                >

                            </div>


                            <button
                                type="submit"
                                name="change_pin"
                                class="btn btn-primary"
                            >
                                🔑 Change PIN
                            </button>

                        </form>


                    </div>

                </div>


                <!-- SESSION -->

                <div class="card">

                    <div class="card-header">

                        <div>

                            <div class="card-title">
                                Teacher Session
                            </div>

                            <div class="card-subtitle">
                                Current account information.
                            </div>

                        </div>

                    </div>


                    <div class="card-body">


                        <div class="setting-row">

                            <div>

                                <div class="setting-title">
                                    Teacher Name
                                </div>

                                <div class="setting-description">
                                    Name currently stored in your session.
                                </div>

                            </div>

                            <strong>
                                <?= h($teacherName) ?>
                            </strong>

                        </div>


                        <div class="setting-row">

                            <div>

                                <div class="setting-title">
                                    Teacher Email
                                </div>

                                <div class="setting-description">
                                    Email associated with the account.
                                </div>

                            </div>

                            <strong
                                style="
                                    font-size:12px;
                                "
                            >
                                <?= h($teacherEmail) ?>
                            </strong>

                        </div>


                        <div class="setting-row">

                            <div>

                                <div class="setting-title">
                                    Account Role
                                </div>

                                <div class="setting-description">
                                    Access level for this account.
                                </div>

                            </div>

                            <span class="badge badge-purple">
                                Teacher
                            </span>

                        </div>


                        <div
                            style="
                                margin-top:20px;
                            "
                        >

                            <form method="POST">

                                <button
                                    type="submit"
                                    name="lock_dashboard"
                                    class="btn btn-warning"
                                >
                                    🔒 Lock Dashboard
                                </button>

                            </form>

                        </div>


                    </div>

                </div>


            </div>


        <!--
        |--------------------------------------------------------------------------
        | SHARE
        |--------------------------------------------------------------------------
        -->

        <?php elseif ($activeTab === "share"): ?>


            <div class="page-header">

                <div>

                    <h1>
                        Share GLAME
                    </h1>

                    <p>
                        Prepare a simple teacher sharing code for your
                        classroom or demonstration.
                    </p>

                </div>

            </div>


            <?php

            /* Permanent classroom code is fetched from the database above. */
            ?>


            <div class="two-column">


                <div class="card">

                    <div class="card-header">

                        <div>

                            <div class="card-title">
                                Classroom Share Code
                            </div>

                            <div class="card-subtitle">
                                Use this code when introducing the
                                GLAME learning environment.
                            </div>

                        </div>

                    </div>


                    <div class="card-body">

                        <div class="share-box">

                            <div
                                style="
                                    font-size:12px;
                                    color:#64748B;
                                    font-weight:700;
                                "
                            >
                                GLAME TEACHER CODE
                            </div>


                            <div class="share-code">
                                <?= h($shareCode !== "" ? $shareCode : "Code storage unavailable") ?>
                            </div>


                            <button
                                type="button"
                                class="btn btn-primary"
                                onclick="copyShareCode()"
                            >
                                📋 Copy Code
                            </button>

                            <form method="post" style="margin-top:12px;">
                                <input type="hidden" name="student_manage_csrf" value="<?= h($_SESSION["student_manage_csrf"]) ?>">
                                <button type="submit" name="regenerate_share_code" class="btn btn-light" onclick="return confirm('Generate a new classroom code? The current code will stop working for future joins.');">
                                    🔄 Generate New Code
                                </button>
                            </form>


                            <div
                                id="copyMessage"
                                style="
                                    margin-top:10px;
                                    font-size:11px;
                                    color:#15803D;
                                    display:none;
                                "
                            >
                                Code copied.
                            </div>

                        </div>

                    </div>

                </div>


                <div class="card">

                    <div class="card-header">

                        <div>

                            <div class="card-title">
                                GLAME Learning Flow
                            </div>

                            <div class="card-subtitle">
                                Core areas of the student experience.
                            </div>

                        </div>

                    </div>


                    <div class="card-body">


                        <div class="setting-row">

                            <div>

                                <div class="setting-title">
                                    🎮 Games
                                </div>

                                <div class="setting-description">
                                    Practice concepts through interactive
                                    game-based learning.
                                </div>

                            </div>

                        </div>


                        <div class="setting-row">

                            <div>

                                <div class="setting-title">
                                    📚 Lessons
                                </div>

                                <div class="setting-description">
                                    Learn measurement concepts and
                                    scientific ideas.
                                </div>

                            </div>

                        </div>


                        <div class="setting-row">

                            <div>

                                <div class="setting-title">
                                    📝 Activities
                                </div>

                                <div class="setting-description">
                                    Apply knowledge through learning tasks.
                                </div>

                            </div>

                        </div>


                        <div class="setting-row">

                            <div>

                                <div class="setting-title">
                                    📏 Measure
                                </div>

                                <div class="setting-description">
                                    Practice accurate measurement using
                                    standard units.
                                </div>

                            </div>

                        </div>


                        <div class="setting-row">

                            <div>

                                <div class="setting-title">
                                    🔬 Explore
                                </div>

                                <div class="setting-description">
                                    Investigate questions and organize
                                    scientific data.
                                </div>

                            </div>

                        </div>


                    </div>

                </div>


            </div>


        <?php endif; ?>


    </section>


<?php endif; ?>


</main>


<!--
|--------------------------------------------------------------------------
| MOBILE BOTTOM NAVIGATION
|--------------------------------------------------------------------------
-->



<script>

    /*
    |--------------------------------------------------------------------------
    | MOBILE SIDEBAR
    |--------------------------------------------------------------------------
    */

    function toggleSidebar() {

        const sidebar =
            document.getElementById("sidebar");

        const overlay =
            document.getElementById("sidebarOverlay");

        if (!sidebar || !overlay) {
            return;
        }

        sidebar.classList.toggle("open");

        overlay.classList.toggle("open");
    }


    function closeSidebar() {

        const sidebar =
            document.getElementById("sidebar");

        const overlay =
            document.getElementById("sidebarOverlay");

        if (!sidebar || !overlay) {
            return;
        }

        sidebar.classList.remove("open");

        overlay.classList.remove("open");
    }


    /*
    |--------------------------------------------------------------------------
    | COPY SHARE CODE
    |--------------------------------------------------------------------------
    */

    function copyShareCode() {

        const code =
            <?= json_encode(
                $shareCode ?? ""
            ) ?>;

        if (!code) {
            return;
        }


        if (
            navigator.clipboard &&
            navigator.clipboard.writeText
        ) {

            navigator.clipboard
                .writeText(code)
                .then(function () {

                    showCopyMessage();

                })
                .catch(function () {

                    fallbackCopy(code);

                });

        } else {

            fallbackCopy(code);

        }
    }


    function fallbackCopy(text) {

        const input =
            document.createElement("textarea");

        input.value = text;

        document.body.appendChild(input);

        input.select();

        try {

            document.execCommand("copy");

            showCopyMessage();

        } catch (error) {

            alert(
                "Copy failed. Please copy the code manually."
            );

        }

        document.body.removeChild(input);
    }


    function showCopyMessage() {

        const message =
            document.getElementById("copyMessage");

        if (!message) {
            return;
        }

        message.style.display = "block";

        setTimeout(function () {

            message.style.display = "none";

        }, 2500);
    }


    /*
    |--------------------------------------------------------------------------
    | CLOSE MOBILE SIDEBAR WHEN NAV LINK IS CLICKED
    |--------------------------------------------------------------------------
    */

    document
        .querySelectorAll(".nav-link")
        .forEach(function(link) {

            link.addEventListener(
                "click",
                function() {

                    closeSidebar();

                }
            );

        });


    /*
    |--------------------------------------------------------------------------
    | CLOSE SIDEBAR WITH ESCAPE
    |--------------------------------------------------------------------------
    */

    document.addEventListener(
        "keydown",
        function(event) {

            if (event.key === "Escape") {

                closeSidebar();

            }

        }
    );

</script>



<script>
document.addEventListener("DOMContentLoaded", function () {
    const viewport = document.getElementById("teacherActivityListViewport");
    const toggle = document.getElementById("teacherActivityShowToggle");
    if (!viewport || !toggle) return;
    toggle.addEventListener("click", function () {
        const expanded = viewport.classList.toggle("is-expanded");
        toggle.setAttribute("aria-expanded", expanded ? "true" : "false");
        toggle.innerHTML = expanded ? 'Show less <span>⌄</span>' : 'Show more activities <span>⌄</span>' ;
        if (!expanded) viewport.scrollIntoView({behavior:"smooth", block:"nearest"});
    });
});
    
    
</script>
    
    <script>
let logoutDestination = 'logout.php';

function showLogoutConfirmation(event, link) {
    event.preventDefault();

    logoutDestination = link.href;
    document.getElementById('logoutConfirm').classList.add('show');

    return false;
}

function closeLogoutConfirmation() {
    document.getElementById('logoutConfirm').classList.remove('show');
}

document.getElementById('confirmLogoutBtn').addEventListener('click', function () {
    window.location.href = logoutDestination;
});

document.getElementById('logoutConfirm').addEventListener('click', function (event) {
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
</body>

</html>