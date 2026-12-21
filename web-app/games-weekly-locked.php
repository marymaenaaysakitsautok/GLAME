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
if (strtolower((string)$userRole) === "student") {
    $requestedGlameSession = max(1, min(8, (int)($_POST["week"] ?? $_GET["week"] ?? 1)));
    glameRequireSessionAccess($conn, $userId, $requestedGlameSession, "Games");
}

/* Teacher-controlled weekly game availability. Week 1 starts open. */
@$conn->query("CREATE TABLE IF NOT EXISTS game_week_settings (
    week_number TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    is_open TINYINT(1) NOT NULL DEFAULT 0,
    updated_by INT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
for ($weekSeed = 1; $weekSeed <= 8; $weekSeed++) {
    $openDefault = ($weekSeed === 1) ? 1 : 0;
    @$conn->query("INSERT IGNORE INTO game_week_settings (week_number, is_open) VALUES (" . $weekSeed . ", " . $openDefault . ")");
}

$isTeacher = in_array(strtolower((string)$userRole), ["teacher", "admin"], true);
$weekSettings = array_fill(1, 8, false);
$settingsResult = @$conn->query("SELECT week_number, is_open FROM game_week_settings ORDER BY week_number");
if ($settingsResult) {
    while ($settingRow = $settingsResult->fetch_assoc()) {
        $weekSettings[(int)$settingRow["week_number"]] = ((int)$settingRow["is_open"] === 1);
    }
}

// Enforce in-order availability: a week is accessible only when it and every earlier week are opened by the teacher.
$availableWeeks = [];
$sequenceStillOpen = true;
for ($weekCheck = 1; $weekCheck <= 8; $weekCheck++) {
    $sequenceStillOpen = $sequenceStillOpen && !empty($weekSettings[$weekCheck]);
    $availableWeeks[$weekCheck] = $sequenceStillOpen;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["set_game_week"])) {
    if (!$isTeacher) {
        http_response_code(403);
        exit("Only teachers can change game session availability.");
    }
    $requestedWeek = (int)($_POST["week_number"] ?? 0);
    $requestedOpen = (int)($_POST["is_open"] ?? 0) === 1;
    if ($requestedWeek < 1 || $requestedWeek > 8) {
        $_SESSION["games_schedule_message"] = "Invalid week selected.";
    } else {
        // Do not open a later week before all earlier weeks are opened.
        $canOpen = true;
        if ($requestedOpen) {
            for ($priorWeek = 1; $priorWeek < $requestedWeek; $priorWeek++) {
                if (empty($weekSettings[$priorWeek])) { $canOpen = false; break; }
            }
        }
        if (!$canOpen) {
            $_SESSION["games_schedule_message"] = "Open the previous weeks first to keep sessions in order.";
        } else {
            $stmtSchedule = @$conn->prepare("UPDATE game_week_settings SET is_open = ?, updated_by = ? WHERE week_number = ?");
            if ($stmtSchedule) {
                $openValue = $requestedOpen ? 1 : 0;
                $stmtSchedule->bind_param("iii", $openValue, $userId, $requestedWeek);
                $stmtSchedule->execute();
                $stmtSchedule->close();
                // Closing a week also closes all later weeks.
                if (!$requestedOpen) {
                    @$conn->query("UPDATE game_week_settings SET is_open = 0, updated_by = " . (int)$userId . " WHERE week_number > " . $requestedWeek);
                }
                $_SESSION["games_schedule_message"] = "Week " . $requestedWeek . ($requestedOpen ? " is now open." : " is now locked, along with later weeks.");
            } else {
                $_SESSION["games_schedule_message"] = "Could not update the schedule. Check database permissions.";
            }
        }
    }
    header("Location: games.php");
    exit;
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
        jsonResponse(
            false,
            "User is not logged in."
        );
    }

    $activityType = trim(
        $_POST["activity_type"] ?? "game"
    );

    $activityName = trim(
        $_POST["activity_name"] ?? ""
    );

    $score = (int) (
        $_POST["score"] ?? 0
    );

    $totalQuestions = (int) (
        $_POST["total_questions"] ?? 0
    );

    $percentage = (float) (
        $_POST["percentage"] ?? 0
    );

    $badgeName = trim(
        $_POST["badge_name"] ?? ""
    );

    $week = (int) (
        $_POST["week"] ?? 0
    );

    $points = (int) (
        $_POST["points"] ?? 0
    );

    if ($week < 1 || $week > 8 || empty($availableWeeks[$week])) {
        jsonResponse(false, "This game session is currently locked by your teacher.");
    }

    if ($activityName === "") {
        jsonResponse(
            false,
            "Game name is required."
        );
    }

    if ($totalQuestions <= 0) {
        $totalQuestions = 1;
    }

    if ($score < 0) {
        $score = 0;
    }

    if ($score > $totalQuestions) {
        $score = $totalQuestions;
    }

    if ($percentage <= 0) {
        $percentage =
            ($score / $totalQuestions) * 100;
    }

    if ($percentage < 0) {
        $percentage = 0;
    }

    if ($percentage > 100) {
        $percentage = 100;
    }

    if ($points <= 0) {
        $points = (int) round(
            $percentage
        );
    }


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
                        COALESCE(games_completed, 0) + 1,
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
                    "isi",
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
                VALUES (?, 1, 8, ?, ?)"
            );

            if ($insertProgress) {

                $recentActivity =
                    "Completed " . $activityName;

                $insertProgress->bind_param(
                    "iis",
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
                    $points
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

    $score = (int) ($_POST["score"] ?? 0);
    $totalScore = (int) ($_POST["total_score"] ?? 690);
    $percentage = (float) ($_POST["percentage"] ?? 0);
    $points = (int) ($_POST["points"] ?? 0);
    $coins = (int) ($_POST["coins"] ?? 0);

    if ($totalScore <= 0) {
        $totalScore = 690;
    }

    if ($score < 0) {
        $score = 0;
    }

    if ($score > $totalScore) {
        $score = $totalScore;
    }

    if ($percentage <= 0) {
        $percentage = ($score / $totalScore) * 100;
    }

    if ($percentage < 0) {
        $percentage = 0;
    }

    if ($percentage > 100) {
        $percentage = 100;
    }

    if ($points <= 0) {
        $points = (int) round($percentage);
    }

    if ($coins < 0) {
        $coins = 0;
    }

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
                games_completed = COALESCE(games_completed, 0) + 1,
                games_total = CASE
                    WHEN COALESCE(games_total, 0) < 8 THEN 8
                    ELSE games_total
                END,
                total_points = COALESCE(total_points, 0) + ?,
                recent_activity = ?
             WHERE user_id = ?"
        );

        if ($update) {
            $update->bind_param("isi", $points, $recentActivity, $userId);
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
            VALUES (?, 1, 8, ?, ?)"
        );

        if ($insertProgress) {
            $insertProgress->bind_param("iis", $userId, $points, $recentActivity);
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
            "percentage" => round($percentage, 2)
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

    if ($userId <= 0) {
        jsonResponse(false, "User is not logged in.");
    }

    $rows = [];

    $stmt = @$conn->prepare(
        "SELECT
            u.id,
            u.name,
            MAX(ap.score) AS best_score,
            MAX(ap.percentage) AS best_percentage
         FROM activity_progress ap
         INNER JOIN users u
            ON u.id = ap.user_id
         WHERE ap.activity_type = 'game'
           AND ap.activity_name = 'Unit Match Blast'
         GROUP BY u.id, u.name
         ORDER BY best_score DESC, u.name ASC
         LIMIT 10"
    );

    if ($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $rows[] = [
                    "name" => $row["name"],
                    "score" => (int) $row["best_score"],
                    "percentage" => round((float) $row["best_percentage"], 1)
                ];
            }
        }

        $stmt->close();
    }

    jsonResponse(true, "Leaderboard loaded.", [
        "leaderboard" => $rows
    ]);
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

$leaderboardQuery = @mysqli_query(
    $conn,
    "
    SELECT
        u.name,
        MAX(ap.percentage) AS best_percentage
    FROM activity_progress ap
    INNER JOIN users u
        ON u.id = ap.user_id
    WHERE ap.activity_type = 'game'
    GROUP BY ap.user_id, u.name
    ORDER BY best_percentage DESC, u.name ASC
    LIMIT 10
    "
);

if ($leaderboardQuery) {

    while (
        $row =
        mysqli_fetch_assoc($leaderboardQuery)
    ) {

        $leaderboard[] = $row;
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
        Games - MeasureMate
    </title>
<style>

        /*
        |--------------------------------------------------------------------------
        | GAMES PAGE
        |--------------------------------------------------------------------------
        */

        .games-page {
            width: 100%;
        }


        /*
        |--------------------------------------------------------------------------
        | HEADER
        |--------------------------------------------------------------------------
        */

        .games-header {
            text-align: center;
            margin-bottom: 25px;
        }

        .games-header-icon {
            font-size: 48px;
            margin-bottom: 8px;
        }

        .games-header h1 {
            margin: 0;
            font-size: 30px;
        }

        .games-header p {
            margin-top: 8px;
            color: #777;
        }


        /*
        |--------------------------------------------------------------------------
        | WEEK TRACKER
        |--------------------------------------------------------------------------
        */

        .week-tracker {
            display: grid;
            grid-template-columns:
                repeat(8, minmax(70px, 1fr));

            gap: 8px;
            margin: 20px 0 28px;
        }

        .week-item {
            background: white;
            border-radius: 12px;
            padding: 10px 6px;
            text-align: center;
            border: 1px solid #e8e8e8;
            box-shadow:
                0 3px 10px
                rgba(0,0,0,0.05);
        }

        .week-number {
            font-size: 12px;
            color: #888;
        }

        .week-icon {
            font-size: 23px;
            margin: 4px 0;
        }

        .week-name {
            font-size: 11px;
            font-weight: 700;
        }


        /*
        |--------------------------------------------------------------------------
        | GAME SELECTION
        |--------------------------------------------------------------------------
        */

        .game-selection {
            display: grid;
            grid-template-columns:
                repeat(4, minmax(0, 1fr));

            gap: 18px;
        }

        .game-card {
            background: white;
            border-radius: 18px;
            padding: 22px;
            border: 1px solid #e7e7e7;
            box-shadow:
                0 5px 18px
                rgba(0,0,0,0.07);

            display: flex;
            flex-direction: column;

            transition:
                transform .2s ease,
                box-shadow .2s ease;
        }

        .game-card:hover {
            transform: translateY(-4px);

            box-shadow:
                0 10px 25px
                rgba(0,0,0,0.11);
        }

        .game-card-icon {
            font-size: 42px;
            margin-bottom: 10px;
        }

        .game-card h3 {
            margin: 0 0 8px;
        }

        .game-card p {
            color: #777;
            line-height: 1.55;
            font-size: 14px;
            flex: 1;
        }

        .game-card-meta {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            margin: 12px 0;
        }

        .game-tag {
            background: #FFF8E7;
            color: #1976d2;
            border-radius: 20px;
            padding: 5px 9px;
            font-size: 11px;
            font-weight: 700;
        }

        .badge-tag {
            background: #fff7dc;
            color: #9a7200;
        }

        .game-card-button,
        .game-button {
            border: none;
            border-radius: 10px;
            padding: 11px 16px;
            cursor: pointer;
            background: #2196f3;
            color: white;
            font-weight: 700;
            transition: .2s;
        }

        .game-card-button:hover,
        .game-button:hover {
            opacity: .9;
            transform: translateY(-1px);
        }

        .game-button.secondary {
            background: #edf2f7;
            color: #333;
        }


        /*
        |--------------------------------------------------------------------------
        | GAME AREA
        |--------------------------------------------------------------------------
        */

        .game-area {
            display: none;
            background: white;
            border-radius: 20px;
            padding: 24px;
            margin-top: 20px;
            box-shadow:
                0 5px 20px
                rgba(0,0,0,.07);
        }

        .game-area.active {
            display: block;
        }

        .game-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 18px;
        }

        .game-top h2 {
            margin: 0;
        }

        .question-counter {
            background: #FFF8E7;
            color: #1976d2;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
        }


        /*
        |--------------------------------------------------------------------------
        | GAME HUD
        |--------------------------------------------------------------------------
        */

        .game-hud {
            display: grid;
            grid-template-columns:
                repeat(4, 1fr);

            gap: 10px;
            margin-bottom: 18px;
        }

        .hud-box {
            background: #f7f9fb;
            border-radius: 12px;
            padding: 10px;
            text-align: center;
        }

        .hud-label {
            display: block;
            color: #888;
            font-size: 11px;
        }

        .hud-value {
            display: block;
            font-size: 18px;
            font-weight: 800;
            margin-top: 3px;
        }


        /*
        |--------------------------------------------------------------------------
        | QUESTION
        |--------------------------------------------------------------------------
        */

        .question-box {
            background: #f7fbff;
            border-radius: 15px;
            padding: 22px;
            text-align: center;
            margin-bottom: 16px;
        }

        .question-box h3 {
            margin: 0;
            line-height: 1.5;
        }


        /*
        |--------------------------------------------------------------------------
        | ANSWERS
        |--------------------------------------------------------------------------
        */

        .answers {
            display: grid;
            grid-template-columns:
                repeat(2, 1fr);

            gap: 12px;
        }

        .answer-button {
            background: white;
            border: 2px solid #e3e7eb;
            border-radius: 12px;
            padding: 15px;
            cursor: pointer;
            font-size: 14px;
            text-align: left;
            transition: .2s;
        }

        .answer-button:hover {
            border-color: #2196f3;
            background: #f5fbff;
        }

        .answer-button.correct {
            background: #eaf8ee;
            border-color: #43a047;
            color: #216b28;
        }

        .answer-button.wrong {
            background: #fff0f0;
            border-color: #e53935;
            color: #a51f1f;
        }

        .answer-button:disabled {
            cursor: default;
        }


        /*
        |--------------------------------------------------------------------------
        | FEEDBACK
        |--------------------------------------------------------------------------
        */

        .feedback {
            display: none;
            padding: 13px;
            border-radius: 10px;
            margin: 15px 0;
            font-weight: 600;
        }

        .feedback.show {
            display: block;
        }

        .correct-feedback {
            background: #eaf8ee;
            color: #27742e;
        }

        .wrong-feedback {
            background: #fff0f0;
            color: #a52b2b;
        }


        /*
        |--------------------------------------------------------------------------
        | CONTROLS
        |--------------------------------------------------------------------------
        */

        .game-controls {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-top: 20px;
        }


        /*
        |--------------------------------------------------------------------------
        | RESULT
        |--------------------------------------------------------------------------
        */

        .game-result {
            display: none;
            text-align: center;
            padding: 25px;
        }

        .game-result.show {
            display: block;
        }

        .result-icon {
            font-size: 55px;
        }

        .score-display {
            font-size: 36px;
            font-weight: 900;
            margin: 10px 0;
            color: #2196f3;
        }

        .badge-result {
            margin: 15px auto;
            padding: 15px;
            max-width: 360px;
            background: #fff8df;
            border-radius: 15px;
            border: 1px solid #f1d66a;
        }


        /*
        |--------------------------------------------------------------------------
        | MEMORY GAME
        |--------------------------------------------------------------------------
        */

        .memory-board {
            display: grid;
            grid-template-columns:
                repeat(4, 1fr);

            gap: 10px;
            max-width: 520px;
            margin: 20px auto;
        }

        .memory-card {
            aspect-ratio: 1;
            border: none;
            border-radius: 12px;
            background: #2196f3;
            color: white;
            font-size: 25px;
            cursor: pointer;
            font-weight: 800;
        }

        .memory-card.revealed,
        .memory-card.matched {
            background: #f3f7fb;
            color: #333;
            border: 2px solid #2196f3;
        }

        .memory-card.matched {
            opacity: .45;
        }


        /*
        |--------------------------------------------------------------------------
        | SPECIAL GAME BOX
        |--------------------------------------------------------------------------
        */

        .special-box {
            background: #f7f9fb;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            margin: 15px 0;
        }

        .special-big {
            font-size: 44px;
            font-weight: 900;
            margin: 15px 0;
        }

        .special-input {
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 10px;
            width: 180px;
            max-width: 100%;
        }


        /*
        |--------------------------------------------------------------------------
        | LEADERBOARD
        |--------------------------------------------------------------------------
        */

        .leaderboard {
            margin-top: 30px;
            background: white;
            border-radius: 18px;
            padding: 20px;
            box-shadow:
                0 5px 18px
                rgba(0,0,0,.06);
        }

        .leaderboard h3 {
            margin-top: 0;
        }

        .leader-row {
            display: grid;
            grid-template-columns:
                45px 1fr 90px;

            gap: 10px;
            align-items: center;

            padding: 10px;
            border-bottom: 1px solid #eee;
        }

        .leader-row:last-child {
            border-bottom: none;
        }


        /*
        |--------------------------------------------------------------------------
        | MOBILE
        |--------------------------------------------------------------------------
        */

        @media (max-width: 1000px) {

            .game-selection {
                grid-template-columns:
                    repeat(2, 1fr);
            }

            .week-tracker {
                grid-template-columns:
                    repeat(4, 1fr);
            }
        }


        /* Match the centered GLAME header used on lessons.php */
        .top-header {
            position: relative !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            min-height: 66px;
            width: 100% !important;
            box-sizing: border-box !important;
        }

        .top-header .brand {
            position: absolute !important;
            left: 50% !important;
            right: auto !important;
            transform: translateX(-50%) !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            text-align: center !important;
            white-space: nowrap;
            max-width: calc(100% - 130px);
        }

        .top-header .brand-text,
        .top-header .brand-name,
        .top-header .brand-subtitle {
            text-align: center !important;
        }

        .top-header .header-actions {
            position: absolute !important;
            right: 16px !important;
            display: flex !important;
            align-items: center !important;
            gap: 8px;
        }

        .index-menu-button {
            top: 9px !important;
            left: 8px !important;
            z-index: 1200 !important;
        }

        @media (max-width: 650px) {

            .game-selection {
                grid-template-columns: 1fr;
            }

            .week-tracker {
                grid-template-columns:
                    repeat(2, 1fr);
            }

            .answers {
                grid-template-columns: 1fr;
            }

            .game-hud {
                grid-template-columns:
                    repeat(2, 1fr);
            }

            .game-top {
                flex-direction: column;
                align-items: flex-start;
            }

            .memory-board {
                gap: 6px;
            }
        }



        /*
        |--------------------------------------------------------------------------
        | UNIT MATCH BLAST - WEEK 1
        |--------------------------------------------------------------------------
        */

        .unit-match-wrap {
            width: 100%;
        }

        .unit-match-intro {
            background: #f7fbff;
            border: 1px solid #dceeff;
            border-radius: 16px;
            padding: 18px;
            margin-bottom: 18px;
            text-align: center;
        }

        .unit-match-intro h3 {
            margin: 0 0 8px;
        }

        .unit-match-intro p {
            margin: 0;
            color: #666;
            line-height: 1.55;
        }

        .unit-match-stats {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
            margin-bottom: 18px;
        }

        .unit-match-stat {
            background: #f7f9fb;
            border-radius: 12px;
            padding: 11px;
            text-align: center;
        }

        .unit-match-stat-label {
            display: block;
            color: #888;
            font-size: 11px;
        }

        .unit-match-stat-value {
            display: block;
            font-size: 18px;
            font-weight: 800;
            margin-top: 3px;
        }

        .unit-match-hearts {
            letter-spacing: 2px;
        }

        .unit-match-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            max-width: 620px;
            margin: 20px auto;
        }

        .unit-match-card {
            position: relative;
            min-height: 110px;
            border: 0;
            padding: 0;
            background: transparent;
            cursor: pointer;
            perspective: 900px;
        }

        .unit-match-card:disabled {
            cursor: default;
        }

        .unit-match-card-inner {
            position: relative;
            width: 100%;
            height: 100%;
            min-height: 110px;
            transition: transform .35s ease;
            transform-style: preserve-3d;
        }

        .unit-match-card.revealed .unit-match-card-inner,
        .unit-match-card.matched .unit-match-card-inner {
            transform: rotateY(180deg);
        }

        .unit-match-front,
        .unit-match-back {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            border-radius: 14px;
            padding: 10px;
            backface-visibility: hidden;
            -webkit-backface-visibility: hidden;
        }

        .unit-match-front {
            background:
                linear-gradient(135deg, #0d47a1 0%, #1976d2 48%, #42a5f5 100%);
            color: white;
            font-size: 28px;
            font-weight: 900;
            box-shadow:
                0 7px 16px rgba(13, 71, 161, .20),
                inset 0 0 0 2px rgba(255,255,255,.16);
            overflow: hidden;
        }

        .unit-match-front::before {
            content: "";
            position: absolute;
            inset: 8px;
            border: 2px dashed rgba(255,255,255,.38);
            border-radius: 10px;
            pointer-events: none;
        }

        .unit-match-card-pattern {
            position: absolute;
            inset: 15px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            grid-template-rows: repeat(3, 1fr);
            align-items: center;
            justify-items: center;
            color: rgba(255,255,255,.58);
            font-size: 12px;
            z-index: 1;
        }

        .unit-match-card-pattern span:nth-child(1) {
            grid-column: 1;
            grid-row: 1;
        }

        .unit-match-card-pattern span:nth-child(2) {
            grid-column: 2;
            grid-row: 2;
            font-size: 18px;
            color: rgba(255,255,255,.82);
        }

        .unit-match-card-pattern span:nth-child(3) {
            grid-column: 3;
            grid-row: 3;
        }

        .unit-match-card-mark {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: rgba(255,255,255,.14);
            border: 2px solid rgba(255,255,255,.48);
            text-shadow: 0 2px 4px rgba(0,0,0,.2);
        }

        .unit-match-back {
            background:
                linear-gradient(145deg, #ffffff 0%, #f3f8fc 100%);
            color: #222;
            border: 2px solid #2196f3;
            transform: rotateY(180deg);
            font-size: 14px;
            font-weight: 800;
            line-height: 1.35;
            box-shadow: 0 5px 14px rgba(0,0,0,.08);
        }

        .unit-match-grid-level-2 {
            grid-template-columns: repeat(5, minmax(0, 1fr));
        }

        .unit-match-grid-level-3 {
            grid-template-columns: repeat(6, minmax(0, 1fr));
        }

        .unit-match-card:hover .unit-match-front {
            filter: brightness(1.08);
            transform: translateY(-2px);
        }

        .unit-match-card.matched {
            animation: unitMatchPop .35s ease forwards;
        }

        @keyframes unitMatchPop {
            0% { transform: scale(1); }
            55% { transform: scale(1.08); }
            100% { transform: scale(.82); opacity: .18; }
        }

        .unit-match-card.matched .unit-match-back {
            border-color: #43a047;
            background: #eaf8ee;
            color: #216b28;
        }

        .unit-match-card.wrong .unit-match-back {
            border-color: #e53935;
            background: #fff0f0;
        }

        .unit-match-message {
            min-height: 26px;
            text-align: center;
            font-weight: 700;
            margin: 12px 0;
        }

        .unit-match-actions {
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 18px;
        }

        .unit-match-button {
            border: 0;
            border-radius: 10px;
            padding: 11px 16px;
            cursor: pointer;
            background: #2196f3;
            color: white;
            font-weight: 700;
        }

        .unit-match-button.secondary {
            background: #edf2f7;
            color: #333;
        }

        .unit-match-result {
            text-align: center;
            padding: 12px 0;
        }

        .unit-match-result-icon {
            font-size: 58px;
        }

        .unit-match-score {
            font-size: 38px;
            font-weight: 900;
            color: #2196f3;
            margin: 8px 0;
        }

        .unit-match-badge {
            max-width: 420px;
            margin: 16px auto;
            padding: 15px;
            background: #fff8df;
            border: 1px solid #f1d66a;
            border-radius: 15px;
            font-weight: 700;
        }

        .unit-match-growth {
            max-width: 520px;
            margin: 18px auto;
            background: #f7f9fb;
            border-radius: 15px;
            padding: 16px;
        }

        .unit-match-growth-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-top: 12px;
        }

        .unit-match-growth-item {
            background: white;
            border-radius: 10px;
            padding: 10px;
        }

        .unit-match-growth-item span {
            display: block;
            color: #888;
            font-size: 11px;
        }

        .unit-match-growth-item strong {
            display: block;
            margin-top: 3px;
            font-size: 18px;
        }

        .unit-match-leaderboard {
            max-width: 560px;
            margin: 22px auto 0;
            text-align: left;
            background: #f7f9fb;
            border-radius: 15px;
            padding: 16px;
        }

        .unit-match-leaderboard h3 {
            margin-top: 0;
        }

        .unit-match-leaderboard-row {
            display: grid;
            grid-template-columns: 45px 1fr 100px;
            gap: 10px;
            padding: 9px 0;
            border-bottom: 1px solid #e8e8e8;
            align-items: center;
        }

        .unit-match-leaderboard-row:last-child {
            border-bottom: 0;
        }

        .unit-match-quiz {
            max-width: 650px;
            margin: 0 auto;
        }

        .unit-match-quiz-header {
            text-align: center;
            margin-bottom: 15px;
        }

        .unit-match-quiz-timer {
            font-size: 18px;
            font-weight: 900;
            color: #e53935;
            margin-top: 5px;
        }

        .unit-match-quiz-question {
            background: #f7fbff;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            font-size: 19px;
            font-weight: 800;
            line-height: 1.5;
        }

        .unit-match-quiz-answers {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-top: 14px;
        }

        .unit-match-quiz-answer {
            background: white;
            border: 2px solid #e3e7eb;
            border-radius: 12px;
            padding: 14px;
            cursor: pointer;
            text-align: left;
            font-weight: 600;
        }

        .unit-match-quiz-answer:hover {
            border-color: #2196f3;
            background: #f5fbff;
        }

        .unit-match-quiz-answer:disabled {
            cursor: default;
        }

        .unit-match-quiz-answer.correct {
            background: #eaf8ee;
            border-color: #43a047;
        }

        .unit-match-quiz-answer.wrong {
            background: #fff0f0;
            border-color: #e53935;
        }

        @media (max-width: 700px) {
            .unit-match-stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .unit-match-grid {
                gap: 7px;
            }

            .unit-match-grid-level-1 {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }

            .unit-match-grid-level-2 {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }

            .unit-match-grid-level-3 {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }

            .unit-match-card,
            .unit-match-card-inner {
                min-height: 82px;
            }

            .unit-match-front {
                font-size: 22px;
            }

            .unit-match-back {
                font-size: 11px;
            }

            .unit-match-quiz-answers,
            .unit-match-growth-grid {
                grid-template-columns: 1fr;
            }
        }



        /* =========================================================
           GAMES PAGE SIDEBAR + CENTERED PAGE TITLE
           These rules are intentionally local to games.php so the
           layout works even if style.css has no sidebar definitions.
        ========================================================= */
        body {
            margin: 0;
        }

        .top-header {
            position: relative !important;
            z-index: 1001 !important;
            width: 100%;
        }

        .index-menu-button {
            position: fixed !important;
            top: 9px !important;
            left: 8px !important;
            z-index: 1200 !important;
            display: flex !important;
            align-items: center;
            justify-content: center;
            width: 46px;
            height: 46px;
            border: 0;
            border-radius: 12px;
            background: linear-gradient(135deg, #2563eb, #7c3aed);
            color: #fff;
            font-size: 25px;
            line-height: 1;
            cursor: pointer;
            box-shadow: 0 5px 16px rgba(30, 64, 175, .28);
        }

        .index-menu-button:hover {
            filter: brightness(1.08);
            transform: translateY(-1px);
        }

        .index-sidebar {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            bottom: 0 !important;
            width: 280px !important;
            max-width: 85vw;
            height: 100vh !important;
            overflow-y: auto !important;
            padding: 86px 16px 22px !important;
            box-sizing: border-box !important;
            background: #fff !important;
            color: #243047 !important;
            box-shadow: 10px 0 30px rgba(15, 23, 42, .16) !important;
            transform: translateX(-110%) !important;
            transition: transform .28s ease !important;
            z-index: 1150 !important;
            visibility: visible !important;
        }

        .index-sidebar.open {
            transform: translateX(0) !important;
        }

        .index-sidebar .sidebar-title {
            margin: 14px 10px 8px !important;
            color: #8792a5 !important;
            font-size: 11px !important;
            font-weight: 800 !important;
            letter-spacing: 1.4px !important;
        }

        .index-sidebar .sidebar-link {
            display: flex !important;
            align-items: center !important;
            gap: 13px !important;
            width: 100%;
            box-sizing: border-box !important;
            margin: 4px 0 !important;
            padding: 12px 14px !important;
            border-radius: 11px !important;
            color: #344054 !important;
            text-decoration: none !important;
            font-size: 14px !important;
            font-weight: 600 !important;
            background: transparent;
            transition: background .2s ease, color .2s ease;
        }

        .index-sidebar .sidebar-link:hover,
        .index-sidebar .sidebar-link.active {
            color: #1d4ed8 !important;
            background: #eaf2ff !important;
        }

        .sidebar-link-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 24px;
            min-width: 24px;
            font-size: 18px;
        }

        .sidebar-profile {
            margin-top: 24px;
            padding-top: 16px;
            border-top: 1px solid #e7ebf2;
        }

        .sidebar-profile-user {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 5px 14px;
        }

        .sidebar-avatar {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #edf2ff;
            font-size: 20px;
        }

        .sidebar-user-info {
            display: flex;
            flex-direction: column;
            gap: 3px;
            min-width: 0;
        }

        .sidebar-user-info strong {
            overflow-wrap: anywhere;
            color: #1f2937;
            font-size: 13px;
        }

        .sidebar-user-info span {
            color: #778196;
            font-size: 12px;
            text-transform: capitalize;
        }

        .sidebar-logout {
            display: block !important;
            padding: 11px 14px !important;
            border-radius: 10px !important;
            background: #fff0f0 !important;
            color: #c62828 !important;
            text-decoration: none !important;
            font-weight: 700 !important;
        }

        .index-sidebar-overlay {
            position: fixed !important;
            inset: 0 !important;
            display: block !important;
            background: rgba(15, 23, 42, .42) !important;
            opacity: 0;
            visibility: hidden;
            transition: opacity .25s ease, visibility .25s ease;
            z-index: 1100 !important;
        }

        .index-sidebar-overlay.show {
            opacity: 1;
            visibility: visible;
        }

        .index-main-content {
            display: block !important;
            width: 100% !important;
            min-width: 0;
            margin: 0 !important;
            padding: 28px 22px 40px !important;
            box-sizing: border-box !important;
        }

        .index-content-container {
            width: 100% !important;
            max-width: 1500px;
            margin: 0 auto !important;
            box-sizing: border-box;
        }

        .games-page {
            width: 100%;
        }

        .games-header {
            display: block !important;
            width: 100% !important;
            text-align: center !important;
            margin: 22px auto 25px !important;
            padding: 0 12px;
            box-sizing: border-box;
        }

        .games-header-icon,
        .games-header h1,
        .games-header p {
            text-align: center !important;
            margin-left: auto !important;
            margin-right: auto !important;
        }

        @media (max-width: 650px) {
            .index-menu-button {
                top: 9px !important;
                left: 7px !important;
                width: 42px;
                height: 42px;
            }
            .index-main-content {
                padding: 20px 12px 30px !important;
            }
            .games-header {
                margin-top: 28px !important;
            }
        }

    

/* GLAME STUDENT THEME — coordinated with the supplied student dashboard reference */
:root {
  --glame-cream: #FFF8E7;
  --glame-navy: #202C5A;
  --glame-purple: #6848EE;
  --glame-yellow: #FFC936;
  --glame-blue: #39A9F5;
  --glame-teal: #2DBFA3;
  --glame-coral: #FF686D;
  --glame-lilac: #C5B5F5;
  --glame-white: #FFFFFF;
  --glame-border: #202C5A;
  --glame-shadow: 0 5px 0 rgba(32,44,90,.92);
}
html { background: var(--glame-cream); }
body { background-color: var(--glame-cream) !important; color: var(--glame-navy) !important; }
button, input[type="submit"], input[type="button"], .btn, a.button, .button {
  border-color: var(--glame-navy);
}
button:focus-visible, a:focus-visible, input:focus-visible, select:focus-visible, textarea:focus-visible {
  outline: 3px solid var(--glame-teal);
  outline-offset: 2px;
}
/* Keep page content readable and bring common surfaces into the same visual system. */
.card, .stat-card, .summary-card, .content-card, .panel, .section-card,
.lesson-card, .game-card, .activity-card, .progress-card, .profile-card,
.investigation-card, .measure-card, .dashboard-card, .quick-action-card {
  border-color: rgba(32,44,90,.88) !important;
  box-shadow: 0 4px 0 rgba(32,44,90,.9) !important;
}
table th { background: var(--glame-navy) !important; color: var(--glame-white) !important; }
table td { border-color: #DCE8F2 !important; }

</style>

<style id="glame-self-contained-theme">

/* ===== INLINED FROM assets/css/style.css ===== */
/* =========================================================
   MEASUREMATE
   MAIN STYLESHEET
========================================================= */


/* =========================================================
   RESET
========================================================= */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}


html {
    scroll-behavior: smooth;
}


body {
    font-family:
        Arial,
        Helvetica,
        sans-serif;

    background: #eef5ff;

    color: #222;

    min-height: 100vh;
}


button,
a,
input {
    font-family: inherit;
}


a {
    text-decoration: none;
}


/* =========================================================
   TOP HEADER
========================================================= */

.top-header {
    position: fixed;

    top: 0;
    left: 0;
    right: 0;

    height: 70px;

    background:
        linear-gradient(
            100deg,
            #2f80ed,
            #8e24aa
        );

    color: white;

    display: flex;

    align-items: center;

    justify-content: space-between;

    padding: 0 24px;

    z-index: 1000;

    box-shadow:
        0 3px 12px rgba(0, 0, 0, 0.12);
}


/* =========================================================
   BRAND
========================================================= */

.brand {
    display: flex;

    align-items: center;

    gap: 10px;
}


.brand-icon {
    font-size: 25px;
}


.brand-name {
    font-size: 22px;

    font-weight: 700;
}


.brand-subtitle {
    font-size: 11px;

    margin-top: 2px;

    opacity: 0.9;
}


/* =========================================================
   HEADER BUTTONS
========================================================= */

.header-actions {
    display: flex;

    align-items: center;

    gap: 8px;
}


.header-button {
    width: 42px;

    height: 42px;

    border: none;

    border-radius: 12px;

    background:
        rgba(255, 255, 255, 0.18);

    color: white;

    font-size: 19px;

    cursor: pointer;

    transition: 0.2s;
}


.header-button:hover {
    background:
        rgba(255, 255, 255, 0.3);

    transform: translateY(-1px);
}


/* =========================================================
   SIDEBAR
========================================================= */

.sidebar {
    position: fixed;

    top: 70px;

    left: 0;

    bottom: 0;

    width: 280px;

    background: white;

    padding: 24px 14px;

    overflow-y: auto;

    box-shadow:
        2px 0 12px rgba(0, 0, 0, 0.08);

    z-index: 900;
}


.sidebar-section-title {
    color: #777;

    font-size: 12px;

    font-weight: 700;

    letter-spacing: 1px;

    margin: 4px 10px 12px;
}


.sidebar-navigation {
    display: flex;

    flex-direction: column;

    gap: 3px;
}


/* =========================================================
   NAVIGATION
========================================================= */

.nav-item {
    display: flex;

    align-items: center;

    gap: 14px;

    width: 100%;

    padding: 13px 14px;

    border-radius: 12px;

    color: #333;

    font-size: 16px;

    transition:
        background 0.2s,
        transform 0.2s;
}


.nav-item:hover {
    background: #edf5ff;

    transform: translateX(2px);
}


.nav-item.active {
    background: #dceeff;

    color: #222;

    font-weight: 600;
}


.nav-icon {
    width: 27px;

    text-align: center;

    font-size: 20px;
}


.sidebar-divider {
    height: 1px;

    background: #ddd;

    margin: 20px 8px;
}


/* =========================================================
   MOBILE MENU
========================================================= */

.mobile-menu-button {
    display: none;

    position: fixed;

    top: 82px;

    left: 14px;

    width: 44px;

    height: 44px;

    border: none;

    border-radius: 10px;

    background: #287be8;

    color: white;

    font-size: 23px;

    cursor: pointer;

    z-index: 1200;

    box-shadow:
        0 4px 10px rgba(0, 0, 0, 0.2);
}


.sidebar-overlay {
    display: none;
}


/* =========================================================
   MAIN CONTENT
========================================================= */

.main-content {
    margin-left: 280px;

    padding:
        100px
        55px
        50px;

    min-height: 100vh;
}


/* =========================================================
   WELCOME CARD
========================================================= */

.welcome-card {
    background:
        linear-gradient(
            135deg,
            #e9f4ff,
            #f5eaff
        );

    border-radius: 18px;

    padding: 30px;

    margin-bottom: 22px;

    box-shadow:
        0 5px 15px rgba(0, 0, 0, 0.07);
}


.welcome-content {
    display: flex;

    align-items: center;

    gap: 20px;
}


.welcome-icon {
    font-size: 46px;
}


.welcome-card h1 {
    font-size: 28px;

    margin-bottom: 8px;
}


.welcome-card p {
    max-width: 850px;

    color: #555;

    line-height: 1.55;
}


/* =========================================================
   LEARNING CARD
========================================================= */

.learning-card {
    background: white;

    border-radius: 18px;

    padding: 27px;

    margin-bottom: 28px;

    box-shadow:
        0 5px 14px rgba(0, 0, 0, 0.07);
}


.section-heading {
    display: flex;

    align-items: flex-start;

    gap: 12px;

    margin-bottom: 18px;
}


.section-heading-icon {
    font-size: 27px;
}


.learning-card h2 {
    font-size: 21px;

    margin-bottom: 6px;
}


.learning-card p {
    color: #555;
}


.primary-button {
    display: block;

    width: 100%;

    padding: 15px 20px;

    border: none;

    border-radius: 12px;

    background: #17639a;

    color: white;

    text-align: center;

    font-size: 16px;

    font-weight: 700;

    cursor: pointer;

    transition: 0.2s;
}


.primary-button:hover {
    background: #0f527f;

    transform: translateY(-1px);
}


.small-button {
    width: auto;

    display: inline-block;

    margin-top: 20px;
}


/* =========================================================
   DASHBOARD
========================================================= */

.dashboard-section {
    margin-top: 5px;
}


.dashboard-section > h2 {
    font-size: 21px;

    margin-bottom: 15px;
}


.feature-grid {
    display: grid;

    grid-template-columns:
        repeat(4, minmax(0, 1fr));

    gap: 12px;
}


.feature-card {
    background: white;

    border-radius: 16px;

    padding: 25px 15px 18px;

    text-align: center;

    border-top:
        5px solid #287be8;

    box-shadow:
        0 4px 11px rgba(0, 0, 0, 0.07);

    display: flex;

    flex-direction: column;

    min-height: 260px;
}


.lessons-card {
    border-top-color: #287be8;
}


.investigate-card {
    border-top-color: #8e24aa;
}


.games-card {
    border-top-color: #e28b00;
}


.progress-card {
    border-top-color: #42a847;
}


.feature-icon {
    font-size: 39px;

    margin-bottom: 12px;
}


.feature-card h3 {
    font-size: 18px;

    margin-bottom: 8px;
}


.feature-card p {
    color: #555;

    font-size: 14px;

    line-height: 1.45;

    flex: 1;
}


.feature-button {
    display: block;

    width: 100%;

    padding: 13px 8px;

    border-radius: 10px;

    background: #17639a;

    color: white;

    font-weight: 700;

    margin-top: 14px;

    transition: 0.2s;
}


.feature-button:hover {
    transform: translateY(-2px);
}


.investigate-card .feature-button {
    background: #7b1fa2;
}


.games-card .feature-button {
    background: #d77f00;
}


.progress-card .feature-button {
    background: #399942;
}


/* =========================================================
   QUICK ACTIVITIES
========================================================= */

.quick-section {
    margin-top: 30px;

    padding: 25px;

    background: white;

    border-radius: 18px;

    box-shadow:
        0 4px 11px rgba(0, 0, 0, 0.07);
}


.quick-section h2 {
    font-size: 21px;

    margin-bottom: 16px;
}


.quick-grid {
    display: grid;

    grid-template-columns:
        repeat(3, 1fr);

    gap: 15px;
}


.quick-card {
    display: flex;

    flex-direction: column;

    align-items: center;

    justify-content: center;

    text-align: center;

    padding: 22px 15px;

    border-radius: 14px;

    background: #f1f6ff;

    color: #222;

    transition: 0.2s;
}


.quick-card:hover {
    background: #e2efff;

    transform: translateY(-3px);
}


.quick-icon {
    font-size: 30px;

    margin-bottom: 7px;
}


.quick-title {
    font-size: 16px;

    font-weight: 700;
}


.quick-description {
    color: #666;

    font-size: 13px;

    margin-top: 5px;
}


/* =========================================================
   OBJECTIVE
========================================================= */

.objective-card {
    display: flex;

    gap: 18px;

    align-items: flex-start;

    margin-top: 30px;

    padding: 25px;

    border-radius: 18px;

    background: #fff8dc;

    border-left:
        5px solid #f0b400;

    box-shadow:
        0 4px 10px rgba(0, 0, 0, 0.05);
}


.objective-icon {
    font-size: 32px;
}


.objective-card h2 {
    font-size: 19px;

    margin-bottom: 8px;
}


.objective-card p {
    color: #555;

    line-height: 1.5;
}


/* =========================================================
   GENERAL PAGE HEADER
========================================================= */

.page-header {
    display: flex;

    align-items: center;

    gap: 18px;

    background: white;

    border-radius: 18px;

    padding: 28px;

    margin-bottom: 22px;

    box-shadow:
        0 5px 14px rgba(0, 0, 0, 0.07);
}


.page-header-icon {
    font-size: 45px;
}


.page-header h1 {
    font-size: 28px;

    margin-bottom: 5px;
}


.page-header p {
    color: #666;
}


/* =========================================================
   CONTENT CARD
========================================================= */

.content-card {
    background: white;

    padding: 30px;

    border-radius: 18px;

    box-shadow:
        0 5px 14px rgba(0, 0, 0, 0.07);
}


.content-card h2 {
    margin-bottom: 8px;
}


.content-card > p {
    color: #666;

    line-height: 1.5;
}


.empty-state {
    text-align: center;

    padding: 60px 20px;

    color: #777;
}


.empty-state > div {
    font-size: 55px;

    margin-bottom: 15px;
}


.empty-state h3 {
    color: #333;

    margin-bottom: 7px;
}


/* =========================================================
   INVESTIGATION
========================================================= */

.investigation-box {
    margin-top: 25px;

    padding: 30px;

    border-radius: 15px;

    background: #f6e9ff;

    text-align: center;
}


.investigation-box:first-letter {
    font-size: 40px;
}


.investigation-box h3 {
    margin: 10px 0 7px;
}


.investigation-box p {
    color: #666;
}


/* =========================================================
   GAMES
========================================================= */

.game-grid {
    display: grid;

    grid-template-columns:
        repeat(3, minmax(0, 1fr));

    gap: 18px;
}


.game-card {
    background: white;

    border-radius: 18px;

    padding: 28px;

    box-shadow:
        0 5px 14px rgba(0, 0, 0, 0.07);

    text-align: center;
}


.game-icon {
    font-size: 50px;

    margin-bottom: 15px;
}


.game-card h2 {
    font-size: 19px;

    margin-bottom: 10px;
}


.game-card p {
    color: #666;

    line-height: 1.5;

    min-height: 70px;
}


.game-card button {
    border: none;

    background: #7b1fa2;

    color: white;

    border-radius: 10px;

    padding: 13px 20px;

    font-weight: 700;

    cursor: pointer;

    margin-top: 15px;
}


.game-card button:hover {
    opacity: 0.9;
}


/* =========================================================
   ACTIVITIES
========================================================= */

.activity-list {
    display: flex;

    flex-direction: column;

    gap: 12px;

    margin-top: 22px;
}


.activity-item {
    display: flex;

    align-items: center;

    gap: 18px;

    padding: 20px;

    border-radius: 14px;

    background: #f4f8ff;
}


.activity-item > span {
    font-size: 30px;
}


.activity-item h3 {
    margin-bottom: 5px;
}


.activity-item p {
    color: #666;

    font-size: 14px;
}


/* =========================================================
   PROGRESS
========================================================= */

.progress-grid {
    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 15px;

    margin-bottom: 20px;
}


.stat-card {
    background: white;

    padding: 25px 15px;

    border-radius: 16px;

    text-align: center;

    box-shadow:
        0 5px 13px rgba(0, 0, 0, 0.07);
}


.stat-icon {
    display: block;

    font-size: 30px;

    margin-bottom: 10px;
}


.stat-number {
    display: block;

    font-size: 28px;

    font-weight: 700;

    color: #287be8;
}


.stat-label {
    display: block;

    color: #666;

    font-size: 14px;

    margin-top: 5px;
}


.progress-detail {
    margin-top: 10px;
}


.progress-bar-container {
    height: 18px;

    border-radius: 20px;

    background: #e5e5e5;

    overflow: hidden;

    margin: 20px 0 10px;
}


.progress-bar {
    height: 100%;

    background:
        linear-gradient(
            90deg,
            #287be8,
            #8e24aa
        );

    border-radius: 20px;
}


/* =========================================================
   TEACHER
========================================================= */

.teacher-notice {
    margin-top: 25px;

    padding: 22px;

    border-radius: 14px;

    background: #fff6dd;

    border-left: 5px solid #f0b400;
}


/* =========================================================
   SETTINGS
========================================================= */

.settings-card {
    max-width: 900px;
}


.setting-row {
    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 20px;

    padding: 20px 0;

    border-bottom: 1px solid #eee;
}


.setting-row:last-child {
    border-bottom: none;
}


.setting-row h3 {
    margin-bottom: 5px;
}


.setting-row p {
    color: #666;

    font-size: 14px;
}


/* =========================================================
   TOGGLE SWITCH
========================================================= */

.switch {
    position: relative;

    display: inline-block;

    width: 52px;

    height: 28px;

    flex-shrink: 0;
}


.switch input {
    opacity: 0;

    width: 0;

    height: 0;
}


.slider {
    position: absolute;

    inset: 0;

    cursor: pointer;

    background: #ccc;

    border-radius: 30px;

    transition: 0.2s;
}


.slider::before {
    content: "";

    position: absolute;

    width: 22px;

    height: 22px;

    left: 3px;

    top: 3px;

    background: white;

    border-radius: 50%;

    transition: 0.2s;
}


.switch input:checked + .slider {
    background: #287be8;
}


.switch input:checked + .slider::before {
    transform: translateX(24px);
}


/* =========================================================
   TABLET
========================================================= */

@media (max-width: 1100px) {

    .main-content {
        padding-left: 35px;

        padding-right: 35px;
    }


    .feature-grid {
        grid-template-columns:
            repeat(2, 1fr);
    }


    .game-grid {
        grid-template-columns:
            repeat(2, 1fr);
    }


    .progress-grid {
        grid-template-columns:
            repeat(2, 1fr);
    }

}


/* =========================================================
   MOBILE
========================================================= */

@media (max-width: 800px) {

    .top-header {
        height: 65px;

        padding: 0 15px;
    }


    .brand-name {
        font-size: 19px;
    }


    .brand-subtitle {
        display: none;
    }


    .header-actions {
        display: none;
    }


    .mobile-menu-button {
        display: block;
    }


    .sidebar {
        top: 65px;

        width: 280px;

        transform:
            translateX(-105%);

        transition:
            transform 0.25s ease;
    }


    .sidebar.open {
        transform:
            translateX(0);
    }


    .sidebar-overlay {
        position: fixed;

        display: block;

        inset: 65px 0 0 0;

        background:
            rgba(0, 0, 0, 0.4);

        opacity: 0;

        visibility: hidden;

        transition: 0.25s;

        z-index: 850;
    }


    .sidebar-overlay.active {
        opacity: 1;

        visibility: visible;
    }


    .main-content {
        margin-left: 0;

        padding:
            100px
            15px
            35px;
    }


    .welcome-card {
        padding: 22px;
    }


    .welcome-content {
        align-items: flex-start;
    }


    .welcome-icon {
        font-size: 34px;
    }


    .welcome-card h1 {
        font-size: 22px;
    }


    .welcome-card p {
        font-size: 14px;
    }


    .feature-grid {
        grid-template-columns: 1fr;
    }


    .quick-grid {
        grid-template-columns: 1fr;
    }


    .game-grid {
        grid-template-columns: 1fr;
    }


    .progress-grid {
        grid-template-columns: 1fr 1fr;
    }


    .page-header {
        padding: 22px;
    }


    .page-header-icon {
        font-size: 35px;
    }


    .page-header h1 {
        font-size: 23px;
    }


    .objective-card {
        flex-direction: column;
    }

}


/* =========================================================
   SMALL PHONES
========================================================= */

@media (max-width: 480px) {

    .main-content {
        padding-left: 10px;

        padding-right: 10px;
    }


    .learning-card,
    .content-card,
    .quick-section {
        padding: 20px;
    }


    .progress-grid {
        grid-template-columns: 1fr;
    }


    .setting-row {
        align-items: flex-start;
    }

}

/* ==========================================================
   GLAME STUDENT UI THEME — consistent cream / purple / gold
   Shared across student-facing pages. Layout and functionality
   are intentionally preserved; this layer unifies appearance.
   ========================================================== */
:root {
  --glame-cream: #fff8e6;
  --glame-navy: #172b5b;
  --glame-purple: #6848ed;
  --glame-gold: #ffca3a;
  --glame-blue: #36a8f5;
  --glame-teal: #2fc0a2;
  --glame-coral: #ff686d;
  --glame-lilac: #c9b4ff;
  --glame-white: #ffffff;
  --glame-muted: #66708a;
  --glame-outline: 2px solid var(--glame-navy);
  --glame-shadow: 0 5px 0 var(--glame-navy);
}

/* Shared page foundation */
body {
  font-family: 'Nunito', 'Poppins', 'Trebuchet MS', Arial, sans-serif !important;
  color: var(--glame-navy) !important;
}
.top-header, .investigate-header, .topbar {
  color: var(--glame-navy) !important;
}
.brand-name, .brand-title, .brand-text, .brand-title *, .header-title,
.page-title, .index-page-header h1, .measure-header h1,
.investigate-brand-name, .top-title {
  color: var(--glame-navy) !important;
  font-weight: 900 !important;
  letter-spacing: -.025em;
}
.brand-subtitle, .brand-sub, .top-subtitle, .page-subtitle,
.index-page-header p, .header-subtitle {
  color: var(--glame-muted) !important;
}

/* Common cards, panels, tiles and learning activities */
.card, .progress-card, .activity-card, .games-card, .game-card,
.lesson-card, .investigation-card, .measure-card, .profile-summary,
.profile-grid > .card, .activity-tile, .progress-item,
.index-welcome, .intro-banner, .coin-box {
  border: var(--glame-outline) !important;
  border-radius: 24px !important;
  box-shadow: var(--glame-shadow) !important;
}
.card, .progress-card, .profile-grid > .card { background: var(--glame-white); }
button, .button, .primary-button, .btn, input[type="submit"],
.header-button, .header-btn, .menu-button {
  border-radius: 16px;
  font-family: inherit !important;
  font-weight: 800 !important;
}
.primary-button, .button.primary, .btn-primary, input[type="submit"] {
  background: var(--glame-gold) !important;
  color: var(--glame-navy) !important;
  border: 2px solid var(--glame-navy) !important;
  box-shadow: 0 4px 0 var(--glame-navy) !important;
}
.primary-button:hover, .button.primary:hover, .btn-primary:hover,
input[type="submit"]:hover { filter: brightness(1.03); transform: translateY(-1px); }
input:not([type="checkbox"]):not([type="radio"]), select, textarea {
  border: 2px solid #d5dbee;
  border-radius: 12px;
  color: var(--glame-navy);
  font-family: inherit;
}

/* Sidebar and navigation */
.index-sidebar, .sidebar, .investigate-sidebar {
  background: var(--glame-cream) !important;
  color: var(--glame-navy) !important;
  border-right: 2px solid var(--glame-navy) !important;
}
.sidebar-link, .nav-link, .sidebar-link-icon {
  color: var(--glame-navy) !important;
  font-weight: 750;
}
.sidebar-link.active, .nav-link.active {
  background: var(--glame-purple) !important;
  color: #fff !important;
  border: 2px solid var(--glame-navy) !important;
  border-radius: 14px !important;
}
.sidebar-link.active *, .nav-link.active * { color: #fff !important; }
.header-profile-avatar, .sidebar-avatar, .avatar, .teacher-avatar {
  border: 2px solid var(--glame-navy) !important;
  background: var(--glame-gold) !important;
  color: var(--glame-navy) !important;
  font-weight: 900 !important;
}

/* Dashboard welcome panel: screenshot's signature purple + yellow */
.index-welcome, .welcome-card, .intro-banner {
  background: var(--glame-purple) !important;
  color: #fff !important;
}
.index-welcome h1, .index-welcome h2, .index-welcome p,
.welcome-card h1, .welcome-card h2, .welcome-card p,
.intro-banner h1, .intro-banner h2, .intro-banner p,
.index-welcome strong, .welcome-card strong, .intro-banner strong {
  color: #fff !important;
}

/* Consistent typography scale across every student page */
body { font-size: 16px !important; line-height: 1.5 !important; }
p, li, label, input, select, textarea, button, .button, .btn { font-size: 1rem; }
h1, .page-title, .index-page-header h1, .measure-header h1 { font-size: clamp(1.65rem, 4vw, 2rem) !important; line-height: 1.18 !important; }
h2, .section-title, .card-title { font-size: clamp(1.25rem, 3vw, 1.5rem) !important; line-height: 1.25 !important; }
h3 { font-size: 1.125rem !important; line-height: 1.3 !important; }
small, .muted, .text-muted, .card-description, .activity-description { font-size: .875rem !important; line-height: 1.45 !important; }

/* Consistent headings and spacing rhythm */
h1, h2, h3, h4, .section-title, .card-title {
  color: var(--glame-navy);
  font-weight: 900 !important;
  letter-spacing: -.02em;
}
.section-title { margin-bottom: 12px; }
small, .muted, .text-muted, .card-description, .activity-description {
  color: var(--glame-muted);
}

/* Colorful learning tiles echoing the supplied dashboard reference */
.activity-card.measure, .stat-blue, .tile-blue { background: var(--glame-blue) !important; }
.activity-card.lessons, .stat-teal, .tile-teal { background: var(--glame-teal) !important; }
.activity-card.games, .stat-coral, .tile-coral { background: var(--glame-coral) !important; }
.activity-card.investigate, .stat-gold, .tile-gold { background: var(--glame-gold) !important; }
.activity-card, .lesson-card, .investigation-card, .measure-card { color: var(--glame-navy); }

/* Responsive guardrails: avoid horizontal page overflow on phones */
html, body { max-width: 100%; overflow-x: hidden; }
img, video, canvas, svg { max-width: 100%; }
@media (max-width: 700px) {
  .index-content-container, .investigate-container, .profile-container,
  .progress-container, .content { width: 100% !important; max-width: 100% !important; }
  .index-content-container, .investigate-container, .profile-container,
  .progress-container { padding-left: 16px !important; padding-right: 16px !important; }
  .activity-card, .lesson-card, .investigation-card, .measure-card,
  .card, .progress-card { max-width: 100%; }
  table { width: 100%; }
}


/* ===== INLINED FROM assets/css/student-theme.css ===== */
/* GLAME shared student visual theme — based on the supplied dashboard reference */
:root{--gl-cream:#fff8e7;--gl-purple:#6846f4;--gl-yellow:#ffca35;--gl-navy:#172b5c;--gl-blue:#36a8f5;--gl-teal:#2dc1a2;--gl-coral:#ff686d;--gl-lilac:#c9b4ff;--gl-white:#fff;--gl-muted:#65708a;--gl-border:3px solid var(--gl-navy);--gl-shadow:0 5px 0 var(--gl-navy);--gl-radius:24px}
html{background:var(--gl-cream)!important;scroll-behavior:smooth}
body{background:var(--gl-cream)!important;color:var(--gl-navy)!important;font-family:Nunito,'Trebuchet MS',Arial,sans-serif!important;font-size:15px;line-height:1.5}
body *{box-sizing:border-box}
h1,h2,h3,h4,h5,h6,.page-title,.section-title{color:var(--gl-navy)!important;font-weight:800!important;letter-spacing:-.02em}
.top-header,.topbar,.navbar,.main-header,.site-header{background:var(--gl-cream)!important;color:var(--gl-navy)!important;border-color:var(--gl-navy)!important;box-shadow:none!important}
main,.main-content,.page-content,.content,.dashboard-content,.container,.page-container{color:var(--gl-navy)}
.card,.stat-card,.overview-card,.lesson-card,.game-card,.activity-card,.progress-card,.profile-card,.content-card,.feature-card,.panel,.widget,.section-card,.investigation-card{border:var(--gl-border)!important;border-radius:var(--gl-radius)!important;background:var(--gl-white)!important;color:var(--gl-navy)!important;box-shadow:var(--gl-shadow)!important;overflow:hidden}
button,.btn,a.btn,input[type=submit],input[type=button],.primary-btn,.primary-button,.action-btn{border:2px solid var(--gl-navy)!important;border-radius:16px!important;font:inherit;font-weight:800!important;transition:transform .15s ease,filter .15s ease;box-shadow:0 3px 0 var(--gl-navy)}
button:hover,.btn:hover,a.btn:hover,input[type=submit]:hover,input[type=button]:hover,.primary-btn:hover,.primary-button:hover,.action-btn:hover{transform:translateY(-1px);filter:brightness(1.03)}
.btn-primary,.primary-btn,.primary-button,.button-primary,input[type=submit]{background:var(--gl-yellow)!important;color:var(--gl-navy)!important}
.btn-secondary,.secondary-btn,.button-secondary{background:#fff!important;color:var(--gl-navy)!important}
a{color:var(--gl-purple)}
input,select,textarea{border:2px solid #b8c2dd!important;border-radius:12px!important;color:var(--gl-navy)!important;background:#fff!important;font:inherit!important;max-width:100%}
input:focus,select:focus,textarea:focus{outline:3px solid #d7ccff!important;border-color:var(--gl-purple)!important}
table{width:100%;border-collapse:separate;border-spacing:0;border:2px solid var(--gl-navy);border-radius:16px;overflow:hidden;background:#fff;color:var(--gl-navy)}
th{background:#eee9ff!important;color:var(--gl-navy)!important;font-weight:800!important}td,th{padding:12px;border-bottom:1px solid #e4e8f2;text-align:left}tr:last-child td{border-bottom:0}
.badge,.pill,.status-badge{border-radius:999px!important;font-weight:800!important}
.sidebar,.side-nav,.sidebar-nav{background:var(--gl-cream)!important;border-color:var(--gl-navy)!important;color:var(--gl-navy)!important}
.sidebar a,.side-nav a,.sidebar-nav a{color:var(--gl-navy)!important;border-radius:12px}
.sidebar a.active,.side-nav a.active,.sidebar-nav a.active{background:var(--gl-yellow)!important;color:var(--gl-navy)!important}
img{max-width:100%;height:auto}
@media(max-width:700px){body{font-size:14px!important}.container,.page-container,.main-content,.page-content{width:100%!important;max-width:100%!important;padding-left:14px!important;padding-right:14px!important}.card,.stat-card,.overview-card,.lesson-card,.game-card,.activity-card,.progress-card,.profile-card,.content-card,.feature-card,.panel,.widget,.section-card,.investigation-card{border-radius:20px!important}.table-responsive{overflow-x:auto}table{font-size:13px}td,th{padding:9px 8px}}

</style>

<style id="glame-consistent-navigation-theme">
/* Shared GLAME navigation theme — applied consistently across student pages */
:root {
  --glame-cream: #fffaf0;
  --glame-purple: #59408f;
  --glame-purple-dark: #39275f;
  --glame-lilac: #eee7fb;
  --glame-yellow: #ffd66b;
  --glame-ink: #29233b;
  --glame-border: #e4dcef;
}
/* Main top bar */
.top-header, header.top-header, .topbar, .top-bar, .main-topbar, .dashboard-header {
  background: var(--glame-purple) !important;
  color: #fff !important;
  border-bottom: 3px solid var(--glame-yellow) !important;
  box-shadow: 0 4px 14px rgba(57,39,95,.14) !important;
}
.top-header *, header.top-header *, .topbar *, .top-bar *, .main-topbar *, .dashboard-header * {
  color: inherit;
}
.top-header a, .topbar a, .top-bar a, .main-topbar a, .dashboard-header a { color:#fff !important; }
.top-header button, .topbar button, .top-bar button, .main-topbar button, .dashboard-header button {
  border-radius: 10px;
}
/* Mobile menu button: same strong color on every page */
.index-menu-button, .menu-button, .mobile-menu-button, button[aria-label*="menu" i] {
  background: var(--glame-yellow) !important;
  color: var(--glame-purple-dark) !important;
  border: 2px solid rgba(255,255,255,.7) !important;
  box-shadow: 0 3px 10px rgba(35,23,58,.18) !important;
  font-weight: 800 !important;
}
.index-menu-button:hover, .menu-button:hover, .mobile-menu-button:hover,
.index-menu-button:focus-visible, .menu-button:focus-visible, .mobile-menu-button:focus-visible {
  background: #ffe49a !important;
  color: var(--glame-purple-dark) !important;
  transform: translateY(-1px);
  outline: 2px solid #fff !important;
  outline-offset: 2px;
}
/* Sidebar and its active/current link */
.index-sidebar, .sidebar, .student-sidebar, .mobile-sidebar {
  background: var(--glame-cream) !important;
  border-right: 1px solid var(--glame-border) !important;
  box-shadow: 5px 0 22px rgba(57,39,95,.13) !important;
}
.index-sidebar .sidebar-title, .sidebar .sidebar-title, .student-sidebar .sidebar-title {
  color: var(--glame-purple) !important;
}
.index-sidebar .sidebar-link, .sidebar .sidebar-link, .student-sidebar .sidebar-link,
.mobile-sidebar a {
  color: var(--glame-ink) !important;
  border-radius: 11px !important;
  transition: background .18s ease, color .18s ease, transform .18s ease;
}
.index-sidebar .sidebar-link:hover, .sidebar .sidebar-link:hover, .student-sidebar .sidebar-link:hover,
.mobile-sidebar a:hover {
  background: var(--glame-lilac) !important;
  color: var(--glame-purple-dark) !important;
}
.index-sidebar .sidebar-link.active, .sidebar .sidebar-link.active,
.student-sidebar .sidebar-link.active, .mobile-sidebar a.active {
  background: var(--glame-purple) !important;
  color: #fff !important;
  box-shadow: 0 3px 8px rgba(57,39,95,.16);
}
.index-sidebar .sidebar-link.active *, .sidebar .sidebar-link.active *,
.student-sidebar .sidebar-link.active * { color: inherit !important; }
/* Responsive safety: keep the menu usable and avoid horizontal overflow */
@media (max-width: 768px) {
  .index-menu-button, .menu-button, .mobile-menu-button {
    width: 44px !important; height: 44px !important;
    left: 10px !important; top: 10px !important;
    border-radius: 12px !important; z-index: 1201 !important;
  }
  .index-sidebar, .sidebar, .student-sidebar, .mobile-sidebar {
    max-width: min(84vw, 300px) !important;
    box-sizing: border-box !important;
  }
  .top-header, header.top-header, .topbar, .top-bar, .main-topbar, .dashboard-header {
    min-height: 62px;
  }
}
</style>

<style id="glame-student-polish">

/* GLAME student UI refinement — page-local design layer */
:root {
  --glame-purple:#7650B8; --glame-purple-deep:#55358D; --glame-cream:#FFF8E9;
  --glame-white:#FFFFFF; --glame-yellow:#FFD65A; --glame-teal:#65C9C0;
  --glame-coral:#FF8C78; --glame-ink:#24304A; --glame-muted:#74788A;
  --glame-border:#E8E1F0; --glame-shadow:0 12px 32px rgba(65,43,104,.09);
  --glame-radius:20px;
}
html { scroll-behavior:smooth; }
body { color:var(--glame-ink); background:var(--glame-cream); font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif; }
button, input, select, textarea { font:inherit; }
button, a, input, select, textarea { -webkit-tap-highlight-color:transparent; }
a { transition:color .18s ease, background-color .18s ease, transform .18s ease; }
:where(button,[type=button],[type=submit],.btn,.primary-button,.secondary-button,.activity-button,.game-button,.challenge-button,.start-button,.next-button,.check-button,.investigation-button) {
  transition:transform .18s ease,box-shadow .18s ease,background-color .18s ease,border-color .18s ease;
}
:where(button,[type=button],[type=submit],.btn,.primary-button,.secondary-button,.activity-button,.game-button,.challenge-button,.start-button,.next-button,.check-button,.investigation-button):focus-visible,
a:focus-visible,input:focus-visible,select:focus-visible,textarea:focus-visible {
  outline:3px solid rgba(255,214,90,.95); outline-offset:3px;
}
:where(input:not([type=checkbox]):not([type=radio]),select,textarea) {
  max-width:100%; border-color:var(--glame-border); border-radius:12px;
}
:where(input:not([type=checkbox]):not([type=radio]),select,textarea):focus {
  border-color:var(--glame-purple); box-shadow:0 0 0 3px rgba(118,80,184,.13); outline:none;
}
:where(.index-sidebar,.sidebar,.investigate-sidebar) {
  background:linear-gradient(180deg,#55358D 0%,#6744A2 58%,#7650B8 100%);
  box-shadow:8px 0 28px rgba(57,36,91,.10);
}
:where(.top-header,.topbar,.investigate-header) {
  background:linear-gradient(110deg,#7650B8 0%,#6843A0 100%);
  color:#fff; box-shadow:0 8px 24px rgba(85,53,141,.12);
}
:where(.index-sidebar,.sidebar,.investigate-sidebar) :where(.sidebar-link,.nav-link) {
  border-radius:12px; transition:background .18s ease,transform .18s ease;
}
:where(.index-sidebar,.sidebar,.investigate-sidebar) :where(.sidebar-link,.nav-link):hover {
  background:rgba(255,255,255,.13); transform:translateX(2px);
}
:where(.index-sidebar,.sidebar,.investigate-sidebar) :where(.sidebar-link.active,.nav-link.active) {
  background:var(--glame-yellow); color:var(--glame-purple-deep); font-weight:750;
  box-shadow:0 5px 14px rgba(35,20,65,.12);
}
:where(.index-sidebar,.sidebar,.investigate-sidebar) :where(.sidebar-link.active,.nav-link.active) .sidebar-link-icon,
:where(.index-sidebar,.sidebar,.investigate-sidebar) :where(.sidebar-link.active,.nav-link.active) .nav-icon { color:var(--glame-purple-deep); }
:where(.index-menu-button,.menu-button,.investigate-menu-button) {
  background:var(--glame-yellow)!important; color:var(--glame-purple-deep)!important;
  border:0!important; border-radius:12px!important; box-shadow:0 5px 14px rgba(35,20,65,.14);
  min-width:42px; min-height:42px;
}
:where(.index-menu-button,.menu-button,.investigate-menu-button):hover { transform:translateY(-1px); }
:where(.index-page-header,.games-header,.measure-header,.investigate-intro,.page-title) { margin-bottom:24px; }
:where(.index-page-header h1,.games-header h1,.measure-header h1,.investigate-intro h1,.page-title h1) { color:var(--glame-ink); letter-spacing:-.035em; line-height:1.15; }
:where(.index-card,.index-feature-card,.index-quick-card,.activity-card,.game-card,.measurement-card,.challenge-card,.investigation-card,.progress-card,.achievement-card,.card,.detail-card,.completion-card,.guide-panel,.intro-banner) {
  border:1px solid var(--glame-border); border-radius:var(--glame-radius); box-shadow:var(--glame-shadow);
  transition:transform .2s ease,box-shadow .2s ease,border-color .2s ease;
}
:where(.index-feature-card,.index-quick-card,.activity-card,.game-card,.measurement-card,.challenge-card,.investigation-card,.achievement-card,.card):hover {
  border-color:#D4C4EA; box-shadow:0 16px 34px rgba(65,43,104,.12);
}
:where(.activity-button,.game-button,.challenge-button,.start-button,.next-button,.check-button,.investigation-button,.primary-button,.btn.primary,.index-feature-button) {
  border-radius:12px; font-weight:750; min-height:44px;
}
:where(.activity-button,.game-button,.challenge-button,.start-button,.next-button,.check-button,.investigation-button,.primary-button,.btn.primary,.index-feature-button):hover {
  transform:translateY(-1px); box-shadow:0 8px 18px rgba(85,53,141,.18);
}
:where(.activity-icon,.game-card-icon,.measurement-card-icon,.investigation-card-icon,.index-feature-icon,.index-quick-icon) { border-radius:16px; }
:where(.flash,.message,.activity-feedback,.feedback-box,.result-message,.reset-message,.reset-success,.reset-error) { border-radius:14px; }
img { max-width:100%; }
@media (prefers-reduced-motion:reduce) {
  *,*::before,*::after { scroll-behavior:auto!important; animation-duration:.01ms!important; animation-iteration-count:1!important; transition-duration:.01ms!important; }
}
@media (max-width:760px) {
  :where(.index-content-container,.main,.investigate-container,.profile-container,.progress-container) { width:100%; max-width:100%; }
  :where(.index-page-header,.games-header,.measure-header,.investigate-intro,.page-title) { margin-bottom:18px; }
  :where(.index-feature-grid,.index-quick-grid,.activities-grid,.measurement-grid,.investigation-grid,.badge-grid,.profile-grid,.form-grid) { grid-template-columns:minmax(0,1fr)!important; }
  :where(.activity-card,.game-card,.measurement-card,.challenge-card,.investigation-card,.progress-card,.achievement-card,.card) { min-width:0; }
  :where(.top-header,.topbar,.investigate-header) { max-width:100%; }
}
@media (max-width:380px) {
  :where(.index-content-container,.index-main-content,.main,.investigate-page,.profile-container) { padding-left:12px!important; padding-right:12px!important; }
  :where(.activity-button,.game-button,.challenge-button,.start-button,.next-button,.check-button,.investigation-button,.primary-button,.secondary-button) { max-width:100%; white-space:normal; }
}


/* Games: keep game play areas prominent while improving card and HUD clarity */
.games-page { min-width:0; max-width:1280px; margin-inline:auto; }
.games-header { border-radius:22px; }
.game-selection { gap:18px; }
.game-card { background:#fff; padding:22px; overflow:hidden; }
.game-card:hover { transform:translateY(-3px); }
.game-card-meta { display:flex; flex-wrap:wrap; gap:8px; }
.game-tag,.badge-tag,.badge-pill { border-radius:999px; }
.game-area { border:1px solid var(--glame-border); border-radius:22px; box-shadow:var(--glame-shadow); }
.game-hud { gap:12px; }
.hud-box,.score-display,.question-box,.special-box { border-radius:16px; }
.question-box { background:#FAF7FF; border:1px solid var(--glame-border); }
.game-controls { display:flex; flex-wrap:wrap; gap:10px; }
.game-result,.badge-result,.unit-match-result { border-radius:22px; }
.leaderboard { overflow:hidden; border:1px solid var(--glame-border); border-radius:16px; }
.leader-row,.unit-match-leaderboard-row { padding:12px 15px; }
.unit-match-wrap { max-width:100%; }
.unit-match-grid,.unit-match-growth-grid { gap:10px; }
.unit-match-card-inner { border-radius:16px; }
@media(max-width:760px) { .game-hud { grid-template-columns:repeat(2,minmax(0,1fr)); } .unit-match-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }

</style>

<style id="glame-reference-redesign">
:root{
 --glame-purple:#7650B8;--glame-purple-dark:#55358D;--glame-cream:#FFF8E9;
 --glame-white:#FFFFFF;--glame-yellow:#FFD65A;--glame-teal:#65C9C0;
 --glame-coral:#FF8C78;--glame-navy:#24304A;--glame-muted:#74788A;
 --glame-line:#24304A;--glame-soft-line:#E8E1F0;
 --glame-card-shadow:0 5px 0 #24304A;--glame-radius:22px;
}
html{background:var(--glame-cream);scroll-behavior:smooth}
body{
 background:var(--glame-cream)!important;color:var(--glame-navy)!important;
 font-family:Inter,"Nunito",ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif!important;
}
body::before{background:transparent!important;opacity:0!important;content:none!important}
main,.main-content,.content,.page-content,.dashboard-content,.student-content,.container,.page-container{
 color:var(--glame-navy);
}
h1,h2,h3,h4,h5,h6{color:var(--glame-navy);letter-spacing:-.025em;line-height:1.2}
h1{font-weight:850}
p,.muted,.text-muted,.subtitle,.description{color:var(--glame-muted)}
/* White surfaces with the reference's confident navy outline and small offset shadow. */
.card,.panel,.content-card,.stat-card,.activity-card,.lesson-card,.game-card,.investigation-card,
.progress-card,.profile-card,.quick-action-card,.dashboard-card,.section-card,.result-card,
.question-card,.info-card,.achievement-card,.metric-card,.tool-card,.measure-card{
 background:var(--glame-white);
 border:2px solid var(--glame-navy);
 border-radius:var(--glame-radius);
 box-shadow:var(--glame-card-shadow);
 color:var(--glame-navy);
}
button,.btn,[type=button],[type=submit],.button,.primary-button,.secondary-button,
.start-button,.play-button,.action-button,.check-button,.next-button{
 min-height:42px;border-radius:15px;font-weight:800;
 transition:transform .16s ease,box-shadow .16s ease,filter .16s ease;
}
button:hover,.btn:hover,[type=button]:hover,[type=submit]:hover,.button:hover{
 transform:translateY(-1px);filter:brightness(1.02)
}
button:active,.btn:active,[type=button]:active,[type=submit]:active{transform:translateY(1px)}
:focus-visible{outline:3px solid var(--glame-yellow)!important;outline-offset:3px}
input:not([type=checkbox]):not([type=radio]),select,textarea{
 max-width:100%;background:#fff;border:2px solid var(--glame-navy)!important;
 border-radius:12px!important;color:var(--glame-navy);padding:10px 12px;
}
label{font-weight:750;color:var(--glame-navy)}
table{width:100%;border-collapse:separate;border-spacing:0;border-radius:14px;overflow:hidden}
th{background:#F0E9FB;color:var(--glame-navy);font-weight:800}
td,th{padding:12px;border-bottom:1px solid var(--glame-soft-line)}
tr:last-child td{border-bottom:0}
.badge,.status-badge,.pill,.tag{border-radius:999px;font-weight:800}
img{max-width:100%;height:auto}
svg,canvas{max-width:100%}
a{color:var(--glame-purple-dark)}
/* GLAME navigation: cream shell, purple identity, yellow menu control. */
.top-header,header.top-header,.topbar,.top-bar,.main-topbar,.dashboard-header,.investigate-header{
 background:var(--glame-cream)!important;color:var(--glame-navy)!important;
 border-bottom:2px solid var(--glame-navy)!important;box-shadow:none!important;
}
.top-header a,.topbar a,.top-bar a,.main-topbar a,.dashboard-header a{color:var(--glame-navy)!important}
.index-sidebar,.sidebar,.student-sidebar,.mobile-sidebar,.investigate-sidebar{
 background:var(--glame-cream)!important;color:var(--glame-navy)!important;
 border-right:2px solid var(--glame-navy)!important;box-shadow:none!important
}
.index-sidebar a,.sidebar a,.student-sidebar a,.mobile-sidebar a,.investigate-sidebar a{
 color:var(--glame-navy)!important;border-radius:12px!important
}
.index-sidebar a:hover,.sidebar a:hover,.student-sidebar a:hover,.mobile-sidebar a:hover,
.investigate-sidebar a:hover{background:#EEE6FA!important;color:var(--glame-purple-dark)!important}
.index-sidebar a.active,.sidebar a.active,.student-sidebar a.active,.mobile-sidebar a.active,
.investigate-sidebar a.active,[aria-current=page]{
 background:var(--glame-purple)!important;color:#fff!important
}
.index-menu-button,.menu-button,.mobile-menu-button,button[aria-label*="menu" i]{
 background:var(--glame-yellow)!important;color:var(--glame-purple-dark)!important;
 border:2px solid var(--glame-navy)!important;border-radius:15px!important;
 box-shadow:0 3px 0 var(--glame-navy)!important
}
/* Avoid accidental pink page-wide backgrounds from legacy rules. */
body,.app,.app-container,.page-wrapper,.main-wrapper,.content-wrapper,.dashboard-wrapper{
 background-color:var(--glame-cream)!important
}
.alert,.notice,.feedback,.message{border-radius:14px}
@media(max-width:700px){
 body{overflow-x:hidden}
 main,.main-content,.content,.page-content,.dashboard-content,.student-content,.container,.page-container{
  min-width:0;max-width:100%;box-sizing:border-box
 }
 .card,.panel,.content-card,.stat-card,.activity-card,.lesson-card,.game-card,.investigation-card,
 .progress-card,.profile-card,.quick-action-card,.dashboard-card,.section-card,.result-card,
 .question-card,.info-card,.achievement-card,.metric-card,.tool-card,.measure-card{
  border-radius:18px;box-shadow:0 4px 0 var(--glame-navy);min-width:0
 }
 table{display:block;max-width:100%;overflow-x:auto}
 button,.btn,[type=button],[type=submit],.button{max-width:100%;white-space:normal}
}
@media(prefers-reduced-motion:reduce){
 *,*::before,*::after{scroll-behavior:auto!important;transition:none!important;animation:none!important}
}
</style>


<style id="games-index-theme-match">
/* Visual-only refinements to match index.php. Existing PHP, markup, game logic,
   database queries, scores, and navigation are intentionally preserved. */
:root {
  --glame-cream:#FFF8E7; --glame-navy:#202C5A; --glame-purple:#6848EE;
  --glame-yellow:#FFC936; --glame-blue:#39A9F5; --glame-teal:#2DBFA3;
  --glame-coral:#FF686D; --glame-lilac:#C5B5F5; --glame-white:#FFFFFF;
}
html, body { background:var(--glame-cream) !important; color:var(--glame-navy) !important; }
.top-header { background:var(--glame-cream) !important; color:var(--glame-navy) !important;
  border-bottom:2px solid var(--glame-navy) !important; box-shadow:none !important; }
.top-header *, .top-header .brand-name, .top-header .brand-subtitle { color:var(--glame-navy) !important; }
.top-header .header-button { border:2px solid var(--glame-navy) !important; border-radius:12px !important;
  background:var(--glame-yellow) !important; color:var(--glame-navy) !important; }
.index-menu-button { background:var(--glame-yellow) !important; color:var(--glame-navy) !important;
  border:2px solid var(--glame-navy) !important; box-shadow:3px 3px 0 var(--glame-navy) !important; }
.index-sidebar { background:#fffdf7 !important; border-right:2px solid var(--glame-navy) !important; box-shadow:5px 0 0 rgba(32,44,90,.12) !important; }
.index-sidebar .sidebar-link { color:var(--glame-navy) !important; border:2px solid transparent !important; }
.index-sidebar .sidebar-link:hover, .index-sidebar .sidebar-link.active { color:var(--glame-navy) !important;
  background:#FFF0B8 !important; border-color:var(--glame-navy) !important; }
.index-sidebar .sidebar-title { color:#626b88 !important; }
.index-sidebar .sidebar-avatar { background:#C5B5F5 !important; border:2px solid var(--glame-navy) !important; }
.index-main-content { background:transparent !important; }
.games-header h1 { color:var(--glame-navy) !important; font-weight:900 !important; letter-spacing:-.5px; }
.games-header p { color:#626b88 !important; }
.game-card, .week-item, .game-area, .leaderboard { background:#fffdf7 !important; color:var(--glame-navy) !important;
  border:2px solid var(--glame-navy) !important; border-radius:18px !important;
  box-shadow:4px 4px 0 var(--glame-navy) !important; }
.game-card h3, .leaderboard h3, .game-top h2 { color:var(--glame-navy) !important; }
.game-card p { color:#59627d !important; }
.game-tag, .question-counter { background:#FFF0B8 !important; color:var(--glame-navy) !important; border:1px solid var(--glame-navy) !important; }
.game-card-button, .game-button:not(.secondary), .unit-match-button:not(.secondary) {
  background:var(--glame-purple) !important; color:white !important; border:2px solid var(--glame-navy) !important;
  box-shadow:2px 2px 0 var(--glame-navy) !important; border-radius:12px !important; }
.game-button.secondary, .unit-match-button.secondary { background:#fff !important; color:var(--glame-navy) !important;
  border:2px solid var(--glame-navy) !important; }
.answer-button, .unit-match-quiz-answer { border:2px solid var(--glame-navy) !important; border-radius:13px !important; color:var(--glame-navy) !important; }
.answer-button:hover, .unit-match-quiz-answer:hover { background:#EAF6FF !important; border-color:var(--glame-purple) !important; }
.memory-card { background:var(--glame-blue) !important; border:2px solid var(--glame-navy) !important; }
.score-display, .unit-match-score { color:var(--glame-purple) !important; }
.unit-match-intro, .question-box, .special-box, .unit-match-quiz-question { background:#FFFDF7 !important;
  border:2px solid var(--glame-navy) !important; border-radius:16px !important; }
.unit-match-stat, .hud-box, .unit-match-growth, .unit-match-leaderboard { background:#F1ECFF !important;
  border:1px solid rgba(32,44,90,.35) !important; border-radius:13px !important; }
@media(max-width:650px) {
 .games-header { margin-top:28px !important; }
 .game-card, .game-area, .leaderboard { padding:16px !important; }
 .game-card-button, .game-button, .unit-match-button { min-height:44px; }
 .unit-match-grid { gap:6px !important; }
}
</style>

</head>


<body>


<!-- =========================================================
     HEADER
========================================================= -->

<header class="top-header">

    <div class="brand">

        <div class="brand-icon">
            📚
        </div>

        <div class="brand-text">

            <div class="brand-name">
                GLAME
            </div>

            <div class="brand-subtitle">
                Games. Lessons. Activity. Measure. Explore
            </div>

        </div>

    </div>


    <div class="header-actions">

        <button
            class="header-button"
            onclick="window.location.href='index.php?page=settings'"
            title="Settings"
            type="button"
        >
            ⚙️
        </button>


        <a
            href="profile.php"
            class="header-button"
            title="Profile"
            style="text-decoration:none;"
        >
            👤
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
    aria-label="Open menu"
    title="Open Menu"
    type="button"
>
    ☰
</button>


<!-- =========================================================
     SIDEBAR
========================================================= -->

<aside
    class="index-sidebar"
    id="indexSidebar"
>

    <div class="sidebar-title">
        STUDENT
    </div>


    <a
        href="index.php?page=home"
        class="sidebar-link"
    >
        <span class="sidebar-link-icon">
            🏠
        </span>

        <span>
            Home
        </span>
    </a>


    <a
        href="lessons.php"
        class="sidebar-link"
    >
        <span class="sidebar-link-icon">
            📚
        </span>

        <span>
            Lessons
        </span>
    </a>


    <a
        href="index.php?page=measure"
        class="sidebar-link"
    >
        <span class="sidebar-link-icon">
            📏
        </span>

        <span>
            Measure
        </span>
    </a>


    <a
        href="index.php?page=investigate"
        class="sidebar-link"
    >
        <span class="sidebar-link-icon">
            🔬
        </span>

        <span>
            Investigate
        </span>
    </a>


    <a
        href="games.php"
        class="sidebar-link active"
    >
        <span class="sidebar-link-icon">
            🎮
        </span>

        <span>
            Games
        </span>
    </a>


    <a
        href="index.php?page=activities"
        class="sidebar-link"
    >
        <span class="sidebar-link-icon">
            🎯
        </span>

        <span>
            Activities
        </span>
    </a>


    <a
        href="progress.php"
        class="sidebar-link"
    >
        <span class="sidebar-link-icon">
            📊
        </span>

        <span>
            Progress
        </span>
    </a>


    <div class="sidebar-title">
        MANAGE
    </div>


    <a
        href="index.php?page=teacher"
        class="sidebar-link"
    >
        <span class="sidebar-link-icon">
            👨‍🏫
        </span>

        <span>
            Teacher Features
        </span>
    </a>


    <a
        href="index.php?page=settings"
        class="sidebar-link"
    >
        <span class="sidebar-link-icon">
            ⚙️
        </span>

        <span>
            Settings
        </span>
    </a>


    <div class="sidebar-profile">

        <div class="sidebar-profile-user">

            <div class="sidebar-avatar">
                👤
            </div>

            <div class="sidebar-user-info">

                <strong>
                    <?php
                    echo htmlspecialchars($userName);
                    ?>
                </strong>

                <span>
                    <?php
                    echo htmlspecialchars($userRole);
                    ?>
                </span>

            </div>

        </div>


        <a
            href="logout.php"
            class="sidebar-logout"
            onclick="return confirm('Are you sure you want to logout?');"
        >
            🚪 Logout
        </a>

    </div>

</aside>


<!-- =========================================================
     SIDEBAR OVERLAY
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


            <?php if ($isTeacher): ?>
                <section class="game-schedule-panel" style="margin:18px 0;padding:18px;border:2px solid #e8e1f0;border-radius:18px;background:#fff;">
                    <h2 style="margin:0 0 8px;">Teacher Session Controls</h2>
                    <p style="margin:0 0 14px;">Open weekly sessions in order. Opening a later week requires the previous weeks to be open. Closing a week also locks every later week.</p>
                    <?php if (!empty($_SESSION["games_schedule_message"])): ?>
                        <p role="status" style="padding:10px;border-radius:10px;background:#fff8e9;"><?php echo htmlspecialchars($_SESSION["games_schedule_message"]); unset($_SESSION["games_schedule_message"]); ?></p>
                    <?php endif; ?>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;">
                    <?php for ($controlWeek = 1; $controlWeek <= 8; $controlWeek++): ?>
                        <form method="post" style="padding:12px;border:1px solid #e8e1f0;border-radius:12px;display:flex;align-items:center;justify-content:space-between;gap:10px;">
                            <input type="hidden" name="set_game_week" value="1">
                            <input type="hidden" name="week_number" value="<?php echo $controlWeek; ?>">
                            <input type="hidden" name="is_open" value="<?php echo !empty($weekSettings[$controlWeek]) ? 0 : 1; ?>">
                            <span><strong>Week <?php echo $controlWeek; ?></strong><br><small><?php echo !empty($weekSettings[$controlWeek]) ? 'Teacher-opened' : 'Locked'; ?></small></span>
                            <button type="submit" class="game-card-button" style="min-width:86px;"><?php echo !empty($weekSettings[$controlWeek]) ? 'Lock' : 'Open'; ?></button>
                        </form>
                    <?php endfor; ?>
                    </div>
                </section>
            <?php endif; ?>

            <!-- =================================================
                 WEEK TRACKER
            ================================================== -->

            <div class="week-tracker">

                <div class="week-item">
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


                <div class="week-item">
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


                <div class="week-item">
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


                <div class="week-item">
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


                <div class="week-item">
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


                <div class="week-item">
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


                <div class="week-item">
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


                <div class="week-item">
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
                            4×4 Memory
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


                <div
                    class="question-box"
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


<style>
.game-card.is-locked { opacity:.72; filter:grayscale(.18); }
.game-card.is-locked .game-card-button { background:#e5e7eb!important; color:#475569!important; cursor:not-allowed; box-shadow:none!important; }
.game-lock-note { display:block; margin-top:10px; color:#6b7280; font-size:.9rem; font-weight:700; }
</style>

<script>

/*
|--------------------------------------------------------------------------
| GAME DATA
|--------------------------------------------------------------------------
*/

const availableGameWeeks = <?php echo json_encode($availableWeeks, JSON_UNESCAPED_SLASHES); ?>;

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
        }
        const note = document.createElement("small");
        note.className = "game-lock-note";
        note.textContent = "Available when your teacher opens this week.";
        card.appendChild(note);
    }
});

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

    clearGameTimer();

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


    /*
    |--------------------------------------------------------------------------
    | END IF NO LIVES
    |--------------------------------------------------------------------------
    */

    if (lives <= 0) {

        setTimeout(
            function()
            {
                showResult();
            },
            700
        );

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

        setTimeout(
            function()
            {
                showResult();
            },
            700
        );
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

    if (
        timerValue > 0
    ) {

        document.getElementById(
            "hudTimer"
        ).textContent =
            timerValue + "s";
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

        setTimeout(
            function()
            {
                showResult();
            },
            700
        );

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

        setTimeout(
            function()
            {
                showResult();
            },
            700
        );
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
        !games[currentGame]
    ) {
        return;
    }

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


    fetch(
        "games.php",
        {
            method: "POST",
            body: formData
        }
    )

    .then(
        function(response)
        {
            return response.json();
        }
    )

    .then(
        function(data)
        {
            console.log(
                "Game save:",
                data
            );

            if (
                data.success &&
                data.badge_awarded
            ) {

                console.log(
                    "Badge unlocked:",
                    game.badge
                );
            }
        }
    )

    .catch(
        function(error)
        {
            console.error(
                "Game save error:",
                error
            );
        }
    );
}


/*
|--------------------------------------------------------------------------
| SHOW RESULT
|--------------------------------------------------------------------------
*/

function showResult()
{
    clearGameTimer();

    if (!currentGame) {
        return;
    }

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

function toggleIndexSidebar()
{
    const sidebar =
        document.getElementById(
            "indexSidebar"
        );

    const overlay =
        document.getElementById(
            "indexSidebarOverlay"
        );

    if (
        !sidebar ||
        !overlay
    ) {
        return;
    }

    sidebar.classList.toggle(
        "open"
    );

    overlay.classList.toggle(
        "show"
    );
}


function closeIndexSidebar()
{
    const sidebar =
        document.getElementById(
            "indexSidebar"
        );

    const overlay =
        document.getElementById(
            "indexSidebarOverlay"
        );

    if (
        !sidebar ||
        !overlay
    ) {
        return;
    }

    sidebar.classList.remove(
        "open"
    );

    overlay.classList.remove(
        "show"
    );
}


/*
|--------------------------------------------------------------------------
| CLOSE SIDEBAR WHEN LINK CLICKED
|--------------------------------------------------------------------------
*/

document
    .querySelectorAll(
        ".index-sidebar .sidebar-link"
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
            closeIndexSidebar();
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
    hearts: 3,
    score: 0,
    coins: 0,
    matchedPairs: 0,
    totalPairs: 8,
    cards: [],
    firstCard: null,
    secondCard: null,
    lockBoard: false,
    timer: 60,
    timerInterval: null,
    bonusIndex: 0,
    bonusScore: 0,
    bonusTimer: null,
    beforeScore: null,
    totalPossible: 350,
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
        ["100 centimeters", "1 meter"],
        ["1,000 meters", "1 kilometer"],
        ["1,000 grams", "1 kilogram"]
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

function unitMatchPairsForLevel(level) {
    if (level === 1) return 8;
    if (level === 2) return 10;
    return 12;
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

function startUnitMatchBlast() {
    clearGameTimer();

    if (unitMatchBlast.bonusTimer) {
        clearInterval(unitMatchBlast.bonusTimer);
        unitMatchBlast.bonusTimer = null;
    }

    unitMatchBlast.level = 1;
    unitMatchBlast.hearts = 3;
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
    const selectedPairs = unitMatchBlast.pairs.slice(0, pairCount);
    const deck = [];

    selectedPairs.forEach(function(pair, pairIndex) {
        deck.push({
            id: pairIndex,
            text: pair[0],
            pair: pairIndex,
            type: "quantity"
        });

        deck.push({
            id: pairIndex,
            text: pair[1],
            pair: pairIndex,
            type: "match"
        });
    });

    unitMatchBlast.cards = shuffleUnitMatch(deck);
    unitMatchBlast.matchedPairs = 0;
    unitMatchBlast.firstCard = null;
    unitMatchBlast.secondCard = null;
    unitMatchBlast.lockBoard = false;
    unitMatchBlast.timer = unitMatchBlast.level === 1 ? 60 : (unitMatchBlast.level === 2 ? 50 : 40);

    const gameArea = document.getElementById("gameArea");

    gameArea.innerHTML = `
        <div class="game-top">
            <h2>🔄 Unit Match Blast</h2>
            <div class="question-counter">Level ${unitMatchBlast.level} of 3</div>
        </div>

        <div class="unit-match-wrap">
            <div class="unit-match-intro">
                <h3>Match the quantity with its correct unit or measuring tool.</h3>
                <p>
                    Flip two face-down cards at a time. Match the quantity with its unit or
                    measuring tool. Wrong matches cost a heart. Start with the 4×4 warm-up,
                    then the later levels add more cards and less time.
                </p>
            </div>

            <div class="unit-match-stats">
                <div class="unit-match-stat">
                    <span class="unit-match-stat-label">Score</span>
                    <span class="unit-match-stat-value" id="umbScore">0</span>
                </div>
                <div class="unit-match-stat">
                    <span class="unit-match-stat-label">Hearts</span>
                    <span class="unit-match-stat-value unit-match-hearts" id="umbHearts">❤️❤️❤️</span>
                </div>
                <div class="unit-match-stat">
                    <span class="unit-match-stat-label">Level</span>
                    <span class="unit-match-stat-value" id="umbLevel">${unitMatchBlast.level}</span>
                </div>
                <div class="unit-match-stat">
                    <span class="unit-match-stat-label">Time</span>
                    <span class="unit-match-stat-value" id="umbTimer">${unitMatchBlast.timer}s</span>
                </div>
                <div class="unit-match-stat">
                    <span class="unit-match-stat-label">Coins</span>
                    <span class="unit-match-stat-value" id="umbCoins">🪙 0</span>
                </div>
            </div>

            <div class="unit-match-message" id="umbMessage">
                Level ${unitMatchBlast.level}: Find ${pairCount} pairs.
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
                <span class="unit-match-back">${unitMatchEscape(card.text)}</span>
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
    const hearts = document.getElementById("umbHearts");
    const level = document.getElementById("umbLevel");
    const timer = document.getElementById("umbTimer");
    const coins = document.getElementById("umbCoins");

    if (score) score.textContent = unitMatchBlast.score;
    if (hearts) hearts.textContent = "❤️".repeat(Math.max(0, unitMatchBlast.hearts)) + "🖤".repeat(Math.max(0, 3 - unitMatchBlast.hearts));
    if (level) level.textContent = unitMatchBlast.level;
    if (timer) timer.textContent = unitMatchBlast.timer + "s";
    if (coins) coins.textContent = "🪙 " + unitMatchBlast.coins;
}

function startUnitMatchTimer() {
    clearUnitMatchTimer();

    unitMatchBlast.timerInterval = setInterval(function() {
        unitMatchBlast.timer--;
        updateUnitMatchHUD();

        if (unitMatchBlast.timer <= 0) {
            clearUnitMatchTimer();
            unitMatchMessage("⏰ Time is up! You lost this level.");
            unitMatchBlast.hearts = 0;
            updateUnitMatchHUD();

            setTimeout(function() {
                finishUnitMatchBlast(false);
            }, 700);
        }
    }, 1000);
}

function clearUnitMatchTimer() {
    if (unitMatchBlast.timerInterval) {
        clearInterval(unitMatchBlast.timerInterval);
        unitMatchBlast.timerInterval = null;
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
    }

    if (secondButton) {
        secondButton.classList.add("matched");
        secondButton.disabled = true;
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

            setTimeout(function() {
                unitMatchBlast.level++;
                renderUnitMatchLevel();
            }, 900);
        } else {
            unitMatchMessage("🏆 All 3 levels complete! Bonus quiz next.");

            setTimeout(function() {
                showUnitMatchBonusQuiz();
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

    unitMatchBlast.score = Math.max(0, unitMatchBlast.score - 2);
    unitMatchBlast.hearts--;

    unitMatchMessage("❌ Wrong match. -2 points and one heart lost.");
    updateUnitMatchHUD();

    setTimeout(function() {
        if (firstButton) firstButton.classList.remove("revealed", "wrong");
        if (secondButton) secondButton.classList.remove("revealed", "wrong");

        unitMatchBlast.firstCard = null;
        unitMatchBlast.secondCard = null;
        unitMatchBlast.lockBoard = false;

        if (unitMatchBlast.hearts <= 0) {
            clearUnitMatchTimer();
            unitMatchMessage("💔 No hearts left. Game over.");

            setTimeout(function() {
                finishUnitMatchBlast(false);
            }, 700);
        }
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
                    You have <strong>10 seconds for each question</strong>.
                </p>
            </div>

            <div class="unit-match-quiz-header">
                <strong>Bonus Score: <span id="umbBonusScore">0</span></strong>
                <div class="unit-match-quiz-timer" id="umbQuizTimer">10s</div>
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

    let remaining = 10;
    const timer = document.getElementById("umbQuizTimer");
    if (timer) timer.textContent = "10s";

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

    setTimeout(function() {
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

    const before = Number(
        localStorage.getItem("measuremate_unit_match_before") || unitMatchBlast.score
    );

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
            <p>You earned <strong>🪙 ${unitMatchBlast.coins}</strong> coins and <strong>${points}</strong> progress points.</p>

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
                <button type="button" class="unit-match-button" onclick="startGame('unitMatchBlast')">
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
    formData.append("score", String(scoreValue));
    formData.append("total_score", String(unitMatchBlast.totalPossible));
    formData.append("percentage", String(percentage));
    formData.append("points", String(points));
    formData.append("coins", String(coins));

    fetch("games.php", {
        method: "POST",
        body: formData
    })
    .then(function(response) {
        return response.json();
    })
    .then(function(data) {
        if (data && data.success) {
            const badgeBox = document.querySelector(".unit-match-badge");
            if (badgeBox && data.badge_awarded) {
                badgeBox.innerHTML = "🏅 <strong>Unit Explorer</strong><br>Badge unlocked successfully! Check your Progress page to see it.";
            }
        }

        if (typeof callback === "function") callback();
    })
    .catch(function() {
        const leaderboard = document.getElementById("umbLeaderboardRows");
        if (leaderboard) {
            leaderboard.innerHTML = "Score saved locally, but the leaderboard could not be loaded.";
        }
    });
}

function loadUnitMatchLeaderboard() {
    const box = document.getElementById("umbLeaderboardRows");
    if (!box) return;

    const formData = new FormData();
    formData.append("get_unit_match_leaderboard", "1");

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

window.startGame = function(gameName) {
    if (gameName === "unitMatchBlast") {
        startUnitMatchBlast();
        return;
    }

    measureMateOriginalStartGame(gameName);
};

/* Make the custom Week 1 game cleanly exit through the existing button. */
const measureMateOriginalBackToGames = window.backToGames;

window.backToGames = function() {
    clearUnitMatchTimer();
    clearUnitMatchQuizTimer();

    unitMatchBlast.finished = true;

    if (measureMateOriginalBackToGames) {
        measureMateOriginalBackToGames();
    }
};


</script>


<script>
/* ===== INLINED FROM assets/js/app.js ===== */

</script>


</body>

</html>