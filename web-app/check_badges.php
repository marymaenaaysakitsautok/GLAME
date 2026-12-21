<?php

/*
|--------------------------------------------------------------------------
| MeasureMate - Automatic Badge Checker
|--------------------------------------------------------------------------
| This file checks the logged-in student's progress and automatically
| unlocks badges in the student_badges table.
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/config.php';


/*
|--------------------------------------------------------------------------
| FUNCTION: CHECK AND UNLOCK BADGES
|--------------------------------------------------------------------------
*/

function checkAndUnlockBadges(mysqli $conn, int $userId): array
{
    $unlockedBadges = [];


    /*
    |--------------------------------------------------------------------------
    | SAFETY CHECK
    |--------------------------------------------------------------------------
    */

    if ($userId <= 0) {
        return $unlockedBadges;
    }


    /*
    |--------------------------------------------------------------------------
    | GET STUDENT PROGRESS
    |--------------------------------------------------------------------------
    */

    $progress = [
        "standard_units_progress"    => 0,
        "measuring_tools_progress"   => 0,
        "accurate_measurement_progress" => 0,
        "data_organization_progress" => 0,

        "games_completed"             => 0,

        "investigation_completed"     => 0,
        "investigations_completed"    => 0,

        "overall_progress"            => 0
    ];


    $stmt = $conn->prepare("
        SELECT
            standard_units_progress,
            measuring_tools_progress,
            accurate_measurement_progress,
            data_organization_progress,
            games_completed,
            investigation_completed,
            investigations_completed,
            overall_progress
        FROM student_progress
        WHERE user_id = ?
        LIMIT 1
    ");

    $stmt->bind_param(
        "i",
        $userId
    );

    $stmt->execute();

    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {

        foreach ($row as $key => $value) {

            if (array_key_exists($key, $progress)) {
                $progress[$key] = $value;
            }

        }

    }

    $stmt->close();


    /*
    |--------------------------------------------------------------------------
    | COUNT COMPLETED LESSONS
    |--------------------------------------------------------------------------
    */

    $completedLessons = 0;

    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM lesson_progress
        WHERE user_id = ?
        AND completed = 1
    ");

    $stmt->bind_param(
        "i",
        $userId
    );

    $stmt->execute();

    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $completedLessons = (int) $row["total"];
    }

    $stmt->close();


    /*
    |--------------------------------------------------------------------------
    | COUNT COMPLETED ACTIVITIES
    |--------------------------------------------------------------------------
    */

    $completedActivities = 0;

    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM activity_progress
        WHERE user_id = ?
        AND percentage >= 100
    ");

    $stmt->bind_param(
        "i",
        $userId
    );

    $stmt->execute();

    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $completedActivities = (int) $row["total"];
    }

    $stmt->close();


    /*
    |--------------------------------------------------------------------------
    | CHECK MEASUREMENT ACTIVITY
    |--------------------------------------------------------------------------
    */

    $measurementActivityCompleted = false;

    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM activity_progress
        WHERE user_id = ?
        AND percentage >= 100
        AND (
            LOWER(activity_type) LIKE '%measurement%'
            OR LOWER(activity_name) LIKE '%measurement%'
        )
    ");

    $stmt->bind_param(
        "i",
        $userId
    );

    $stmt->execute();

    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {

        if ((int) $row["total"] > 0) {
            $measurementActivityCompleted = true;
        }

    }

    $stmt->close();


    /*
    |--------------------------------------------------------------------------
    | CHECK DATA ORGANIZATION ACTIVITY
    |--------------------------------------------------------------------------
    */

    $dataOrganizationCompleted = false;

    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM activity_progress
        WHERE user_id = ?
        AND percentage >= 100
        AND (
            LOWER(activity_type) LIKE '%data%'
            OR LOWER(activity_name) LIKE '%data%'
            OR LOWER(activity_name) LIKE '%organization%'
        )
    ");

    $stmt->bind_param(
        "i",
        $userId
    );

    $stmt->execute();

    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {

        if ((int) $row["total"] > 0) {
            $dataOrganizationCompleted = true;
        }

    }

    $stmt->close();


    /*
    |--------------------------------------------------------------------------
    | CHECK INVESTIGATION
    |--------------------------------------------------------------------------
    */

    $investigationCompleted = false;

    $investigationCount = max(
        (int) $progress["investigation_completed"],
        (int) $progress["investigations_completed"]
    );


    if ($investigationCount >= 1) {
        $investigationCompleted = true;
    }


    /*
    |--------------------------------------------------------------------------
    | ALSO CHECK ACTIVITY_PROGRESS FOR INVESTIGATION
    |--------------------------------------------------------------------------
    */

    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM activity_progress
        WHERE user_id = ?
        AND percentage >= 100
        AND (
            LOWER(activity_type) LIKE '%investigation%'
            OR LOWER(activity_name) LIKE '%investigation%'
        )
    ");

    $stmt->bind_param(
        "i",
        $userId
    );

    $stmt->execute();

    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {

        if ((int) $row["total"] > 0) {
            $investigationCompleted = true;
        }

    }

    $stmt->close();


    /*
    |--------------------------------------------------------------------------
    | MEASUREMENT LEARNING STARTED
    |--------------------------------------------------------------------------
    */

    $measurementStarted = false;


    if (
        (float) $progress["measuring_tools_progress"] > 0 ||
        (float) $progress["accurate_measurement_progress"] > 0 ||
        (float) $progress["overall_progress"] > 0 ||
        $measurementActivityCompleted
    ) {
        $measurementStarted = true;
    }


    /*
    |--------------------------------------------------------------------------
    | BUILD ACTUAL BADGE VALUES
    |--------------------------------------------------------------------------
    |
    | These values are compared with the requirement_value column
    | in the badges table.
    |
    */

    $badgeValues = [

        "measurement_start" => $measurementStarted ? 1 : 0,

        "standard_units" => (
            (float) $progress["standard_units_progress"] > 0
        ) ? 1 : 0,

        "data_organization" => (
            $dataOrganizationCompleted ||
            (float) $progress["data_organization_progress"] > 0
        ) ? 1 : 0,

        "investigation" => $investigationCompleted ? 1 : 0,

        "measurement_activity" => (
            $measurementActivityCompleted
        ) ? 1 : 0,

        "games_completed" => max(
            0,
            (int) $progress["games_completed"]
        ),

        "lesson_completed" => $completedLessons
    ];


    /*
    |--------------------------------------------------------------------------
    | GET ALL BADGES
    |--------------------------------------------------------------------------
    */

    $stmt = $conn->prepare("
        SELECT
            id,
            badge_name,
            requirement_type,
            requirement_value
        FROM badges
        ORDER BY id ASC
    ");

    $stmt->execute();

    $result = $stmt->get_result();


    /*
    |--------------------------------------------------------------------------
    | CHECK EACH BADGE
    |--------------------------------------------------------------------------
    */

    while ($badge = $result->fetch_assoc()) {

        $badgeId = (int) $badge["id"];

        $badgeName = $badge["badge_name"];

        $requirementType = $badge["requirement_type"];

        $requirementValue = (float) $badge["requirement_value"];


        /*
        |--------------------------------------------------------------------------
        | UNKNOWN REQUIREMENT
        |--------------------------------------------------------------------------
        */

        if (!array_key_exists($requirementType, $badgeValues)) {
            continue;
        }


        /*
        |--------------------------------------------------------------------------
        | CURRENT VALUE
        |--------------------------------------------------------------------------
        */

        $currentValue = (float) $badgeValues[$requirementType];


        /*
        |--------------------------------------------------------------------------
        | REQUIREMENT SATISFIED?
        |--------------------------------------------------------------------------
        */

        if ($currentValue < $requirementValue) {
            continue;
        }


        /*
        |--------------------------------------------------------------------------
        | CHECK IF ALREADY UNLOCKED
        |--------------------------------------------------------------------------
        */

        $checkStmt = $conn->prepare("
            SELECT id
            FROM student_badges
            WHERE user_id = ?
            AND badge_id = ?
            LIMIT 1
        ");

        $checkStmt->bind_param(
            "ii",
            $userId,
            $badgeId
        );

        $checkStmt->execute();

        $checkResult = $checkStmt->get_result();

        $alreadyUnlocked = $checkResult->num_rows > 0;

        $checkStmt->close();


        /*
        |--------------------------------------------------------------------------
        | ALREADY UNLOCKED
        |--------------------------------------------------------------------------
        */

        if ($alreadyUnlocked) {
            continue;
        }


        /*
        |--------------------------------------------------------------------------
        | UNLOCK BADGE
        |--------------------------------------------------------------------------
        */

        $insertStmt = $conn->prepare("
            INSERT INTO student_badges
            (
                user_id,
                badge_id,
                unlocked_at
            )
            VALUES
            (
                ?,
                ?,
                NOW()
            )
        ");

        $insertStmt->bind_param(
            "ii",
            $userId,
            $badgeId
        );

        $insertStmt->execute();

        $insertStmt->close();


        /*
        |--------------------------------------------------------------------------
        | SAVE NEWLY UNLOCKED BADGE
        |--------------------------------------------------------------------------
        */

        $unlockedBadges[] = [
            "id" => $badgeId,
            "name" => $badgeName
        ];
    }

    $stmt->close();


    return $unlockedBadges;
}