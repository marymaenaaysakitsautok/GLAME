<?php

// Resolve the MeasureMate app root from this student page's location.
$measuremateRoot = __DIR__;

require_once __DIR__ . '/check_login.php';
require_once __DIR__ . '/config.php';
require_once (is_file(__DIR__ . "/check_badges.php") ? __DIR__ . "/check_badges.php" : dirname(__DIR__) . "/check_badges.php");

// Log unexpected runtime failures and show a helpful page instead of a blank screen.
set_exception_handler(function (Throwable $error) {
    error_log('GLAME progress page fatal error: ' . $error->getMessage() . ' in ' . $error->getFile() . ':' . $error->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Progress temporarily unavailable - GLAME</title><style>body{margin:0;padding:32px 18px;background:#f5f3fb;color:#30205f;font:16px Arial,sans-serif}.box{max-width:620px;margin:8vh auto;padding:28px;background:#fff;border:1px solid #e9e4f2;border-radius:18px;box-shadow:0 8px 28px #30205f12}h1{margin-top:0}p{color:#655d75;line-height:1.6}a{display:inline-block;margin-top:10px;padding:12px 18px;border-radius:10px;background:#55358d;color:#fff;text-decoration:none}</style>
<style id="glame-progress-final-layout-fix">
/* FINAL PROGRESS PAGE LAYOUT — keep every learning section readable and separated. */
.glame-progress-page .index-main-content{
  padding-top:calc(var(--header-h,70px) + 28px)!important;
  padding-left:clamp(16px,2.5vw,34px)!important;
  padding-right:clamp(16px,2.5vw,34px)!important;
}
.glame-progress-page .progress-container{
  width:100%!important;
  max-width:1180px!important;
  margin:0 auto!important;
  padding:0 0 42px!important;
  min-width:0!important;
}
.glame-progress-page .progress-main-card{
  display:block!important;
  width:100%!important;
  min-width:0!important;
  padding:clamp(20px,2.4vw,30px)!important;
  border:1px solid #dce5ee!important;
  border-radius:20px!important;
  background:#fff!important;
  box-shadow:0 3px 14px rgba(23,40,63,.055)!important;
}
.glame-progress-page .progress-main-card > *{
  min-width:0!important;
  grid-column:auto!important;
}
.glame-progress-page .progress-title{
  display:block!important;
  margin:0 0 22px!important;
  padding-bottom:15px!important;
  border-bottom:1px solid #e7edf2!important;
  color:#1c304b!important;
  font-size:23px!important;
  line-height:1.3!important;
}
.glame-progress-page .progress-section-title,
.glame-progress-page .student-title{
  display:block!important;
  margin:25px 0 12px!important;
  color:#1c304b!important;
  font-size:16px!important;
  font-weight:800!important;
  line-height:1.4!important;
}
.glame-progress-page .progress-label-row{
  display:flex!important;
  align-items:center!important;
  justify-content:space-between!important;
  gap:12px!important;
  margin:0 0 8px!important;
  color:#43566b!important;
  font-size:13px!important;
}
.glame-progress-page .progress-label-row .percentage{
  color:#1b7f7a!important;
  font-weight:800!important;
}
.glame-progress-page .progress-bar,
.glame-progress-page .category-bar{
  height:9px!important;
  margin:0!important;
  overflow:hidden!important;
  border-radius:999px!important;
  background:#e8eef3!important;
}
.glame-progress-page .progress-fill,
.glame-progress-page .category-fill{
  height:100%!important;
  border-radius:999px!important;
  background:linear-gradient(90deg,#1b7f7a,#55bcae)!important;
}
.glame-progress-page .progress-main-card > .progress-bar{
  margin-bottom:22px!important;
}
.glame-progress-page .category-item{
  display:block!important;
  width:100%!important;
  margin:0 0 10px!important;
  padding:13px 15px!important;
  border:1px solid #e5edf2!important;
  border-radius:13px!important;
  background:#f8fafc!important;
}
.glame-progress-page .category-item:last-of-type{margin-bottom:0!important}
.glame-progress-page .category-name{
  display:flex!important;
  align-items:center!important;
  justify-content:space-between!important;
  gap:12px!important;
  margin-bottom:9px!important;
  color:#34485e!important;
  font-size:13px!important;
  font-weight:700!important;
}
.glame-progress-page .category-name-left{gap:8px!important}
.glame-progress-page .category-percentage{
  color:#1b7f7a!important;
  font-size:12px!important;
  font-weight:800!important;
}
.glame-progress-page .student-progress-item{
  display:block!important;
  width:100%!important;
  margin:0 0 11px!important;
  padding:12px 15px!important;
  border:1px solid #e5edf2!important;
  border-radius:13px!important;
  background:#f8fafc!important;
}
.glame-progress-page .student-progress-label{
  margin:0 0 9px!important;
  color:#34485e!important;
  font-size:13px!important;
  font-weight:700!important;
}
.glame-progress-page .progress-divider{
  height:1px!important;
  margin:24px 0!important;
  background:#e7edf2!important;
}
.glame-progress-page .activity-progress-item{
  display:block!important;
  width:100%!important;
  margin:0 0 10px!important;
  padding:15px 16px!important;
  border:1px solid #e5edf2!important;
  border-radius:14px!important;
  background:#f8fafc!important;
}
.glame-progress-page .activity-progress-item:last-child{margin-bottom:0!important}
.glame-progress-page .activity-progress-header{
  display:flex!important;
  align-items:flex-start!important;
  justify-content:space-between!important;
  gap:14px!important;
  margin-bottom:9px!important;
}
.glame-progress-page .activity-progress-name{
  color:#243b53!important;
  font-size:13px!important;
  font-weight:750!important;
  overflow-wrap:anywhere!important;
}
.glame-progress-page .activity-progress-percentage{
  flex:0 0 auto!important;
  color:#1b7f7a!important;
  font-size:13px!important;
  font-weight:850!important;
}
.glame-progress-page .activity-progress-info{
  margin-top:9px!important;
  color:#6b7c8e!important;
  font-size:11px!important;
  line-height:1.6!important;
  overflow-wrap:anywhere!important;
}
.glame-progress-page .progress-stat{
  display:flex!important;
  align-items:center!important;
  justify-content:space-between!important;
  gap:12px!important;
  margin:0 0 8px!important;
  padding:12px 15px!important;
  border:1px solid #e5edf2!important;
  border-radius:12px!important;
  background:#f8fafc!important;
  color:#42566b!important;
  font-size:13px!important;
  line-height:1.45!important;
}
.glame-progress-page .recent-title{
  display:block!important;
  margin:25px 0 10px!important;
  padding-top:4px!important;
  color:#1c304b!important;
  font-size:16px!important;
  font-weight:800!important;
}
.glame-progress-page .recent-activity-item{
  display:block!important;
  width:100%!important;
  margin:0 0 9px!important;
  padding:13px 15px!important;
  border:1px solid #e5edf2!important;
  border-radius:12px!important;
  background:#fff!important;
}
.glame-progress-page .recent-activity-name{
  color:#243b53!important;
  font-size:13px!important;
  font-weight:750!important;
  overflow-wrap:anywhere!important;
}
.glame-progress-page .recent-activity-info{
  margin-top:5px!important;
  color:#718196!important;
  font-size:11px!important;
  line-height:1.55!important;
  overflow-wrap:anywhere!important;
}
.glame-progress-page .recent-empty{
  padding:17px!important;
  border:1px dashed #cbd8e2!important;
  border-radius:12px!important;
  background:#f8fafc!important;
  color:#718196!important;
  font-size:13px!important;
}
.glame-progress-page .progress-quick-stats{
  display:grid!important;
  grid-template-columns:repeat(4,minmax(0,1fr))!important;
  gap:13px!important;
  margin:0 0 18px!important;
}
.glame-progress-page .progress-quick-stat{
  min-width:0!important;
  padding:16px!important;
  border:1px solid #dce5ee!important;
  border-radius:16px!important;
  background:#fff!important;
  box-shadow:0 2px 9px rgba(23,40,63,.045)!important;
}
.glame-progress-page .progress-quick-stat div span{
  color:#6b7c8e!important;
  font-size:11px!important;
  line-height:1.35!important;
}
.glame-progress-page .progress-badges-card{
  margin-top:18px!important;
  padding:24px!important;
  border:1px solid #dce5ee!important;
  border-radius:20px!important;
  background:#fff!important;
  box-shadow:0 3px 14px rgba(23,40,63,.055)!important;
}
.glame-progress-page .badges-title{
  margin:0 0 18px!important;
  color:#1c304b!important;
  font-size:22px!important;
}
.glame-progress-page .badge-list{
  display:flex!important;
  flex-wrap:wrap!important;
  gap:9px!important;
  margin:0 0 18px!important;
}
.glame-progress-page .badge-pill{
  max-width:100%!important;
  white-space:normal!important;
  padding:9px 12px!important;
  border:1px solid #e1e8ee!important;
  border-radius:999px!important;
  background:#f3f6fa!important;
  color:#718196!important;
  font-size:11px!important;
  line-height:1.35!important;
}
.glame-progress-page .badge-pill.unlocked{
  border-color:#c8e7df!important;
  background:#e8f6f2!important;
  color:#176d68!important;
}
.glame-progress-page .badge-grid{
  display:grid!important;
  grid-template-columns:repeat(4,minmax(0,1fr))!important;
  gap:12px!important;
}
.glame-progress-page .achievement-card{
  min-width:0!important;
  min-height:130px!important;
  padding:16px!important;
  border:1px dashed #cbd8e2!important;
  border-radius:15px!important;
  background:#f8fafc!important;
}
.glame-progress-page .achievement-card.unlocked{
  border:1px solid #c8e7df!important;
  background:#f0faf7!important;
}
.glame-progress-page .achievement-title{
  color:#243b53!important;
  font-size:13px!important;
  line-height:1.4!important;
  overflow-wrap:anywhere!important;
}
.glame-progress-page .achievement-description{
  color:#718196!important;
  font-size:11px!important;
  line-height:1.5!important;
}
.glame-progress-page .achievement-status{
  display:inline-flex!important;
  margin-top:5px!important;
  padding:5px 9px!important;
  background:#edf1f5!important;
  color:#64758a!important;
  font-size:10px!important;
}
.glame-progress-page .achievement-card.unlocked .achievement-status{
  background:#dff2ec!important;
  color:#176d68!important;
}
.glame-progress-page .reset-card{
  margin-top:18px!important;
  padding:18px!important;
  border:1px solid #f0d7d3!important;
  border-radius:17px!important;
  background:#fff!important;
  box-shadow:0 2px 9px rgba(23,40,63,.035)!important;
}
.glame-progress-page .reset-button{
  display:block!important;
  width:auto!important;
  min-width:190px!important;
  max-width:100%!important;
  margin-left:auto!important;
  padding:12px 20px!important;
  border-radius:11px!important;
  background:#b64d4d!important;
  font-size:13px!important;
}
.glame-progress-page .reset-button:hover{background:#9e3f3f!important}
@media(max-width:1000px){
  .glame-progress-page .progress-quick-stats{grid-template-columns:repeat(2,minmax(0,1fr))!important}
  .glame-progress-page .badge-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important}
}
@media(max-width:640px){
  .glame-progress-page .index-main-content{padding:calc(var(--header-h,66px) + 16px) 13px 28px!important}
  .glame-progress-page .progress-hero{padding:21px!important;gap:12px!important}
  .glame-progress-page .progress-hero-score{width:82px!important;height:82px!important;flex-basis:82px!important}
  .glame-progress-page .progress-score-inner strong{font-size:22px!important}
  .glame-progress-page .progress-main-card,
  .glame-progress-page .progress-badges-card{padding:18px 15px!important}
  .glame-progress-page .progress-title{font-size:20px!important}
  .glame-progress-page .progress-quick-stats{gap:9px!important}
  .glame-progress-page .progress-quick-stat{padding:11px!important;gap:8px!important}
  .glame-progress-page .progress-quick-icon{width:34px!important;height:34px!important;flex-basis:34px!important;font-size:16px!important}
  .glame-progress-page .progress-quick-stat strong{font-size:19px!important}
  .glame-progress-page .progress-quick-stat div span{font-size:9px!important}
  .glame-progress-page .category-item,
  .glame-progress-page .student-progress-item,
  .glame-progress-page .activity-progress-item,
  .glame-progress-page .recent-activity-item{padding:12px!important}
  .glame-progress-page .badge-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:9px!important}
  .glame-progress-page .achievement-card{min-height:0!important;padding:12px!important}
}
@media(max-width:390px){
  .glame-progress-page .progress-hero{align-items:flex-start!important}
  .glame-progress-page .progress-hero-score{width:70px!important;height:70px!important;flex-basis:70px!important}
  .glame-progress-page .progress-score-inner strong{font-size:19px!important}
  .glame-progress-page .progress-quick-stat{align-items:flex-start!important;flex-direction:column!important}
  .glame-progress-page .progress-quick-icon{margin-bottom:2px!important}
  .glame-progress-page .badge-grid{grid-template-columns:1fr!important}
}
</style>

</head><body><main class="box"><h1>We could not load your progress yet.</h1><p>Your account is still safe. Please return to the dashboard and try again. If this keeps happening, contact your system administrator to check the PHP error log and database tables.</p><a href="index.php?page=home">Back to dashboard</a></main>

<style id="glame-progress-color-theme-only">
/* Color-only theme update: no sizing, spacing, layout, popup, or behavior changes. */
.glame-progress-page{background:#f3f8f6!important;color:#24445a!important}
.glame-progress-page .index-main-content{background:#f3f8f6!important}
.glame-progress-page .top-header,.glame-progress-page header.top-header{background:linear-gradient(135deg,#173f63 0%,#174b68 58%,#1b7f7a 100%)!important;color:#fff!important;border-color:transparent!important}
.glame-progress-page .top-header *,.glame-progress-page header.top-header *{color:#fff!important}
.glame-progress-page .index-menu-button{background:rgba(255,255,255,.17)!important;color:#fff!important;border-color:rgba(255,255,255,.15)!important}
.glame-progress-page .index-menu-button:hover{background:rgba(255,255,255,.27)!important}
.glame-progress-page .index-sidebar{background:#fff!important;border-color:#dcece6!important}
.glame-progress-page .index-sidebar .sidebar-title{color:#718982!important}
.glame-progress-page .index-sidebar .sidebar-link{color:#37665d!important}
.glame-progress-page .index-sidebar .sidebar-link:hover{background:#e5f5ef!important;color:#174b68!important}
.glame-progress-page .index-sidebar .sidebar-link.active{background:linear-gradient(135deg,#173f63,#174b68 55%,#69b99e)!important;color:#fff!important}
.glame-progress-page .index-sidebar .sidebar-avatar{background:#e5f5ef!important;color:#174b68!important}
.glame-progress-page .progress-hero{background:linear-gradient(135deg,#173f63 0%,#174b68 55%,#1b7f7a 100%)!important;color:#fff!important;border-color:rgba(105,185,158,.35)!important}
.glame-progress-page .progress-hero h1,.glame-progress-page .progress-hero p,.glame-progress-page .progress-hero-meta{color:#fff!important}
.glame-progress-page .progress-hero-score{background:rgba(255,255,255,.13)!important;border-color:rgba(255,255,255,.25)!important}
.glame-progress-page .progress-score-inner strong{color:#fff!important}
.glame-progress-page .progress-card,.glame-progress-page .progress-main-card,.glame-progress-page .progress-badges-card,.glame-progress-page .progress-quick-stat{background:#fff!important;border-color:#dcece6!important}
.glame-progress-page .progress-title,.glame-progress-page .progress-section-title,.glame-progress-page .student-title,.glame-progress-page .recent-title,.glame-progress-page .badges-title{color:#173f59!important}
.glame-progress-page .progress-label-row,.glame-progress-page .category-name,.glame-progress-page .student-progress-label,.glame-progress-page .activity-progress-name,.glame-progress-page .progress-stat{color:#37665d!important}
.glame-progress-page .percentage,.glame-progress-page .category-percentage,.glame-progress-page .activity-progress-percentage{color:#1b7f7a!important}
.glame-progress-page .progress-bar,.glame-progress-page .category-bar{background:#e5f5ef!important}
.glame-progress-page .progress-fill,.glame-progress-page .category-fill{background:linear-gradient(90deg,#174b68 0%,#1b7f7a 55%,#69b99e 100%)!important}
.glame-progress-page .category-item,.glame-progress-page .student-progress-item,.glame-progress-page .activity-progress-item,.glame-progress-page .recent-activity-item,.glame-progress-page .progress-stat{background:#f7fbf9!important;border-color:#dcece6!important}
.glame-progress-page .recent-activity-name,.glame-progress-page .achievement-title{color:#173f59!important}
.glame-progress-page .recent-activity-info,.glame-progress-page .activity-progress-info,.glame-progress-page .achievement-description{color:#718982!important}
.glame-progress-page .badge-pill{background:#f0f7f4!important;border-color:#dcece6!important;color:#718982!important}
.glame-progress-page .badge-pill.unlocked,.glame-progress-page .achievement-card.unlocked{background:#e5f5ef!important;border-color:#c8e7df!important;color:#176d68!important}
.glame-progress-page .achievement-card{background:#f7fbf9!important;border-color:#dcece6!important}
.glame-progress-page .achievement-status{background:#eaf5f1!important;color:#37665d!important}
.glame-progress-page .achievement-card.unlocked .achievement-status{background:#d9f0e7!important;color:#176d68!important}
.glame-progress-page .progress-collapse-control{background:#eaf5f1!important;border-color:#dcece6!important;color:#174b68!important}
.glame-progress-page .progress-collapse-control:hover{background:#dceee7!important;border-color:#c8e7df!important}
.glame-progress-page .reset-card{background:#fff!important;border-color:#dcece6!important}
.glame-progress-page .reset-button{background:linear-gradient(135deg,#173f63 0%,#174b68 55%,#69b99e 100%)!important;color:#fff!important;border-color:transparent!important}
.glame-progress-page .reset-button:hover{background:linear-gradient(135deg,#10334f 0%,#174b68 55%,#55a88d 100%)!important}
</style>

</body></html>';
    exit;
});


/* =========================================================
   DATABASE ERROR REPORTING
========================================================= */

mysqli_report(
    MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
);


/* =========================================================
   USER SESSION
========================================================= */

$userId    = $_SESSION["user_id"] ?? 0;
$userName  = $_SESSION["user_name"] ?? "Student";
$userEmail = $_SESSION["user_email"] ?? "";
$userRole  = $_SESSION["user_role"] ?? "student";

/*
|--------------------------------------------------------------------------
| AUTOMATIC BADGE CHECK
|--------------------------------------------------------------------------
*/

if ($userId > 0 && isset($conn) && $conn instanceof mysqli) {
    // Badge checking must never prevent the progress page from rendering.
    try {
        checkAndUnlockBadges($conn, (int) $userId);
    } catch (Throwable $e) {
        error_log('GLAME progress badge check: ' . $e->getMessage());
    }
}


/* =========================================================
   DATABASE CONNECTION
========================================================= */

if (!isset($conn) || !$conn) {
    die("Database connection failed.");
}


/* =========================================================
   RESET PROGRESS
========================================================= */

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["reset_progress"])
) {

    try {

        $conn->begin_transaction();


        /* =====================================================
           RESET STUDENT PROGRESS
        ===================================================== */

        $stmt = $conn->prepare("
            UPDATE student_progress
            SET
                overall_progress = 0,
                length_progress = 0,
                mass_progress = 0,
                volume_progress = 0,
                temperature_progress = 0,
                time_progress = 0,
                angle_progress = 0,
                standard_units_progress = 0,
                measuring_tools_progress = 0,
                accurate_measurement_progress = 0,
                data_organization_progress = 0,
                games_completed = 0,
                quiz_high_score = 0,
                investigation_completed = 0,
                investigations_completed = 0,
                total_points = 0,
                recent_activity = NULL
            WHERE user_id = ?
        ");

        $stmt->bind_param(
            "i",
            $userId
        );

        $stmt->execute();

        $stmt->close();


        /* =====================================================
           REMOVE ACTIVITY PROGRESS

           IMPORTANT:
           progress_activities was removed because that table
           does not exist in the MeasureMate database.
        ===================================================== */

        // Remove the real lesson-completion records as well as saved attempts.
        $stmt = $conn->prepare("
            DELETE FROM lesson_progress
            WHERE user_id = ?
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("
            DELETE FROM activity_progress
            WHERE user_id = ?
        ");

        $stmt->bind_param(
            "i",
            $userId
        );

        $stmt->execute();

        $stmt->close();

        // Investigation reports are stored separately from the progress summary.
        // Clear them too when the student deliberately resets their own progress.
        $submissionTable = $conn->query("SHOW TABLES LIKE 'glame_investigation_submissions'");
        if ($submissionTable && $submissionTable->num_rows > 0) {
            $submissionDelete = $conn->prepare("DELETE FROM glame_investigation_submissions WHERE user_id = ?");
            $submissionDelete->bind_param("i", $userId);
            $submissionDelete->execute();
            $submissionDelete->close();
        }

        /* =====================================================
           REMOVE UNLOCKED BADGES
        ===================================================== */

        $stmt = $conn->prepare("
            DELETE FROM student_badges
            WHERE user_id = ?
        ");

        $stmt->bind_param(
            "i",
            $userId
        );

        $stmt->execute();

        $stmt->close();


        /* =====================================================
           COMMIT
        ===================================================== */

        $conn->commit();


        header(
            "Location: progress.php?reset=success"
        );

        exit();


    } catch (Throwable $e) {

        if ($conn->errno === 0) {
            // Nothing to rollback.
        } else {
            try {
                $conn->rollback();
            } catch (Throwable $rollbackError) {
                // Ignore rollback error.
            }
        }


        /*
         * During development, show the real error.
         * This makes database problems easier to find.
         */

        die(
            "Unable to reset progress.<br><br>" .
            "Database Error: " .
            htmlspecialchars($e->getMessage())
        );
    }
}


/* =========================================================
   DEFAULT STUDENT PROGRESS
========================================================= */

$progress = [

    "overall_progress" => 0,

    "length_progress" => 0,
    "mass_progress" => 0,
    "volume_progress" => 0,
    "temperature_progress" => 0,
    "time_progress" => 0,
    "angle_progress" => 0,

    "standard_units_progress" => 0,
    "measuring_tools_progress" => 0,
    "accurate_measurement_progress" => 0,
    "data_organization_progress" => 0,

    "games_completed" => 0,
    "games_total" => 9,

    "quiz_high_score" => 0,
    "quiz_total" => 10,

    "investigation_completed" => 0,
    "investigations_completed" => 0,

    "total_points" => 0,
    "recent_activity" => null
];


/* =========================================================
   GET STUDENT PROGRESS
========================================================= */

try {
$stmt = $conn->prepare("
    SELECT
        overall_progress,

        length_progress,
        mass_progress,
        volume_progress,
        temperature_progress,
        time_progress,
        angle_progress,

        standard_units_progress,
        measuring_tools_progress,
        accurate_measurement_progress,
        data_organization_progress,

        games_completed,
        games_total,

        quiz_high_score,
        quiz_total,

        investigation_completed,
        investigations_completed,

        total_points,
        recent_activity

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

    $progress = array_merge(
        $progress,
        $row
    );

}

$stmt->close();



} catch (Throwable $e) {
    error_log('GLAME progress summary query: ' . $e->getMessage());
    // Keep the page usable with zero/default values if an optional summary table is unavailable.
}

/* =========================================================
   GET ACTIVITY PROGRESS
========================================================= */

$activityProgress = [];


try {
$stmt = $conn->prepare("
    SELECT
        activity_type,
        activity_name,

        MAX(score) AS best_score,
        MAX(total_questions) AS total_questions,
        MAX(percentage) AS best_percentage,

        COUNT(*) AS attempts,

        MAX(completed_at) AS last_completed

    FROM activity_progress

    WHERE user_id = ?

    GROUP BY
        activity_type,
        activity_name

    ORDER BY
        last_completed DESC
");


$stmt->bind_param(
    "i",
    $userId
);


$stmt->execute();


$result = $stmt->get_result();


while ($activity = $result->fetch_assoc()) {

    $activityProgress[] = $activity;

}


$stmt->close();



} catch (Throwable $e) {
    error_log('GLAME activity progress query: ' . $e->getMessage());
    $activityProgress = [];
}

/* =========================================================
   ACTIVITY STATISTICS
========================================================= */

$totalActivityAttempts = 0;

$completedActivities = 0;

$activityBestTotal = 0;

$activityBestPercentageTotal = 0;


foreach (
    $activityProgress
    as $activity
) {

    $attempts =
        max(
            0,
            (int)$activity["attempts"]
        );


    $totalActivityAttempts +=
        $attempts;


    $bestPercentage =
        min(
            100,
            max(
                0,
                (float)$activity["best_percentage"]
            )
        );


    $activityBestPercentageTotal +=
        $bestPercentage;


    if (
        $bestPercentage >= 100
    ) {

        $completedActivities++;

    }


    $activityBestTotal++;

}


/* =========================================================
   ACTIVITY OVERALL PERCENTAGE
========================================================= */

if (
    $activityBestTotal > 0
) {

    $activityOverallProgress =
        $activityBestPercentageTotal /
        $activityBestTotal;

} else {

    $activityOverallProgress = 0;

}


$activityOverallProgress =
    min(
        100,
        max(
            0,
            $activityOverallProgress
        )
    );


/* =========================================================
   FIND INDIVIDUAL ACTIVITIES
========================================================= */

$measureActivity = null;

$dataActivity = null;

$quizActivity = null;


foreach (
    $activityProgress
    as $activity
) {

    $name =
        strtolower(
            trim(
                $activity["activity_name"]
            )
        );


    $type =
        strtolower(
            trim(
                $activity["activity_type"]
            )
        );


    /* =====================================================
       MEASURE ACTIVITY
    ===================================================== */

    if (
        $measureActivity === null &&
        (
            strpos(
                $name,
                "measure"
            ) !== false ||

            strpos(
                $type,
                "measure"
            ) !== false
        )
    ) {

        $measureActivity =
            $activity;

    }


    /* =====================================================
       DATA ACTIVITY
    ===================================================== */

    if (
        $dataActivity === null &&
        (
            strpos(
                $name,
                "data"
            ) !== false ||

            strpos(
                $type,
                "data"
            ) !== false
        )
    ) {

        $dataActivity =
            $activity;

    }


    /* =====================================================
       QUIZ ACTIVITY
    ===================================================== */

    if (
        $quizActivity === null &&
        (
            strpos(
                $name,
                "quiz"
            ) !== false ||

            strpos(
                $type,
                "quiz"
            ) !== false
        )
    ) {

        $quizActivity =
            $activity;

    }

}


/* =========================================================
   FORMAT PROGRESS VALUES
========================================================= */

$overallProgress =
    min(
        100,
        max(
            0,
            (float)$progress["overall_progress"]
        )
    );


$lengthProgress =
    min(
        100,
        max(
            0,
            (float)$progress["length_progress"]
        )
    );


$massProgress =
    min(
        100,
        max(
            0,
            (float)$progress["mass_progress"]
        )
    );


$volumeProgress =
    min(
        100,
        max(
            0,
            (float)$progress["volume_progress"]
        )
    );


$temperatureProgress =
    min(
        100,
        max(
            0,
            (float)$progress["temperature_progress"]
        )
    );


$timeProgress =
    min(
        100,
        max(
            0,
            (float)$progress["time_progress"]
        )
    );


$angleProgress =
    min(
        100,
        max(
            0,
            (float)$progress["angle_progress"]
        )
    );


$standardUnitsProgress =
    min(
        100,
        max(
            0,
            (float)$progress["standard_units_progress"]
        )
    );


$measuringToolsProgress =
    min(
        100,
        max(
            0,
            (float)$progress["measuring_tools_progress"]
        )
    );


$accurateMeasurementProgress =
    min(
        100,
        max(
            0,
            (float)$progress["accurate_measurement_progress"]
        )
    );


$dataOrganizationProgress =
    min(
        100,
        max(
            0,
            (float)$progress["data_organization_progress"]
        )
    );


$gamesCompleted =
    max(
        0,
        (int)$progress["games_completed"]
    );


$gamesTotal =
    max(
        1,
        (int)$progress["games_total"]
    );


$quizHighScore =
    max(
        0,
        (int)$progress["quiz_high_score"]
    );


$quizTotal =
    max(
        1,
        (int)$progress["quiz_total"]
    );


$investigationCompleted =
    (int)$progress["investigation_completed"];


$investigationsCompleted =
    max(
        0,
        (int)$progress["investigations_completed"]
    );


$totalPoints =
    max(
        0,
        (int)$progress["total_points"]
    );


$recentActivityFromProgress =
    $progress["recent_activity"];


/* =========================================================
   GET RECENT ACTIVITIES

   Uses activity_progress only.
   progress_activities has been completely removed.
========================================================= */

$recentActivities = [];


try {
$stmt = $conn->prepare("
    SELECT
        activity_name,
        score,
        total_questions,
        percentage,
        completed_at

    FROM activity_progress

    WHERE user_id = ?

    ORDER BY completed_at DESC

    LIMIT 10
");


$stmt->bind_param(
    "i",
    $userId
);


$stmt->execute();


$result = $stmt->get_result();


while (
    $activity =
    $result->fetch_assoc()
) {

    $recentActivities[] = [

        "activity_name" =>
            $activity["activity_name"],

        "score" =>
            $activity["score"],

        "total_score" =>
            $activity["total_questions"],

        "points_earned" =>
            0,

        "completed_at" =>
            $activity["completed_at"],

        "percentage" =>
            $activity["percentage"]

    ];

}


$stmt->close();


/* =========================================================
   SORT RECENT ACTIVITIES
========================================================= */

usort(
    $recentActivities,
    function (
        $a,
        $b
    ) {

        $timeA =
            !empty(
                $a["completed_at"]
            )
            ? strtotime(
                $a["completed_at"]
            )
            : 0;


        $timeB =
            !empty(
                $b["completed_at"]
            )
            ? strtotime(
                $b["completed_at"]
            )
            : 0;


        return $timeB <=> $timeA;

    }
);


/* =========================================================
   LIMIT RECENT ACTIVITIES
========================================================= */

$recentActivities =
    array_slice(
        $recentActivities,
        0,
        5
    );


/* =========================================================
   RECENT ACTIVITY FALLBACK
========================================================= */

if (
    empty($recentActivities) &&
    !empty($recentActivityFromProgress)
) {

    $recentActivities[] = [

        "activity_name" =>
            $recentActivityFromProgress,

        "score" =>
            null,

        "total_score" =>
            null,

        "points_earned" =>
            null,

        "completed_at" =>
            null

    ];

}


/* =========================================================
   GET BADGES
========================================================= */

$badges = [];


$result = $conn->query("
    SELECT
        b.id,
        b.badge_name,
        b.badge_icon,
        b.description,

        CASE
            WHEN sb.id IS NOT NULL THEN 1
            ELSE 0
        END AS unlocked,

        sb.unlocked_at

    FROM badges b

    LEFT JOIN student_badges sb

        ON sb.badge_id = b.id

        AND sb.user_id = " .
        (int)$userId . "

    ORDER BY b.id ASC
");


if ($result) {

    while (
        $badge =
        $result->fetch_assoc()
    ) {

        $badges[] =
            $badge;

    }

}


/* =========================================================
   BADGE LOOKUP
========================================================= */

$badgeMap = [];


foreach (
    $badges
    as $badge
) {

    $badgeMap[
        $badge["badge_name"]
    ] = $badge;

}


/* =========================================================
   HELPER FUNCTION
========================================================= */

function getBadgeData(
    $badgeMap,
    $name,
    $icon,
    $description
) {

    if (
        isset(
            $badgeMap[$name]
        )
    ) {

        return $badgeMap[$name];

    }


    return [

        "badge_name" =>
            $name,

        "badge_icon" =>
            $icon,

        "description" =>
            $description,

        "unlocked" =>
            0

    ];

}


/* =========================================================
   REQUIRED BADGES
========================================================= */

$measurementBeginner =
    getBadgeData(
        $badgeMap,
        "Measurement Beginner",
        "🏅",
        "Started your measurement learning journey."
    );


$unitMaster =
    getBadgeData(
        $badgeMap,
        "Unit Master",
        "🏅",
        "Completed the standard units lessons."
    );


$dataOrganizer =
    getBadgeData(
        $badgeMap,
        "Data Organizer",
        "🏅",
        "Completed data organization activities."
    );


$scienceInvestigator =
    getBadgeData(
        $badgeMap,
        "Science Investigator",
        "🏅",
        "Completed a science investigation."
    );


$measurementExplorer =
    getBadgeData(
        $badgeMap,
        "Measurement Explorer",
        "🏆",
        "Completed your first measurement activity."
    );


$labInvestigator =
    getBadgeData(
        $badgeMap,
        "Lab Investigator",
        "🔬",
        "Completed a science investigation."
    );


$gameMaster =
    getBadgeData(
        $badgeMap,
        "Game Master",
        "🎮",
        "Completed 10 games."
    );


$learningExplorer =
    getBadgeData(
        $badgeMap,
        "Learning Explorer",
        "📚",
        "Completed your first lesson."
    );



} catch (Throwable $e) {
    error_log('GLAME recent activity query: ' . $e->getMessage());
    $recentActivities = [];
}

/* =========================================================
   INVESTIGATION TEXT
========================================================= */

$investigationText =
    $investigationCompleted
        ? "Yes"
        : "No";

/* =========================================================
   AUTHORITATIVE GLAME PROGRESS
   Read the same records written by Lessons, Games, Activities,
   Measure, and Investigate. Do not rely on cached summary fields.
========================================================= */

$lessonCompletedCount = 0;
try {
    $lessonStmt = $conn->prepare("
        SELECT COUNT(DISTINCT lp.lesson_id) AS completed_count
        FROM lesson_progress lp
        INNER JOIN lessons l ON l.id = lp.lesson_id
        WHERE lp.user_id = ? AND lp.completed = 1
          AND l.teacher_id IS NULL
          AND l.category REGEXP '^Week [1-8]$'
    ");
    if ($lessonStmt) {
        $lessonStmt->bind_param("i", $userId);
        $lessonStmt->execute();
        $lessonRow = $lessonStmt->get_result()->fetch_assoc();
        $lessonCompletedCount = min(8, (int)($lessonRow['completed_count'] ?? 0));
        $lessonStmt->close();
    }
} catch (Throwable $e) {
    error_log('GLAME progress lesson query: ' . $e->getMessage());
}
$lessonsTotal = 8;
$lessonProgressPercent = min(100, (int)round(($lessonCompletedCount / $lessonsTotal) * 100));

$gameNames = [];
$investigationNames = [];
$measureSessions = [];
$teacherActivityBest = [];
$teacherActivityAttempts = 0;
$gamesCompleted = 0;
$gamesTotal = 8;
$investigationsCompleted = 0;
$investigationCompleted = 0;
$measureCompletedCount = 0;
$activityRows = [];
try {
    $recordsStmt = $conn->prepare("
        SELECT activity_type, activity_name, score, total_questions, percentage, completed_at
        FROM activity_progress
        WHERE user_id = ?
        ORDER BY completed_at DESC, id DESC
    ");
    if ($recordsStmt) {
        $recordsStmt->bind_param("i", $userId);
        $recordsStmt->execute();
        $recordsResult = $recordsStmt->get_result();
        while ($record = $recordsResult->fetch_assoc()) {
            $activityRows[] = $record;
            $type = strtolower(trim((string)$record['activity_type']));
            $name = trim((string)$record['activity_name']);
            if ($type === 'game' && $name !== '') $gameNames[$name] = true;
            if ($type === 'investigation' && $name !== '') $investigationNames[$name] = true;
            if ($type === 'measure' && preg_match('/^Measure Session ([1-8])$/', $name, $m) && (float)$record['percentage'] >= 100) $measureSessions[(int)$m[1]] = true;
            if (preg_match('/^activity_(\d+)$/', $type, $m)) {
                $activityId = (int)$m[1];
                $teacherActivityAttempts++;
                $pct = min(100, max(0, (float)$record['percentage']));
                if (!isset($teacherActivityBest[$activityId]) || $pct > $teacherActivityBest[$activityId]['percentage']) {
                    $teacherActivityBest[$activityId] = ['percentage' => $pct, 'score' => (int)$record['score'], 'total' => (int)$record['total_questions']];
                }
            }
        }
        $recordsStmt->close();
    }
} catch (Throwable $e) {
    error_log('GLAME progress activity query: ' . $e->getMessage());
}
$gamesCompleted = min(8, count($gameNames));
$investigationsCompleted = min(8, count($investigationNames));
$investigationCompleted = $investigationsCompleted > 0 ? 1 : 0;
$measureCompletedCount = min(8, count($measureSessions));

// The core GLAME progress summary uses the eight saved sessions in each
// of the four student learning paths represented by these records.
$overallProgress = min(100, (int)round((
    $lessonCompletedCount + $gamesCompleted + $measureCompletedCount + $investigationsCompleted
) / 32 * 100));
$activityProgressPercent = min(100, (int)round(($measureCompletedCount / 8) * 100));

// Measurement category bars are tied to completed Measure sessions saved
// by measure.php in activity_progress (not browser-only localStorage flags).
$lengthProgress = (int)round(((isset($measureSessions[1]) ? 1 : 0) + (isset($measureSessions[2]) ? 1 : 0)) / 2 * 100);
$massProgress = isset($measureSessions[3]) ? 100 : 0;
$volumeProgress = isset($measureSessions[4]) ? 100 : 0;
$temperatureProgress = isset($measureSessions[5]) ? 100 : 0;
$timeProgress = isset($measureSessions[5]) ? 100 : 0;
$angleProgress = min(100, (int)round(($investigationsCompleted / 8) * 100));
$standardUnitsProgress = isset($measureSessions[1]) ? 100 : 0;
$measuringToolsProgress = (int)round((count(array_intersect([1,2,3,4,5], array_keys($measureSessions))) / 5) * 100);
$accurateMeasurementProgress = isset($measureSessions[6]) ? 100 : 0;
$dataOrganizationProgress = isset($measureSessions[7]) ? 100 : 0;

// Teacher-published activities are counted against the student's assigned teacher.
$assignedTeacherId = 0;
try {
    $teacherStmt = $conn->prepare("SELECT teacher_id FROM users WHERE id = ? AND role = 'student' LIMIT 1");
    if ($teacherStmt) {
        $teacherStmt->bind_param("i", $userId);
        $teacherStmt->execute();
        $teacherStmt->bind_result($assignedTeacherValue);
        if ($teacherStmt->fetch()) $assignedTeacherId = (int)$assignedTeacherValue;
        $teacherStmt->close();
    }
} catch (Throwable $e) { }
$activityBestTotal = 0;
$completedActivities = count($teacherActivityBest);
$activityOverallProgress = 0;
if ($assignedTeacherId > 0) {
    try {
        $assignedStmt = $conn->prepare("SELECT COUNT(*) FROM teacher_activities WHERE teacher_id = ? AND is_published = 1 AND is_enabled = 1");
        if ($assignedStmt) {
            $assignedStmt->bind_param("i", $assignedTeacherId);
            $assignedStmt->execute();
            $assignedStmt->bind_result($activityBestTotal);
            $assignedStmt->fetch();
            $assignedStmt->close();
        }
    } catch (Throwable $e) { }
}
$activityBestTotal = max((int)$activityBestTotal, $completedActivities);
$sumActivityPercent = 0;
foreach ($teacherActivityBest as $bestActivity) $sumActivityPercent += (float)$bestActivity['percentage'];
$activityOverallProgress = $activityBestTotal > 0 ? $sumActivityPercent / $activityBestTotal : 0;
$totalActivityAttempts = $teacherActivityAttempts;

// Best submitted teacher activity result (for the legacy score summary).
$quizHighScore = 0;
$quizTotal = 0;
$bestQuizPercent = -1;
foreach ($teacherActivityBest as $bestActivity) {
    $pct = (float)$bestActivity['percentage'];
    if ($pct > $bestQuizPercent) {
        $bestQuizPercent = $pct;
        $quizHighScore = (int)$bestActivity['score'];
        $quizTotal = (int)$bestActivity['total'];
    }
}
if ($quizTotal <= 0) $quizTotal = 1;
$gamesTotal = 8;
$investigationText = $investigationCompleted ? 'Yes' : 'No';

// Rebuild recent activity from the exact saved records.
$recentActivities = [];
foreach (array_slice($activityRows, 0, 5) as $record) {
    $recentActivities[] = [
        'activity_name' => (string)$record['activity_name'],
        'score' => (int)$record['score'],
        'total_score' => (int)$record['total_questions'],
        'points_earned' => 0,
        'completed_at' => $record['completed_at'],
        'percentage' => (float)$record['percentage']
    ];
}


/* =========================================================
   PROFILE DISPLAY DATA
   Load the saved photo used by the existing profile.php page.
========================================================= */
$userProfilePic = '';
$profileInitial = strtoupper(substr(trim((string)($userName ?? 'Student')) ?: 'S', 0, 1));
try {
    $profileStmt = $conn->prepare("SELECT profile_pic FROM users WHERE id = ? LIMIT 1");
    if ($profileStmt) {
        $profileStmt->bind_param("i", $userId);
        $profileStmt->execute();
        $profileStmt->bind_result($savedProfilePic);
        if ($profileStmt->fetch()) {
            $userProfilePic = trim((string)($savedProfilePic ?? ''));
        }
        $profileStmt->close();
    }
} catch (Throwable $e) {
    error_log('GLAME progress profile photo query: ' . $e->getMessage());
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta name="theme-color" content="#071321">
<meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0, viewport-fit=cover"
    >

    <title>My Progress - GLAME</title>
<style>

        /* =========================================================
           HEADER
        ========================================================= */

        .top-header {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .top-header .brand {
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        .top-header .brand-text {
            text-align: center;
        }

        .top-header .header-actions {
            position: absolute;
            right: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }


        /* =========================================================
           MENU BUTTON
        ========================================================= */

        .index-menu-button {
            position: fixed;
            left: 7px;
            top: 9px;
            width: 48px;
            height: 46px;
            border: none;
            border-radius: 13px;
            background: rgba(255,255,255,0.18);
            color: white;
            font-size: 27px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: 0.2s;
            z-index: 1100;
        }

        .index-menu-button:hover {
            background: rgba(255,255,255,0.28);
        }


        /* =========================================================
           SIDEBAR
        ========================================================= */

        .index-sidebar {
            position: fixed;
            top: 66px;
            left: -280px;
            width: 270px;
            height: calc(100vh - 66px);
            background: white;
            box-shadow: 4px 0 18px rgba(0,0,0,0.12);
            z-index: 1000;
            transition: left 0.25s ease;
            overflow-y: auto;
            padding: 22px 16px;
            box-sizing: border-box;
        }

        .index-sidebar.open {
            left: 0;
        }

        .index-sidebar .sidebar-title {
            font-size: 11px;
            font-weight: 700;
            color: #999;
            letter-spacing: 1px;
            margin: 5px 10px 10px;
        }

        .index-sidebar .sidebar-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 12px;
            margin-bottom: 5px;
            color: #333;
            text-decoration: none;
            border-radius: 9px;
            font-size: 14px;
            transition: 0.2s;
        }

        .index-sidebar .sidebar-link:hover {
            background: #FFF8E7;
            color: #2196f3;
        }

        .index-sidebar .sidebar-link.active {
            background: #2196f3;
            color: white;
        }

        .index-sidebar .sidebar-link-icon {
            width: 25px;
            text-align: center;
        }

        .index-sidebar .sidebar-profile {
            margin-top: 25px;
            padding-top: 18px;
            border-top: 1px solid #eee;
        }

        .index-sidebar .sidebar-profile-user {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
        }

        .index-sidebar .sidebar-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #e9f4ff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .index-sidebar .sidebar-user-info {
            display: flex;
            flex-direction: column;
        }

        .index-sidebar .sidebar-user-info strong {
            font-size: 14px;
        }

        .index-sidebar .sidebar-user-info span {
            font-size: 12px;
            color: #888;
        }

        .index-sidebar .sidebar-logout {
            display: block;
            margin-top: 8px;
            padding: 10px 12px;
            color: #e53935;
            text-decoration: none;
            border-radius: 9px;
            font-size: 14px;
        }

        .index-sidebar .sidebar-logout:hover {
            background: #fff0f0;
        }

        .index-sidebar-overlay {
            position: fixed;
            inset: 66px 0 0 0;
            background: rgba(0,0,0,0.35);
            z-index: 900;
            display: none;
        }

        .index-sidebar-overlay.show {
            display: block;
        }


        /* =========================================================
           MAIN CONTENT
        ========================================================= */

        .index-main-content {
            min-height: calc(100vh - 66px);
            padding: 25px 25px 40px;
            box-sizing: border-box;
        }

        .progress-container {
            width: 100%;
            max-width: 672px;
            margin: 0 auto;
        }


        /* =========================================================
           PROGRESS CARD
        ========================================================= */

        .progress-card {
            background: white;
            border-radius: 16px;
            padding: 18px 16px;
            margin-bottom: 14px;
            box-shadow: 0 5px 16px rgba(40,70,100,0.10);
            box-sizing: border-box;
        }


        /* =========================================================
           CARD TITLES
        ========================================================= */

        .progress-title {
            margin: 0 0 12px;
            font-size: 16px;
            font-weight: 700;
            color: #111;
        }

        .progress-section-title {
            margin: 0 0 10px;
            font-size: 14px;
            font-weight: 700;
            color: #111;
        }


        /* =========================================================
           OVERALL PROGRESS
        ========================================================= */

        .progress-label-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 13px;
            margin-bottom: 5px;
            color: #111;
        }

        .progress-label-row .percentage {
            font-size: 12px;
        }

        .progress-bar {
            width: 100%;
            height: 14px;
            background: #dedede;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 16px;
        }

        .progress-fill {
            height: 100%;
            border-radius: 10px 0 0 10px;
            background: linear-gradient(
                90deg,
                #2e7d32,
                #5fba69
            );
        }


        /* =========================================================
           CATEGORY PROGRESS
        ========================================================= */

        .category-item {
            margin-bottom: 12px;
        }

        .category-item:last-child {
            margin-bottom: 0;
        }

        .category-name {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 13px;
            margin-bottom: 5px;
            color: #111;
        }

        .category-name-left {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .category-percentage {
            font-size: 12px;
        }

        .category-bar {
            width: 100%;
            height: 14px;
            background: #dedede;
            border-radius: 10px;
            overflow: hidden;
        }

        .category-fill {
            height: 100%;
            background: linear-gradient(
                90deg,
                #2e7d32,
                #5fba69
            );
            border-radius: 10px 0 0 10px;
        }


        /* =========================================================
           DIVIDER
        ========================================================= */

        .progress-divider {
            height: 1px;
            background: #dddddd;
            margin: 16px 0;
        }


        /* =========================================================
           STUDENT SECTION
        ========================================================= */

        .student-title {
            display: flex;
            align-items: center;
            gap: 5px;
            margin: 0 0 16px;
            font-size: 14px;
            font-weight: 700;
        }

        .student-progress-item {
            margin-bottom: 14px;
        }

        .student-progress-label {
            font-size: 13px;
            margin-bottom: 6px;
            color: #111;
        }


        /* =========================================================
           ACTIVITY PROGRESS
        ========================================================= */

        .activity-progress-item {
            margin-bottom: 14px;
        }

        .activity-progress-item:last-child {
            margin-bottom: 0;
        }

        .activity-progress-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 13px;
            margin-bottom: 6px;
        }

        .activity-progress-name {
            font-weight: 600;
            color: #111;
        }

        .activity-progress-percentage {
            font-size: 12px;
            color: #333;
        }

        .activity-progress-info {
            margin-top: 5px;
            font-size: 11px;
            color: #777;
        }


        /* =========================================================
           STATISTICS
        ========================================================= */

        .progress-stat {
            font-size: 13px;
            color: #111;
            margin-bottom: 14px;
        }

        .progress-stat:last-child {
            margin-bottom: 0;
        }


        /* =========================================================
           RECENT ACTIVITIES
        ========================================================= */

        .recent-title {
            font-size: 14px;
            font-weight: 700;
            margin: 18px 0 14px;
        }

        .recent-empty {
            font-size: 13px;
            color: #111;
        }

        .recent-activity-item {
            padding: 9px 0;
            border-bottom: 1px solid #eeeeee;
            font-size: 13px;
        }

        .recent-activity-item:last-child {
            border-bottom: none;
        }

        .recent-activity-name {
            font-weight: 600;
            color: #222;
        }

        .recent-activity-info {
            margin-top: 3px;
            font-size: 11px;
            color: #777;
        }


        /* =========================================================
           BADGES
        ========================================================= */

        .badges-title {
            display: flex;
            align-items: center;
            gap: 5px;
            margin: 0 0 12px;
            font-size: 16px;
            font-weight: 700;
        }

        .badge-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 14px;
        }

        .badge-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 7px 12px;
            border-radius: 20px;
            background: #dedede;
            color: #777;
            font-size: 11px;
            white-space: nowrap;
        }

        .badge-pill.unlocked {
            background: #ffbf00;
            color: #5c4300;
        }


        /* =========================================================
           BADGE GRID
        ========================================================= */

        .badge-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
        }

        .achievement-card {
            min-height: 108px;
            border: 2px dashed #aeb9c5;
            border-radius: 14px;
            padding: 10px;
            box-sizing: border-box;
            color: #666;
        }

        .achievement-card.unlocked {
            border: 2px solid #ffb900;
            background: #fff7dc;
            color: #222;
        }

        .achievement-title {
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .achievement-description {
            font-size: 11px;
            line-height: 1.4;
            margin-bottom: 7px;
            color: #666;
        }

        .achievement-status {
            font-size: 11px;
            font-weight: 700;
            color: #222;
        }


        /* =========================================================
           RESET CARD
        ========================================================= */

        .reset-card {
            background: white;
            border-radius: 16px;
            padding: 24px 16px;
            margin-bottom: 0;
            box-shadow: 0 5px 16px rgba(40,70,100,0.10);
        }

        .reset-button {
            width: 100%;
            border: none;
            border-radius: 15px;
            padding: 14px;
            background: #ff4036;
            color: white;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s;
        }

        .reset-button:hover {
            background: #e9362d;
            transform: translateY(-1px);
        }


        /* =========================================================
           RESET MESSAGE
        ========================================================= */

        .reset-message {
            margin-bottom: 14px;
            padding: 10px 12px;
            border-radius: 10px;
            font-size: 13px;
            text-align: center;
        }

        .reset-success {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .reset-error {
            background: #ffebee;
            color: #c62828;
        }


        /* =========================================================
           RESPONSIVE
        ========================================================= */

        @media (max-width: 700px) {

            .index-main-content {
                padding: 16px 10px 30px;
            }

            .progress-container {
                max-width: 100%;
            }

            .badge-grid {
                grid-template-columns: repeat(2, 1fr);
            }

        }


        @media (max-width: 480px) {

            .index-menu-button {
                width: 44px;
                height: 42px;
                top: 9px;
            }

            .progress-card {
                padding: 16px 13px;
            }

            .badge-grid {
                grid-template-columns: 1fr;
            }

            .badge-list {
                gap: 6px;
            }

            .badge-pill {
                font-size: 10px;
                padding: 6px 9px;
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


/* Progress: readable data cards, achievement states, and responsive activity lists */
.progress-container { max-width:1280px; margin-inline:auto; min-width:0; }
.progress-title,.progress-section-title,.badges-title,.recent-title { color:var(--glame-purple-deep); letter-spacing:-.02em; }
.progress-card { background:#fff; padding:clamp(18px,2.5vw,26px); }
.progress-stat { border-radius:18px; }
.progress-bar,.progress-fill,.category-fill { border-radius:999px; }
.progress-bar,.progress-fill { overflow:hidden; }
.badge-grid { gap:16px; }
.achievement-card { background:#fff; padding:18px; }
.achievement-status { border-radius:999px; }
.activity-progress-item,.recent-activity-item,.category-item { border-bottom:1px solid var(--glame-border); padding:14px 0; }
.activity-progress-item:last-child,.recent-activity-item:last-child,.category-item:last-child { border-bottom:0; }
.activity-progress-header,.progress-label-row { display:flex; flex-wrap:wrap; gap:8px; align-items:center; justify-content:space-between; }
.reset-card { border:1px solid #F4C9C1; border-radius:18px; }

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

<link rel="stylesheet" href="assets/css/glame-student-layout.css?v=4">

    <link rel="manifest" href="./manifest.json">
    <link rel="apple-touch-icon" href="./icons/apple-touch-icon.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="GLAME">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="mobile-web-app-capable" content="yes">
    <script src="./pwa-register.js" defer></script>

<link rel="stylesheet" href="glame-ios-layout.css?v=1.1">
<style id="glame-progress-professional-redesign">
/* Dedicated redesign for progress.php only. Existing PHP data and actions remain unchanged. */
.glame-progress-page { background:#f5f3fb !important; color:#24233b !important; }
.glame-progress-page .index-main-content { padding-top:104px !important; }
.glame-progress-page .progress-container { width:min(1180px,100%); max-width:1180px; margin:0 auto; padding:8px 28px 56px; }
.glame-progress-page .progress-hero { position:relative; isolation:isolate; overflow:hidden; display:flex; align-items:center; justify-content:space-between; gap:28px; min-height:228px; padding:34px 42px; margin:0 0 22px; border:0; border-radius:28px; color:#fff; background:linear-gradient(118deg,#30205f 0%,#55358d 54%,#7650b8 100%); box-shadow:0 16px 38px rgba(57,37,100,.18); }
.glame-progress-page .progress-hero-copy { position:relative; z-index:2; max-width:660px; }
.glame-progress-page .progress-eyebrow { display:inline-flex; align-items:center; gap:8px; margin-bottom:13px; color:#e5d8ff; font-size:11px; font-weight:850; letter-spacing:1.7px; }
.glame-progress-page .progress-hero h1 { margin:0 0 10px; color:#fff !important; font-size:clamp(30px,4vw,43px); line-height:1.08; letter-spacing:-1.5px; font-weight:850; }
.glame-progress-page .progress-hero p { max-width:560px; margin:0; color:rgba(255,255,255,.82) !important; font-size:15px; line-height:1.65; }
.glame-progress-page .progress-hero-meta { display:flex; align-items:center; gap:9px; margin-top:20px; color:#f0eaff; font-size:12px; font-weight:700; }
.glame-progress-page .progress-meta-dot { width:8px; height:8px; border-radius:50%; background:#ffd65a; box-shadow:0 0 0 4px rgba(255,214,90,.17); }
.glame-progress-page .progress-hero-score { position:relative; z-index:2; flex:0 0 150px; width:150px; height:150px; display:grid; place-items:center; border-radius:50%; background:conic-gradient(#ffd65a var(--progress-value),rgba(255,255,255,.18) 0); box-shadow:0 8px 28px rgba(20,12,45,.18); }
.glame-progress-page .progress-hero-score:before { content:""; position:absolute; inset:10px; border-radius:50%; background:#4b317f; border:1px solid rgba(255,255,255,.22); }
.glame-progress-page .progress-score-inner { position:relative; z-index:1; display:flex; flex-direction:column; align-items:center; gap:3px; }
.glame-progress-page .progress-score-inner strong { color:#fff; font-size:36px; line-height:1; font-weight:900; letter-spacing:-1px; }
.glame-progress-page .progress-score-inner span { color:#e9ddff; font-size:9px; font-weight:850; letter-spacing:1.6px; }
.glame-progress-page .progress-hero-decoration { position:absolute; z-index:0; border:1px solid rgba(255,255,255,.09); border-radius:50%; pointer-events:none; }
.glame-progress-page .progress-hero-decoration-one { width:310px; height:310px; right:80px; top:-185px; }
.glame-progress-page .progress-hero-decoration-two { width:210px; height:210px; right:-58px; bottom:-140px; }
.glame-progress-page .progress-quick-stats { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; margin:0 0 24px; }
.glame-progress-page .progress-quick-stat { min-width:0; display:flex; align-items:center; gap:13px; padding:18px 17px; background:#fff; border:1px solid #e9e4f2; border-radius:19px; box-shadow:0 5px 16px rgba(44,34,74,.055); }
.glame-progress-page .progress-quick-icon { flex:0 0 44px; width:44px; height:44px; display:grid; place-items:center; border-radius:14px; font-size:20px; }
.glame-progress-page .lessons-icon { background:#f0eaff; } .glame-progress-page .games-icon { background:#fff2d8; } .glame-progress-page .measure-icon { background:#e5f7f5; } .glame-progress-page .explore-icon { background:#ffebe7; }
.glame-progress-page .progress-quick-stat div { min-width:0; display:flex; flex-direction:column; gap:3px; }
.glame-progress-page .progress-quick-stat strong { color:#2b2443; font-size:24px; line-height:1; font-weight:900; }
.glame-progress-page .progress-quick-stat strong small { margin-left:2px; color:#9690a5; font-size:13px; font-weight:750; }
.glame-progress-page .progress-quick-stat div span { color:#777286; font-size:11px; font-weight:700; line-height:1.35; }
.glame-progress-page .progress-card { margin:0 0 22px !important; padding:clamp(20px,3vw,32px) !important; background:#fff !important; border:1px solid #e9e4f2 !important; border-radius:23px !important; box-shadow:0 7px 24px rgba(44,34,74,.055) !important; }
.glame-progress-page .progress-title,.glame-progress-page .badges-title { margin:0 0 25px !important; color:#30205f !important; font-size:25px !important; font-weight:900 !important; letter-spacing:-.7px !important; }
.glame-progress-page .progress-section-title { margin:25px 0 14px !important; color:#33294e !important; font-size:16px !important; font-weight:850 !important; }
.glame-progress-page .progress-label-row { margin:0 0 10px; color:#706b7d; font-size:13px; font-weight:700; }
.glame-progress-page .progress-label-row .percentage { color:#6845a4; font-size:19px; font-weight:900; }
.glame-progress-page .progress-bar,.glame-progress-page .category-bar { height:11px !important; overflow:hidden; border-radius:99px !important; background:#eeeaf5 !important; }
.glame-progress-page .progress-fill { height:100%; border-radius:99px; background:linear-gradient(90deg,#6b49a9,#a58ae0) !important; }
.glame-progress-page .category-fill { height:100%; border-radius:99px; background:linear-gradient(90deg,#7650b8,#b49be7) !important; }
.glame-progress-page .category-item,.glame-progress-page .student-progress-item,.glame-progress-page .activity-progress-item,.glame-progress-page .recent-activity-item { padding:15px 0 !important; border-color:#eeeaf4 !important; }
.glame-progress-page .category-name,.glame-progress-page .student-progress-label,.glame-progress-page .activity-progress-header { color:#39334c; font-size:13px; font-weight:800; }
.glame-progress-page .category-percentage,.glame-progress-page .activity-progress-percentage { color:#6948a5; font-weight:900; }
.glame-progress-page .progress-divider { height:1px; margin:25px 0; background:#eeeaf4; }
.glame-progress-page .progress-stat { display:inline-flex; align-items:center; gap:5px; margin:5px 7px 5px 0; padding:10px 13px; border:1px solid #ebe5f3; border-radius:12px; background:#faf9fd; color:#625b72; font-size:12px; font-weight:750; }
.glame-progress-page .activity-progress-info,.glame-progress-page .recent-activity-info { margin-top:7px; color:#898397; font-size:11px; line-height:1.6; }
.glame-progress-page .recent-title { margin:25px 0 10px; color:#30205f; font-size:17px; font-weight:900; }
.glame-progress-page .recent-activity-name,.glame-progress-page .activity-progress-name { color:#342c4b; font-weight:850; }
.glame-progress-page .badge-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:15px; }
.glame-progress-page .achievement-card { padding:20px !important; border:1px solid #e9e4f2 !important; border-radius:18px !important; background:#fcfbfe !important; box-shadow:none !important; }
.glame-progress-page .achievement-card.unlocked { border-color:#d9c9f4 !important; background:linear-gradient(145deg,#fff,#f7f1ff) !important; }
.glame-progress-page .badge-pill { display:inline-flex; align-items:center; margin:0 7px 9px 0; padding:8px 12px; border:1px solid #e8e2ef; border-radius:99px; background:#f8f6fb; color:#817a8e; font-size:11px; font-weight:800; }
.glame-progress-page .badge-pill.unlocked { border-color:#d9c9f4; background:#f1eaff; color:#5b3b91; }
.glame-progress-page .reset-card { margin-top:22px; padding:22px !important; border:1px solid #f1d8d3 !important; border-radius:20px !important; background:#fffafa !important; box-shadow:none !important; }
.glame-progress-page .reset-message { margin:0 0 18px; padding:13px 16px; border-radius:13px; font-weight:750; }
@media(max-width:900px){ .glame-progress-page .progress-container{padding-left:20px;padding-right:20px} .glame-progress-page .progress-quick-stats{grid-template-columns:repeat(2,minmax(0,1fr))} }
@media(max-width:600px){ .glame-progress-page .index-main-content{padding-top:88px!important} .glame-progress-page .progress-container{padding:5px 14px 34px} .glame-progress-page .progress-hero{min-height:0;padding:25px 22px;border-radius:22px;gap:14px} .glame-progress-page .progress-hero p{font-size:12px;line-height:1.55} .glame-progress-page .progress-hero-meta{margin-top:14px;font-size:10px} .glame-progress-page .progress-hero-score{flex-basis:88px;width:88px;height:88px} .glame-progress-page .progress-hero-score:before{inset:7px} .glame-progress-page .progress-score-inner strong{font-size:23px} .glame-progress-page .progress-score-inner span{font-size:7px} .glame-progress-page .progress-quick-stats{gap:9px;margin-bottom:17px} .glame-progress-page .progress-quick-stat{gap:9px;padding:12px 10px;border-radius:15px} .glame-progress-page .progress-quick-icon{width:36px;height:36px;flex-basis:36px;border-radius:11px;font-size:17px} .glame-progress-page .progress-quick-stat strong{font-size:20px} .glame-progress-page .progress-quick-stat div span{font-size:9px} .glame-progress-page .progress-card{padding:19px 16px!important;border-radius:19px!important;margin-bottom:17px!important} .glame-progress-page .progress-title,.glame-progress-page .badges-title{font-size:21px!important;margin-bottom:19px!important} .glame-progress-page .badge-grid{grid-template-columns:1fr} }
@media(max-width:380px){ .glame-progress-page .progress-hero{padding:20px 16px} .glame-progress-page .progress-hero-score{flex-basis:76px;width:76px;height:76px} .glame-progress-page .progress-score-inner strong{font-size:20px} .glame-progress-page .progress-quick-stat{padding:10px 8px} }


/* ================================================================
   FINAL SHARED GLAME STUDENT THEME
   Matched to the actual index.php design tokens and navigation.
   This block intentionally comes last to neutralize legacy styles.
================================================================ */
.glame-progress-page{
  --navy-900:#14233a;--navy-800:#1c304b;--navy-700:#294866;
  --teal-600:#1b7f7a;--teal-500:#218d87;--teal-400:#55bcae;--teal-100:#e4f4f1;
  --purple-500:#6f4bc4;--purple-100:#eee8fa;--gold-500:#e8a920;--gold-100:#fdf3d9;
  --blue-500:#2a7fc0;--blue-100:#e3f0fa;--red-600:#b64d4d;--red-100:#fdeeee;
  --bg:#f3f6fa;--surface:#fff;--surface-alt:#f7f9fb;--border:#dce5ee;
  --text:#17283f;--text-muted:#5c6b7e;--header-h:70px;--sidebar-w:268px;
  background:var(--bg)!important;color:var(--text)!important;
}
.glame-progress-page, .glame-progress-page body{background:var(--bg)!important;color:var(--text)!important}
.glame-progress-page .index-main-content{
  margin-left:var(--sidebar-w)!important;width:calc(100% - var(--sidebar-w))!important;
  min-height:100vh!important;padding:calc(var(--header-h) + 28px) 32px 56px!important;
  background:var(--bg)!important;box-sizing:border-box!important;
}
.glame-progress-page header.top-header{
  position:fixed!important;top:0!important;left:0!important;right:0!important;width:100%!important;
  height:var(--header-h)!important;min-height:var(--header-h)!important;box-sizing:border-box!important;
  padding:10px 24px!important;display:flex!important;align-items:center!important;justify-content:center!important;gap:0!important;
  font-family:Inter,"Segoe UI",Roboto,Arial,sans-serif!important;
  background:rgba(255,255,255,.96)!important;color:#172b43!important;
  border:0!important;border-bottom:1px solid #dbe5ec!important;border-radius:0!important;
  box-shadow:0 4px 18px rgba(23,40,63,.045)!important;
  -webkit-backdrop-filter:blur(12px)!important;backdrop-filter:blur(12px)!important;z-index:1200!important;
}
.glame-progress-page header.top-header .header-left{display:flex!important;align-items:center!important;gap:0!important;min-width:0!important}
.glame-progress-page header.top-header .brand{
  position:absolute!important;left:50%!important;top:50%!important;transform:translate(-50%,-50%)!important;
  display:flex!important;align-items:center!important;justify-content:center!important;gap:10px!important;
  min-width:0!important;max-width:calc(100% - 190px)!important;margin:0!important;text-align:center!important;
  text-decoration:none!important;
}
.glame-progress-page header.top-header .brand-logo{
  width:44px!important;height:44px!important;min-width:44px!important;flex:0 0 44px!important;
  padding:5px!important;box-sizing:border-box!important;border-radius:15px!important;
  background:#eef5f8!important;border:1px solid #d7e3ea!important;display:flex!important;
  align-items:center!important;justify-content:center!important;
}
.glame-progress-page header.top-header .brand-logo img{display:block!important;width:100%!important;height:100%!important;object-fit:contain!important}
.glame-progress-page header.top-header .brand-text{min-width:0!important;text-align:center!important}
.glame-progress-page header.top-header .brand-name{
  margin:0!important;font-size:22px!important;font-weight:850!important;letter-spacing:1.5px!important;line-height:1.2!important;
  color:transparent!important;background:linear-gradient(90deg,#1685d1,#218d87,#7b55cf)!important;
  -webkit-background-clip:text!important;background-clip:text!important;-webkit-text-fill-color:transparent!important;
}
.glame-progress-page header.top-header .brand-subtitle{
  display:block!important;margin-top:2px!important;font-size:10px!important;line-height:1.4!important;
  font-weight:700!important;letter-spacing:.7px!important;color:#718096!important;
  white-space:nowrap!important;overflow:hidden!important;text-overflow:ellipsis!important;
}
.glame-progress-page header.top-header .header-actions{
  position:absolute!important;top:50%!important;right:24px!important;transform:translateY(-50%)!important;
  display:flex!important;align-items:center!important;justify-content:flex-end!important;gap:9px!important;margin:0!important;
}
.glame-progress-page header.top-header .header-button{
  width:39px!important;height:39px!important;min-width:39px!important;min-height:39px!important;box-sizing:border-box!important;
  display:inline-flex!important;align-items:center!important;justify-content:center!important;padding:0!important;overflow:hidden!important;
  border:1px solid #dbe5ec!important;border-radius:13px!important;background:#f0f5f8!important;
  color:#172b43!important;font-size:19px!important;line-height:1!important;text-decoration:none!important;
  transition:background .2s ease,border-color .2s ease,transform .2s ease!important;
}
.glame-progress-page header.top-header .header-button:hover{background:#e5f4f1!important;border-color:#c7e6e0!important;transform:translateY(-1px)!important}
.glame-progress-page header.top-header .header-avatar,
.glame-progress-page header.top-header .header-profile-avatar,
.glame-progress-page header.top-header .avatar{
  width:42px!important;height:42px!important;min-width:42px!important;min-height:42px!important;box-sizing:border-box!important;
  display:inline-flex!important;align-items:center!important;justify-content:center!important;overflow:hidden!important;
  border:2px solid #d9e8eb!important;border-radius:50%!important;background:linear-gradient(135deg,#218d87,#6bc7b6)!important;
  color:#fff!important;font-size:16px!important;font-weight:800!important;text-decoration:none!important;
}
.glame-progress-page header.top-header .header-avatar img,
.glame-progress-page header.top-header .header-profile-avatar img,
.glame-progress-page header.top-header .avatar img{display:block!important;width:100%!important;height:100%!important;object-fit:cover!important}
.glame-progress-page .menu-button,
.glame-progress-page .index-menu-button,
.glame-progress-page button.topbar-menu-button{
  position:fixed!important;top:14px!important;left:16px!important;width:42px!important;height:42px!important;
  min-width:42px!important;min-height:42px!important;padding:0!important;display:flex!important;align-items:center!important;
  justify-content:center!important;box-sizing:border-box!important;border:1px solid rgba(23,43,67,.18)!important;
  border-radius:12px!important;background:linear-gradient(135deg,#d5eaf5 0%,#63c5b5 100%)!important;
  color:#172b43!important;font-size:23px!important;line-height:1!important;font-weight:800!important;
  box-shadow:0 4px 12px rgba(23,43,67,.18)!important;z-index:1210!important;cursor:pointer!important;
  transition:background .2s ease,box-shadow .2s ease!important;-webkit-tap-highlight-color:transparent;
}
.glame-progress-page .menu-button::after,.glame-progress-page .index-menu-button::after{content:"";position:absolute;inset:-4px}
.glame-progress-page .menu-button:hover,.glame-progress-page .index-menu-button:hover{
  color:#10263b!important;background:linear-gradient(135deg,#b9dfed 0%,#42b6a7 100%)!important;
  box-shadow:0 5px 14px rgba(23,43,67,.22)!important;transform:none!important;
}
.glame-progress-page .menu-button:focus-visible,.glame-progress-page .index-menu-button:focus-visible{
  outline:3px solid #55bcae!important;outline-offset:3px!important;
}
.glame-progress-page .index-sidebar{
  position:fixed!important;top:var(--header-h)!important;left:0!important;bottom:0!important;width:var(--sidebar-w)!important;
  display:flex!important;flex-direction:column!important;padding:20px 14px 16px!important;box-sizing:border-box!important;
  background:var(--surface)!important;border-right:1px solid var(--border)!important;overflow-y:auto!important;
  overscroll-behavior:contain!important;z-index:1100!important;box-shadow:none!important;
}
.glame-progress-page .index-sidebar .sidebar-title{
  margin:14px 12px 8px!important;font-size:10.5px!important;font-weight:800!important;letter-spacing:1.4px!important;
  color:#8493a4!important;text-transform:uppercase!important;
}
.glame-progress-page .index-sidebar .sidebar-title:first-child{margin-top:2px!important}
.glame-progress-page .index-sidebar .sidebar-link{
  display:flex!important;align-items:center!important;gap:12px!important;width:100%!important;min-height:46px!important;
  padding:10px 14px!important;margin:0 0 4px!important;box-sizing:border-box!important;border:0!important;border-radius:12px!important;
  background:transparent!important;color:#43566b!important;font-size:14.5px!important;font-weight:600!important;text-decoration:none!important;
  transition:background .15s,color .15s,transform .15s!important;
}
.glame-progress-page .index-sidebar .sidebar-link:hover{background:var(--teal-100)!important;color:var(--teal-600)!important;transform:translateX(2px)!important}
.glame-progress-page .index-sidebar .sidebar-link.active{
  background:linear-gradient(110deg,var(--navy-800),#315a70)!important;color:#fff!important;
  font-weight:700!important;box-shadow:0 5px 12px rgba(28,48,75,.18)!important;
}
.glame-progress-page .index-sidebar .sidebar-link.active *{color:#fff!important}
.glame-progress-page .index-sidebar .sidebar-link-icon{width:24px!important;flex:0 0 24px!important;text-align:center!important;font-size:18px!important}
.glame-progress-page .index-sidebar .sidebar-logout{
  display:flex!important;align-items:center!important;gap:10px!important;min-height:44px!important;margin-top:8px!important;
  padding:10px 14px!important;border-radius:12px!important;color:var(--red-600)!important;font-size:14px!important;font-weight:700!important;
  text-decoration:none!important;
}
.glame-progress-page .index-sidebar .sidebar-logout:hover{background:var(--red-100)!important}
.glame-progress-page .index-sidebar .sidebar-profile{margin-top:auto!important;padding-top:16px!important;border-top:1px solid var(--border)!important}
.glame-progress-page .index-sidebar .sidebar-profile-link{display:block!important;padding:10px!important;border-radius:14px!important;background:var(--surface-alt)!important;text-decoration:none!important}
.glame-progress-page .index-sidebar .sidebar-profile-link:hover{background:var(--teal-100)!important}
.glame-progress-page .index-sidebar .sidebar-avatar{background:linear-gradient(135deg,var(--teal-500),#6bc7b6)!important;color:#fff!important}
.glame-progress-page .index-sidebar .sidebar-user-info strong{color:var(--text)!important}
.glame-progress-page .index-sidebar .sidebar-user-info span{color:var(--text-muted)!important}
.glame-progress-page .index-sidebar-overlay{
  position:fixed!important;inset:var(--header-h) 0 0 0!important;display:block!important;z-index:1100!important;
  background:rgba(18,32,50,.42)!important;-webkit-backdrop-filter:blur(2px);backdrop-filter:blur(2px);
  opacity:0!important;pointer-events:none!important;transition:opacity .25s ease!important;
}
.glame-progress-page .index-sidebar-overlay.show{opacity:1!important;pointer-events:auto!important}

/* Bring the progress content into the same navy/teal/blue palette. */
.glame-progress-page .progress-hero{
  background:linear-gradient(120deg,#1c304b 0%,#294866 58%,#218d87 100%)!important;
  border:1px solid rgba(255,255,255,.16)!important;box-shadow:0 12px 28px rgba(28,48,75,.16)!important;
}
.glame-progress-page .progress-hero h1,.glame-progress-page .progress-hero p,
.glame-progress-page .progress-hero .progress-eyebrow,.glame-progress-page .progress-hero-meta{color:#fff!important}
.glame-progress-page .progress-hero-score{background:rgba(255,255,255,.14)!important;border-color:rgba(255,255,255,.5)!important}
.glame-progress-page .progress-quick-stat,.glame-progress-page .progress-card{
  background:#fff!important;border:1px solid var(--border)!important;box-shadow:0 2px 8px rgba(23,40,63,.06)!important;
}
.glame-progress-page .progress-quick-icon{background:var(--teal-100)!important;color:var(--teal-600)!important}
.glame-progress-page .progress-quick-stat strong,.glame-progress-page .progress-title,
.glame-progress-page .badges-title,.glame-progress-page .recent-title{color:var(--navy-800)!important}
.glame-progress-page .progress-fill,.glame-progress-page .category-fill{background:linear-gradient(90deg,var(--teal-600),var(--teal-400))!important}
.glame-progress-page .progress-track,.glame-progress-page .category-track{background:#e8eef3!important}
.glame-progress-page .category-percentage,.glame-progress-page .activity-progress-percentage{color:var(--teal-600)!important}
.glame-progress-page .achievement-card.unlocked{background:linear-gradient(145deg,#fff,#eaf6f4)!important;border-color:#cde8e3!important}
.glame-progress-page .badge-pill.unlocked{background:var(--teal-100)!important;border-color:#c7e6e0!important;color:var(--teal-600)!important}
.glame-progress-page .reset-card{border-color:#f0d7d3!important}

@media(min-width:961px){
 /* Sidebar is permanently visible on desktop, so there is nothing for the menu button to toggle. */
 .glame-progress-page .menu-button,.glame-progress-page .index-menu-button{display:none!important}
}
@media(max-width:960px){
 .glame-progress-page .index-main-content{margin-left:0!important;width:100%!important;padding:calc(var(--header-h) + 22px) 22px 44px!important}
 /* ---- Mobile sidebar (matches the lessons.php off-canvas sidebar) ---- */
 .glame-progress-page .index-sidebar{
  top:var(--header-h)!important;bottom:auto!important;left:0!important;width:min(300px,84vw)!important;max-width:none!important;
  height:calc(100vh - var(--header-h))!important;height:calc(100dvh - var(--header-h))!important;
  display:block!important;padding:22px 16px 26px!important;overflow-y:auto!important;overscroll-behavior:contain!important;
  -webkit-overflow-scrolling:touch;font-family:Inter,"Segoe UI",Roboto,Arial,sans-serif!important;
  background:#fff!important;color:#17283f!important;border-right:1px solid #dce5ee!important;border-radius:0 18px 0 0!important;
  box-shadow:12px 0 32px rgba(23,40,63,.08)!important;z-index:1150!important;
  transform:translateX(-105%)!important;visibility:hidden!important;
  transition:transform .28s ease,visibility .28s ease!important;
 }
 .glame-progress-page .index-sidebar.open{transform:translateX(0)!important;visibility:visible!important}
 .glame-progress-page .index-sidebar .sidebar-title,
 .glame-progress-page .index-sidebar .sidebar-title:first-child{margin:10px 12px 12px!important;font-size:10px!important;letter-spacing:1.4px!important;color:#8493a4!important}
 .glame-progress-page .index-sidebar .sidebar-link{
  min-height:46px!important;padding:12px 14px!important;margin:0 0 5px!important;gap:12px!important;
  font-size:13px!important;font-weight:650!important;color:#475a70!important;
  border:1px solid transparent!important;border-radius:11px!important;background:transparent!important;
  transition:all .2s ease!important;
 }
 .glame-progress-page .index-sidebar .sidebar-link:hover{
  color:#218d87!important;background:#eef8f6!important;border-color:#d9efea!important;transform:translateX(2px)!important;
 }
 .glame-progress-page .index-sidebar .sidebar-link.active{
  color:#fff!important;background:linear-gradient(110deg,#1c304b,#315a70)!important;border-color:transparent!important;
  font-weight:650!important;box-shadow:0 5px 12px rgba(28,48,75,.15)!important;
 }
 .glame-progress-page .index-sidebar .sidebar-link-icon{width:25px!important;flex:0 0 25px!important;font-size:17px!important;text-align:center!important}
 .glame-progress-page .index-sidebar .sidebar-logout{
  min-height:0!important;margin-top:8px!important;padding:10px 12px!important;gap:10px!important;
  font-size:14px!important;font-weight:600!important;color:#b64d4d!important;
  border:1px solid transparent!important;border-radius:10px!important;
 }
 .glame-progress-page .index-sidebar .sidebar-logout:hover{background:#fff1f0!important;border-color:#f8dedd!important}
 .glame-progress-page .index-sidebar .sidebar-profile{margin-top:28px!important;padding-top:18px!important;border-top:1px solid #e9eef3!important}
 .glame-progress-page .index-sidebar .sidebar-profile-link{display:block!important;padding:0!important;background:transparent!important;border-radius:14px!important}
 .glame-progress-page .index-sidebar .sidebar-profile-link:hover{background:transparent!important}
 .glame-progress-page .index-sidebar .sidebar-profile-user{display:flex!important;align-items:center!important;gap:10px!important;margin-top:8px!important;padding:12px!important;background:#f7f9fb!important;border-radius:12px!important}
 .glame-progress-page .index-sidebar .sidebar-profile-link:hover .sidebar-profile-user{background:#eefaf8!important}
 .glame-progress-page .index-sidebar .sidebar-avatar{
  width:42px!important;height:42px!important;flex:0 0 auto!important;display:inline-flex!important;align-items:center!important;justify-content:center!important;
  overflow:hidden!important;font-size:16px!important;font-weight:800!important;color:#218d87!important;
  background:linear-gradient(135deg,#e6f6f2,#e9f0f8)!important;border:1px solid #d6e8e5!important;border-radius:50%!important;
 }
 .glame-progress-page .index-sidebar .sidebar-avatar img{display:block!important;width:100%!important;height:100%!important;object-fit:cover!important}
 .glame-progress-page .index-sidebar .sidebar-user-info{min-width:0!important}
 .glame-progress-page .index-sidebar .sidebar-user-info strong{font-size:14px!important;overflow-wrap:anywhere!important}
 .glame-progress-page .index-sidebar .sidebar-user-info span{font-size:12px!important}
}
@media(max-width:700px){
 .glame-progress-page .index-main-content{padding:calc(var(--header-h) + 16px) 14px 36px!important}
}
@media(max-width:650px){
 .glame-progress-page{--header-h:66px}
 .glame-progress-page header.top-header{padding:8px 10px 8px 60px!important}
 .glame-progress-page header.top-header .brand{
  left:60px!important;right:auto!important;top:50%!important;transform:translateY(-50%)!important;
  justify-content:flex-start!important;gap:7px!important;max-width:calc(100% - 160px)!important;
 }
 .glame-progress-page header.top-header .brand-logo{width:37px!important;height:37px!important;min-width:37px!important;flex-basis:37px!important;padding:4px!important;border-radius:12px!important}
 .glame-progress-page header.top-header .brand-name{font-size:17px!important}
 .glame-progress-page header.top-header .brand-subtitle{font-size:8px!important;letter-spacing:.35px!important;max-width:190px!important}
 .glame-progress-page header.top-header .header-actions{right:9px!important;gap:5px!important}
 .glame-progress-page header.top-header .header-button{width:34px!important;height:34px!important;min-width:34px!important;min-height:34px!important;border-radius:10px!important;font-size:15px!important}
 .glame-progress-page header.top-header .header-avatar,
 .glame-progress-page header.top-header .header-profile-avatar,
 .glame-progress-page header.top-header .avatar{width:34px!important;height:34px!important;min-width:34px!important;min-height:34px!important;font-size:14px!important}
 .glame-progress-page .menu-button,.glame-progress-page .index-menu-button{top:12px!important;left:10px!important;width:38px!important;height:38px!important;min-width:38px!important;min-height:38px!important;font-size:22px!important}
}
@media(max-width:380px){
 .glame-progress-page header.top-header .brand-subtitle{display:none!important}
 .glame-progress-page header.top-header .brand-name{font-size:15px!important}
 .glame-progress-page header.top-header .header-actions{right:6px!important}
 .glame-progress-page header.top-header .header-button,
 .glame-progress-page header.top-header .header-avatar,
 .glame-progress-page header.top-header .header-profile-avatar,
 .glame-progress-page header.top-header .avatar{width:30px!important;height:30px!important;min-width:30px!important;min-height:30px!important}
}

</style>

<style id="glame-progress-layout-polish">
/* Compact dashboard layout: clearer hierarchy, less vertical scrolling. */
.glame-progress-page .index-main-content{padding:88px 24px 36px!important;background:#f4f7f8!important}
.glame-progress-page .progress-container{max-width:1180px!important;width:100%!important;margin:0 auto!important;padding:8px 0 30px!important}
.glame-progress-page .progress-hero{min-height:150px!important;padding:24px 30px!important;margin-bottom:14px!important;border-radius:20px!important}
.glame-progress-page .progress-hero h1{font-size:clamp(25px,2.8vw,34px)!important}
.glame-progress-page .progress-hero p{font-size:13px!important;line-height:1.5!important}
.glame-progress-page .progress-hero-score{width:108px!important;height:108px!important;flex-basis:108px!important}
.glame-progress-page .progress-score-inner strong{font-size:27px!important}
.glame-progress-page .progress-quick-stats{display:grid!important;grid-template-columns:repeat(4,minmax(0,1fr))!important;gap:12px!important;margin:0 0 14px!important}
.glame-progress-page .progress-quick-stat{min-height:76px!important;padding:12px 14px!important;border-radius:15px!important;gap:10px!important}
.glame-progress-page .progress-quick-icon{width:36px!important;height:36px!important;flex:0 0 36px!important;font-size:17px!important;border-radius:11px!important}
.glame-progress-page .progress-quick-stat strong{font-size:21px!important}
.glame-progress-page .progress-card{padding:22px 24px!important;margin:0 0 14px!important;border-radius:18px!important}
.glame-progress-page .progress-main-card{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;column-gap:26px!important;row-gap:4px!important;align-items:start!important}
.glame-progress-page .progress-main-card > .progress-title,
.glame-progress-page .progress-main-card > .progress-section-title,
.glame-progress-page .progress-main-card > .progress-label-row,
.glame-progress-page .progress-main-card > .progress-bar,
.glame-progress-page .progress-main-card > .student-title,
.glame-progress-page .progress-main-card > .recent-title,
.glame-progress-page .progress-main-card > .progress-divider,
.glame-progress-page .progress-main-card > .recent-empty{grid-column:1/-1!important}
.glame-progress-page .progress-title,.glame-progress-page .badges-title{font-size:21px!important;margin:0 0 12px!important}
.glame-progress-page .progress-section-title{font-size:14px!important;margin:12px 0 8px!important}
.glame-progress-page .category-item,.glame-progress-page .student-progress-item,.glame-progress-page .activity-progress-item,.glame-progress-page .recent-activity-item{min-width:0!important;padding:9px 0!important;margin:0!important}
.glame-progress-page .category-name,.glame-progress-page .student-progress-label,.glame-progress-page .activity-progress-header{font-size:12px!important}
.glame-progress-page .category-bar,.glame-progress-page .progress-bar{height:8px!important;margin-top:6px!important}
.glame-progress-page .progress-divider{margin:12px 0!important}
.glame-progress-page .badge-grid{display:grid!important;grid-template-columns:repeat(4,minmax(0,1fr))!important;gap:10px!important}
.glame-progress-page .badge-list{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:9px!important}
.glame-progress-page .badge-pill{min-width:0!important;padding:10px!important;text-align:center!important;font-size:12px!important}
.glame-progress-page .reset-card{margin-top:14px!important;padding:16px 20px!important}
@media(max-width:900px){.glame-progress-page .progress-quick-stats{grid-template-columns:repeat(2,minmax(0,1fr))!important}.glame-progress-page .badge-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important}.glame-progress-page .badge-list{grid-template-columns:repeat(2,minmax(0,1fr))!important}}
@media(max-width:640px){.glame-progress-page .index-main-content{padding:82px 12px 24px!important}.glame-progress-page .progress-container{padding:4px 0 20px!important}.glame-progress-page .progress-hero{min-height:0!important;padding:19px!important;gap:12px!important}.glame-progress-page .progress-hero-score{width:78px!important;height:78px!important;flex-basis:78px!important}.glame-progress-page .progress-score-inner strong{font-size:21px!important}.glame-progress-page .progress-quick-stats{gap:8px!important}.glame-progress-page .progress-quick-stat{padding:10px!important;min-height:68px!important}.glame-progress-page .progress-card{padding:17px 14px!important}.glame-progress-page .progress-main-card{grid-template-columns:minmax(0,1fr)!important;column-gap:0!important}.glame-progress-page .progress-main-card > *{grid-column:1!important}.glame-progress-page .badge-grid,.glame-progress-page .badge-list{grid-template-columns:repeat(2,minmax(0,1fr))!important}}
@media(max-width:380px){.glame-progress-page .progress-quick-stat{gap:7px!important}.glame-progress-page .progress-quick-stat strong{font-size:18px!important}.glame-progress-page .progress-quick-icon{width:31px!important;height:31px!important;flex-basis:31px!important}}
</style>

</head>


<body class="glame-progress-page">


<!-- =========================================================
     HEADER
========================================================= -->

<header class="top-header">
    <div class="header-left">
        <button class="menu-button" id="indexMenuButton" type="button" aria-label="Open navigation menu" aria-controls="indexSidebar" aria-expanded="false" onclick="toggleIndexSidebar()">☰</button>

        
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
        <a href="profile.php" class="avatar header-avatar header-profile-avatar" title="View profile settings" aria-label="Open your profile settings">
            <?php if (!empty($userProfilePic)): ?>
                <img src="<?= htmlspecialchars((string)$userProfilePic, ENT_QUOTES, 'UTF-8') ?>" alt="Your profile photo">
            <?php else: ?>
                <?= htmlspecialchars((string)($profileInitial ?? strtoupper(substr(trim((string)($userName ?? 'Student')), 0, 1)) ?: 'S'), ENT_QUOTES, 'UTF-8') ?>
            <?php endif; ?>
        </a>
    </div>
</header>


<!-- =========================================================
     SIDEBAR
========================================================= -->

<aside class="index-sidebar" id="indexSidebar" aria-label="Student navigation">
    <div class="sidebar-title">STUDENT LEARNING</div>
    <a class="sidebar-link " href="index.php?page=home"><span class="sidebar-link-icon">🏠</span><span>Home</span></a>
    <a class="sidebar-link " href="games.php"><span class="sidebar-link-icon">🎮</span><span>Games</span></a>
    <a class="sidebar-link " href="lessons.php"><span class="sidebar-link-icon">📚</span><span>Lessons</span></a>
    <a class="sidebar-link " href="activities.php"><span class="sidebar-link-icon">📝</span><span>Activities</span></a>
    <a class="sidebar-link " href="measure.php"><span class="sidebar-link-icon">📏</span><span>Measure</span></a>
    <a class="sidebar-link " href="investigate.php"><span class="sidebar-link-icon">🔎</span><span>Explore</span></a>

    <div class="sidebar-title">ACCOUNT</div>
    <a class="sidebar-link active" href="progress.php"><span class="sidebar-link-icon">📊</span><span>My Progress</span></a>
    <a class="sidebar-link " href="index.php?page=settings"><span class="sidebar-link-icon">⚙️</span><span>Settings</span></a>
    <a class="sidebar-logout" href="logout.php" onclick="return showLogoutConfirmation(event, this);"><span aria-hidden="true">↪</span><span>Logout</span></a>

    <div class="sidebar-profile">
        <a href="profile.php" class="sidebar-profile-link" aria-label="Open your profile settings" title="View profile settings">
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
     SIDEBAR OVERLAY
========================================================= -->

<div
    class="index-sidebar-overlay"
    id="indexSidebarOverlay"
    onclick="closeIndexSidebar()"
></div>


<!-- =========================================================
     MAIN CONTENT
========================================================= -->

<main class="index-main-content">

    <div class="progress-container">

        <section class="progress-hero" aria-label="Progress overview">
            <div class="progress-hero-copy">
                <span class="progress-eyebrow">YOUR LEARNING JOURNEY</span>
                <h1>My Progress</h1>
                <p>See what you have completed, celebrate your achievements, and keep building your science skills.</p>
                <div class="progress-hero-meta">
                    <span class="progress-meta-dot"></span> Your GLAME learning summary
                </div>
            </div>
            <div class="progress-hero-score" style="--progress-value: <?= max(0, min(100, (float)$overallProgress)) ?>%;">
                <div class="progress-score-inner">
                    <strong><?= number_format($overallProgress, 0) ?>%</strong>
                    <span>OVERALL</span>
                </div>
            </div>
            <div class="progress-hero-decoration progress-hero-decoration-one"></div>
            <div class="progress-hero-decoration progress-hero-decoration-two"></div>
        </section>

        <section class="progress-quick-stats" aria-label="Learning activity summary">
            <article class="progress-quick-stat">
                <span class="progress-quick-icon lessons-icon">📚</span>
                <div><strong><?= (int)$lessonCompletedCount ?><small>/8</small></strong><span>Lessons completed</span></div>
            </article>
            <article class="progress-quick-stat">
                <span class="progress-quick-icon games-icon">🎮</span>
                <div><strong><?= (int)$gamesCompleted ?><small>/8</small></strong><span>Games completed</span></div>
            </article>
            <article class="progress-quick-stat">
                <span class="progress-quick-icon measure-icon">📏</span>
                <div><strong><?= (int)$measureCompletedCount ?><small>/8</small></strong><span>Measure sessions</span></div>
            </article>
            <article class="progress-quick-stat">
                <span class="progress-quick-icon explore-icon">🔎</span>
                <div><strong><?= (int)$investigationsCompleted ?><small>/8</small></strong><span>Investigations</span></div>
            </article>
        </section>

        <?php if (
            isset($_GET["reset"]) &&
            $_GET["reset"] === "success"
        ): ?>

            <div class="reset-message reset-success">
                Progress has been successfully reset.
            </div>

        <?php elseif (
            isset($_GET["reset"]) &&
            $_GET["reset"] === "error"
        ): ?>

            <div class="reset-message reset-error">
                Unable to reset progress. Please try again.
            </div>

        <?php endif; ?>


        <!-- =====================================================
             MY PROGRESS
        ====================================================== -->

        <section class="progress-card progress-main-card">

            <h2 class="progress-title">
                📈 My Progress
            </h2>


            <!-- OVERALL -->

            <h3 class="progress-section-title">
                Overall Progress
            </h3>


            <div class="progress-label-row">

                <span>
                    Core GLAME learning paths
                </span>

                <span class="percentage">
                    <?= number_format($overallProgress, 0) ?>%
                </span>

            </div>


            <div class="progress-bar">

                <div
                    class="progress-fill"
                    style="width: <?= $overallProgress ?>%;"
                ></div>

            </div>


            <!-- MEASUREMENT CATEGORIES -->

            <h3 class="progress-section-title">
                GLAME Learning Progress
            </h3>


            <!-- LENGTH -->

            <div class="category-item">

                <div class="category-name">

                    <span class="category-name-left">
                        📏 Length
                    </span>

                    <span class="category-percentage">
                        <?= number_format($lengthProgress, 0) ?>%
                    </span>

                </div>

                <div class="category-bar">

                    <div
                        class="category-fill"
                        style="width: <?= $lengthProgress ?>%;"
                    ></div>

                </div>

            </div>


            <!-- MASS -->

            <div class="category-item">

                <div class="category-name">

                    <span class="category-name-left">
                        ⚖️ Mass
                    </span>

                    <span class="category-percentage">
                        <?= number_format($massProgress, 0) ?>%
                    </span>

                </div>

                <div class="category-bar">

                    <div
                        class="category-fill"
                        style="width: <?= $massProgress ?>%;"
                    ></div>

                </div>

            </div>


            <!-- VOLUME -->

            <div class="category-item">

                <div class="category-name">

                    <span class="category-name-left">
                        🧪 Volume
                    </span>

                    <span class="category-percentage">
                        <?= number_format($volumeProgress, 0) ?>%
                    </span>

                </div>

                <div class="category-bar">

                    <div
                        class="category-fill"
                        style="width: <?= $volumeProgress ?>%;"
                    ></div>

                </div>

            </div>


            <!-- TEMPERATURE -->

            <div class="category-item">

                <div class="category-name">

                    <span class="category-name-left">
                        🌡️ Temperature
                    </span>

                    <span class="category-percentage">
                        <?= number_format($temperatureProgress, 0) ?>%
                    </span>

                </div>

                <div class="category-bar">

                    <div
                        class="category-fill"
                        style="width: <?= $temperatureProgress ?>%;"
                    ></div>

                </div>

            </div>


            <!-- TIME -->

            <div class="category-item">

                <div class="category-name">

                    <span class="category-name-left">
                        ⏰ Time
                    </span>

                    <span class="category-percentage">
                        <?= number_format($timeProgress, 0) ?>%
                    </span>

                </div>

                <div class="category-bar">

                    <div
                        class="category-fill"
                        style="width: <?= $timeProgress ?>%;"
                    ></div>

                </div>

            </div>


            <!-- ANGLE -->

            <div class="category-item">

                <div class="category-name">

                    <span class="category-name-left">
                        🔬 Investigate
                    </span>

                    <span class="category-percentage">
                        <?= number_format($angleProgress, 0) ?>%
                    </span>

                </div>

                <div class="category-bar">

                    <div
                        class="category-fill"
                        style="width: <?= $angleProgress ?>%;"
                    ></div>

                </div>

            </div>


            <div class="progress-divider"></div>


            <!-- =================================================
                 STUDENT
            ================================================== -->

            <h3 class="student-title">
                🧑‍🎓 Student
            </h3>


            <div class="student-progress-item">

                <div class="student-progress-label">
                    Standard Units —
                    <?= number_format($standardUnitsProgress, 0) ?>%
                </div>

                <div class="category-bar">

                    <div
                        class="category-fill"
                        style="width: <?= $standardUnitsProgress ?>%;"
                    ></div>

                </div>

            </div>


            <div class="student-progress-item">

                <div class="student-progress-label">
                    Measuring Tools —
                    <?= number_format($measuringToolsProgress, 0) ?>%
                </div>

                <div class="category-bar">

                    <div
                        class="category-fill"
                        style="width: <?= $measuringToolsProgress ?>%;"
                    ></div>

                </div>

            </div>


            <div class="student-progress-item">

                <div class="student-progress-label">
                    Accurate Measurement —
                    <?= number_format($accurateMeasurementProgress, 0) ?>%
                </div>

                <div class="category-bar">

                    <div
                        class="category-fill"
                        style="width: <?= $accurateMeasurementProgress ?>%;"
                    ></div>

                </div>

            </div>


            <div class="student-progress-item">

                <div class="student-progress-label">
                    Data Organization —
                    <?= number_format($dataOrganizationProgress, 0) ?>%
                </div>

                <div class="category-bar">

                    <div
                        class="category-fill"
                        style="width: <?= $dataOrganizationProgress ?>%;"
                    ></div>

                </div>

            </div>


            <!-- =================================================
                 ACTIVITIES FROM DATABASE
            ================================================== -->

            <div class="progress-divider"></div>

            <h3 class="progress-section-title">
                📝 Saved Games, Activities, and Investigations
            </h3>


            <?php if (empty($activityProgress)): ?>

                <div class="recent-empty">
                    No activities completed yet. Try an activity!
                </div>

            <?php else: ?>

                <?php foreach (
                    $activityProgress
                    as $activity
                ): ?>

                    <?php

                    $bestScore =
                        max(
                            0,
                            (int)$activity["best_score"]
                        );


                    $totalQuestions =
                        max(
                            1,
                            (int)$activity["total_questions"]
                        );


                    $bestPercentage =
                        min(
                            100,
                            max(
                                0,
                                (float)$activity["best_percentage"]
                            )
                        );


                    $attempts =
                        max(
                            0,
                            (int)$activity["attempts"]
                        );

                    ?>

                    <div class="activity-progress-item">

                        <div class="activity-progress-header">

                            <span class="activity-progress-name">

                                <?= htmlspecialchars(
                                    $activity["activity_name"]
                                ) ?>

                            </span>


                            <span class="activity-progress-percentage">

                                <?= number_format(
                                    $bestPercentage,
                                    0
                                ) ?>%

                            </span>

                        </div>


                        <div class="category-bar">

                            <div
                                class="category-fill"
                                style="width: <?= $bestPercentage ?>%;"
                            ></div>

                        </div>


                        <div class="activity-progress-info">

                            Best Score:
                            <?= $bestScore ?>/<?= $totalQuestions ?>

                            &nbsp; • &nbsp;

                            Attempts:
                            <?= $attempts ?>


                            <?php if (
                                !empty(
                                    $activity["last_completed"]
                                )
                            ): ?>

                                &nbsp; • &nbsp;

                                Last:
                                <?= htmlspecialchars(
                                    date(
                                        "M d, Y h:i A",
                                        strtotime(
                                            $activity["last_completed"]
                                        )
                                    )
                                ) ?>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>


            <!-- =================================================
                 ACTIVITY STATISTICS
            ================================================== -->

            <div class="progress-divider"></div>


            <div class="progress-stat">

                Activities completed:

                <?= $completedActivities ?>

                /
                <?= $activityBestTotal ?>

            </div>


            <div class="progress-stat">

                Activity attempts:

                <?= $totalActivityAttempts ?>

            </div>


            <div class="progress-stat">

                Activity progress:

                <?= number_format(
                    $activityOverallProgress,
                    0
                ) ?>%

            </div>


            <!-- =================================================
                 VERIFIED GLAME MODULE COUNTS
            ================================================== -->

            <div class="progress-stat">Lessons completed: <?= (int)$lessonCompletedCount ?>/8</div>
            <div class="progress-stat">Measure sessions completed: <?= (int)$measureCompletedCount ?>/8</div>
            <div class="progress-stat">Games completed: <?= (int)$gamesCompleted ?>/8</div>
            <div class="progress-stat">Investigations submitted: <?= (int)$investigationsCompleted ?>/8</div>

            <div class="progress-stat">
                Best teacher activity score: <?= (int)$quizHighScore ?>/<?= (int)$quizTotal ?>
            </div>

            <div class="progress-stat">
                Total points earned: <?= (int)$totalPoints ?>
            </div>


            <!-- =================================================
                 RECENT ACTIVITIES
            ================================================== -->

            <div class="recent-title">
                Recent activities
            </div>


            <?php if (empty($recentActivities)): ?>

                <div class="recent-empty">
                    Nothing yet — try an activity!
                </div>

            <?php else: ?>

                <?php foreach (
                    $recentActivities
                    as $activity
                ): ?>

                    <div class="recent-activity-item">

                        <div class="recent-activity-name">

                            <?= htmlspecialchars(
                                $activity["activity_name"]
                            ) ?>

                        </div>


                        <div class="recent-activity-info">

                            <?php if (
                                $activity["score"] !== null &&
                                $activity["total_score"] !== null
                            ): ?>

                                Score:

                                <?= (int)$activity["score"] ?>

                                /

                                <?= (int)$activity["total_score"] ?>

                            <?php endif; ?>


                            <?php if (
                                isset(
                                    $activity["percentage"]
                                ) &&
                                $activity["percentage"] !== null
                            ): ?>

                                <?php if (
                                    $activity["score"] !== null
                                ): ?>

                                    &nbsp; • &nbsp;

                                <?php endif; ?>

                                <?= number_format(
                                    (float)$activity["percentage"],
                                    0
                                ) ?>%

                            <?php endif; ?>


                            <?php if (
                                $activity["points_earned"] !== null &&
                                (int)$activity["points_earned"] > 0
                            ): ?>

                                &nbsp; • &nbsp;

                                +<?= (int)$activity["points_earned"] ?>

                                points

                            <?php endif; ?>


                            <?php if (
                                !empty(
                                    $activity["completed_at"]
                                )
                            ): ?>

                                &nbsp; • &nbsp;

                                <?= htmlspecialchars(
                                    date(
                                        "M d, Y h:i A",
                                        strtotime(
                                            $activity["completed_at"]
                                        )
                                    )
                                ) ?>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </section>


        <!-- =====================================================
             BADGES
        ====================================================== -->

        <section class="progress-card progress-badges-card">

            <h2 class="badges-title">
                🏅 Badges
            </h2>


            <div class="badge-list">

                <span
                    class="badge-pill <?= !empty($measurementBeginner["unlocked"]) ? "unlocked" : "" ?>"
                >

                    <?= htmlspecialchars(
                        $measurementBeginner["badge_icon"]
                    ) ?>

                    <?= htmlspecialchars(
                        $measurementBeginner["badge_name"]
                    ) ?>

                </span>


                <span
                    class="badge-pill <?= !empty($unitMaster["unlocked"]) ? "unlocked" : "" ?>"
                >

                    <?= htmlspecialchars(
                        $unitMaster["badge_icon"]
                    ) ?>

                    <?= htmlspecialchars(
                        $unitMaster["badge_name"]
                    ) ?>

                </span>


                <span
                    class="badge-pill <?= !empty($dataOrganizer["unlocked"]) ? "unlocked" : "" ?>"
                >

                    <?= htmlspecialchars(
                        $dataOrganizer["badge_icon"]
                    ) ?>

                    <?= htmlspecialchars(
                        $dataOrganizer["badge_name"]
                    ) ?>

                </span>


                <span
                    class="badge-pill <?= !empty($scienceInvestigator["unlocked"]) ? "unlocked" : "" ?>"
                >

                    <?= htmlspecialchars(
                        $scienceInvestigator["badge_icon"]
                    ) ?>

                    <?= htmlspecialchars(
                        $scienceInvestigator["badge_name"]
                    ) ?>

                </span>

            </div>


            <div class="badge-grid">


                <!-- MEASUREMENT EXPLORER -->

                <div
                    class="achievement-card <?= !empty($measurementExplorer["unlocked"]) ? "unlocked" : "" ?>"
                >

                    <div class="achievement-title">

                        <?= htmlspecialchars(
                            $measurementExplorer["badge_icon"]
                        ) ?>

                        <?= htmlspecialchars(
                            $measurementExplorer["badge_name"]
                        ) ?>

                    </div>


                    <div class="achievement-description">

                        <?= htmlspecialchars(
                            $measurementExplorer["description"]
                        ) ?>

                    </div>


                    <div class="achievement-status">

                        <?php if (
                            !empty(
                                $measurementExplorer["unlocked"]
                            )
                        ): ?>

                            ✓ Unlocked

                        <?php else: ?>

                            🔒 Locked

                        <?php endif; ?>

                    </div>

                </div>


                <!-- LAB INVESTIGATOR -->

                <div
                    class="achievement-card <?= !empty($labInvestigator["unlocked"]) ? "unlocked" : "" ?>"
                >

                    <div class="achievement-title">

                        <?= htmlspecialchars(
                            $labInvestigator["badge_icon"]
                        ) ?>

                        <?= htmlspecialchars(
                            $labInvestigator["badge_name"]
                        ) ?>

                    </div>


                    <div class="achievement-description">

                        <?= htmlspecialchars(
                            $labInvestigator["description"]
                        ) ?>

                    </div>


                    <div class="achievement-status">

                        <?php if (
                            !empty(
                                $labInvestigator["unlocked"]
                            )
                        ): ?>

                            ✓ Unlocked

                        <?php else: ?>

                            🔒 Locked

                        <?php endif; ?>

                    </div>

                </div>


                <!-- GAME MASTER -->

                <div
                    class="achievement-card <?= !empty($gameMaster["unlocked"]) ? "unlocked" : "" ?>"
                >

                    <div class="achievement-title">

                        <?= htmlspecialchars(
                            $gameMaster["badge_icon"]
                        ) ?>

                        <?= htmlspecialchars(
                            $gameMaster["badge_name"]
                        ) ?>

                    </div>


                    <div class="achievement-description">

                        <?= htmlspecialchars(
                            $gameMaster["description"]
                        ) ?>

                    </div>


                    <div class="achievement-status">

                        <?php if (
                            !empty(
                                $gameMaster["unlocked"]
                            )
                        ): ?>

                            ✓ Unlocked

                        <?php else: ?>

                            🔒 Locked

                        <?php endif; ?>

                    </div>

                </div>


                <!-- LEARNING EXPLORER -->

                <div
                    class="achievement-card <?= !empty($learningExplorer["unlocked"]) ? "unlocked" : "" ?>"
                >

                    <div class="achievement-title">

                        <?= htmlspecialchars(
                            $learningExplorer["badge_icon"]
                        ) ?>

                        <?= htmlspecialchars(
                            $learningExplorer["badge_name"]
                        ) ?>

                    </div>


                    <div class="achievement-description">

                        <?= htmlspecialchars(
                            $learningExplorer["description"]
                        ) ?>

                    </div>


                    <div class="achievement-status">

                        <?php if (
                            !empty(
                                $learningExplorer["unlocked"]
                            )
                        ): ?>

                            ✓ Unlocked

                        <?php else: ?>

                            🔒 Locked

                        <?php endif; ?>

                    </div>

                </div>


            </div>

        </section>


        <!-- =====================================================
             RESET PROGRESS
        ====================================================== -->

        <section class="reset-card">

            <form
                method="POST"
                action="progress.php"
                id="resetProgressForm"
            >

                <input
                    type="hidden"
                    name="reset_progress"
                    value="1"
                >

                <button
                    type="submit"
                    class="reset-button"
                >
                    Reset Progress
                </button>

            </form>

        </section>


    </div>

</main>


<!-- =========================================================
     APP JS
========================================================= -->

<script>
/* ===== INLINED FROM assets/js/app.js ===== */

</script>


<script>

/* =========================================================
   SIDEBAR
========================================================= */

function setIndexSidebarState(shouldOpen) {

    const sidebar = document.getElementById("indexSidebar");
    const overlay = document.getElementById("indexSidebarOverlay");
    const button  = document.getElementById("indexMenuButton");

    if (!sidebar || !overlay) {
        return;
    }

    sidebar.classList.toggle("open", shouldOpen);
    overlay.classList.toggle("show", shouldOpen);

    if (button) {
        button.setAttribute("aria-expanded", shouldOpen ? "true" : "false");
        button.setAttribute("aria-label", shouldOpen ? "Close navigation menu" : "Open navigation menu");
        button.textContent = shouldOpen ? "×" : "☰";
    }

    /* Lock page scroll only while the mobile sidebar is open. */
    document.body.style.overflow = shouldOpen && window.innerWidth <= 960 ? "hidden" : "";

}

function toggleIndexSidebar() {

    const sidebar = document.getElementById("indexSidebar");

    if (!sidebar) {
        return;
    }

    setIndexSidebarState(!sidebar.classList.contains("open"));

}


/* =========================================================
   CLOSE SIDEBAR
========================================================= */

function closeIndexSidebar() {

    setIndexSidebarState(false);

}


/* =========================================================
   CLOSE SIDEBAR AFTER LINK CLICK
========================================================= */

document
    .querySelectorAll(
        ".index-sidebar .sidebar-link, .index-sidebar .sidebar-logout, .index-sidebar .sidebar-profile-link"
    )
    .forEach(
        function(link) {

            link.addEventListener(
                "click",
                function() {

                    closeIndexSidebar();

                }
            );

        }
    );


/* =========================================================
   ESC KEY
========================================================= */

document.addEventListener(
    "keydown",
    function(event) {

        if (
            event.key === "Escape"
        ) {

            closeIndexSidebar();

        }

    }
);


/* =========================================================
   WINDOW RESIZE
========================================================= */

window.addEventListener(
    "resize",
    function() {

        if (
            window.innerWidth > 960
        ) {

            closeIndexSidebar();

        }

    }
);


/* =========================================================
   RESET CONFIRMATION
========================================================= */

document
    .getElementById(
        "resetProgressForm"
    )
    ?.addEventListener(
        "submit",
        function(event) {

            const confirmed =
                confirm(
                    "Are you sure you want to reset your progress? This action cannot be undone."
                );


            if (!confirmed) {

                event.preventDefault();

            }

        }
    );

</script>
<?php if (isset($_GET['reset']) && $_GET['reset'] === 'success'): ?>
<script>
try { localStorage.removeItem('glame.v1.measureprogress'); localStorage.removeItem('glame.v1.measurelog'); } catch (e) {}
</script>
<?php endif; ?>

<script src="glame-voice.js?v=1.3" defer></script>

<style id="glame-progress-professional-layout">
/* GLAME Progress: spacious dashboard layout with compact, independent sections. */
.glame-progress-page .index-main-content{padding-left:clamp(14px,2vw,32px)!important;padding-right:clamp(14px,2vw,32px)!important}
.glame-progress-page .progress-container{width:100%!important;max-width:1500px!important;margin:0 auto!important;padding:4px 0 28px!important;min-width:0!important}
.glame-progress-page .progress-hero{min-height:148px!important;padding:23px clamp(18px,2.5vw,32px)!important;margin-bottom:14px!important;border-radius:19px!important}
.glame-progress-page .progress-hero h1{font-size:clamp(25px,2.3vw,34px)!important;margin:0 0 5px!important}
.glame-progress-page .progress-hero p{max-width:500px!important;font-size:12px!important;line-height:1.45!important;margin:0!important}
.glame-progress-page .progress-hero-meta{margin-top:11px!important;font-size:11px!important}
.glame-progress-page .progress-hero-score{width:102px!important;height:102px!important;flex-basis:102px!important}
.glame-progress-page .progress-score-inner strong{font-size:24px!important}
.glame-progress-page .progress-quick-stats{gap:10px!important;margin-bottom:14px!important}
.glame-progress-page .progress-quick-stat{min-height:72px!important;padding:11px 13px!important;border-radius:13px!important}
.glame-progress-page .progress-card,.glame-progress-page .progress-main-card,.glame-progress-page .progress-badges-card{padding:clamp(16px,1.5vw,22px)!important;margin-bottom:13px!important;border-radius:16px!important}
.glame-progress-page .progress-main-card{display:block!important;width:100%!important;min-width:0!important}
.glame-progress-page .progress-main-card>*{min-width:0!important;grid-column:auto!important}
.glame-progress-page .progress-title,.glame-progress-page .badges-title{font-size:19px!important;margin:0 0 13px!important;padding-bottom:11px!important}
.glame-progress-page .progress-section-title,.glame-progress-page .student-title,.glame-progress-page .recent-title{font-size:14px!important;font-weight:800!important;margin:17px 0 9px!important}
.glame-progress-page .progress-label-row{font-size:12px!important;margin-bottom:7px!important}
.glame-progress-page .progress-bar,.glame-progress-page .category-bar{height:8px!important;border-radius:99px!important}
.glame-progress-page .progress-main-card>.progress-bar{margin-bottom:17px!important}
.glame-progress-page .progress-section-content{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:8px 12px!important;width:100%!important;min-width:0!important}
.glame-progress-page .progress-section-content>*{min-width:0!important}
.glame-progress-page .category-item,.glame-progress-page .student-progress-item,.glame-progress-page .activity-progress-item,.glame-progress-page .recent-activity-item{padding:10px 12px!important;margin:0!important;border:1px solid #e6ebf1!important;border-radius:11px!important;background:#f9fafc!important;min-width:0!important}
.glame-progress-page .category-name,.glame-progress-page .student-progress-label,.glame-progress-page .activity-progress-name,.glame-progress-page .recent-activity-name{font-size:12px!important}
.glame-progress-page .category-name{margin-bottom:7px!important}
.glame-progress-page .activity-progress-info,.glame-progress-page .recent-activity-info{font-size:10px!important;line-height:1.4!important;margin-top:4px!important;overflow-wrap:anywhere}
.glame-progress-page .progress-divider{margin:15px 0!important;border-color:#e8edf2!important}
.glame-progress-page .progress-stat-grid{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:8px!important;margin:8px 0 3px!important}
.glame-progress-page .progress-stat{min-width:0!important;margin:0!important;padding:10px 11px!important;border:1px solid #e7ebf1!important;border-radius:10px!important;background:#f8fafc!important;font-size:11px!important;line-height:1.4!important;overflow-wrap:anywhere}
.glame-progress-page .progress-collapse-control{display:inline-flex!important;align-items:center!important;justify-content:center!important;gap:6px!important;margin:8px 0 2px!important;padding:7px 11px!important;border:1px solid #d9e0e9!important;border-radius:8px!important;background:#f5f7fb!important;color:#51418b!important;font-family:inherit!important;font-size:11px!important;font-weight:700!important;line-height:1.2!important;cursor:pointer!important;transition:background .18s ease,border-color .18s ease!important}
.glame-progress-page .progress-collapse-control:hover{background:#eceffa!important;border-color:#c9cfe2!important}
.glame-progress-page .progress-collapse-control:focus-visible{outline:3px solid #a9a2d0!important;outline-offset:2px!important}
.glame-progress-page .progress-collapse-control[aria-expanded="true"]{background:#f0eef9!important}
.glame-progress-page .badge-list{gap:6px!important;margin-bottom:10px!important}
.glame-progress-page .badge-pill{padding:6px 9px!important;font-size:10px!important}
.glame-progress-page .badge-grid{display:grid!important;grid-template-columns:repeat(4,minmax(0,1fr))!important;gap:9px!important}
.glame-progress-page .achievement-card{min-width:0!important;min-height:90px!important;padding:11px!important;border-radius:11px!important}
.glame-progress-page .achievement-title{font-size:12px!important}
.glame-progress-page .achievement-description{font-size:10px!important;line-height:1.35!important}
.glame-progress-page .reset-card{padding:13px!important;margin-top:12px!important}
.glame-progress-page .reset-button{min-width:0!important;padding:9px 14px!important;font-size:11px!important}
.glame-progress-page [hidden]{display:none!important}
@media(max-width:900px){.glame-progress-page .progress-quick-stats{grid-template-columns:repeat(2,minmax(0,1fr))!important}.glame-progress-page .badge-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important}.glame-progress-page .progress-stat-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important}}
@media(max-width:640px){.glame-progress-page .index-main-content{padding:82px 12px 22px!important}.glame-progress-page .progress-container{padding:3px 0 20px!important}.glame-progress-page .progress-hero{min-height:0!important;padding:17px!important;gap:10px!important}.glame-progress-page .progress-hero-score{width:76px!important;height:76px!important;flex-basis:76px!important}.glame-progress-page .progress-score-inner strong{font-size:20px!important}.glame-progress-page .progress-quick-stats{gap:7px!important}.glame-progress-page .progress-quick-stat{min-height:65px!important;padding:9px!important}.glame-progress-page .progress-card,.glame-progress-page .progress-main-card,.glame-progress-page .progress-badges-card{padding:14px!important}.glame-progress-page .progress-section-content{grid-template-columns:minmax(0,1fr)!important;gap:7px!important}.glame-progress-page .progress-stat-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important}.glame-progress-page .badge-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important}}
@media(max-width:380px){.glame-progress-page .progress-stat-grid{grid-template-columns:minmax(0,1fr)!important}.glame-progress-page .progress-quick-stat strong{font-size:18px!important}}
</style>
<script id="glame-progress-independent-show-more">
(function(){
 'use strict';
 const root=document.querySelector('.glame-progress-page');
 const main=root&&root.querySelector('.progress-main-card');
 if(!main||main.dataset.independentCollapseReady==='1')return;
 main.dataset.independentCollapseReady='1';
 function collapseItems(heading,selector,limit,label,stopAtDivider){
  if(!heading)return;
  const items=[];
  let node=heading.nextElementSibling;
  while(node){
   if(node.matches('h2,h3,.recent-title')||(stopAtDivider&&node.classList.contains('progress-divider')))break;
   if(node.matches(selector))items.push(node);
   node=node.nextElementSibling;
  }
  if(items.length<=limit)return;
  const wrap=document.createElement('div');
  wrap.className='progress-section-content';
  wrap.dataset.progressSection=label.toLowerCase().replace(/[^a-z0-9]+/g,'-');
  items[0].before(wrap);
  items.forEach(item=>wrap.appendChild(item));
  const button=document.createElement('button');
  button.type='button';button.className='progress-collapse-control';button.setAttribute('aria-expanded','false');
  let expanded=false;
  function render(){
   items.forEach((item,index)=>{item.hidden=!expanded&&index>=limit;});
   button.textContent=expanded?'Show less':'Show more '+label;
   button.setAttribute('aria-expanded',expanded?'true':'false');
  }
  button.addEventListener('click',()=>{expanded=!expanded;render();});
  wrap.after(button);render();
 }
 const headings=[...main.querySelectorAll('.progress-section-title,.student-title,.recent-title')];
 const find=(part)=>headings.find(el=>el.textContent.toLowerCase().includes(part));
 collapseItems(find('glame learning progress'),'.category-item',3,'learning categories',true);
 collapseItems(find('student'),'.student-progress-item',2,'student progress',true);
 collapseItems(find('saved games'),'.activity-progress-item',3,'activities and investigations',true);
 collapseItems(find('recent activities'),'.recent-activity-item',4,'recent activities',false);
 const recent=find('recent activities');
 if(recent){
  const stats=[];let node=recent.previousElementSibling;
  while(node&&!node.classList.contains('progress-divider')){if(node.matches('.progress-stat'))stats.unshift(node);node=node.previousElementSibling;}
  if(stats.length){
   const grid=document.createElement('div');grid.className='progress-stat-grid';stats[0].before(grid);stats.forEach(item=>grid.appendChild(item));
   if(stats.length>4){
    const button=document.createElement('button');button.type='button';button.className='progress-collapse-control';button.setAttribute('aria-expanded','false');
    let expanded=false;
    function renderStats(){stats.forEach((item,index)=>{item.hidden=!expanded&&index>=4;});button.textContent=expanded?'Show less':'Show more statistics';button.setAttribute('aria-expanded',expanded?'true':'false');}
    button.addEventListener('click',()=>{expanded=!expanded;renderStats();});grid.after(button);renderStats();
   }
  }
 }
 const badgeGrid=root.querySelector('.progress-badges-card .badge-grid');
 if(badgeGrid){
  const cards=[...badgeGrid.children].filter(el=>el.classList.contains('achievement-card'));
  if(cards.length>4){
   const button=document.createElement('button');button.type='button';button.className='progress-collapse-control';button.setAttribute('aria-expanded','false');
   let expanded=false;
   function renderBadges(){cards.forEach((card,index)=>{card.hidden=!expanded&&index>=4;});button.textContent=expanded?'Show less':'Show more badges';button.setAttribute('aria-expanded',expanded?'true':'false');}
   button.addEventListener('click',()=>{expanded=!expanded;renderBadges();});badgeGrid.after(button);renderBadges();
  }
 }
})();
</script>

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

<style id="glame-progress-final-navigation-fix">
/* Compact sidebar spacing; keep every navigation item and profile access. */
.glame-progress-page .index-sidebar{padding:14px 12px 10px!important;gap:0!important}
.glame-progress-page .index-sidebar .sidebar-title{margin:9px 10px 6px!important}
.glame-progress-page .index-sidebar .sidebar-link{min-height:42px!important;padding:8px 12px!important;margin-bottom:3px!important}
.glame-progress-page .index-sidebar .sidebar-logout{min-height:40px!important;margin-top:5px!important;padding:8px 12px!important}
.glame-progress-page .index-sidebar .sidebar-profile{margin-top:12px!important;padding-top:10px!important}
.glame-progress-page .index-sidebar .sidebar-profile-link{padding:7px!important}
.glame-progress-page .index-sidebar .sidebar-profile-user{gap:9px!important;padding:8px!important;margin-top:0!important}
.glame-progress-page .index-sidebar .sidebar-avatar{
    width:38px!important;height:38px!important;flex:0 0 38px!important;display:flex!important;
    align-items:center!important;justify-content:center!important;overflow:hidden!important;border-radius:50%!important;
}
.glame-progress-page .index-sidebar .sidebar-avatar img{width:100%!important;height:100%!important;object-fit:cover!important}
@media(max-width:960px){
    .glame-progress-page .index-sidebar{padding:14px 14px 12px!important}
    .glame-progress-page .index-sidebar .sidebar-profile{margin-top:12px!important;padding-top:10px!important}
}

</style>

<style id="glame-logout-confirm-popup">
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

</body>

</html>