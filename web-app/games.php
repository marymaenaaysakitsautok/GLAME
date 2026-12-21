<?php

// Resolve the MeasureMate app root from this student page's location.
$measuremateRoot = __DIR__;

/*
|--------------------------------------------------------------------------
| MEASUREMATE - GAMES
|--------------------------------------------------------------------------
| 8 Weekly Games
|
| Week 1 - Unit Match Blast
| Week 2 - Ruler Rush
| Week 3 - Balance the Scale
| Week 4 - Fill It Up!
| Week 5 - Time Trial & Thermo Challenge
| Week 6 - Bullseye Lab
| Week 7 - Graph Gurus
| Week 8 - Measure Master - Final Challenge
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/check_login.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/glame_session_access.php';

mysqli_report(MYSQLI_REPORT_OFF);

/*
|--------------------------------------------------------------------------
| CURRENT USER
|--------------------------------------------------------------------------
*/

$userId    = (int) ($_SESSION["user_id"] ?? 0);
$userName  = $_SESSION["user_name"] ?? "Student";
$userEmail = $_SESSION["user_email"] ?? "";
$userRole  = $_SESSION["user_role"] ?? "student";

$page = "games";

/* Profile photo + initial for the shared header/sidebar (same logic as index.php). */
$userProfilePic = "";
if (isset($conn) && $conn instanceof mysqli && $userId) {
    $profileStmt = @$conn->prepare("SELECT profile_pic FROM users WHERE id = ? LIMIT 1");
    if ($profileStmt) {
        $profileStmt->bind_param("i", $userId);
        if ($profileStmt->execute()) {
            $profileResult = $profileStmt->get_result();
            if ($profileResult && ($profileRow = $profileResult->fetch_assoc())) {
                $candidatePic = trim((string)($profileRow["profile_pic"] ?? ""));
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

/* Central teacher-controlled access: one switch controls every GLAME component. */
$teacherIdForGames = glameGetAssignedTeacherId($conn, (int)$userId);
$weekSettings = glameGetSessionAccess($conn, $teacherIdForGames);
$availableWeeks = array_fill(1, 8, false);
for ($gameWeek = 1; $gameWeek <= 8; $gameWeek++) {
    $availableWeeks[$gameWeek] = glameSessionIsUnlocked($conn, (int)$userId, $gameWeek);
}

/* Games AJAX requests use a page-specific CSRF token. */
if (empty($_SESSION["games_csrf"])) {
    $_SESSION["games_csrf"] = bin2hex(random_bytes(32));
}
$gamesCsrfToken = (string)$_SESSION["games_csrf"];

/* Show saved student attempts and best scores on the games page. */
$gameHistoryByWeek = array_fill(1, 8, ["attempts" => 0, "best_percentage" => null]);
$gameTitleToWeek = [
    "Unit Match Blast" => 1,
    "Ruler Rush" => 2,
    "Balance the Scale" => 3,
    "Fill It Up!" => 4,
    "Time Trial & Thermo Challenge" => 5,
    "Bullseye Lab" => 6,
    "Graph Gurus" => 7,
    "Measure Master - Final Challenge" => 8
];
$historyStmt = @$conn->prepare("SELECT activity_name, COUNT(*) AS attempts, MAX(percentage) AS best_percentage FROM activity_progress WHERE user_id = ? AND activity_type = 'game' GROUP BY activity_name");
if ($historyStmt) {
    $historyStmt->bind_param("i", $userId);
    $historyStmt->execute();
    $historyResult = $historyStmt->get_result();
    while ($historyResult && ($historyRow = $historyResult->fetch_assoc())) {
        $historyWeek = $gameTitleToWeek[$historyRow["activity_name"]] ?? 0;
        if ($historyWeek >= 1 && $historyWeek <= 8) {
            $gameHistoryByWeek[$historyWeek] = [
                "attempts" => (int)$historyRow["attempts"],
                "best_percentage" => is_numeric($historyRow["best_percentage"]) ? round((float)$historyRow["best_percentage"], 1) : null
            ];
        }
    }
    $historyStmt->close();
}


/*
|--------------------------------------------------------------------------
| JSON RESPONSE HELPER
|--------------------------------------------------------------------------
*/

function jsonResponse($success, $message = "", $extra = [])
{
    header("Content-Type: application/json");

    echo json_encode(
        array_merge(
            [
                "success" => $success,
                "message" => $message
            ],
            $extra
        )
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| AWARD BADGE
|--------------------------------------------------------------------------
|
| The documentation defines these five main badges:
|
| Unit Explorer
| Length Pro
| Mass Master
| Volume Wizard
| Time & Temp Ace
| Error Buster
| Data Detective
|
| The function checks whether the badge exists first.
| If your badges table uses the expected id/name structure,
| it will automatically add the badge to student_badges.
|
|--------------------------------------------------------------------------
*/

function awardBadge($conn, $userId, $badgeName)
{
    if ($userId <= 0 || trim($badgeName) === "") {
        return false;
    }

    $badgeName = trim($badgeName);

    $stmt = @$conn->prepare(
        "SELECT id FROM badges WHERE name = ? LIMIT 1"
    );

    if (!$stmt) {
        return false;
    }

    $stmt->bind_param("s", $badgeName);
    $stmt->execute();

    $result = $stmt->get_result();

    if (!$result || $result->num_rows === 0) {
        $stmt->close();
        return false;
    }

    $badge = $result->fetch_assoc();
    $badgeId = (int) $badge["id"];

    $stmt->close();

    /*
    |--------------------------------------------------------------------------
    | Add badge to student_badges
    |--------------------------------------------------------------------------
    */

    $insert = @$conn->prepare(
        "INSERT IGNORE INTO student_badges (user_id, badge_id)
         VALUES (?, ?)"
    );

    if (!$insert) {
        return false;
    }

    $insert->bind_param(
        "ii",
        $userId,
        $badgeId
    );

    $ok = $insert->execute();

    $insert->close();

    return $ok;
}

/* Save the structured attempt and mark the Games stage for this session. */
function glameRecordGameAttempt(mysqli $db, int $userId, int $sessionNumber, float $score, float $maxScore, float $percentage): array
{
    $summary = array(
        "attempt_type" => "practice",
        "first_score" => null,
        "current_score" => round($percentage, 2),
        "growth" => null
    );
    if ($userId <= 0 || $sessionNumber < 1 || $sessionNumber > 8) return $summary;

    $existingCount = 0;
    $countStmt = @$db->prepare("SELECT COUNT(*) FROM glame_game_attempts WHERE user_id = ? AND session_id = ?");
    if ($countStmt) {
        $countStmt->bind_param("ii", $userId, $sessionNumber);
        if ($countStmt->execute()) {
            $countStmt->bind_result($attemptCount);
            $countStmt->fetch();
            $existingCount = (int)$attemptCount;
        }
        $countStmt->close();
    }

    $firstScore = null;
    $firstStmt = @$db->prepare(
        "SELECT percentage FROM glame_game_attempts
         WHERE user_id = ? AND session_id = ? AND attempt_type = 'pre'
         ORDER BY id ASC LIMIT 1"
    );
    if ($firstStmt) {
        $firstStmt->bind_param("ii", $userId, $sessionNumber);
        if ($firstStmt->execute()) {
            $firstStmt->bind_result($storedFirstScore);
            if ($firstStmt->fetch()) $firstScore = (float)$storedFirstScore;
        }
        $firstStmt->close();
    }

    $experimentDone = false;
    $experimentStmt = @$db->prepare(
        "SELECT id FROM glame_step_progress
         WHERE user_id = ? AND session_id = ? AND step_code = 'E' AND status = 'done'
         LIMIT 1"
    );
    if ($experimentStmt) {
        $experimentStmt->bind_param("ii", $userId, $sessionNumber);
        if ($experimentStmt->execute()) {
            $experimentStmt->store_result();
            $experimentDone = $experimentStmt->num_rows > 0;
        }
        $experimentStmt->close();
    }

    $attemptType = "practice";
    if ($existingCount === 0 && !$experimentDone) {
        $attemptType = "pre";
        $firstScore = round($percentage, 2);
    } elseif ($experimentDone && $firstScore !== null) {
        $replayStmt = @$db->prepare(
            "SELECT id FROM glame_game_attempts
             WHERE user_id = ? AND session_id = ? AND attempt_type = 'replay'
             LIMIT 1"
        );
        $hasReplay = false;
        if ($replayStmt) {
            $replayStmt->bind_param("ii", $userId, $sessionNumber);
            if ($replayStmt->execute()) {
                $replayStmt->store_result();
                $hasReplay = $replayStmt->num_rows > 0;
            }
            $replayStmt->close();
        }
        if (!$hasReplay) $attemptType = "replay";
    }

    $save = @$db->prepare(
        "INSERT INTO glame_game_attempts
            (user_id, session_id, attempt_type, score, max_score, percentage, played_at)
         VALUES (?, ?, ?, ?, ?, ?, NOW())"
    );
    if ($save) {
        $save->bind_param("iisddd", $userId, $sessionNumber, $attemptType, $score, $maxScore, $percentage);
        @$save->execute();
        $save->close();
    }

    if (function_exists("glameMarkStepProgress")) {
        glameMarkStepProgress($db, $userId, $sessionNumber, "G", $percentage);
    }

    $summary["attempt_type"] = $attemptType;
    $summary["first_score"] = $firstScore;
    if ($attemptType === "replay" && $firstScore !== null) {
        $summary["growth"] = round($percentage - $firstScore, 2);
    }
    return $summary;
}


/*
|--------------------------------------------------------------------------
| SAVE GAME PROGRESS
|--------------------------------------------------------------------------
*/

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["save_game_progress"])
) {

    if ($userId <= 0) {
        jsonResponse(false, "User is not logged in.");
    }
    $submittedGamesToken = (string)($_POST["csrf_token"] ?? "");
    if ($submittedGamesToken === "" || !hash_equals($gamesCsrfToken, $submittedGamesToken)) {
        http_response_code(403);
        jsonResponse(false, "Your game session expired. Refresh the page and try again.");
    }

    $activityType = "game";
    $activityName = trim((string)($_POST["activity_name"] ?? ""));
    $score = (int)($_POST["score"] ?? 0);
    $combo = (int)($_POST["combo"] ?? 0);
    $week = (int)($_POST["week"] ?? 0);
    $allowedGames = [
        2 => ["Ruler Rush", 8, "Length Pro"],
        3 => ["Balance the Scale", 6, "Mass Master"],
        4 => ["Fill It Up!", 6, "Volume Wizard"],
        5 => ["Time Trial & Thermo Challenge", 7, "Time & Temp Ace"],
        6 => ["Bullseye Lab", 10, "Error Buster"],
        7 => ["Graph Gurus", 8, "Data Detective"],
        8 => ["Measure Master - Final Challenge", 10, "Measure Master"]
    ];
    if (!isset($allowedGames[$week]) || $activityName !== $allowedGames[$week][0]) {
        jsonResponse(false, "Invalid game information.");
    }
    if (!glameSessionIsUnlocked($conn, (int)$userId, $week)) {
        http_response_code(403);
        jsonResponse(false, "Session " . $week . " is locked by your teacher.", ["locked" => true]);
    }
    $totalQuestions = (int)$allowedGames[$week][1];
    $badgeName = (string)$allowedGames[$week][2];
    $score = max(0, min($score, $totalQuestions));
    $combo = max(0, min($combo, $score));
    $percentage = ($score / $totalQuestions) * 100;
    $points = (int)round($percentage) + ($combo * 2);

    /*
    |--------------------------------------------------------------------------
    | SAVE ACTIVITY
    |--------------------------------------------------------------------------
    */

    $stmt = @$conn->prepare(
        "INSERT INTO activity_progress
        (
            user_id,
            activity_type,
            activity_name,
            score,
            total_questions,
            percentage,
            completed_at
        )
        VALUES (?, ?, ?, ?, ?, ?, NOW())"
    );

    if (!$stmt) {
        jsonResponse(
            false,
            "Could not prepare database statement."
        );
    }

    $stmt->bind_param(
        "issiid",
        $userId,
        $activityType,
        $activityName,
        $score,
        $totalQuestions,
        $percentage
    );

    $saved = $stmt->execute();

    $stmt->close();


    /*
    |--------------------------------------------------------------------------
    | UPDATE STUDENT PROGRESS
    |--------------------------------------------------------------------------
    */

    if ($saved) {
        $gameAttemptSummary = glameRecordGameAttempt($conn, $userId, $week, (float)$score, (float)$totalQuestions, (float)$percentage);

        /*
        |--------------------------------------------------------------------------
        | Check if student_progress row exists
        |--------------------------------------------------------------------------
        */

        $progressExists = false;

        $check = @$conn->prepare(
            "SELECT user_id
             FROM student_progress
             WHERE user_id = ?
             LIMIT 1"
        );

        if ($check) {

            $check->bind_param(
                "i",
                $userId
            );

            $check->execute();

            $result = $check->get_result();

            $progressExists =
                $result &&
                $result->num_rows > 0;

            $check->close();
        }


        /*
        |--------------------------------------------------------------------------
        | UPDATE EXISTING PROGRESS
        |--------------------------------------------------------------------------
        */

        if ($progressExists) {

            /*
            | Update only fields that are known to exist
            | in the current MeasureMate database.
            */

            $update = @$conn->prepare(
                "UPDATE student_progress
                 SET
                    games_completed =
                        (SELECT COUNT(DISTINCT activity_name)
                         FROM activity_progress
                         WHERE user_id = ? AND activity_type = 'game'),
                    games_total =
                        CASE
                            WHEN COALESCE(games_total, 0) < 8
                            THEN 8
                            ELSE games_total
                        END,
                    total_points =
                        COALESCE(total_points, 0) + ?,
                    recent_activity = ?
                 WHERE user_id = ?"
            );

            if ($update) {

                $recentActivity =
                    "Completed " . $activityName;

                $update->bind_param(
                    "iisi",
                    $userId,
                    $points,
                    $recentActivity,
                    $userId
                );

                @$update->execute();

                $update->close();
            }

        } else {

            /*
            |--------------------------------------------------------------------------
            | CREATE PROGRESS ROW
            |--------------------------------------------------------------------------
            */

            $insertProgress = @$conn->prepare(
                "INSERT INTO student_progress
                (
                    user_id,
                    games_completed,
                    games_total,
                    total_points,
                    recent_activity
                )
                VALUES (?, (SELECT COUNT(DISTINCT activity_name) FROM activity_progress WHERE user_id = ? AND activity_type = 'game'), 8, ?, ?)"
            );

            if ($insertProgress) {

                $recentActivity =
                    "Completed " . $activityName;

                $insertProgress->bind_param(
                    "iiis",
                    $userId,
                    $userId,
                    $points,
                    $recentActivity
                );

                @$insertProgress->execute();

                $insertProgress->close();
            }
        }


        /*
        |--------------------------------------------------------------------------
        | AWARD BADGE
        |--------------------------------------------------------------------------
        */

        $badgeAwarded = false;

        if ($badgeName !== "") {

            /*
            | Badge is normally awarded after a successful
            | game completion.
            */

            if ($percentage >= 60) {

                $badgeAwarded =
                    awardBadge(
                        $conn,
                        $userId,
                        $badgeName
                    );
            }
        }


        /*
        |--------------------------------------------------------------------------
        | FINAL CHALLENGE - TRY ALL FIVE MAIN BADGES
        |--------------------------------------------------------------------------
        */

        if (
            $week === 8 &&
            $percentage >= 60
        ) {

            $finalBadges = [
                "Unit Explorer",
                "Length Pro",
                "Mass Master",
                "Volume Wizard",
                "Time & Temp Ace"
            ];

            foreach ($finalBadges as $finalBadge) {

                awardBadge(
                    $conn,
                    $userId,
                    $finalBadge
                );
            }
        }


        jsonResponse(
            true,
            "Game progress saved successfully.",
            [
                "badge_awarded" =>
                    $badgeAwarded,
                "points" =>
                    $points,
                "growth" => $gameAttemptSummary
            ]
        );
    }


    jsonResponse(
        false,
        "Failed to save game progress."
    );
}


/*
|--------------------------------------------------------------------------
| WEEK 1 - UNIT MATCH BLAST SAVE
|--------------------------------------------------------------------------
| Saves the real memory-game score without changing the generic
| quiz score rules used by the other games.
|--------------------------------------------------------------------------
*/

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["save_unit_match"])
) {

    if ($userId <= 0) {
        jsonResponse(false, "User is not logged in.");
    }
    $submittedGamesToken = (string)($_POST["csrf_token"] ?? "");
    if ($submittedGamesToken === "" || !hash_equals($gamesCsrfToken, $submittedGamesToken)) {
        http_response_code(403);
        jsonResponse(false, "Your game session expired. Refresh the page and try again.");
    }
    if (empty($availableWeeks[1])) {
        jsonResponse(false, "Unit Match Blast is currently locked by your teacher.");
    }
    $score = max(0, min((int)($_POST["score"] ?? 0), 260));
    $totalScore = 260; /* simplified game: 3x10 + 4x20 + 5x30 match points */
    $percentage = ($score / $totalScore) * 100;
    $points = (int)round($percentage);
    $coins = max(0, min((int)($_POST["coins"] ?? 0), 999));

    /* Save the completed Week 1 game. */
    $stmt = @$conn->prepare(
        "INSERT INTO activity_progress
        (
            user_id,
            activity_type,
            activity_name,
            score,
            total_questions,
            percentage,
            completed_at
        )
        VALUES (?, 'game', 'Unit Match Blast', ?, ?, ?, NOW())"
    );

    if (!$stmt) {
        jsonResponse(false, "Could not prepare Unit Match Blast database statement.");
    }

    $stmt->bind_param(
        "iiid",
        $userId,
        $score,
        $totalScore,
        $percentage
    );

    $saved = $stmt->execute();
    $stmt->close();

    if (!$saved) {
        jsonResponse(false, "Could not save Unit Match Blast score.");
    }
    $gameAttemptSummary = glameRecordGameAttempt($conn, $userId, 1, (float)$score, (float)$totalScore, (float)$percentage);
    if ($coins > 0) {
        $coinReason = "Unit Match Blast game reward";
        $coinSave = @$conn->prepare("INSERT INTO glame_coins (user_id, session_id, amount, reason, created_at) VALUES (?, 1, ?, ?, NOW())");
        if ($coinSave) {
            $coinSave->bind_param("iis", $userId, $coins, $coinReason);
            @$coinSave->execute();
            $coinSave->close();
        }
    }

    /* Update the existing student progress row. */
    $progressExists = false;

    $check = @$conn->prepare(
        "SELECT user_id
         FROM student_progress
         WHERE user_id = ?
         LIMIT 1"
    );

    if ($check) {
        $check->bind_param("i", $userId);
        $check->execute();
        $result = $check->get_result();
        $progressExists = $result && $result->num_rows > 0;
        $check->close();
    }

    $recentActivity = "Completed Unit Match Blast";

    if ($progressExists) {
        $update = @$conn->prepare(
            "UPDATE student_progress
             SET
                games_completed = (SELECT COUNT(DISTINCT activity_name) FROM activity_progress WHERE user_id = ? AND activity_type = 'game'),
                games_total = CASE
                    WHEN COALESCE(games_total, 0) < 8 THEN 8
                    ELSE games_total
                END,
                total_points = COALESCE(total_points, 0) + ?,
                recent_activity = ?
             WHERE user_id = ?"
        );

        if ($update) {
            $update->bind_param("iisi", $userId, $points, $recentActivity, $userId);
            @$update->execute();
            $update->close();
        }
    } else {
        $insertProgress = @$conn->prepare(
            "INSERT INTO student_progress
            (
                user_id,
                games_completed,
                games_total,
                total_points,
                recent_activity
            )
            VALUES (?, (SELECT COUNT(DISTINCT activity_name) FROM activity_progress WHERE user_id = ? AND activity_type = 'game'), 8, ?, ?)"
        );

        if ($insertProgress) {
            $insertProgress->bind_param("iiis", $userId, $userId, $points, $recentActivity);
            @$insertProgress->execute();
            $insertProgress->close();
        }
    }

    /*
    | Award Unit Explorer at 60% or higher.
    | The existing awardBadge() function uses the current badges table.
    */
    $badgeAwarded = false;

    if ($percentage >= 60) {
        $badgeAwarded = awardBadge(
            $conn,
            $userId,
            "Unit Explorer"
        );
    }

    jsonResponse(
        true,
        "Unit Match Blast saved successfully.",
        [
            "badge_awarded" => $badgeAwarded,
            "points" => $points,
            "coins" => $coins,
            "percentage" => round($percentage, 2),
            "growth" => $gameAttemptSummary
        ]
    );
}


/*
|--------------------------------------------------------------------------
| WEEK 1 - UNIT MATCH BLAST LEADERBOARD
|--------------------------------------------------------------------------
*/

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["get_unit_match_leaderboard"])
) {
    if ($userId <= 0) jsonResponse(false, "User is not logged in.");
    $submittedGamesToken = (string)($_POST["csrf_token"] ?? "");
    if ($submittedGamesToken === "" || !hash_equals($gamesCsrfToken, $submittedGamesToken)) {
        http_response_code(403);
        jsonResponse(false, "Your game session expired. Refresh the page and try again.");
    }
    $rows = [];
    if ($teacherIdForGames > 0) {
        $stmt = @$conn->prepare(
            "SELECT u.name, MAX(ap.score) AS best_score
             FROM activity_progress ap
             INNER JOIN users u ON u.id = ap.user_id
             WHERE ap.activity_type = 'game'
               AND ap.activity_name = 'Unit Match Blast'
               AND u.teacher_id = ?
             GROUP BY u.id, u.name
             ORDER BY best_score DESC, u.name ASC
             LIMIT 10"
        );
        if ($stmt) {
            $stmt->bind_param("i", $teacherIdForGames);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $bestScore = (int)$row["best_score"];
                    $rows[] = ["name" => $row["name"], "score" => $bestScore, "percentage" => round(min(100, ($bestScore / 260) * 100), 1)];
                }
            }
            $stmt->close();
        }
    }
    jsonResponse(true, "Leaderboard loaded.", ["leaderboard" => $rows]);
}


/*
|--------------------------------------------------------------------------
| LEADERBOARD
|--------------------------------------------------------------------------
|
| Uses the existing activity_progress table.
| No new leaderboard table is required.
|--------------------------------------------------------------------------
*/

$leaderboard = [];

$leaderboardQuery = false;
if ($teacherIdForGames > 0) {
    $leaderboardStmt = @$conn->prepare(
        "SELECT u.name, MAX(ap.percentage) AS best_percentage
         FROM activity_progress ap
         INNER JOIN users u ON u.id = ap.user_id
         WHERE ap.activity_type = 'game' AND u.teacher_id = ?
         GROUP BY ap.user_id, u.name
         ORDER BY best_percentage DESC, u.name ASC
         LIMIT 10"
    );
    if ($leaderboardStmt) {
        $leaderboardStmt->bind_param("i", $teacherIdForGames);
        $leaderboardStmt->execute();
        $leaderboardQuery = $leaderboardStmt->get_result();
    }
}

if ($leaderboardQuery) {
    while ($row = mysqli_fetch_assoc($leaderboardQuery)) {
        $leaderboard[] = $row;
    }
    if (isset($leaderboardStmt) && $leaderboardStmt instanceof mysqli_stmt) {
        $leaderboardStmt->close();
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Games - GLAME
    </title>
<style>
/* GLAME GAMES - one stylesheet, same shell as index.php / activities.php */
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

    --header-h: 70px;      /* same as index.php */
    --menu-size: 42px;     /* menu button size (38px on small phones) */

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
   HEADER  (matched to the topbar in index.php)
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

.top-header .header-left { display: contents; }

.top-header .brand {
    position: absolute;
    left: 50%; top: 50%;
    transform: translate(-50%, -50%);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-width: 0;
    max-width: calc(100% - 190px);   /* never runs under the menu button or the right icons */
    margin: 0;
    text-align: center;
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
    margin: 0;
    font-size: 22px;
    line-height: 1.2;
    font-weight: 850;
    letter-spacing: 1.5px;
    color: transparent;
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
    margin: 0;
}

.top-header .header-button {
    width: 39px; height: 39px;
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
    display: inline-flex; align-items: center; justify-content: center;
    overflow: hidden;
    width: 42px; height: 42px;
    border: 2px solid #d9e8eb;
    border-radius: 50%;
    background: linear-gradient(135deg, #218d87, #6bc7b6);
    color: #fff;
    font-size: 16px;
    font-weight: 800;
}

.header-profile-avatar img,
.sidebar-avatar img { display: block; width: 100%; height: 100%; object-fit: cover; }

/* =====================================================
   MENU BUTTON  (same size, look and placement as index.php;
   top is derived from the header height so it stays centered)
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
    transition: transform .15s ease, box-shadow .15s ease;
    z-index: 1210;
}

.index-menu-button:hover {
    background: linear-gradient(135deg, #B9DFED 0%, #42B6A7 100%);
    box-shadow: 0 5px 14px rgba(23, 43, 67, .22);
}

/* =========================================================
   SIDEBAR  (same design and drawer behavior as index.php)
========================================================= */

.index-sidebar {
    position: fixed;
    top: var(--header-h); left: 0; bottom: 0;
    width: min(300px, 86vw);
    display: flex; flex-direction: column;
    padding: 20px 14px 16px;
    background: #fff;
    color: var(--ink);
    border-right: 1px solid var(--border);
    box-shadow: 14px 0 34px rgba(23, 40, 63, .18);
    overflow-y: auto;
    overscroll-behavior: contain;
    transform: translateX(-105%);
    visibility: hidden;
    transition: transform .26s ease, visibility .26s;
    z-index: 1100;
}
.index-sidebar.open { transform: translateX(0); visibility: visible; }

.index-sidebar .sidebar-title {
    margin: 14px 12px 8px;
    color: #8493a4;
    font-size: 10.5px; font-weight: 800;
    letter-spacing: 1.4px;
    text-transform: uppercase;
}
.index-sidebar .sidebar-title:first-child { margin-top: 2px; }

.index-sidebar .sidebar-link {
    display: flex; align-items: center; gap: 12px;
    min-height: 46px;
    padding: 10px 14px;
    margin-bottom: 4px;
    color: #43566b;
    font-size: 14.5px; font-weight: 600;
    border-radius: 12px;
    transition: background .15s, color .15s, transform .15s;
}
.index-sidebar .sidebar-link:hover {
    color: #1b7f7a;
    background: #e4f4f1;
    transform: translateX(2px);
}
.index-sidebar .sidebar-link.active {
    color: #fff;
    background: linear-gradient(110deg, #1c304b, #315a70);
    box-shadow: 0 5px 12px rgba(28, 48, 75, .18);
}
.index-sidebar .sidebar-link-icon { width: 24px; flex: 0 0 24px; text-align: center; font-size: 18px; }

.index-sidebar .sidebar-logout {
    display: flex; align-items: center; gap: 10px;
    min-height: 44px;
    margin: 8px 0 16px;
    padding: 10px 14px;
    color: #b64d4d;
    font-size: 14px; font-weight: 700;
    border-radius: 12px;
    transition: background .15s;
}
.index-sidebar .sidebar-logout:hover { background: #fdeeee; }

.index-sidebar .sidebar-profile { margin-top: auto; padding-top: 16px; border-top: 1px solid var(--border); }
.sidebar-profile-link {
    display: block;
    padding: 10px;
    color: inherit;
    background: #f7f9fb;
    border-radius: 14px;
    transition: background .15s;
}
.sidebar-profile-link:hover { background: #e4f4f1; }
.index-sidebar .sidebar-profile-user { display: flex; align-items: center; gap: 11px; min-width: 0; }
.index-sidebar .sidebar-avatar {
    width: 42px; height: 42px; flex: 0 0 42px;
    display: flex; align-items: center; justify-content: center;
    overflow: hidden;
    font-size: 16px; font-weight: 800;
    color: #fff;
    background: linear-gradient(135deg, #218d87, #6bc7b6);
    border-radius: 50%;
}
.index-sidebar .sidebar-user-info { display: flex; flex-direction: column; min-width: 0; }
.index-sidebar .sidebar-user-info strong {
    color: var(--ink); font-size: 14px;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.index-sidebar .sidebar-user-info span { color: var(--muted); font-size: 12px; }

.index-sidebar-overlay {
    position: fixed;
    top: var(--header-h); right: 0; bottom: 0; left: 0;
    display: block;
    background: rgba(15, 28, 44, .42);
    visibility: hidden;
    opacity: 0;
    pointer-events: none;
    transition: opacity .25s ease, visibility .25s ease;
    z-index: 1050;
}
.index-sidebar-overlay.show { visibility: visible; opacity: 1; pointer-events: auto; }

/* Lock page scroll behind the open drawer on tablets/phones */
body.nav-locked { overflow: hidden; }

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

/* ---------- Game structure ---------- */
.games-page{width:100%;min-width:0}
.games-page,.games-page *{min-width:0}
.game-area{display:none}
.game-area.active{display:block;scroll-margin-top:84px}
.feedback{display:none}
.feedback.show{display:block}
.game-result{display:none}
.game-result.show{display:block}
.answers{display:grid}
.game-card-button,.game-button,.unit-match-button{border:0;cursor:pointer;font-weight:800}
.game-card-button:disabled{cursor:not-allowed}
.game-lock-note{display:block;margin-top:10px;color:var(--muted);font-size:.85rem;font-weight:700}
.game-card.is-locked{opacity:.85}

/* Mission widget */
.game-mission-widget{margin-top:14px;padding:13px 14px;text-align:left}
.game-mission-head{display:flex;align-items:center;justify-content:space-between;gap:8px;font-weight:800;color:var(--ink)}
.game-mission-sub{color:var(--muted);font-size:12px;margin:5px 0 10px}
.game-mission-track{height:10px;width:100%;border-radius:999px;background:#e7eef2;overflow:hidden}
.game-mission-fill{height:100%;width:0;transition:width .35s ease}
.game-mission-stages{display:flex;justify-content:space-between;gap:4px;margin-top:8px;color:#8b95a8;font-size:11px}
.game-mission-stages span.active{color:var(--teal-dark);font-weight:900}

/* Unit Match Blast (card flip) */
.unit-match-wrap{width:100%}
.unit-match-card{position:relative;border:0;padding:0;background:transparent;cursor:pointer;perspective:900px;touch-action:manipulation}
.unit-match-card:disabled{cursor:default}
.unit-match-card-inner{position:relative;display:block;width:100%;height:100%;transition:transform .35s ease;transform-style:preserve-3d}
.unit-match-card.revealed .unit-match-card-inner,.unit-match-card.matched .unit-match-card-inner{transform:rotateY(180deg)}
.unit-match-front,.unit-match-back{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;text-align:center;
  border-radius:14px;padding:8px;backface-visibility:hidden;-webkit-backface-visibility:hidden}
.unit-match-front{position:absolute;color:#fff;font-size:26px;font-weight:900;overflow:hidden}
.unit-match-front::before{content:"";position:absolute;inset:6px;border:1.5px dashed rgba(255,255,255,.35);border-radius:10px;pointer-events:none}
.unit-match-card-mark{position:relative;display:flex;align-items:center;justify-content:center;border-radius:50%;
  background:rgba(255,255,255,.14);border:2px solid rgba(255,255,255,.48)}
.unit-match-back{transform:rotateY(180deg);font-weight:800;line-height:1.3}
.unit-match-icon-only{line-height:1}
.unit-match-card.matched{pointer-events:none}
.unit-match-quiz{max-width:650px;margin:0 auto}
.unit-match-quiz-header{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin:12px 0}
.unit-match-quiz-timer{font-size:18px;font-weight:900;color:#c4162c}
.unit-match-quiz-question{padding:18px;border:1px solid var(--border);border-radius:14px;background:#f7f9fb;
  text-align:center;font-size:19px;font-weight:800;line-height:1.5}
.unit-match-quiz-answers{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-top:14px}
.unit-match-quiz-answer{padding:13px 14px;cursor:pointer;text-align:left;font-weight:600;font-size:14px}
.unit-match-quiz-answer:disabled{cursor:default}
.unit-match-result{text-align:center}
.unit-match-badge{font-weight:700}

@media (prefers-reduced-motion:reduce){*,*::before,*::after{transition:none!important;animation:none!important}}
@media (max-width:900px){.index-main-content{padding:24px 18px 38px}}
@media (max-width:700px){.unit-match-quiz-answers{grid-template-columns:minmax(0,1fr)}}
@media (max-width:650px){
  :root{--header-h:66px;--menu-size:38px}
  .top-header{padding:8px 10px 8px 60px}
  .top-header .brand{left:60px;right:auto;transform:translateY(-50%);justify-content:flex-start;gap:7px;max-width:calc(100% - 160px)}
  .top-header .brand-logo{width:37px;height:37px;flex-basis:37px;padding:4px;border-radius:12px}
  .top-header .brand-name{font-size:17px}
  .top-header .brand-subtitle{font-size:8px;letter-spacing:.35px;max-width:190px}
  .top-header .header-actions{right:9px;gap:5px}
  .top-header .header-button{width:34px;height:34px;border-radius:10px;font-size:15px}
  .top-header .header-profile-avatar{width:34px;height:34px;font-size:14px}
  .index-menu-button{left:10px;font-size:22px}
  .index-main-content{padding:18px 12px 30px}
  .unit-match-quiz-question{font-size:17px}
}
@media (max-width:380px){
  .top-header .brand-subtitle{display:none}
  .top-header .brand-name{font-size:15px}
  .top-header .header-actions{right:6px}
  .top-header .header-button,.top-header .header-profile-avatar{width:30px;height:30px}
}

/* ---------- Games visual layer ---------- */



.index-content-container{max-width:1160px}
.games-page{max-width:1160px;margin:0 auto}
.games-page h1,.games-page h2,.games-page h3{color:var(--ink);letter-spacing:-.2px}

/* Page header */
.games-header{display:grid;grid-template-columns:auto 1fr;column-gap:14px;align-items:center;text-align:left;
  margin:0 0 16px;padding:18px 20px;background:#fff;border:1px solid var(--border);border-radius:18px;box-shadow:var(--shadow)}
.games-header-icon{grid-row:span 2;width:52px;height:52px;display:flex;align-items:center;justify-content:center;font-size:26px;
  border-radius:15px;background:linear-gradient(135deg,#e8f7f3,#edf3fa);border:1px solid #d9ebe7}
.games-header h1{font-size:clamp(20px,3vw,26px);font-weight:800;line-height:1.2}
.games-header p{margin-top:2px;color:var(--muted);font-size:14px}

/* Notice when no teacher is linked */
.games-link-notice{margin:0 0 16px;padding:14px 16px;background:#fff;border:1px solid var(--border);border-left:4px solid #FFAA00;border-radius:14px}
.games-link-notice p{margin:6px 0 10px;color:var(--muted);font-size:14px}

/* Progress summary (inserted by JS) */
.games-progress-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:0 0 16px}
.games-progress-summary-item{display:flex;flex-direction:column;gap:2px;padding:11px 14px;background:#fff;border:1px solid var(--border);border-radius:14px}
.games-progress-summary-item span{font-size:10px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted)}
.games-progress-summary-item strong{font-size:20px;font-weight:800;color:var(--teal-dark);line-height:1.2}

/* Week tracker */
.week-tracker{display:grid;grid-template-columns:repeat(8,minmax(0,1fr));gap:8px;margin:0 0 18px}
.week-item{padding:9px 4px 10px;text-align:center;background:#fff;border:1px solid var(--border);border-top:3px solid var(--border);border-radius:12px}
.week-item.is-open{border-top-color:var(--teal)}
.week-item.is-completed{border-top-color:#00C878;background:#f6fdf9}
.week-item.is-locked{border-top-color:#cbd5e1;background:#f8fafc;opacity:.85}
.week-number{font-size:9px;font-weight:800;letter-spacing:.06em;color:var(--muted)}
.week-icon{font-size:20px;line-height:1.4}
.week-name{font-size:11px;font-weight:700;line-height:1.25;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.week-status-pill{display:inline-block;margin-top:4px;padding:1px 7px;border-radius:999px;font-size:9px;font-weight:800;background:#eef3f7;color:var(--muted)}
.week-item.is-open .week-status-pill{background:#e8f6f3;color:var(--teal-dark)}
.week-item.is-completed .week-status-pill{background:#e3f8ee;color:#0a7a4a}

/* Game cards */
.game-selection{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;align-items:stretch}
.game-card{position:relative;display:flex;flex-direction:column;padding:18px;overflow:hidden;background:#fff;border:1px solid var(--border);
  border-radius:17px;box-shadow:var(--shadow-sm);transition:transform .2s ease,box-shadow .2s ease,border-color .2s ease}
.game-card::before{content:"";position:absolute;inset:0 0 auto;height:4px;background:linear-gradient(90deg,#218d87,#77c9b9)}
.game-card.is-completed::before{background:linear-gradient(90deg,#00a862,#00C878)}
.game-card.is-locked::before{background:#cbd5e1}
.game-card:hover{transform:translateY(-3px);border-color:#c7e5df;box-shadow:0 13px 28px rgba(23,40,63,.09)}
.game-card.is-locked:hover{transform:none;border-color:var(--border);box-shadow:var(--shadow-sm)}
.game-card-icon{width:52px;height:52px;margin-bottom:12px;display:flex;align-items:center;justify-content:center;font-size:26px;
  border-radius:15px;background:linear-gradient(135deg,#e8f7f3,#edf3fa);border:1px solid #d9ebe7}
.game-card h3{margin-bottom:6px;padding-right:70px;font-size:16.5px;font-weight:800;line-height:1.3}
.game-card p{flex:1;color:var(--muted);font-size:13px;line-height:1.6}
.game-card-meta{display:flex;flex-wrap:wrap;gap:6px;margin:12px 0 14px}
.game-tag{padding:3px 9px;font-size:10.5px;font-weight:700;line-height:1.4;border-radius:999px;background:#eef3f7;color:#475a70;border:1px solid #e1e9f0}
.badge-tag{background:#fff4dc;color:#8a5a00;border-color:#ffe2a3}
.game-card.is-completed .game-progress-tag{background:#e3f8ee;color:#0a7a4a;border-color:#bfeed7}
.game-status-pill{position:absolute;top:16px;right:14px;padding:3px 9px;border-radius:999px;font-size:10px;font-weight:800;background:#e8f6f3;color:var(--teal-dark)}
.game-status-pill.is-done{background:#e3f8ee;color:#0a7a4a}
.game-status-pill.is-locked{background:#eef1f5;color:#64748b}

/* Buttons */
.game-card-button,.game-button,.unit-match-button{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:44px;padding:10px 16px;
  font-size:13px;line-height:1.2;border-radius:11px;color:#102c3b;background:linear-gradient(105deg,#d9edf0,#59bfae);
  transition:transform .15s ease,background .15s ease}
.game-card-button{width:100%}
.game-card-button:hover:not(:disabled),.game-button:hover,.unit-match-button:hover{background:linear-gradient(105deg,#cbe7e9,#43ad9d);transform:translateY(-1px)}
.game-button.secondary,.unit-match-button.secondary{background:#fff;color:var(--glame-navy);border:1px solid #cfdae5}
.game-button.secondary:hover,.unit-match-button.secondary:hover{background:#f3f7fa}
.game-card.is-locked .game-card-button,.game-card-button:disabled{background:#e9edf2;color:#7b8798;border:1px solid #dce3ea;transform:none}

/* Playing mode: focus on the game */
.games-page.is-playing .games-header,.games-page.is-playing .games-progress-summary,
.games-page.is-playing .week-tracker,.games-page.is-playing .leaderboard,
.games-page.is-playing .games-link-notice{display:none}

/* Game area */
.game-area{padding:clamp(14px,2.5vw,24px);background:#fff;border:1px solid var(--border);border-radius:18px;box-shadow:var(--shadow-sm)}
.game-top{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px 12px;margin-bottom:14px}
.game-top h2{font-size:clamp(17px,2.6vw,22px);font-weight:800;line-height:1.25}
.question-counter{display:inline-flex;align-items:center;padding:5px 12px;font-size:12px;font-weight:800;border-radius:999px;background:#e8f6f3;color:var(--teal-dark);text-align:center}
.game-hud{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-bottom:10px}
.hud-box{display:flex;flex-direction:column;align-items:center;gap:2px;padding:8px 6px;background:#f7f9fb;border:1px solid var(--border);border-radius:12px}
.hud-label{font-size:10px;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:var(--muted)}
.hud-value{font-size:clamp(15px,2vw,19px);font-weight:800;line-height:1.2;overflow-wrap:anywhere}
.game-progress{height:6px;margin-bottom:14px;border-radius:999px;background:#e7eef2;overflow:hidden}
.game-progress>span{display:block;height:100%;width:0;border-radius:999px;background:linear-gradient(90deg,#218d87,#65c6b3);transition:width .3s ease}
.question-box,.special-box{padding:clamp(14px,3vw,20px);margin-bottom:12px;background:#f7f9fb;border:1px solid var(--border);border-radius:14px}
.special-box{text-align:center;background:#fff}
.question-box h3{font-size:clamp(16px,2.3vw,20px);font-weight:800;line-height:1.4}
.special-big{margin:10px 0;font-size:clamp(28px,8vw,44px);font-weight:800}
.game-mission-widget{background:#f7f9fb;border:1px solid var(--border);border-radius:14px}
.game-mission-fill{background:linear-gradient(90deg,#218d87,#65c6b3)}
.game-mission-widget[data-game="final"] .game-mission-fill,.game-mission-widget[data-game="bullseye"] .game-mission-fill{background:linear-gradient(90deg,#F3263E,#FFAA00)}
.answers{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.answer-button{min-height:52px;padding:12px 14px;font-size:14px;font-weight:600;line-height:1.4;text-align:left;color:var(--ink);
  background:#fff;border:1.5px solid #cfdae5;border-radius:12px;cursor:pointer;touch-action:manipulation;transition:background .15s ease,border-color .15s ease}
.answer-button:hover:not(:disabled){background:#e8f6f3;border-color:var(--teal)}
.answer-button.correct{background:#e3f8ee;border-color:#00C878;color:#0a6b43}
.answer-button.wrong{background:#fdecee;border-color:#F3263E;color:#a5121f}
.answer-button:disabled{cursor:default}
.feedback{margin:12px 0;padding:12px 14px;border-radius:12px;font-size:14px;line-height:1.5;font-weight:600}
.feedback.correct-feedback{background:#e3f8ee;color:#0a6b43;border-left:4px solid #00C878}
.feedback.wrong-feedback{background:#fdecee;color:#a5121f;border-left:4px solid #F3263E}
.game-controls{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;margin-top:14px}

/* Results */
.game-result,.unit-match-result{text-align:center;padding:clamp(12px,3vw,24px)}
.result-icon,.unit-match-result-icon{font-size:46px;line-height:1.2}
.game-result h2,.unit-match-result h2{margin:4px 0 6px;font-size:clamp(20px,3vw,26px);font-weight:800}
.score-display,.unit-match-score{margin:6px 0;font-size:clamp(30px,6vw,42px);font-weight:800;color:var(--teal-dark);line-height:1.15}
.game-result p,.unit-match-result p{max-width:520px;margin:6px auto;color:var(--muted);font-size:14px;line-height:1.6}
.game-save-status{font-size:12px;font-weight:700}
.badge-result,.unit-match-badge{max-width:520px;margin:12px auto;padding:12px 14px;font-size:13px;line-height:1.5;background:#fff4dc;border:1px solid #ffe2a3;border-radius:14px}
.game-result .game-button{margin:4px}

/* Unit Match Blast */
.unit-match-intro{margin:0 0 12px;padding:12px 14px;text-align:left;background:#e8f6f3;border:1px solid #cfeae4;border-radius:14px}
.unit-match-intro h3{margin-bottom:3px;font-size:15px;font-weight:800}
.unit-match-intro p{color:var(--muted);font-size:13px;line-height:1.5}
.unit-match-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-bottom:10px}
.unit-match-stat{display:flex;flex-direction:column;align-items:center;gap:2px;padding:8px 6px;background:#f7f9fb;border:1px solid var(--border);border-radius:12px}
.unit-match-stat-label{font-size:10px;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:var(--muted)}
.unit-match-stat-value{font-size:clamp(15px,2vw,18px);font-weight:800}
.unit-match-message{margin:0 0 12px;padding:9px 12px;font-size:13px;font-weight:700;text-align:center;line-height:1.4;background:#e6f2fc;color:#0a4f8a;border-radius:12px;overflow-wrap:anywhere}
.unit-match-grid{display:grid;gap:clamp(8px,2vw,12px);width:min(100%,520px);margin:0 auto 14px}
.unit-match-grid-level-1{grid-template-columns:repeat(3,minmax(0,1fr))}
.unit-match-grid-level-2{grid-template-columns:repeat(4,minmax(0,1fr))}
.unit-match-grid-level-3{grid-template-columns:repeat(5,minmax(0,1fr))}
.unit-match-card,.unit-match-card-inner{min-height:clamp(62px,17vw,96px)}
.unit-match-front{background:linear-gradient(135deg,#1c304b 0%,#2b5a73 58%,#43B5A0 100%);box-shadow:0 5px 12px rgba(23,40,63,.15)}
.unit-match-card-pattern{display:none}
.unit-match-card-mark{width:clamp(26px,8vw,36px);height:clamp(26px,8vw,36px);font-size:clamp(15px,4.5vw,20px)}
.unit-match-back{background:#fff;border:2px solid var(--teal);box-shadow:0 5px 12px rgba(23,40,63,.08);overflow-wrap:anywhere}
.unit-match-icon-only{font-size:clamp(26px,8vw,40px)}
.unit-match-card.matched .unit-match-back{background:#e3f8ee;border-color:#00C878}
.unit-match-card.wrong .unit-match-back{background:#fdecee;border-color:#F3263E}
.unit-match-actions{display:flex;flex-wrap:wrap;justify-content:center;gap:8px;margin-top:14px}
.unit-match-growth,.unit-match-leaderboard{max-width:560px;margin:14px auto 0;padding:14px;text-align:left;background:#f7f9fb;border:1px solid var(--border);border-radius:14px}
.unit-match-growth-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:10px 0}
.unit-match-growth-item{display:flex;flex-direction:column;align-items:center;padding:8px 4px;background:#fff;border:1px solid var(--border);border-radius:12px;font-size:12px;color:var(--muted)}
.unit-match-growth-item strong{font-size:18px;color:var(--teal-dark)}
.unit-match-leaderboard h3{margin:0 0 8px;font-size:15px}
.unit-match-leaderboard-row{display:grid;grid-template-columns:36px minmax(0,1fr) auto;gap:8px;align-items:center;padding:8px 6px;border-bottom:1px solid var(--border);font-size:13px}
.unit-match-leaderboard-row:last-child{border-bottom:0}
.unit-match-quiz-answer{background:#fff;border:1.5px solid #cfdae5;border-radius:12px;color:var(--ink)}
.unit-match-quiz-answer:hover:not(:disabled){background:#e8f6f3;border-color:var(--teal)}
.unit-match-quiz-answer.correct{background:#e3f8ee;border-color:#00C878}
.unit-match-quiz-answer.wrong{background:#fdecee;border-color:#F3263E}

/* Class leaderboard */
.leaderboard{margin-top:22px;padding:16px 18px;background:#fff;border:1px solid var(--border);border-radius:18px;box-shadow:var(--shadow-sm)}
.leaderboard h3{margin:0 0 10px;font-size:17px;font-weight:800}
.leader-row{display:grid;grid-template-columns:44px minmax(0,1fr) 64px;gap:8px;align-items:center;padding:9px 8px;border-bottom:1px solid var(--border);font-size:13px}
.leader-row:last-child{border-bottom:0}
.leaderboard p{color:var(--muted);font-size:14px}

/* Responsive */
@media (max-width:1000px){.game-selection{grid-template-columns:repeat(2,minmax(0,1fr))}.week-tracker{grid-template-columns:repeat(4,minmax(0,1fr))}}
@media (max-width:650px){
  .games-header{padding:14px;column-gap:12px}
  .games-header-icon{width:42px;height:42px;font-size:21px}
  .games-progress-summary{gap:8px}.games-progress-summary-item{padding:8px 10px}.games-progress-summary-item strong{font-size:16px}
  .week-status-pill{display:none}
  .game-selection{grid-template-columns:minmax(0,1fr);gap:12px}
  .game-area{padding:12px;border-radius:16px}
  .answers{grid-template-columns:minmax(0,1fr)}
  .game-controls .game-button{flex:1 1 130px}
  .unit-match-stats{grid-template-columns:repeat(2,minmax(0,1fr))}
  .unit-match-actions .unit-match-button{flex:1 1 100%}
  .game-result .game-button{width:100%;margin:4px 0}
  .leader-row{grid-template-columns:34px minmax(0,1fr) 56px}
  .unit-match-quiz-question{padding:14px}
}
@media (max-width:430px){.games-progress-summary{grid-template-columns:repeat(2,minmax(0,1fr))}.unit-match-actions .unit-match-button{width:100%}}
@media (max-width:380px){.week-tracker{gap:6px}.week-name{font-size:10px}.game-hud{gap:6px}.hud-value{font-size:14px}.unit-match-grid{gap:6px}}

    
    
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

<header class="top-header has-external-menu">
    <div class="header-left">
        
        <a href="index.php?page=home" class="brand" aria-label="GLAME home">
            <div class="brand-logo"><img src="./G-logo.png" alt="GLAME logo"></div>
            <div class="brand-text">
                <div class="brand-name">GLAME</div>
                <div class="brand-subtitle">Games. Lessons. Activity. Measure. Explore.</div>
            </div>
        </a>
    </div>
    <div class="header-actions">
        <a href="index.php?page=settings" class="header-button" title="Settings" aria-label="Settings">⚙️</a>
        <a href="profile.php" class="avatar header-avatar header-profile-avatar" title="View profile" aria-label="Open your profile">
            <?php if (!empty($userProfilePic)): ?>
                <img src="<?= htmlspecialchars((string)$userProfilePic, ENT_QUOTES, 'UTF-8') ?>" alt="Your profile photo">
            <?php else: ?>
                <?= htmlspecialchars((string)($profileInitial ?? strtoupper(substr(trim((string)($userName ?? 'Student')), 0, 1)) ?: 'S'), ENT_QUOTES, 'UTF-8') ?>
            <?php endif; ?>
        </a>
    </div>
</header>



<!-- =========================================================
     MENU BUTTON
========================================================= -->

<button
    class="index-menu-button"
    id="indexMenuButton"
    onclick="toggleIndexSidebar()"
    aria-label="Open navigation menu"
    aria-controls="indexSidebar"
    aria-expanded="false"
    type="button"
>

    ☰

</button>



<!-- =========================================================
     SIDEBAR
========================================================= -->

<aside class="index-sidebar" id="indexSidebar" aria-label="Student navigation">
    <div class="sidebar-title">STUDENT LEARNING</div>
    <a class="sidebar-link " href="index.php?page=home"><span class="sidebar-link-icon">🏠</span><span>Home</span></a>
    <a class="sidebar-link active" href="games.php"><span class="sidebar-link-icon">🎮</span><span>Games</span></a>
    <a class="sidebar-link " href="lessons.php"><span class="sidebar-link-icon">📚</span><span>Lessons</span></a>
    <a class="sidebar-link " href="activities.php"><span class="sidebar-link-icon">📝</span><span>Activities</span></a>
    <a class="sidebar-link " href="measure.php"><span class="sidebar-link-icon">📏</span><span>Measure</span></a>
    <a class="sidebar-link " href="investigate.php"><span class="sidebar-link-icon">🔎</span><span>Explore</span></a>

    <div class="sidebar-title">ACCOUNT</div>
    <a class="sidebar-link " href="progress.php"><span class="sidebar-link-icon">📊</span><span>My Progress</span></a>
    <a class="sidebar-link " href="index.php?page=settings"><span class="sidebar-link-icon">⚙️</span><span>Settings</span></a>
<a href="logout.php" class="sidebar-logout"
   onclick="return showLogoutConfirmation(event, this);">
    <span aria-hidden="true">↪</span>
    <span>Logout</span>
</a>

    <div class="sidebar-profile">
        <a href="profile.php" class="sidebar-profile-link" aria-label="View your profile">
            <div class="sidebar-profile-user">
                <div class="sidebar-avatar">
                    <?php if (!empty($userProfilePic)): ?>
                        <img src="<?= htmlspecialchars((string)$userProfilePic, ENT_QUOTES, 'UTF-8') ?>" alt="Your profile photo">
                    <?php else: ?>
                        <?= htmlspecialchars((string)($profileInitial ?? strtoupper(substr(trim((string)($userName ?? 'Student')), 0, 1)) ?: 'S'), ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?>
                </div>
                <div class="sidebar-user-info">
                    <strong><?= htmlspecialchars((string)($userName ?? 'Student'), ENT_QUOTES, 'UTF-8') ?></strong>
                    <span>Student account · View profile</span>
                </div>
            </div>
        </a>
    </div>
</aside>
<!-- =========================================================
     OVERLAY
========================================================= -->

<div
    class="index-sidebar-overlay"
    id="indexSidebarOverlay"
    onclick="closeIndexSidebar()"
></div>


<!-- =========================================================
     MAIN
========================================================= -->

<main class="index-main-content">

    <div class="index-content-container">

        <div class="games-page">


            <!-- =================================================
                 HEADER
            ================================================== -->

            <section class="games-header">

                <div class="games-header-icon">
                    🎮
                </div>

                <h1>
                    GLAME Games
                </h1>

                <p>
                    Learn, practice, measure, investigate, and master science through games.
                </p>

            </section>

            <?php if ($teacherIdForGames <= 0): ?>
            <div style="margin:18px 0;padding:14px;border:1px solid #e7e2ed;border-radius:14px;background:#fff;">
                <strong>🏫 Connect to your teacher first</strong>
                <p style="margin:6px 0 0;">Your game weeks are controlled by your teacher. Open your Profile and join your classroom with the GLAME share code to unlock assigned games.</p>
                <a href="profile.php" class="btn primary" style="display:inline-block;margin-top:10px;">Go to Profile →</a>
            </div>
            <?php endif; ?>


            <!-- =================================================
                 WEEK TRACKER
            ================================================== -->

            <div class="week-tracker">

                <div class="week-item" data-week-tracker="1">
                    <div class="week-number">
                        WEEK 1
                    </div>
                    <div class="week-icon">
                        🔄
                    </div>
                    <div class="week-name">
                        Unit Match
                    </div>
                </div>


                <div class="week-item" data-week-tracker="2">
                    <div class="week-number">
                        WEEK 2
                    </div>
                    <div class="week-icon">
                        📏
                    </div>
                    <div class="week-name">
                        Ruler Rush
                    </div>
                </div>


                <div class="week-item" data-week-tracker="3">
                    <div class="week-number">
                        WEEK 3
                    </div>
                    <div class="week-icon">
                        ⚖️
                    </div>
                    <div class="week-name">
                        Balance
                    </div>
                </div>


                <div class="week-item" data-week-tracker="4">
                    <div class="week-number">
                        WEEK 4
                    </div>
                    <div class="week-icon">
                        🧪
                    </div>
                    <div class="week-name">
                        Fill It Up
                    </div>
                </div>


                <div class="week-item" data-week-tracker="5">
                    <div class="week-number">
                        WEEK 5
                    </div>
                    <div class="week-icon">
                        ⏱️
                    </div>
                    <div class="week-name">
                        Time & Temp
                    </div>
                </div>


                <div class="week-item" data-week-tracker="6">
                    <div class="week-number">
                        WEEK 6
                    </div>
                    <div class="week-icon">
                        🎯
                    </div>
                    <div class="week-name">
                        Bullseye
                    </div>
                </div>


                <div class="week-item" data-week-tracker="7">
                    <div class="week-number">
                        WEEK 7
                    </div>
                    <div class="week-icon">
                        📊
                    </div>
                    <div class="week-name">
                        Graph Gurus
                    </div>
                </div>


                <div class="week-item" data-week-tracker="8">
                    <div class="week-number">
                        WEEK 8
                    </div>
                    <div class="week-icon">
                        🏆
                    </div>
                    <div class="week-name">
                        Final Challenge
                    </div>
                </div>

            </div>


            <!-- =================================================
                 GAME SELECTION
            ================================================== -->

            <div
                class="game-selection"
                id="gameSelection"
            >


                <!-- WEEK 1 -->

                <article class="game-card" data-game-week="1" data-week-open="<?php echo !empty($availableWeeks[1]) ? '1' : '0'; ?>">

                    <div class="game-card-icon">
                        🔄
                    </div>

                    <h3>
                        Unit Match Blast
                    </h3>

                    <p>
                        Match quantities with the correct units and measuring tools.
                        Start with the warm-up memory challenge.
                    </p>

                    <div class="game-card-meta">

                        <span class="game-tag">
                            Week 1
                        </span>

                        <span class="game-tag">
                            Icon Match
                        </span>

                        <span class="game-tag badge-tag">
                            🏅 Unit Explorer
                        </span>

                    </div>

                    <button
                        type="button"
                        class="game-card-button"
                        onclick="startGame('unitMatchBlast')"
                    >
                        Play Game
                    </button>

                </article>


                <!-- WEEK 2 -->

                <article class="game-card" data-game-week="2" data-week-open="<?php echo !empty($availableWeeks[2]) ? '1' : '0'; ?>">

                    <div class="game-card-icon">
                        📏
                    </div>

                    <h3>
                        Ruler Rush
                    </h3>

                    <p>
                        Read rulers quickly and accurately. Progress from whole
                        centimeters to millimeters and conversions.
                    </p>

                    <div class="game-card-meta">

                        <span class="game-tag">
                            Week 2
                        </span>

                        <span class="game-tag">
                            Timed
                        </span>

                        <span class="game-tag badge-tag">
                            🏅 Length Pro
                        </span>

                    </div>

                    <button
                        type="button"
                        class="game-card-button"
                        onclick="startGame('rulerRush')"
                    >
                        Play Game
                    </button>

                </article>


                <!-- WEEK 3 -->

                <article class="game-card" data-game-week="3" data-week-open="<?php echo !empty($availableWeeks[3]) ? '1' : '0'; ?>">

                    <div class="game-card-icon">
                        ⚖️
                    </div>

                    <h3>
                        Balance the Scale
                    </h3>

                    <p>
                        Find the mass of mystery objects using the fewest weights
                        and practice kilogram-to-gram conversion.
                    </p>

                    <div class="game-card-meta">

                        <span class="game-tag">
                            Week 3
                        </span>

                        <span class="game-tag">
                            3 Attempts
                        </span>

                        <span class="game-tag badge-tag">
                            🏅 Mass Master
                        </span>

                    </div>

                    <button
                        type="button"
                        class="game-card-button"
                        onclick="startGame('balance')"
                    >
                        Play Game
                    </button>

                </article>


                <!-- WEEK 4 -->

                <article class="game-card" data-game-week="4" data-week-open="<?php echo !empty($availableWeeks[4]) ? '1' : '0'; ?>">

                    <div class="game-card-icon">
                        🧪
                    </div>

                    <h3>
                        Fill It Up!
                    </h3>

                    <p>
                        Practice precise volume measurement by pouring toward
                        target amounts such as 35 mL.
                    </p>

                    <div class="game-card-meta">

                        <span class="game-tag">
                            Week 4
                        </span>

                        <span class="game-tag">
                            Precision
                        </span>

                        <span class="game-tag badge-tag">
                            🏅 Volume Wizard
                        </span>

                    </div>

                    <button
                        type="button"
                        class="game-card-button"
                        onclick="startGame('volume')"
                    >
                        Play Game
                    </button>

                </article>


                <!-- WEEK 5 -->

                <article class="game-card" data-game-week="5" data-week-open="<?php echo !empty($availableWeeks[5]) ? '1' : '0'; ?>">

                    <div class="game-card-icon">
                        ⏱️
                    </div>

                    <h3>
                        Time Trial & Thermo Challenge
                    </h3>

                    <p>
                        Stop the timer close to the target and identify thermometer
                        readings with a streak bonus.
                    </p>

                    <div class="game-card-meta">

                        <span class="game-tag">
                            Week 5
                        </span>

                        <span class="game-tag">
                            Timer
                        </span>

                        <span class="game-tag badge-tag">
                            🏅 Time & Temp Ace
                        </span>

                    </div>

                    <button
                        type="button"
                        class="game-card-button"
                        onclick="startGame('timeTemp')"
                    >
                        Play Game
                    </button>

                </article>


                <!-- WEEK 6 -->

                <article class="game-card" data-game-week="6" data-week-open="<?php echo !empty($availableWeeks[6]) ? '1' : '0'; ?>">

                    <div class="game-card-icon">
                        🎯
                    </div>

                    <h3>
                        Bullseye Lab
                    </h3>

                    <p>
                        Answer questions about accuracy, precision, error, and mean.
                        Correct answers move your dart toward the bullseye.
                    </p>

                    <div class="game-card-meta">

                        <span class="game-tag">
                            Week 6
                        </span>

                        <span class="game-tag">
                            10 Questions
                        </span>

                        <span class="game-tag badge-tag">
                            🏅 Error Buster
                        </span>

                    </div>

                    <button
                        type="button"
                        class="game-card-button"
                        onclick="startGame('bullseye')"
                    >
                        Play Game
                    </button>

                </article>


                <!-- WEEK 7 -->

                <article class="game-card" data-game-week="7" data-week-open="<?php echo !empty($availableWeeks[7]) ? '1' : '0'; ?>">

                    <div class="game-card-icon">
                        📊
                    </div>

                    <h3>
                        Graph Gurus
                    </h3>

                    <p>
                        Read graphs, choose the correct graph, identify labels,
                        and calculate means while racing forward.
                    </p>

                    <div class="game-card-meta">

                        <span class="game-tag">
                            Week 7
                        </span>

                        <span class="game-tag">
                            3 Levels
                        </span>

                        <span class="game-tag badge-tag">
                            🏅 Data Detective
                        </span>

                    </div>

                    <button
                        type="button"
                        class="game-card-button"
                        onclick="startGame('graph')"
                    >
                        Play Game
                    </button>

                </article>


                <!-- WEEK 8 -->

                <article class="game-card" data-game-week="8" data-week-open="<?php echo !empty($availableWeeks[8]) ? '1' : '0'; ?>">

                    <div class="game-card-icon">
                        🏆
                    </div>

                    <h3>
                        Measure Master
                    </h3>

                    <p>
                        The final boss challenge combines length, mass, volume,
                        time, temperature, and data.
                    </p>

                    <div class="game-card-meta">

                        <span class="game-tag">
                            Week 8
                        </span>

                        <span class="game-tag">
                            Final Boss
                        </span>

                        <span class="game-tag badge-tag">
                            🏆 Measure Master
                        </span>

                    </div>

                    <button
                        type="button"
                        class="game-card-button"
                        onclick="startGame('final')"
                    >
                        Start Final Challenge
                    </button>

                </article>

            </div>


            <!-- =================================================
                 GAME AREA
            ================================================== -->

            <div
                class="game-area"
                id="gameArea"
            >

                <div class="game-top">

                    <h2 id="gameTitle">
                        Game
                    </h2>

                    <div
                        class="question-counter"
                        id="questionCounter"
                    >
                        Question 1
                    </div>

                </div>


                <div class="game-hud">

                    <div class="hud-box">

                        <span class="hud-label">
                            Score
                        </span>

                        <span
                            class="hud-value"
                            id="hudScore"
                        >
                            0
                        </span>

                    </div>


                    <div class="hud-box">

                        <span class="hud-label">
                            Lives
                        </span>

                        <span
                            class="hud-value"
                            id="hudLives"
                        >
                            ❤️❤️❤️
                        </span>

                    </div>


                    <div class="hud-box">

                        <span class="hud-label">
                            Level
                        </span>

                        <span
                            class="hud-value"
                            id="hudLevel"
                        >
                            1
                        </span>

                    </div>


                    <div class="hud-box">

                        <span class="hud-label">
                            Timer
                        </span>

                        <span
                            class="hud-value"
                            id="hudTimer"
                        >
                            —
                        </span>

                    </div>

                </div>


                <div class="game-progress" aria-hidden="true"><span id="gameProgressFill"></span></div>

                <div class="question-box"
                    id="questionBox"
                >

                    <h3 id="questionText">
                        Question
                    </h3>

                </div>


                <div
                    class="special-box"
                    id="specialBox"
                    style="display:none;"
                >
                </div>


                <div
                    class="answers"
                    id="answersContainer"
                >
                </div>


                <div
                    class="feedback"
                    id="feedback"
                >
                </div>


                <div class="game-controls">

                    <button
                        type="button"
                        class="game-button secondary"
                        onclick="backToGames()"
                    >
                        ← Back to Games
                    </button>


                    <button
                        type="button"
                        class="game-button"
                        id="nextButton"
                        onclick="nextQuestion()"
                        style="display:none;"
                    >
                        Next Question →
                    </button>

                </div>


                <div
                    class="game-result"
                    id="gameResult"
                >

                    <div class="result-icon">
                        🏆
                    </div>

                    <h2>
                        Game Complete!
                    </h2>

                    <div
                        class="score-display"
                        id="scoreDisplay"
                    >
                        0 / 5
                    </div>

                    <p id="resultMessage">
                        Great job!
                    </p>
                    <p id="gameSaveStatus" class="game-save-status" role="status" aria-live="polite">Score saving status will appear here.</p>

                    <div
                        class="badge-result"
                        id="badgeResult"
                        style="display:none;"
                    >
                    </div>

                    <button
                        type="button"
                        class="game-button"
                        onclick="playAgain()"
                    >
                        🔄 Play Again
                    </button>

                    <button
                        type="button"
                        class="game-button secondary"
                        onclick="backToGames()"
                        style="margin-left:6px;"
                    >
                        🎮 Choose Another Game
                    </button>

                </div>

            </div>


            <!-- =================================================
                 LEADERBOARD
            ================================================== -->

            <section class="leaderboard">

                <h3>
                    🏆 Class Leaderboard
                </h3>

                <?php if (count($leaderboard) > 0): ?>

                    <?php
                    $rank = 1;
                    ?>

                    <?php foreach ($leaderboard as $leader): ?>

                        <div class="leader-row">

                            <strong>
                                #<?php echo $rank; ?>
                            </strong>

                            <span>
                                <?php
                                echo htmlspecialchars(
                                    $leader["name"]
                                );
                                ?>
                            </span>

                            <strong>
                                <?php
                                echo round(
                                    (float)
                                    $leader["best_percentage"]
                                );
                                ?>%
                            </strong>

                        </div>

                        <?php
                        $rank++;
                        ?>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p>
                        No game scores yet.
                        Be the first MeasureMate player!
                    </p>

                <?php endif; ?>

            </section>

        </div>

    </div>

</main>

<script>

/*
|--------------------------------------------------------------------------
| GAME DATA
|--------------------------------------------------------------------------
*/

const availableGameWeeks = <?php echo json_encode($availableWeeks, JSON_UNESCAPED_SLASHES); ?>;
const gamesCsrfToken = <?php echo json_encode($gamesCsrfToken); ?>;

const games = {

    /*
    |--------------------------------------------------------------------------
    | WEEK 1
    |--------------------------------------------------------------------------
    */

    unitMatch: {

        title: "Unit Match Blast",

        week: 1,

        badge: "Unit Explorer",

        icon: "🔄",

        mode: "memory",

        lives: 3,

        questions: [

            {
                question:
                    "What is the SI unit of length?",

                answers: [
                    "Gram",
                    "Meter",
                    "Liter",
                    "Second"
                ],

                correct: 1
            },

            {
                question:
                    "Which tool measures mass?",

                answers: [
                    "Thermometer",
                    "Stopwatch",
                    "Balance",
                    "Ruler"
                ],

                correct: 2
            },

            {
                question:
                    "Why do scientists use standard units?",

                answers: [
                    "It looks neat",
                    "Everyone gets comparable results",
                    "Rulers are cheap",
                    "It is faster"
                ],

                correct: 1
            },

            {
                question:
                    "1 kilometer equals how many meters?",

                answers: [
                    "10",
                    "100",
                    "1,000",
                    "10,000"
                ],

                correct: 2
            },

            {
                question:
                    "Which is NOT a physical quantity?",

                answers: [
                    "Mass",
                    "Time",
                    "Temperature",
                    "Beauty"
                ],

                correct: 3
            }
        ]
    },


    /*
    |--------------------------------------------------------------------------
    | WEEK 2
    |--------------------------------------------------------------------------
    */

    rulerRush: {

        title: "Ruler Rush",

        week: 2,

        badge: "Length Pro",

        icon: "📏",

        mode: "quiz",

        lives: 3,

        questions: [

            {
                question:
                    "A pencil measures 12 cm. Which unit is being used?",

                answers: [
                    "Kilogram",
                    "Centimeter",
                    "Liter",
                    "Second"
                ],

                correct: 1
            },

            {
                question:
                    "Which tool is best for measuring the length of a pencil?",

                answers: [
                    "Ruler",
                    "Balance",
                    "Thermometer",
                    "Stopwatch"
                ],

                correct: 0
            },

            {
                question:
                    "1 meter is equal to how many centimeters?",

                answers: [
                    "10 cm",
                    "50 cm",
                    "100 cm",
                    "1,000 cm"
                ],

                correct: 2
            },

            {
                question:
                    "1 centimeter is equal to how many millimeters?",

                answers: [
                    "1 mm",
                    "5 mm",
                    "10 mm",
                    "100 mm"
                ],

                correct: 2
            },

            {
                question:
                    "What should the zero mark of the ruler touch?",

                answers: [
                    "The middle",
                    "The left edge of the object",
                    "The right edge",
                    "Any point"
                ],

                correct: 1
            },

            {
                question:
                    "A ribbon is 1.5 m long. How many centimeters is that?",

                answers: [
                    "15 cm",
                    "150 cm",
                    "1,500 cm",
                    "105 cm"
                ],

                correct: 1
            },

            {
                question:
                    "Which measurement is the most precise?",

                answers: [
                    "5 m",
                    "5.5 m",
                    "5.50 m",
                    "About 5 m"
                ],

                correct: 2
            },

            {
                question:
                    "Which unit is smallest?",

                answers: [
                    "Meter",
                    "Centimeter",
                    "Millimeter",
                    "Kilometer"
                ],

                correct: 2
            }
        ]
    },


    /*
    |--------------------------------------------------------------------------
    | WEEK 3
    |--------------------------------------------------------------------------
    */

    balance: {

        title: "Balance the Scale",

        week: 3,

        badge: "Mass Master",

        icon: "⚖️",

        mode: "quiz",

        lives: 3,

        questions: [

            {
                question:
                    "Which tool measures mass?",

                answers: [
                    "Ruler",
                    "Balance",
                    "Thermometer",
                    "Stopwatch"
                ],

                correct: 1
            },

            {
                question:
                    "Which is a common unit of mass?",

                answers: [
                    "Kilogram",
                    "Meter",
                    "Liter",
                    "Second"
                ],

                correct: 0
            },

            {
                question:
                    "1 kilogram is equal to how many grams?",

                answers: [
                    "10 g",
                    "100 g",
                    "1,000 g",
                    "10,000 g"
                ],

                correct: 2
            },

            {
                question:
                    "Which set uses the fewest weights to make 50 g?",

                answers: [
                    "10 g + 10 g + 10 g + 10 g + 10 g",
                    "50 g",
                    "25 g + 25 g",
                    "5 g × 10"
                ],

                correct: 1
            },

            {
                question:
                    "What should a balance read before measuring an object?",

                answers: [
                    "Zero",
                    "100 g",
                    "1 kg",
                    "Any number"
                ],

                correct: 0
            },

            {
                question:
                    "2 kg is equal to how many grams?",

                answers: [
                    "20 g",
                    "200 g",
                    "2,000 g",
                    "20,000 g"
                ],

                correct: 2
            }
        ]
    },


    /*
    |--------------------------------------------------------------------------
    | WEEK 4
    |--------------------------------------------------------------------------
    */

    volume: {

        title: "Fill It Up!",

        week: 4,

        badge: "Volume Wizard",

        icon: "🧪",

        mode: "quiz",

        lives: 3,

        questions: [

            {
                question:
                    "Which tool is commonly used to measure liquid volume?",

                answers: [
                    "Ruler",
                    "Graduated cylinder",
                    "Balance",
                    "Stopwatch"
                ],

                correct: 1
            },

            {
                question:
                    "Which unit is appropriate for a small amount of liquid?",

                answers: [
                    "mL",
                    "kg",
                    "m",
                    "s"
                ],

                correct: 0
            },

            {
                question:
                    "What should you read when measuring liquid in a graduated cylinder?",

                answers: [
                    "The color",
                    "The volume scale",
                    "The container weight",
                    "The temperature only"
                ],

                correct: 1
            },

            {
                question:
                    "What does 1 liter equal?",

                answers: [
                    "10 mL",
                    "100 mL",
                    "1,000 mL",
                    "10,000 mL"
                ],

                correct: 2
            },

            {
                question:
                    "If the target is 35 mL, which result is closest?",

                answers: [
                    "20 mL",
                    "30 mL",
                    "34 mL",
                    "50 mL"
                ],

                correct: 2
            },

            {
                question:
                    "Why should liquid be measured carefully?",

                answers: [
                    "To improve accuracy",
                    "To change its color",
                    "To make it heavier",
                    "To remove the unit"
                ],

                correct: 0
            }
        ]
    },


    /*
    |--------------------------------------------------------------------------
    | WEEK 5
    |--------------------------------------------------------------------------
    */

    timeTemp: {

        title: "Time Trial & Thermo Challenge",

        week: 5,

        badge: "Time & Temp Ace",

        icon: "⏱️",

        mode: "quiz",

        lives: 3,

        questions: [

            {
                question:
                    "What is the SI unit of time?",

                answers: [
                    "Minute",
                    "Hour",
                    "Second",
                    "Day"
                ],

                correct: 2
            },

            {
                question:
                    "Which tool measures time accurately?",

                answers: [
                    "Stopwatch",
                    "Ruler",
                    "Balance",
                    "Thermometer"
                ],

                correct: 0
            },

            {
                question:
                    "Which tool measures temperature?",

                answers: [
                    "Ruler",
                    "Thermometer",
                    "Balance",
                    "Clock"
                ],

                correct: 1
            },

            {
                question:
                    "What is a common temperature of room conditions?",

                answers: [
                    "25 °C",
                    "0 °C",
                    "100 °C",
                    "500 °C"
                ],

                correct: 0
            },

            {
                question:
                    "What is the approximate temperature of boiling water?",

                answers: [
                    "0 °C",
                    "25 °C",
                    "37 °C",
                    "100 °C"
                ],

                correct: 3
            },

            {
                question:
                    "How many seconds are in one minute?",

                answers: [
                    "30",
                    "45",
                    "60",
                    "100"
                ],

                correct: 2
            },

            {
                question:
                    "What is normal human body temperature approximately?",

                answers: [
                    "0 °C",
                    "25 °C",
                    "37 °C",
                    "100 °C"
                ],

                correct: 2
            }
        ]
    },


    /*
    |--------------------------------------------------------------------------
    | WEEK 6
    |--------------------------------------------------------------------------
    */

    bullseye: {

        title: "Bullseye Lab",

        week: 6,

        badge: "Error Buster",

        icon: "🎯",

        mode: "quiz",

        lives: 3,

        questions: [

            {
                question:
                    "Measurements very close to the true value are ______.",

                answers: [
                    "Precise",
                    "Accurate",
                    "Wrong",
                    "Random"
                ],

                correct: 1
            },

            {
                question:
                    "Repeated measurements that agree closely are ______.",

                answers: [
                    "Precise",
                    "Inaccurate",
                    "False",
                    "Estimated"
                ],

                correct: 0
            },

            {
                question:
                    "Reading a scale from the side can cause ______.",

                answers: [
                    "Parallax error",
                    "Zero error",
                    "No error",
                    "Mass error"
                ],

                correct: 0
            },

            {
                question:
                    "Trials are 10.2, 10.0, and 9.8. What is the mean?",

                answers: [
                    "9.8",
                    "10.0",
                    "10.2",
                    "30.0"
                ],

                correct: 1
            },

            {
                question:
                    "Which helps reduce measurement error?",

                answers: [
                    "Measuring once",
                    "Repeating trials",
                    "Guessing",
                    "Changing tools every time"
                ],

                correct: 1
            },

            {
                question:
                    "A balance reads 2 g with nothing on it. This is a ______.",

                answers: [
                    "Zero error",
                    "Parallax error",
                    "Time error",
                    "Unit error"
                ],

                correct: 0
            },

            {
                question:
                    "Which is the best way to reduce random error?",

                answers: [
                    "Repeat measurements",
                    "Ignore the data",
                    "Guess",
                    "Use no unit"
                ],

                correct: 0
            },

            {
                question:
                    "Accuracy means closeness to the ______ value.",

                answers: [
                    "True or accepted",
                    "Largest",
                    "Smallest",
                    "Random"
                ],

                correct: 0
            },

            {
                question:
                    "Precision describes how close repeated measurements are to ______.",

                answers: [
                    "Each other",
                    "Zero",
                    "One meter",
                    "One kilogram"
                ],

                correct: 0
            },

            {
                question:
                    "What should you do before reading a measuring instrument?",

                answers: [
                    "Check the tool and zero",
                    "Close your eyes",
                    "Guess",
                    "Change the units"
                ],

                correct: 0
            }
        ]
    },


    /*
    |--------------------------------------------------------------------------
    | WEEK 7
    |--------------------------------------------------------------------------
    */

    graph: {

        title: "Graph Gurus",

        week: 7,

        badge: "Data Detective",

        icon: "📊",

        mode: "quiz",

        lives: 3,

        questions: [

            {
                question:
                    "Which graph best shows change over time?",

                answers: [
                    "Pie graph",
                    "Line graph",
                    "Bar graph",
                    "Picture graph"
                ],

                correct: 1
            },

            {
                question:
                    "The independent variable is usually placed on the ______.",

                answers: [
                    "X-axis",
                    "Y-axis",
                    "Title",
                    "Legend"
                ],

                correct: 0
            },

            {
                question:
                    "What should every data-table column heading include?",

                answers: [
                    "A name and unit",
                    "A color",
                    "A drawing",
                    "Nothing"
                ],

                correct: 0
            },

            {
                question:
                    "Data are 4, 6, and 8. What is the mean?",

                answers: [
                    "5",
                    "6",
                    "7",
                    "18"
                ],

                correct: 1
            },

            {
                question:
                    "A graph without a title is missing ______.",

                answers: [
                    "A label for the whole graph",
                    "All data",
                    "All points",
                    "The grid"
                ],

                correct: 0
            },

            {
                question:
                    "Which graph is useful for comparing categories?",

                answers: [
                    "Bar graph",
                    "Line graph only",
                    "Stopwatch",
                    "Balance"
                ],

                correct: 0
            },

            {
                question:
                    "What belongs on the y-axis?",

                answers: [
                    "Dependent variable",
                    "Independent variable only",
                    "Student name",
                    "Game score only"
                ],

                correct: 0
            },

            {
                question:
                    "Why do scientists organize data?",

                answers: [
                    "To identify patterns",
                    "To hide results",
                    "To remove measurements",
                    "To make random guesses"
                ],

                correct: 0
            }
        ]
    },


    /*
    |--------------------------------------------------------------------------
    | WEEK 8
    |--------------------------------------------------------------------------
    */

    final: {

        title: "Measure Master - Final Challenge",

        week: 8,

        badge: "Measure Master",

        icon: "🏆",

        mode: "quiz",

        lives: 5,

        questions: [

            {
                question:
                    "Which tool and unit pair is correct?",

                answers: [
                    "Balance - mL",
                    "Stopwatch - s",
                    "Ruler - kg",
                    "Thermometer - cm"
                ],

                correct: 1
            },

            {
                question:
                    "Which is the standard unit of length?",

                answers: [
                    "Meter",
                    "Liter",
                    "Gram",
                    "Second"
                ],

                correct: 0
            },

            {
                question:
                    "Which tool measures mass?",

                answers: [
                    "Ruler",
                    "Balance",
                    "Thermometer",
                    "Stopwatch"
                ],

                correct: 1
            },

            {
                question:
                    "Which unit is commonly used for liquid volume?",

                answers: [
                    "Liter",
                    "Kilogram",
                    "Meter",
                    "Second"
                ],

                correct: 0
            },

            {
                question:
                    "What is the SI unit of time?",

                answers: [
                    "Hour",
                    "Minute",
                    "Second",
                    "Day"
                ],

                correct: 2
            },

            {
                question:
                    "Measurements close to the true value are ______.",

                answers: [
                    "Accurate",
                    "Random",
                    "Wrong",
                    "Estimated"
                ],

                correct: 0
            },

            {
                question:
                    "Repeated measurements close to each other are ______.",

                answers: [
                    "Precise",
                    "Heavy",
                    "Long",
                    "Incorrect"
                ],

                correct: 0
            },

            {
                question:
                    "What is the mean of 2.0, 2.2, and 2.1 seconds?",

                answers: [
                    "2.0 s",
                    "2.1 s",
                    "2.2 s",
                    "6.3 s"
                ],

                correct: 1
            },

            {
                question:
                    "What is the best way to organize measurements taken over time?",

                answers: [
                    "A table and line graph",
                    "A drawing only",
                    "One number",
                    "No record"
                ],

                correct: 0
            },

            {
                question:
                    "Which variable is changed on purpose in an investigation?",

                answers: [
                    "Dependent",
                    "Independent",
                    "Controlled",
                    "Constant"
                ],

                correct: 1
            }
        ]
    }

};


/*
|--------------------------------------------------------------------------
| VARIABLES
|--------------------------------------------------------------------------
*/

let currentGame = null;

let currentQuestion = 0;

let score = 0;

let lives = 3;

let gameAnswered = false;

let timerValue = 0;

let timerInterval = null;

let combo = 0;
let gameResultShown = false;
let gameSaveStarted = false;
/* Run token: delayed callbacks (result screens, level changes) are ignored if the
   student exits, restarts or replays before they fire. */
let gameRunToken = 0;
function gameLater(fn, ms) {
    const token = gameRunToken;
    return setTimeout(function () { if (token === gameRunToken) fn(); }, ms);
}
function setGamesPlaying(on) {
    const page = document.querySelector('.games-page');
    if (page) page.classList.toggle('is-playing', !!on);
    window.scrollTo(0, 0);
}


/*
|--------------------------------------------------------------------------
| START GAME
|--------------------------------------------------------------------------
*/

document.querySelectorAll(".game-card[data-game-week]").forEach((card) => {
    const weekNumber = Number(card.dataset.gameWeek || 0);
    const isOpen = Boolean(availableGameWeeks[weekNumber]);
    const button = card.querySelector(".game-card-button");
    if (!isOpen) {
        card.classList.add("is-locked");
        if (button) {
            button.textContent = "🔒 Session Locked";
            button.setAttribute("aria-disabled", "true");
            button.disabled = true;
        }
        const note = document.createElement("small");
        note.className = "game-lock-note";
        note.textContent = "Available when your teacher opens this week.";
        card.appendChild(note);
    }
});
const studentGameHistory = <?php echo json_encode($gameHistoryByWeek, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
function applyStudentGameProgress() {
    let attemptsTotal = 0, weeksCompleted = 0, bestOverall = null;
    for (let week = 1; week <= 8; week++) {
        const stats = studentGameHistory[week] || { attempts: 0, best_percentage: null };
        const attempts = Number(stats.attempts || 0);
        attemptsTotal += attempts;
        if (attempts > 0) weeksCompleted++;
        if (stats.best_percentage !== null && stats.best_percentage !== undefined) {
            const best = Number(stats.best_percentage);
            if (Number.isFinite(best)) bestOverall = bestOverall === null ? best : Math.max(bestOverall, best);
        }
        const tracker = document.querySelector('[data-week-tracker="' + week + '"]');
        if (tracker) {
            tracker.classList.remove('is-completed', 'is-open', 'is-locked');
            const status = tracker.querySelector('.week-status-pill') || document.createElement('span');
            status.className = 'week-status-pill';
            if (attempts > 0) { tracker.classList.add('is-completed'); status.textContent = 'Played'; }
            else if (availableGameWeeks[week]) { tracker.classList.add('is-open'); status.textContent = 'Available'; }
            else { tracker.classList.add('is-locked'); status.textContent = 'Locked'; }
            if (!status.parentElement) tracker.appendChild(status);
        }
        const card = document.querySelector('.game-card[data-game-week="' + week + '"]');
        if (card) {
            card.classList.toggle('is-completed', attempts > 0);
            const weekOpen = !!availableGameWeeks[week];
            let statusPill = card.querySelector('.game-status-pill');
            if (!statusPill) { statusPill = document.createElement('span'); card.appendChild(statusPill); }
            statusPill.className = 'game-status-pill ' + (attempts > 0 ? 'is-done' : (weekOpen ? 'is-open' : 'is-locked'));
            statusPill.textContent = attempts > 0 ? '✓ Played' : (weekOpen ? 'Available' : '🔒 Locked');
            const playButton = card.querySelector('.game-card-button');
            if (playButton && weekOpen) playButton.textContent = attempts > 0 ? '🔄 Play Again' : '▶ Play Game';
            const meta = card.querySelector('.game-card-meta');
            if (meta) {
                const progressTag = meta.querySelector('.game-progress-tag') || document.createElement('span');
                progressTag.className = 'game-tag game-progress-tag';
                progressTag.textContent = attempts > 0
                    ? 'Attempts: ' + attempts + ' · Best: ' + Number(stats.best_percentage || 0).toFixed(0) + '%'
                    : 'Not played yet';
                if (!progressTag.parentElement) meta.appendChild(progressTag);
            }
        }
    }
    const summary = document.querySelector('.games-progress-summary') || document.createElement('section');
    summary.className = 'games-progress-summary';
    summary.setAttribute('aria-label', 'Your games progress summary');
    summary.innerHTML = '<div class="games-progress-summary-item"><span>Weeks played</span><strong>' + weeksCompleted + ' / 8</strong></div>' +
        '<div class="games-progress-summary-item"><span>Total attempts</span><strong>' + attemptsTotal + '</strong></div>' +
        '<div class="games-progress-summary-item"><span>Best result</span><strong>' + (bestOverall === null ? '—' : bestOverall.toFixed(0) + '%') + '</strong></div>';
    const header = document.querySelector('.games-header');
    if (header && !summary.parentElement) header.insertAdjacentElement('afterend', summary);
}
function recordStudentGameAttempt(week, percentage) {
    const stats = studentGameHistory[week] || { attempts: 0, best_percentage: null };
    stats.attempts = Number(stats.attempts || 0) + 1;
    const nextBest = Number(percentage);
    stats.best_percentage = stats.best_percentage === null || stats.best_percentage === undefined
        ? nextBest : Math.max(Number(stats.best_percentage), nextBest);
    studentGameHistory[week] = stats;
    applyStudentGameProgress();
}

applyStudentGameProgress();
function startGame(gameName)
{
    if (!games[gameName]) {
        return;
    }

    const requestedGameWeek = Number(games[gameName].week || 0);
    if (!availableGameWeeks[requestedGameWeek]) {
        alert("This weekly game session is locked. Please wait for your teacher to open it.");
        return;
    }

    currentGame = gameName;

    currentQuestion = 0;

    score = 0;

    lives =
        games[gameName].lives || 3;

    gameAnswered = false;

    combo = 0;
    gameResultShown = false;
    gameSaveStarted = false;

    clearGameTimer();
    gameRunToken++;
    setGamesPlaying(true);

    document.getElementById(
        "gameSelection"
    ).style.display = "none";

    document.getElementById(
        "gameArea"
    ).classList.add("active");

    document.getElementById(
        "gameResult"
    ).classList.remove("show");

    document.getElementById(
        "questionBox"
    ).style.display = "block";

    document.getElementById(
        "answersContainer"
    ).style.display = "grid";

    document.getElementById(
        "specialBox"
    ).style.display = "none";

    document.getElementById(
        "feedback"
    ).className = "feedback";

    document.getElementById(
        "nextButton"
    ).style.display = "none";

    document.getElementById(
        "gameTitle"
    ).textContent =
        games[gameName].icon +
        " " +
        games[gameName].title;

    updateHUD();

    loadQuestion();
}


/*
|--------------------------------------------------------------------------
| LOAD QUESTION
|--------------------------------------------------------------------------
*/

function loadQuestion()
{
    if (!currentGame) {
        return;
    }

    const game =
        games[currentGame];

    const question =
        game.questions[currentQuestion];

    if (!question) {
        showResult();
        return;
    }

    gameAnswered = false;

    document.getElementById(
        "questionCounter"
    ).textContent =
        "Question " +
        (currentQuestion + 1) +
        " of " +
        game.questions.length;

    document.getElementById(
        "questionText"
    ).textContent =
        question.question;

    const answers =
        document.getElementById(
            "answersContainer"
        );

    answers.innerHTML = "";

    question.answers.forEach(
        function(answer, index)
        {
            const button =
                document.createElement(
                    "button"
                );

            button.type = "button";

            button.className =
                "answer-button";

            button.textContent =
                answer;

            button.onclick =
                function()
                {
                    selectAnswer(index);
                };

            answers.appendChild(
                button
            );
        }
    );

    document.getElementById(
        "feedback"
    ).className =
        "feedback";

    document.getElementById(
        "feedback"
    ).textContent = "";

    document.getElementById(
        "nextButton"
    ).style.display = "none";

    updateHUD();

    /*
    |--------------------------------------------------------------------------
    | Timed Games
    |--------------------------------------------------------------------------
    */

    if (
        currentGame === "rulerRush" ||
        currentGame === "timeTemp" ||
        currentGame === "graph"
    ) {

        startQuestionTimer(
            10
        );

    } else {

        document.getElementById(
            "hudTimer"
        ).textContent = "—";
    }


    /*
    |--------------------------------------------------------------------------
    | Special Game Display
    |--------------------------------------------------------------------------
    */

    showSpecialGame();
}


/*
|--------------------------------------------------------------------------
| SPECIAL GAME DISPLAY
|--------------------------------------------------------------------------
*/

function showSpecialGame()
{
    const special =
        document.getElementById(
            "specialBox"
        );

    special.style.display = "none";

    special.innerHTML = "";

    if (
        currentGame === "unitMatch"
    ) {

        special.style.display =
            "block";

        special.innerHTML =
            "<strong>🔄 Memory Match Warm-Up</strong>" +
            "<p>Match the quantity with its correct unit or tool. " +
            "Use the quiz below as the bonus round.</p>";
    }


    if (
        currentGame === "rulerRush"
    ) {

        special.style.display =
            "block";

        special.innerHTML =
            "<strong>📏 Ruler Rush</strong>" +
            "<div class='special-big'>" +
            "📏 " +
            "</div>" +
            "<p>Read the measurement quickly and choose the best answer.</p>";
    }


    if (
        currentGame === "balance"
    ) {

        special.style.display =
            "block";

        special.innerHTML =
            "<strong>⚖️ Mystery Balance</strong>" +
            "<div class='special-big'>⚖️</div>" +
            "<p>Choose the answer that correctly measures the mystery object's mass.</p>";
    }


    if (
        currentGame === "volume"
    ) {

        special.style.display =
            "block";

        special.innerHTML =
            "<strong>🧪 Precision Pour</strong>" +
            "<div class='special-big'>🧪</div>" +
            "<p>Try to select the amount closest to the target volume.</p>";
    }


    if (
        currentGame === "timeTemp"
    ) {

        special.style.display =
            "block";

        special.innerHTML =
            "<strong>⏱️ Time + 🌡️ Temperature</strong>" +
            "<div class='special-big'>⏱️ 🌡️</div>" +
            "<p>Answer quickly to build your streak.</p>";
    }


    if (
        currentGame === "bullseye"
    ) {

        special.style.display =
            "block";

        special.innerHTML =
            "<strong>🎯 Bullseye Lab</strong>" +
            "<div class='special-big'>🎯</div>" +
            "<p>Correct answers move your dart closer to the bullseye.</p>";
    }


    if (
        currentGame === "graph"
    ) {

        special.style.display =
            "block";

        special.innerHTML =
            "<strong>🏎️ Graph Race</strong>" +
            "<div class='special-big'>🏎️ → 📊</div>" +
            "<p>Each correct answer moves your car forward.</p>";
    }


    if (
        currentGame === "final"
    ) {

        special.style.display =
            "block";

        special.innerHTML =
            "<strong>🏆 FINAL BOSS</strong>" +
            "<div class='special-big'>👾</div>" +
            "<p>Defeat the Measurement Monster by mastering all five areas.</p>";
    }

    renderGameMissionWidget();
}


/*
|--------------------------------------------------------------------------
| LIVE GAME MISSION WIDGETS (WEEKS 2-8)
|--------------------------------------------------------------------------
*/
function renderGameMissionWidget() {
    const box = document.getElementById("specialBox");
    if (!box || !currentGame || currentGame === "unitMatch") return;
    const labels = {
        rulerRush: ["Start", "Measure", "Finish"],
        balance: ["Light", "Balanced", "Heavy"],
        volume: ["Empty", "Filling", "Full"],
        timeTemp: ["Cool", "Warm", "Hot"],
        bullseye: ["Aim", "Hit", "Bullseye"],
        graph: ["Start", "Move", "Goal"],
        final: ["Boss", "Weaken", "Defeat"]
    };
    const mission = labels[currentGame] || ["Start", "Progress", "Complete"];
    const currentScore = Number(score || 0);
    const total = games[currentGame].questions.length;
    const percent = total ? Math.min(100, Math.round((currentScore / total) * 100)) : 0;
    const widget = document.createElement("div");
    widget.className = "game-mission-widget";
    widget.dataset.game = currentGame;
    widget.innerHTML = `<div class="game-mission-head"><span>🎮 Mission progress</span><span class="game-mission-percent">${percent}%</span></div><div class="game-mission-sub">Correct answers move your mission forward.</div><div class="game-mission-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="${percent}"><div class="game-mission-fill" style="width:${percent}%"></div></div><div class="game-mission-stages">${mission.map((label,i)=>`<span class="${percent >= i*50 ? "active" : ""}">${escapeHtml(label)}</span>`).join("")}</div>`;
    box.appendChild(widget);
}
function updateGameMissionWidget() {
    const widget = document.querySelector(".game-mission-widget");
    if (!widget || !currentGame || currentGame === "unitMatch") return;
    const total = games[currentGame].questions.length;
    const percent = total ? Math.min(100, Math.round((Number(score || 0) / total) * 100)) : 0;
    const fill = widget.querySelector(".game-mission-fill");
    const label = widget.querySelector(".game-mission-percent");
    const track = widget.querySelector(".game-mission-track");
    if (fill) fill.style.width = percent + "%";
    if (label) label.textContent = percent + "%";
    if (track) track.setAttribute("aria-valuenow", String(percent));
    widget.querySelectorAll(".game-mission-stages span").forEach((stage,i)=>stage.classList.toggle("active", percent >= i*50));
}


/*
|--------------------------------------------------------------------------
| SELECT ANSWER
|--------------------------------------------------------------------------
*/

function selectAnswer(selectedIndex)
{
    if (gameAnswered) {
        return;
    }

    gameAnswered = true;

    clearGameTimer();

    const game =
        games[currentGame];

    const question =
        game.questions[currentQuestion];

    const buttons =
        document.querySelectorAll(
            ".answer-button"
        );

    buttons.forEach(
        function(button)
        {
            button.disabled = true;
        }
    );

    const selectedButton =
        buttons[selectedIndex];

    const correctButton =
        buttons[question.correct];


    if (
        selectedIndex ===
        question.correct
    ) {

        score++;

        combo++;

        selectedButton.classList.add(
            "correct"
        );

        showFeedback(
            true,
            getCorrectMessage()
        );

    } else {

        combo = 0;

        lives--;

        selectedButton.classList.add(
            "wrong"
        );

        if (correctButton) {

            correctButton.classList.add(
                "correct"
            );
        }

        showFeedback(
            false,
            "Not quite. Correct answer: " +
            question.answers[
                question.correct
            ]
        );
    }


    updateHUD();
    updateGameMissionWidget();


    /*
    |--------------------------------------------------------------------------
    | END IF NO LIVES
    |--------------------------------------------------------------------------
    */

    if (lives <= 0) {

        gameLater(showResult, 700);

        return;
    }


    /*
    |--------------------------------------------------------------------------
    | NEXT
    |--------------------------------------------------------------------------
    */

    if (
        currentQuestion <
        game.questions.length - 1
    ) {

        document.getElementById(
            "nextButton"
        ).style.display =
            "inline-flex";

    } else {

        gameLater(showResult, 700);
    }
}


/*
|--------------------------------------------------------------------------
| CORRECT MESSAGE
|--------------------------------------------------------------------------
*/

function getCorrectMessage()
{
    if (combo >= 3) {
        return "🔥 " +
            combo +
            " in a row! Excellent!";
    }

    if (currentGame === "bullseye") {
        return "🎯 Bullseye! Correct answer!";
    }

    if (currentGame === "graph") {
        return "🏎️ Your car moves forward!";
    }

    if (currentGame === "final") {
        return "🏆 Great! You damaged the Measurement Monster!";
    }

    return "Correct! Great job! 🎉";
}


/*
|--------------------------------------------------------------------------
| FEEDBACK
|--------------------------------------------------------------------------
*/

function showFeedback(
    isCorrect,
    message
)
{
    const feedback =
        document.getElementById(
            "feedback"
        );

    feedback.textContent =
        message;

    feedback.className =
        "feedback show";

    if (isCorrect) {

        feedback.classList.add(
            "correct-feedback"
        );

    } else {

        feedback.classList.add(
            "wrong-feedback"
        );
    }
}


/*
|--------------------------------------------------------------------------
| NEXT QUESTION
|--------------------------------------------------------------------------
*/

function nextQuestion()
{
    if (!gameAnswered) {
        return;
    }

    const game =
        games[currentGame];

    if (
        currentQuestion <
        game.questions.length - 1
    ) {

        currentQuestion++;

        loadQuestion();

    } else {

        showResult();
    }
}


/*
|--------------------------------------------------------------------------
| HUD
|--------------------------------------------------------------------------
*/

function updateHUD()
{
    document.getElementById(
        "hudScore"
    ).textContent =
        score;

    document.getElementById(
        "hudLives"
    ).textContent =
        "❤️".repeat(
            Math.max(
                lives,
                0
            )
        ) ||
        "💔";

    document.getElementById(
        "hudLevel"
    ).textContent =
        getLevel();

    const hudTimerEl = document.getElementById("hudTimer");
    if (hudTimerEl) {
        hudTimerEl.textContent = timerValue > 0 ? timerValue + "s" : "—";
    }
    const progressFill = document.getElementById("gameProgressFill");
    if (progressFill && currentGame && games[currentGame] && games[currentGame].questions) {
        const totalQuestions = games[currentGame].questions.length || 1;
        const doneQuestions = currentQuestion + (gameAnswered ? 1 : 0);
        progressFill.style.width = Math.min(100, Math.round((doneQuestions / totalQuestions) * 100)) + "%";
    }
}


/*
|--------------------------------------------------------------------------
| LEVEL
|--------------------------------------------------------------------------
*/

function getLevel()
{
    if (!currentGame) {
        return 1;
    }

    if (
        currentQuestion >= 6
    ) {
        return 3;
    }

    if (
        currentQuestion >= 3
    ) {
        return 2;
    }

    return 1;
}


/*
|--------------------------------------------------------------------------
| TIMER
|--------------------------------------------------------------------------
*/

function startQuestionTimer(seconds)
{
    clearGameTimer();

    timerValue = seconds;

    updateHUD();

    timerInterval =
        setInterval(
            function()
            {
                timerValue--;

                updateHUD();

                if (
                    timerValue <= 0
                ) {

                    clearGameTimer();

                    if (
                        !gameAnswered
                    ) {

                        handleTimeout();
                    }
                }

            },
            1000
        );
}


function clearGameTimer()
{
    if (timerInterval) {

        clearInterval(
            timerInterval
        );

        timerInterval = null;
    }

    timerValue = 0;
}


function handleTimeout()
{
    if (gameAnswered) {
        return;
    }

    gameAnswered = true;

    lives--;

    combo = 0;

    showFeedback(
        false,
        "⏰ Time's up! Try the next question."
    );

    updateHUD();

    if (lives <= 0) {

        gameLater(showResult, 700);

        return;
    }

    if (
        currentQuestion <
        games[currentGame]
            .questions.length - 1
    ) {

        document.getElementById(
            "nextButton"
        ).style.display =
            "inline-flex";

    } else {

        gameLater(showResult, 700);
    }
}


/*
|--------------------------------------------------------------------------
| SAVE GAME PROGRESS
|--------------------------------------------------------------------------
*/

function saveGameProgress()
{
    if (
        !currentGame ||
        !games[currentGame] ||
        gameSaveStarted
    ) {
        return;
    }

    gameSaveStarted = true;

    const game =
        games[currentGame];

    const total =
        game.questions.length;

    const percentage =
        total > 0
            ? (score / total) * 100
            : 0;

    let points =
        Math.round(
            percentage
        );

    /*
    |--------------------------------------------------------------------------
    | Bonus points
    |--------------------------------------------------------------------------
    */

    points +=
        combo * 2;

    if (points < 0) {
        points = 0;
    }


    const formData =
        new FormData();

    formData.append(
        "save_game_progress",
        "1"
    );
    formData.append("csrf_token", gamesCsrfToken);

    formData.append(
        "activity_type",
        "game"
    );

    formData.append(
        "activity_name",
        game.title
    );

    formData.append(
        "score",
        score
    );

    formData.append(
        "total_questions",
        total
    );

    formData.append(
        "percentage",
        percentage
    );

    formData.append(
        "badge_name",
        game.badge
    );

    formData.append(
        "week",
        game.week
    );

    formData.append(
        "points",
        points
    );
    formData.append("combo", combo);

    const saveStatus = document.getElementById("gameSaveStatus");
    if (saveStatus) saveStatus.textContent = "Saving your result…";
    fetch("games.php", { method: "POST", body: formData })
        .then(function(response) {
            if (!response.ok) throw new Error("Save request failed (" + response.status + ").");
            return response.json();
        })
        .then(function(data) {
            if (!data || !data.success) throw new Error(data && data.message ? data.message : "Could not save this result.");
            if (saveStatus) {
                saveStatus.textContent = "✓ Result saved to your progress.";
                if (data.growth && data.growth.attempt_type === "replay" && data.growth.first_score !== null) {
                    const growth = Number(data.growth.growth || 0);
                    const sign = growth > 0 ? "+" : "";
                    saveStatus.textContent += " Before: " + Number(data.growth.first_score).toFixed(1) +
                        "% · After: " + Number(data.growth.current_score).toFixed(1) +
                        "% · Growth: " + sign + growth.toFixed(1) + " percentage points.";
                } else if (data.growth && data.growth.attempt_type === "pre") {
                    saveStatus.textContent += " Your starting score has been saved as the pre-test.";
                } else if (data.growth && data.growth.attempt_type === "practice") {
                    saveStatus.textContent += " Practice attempt saved.";
                }
            }
            recordStudentGameAttempt(Number(game.week), percentage);
            if (data.badge_awarded) console.log("Badge unlocked:", game.badge);
        })
        .catch(function(error) {
            console.error("Game save error:", error);
            if (saveStatus) saveStatus.textContent = "⚠ Result could not be saved. Please check your connection and try again.";
        });

}


/*
|--------------------------------------------------------------------------
| SHOW RESULT
|--------------------------------------------------------------------------
*/

function showResult()
{
    clearGameTimer();

    if (!currentGame || gameResultShown) {
        return;
    }
    gameResultShown = true;

    const game =
        games[currentGame];

    const total =
        game.questions.length;

    const percentage =
        total > 0
            ? (score / total) * 100
            : 0;

    saveGameProgress();


    document.getElementById(
        "questionBox"
    ).style.display =
        "none";

    document.getElementById(
        "answersContainer"
    ).style.display =
        "none";

    document.getElementById(
        "feedback"
    ).style.display =
        "none";

    document.querySelector(
        ".game-controls"
    ).style.display =
        "none";

    document.getElementById(
        "questionCounter"
    ).style.display =
        "none";

    document.getElementById(
        "specialBox"
    ).style.display =
        "none";


    document.getElementById(
        "scoreDisplay"
    ).textContent =
        score +
        " / " +
        total;


    let message = "";


    if (percentage === 100) {

        message =
            "🏆 Perfect score! You are a MeasureMate champion!";

    }
    else if (percentage >= 80) {

        message =
            "🔥 Excellent work! You mastered this challenge!";

    }
    else if (percentage >= 60) {

        message =
            "🎉 Great job! You successfully completed the game.";

    }
    else {

        message =
            "💪 Keep practicing. You can replay this game and improve your score!";
    }


    if (lives <= 0) {

        message +=
            " You used all your lives.";
    }


    document.getElementById(
        "resultMessage"
    ).textContent =
        message;


    /*
    |--------------------------------------------------------------------------
    | BADGE
    |--------------------------------------------------------------------------
    */

    const badgeResult =
        document.getElementById(
            "badgeResult"
        );

    if (
        percentage >= 60
    ) {

        badgeResult.style.display =
            "block";

        badgeResult.innerHTML =
            "<strong>🏅 Badge Progress</strong>" +
            "<br>" +
            "You earned progress toward " +
            "<strong>" +
            escapeHtml(
                game.badge
            ) +
            "</strong>.";

    } else {

        badgeResult.style.display =
            "block";

        badgeResult.innerHTML =
            "<strong>🔒 Badge Locked</strong>" +
            "<br>" +
            "Reach at least 60% to unlock " +
            "<strong>" +
            escapeHtml(
                game.badge
            ) +
            "</strong>.";
    }


    document.getElementById(
        "gameResult"
    ).classList.add(
        "show"
    );
}


/*
|--------------------------------------------------------------------------
| PLAY AGAIN
|--------------------------------------------------------------------------
*/

function playAgain()
{
    if (!currentGame) {
        return;
    }

    const gameName =
        currentGame;

    document.getElementById(
        "questionBox"
    ).style.display =
        "block";

    document.getElementById(
        "answersContainer"
    ).style.display =
        "grid";

    document.getElementById(
        "feedback"
    ).style.display =
        "";

    document.querySelector(
        ".game-controls"
    ).style.display =
        "flex";

    document.getElementById(
        "questionCounter"
    ).style.display =
        "block";

    document.getElementById(
        "gameResult"
    ).classList.remove(
        "show"
    );

    startGame(
        gameName
    );
}


/*
|--------------------------------------------------------------------------
| BACK TO GAMES
|--------------------------------------------------------------------------
*/

function backToGames()
{
    clearGameTimer();
    gameRunToken++;
    setGamesPlaying(false);

    document.getElementById(
        "gameArea"
    ).classList.remove(
        "active"
    );

    document.getElementById(
        "gameSelection"
    ).style.display =
        "grid";

    document.getElementById(
        "gameResult"
    ).classList.remove(
        "show"
    );

    document.getElementById(
        "questionBox"
    ).style.display =
        "block";

    document.getElementById(
        "answersContainer"
    ).style.display =
        "grid";

    document.getElementById(
        "feedback"
    ).style.display =
        "";

    document.querySelector(
        ".game-controls"
    ).style.display =
        "flex";

    document.getElementById(
        "questionCounter"
    ).style.display =
        "block";

    document.getElementById(
        "specialBox"
    ).style.display =
        "none";

    currentGame = null;

    currentQuestion = 0;

    score = 0;

    lives = 3;

    gameAnswered = false;
}


/*
|--------------------------------------------------------------------------
| ESCAPE HTML
|--------------------------------------------------------------------------
*/

function escapeHtml(text)
{
    const div =
        document.createElement(
            "div"
        );

    div.textContent =
        text;

    return div.innerHTML;
}


/*
|--------------------------------------------------------------------------
| SIDEBAR
|--------------------------------------------------------------------------
*/

function setIndexSidebar(open)
{
    const sidebar = document.getElementById("indexSidebar");
    const overlay = document.getElementById("indexSidebarOverlay");
    const button  = document.getElementById("indexMenuButton");

    if (!sidebar || !overlay) {
        return;
    }

    sidebar.classList.toggle("open", open);
    overlay.classList.toggle("show", open);

    // Lock page scroll behind the drawer on tablets/phones (same breakpoint as index.php).
    document.body.classList.toggle(
        "nav-locked",
        open && window.matchMedia("(max-width: 960px)").matches
    );

    if (button) {
        button.setAttribute("aria-expanded", open ? "true" : "false");
        button.setAttribute("aria-label", open ? "Close navigation menu" : "Open navigation menu");
        button.textContent = open ? "\u00D7" : "\u2630";
    }
}


function toggleIndexSidebar()
{
    const sidebar = document.getElementById("indexSidebar");

    if (!sidebar) {
        return;
    }

    setIndexSidebar(!sidebar.classList.contains("open"));
}


function closeIndexSidebar()
{
    setIndexSidebar(false);
}


/*
|--------------------------------------------------------------------------
| CLOSE SIDEBAR WHEN LINK CLICKED
|--------------------------------------------------------------------------
*/

document
    .querySelectorAll(
        ".index-sidebar .sidebar-link, .index-sidebar .sidebar-logout, .index-sidebar .sidebar-profile-link"
    )
    .forEach(
        function(link)
        {
            link.addEventListener(
                "click",
                function()
                {
                    closeIndexSidebar();
                }
            );
        }
    );


/*
|--------------------------------------------------------------------------
| ESC KEY
|--------------------------------------------------------------------------
*/

document.addEventListener(
    "keydown",
    function(event)
    {
        if (
            event.key ===
            "Escape"
        ) {
            const sidebar = document.getElementById("indexSidebar");

            if (sidebar && sidebar.classList.contains("open")) {
                closeIndexSidebar();

                const button = document.getElementById("indexMenuButton");
                if (button) {
                    button.focus();
                }
            }
        }
    }
);


/*
|--------------------------------------------------------------------------
| RESIZE
|--------------------------------------------------------------------------
*/

window.addEventListener(
    "resize",
    function()
    {
        if (
            window.innerWidth > 900
        ) {
            closeIndexSidebar();
        }
    }
);



/*
|--------------------------------------------------------------------------
| WEEK 1 - UNIT MATCH BLAST
|--------------------------------------------------------------------------
| Real 4x4 memory warm-up, three levels, three hearts, timer,
| bonus quiz, coins, badge, before/after growth, and leaderboard.
|--------------------------------------------------------------------------
*/

const unitMatchBlast = {
    level: 1,
    maxLevel: 3,
    hearts: 5,
    score: 0,
    coins: 0,
    matchedPairs: 0,
    totalPairs: 8,
    cards: [],
    firstCard: null,
    secondCard: null,
    lockBoard: false,
    timer: 180,
    timerInterval: null,
    previewInterval: null,
    previewSeconds: 20,
    bonusIndex: 0,
    bonusScore: 0,
    bonusTimer: null,
    beforeScore: null,
    totalPossible: 260, /* 3x10 + 4x20 + 5x30 match points */
    runId: 0,
    finished: false,
    quizAnswered: false,
    pairs: [
        ["1 meter", "m"],
        ["1 kilogram", "kg"],
        ["1 liter", "L"],
        ["1 second", "s"],
        ["Length", "Ruler"],
        ["Mass", "Balance"],
        ["Temperature", "Thermometer"],
        ["Time", "Stopwatch"],
        ["10 millimeters", "1 centimeter"],
        ["100 centimeters", "1 m"],
        ["1,000 meters", "1 km"],
        ["1,000 grams", "1 kg"]
    ],
    quiz: [
        {
            question: "What is the SI unit of length?",
            answers: ["Gram", "Meter", "Liter", "Second"],
            correct: 1
        },
        {
            question: "Which tool measures mass?",
            answers: ["Thermometer", "Stopwatch", "Balance", "Ruler"],
            correct: 2
        },
        {
            question: "Why do scientists use standard units?",
            answers: ["It looks neat", "Everyone gets comparable results", "Rulers are cheap", "It is faster"],
            correct: 1
        },
        {
            question: "1 km = how many meters?",
            answers: ["10", "100", "1,000", "10,000"],
            correct: 2
        },
        {
            question: "Which is NOT a physical quantity?",
            answers: ["Mass", "Time", "Temperature", "Beauty"],
            correct: 3
        }
    ]
};

function umbLater(fn, ms) {
    // Delayed Week 1 actions are skipped if the student exits, replays or finishes first.
    const id = unitMatchBlast.runId;
    return setTimeout(function () {
        if (id === unitMatchBlast.runId && !unitMatchBlast.finished) fn();
    }, ms);
}
function unitMatchPairsForLevel(level) {
    // Beginner-friendly progression: 3 pairs, then 4, then 5.
    if (level === 1) return 3;
    if (level === 2) return 4;
    return 5;
}

function shuffleUnitMatch(items) {
    const copy = items.slice();

    for (let i = copy.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [copy[i], copy[j]] = [copy[j], copy[i]];
    }

    return copy;
}

function unitMatchEscape(value) {
    return String(value)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function replayUnitMatchBlast() {
    // Replay bypasses the generic game wrapper: reset Week 1 state/timers directly.
    if (!availableGameWeeks[1]) {
        alert("This weekly game session is locked. Please wait for your teacher to open it.");
        return;
    }
    clearUnitMatchTimer();
    clearUnitMatchQuizTimer();
    if (unitMatchBlast.bonusTimer) {
        clearInterval(unitMatchBlast.bonusTimer);
        unitMatchBlast.bonusTimer = null;
    }
    startUnitMatchBlast();
}

function startUnitMatchBlast() {
    unitMatchBlast.runId++;
    gameRunToken++;
    clearGameTimer();
    clearUnitMatchTimer();
    clearUnitMatchQuizTimer();
    // Replay can start from the result screen, which replaced the original game area markup.
    const umbArea = document.getElementById("gameArea");
    if (umbArea && typeof measureMateOriginalGameAreaHTML === "string" && umbArea.innerHTML !== measureMateOriginalGameAreaHTML) {
        umbArea.innerHTML = measureMateOriginalGameAreaHTML;
    }
    setGamesPlaying(true);

    if (unitMatchBlast.bonusTimer) {
        clearInterval(unitMatchBlast.bonusTimer);
        unitMatchBlast.bonusTimer = null;
    }

    unitMatchBlast.level = 1;
    unitMatchBlast.hearts = 5;
    unitMatchBlast.score = 0;
    unitMatchBlast.coins = 0;
    unitMatchBlast.matchedPairs = 0;
    unitMatchBlast.firstCard = null;
    unitMatchBlast.secondCard = null;
    unitMatchBlast.lockBoard = false;
    unitMatchBlast.bonusIndex = 0;
    unitMatchBlast.bonusScore = 0;
    unitMatchBlast.finished = false;
    unitMatchBlast.quizAnswered = false;
    unitMatchBlast.beforeScore = localStorage.getItem("measuremate_unit_match_before");

    document.getElementById("gameSelection").style.display = "none";
    document.getElementById("gameArea").classList.add("active");
    document.getElementById("gameResult").classList.remove("show");
    document.getElementById("questionBox").style.display = "none";
    document.getElementById("answersContainer").style.display = "none";
    document.getElementById("specialBox").style.display = "none";
    document.getElementById("nextButton").style.display = "none";
    document.querySelector(".game-controls").style.display = "flex";
    document.getElementById("questionCounter").textContent = "Warm-up Memory Match";
    document.getElementById("gameTitle").textContent = "🔄 Unit Match Blast";

    renderUnitMatchLevel();
}

function renderUnitMatchLevel() {
    clearGameTimer();

    const pairCount = unitMatchPairsForLevel(unitMatchBlast.level);
    // Shuffle the available concepts so each round feels different.
    const selectedPairs = shuffleUnitMatch(unitMatchBlast.pairs).slice(0, pairCount);
    const deck = [];

    selectedPairs.forEach(function(pair, pairIndex) {
        deck.push({
            id: pairIndex,
            text: pair[0],
            icon: ["📏", "⚖️", "🧪", "⏱️", "📐", "⚖️", "🌡️", "⏰", "📏", "📏", "📏", "⚖️"][pairIndex],
            pair: pairIndex,
            type: "quantity"
        });

        deck.push({
            id: pairIndex,
            text: pair[1],
            icon: ["📏", "⚖️", "🧪", "⏱️", "📐", "⚖️", "🌡️", "⏰", "📏", "📏", "📏", "⚖️"][pairIndex],
            pair: pairIndex,
            type: "match"
        });
    });

    unitMatchBlast.cards = shuffleUnitMatch(deck);
    unitMatchBlast.matchedPairs = 0;
    unitMatchBlast.firstCard = null;
    unitMatchBlast.secondCard = null;
    unitMatchBlast.lockBoard = false;
    unitMatchBlast.timer = unitMatchBlast.level === 1 ? 180 : (unitMatchBlast.level === 2 ? 240 : 300);
    unitMatchBlast.previewSeconds = 5;

    const gameArea = document.getElementById("gameArea");

    gameArea.innerHTML = `
        <div class="game-top">
            <h2>🔄 Unit Match Blast</h2>
            <div class="question-counter">Level ${unitMatchBlast.level} of 3</div>
        </div>

        <div class="unit-match-wrap">
            <div class="unit-match-intro">
                <h3>Find the matching icons</h3>
                <p>Tap two cards to flip them. Wrong guesses never cost points or hearts. Level ${unitMatchBlast.level}: ${pairCount} pairs.</p>
            </div>
            <div class="unit-match-stats">
                <div class="unit-match-stat">
                    <span class="unit-match-stat-label">Score</span>
                    <span class="unit-match-stat-value" id="umbScore">0</span>
                </div>
                <div class="unit-match-stat">
                    <span class="unit-match-stat-label">Pairs</span>
                    <span class="unit-match-stat-value" id="umbPairs">0 / ${pairCount}</span>
                </div>
                <div class="unit-match-stat">
                    <span class="unit-match-stat-label">Level</span>
                    <span class="unit-match-stat-value" id="umbLevel">${unitMatchBlast.level}</span>
                </div>
                <div class="unit-match-stat">
                    <span class="unit-match-stat-label">Coins</span>
                    <span class="unit-match-stat-value" id="umbCoins">🪙 0</span>
                </div>
            </div>

            <div class="unit-match-message" id="umbMessage">
                Level ${unitMatchBlast.level}: Find only ${pairCount} pairs.
            </div>

            <div class="unit-match-grid unit-match-grid-level-${unitMatchBlast.level}" id="umbGrid"></div>

            <div class="unit-match-actions">
                <button type="button" class="unit-match-button secondary" onclick="backToGames()">
                    ← Back to Games
                </button>
            </div>
        </div>
    `;

    const grid = document.getElementById("umbGrid");

    unitMatchBlast.cards.forEach(function(card, index) {
        const button = document.createElement("button");
        button.type = "button";
        button.className = "unit-match-card";
        button.dataset.index = index;
        button.setAttribute("aria-label", "Hidden memory card " + (index + 1));
        button.innerHTML = `
            <span class="unit-match-card-inner">
                <span class="unit-match-front">
                <span class="unit-match-card-pattern">
                    <span>✦</span>
                    <span>📏</span>
                    <span>✦</span>
                </span>
                <span class="unit-match-card-mark">?</span>
            </span>
                <span class="unit-match-back unit-match-icon-only" aria-label="Matching icon">${card.icon || "✨"}</span>
            </span>
        `;
        button.addEventListener("click", function() {
            flipUnitMatchCard(index);
        });
        grid.appendChild(button);
    });

    updateUnitMatchHUD();
    startUnitMatchTimer();
}

function updateUnitMatchHUD() {
    const score = document.getElementById("umbScore");
    const pairsBox = document.getElementById("umbPairs");
    const level = document.getElementById("umbLevel");
    const coins = document.getElementById("umbCoins");

    if (score) score.textContent = unitMatchBlast.score;
    if (pairsBox) pairsBox.textContent = unitMatchBlast.matchedPairs + " / " + unitMatchPairsForLevel(unitMatchBlast.level);
    if (level) level.textContent = unitMatchBlast.level;
    if (coins) coins.textContent = "🪙 " + unitMatchBlast.coins;
}

function startUnitMatchTimer() {
    clearUnitMatchTimer();

    // Easy mode: preview every card before the timed matching round begins.
    const allCards = document.querySelectorAll(".unit-match-card");
    unitMatchBlast.lockBoard = true;
    allCards.forEach(function(card) { card.classList.add("revealed"); });
    unitMatchMessage("👀 Memorize the cards! They will hide in " + unitMatchBlast.previewSeconds + " seconds.");

    let previewRemaining = unitMatchBlast.previewSeconds;
    unitMatchBlast.previewInterval = setInterval(function() {
        previewRemaining--;
        unitMatchMessage("👀 Memorize the cards! They will hide in " + previewRemaining + " seconds.");
        if (previewRemaining <= 0) {
            clearInterval(unitMatchBlast.previewInterval);
            unitMatchBlast.previewInterval = null;
            allCards.forEach(function(card) {
                if (!card.classList.contains("matched")) card.classList.remove("revealed");
            });
            unitMatchBlast.lockBoard = false;
            unitMatchMessage("✨ Match at your own pace! No time limit — take your time.");
        }
    }, 1000);
}


function startUnitMatchCountdown() {
    unitMatchBlast.timerInterval = setInterval(function() {
        unitMatchBlast.timer--;
        updateUnitMatchHUD();

        if (unitMatchBlast.timer <= 0) {
            clearUnitMatchTimer();
            unitMatchMessage("⏰ Time is up! The round has ended.");
            unitMatchBlast.hearts = 0;
            updateUnitMatchHUD();
            setTimeout(function() { finishUnitMatchBlast(false); }, 700);
        }
    }, 1000);
}

function clearUnitMatchTimer() {
    if (unitMatchBlast.timerInterval) {
        clearInterval(unitMatchBlast.timerInterval);
        unitMatchBlast.timerInterval = null;
    }
    if (unitMatchBlast.previewInterval) {
        clearInterval(unitMatchBlast.previewInterval);
        unitMatchBlast.previewInterval = null;
    }
}

function unitMatchMessage(message) {
    const box = document.getElementById("umbMessage");
    if (box) box.textContent = message;
}

function flipUnitMatchCard(index) {
    if (unitMatchBlast.lockBoard || unitMatchBlast.finished) return;

    const buttons = document.querySelectorAll(".unit-match-card");
    const button = buttons[index];
    const card = unitMatchBlast.cards[index];

    if (!button || !card) return;
    if (button.classList.contains("revealed") || button.classList.contains("matched")) return;

    button.classList.add("revealed");
    button.setAttribute("aria-label", "Revealed memory card: " + card.text);

    if (unitMatchBlast.firstCard === null) {
        unitMatchBlast.firstCard = index;
        return;
    }

    unitMatchBlast.secondCard = index;
    unitMatchBlast.lockBoard = true;

    const first = unitMatchBlast.cards[unitMatchBlast.firstCard];
    const second = unitMatchBlast.cards[unitMatchBlast.secondCard];

    if (first.pair === second.pair && first.type !== second.type) {
        unitMatchCorrectPair();
    } else {
        unitMatchWrongPair();
    }
}

function unitMatchCorrectPair() {
    const buttons = document.querySelectorAll(".unit-match-card");
    const firstButton = buttons[unitMatchBlast.firstCard];
    const secondButton = buttons[unitMatchBlast.secondCard];

    if (firstButton) {
        firstButton.classList.add("matched");
        firstButton.disabled = true;
        firstButton.setAttribute("aria-label", "Matched card: " + unitMatchBlast.cards[unitMatchBlast.firstCard].text);
    }

    if (secondButton) {
        secondButton.classList.add("matched");
        secondButton.disabled = true;
        secondButton.setAttribute("aria-label", "Matched card: " + unitMatchBlast.cards[unitMatchBlast.secondCard].text);
    }

    const pairPoints = unitMatchBlast.level * 10;
    unitMatchBlast.score += pairPoints;
    unitMatchBlast.coins += 2;
    unitMatchBlast.matchedPairs++;

    unitMatchMessage("✅ Correct match! +" + pairPoints + " points and +2 coins.");
    updateUnitMatchHUD();

    unitMatchBlast.firstCard = null;
    unitMatchBlast.secondCard = null;
    unitMatchBlast.lockBoard = false;

    if (unitMatchBlast.matchedPairs >= unitMatchPairsForLevel(unitMatchBlast.level)) {
        clearUnitMatchTimer();

        if (unitMatchBlast.level < unitMatchBlast.maxLevel) {
            unitMatchMessage("🎉 Level complete! Next level starting...");

            umbLater(function() {
                unitMatchBlast.level++;
                renderUnitMatchLevel();
            }, 900);
        } else {
            unitMatchMessage("🏆 All levels complete! Great job!");

            umbLater(function() {
                finishUnitMatchBlast(true);
            }, 900);
        }
    }
}

function unitMatchWrongPair() {
    const buttons = document.querySelectorAll(".unit-match-card");
    const firstButton = buttons[unitMatchBlast.firstCard];
    const secondButton = buttons[unitMatchBlast.secondCard];

    if (firstButton) firstButton.classList.add("wrong");
    if (secondButton) secondButton.classList.add("wrong");

    unitMatchMessage("↩️ Not a match. Try again — no hearts or points lost.");
    updateUnitMatchHUD();

    umbLater(function() {
        if (firstButton) firstButton.classList.remove("revealed", "wrong");
        if (secondButton) secondButton.classList.remove("revealed", "wrong");

        unitMatchBlast.firstCard = null;
        unitMatchBlast.secondCard = null;
        unitMatchBlast.lockBoard = false;

        // Beginner mode: mistakes never end the game.
    }, 700);
}

function showUnitMatchBonusQuiz() {
    clearUnitMatchTimer();
    unitMatchBlast.bonusIndex = 0;
    unitMatchBlast.bonusScore = 0;
    unitMatchBlast.quizAnswered = false;

    const gameArea = document.getElementById("gameArea");

    gameArea.innerHTML = `
        <div class="game-top">
            <h2>🎯 Unit Match Blast — Bonus Quiz</h2>
            <div class="question-counter" id="umbQuizCounter">Question 1 of 5</div>
        </div>

        <div class="unit-match-quiz">
            <div class="unit-match-intro">
                <h3>🎯 Bonus Quiz Round</h3>
                <p>
                    Great job! Now answer all 5 multiple-choice questions.
                    You have <strong>20 seconds for each question</strong>. Take your time.
                </p>
            </div>

            <div class="unit-match-quiz-header">
                <strong>Bonus Score: <span id="umbBonusScore">0</span></strong>
                <div class="unit-match-quiz-timer" id="umbQuizTimer">20s</div>
            </div>

            <div class="unit-match-quiz-question" id="umbQuizQuestion"></div>
            <div class="unit-match-quiz-answers" id="umbQuizAnswers"></div>
            <div class="unit-match-message" id="umbQuizMessage"></div>

            <div class="unit-match-actions">
                <button type="button" class="unit-match-button secondary" onclick="backToGames()">
                    ← Leave Game
                </button>
            </div>
        </div>
    `;

    renderUnitMatchQuizQuestion();
}

function renderUnitMatchQuizQuestion() {
    if (unitMatchBlast.bonusIndex >= unitMatchBlast.quiz.length) {
        finishUnitMatchBlast(true);
        return;
    }

    unitMatchBlast.quizAnswered = false;

    const q = unitMatchBlast.quiz[unitMatchBlast.bonusIndex];
    const counter = document.getElementById("umbQuizCounter");
    const question = document.getElementById("umbQuizQuestion");
    const answers = document.getElementById("umbQuizAnswers");
    const message = document.getElementById("umbQuizMessage");

    if (counter) counter.textContent = "Question " + (unitMatchBlast.bonusIndex + 1) + " of 5";
    if (question) question.textContent = q.question;
    if (message) message.textContent = "";
    if (answers) answers.innerHTML = "";

    q.answers.forEach(function(answer, index) {
        const button = document.createElement("button");
        button.type = "button";
        button.className = "unit-match-quiz-answer";
        button.textContent = answer;
        button.addEventListener("click", function() {
            answerUnitMatchQuiz(index);
        });
        answers.appendChild(button);
    });

    startUnitMatchQuizTimer();
}

function startUnitMatchQuizTimer() {
    clearUnitMatchQuizTimer();

    let remaining = 20;
    const timer = document.getElementById("umbQuizTimer");
    if (timer) timer.textContent = "20s";

    unitMatchBlast.bonusTimer = setInterval(function() {
        remaining--;
        if (timer) timer.textContent = remaining + "s";

        if (remaining <= 0) {
            clearUnitMatchQuizTimer();
            answerUnitMatchQuiz(-1);
        }
    }, 1000);
}

function clearUnitMatchQuizTimer() {
    if (unitMatchBlast.bonusTimer) {
        clearInterval(unitMatchBlast.bonusTimer);
        unitMatchBlast.bonusTimer = null;
    }
}

function answerUnitMatchQuiz(selected) {
    if (unitMatchBlast.quizAnswered) return;

    unitMatchBlast.quizAnswered = true;
    clearUnitMatchQuizTimer();

    const q = unitMatchBlast.quiz[unitMatchBlast.bonusIndex];
    const buttons = document.querySelectorAll(".unit-match-quiz-answer");

    buttons.forEach(function(button) {
        button.disabled = true;
    });

    if (selected >= 0 && buttons[selected]) {
        if (selected === q.correct) {
            buttons[selected].classList.add("correct");
        } else {
            buttons[selected].classList.add("wrong");
        }
    }

    if (buttons[q.correct]) {
        buttons[q.correct].classList.add("correct");
    }

    const message = document.getElementById("umbQuizMessage");

    if (selected === q.correct) {
        unitMatchBlast.bonusScore += 10;
        unitMatchBlast.coins += 3;
        if (message) message.textContent = "✅ Correct! +10 points and +3 coins.";
    } else if (selected === -1) {
        if (message) message.textContent = "⏰ Time is up. No points for this question.";
    } else {
        if (message) message.textContent = "❌ Not quite. The correct answer is highlighted.";
    }

    const scoreBox = document.getElementById("umbBonusScore");
    if (scoreBox) scoreBox.textContent = unitMatchBlast.bonusScore;

    umbLater(function() {
        unitMatchBlast.bonusIndex++;
        renderUnitMatchQuizQuestion();
    }, 900);
}

function finishUnitMatchBlast(completedBonusQuiz) {
    if (unitMatchBlast.finished) return;

    unitMatchBlast.finished = true;
    clearUnitMatchTimer();
    clearUnitMatchQuizTimer();

    if (completedBonusQuiz) {
        unitMatchBlast.score += unitMatchBlast.bonusScore;
    }

    const percentage = Math.max(
        0,
        Math.min(
            100,
            (unitMatchBlast.score / unitMatchBlast.totalPossible) * 100
        )
    );

    const points = Math.max(0, Math.round(percentage));
    const isFirstAttempt = localStorage.getItem("measuremate_unit_match_before") === null;

    if (isFirstAttempt) {
        localStorage.setItem(
            "measuremate_unit_match_before",
            String(unitMatchBlast.score)
        );
    }

    const storedBefore = localStorage.getItem("measuremate_unit_match_before");
    const before = storedBefore === null ? unitMatchBlast.score : Number(storedBefore);

    localStorage.setItem(
        "measuremate_unit_match_latest",
        String(unitMatchBlast.score)
    );

    const growth = unitMatchBlast.score - before;

    const gameArea = document.getElementById("gameArea");

    gameArea.innerHTML = `
        <div class="unit-match-result">
            <div class="unit-match-result-icon">${percentage >= 60 ? "🏆" : "🎮"}</div>
            <h2>${percentage >= 60 ? "Unit Match Blast Complete!" : "Keep Practicing!"}</h2>
            <div class="unit-match-score">${unitMatchBlast.score} / ${unitMatchBlast.totalPossible}</div>
            <p><strong>${Math.round(percentage)}%</strong> overall score</p>
            <p>You earned <strong>🪙 ${unitMatchBlast.coins}</strong> round coins and <strong>${points}</strong> progress points.</p>
            <p id="unitMatchSaveStatus" class="game-save-status" role="status" aria-live="polite">Saving your result…</p>

            ${percentage >= 60 ? `
                <div class="unit-match-badge">
                    🏅 <strong>Unit Explorer</strong><br>
                    Badge requirement reached! Your Unit Explorer badge has been unlocked if it exists in your database.
                </div>
            ` : `
                <div class="unit-match-badge">
                    🎯 Reach 60% or higher to unlock the <strong>Unit Explorer</strong> badge.
                </div>
            `}

            <div class="unit-match-growth">
                <strong>📈 Before & After Growth</strong>
                <div class="unit-match-growth-grid">
                    <div class="unit-match-growth-item">
                        <span>Starting Score</span>
                        <strong>${before}</strong>
                    </div>
                    <div class="unit-match-growth-item">
                        <span>Latest Score</span>
                        <strong>${unitMatchBlast.score}</strong>
                    </div>
                    <div class="unit-match-growth-item">
                        <span>Growth</span>
                        <strong>${growth >= 0 ? "+" : ""}${growth}</strong>
                    </div>
                </div>
                <p style="margin-bottom:0;color:#777;font-size:13px;">
                    Your first Unit Match Blast score is saved as your starting score on this browser.
                    Replay it after your investigation to compare your growth.
                </p>
            </div>

            <div class="unit-match-actions">
                <button type="button" class="unit-match-button" onclick="replayUnitMatchBlast()">
                    🔄 Replay Unit Match Blast
                </button>
                <button type="button" class="unit-match-button secondary" onclick="backToGames()">
                    🎮 Choose Another Game
                </button>
            </div>

            <div class="unit-match-leaderboard">
                <h3>🏆 Unit Match Blast Leaderboard</h3>
                <div id="umbLeaderboardRows">Loading...</div>
            </div>
        </div>
    `;

    saveUnitMatchResult(unitMatchBlast.score, percentage, points, unitMatchBlast.coins, function() {
        loadUnitMatchLeaderboard();
    });
}

function saveUnitMatchResult(scoreValue, percentage, points, coins, callback) {
    const formData = new FormData();
    formData.append("save_unit_match", "1");
    formData.append("csrf_token", gamesCsrfToken);
    formData.append("score", String(scoreValue));
    formData.append("total_score", String(unitMatchBlast.totalPossible));
    formData.append("percentage", String(percentage));
    formData.append("points", String(points));
    formData.append("coins", String(coins));

    const saveStatus = document.getElementById("unitMatchSaveStatus");
    if (saveStatus) saveStatus.textContent = "Saving your result…";
    fetch("games.php", { method: "POST", body: formData })
        .then(function(response) {
            if (!response.ok) throw new Error("Save request failed (" + response.status + ").");
            return response.json();
        })
        .then(function(data) {
            if (!data || !data.success) throw new Error(data && data.message ? data.message : "Could not save this result.");
            if (saveStatus) {
                saveStatus.textContent = "✓ Result saved to your progress.";
                if (data.growth && data.growth.attempt_type === "replay" && data.growth.first_score !== null) {
                    const growth = Number(data.growth.growth || 0);
                    const sign = growth > 0 ? "+" : "";
                    saveStatus.textContent += " Before: " + Number(data.growth.first_score).toFixed(1) +
                        "% · After: " + Number(data.growth.current_score).toFixed(1) +
                        "% · Growth: " + sign + growth.toFixed(1) + " percentage points.";
                }
            }
            recordStudentGameAttempt(1, Number(data.percentage || percentage));
            const badgeBox = document.querySelector(".unit-match-badge");
            if (badgeBox && data.badge_awarded) {
                badgeBox.innerHTML = "🏅 <strong>Unit Explorer</strong><br>Badge unlocked successfully! Check your Progress page to see it.";
            }
            if (typeof callback === "function") callback();
        })
        .catch(function(error) {
            console.error("Unit Match save error:", error);
            if (saveStatus) saveStatus.textContent = "⚠ Result could not be saved. Please check your connection and try again.";
            const leaderboard = document.getElementById("umbLeaderboardRows");
            if (leaderboard) leaderboard.textContent = "Leaderboard unavailable until the result saves successfully.";
        });

}

function loadUnitMatchLeaderboard() {
    const box = document.getElementById("umbLeaderboardRows");
    if (!box) return;

    const formData = new FormData();
    formData.append("get_unit_match_leaderboard", "1");
    formData.append("csrf_token", gamesCsrfToken);

    fetch("games.php", {
        method: "POST",
        body: formData
    })
    .then(function(response) {
        return response.json();
    })
    .then(function(data) {
        if (!data || !data.success || !Array.isArray(data.leaderboard)) {
            box.textContent = "No Unit Match Blast scores yet.";
            return;
        }

        if (data.leaderboard.length === 0) {
            box.textContent = "No Unit Match Blast scores yet. Be the first!";
            return;
        }

        box.innerHTML = data.leaderboard.map(function(row, index) {
            return `
                <div class="unit-match-leaderboard-row">
                    <strong>#${index + 1}</strong>
                    <span>${unitMatchEscape(row.name)}</span>
                    <strong>${row.score} pts</strong>
                </div>
            `;
        }).join("");
    })
    .catch(function() {
        box.textContent = "Leaderboard unavailable right now.";
    });
}

/*
| Intercept only Week 1. All existing Week 2-8 games continue using
| the original startGame() implementation.
*/

const measureMateOriginalStartGame = window.startGame;
const measureMateGameArea = document.getElementById("gameArea");
const measureMateOriginalGameAreaHTML = measureMateGameArea ? measureMateGameArea.innerHTML : "";

window.startGame = function(gameName) {
    if (gameName === "unitMatchBlast") {
        if (!availableGameWeeks[1]) {
        alert("This weekly game session is locked. Please wait for your teacher to open it.");
        return;
        }
        startUnitMatchBlast();
        return;
    }

    if (measureMateGameArea && measureMateGameArea.innerHTML !== measureMateOriginalGameAreaHTML) {
        measureMateGameArea.innerHTML = measureMateOriginalGameAreaHTML;
    }
    measureMateOriginalStartGame(gameName);
};

/* Make the custom Week 1 game cleanly exit through the existing button. */
const measureMateOriginalBackToGames = window.backToGames;

window.backToGames = function() {
    // Stop every Week 1 timer and invalidate pending board interactions first.
    clearUnitMatchTimer();
    clearUnitMatchQuizTimer();
    if (unitMatchBlast.bonusTimer) {
        clearInterval(unitMatchBlast.bonusTimer);
        unitMatchBlast.bonusTimer = null;
    }
    unitMatchBlast.runId++;
    unitMatchBlast.finished = true;
    unitMatchBlast.lockBoard = true;
    unitMatchBlast.firstCard = null;
    unitMatchBlast.secondCard = null;

    // Week 1 replaces the contents of #gameArea. Restore the original DOM
    // BEFORE the standard back function accesses its child elements.
    if (measureMateGameArea && measureMateGameArea.innerHTML !== measureMateOriginalGameAreaHTML) {
        measureMateGameArea.innerHTML = measureMateOriginalGameAreaHTML;
    }
    if (measureMateOriginalBackToGames) {
        measureMateOriginalBackToGames();
    }
};


</script>


<script>
/* ===== INLINED FROM assets/js/app.js ===== */

</script>



<script>
/* ================================================================
   GLAME GAME AUDIO — original synthesized music and sound effects
   Works in Android WebView and modern browsers without external files.
   Audio starts only after the student's first tap (browser requirement).
================================================================ */
(function () {
    if (window.GLAMEGameAudio) return;

    const AudioContextClass = window.AudioContext || window.webkitAudioContext;
    let ctx = null, master = null, compressor = null, musicTimer = null, step = 0;
    let musicEnabled = true, effectsEnabled = true, playing = false, gameActive = false;
    let masterVolume = 0.88;
    let currentThemeKey = 'unitMatch';
    const musicThemes = {
        unitMatch: { bpm: 116, wave: 'triangle', melody: [659,784,988,784,587,698,880,698,523,659,784,659,587,698,880,988], bass: [131,0,131,0,147,0,147,0,175,0,175,0,147,0,147,0], kick: 0.19, hats: 0.020 },
        rulerRush: { bpm: 148, wave: 'square', melody: [784,988,1175,988,880,1047,1319,1047,784,988,1175,1397,1319,1175,988,880], bass: [147,147,0,147,165,165,0,165,196,196,0,196,165,165,0,165], kick: 0.24, hats: 0.034 },
        balance: { bpm: 104, wave: 'sine', melody: [523,659,784,659,587,698,880,698,523,587,659,784,698,659,587,523], bass: [110,0,0,110,131,0,0,131,147,0,0,147,131,0,0,131], kick: 0.16, hats: 0.012 },
        volume: { bpm: 126, wave: 'triangle', melody: [587,698,880,1047,880,698,784,988,659,784,988,1175,988,784,880,1047], bass: [123,0,123,0,147,0,147,0,165,0,165,0,147,0,147,0], kick: 0.21, hats: 0.026 },
        timeTemp: { bpm: 136, wave: 'sawtooth', melody: [659,659,784,880,988,880,784,659,587,698,784,880,1047,988,880,784], bass: [110,0,110,0,123,0,123,0,147,0,147,0,123,0,123,0], kick: 0.22, hats: 0.030 },
        bullseye: { bpm: 120, wave: 'square', melody: [784,0,988,0,1175,988,784,659,784,0,988,0,1319,1175,988,784], bass: [98,0,0,98,123,0,0,123,147,0,0,147,123,0,0,123], kick: 0.22, hats: 0.022 },
        graph: { bpm: 112, wave: 'triangle', melody: [523,587,659,784,659,587,523,659,698,784,880,988,880,784,698,659], bass: [131,0,0,131,147,0,0,147,165,0,0,165,147,0,0,147], kick: 0.18, hats: 0.018 },
        final: { bpm: 154, wave: 'sawtooth', melody: [784,988,1175,1319,1175,988,1568,1319,880,1047,1319,1568,1760,1568,1319,1175], bass: [110,110,0,110,131,131,0,131,147,147,0,147,165,165,0,165], kick: 0.26, hats: 0.036 }
    };
    function selectTheme(gameName) {
        const key = gameName === 'unitMatchBlast' ? 'unitMatch' : (musicThemes[gameName] ? gameName : 'unitMatch');
        if (currentThemeKey !== key) { currentThemeKey = key; step = 0; }
    }
    function getTheme() { return musicThemes[currentThemeKey] || musicThemes.unitMatch; }

    function init() {
        if (!AudioContextClass) return false;
        if (!ctx) {
            ctx = new AudioContextClass();
            master = ctx.createGain();
            master.gain.value = masterVolume;
            compressor = ctx.createDynamicsCompressor();
            compressor.threshold.value = -16;
            compressor.knee.value = 18;
            compressor.ratio.value = 5;
            compressor.attack.value = 0.004;
            compressor.release.value = 0.18;
            master.connect(compressor);
            compressor.connect(ctx.destination);
        }
        if (ctx.state === 'suspended') ctx.resume();
        return true;
    }
    function tone(freq, duration, type, volume, endFreq) {
        if (!init()) return;
        const now = ctx.currentTime;
        const osc = ctx.createOscillator(), gain = ctx.createGain();
        osc.type = type || 'sine';
        osc.frequency.setValueAtTime(freq, now);
        if (endFreq) osc.frequency.exponentialRampToValueAtTime(Math.max(25, endFreq), now + duration);
        gain.gain.setValueAtTime(0.0001, now);
        gain.gain.exponentialRampToValueAtTime(Math.max(0.0002, volume || 0.16), now + 0.012);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + duration);
        osc.connect(gain); gain.connect(master);
        osc.start(now); osc.stop(now + duration + 0.025);
    }
    function noise(duration, volume, highpass) {
        if (!init()) return;
        const length = Math.max(1, Math.floor(ctx.sampleRate * duration));
        const buffer = ctx.createBuffer(1, length, ctx.sampleRate);
        const data = buffer.getChannelData(0);
        for (let i = 0; i < length; i++) data[i] = Math.random() * 2 - 1;
        const src = ctx.createBufferSource(), filter = ctx.createBiquadFilter(), gain = ctx.createGain();
        src.buffer = buffer; filter.type = 'highpass'; filter.frequency.value = highpass || 3000;
        gain.gain.setValueAtTime(volume || 0.035, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + duration);
        src.connect(filter); filter.connect(gain); gain.connect(master); src.start();
    }
    function effect(name) {
        if (!effectsEnabled) return;
        switch (name) {
            case 'click': case 'tap':
                tone(720, .055, 'sine', .055, 520); break;
            case 'start':
                tone(523.25,.12,'triangle',.12); setTimeout(()=>tone(659.25,.12,'triangle',.12),100); setTimeout(()=>tone(783.99,.2,'triangle',.14),200); break;
            case 'correct': case 'success':
                tone(523.25,.12,'triangle',.13); setTimeout(()=>tone(659.25,.12,'triangle',.13),85); setTimeout(()=>tone(783.99,.2,'triangle',.16),170); break;
            case 'wrong': case 'error':
                tone(240,.18,'sawtooth',.09,150); setTimeout(()=>tone(180,.2,'triangle',.07,110),90); break;
            case 'coin':
                tone(988,.075,'square',.07); setTimeout(()=>tone(1318.5,.12,'square',.06),75); break;
            case 'combo':
                [659.25,783.99,987.77,1174.66].forEach((f,i)=>setTimeout(()=>tone(f,.16,'triangle',.11),i*65)); break;
            case 'level':
                [392,523.25,659.25,783.99,1046.5].forEach((f,i)=>setTimeout(()=>tone(f,.22,'triangle',.13),i*105)); break;
            case 'win':
                [523.25,659.25,783.99,1046.5,783.99,1046.5].forEach((f,i)=>setTimeout(()=>tone(f,.28,'triangle',.14),i*125));
                setTimeout(()=>noise(.22,.035,5000),450); break;
            case 'timeout':
                tone(440,.14,'triangle',.08,330); setTimeout(()=>tone(330,.22,'triangle',.08,220),150); break;
            case 'flip':
                tone(420,.045,'sine',.045,780); break;
            case 'match':
                tone(784,.10,'sine',.09); setTimeout(()=>tone(1046.5,.16,'sine',.10),80); break;
        }
    }
    function musicStep() {
        if (!playing || !musicEnabled || !init()) return;
        const i = step % 16;
        const theme = getTheme();
        const pulseMs = 60000 / theme.bpm / 2;
        if (i % 2 === 0 && theme.melody[i]) tone(theme.melody[i], .24, theme.wave, .125);
        if (theme.bass[i]) tone(theme.bass[i], .27, 'sine', .16);
        if (i % 4 === 0) tone(88, .16, 'sine', theme.kick, 42);
        if (i === 4 || i === 12) noise(.095, .060, 1650);
        if (i % 2 === 1) noise(.040, theme.hats, 6200);
        step++;
    }
    function startMusic() {
        init();
        if (!musicEnabled || playing || !gameActive) return;
        playing = true; step = 0;
        musicStep();
        musicTimer = window.setInterval(musicStep, 60000 / getTheme().bpm / 2);
        updateControls();
    }
    function pauseMusic() {
        playing = false;
        if (musicTimer) window.clearInterval(musicTimer);
        musicTimer = null;
        updateControls();
    }
    function stopMusic() {
        gameActive = false;
        playing = false;
        if (musicTimer) window.clearInterval(musicTimer);
        musicTimer = null;
        updateControls();
    }
    function updateControls() {
        const musicBtn = document.getElementById('glameMusicToggle');
        const fxBtn = document.getElementById('glameSfxToggle');
        if (musicBtn) { musicBtn.textContent = musicEnabled ? '♫ Music: ON' : '♫ Music: OFF'; musicBtn.setAttribute('aria-pressed', String(musicEnabled)); }
        if (fxBtn) { fxBtn.textContent = effectsEnabled ? '♪ Sounds: ON' : '♪ Sounds: OFF'; fxBtn.setAttribute('aria-pressed', String(effectsEnabled)); }
    }
    function mountControls() {
        if (document.getElementById('glameGameAudioDock')) return;
        const style = document.createElement('style');
        style.textContent = '#glameGameAudioDock{position:fixed;z-index:9999;right:14px;bottom:14px;display:flex;gap:7px;flex-wrap:wrap;justify-content:flex-end;max-width:calc(100vw - 28px);pointer-events:none}#glameGameAudioDock button{pointer-events:auto;border:1px solid rgba(255,255,255,.35);border-radius:24px;padding:9px 13px;background:#173b63;color:#fff;font:600 12px/1.2 system-ui,sans-serif;box-shadow:0 4px 14px rgba(0,0,0,.2);cursor:pointer}#glameGameAudioDock button:active{transform:scale(.96)}#glameVolumeWrap{pointer-events:auto;display:flex;align-items:center;gap:7px;padding:7px 11px;border-radius:22px;background:#173b63;color:#fff;border:1px solid rgba(255,255,255,.35);box-shadow:0 4px 14px rgba(0,0,0,.2);font:700 11px system-ui,sans-serif}#glameVolume{width:88px;accent-color:#ffd166;cursor:pointer}@media(max-width:480px){#glameGameAudioDock{right:9px;bottom:9px}#glameGameAudioDock button{padding:8px 10px;font-size:11px}#glameVolume{width:66px}#glameVolumeWrap{padding:7px 9px}}';
        document.head.appendChild(style);
        const dock = document.createElement('div'); dock.id = 'glameGameAudioDock';
        dock.innerHTML = '<button type="button" id="glameMusicToggle" aria-pressed="true">♫ Music: ON</button><button type="button" id="glameSfxToggle" aria-pressed="true">♪ Sounds: ON</button><label id="glameVolumeWrap" for="glameVolume">VOL <input id="glameVolume" type="range" min="25" max="100" value="88" aria-label="Game audio volume"></label>';
        document.body.appendChild(dock);
        document.getElementById('glameMusicToggle').addEventListener('click', function(){ musicEnabled=!musicEnabled; if(musicEnabled && gameActive) startMusic(); else if(!musicEnabled) pauseMusic(); updateControls(); });
        document.getElementById('glameSfxToggle').addEventListener('click', function(){ effectsEnabled=!effectsEnabled; updateControls(); });
        document.getElementById('glameVolume').addEventListener('input', function(){ masterVolume = Number(this.value) / 100; if (master) master.gain.setTargetAtTime(masterVolume, ctx.currentTime, 0.04); });
        updateControls();
    }

    window.GLAMEGameAudio = {
        unlock: init, play: effect,
        start: function(gameName){ selectTheme(gameName); init(); gameActive=true; startMusic(); effect('start'); },
        stop: stopMusic,
        setMusic: function(on){ musicEnabled=!!on; if(musicEnabled && gameActive) startMusic(); else if(!musicEnabled) pauseMusic(); updateControls(); }
    };

    document.addEventListener('DOMContentLoaded', mountControls);
    if (document.readyState !== 'loading') mountControls();
    // Unlock Web Audio from the student's first real interaction.
    document.addEventListener('pointerdown', function(){ init(); }, {once:true, passive:true});
    // A subtle click sound for game controls, excluding audio toggles themselves.
    document.addEventListener('click', function(e){
        if (e.target && e.target.closest && e.target.closest('#glameGameAudioDock')) return;
        if (!window.GlameAndroid && e.target && e.target.closest && e.target.closest('.game-card-button, .answer-button, .game-controls button, .unit-match-button, .unit-match-card, [data-game-week]')) effect('click');
    }, true);

    // Standard Weeks 2–8: compare score/lives around the existing answer handler.
    if (typeof window.selectAnswer === 'function') {
        const originalSelect = window.selectAnswer;
        window.selectAnswer = function(index) {
            const beforeScore = Number(typeof score !== 'undefined' ? score : 0), beforeLives = Number(typeof lives !== 'undefined' ? lives : 0);
            const result = originalSelect.apply(this, arguments);
            const afterScore = Number(typeof score !== 'undefined' ? score : 0), afterLives = Number(typeof lives !== 'undefined' ? lives : 0);
            if (afterScore > beforeScore) {
                effect('correct');
                if (Number(typeof combo !== 'undefined' ? combo : 0) >= 3 && Number(typeof combo !== 'undefined' ? combo : 0) % 3 === 0) effect('combo');
                else if (Number(typeof combo !== 'undefined' ? combo : 0) > 0) effect('coin');
            } else if (afterLives < beforeLives) effect('wrong');
            return result;
        };
    }
    if (typeof window.startGame === 'function') {
        const originalStart = window.startGame;
        window.startGame = function(name) {
            const week = name === 'unitMatchBlast' ? 1 : Number((typeof games !== 'undefined' && games[name] && games[name].week) || 0);
            const allowed = typeof availableGameWeeks === 'undefined' || !!availableGameWeeks[week];
            const result = originalStart.apply(this, arguments);
            if (allowed) { selectTheme(name); init(); gameActive=true; startMusic(); effect('start'); }
            return result;
        };
    }
    if (typeof window.showResult === 'function') {
        const originalResult = window.showResult;
        window.showResult = function() {
            const result = originalResult.apply(this, arguments);
            stopMusic();
            if (Number(typeof score !== 'undefined' ? score : 0) > 0 && window.currentGame && window.games && window.games[window.currentGame] && Number(window.score) === window.games[window.currentGame].questions.length) effect('win');
            else effect('level');
            return result;
        };
    }
    if (typeof window.backToGames === 'function') {
        const originalBack = window.backToGames;
        window.backToGames = function() { stopMusic(); return originalBack.apply(this, arguments); };
    }
    // Week 1 custom memory-match game starts its own distinct soundtrack.
    if (typeof window.startUnitMatchBlast === 'function') {
        const originalUnitMatchStart = window.startUnitMatchBlast;
        window.startUnitMatchBlast = function() { selectTheme('unitMatch'); init(); gameActive = true; startMusic(); effect('start'); return originalUnitMatchStart.apply(this, arguments); };
    }
    // Week 1 custom memory-match game.
    ['unitMatchCorrectPair','unitMatchWrongPair','answerUnitMatchQuiz','flipUnitMatchCard','handleTimeout','nextQuestion'].forEach(function(fnName){
        if (typeof window[fnName] !== 'function') return;
        const original = window[fnName];
        window[fnName] = function() {
            const before = Number(typeof unitMatchBlast !== 'undefined' && unitMatchBlast.score || 0);
            const beforeBonus = Number(typeof unitMatchBlast !== 'undefined' && unitMatchBlast.bonusScore || 0);
            const result = original.apply(this, arguments);
            const after = Number(typeof unitMatchBlast !== 'undefined' && unitMatchBlast.score || 0);
            const afterBonus = Number(typeof unitMatchBlast !== 'undefined' && unitMatchBlast.bonusScore || 0);
            if (fnName === 'unitMatchWrongPair') effect('wrong');
            else if (fnName === 'unitMatchCorrectPair') { effect('match'); if (after > before) effect('coin'); if (typeof unitMatchBlast !== 'undefined' && unitMatchBlast.matchedPairs >= unitMatchPairsForLevel(unitMatchBlast.level)) effect('level'); }
            else if (fnName === 'answerUnitMatchQuiz') { if (afterBonus > beforeBonus) effect('correct'); else effect('wrong'); }
            else if (fnName === 'flipUnitMatchCard') effect('flip');
            else if (fnName === 'handleTimeout') effect('timeout');
            else if (fnName === 'nextQuestion') effect('flip');
            return result;
        };
    });
    if (typeof window.finishUnitMatchBlast === 'function') {
        const originalFinish = window.finishUnitMatchBlast;
        window.finishUnitMatchBlast = function(completed) {
            stopMusic();
            if (completed) effect('win'); else effect('level');
            return originalFinish.apply(this, arguments);
        };
    }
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