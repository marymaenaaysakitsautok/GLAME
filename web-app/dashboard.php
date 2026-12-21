<?php

// Resolve the MeasureMate app root from this student page's location.
$measuremateRoot = __DIR__;

require_once __DIR__ . '/check_login.php';


/*
|--------------------------------------------------------------------------
| CURRENT USER
|--------------------------------------------------------------------------
*/

$userId    = $_SESSION["user_id"] ?? 0;
$userName  = $_SESSION["user_name"] ?? "Student";
$userEmail = $_SESSION["user_email"] ?? "";
$userRole  = strtolower(trim($_SESSION["user_role"] ?? "student"));

// Ensure the database connection is available, then load the saved profile photo.
if (!isset($conn) || !($conn instanceof mysqli)) {
    require_once __DIR__ . '/config.php';
}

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
| STUDENT-ONLY DASHBOARD
|--------------------------------------------------------------------------
| Only users with the "student" role can access this page.
|
| Teachers are redirected to teacher.php.
|--------------------------------------------------------------------------
*/

if ($userRole !== "student") {

    if ($userRole === "teacher") {

        header("Location: " . (basename(__DIR__) === "student" ? "../teacher.php" : "teacher.php"));
        exit();

    }

    // Any unknown role is denied access
    session_destroy();

    header("Location: " . (basename(__DIR__) === "student" ? "../login.php" : "login.php"));
    exit();
}


/*
|--------------------------------------------------------------------------
| CURRENT PAGE
|--------------------------------------------------------------------------
*/

$page = $_GET["page"] ?? "home";


/*
|--------------------------------------------------------------------------
| ALLOWED STUDENT PAGES
|--------------------------------------------------------------------------
| "teacher" has been removed because teachers have their own
| separate teacher.php dashboard.
|--------------------------------------------------------------------------
*/

$allowedPages = [
    "home",
    "lessons",
    "measure",
    "investigate",
    "games",
    "activities",
    "progress",
    "settings"
];


if (!in_array($page, $allowedPages, true)) {

    $page = "home";

}


/*
|--------------------------------------------------------------------------
| STANDALONE STUDENT PAGES
|--------------------------------------------------------------------------
*/

if ($page === "lessons") {

    header("Location: lessons.php");

    exit();

}


if ($page === "measure") {

    header("Location: measure.php");

    exit();

}


if ($page === "investigate") {

    header("Location: investigate.php");

    exit();

}


if ($page === "games") {

    header("Location: games.php");

    exit();

}


/*
|--------------------------------------------------------------------------
| PAGE TITLES
|--------------------------------------------------------------------------
*/

$pageTitles = [

    "home"       => "Home",
    "lessons"    => "Lessons",
    "measure"    => "Measure",
    "investigate" => "Investigate",
    "games"      => "Games",
    "activities" => "Activities",
    "progress"   => "Progress",
    "settings"   => "Settings"

];


$currentTitle = $pageTitles[$page] ?? "Home";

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

        <?php echo htmlspecialchars($currentTitle); ?>

        - MeasureMate

    </title>
<style>

        /* =====================================================
           INDEX SIDEBAR
        ===================================================== */

        .index-menu-button {

            position: fixed;

            left: 7px;
            top: 9px;

            width: 48px;
            height: 46px;

            border: none;

            border-radius: 13px;

            background:
                rgba(255, 255, 255, 0.18);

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

            background:
                rgba(255, 255, 255, 0.28);

        }


        /* =====================================================
           SIDEBAR
        ===================================================== */

        .index-sidebar {

            position: fixed;

            top: 66px;

            left: -280px;

            width: 270px;

            height:
                calc(100vh - 66px);

            background: white;

            box-shadow:
                4px 0 18px
                rgba(0, 0, 0, 0.12);

            z-index: 1000;

            transition:
                left 0.25s ease;

            overflow-y: auto;

            padding: 22px 16px;

        }


        .index-sidebar.open {

            left: 0;

        }


        /* =====================================================
           SIDEBAR TITLE
        ===================================================== */

        .index-sidebar .sidebar-title {

            font-size: 12px;

            font-weight: 700;

            color: #8a8a8a;

            margin:
                8px 12px 10px;

        }


        /* =====================================================
           SIDEBAR LINKS
        ===================================================== */

        .index-sidebar .sidebar-link {

            display: flex;

            align-items: center;

            gap: 12px;

            padding:
                12px 14px;

            margin-bottom: 5px;

            border-radius: 10px;

            text-decoration: none;

            color: #333;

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


        /* =====================================================
           SIDEBAR PROFILE
        ===================================================== */

        .index-sidebar .sidebar-profile {

            margin-top: 25px;

            padding-top: 18px;

            border-top:
                1px solid #eeeeee;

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


        /* =====================================================
           LOGOUT
        ===================================================== */

        .index-sidebar .sidebar-logout {

            display: block;

            margin-top: 8px;

            padding:
                10px 12px;

            color: #e53935;

            text-decoration: none;

            border-radius: 9px;

            font-size: 14px;

        }


        .index-sidebar .sidebar-logout:hover {

            background: #fff0f0;

        }


        /* =====================================================
           OVERLAY
        ===================================================== */

        .index-sidebar-overlay {

            position: fixed;

            inset:
                66px 0 0 0;

            background:
                rgba(0, 0, 0, 0.35);

            z-index: 900;

            display: none;

        }


        .index-sidebar-overlay.show {

            display: block;

        }


        /* =====================================================
           CONTENT
        ===================================================== */

        .index-main-content {

            min-height:
                calc(100vh - 66px);

            padding:
                25px 25px 40px;

        }


        .index-content-container {

            width: 100%;

            max-width: 1100px;

            margin: 0 auto;

        }


        /* =====================================================
           PAGE HEADER
        ===================================================== */

        .index-page-header {

            background: white;

            border-radius: 16px;

            padding: 20px;

            margin-bottom: 18px;

            box-shadow:
                0 5px 16px
                rgba(40, 70, 100, 0.10);

            text-align: center;

        }


        .index-page-header h1 {

            margin:
                0 0 7px;

            font-size: 22px;

            text-align: center;

            display: flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

        }


        .index-page-header p {

            margin: 0;

            font-size: 14px;

            color: #666;

            text-align: center;

        }


        /* =====================================================
           WELCOME
        ===================================================== */

        .index-welcome {

            background: white;

            border-radius: 16px;

            padding: 22px;

            margin-bottom: 18px;

            box-shadow:
                0 5px 16px
                rgba(40, 70, 100, 0.10);

        }


        .index-welcome-content {

            display: flex;

            align-items: center;

            gap: 15px;

        }


        .index-welcome-icon {

            font-size: 42px;

        }


        .index-welcome h1 {

            margin:
                0 0 8px;

            font-size: 23px;

        }


        .index-welcome p {

            margin: 0;

            font-size: 14px;

            line-height: 1.5;

            color: #555;

        }


        /* =====================================================
           SECTION
        ===================================================== */

        .index-section {

            margin-bottom: 20px;

        }


        .index-section-title {

            margin:
                0 0 12px;

            font-size: 19px;

        }


        /* =====================================================
           FEATURE GRID
        ===================================================== */

        .index-feature-grid {

            display: grid;

            grid-template-columns:
                repeat(4, 1fr);

            gap: 14px;

        }


        .index-feature-card {

            background: white;

            border-radius: 15px;

            padding: 18px;

            box-shadow:
                0 5px 15px
                rgba(40, 70, 100, 0.10);

            display: flex;

            flex-direction: column;

            min-height: 210px;

        }


        .index-feature-icon {

            font-size: 34px;

            margin-bottom: 8px;

        }


        .index-feature-card h3 {

            margin:
                0 0 8px;

            font-size: 17px;

        }


        .index-feature-card p {

            margin:
                0 0 15px;

            font-size: 13px;

            line-height: 1.45;

            color: #666;

        }


        .index-feature-button {

            display: block;

            margin-top: auto;

            padding: 11px;

            border-radius: 10px;

            background: #2196f3;

            color: white;

            text-decoration: none;

            text-align: center;

            font-size: 13px;

            font-weight: 700;

            transition: 0.2s;

        }


        .index-feature-button:hover {

            background: #1689e5;

            transform:
                translateY(-1px);

        }


        /* =====================================================
           QUICK ACTIVITIES
        ===================================================== */

        .index-quick-grid {

            display: grid;

            grid-template-columns:
                repeat(3, 1fr);

            gap: 14px;

        }


        .index-quick-card {

            background: white;

            border-radius: 14px;

            padding: 17px;

            text-decoration: none;

            color: #222;

            box-shadow:
                0 5px 15px
                rgba(40, 70, 100, 0.10);

            transition: 0.2s;

        }


        .index-quick-card:hover {

            transform:
                translateY(-2px);

            box-shadow:
                0 8px 20px
                rgba(40, 70, 100, 0.14);

        }


        .index-quick-icon {

            display: block;

            font-size: 28px;

            margin-bottom: 7px;

        }


        .index-quick-title {

            display: block;

            font-size: 15px;

            font-weight: 700;

            margin-bottom: 5px;

        }


        .index-quick-description {

            display: block;

            font-size: 12px;

            color: #777;

            line-height: 1.4;

        }


        /* =====================================================
           OBJECTIVE
        ===================================================== */

        .index-objective {

            background: white;

            border-radius: 15px;

            padding: 18px;

            display: flex;

            gap: 14px;

            align-items: flex-start;

            box-shadow:
                0 5px 15px
                rgba(40, 70, 100, 0.10);

        }


        .index-objective-icon {

            font-size: 30px;

        }


        .index-objective h2 {

            margin:
                0 0 7px;

            font-size: 17px;

        }


        .index-objective p {

            margin: 0;

            font-size: 13px;

            line-height: 1.5;

            color: #555;

        }


        /* =====================================================
           GENERAL CARD
        ===================================================== */

        .index-card {

            background: white;

            border-radius: 16px;

            padding: 20px;

            box-shadow:
                0 5px 16px
                rgba(40, 70, 100, 0.10);

        }


        .index-card h2 {

            margin-top: 0;

            font-size: 19px;

        }


        .index-card p {

            font-size: 14px;

            color: #666;

            line-height: 1.5;

        }


        /* =====================================================
           ACTIVITIES
        ===================================================== */

        .index-activity {

            display: flex;

            align-items: center;

            gap: 13px;

            padding: 14px;

            border:
                1px solid #e4eaf0;

            border-radius: 12px;

            margin-bottom: 10px;

        }


        .index-activity-icon {

            font-size: 27px;

        }


        .index-activity h3 {

            margin:
                0 0 5px;

            font-size: 15px;

        }


        .index-activity p {

            margin: 0;

            font-size: 12px;

        }


        /* =====================================================
           PROGRESS
        ===================================================== */

        .progress-summary {

            display: grid;

            grid-template-columns:
                repeat(4, 1fr);

            gap: 12px;

            margin-bottom: 20px;

        }


        .progress-box {

            background: #f5faff;

            border-radius: 13px;

            padding: 18px;

            text-align: center;

            border:
                1px solid #e1edf8;

        }


        .progress-number {

            font-size: 28px;

            font-weight: 700;

            color: #2196f3;

            display: block;

            margin-bottom: 5px;

        }


        .progress-label {

            font-size: 12px;

            color: #666;

        }


        .progress-bar-container {

            width: 100%;

            height: 18px;

            background: #e3e7eb;

            border-radius: 20px;

            overflow: hidden;

            margin-top: 12px;

        }


        .progress-bar {

            width: 0%;

            height: 100%;

            background: #2196f3;

            border-radius: 20px;

        }


        /* =====================================================
           SETTINGS
        ===================================================== */

        .setting-row {

            display: flex;

            align-items: center;

            justify-content: space-between;

            padding: 15px 0;

            border-bottom:
                1px solid #eeeeee;

        }


        .setting-row:last-child {

            border-bottom: none;

        }


        .setting-name {

            font-size: 14px;

            font-weight: 600;

        }


        .setting-description {

            font-size: 12px;

            color: #777;

            margin-top: 3px;

        }


        /* =====================================================
           MOBILE
        ===================================================== */

        @media (max-width: 900px) {

            .index-feature-grid {

                grid-template-columns:
                    repeat(2, 1fr);

            }

        }


        @media (max-width: 650px) {

            .index-main-content {

                padding:
                    16px 10px 30px;

            }


            .index-feature-grid {

                grid-template-columns: 1fr;

            }


            .index-quick-grid {

                grid-template-columns: 1fr;

            }


            .progress-summary {

                grid-template-columns:
                    repeat(2, 1fr);

            }


            .index-welcome-content {

                align-items:
                    flex-start;

            }

        }


        @media (max-width: 480px) {

            .index-menu-button {

                width: 44px;

                height: 42px;

                top: 9px;

            }


            .index-welcome h1 {

                font-size: 20px;

            }


            .progress-summary {

                grid-template-columns:
                    1fr 1fr;

            }

        }


        /* =====================================================
           CENTER HEADER TITLE
        ===================================================== */

        .top-header {

            position: relative;

            display: flex;

            align-items: center;

            justify-content: center;

        }


        .top-header .brand {

            position: absolute;

            left: 50%;

            transform:
                translateX(-50%);

            display: flex;

            align-items: center;

            justify-content: center;

            text-align: center;

        }


        /* =====================================================
           LOGO IMAGE
        ===================================================== */

        .top-header .brand-logo {

            width: 48px;

            height: 48px;

            display: flex;

            align-items: center;

            justify-content: center;

            flex-shrink: 0;

        }


        .top-header .brand-logo img {

            width: 100%;

            height: 100%;

            object-fit: contain;

            display: block;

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

    

        /* =====================================================
           GLAME MODERN EDUCATIONAL UI — VISUAL OVERRIDES
           Existing PHP logic and page structure are preserved.
        ===================================================== */
        :root {
            --glame-ink: #202C5A;
            --glame-muted: #5D6786;
            --glame-navy: #202C5A;
            --glame-teal: #2DBFA3;
            --glame-teal-dark: #202C5A;
            --glame-mint: #DCE8F2;
            --glame-paper: #FFF8E7;
            --glame-border: #DCE8F2;
            --glame-shadow: 0 12px 34px rgba(16, 42, 67, .075);
        }

        html { scroll-behavior: smooth; }

        body {
            background:
                radial-gradient(ellipse at 8% 0%, rgba(15,139,141,.07), transparent 32%),
                radial-gradient(ellipse at 95% 15%, rgba(74,125,167,.07), transparent 30%),
                var(--glame-paper);
            color: var(--glame-ink);
            font-family: Inter, "Segoe UI", Roboto, Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .top-header {
            min-height: 70px;
            padding: 10px 22px;
            background: rgba(16, 42, 67, .97);
            color: #fff;
            border-bottom: 1px solid rgba(255,255,255,.10);
            box-shadow: 0 5px 22px rgba(16,42,67,.14);
            z-index: 1200;
        }

        .top-header .brand { gap: 10px; }
        .top-header .brand-logo {
            width: 44px;
            height: 44px;
            padding: 4px;
            border-radius: 13px;
            background: rgba(255,255,255,.10);
            box-shadow: inset 0 0 0 1px rgba(255,255,255,.12);
        }
        .top-header .brand-name {
            color: #fff;
            font-size: 21px;
            font-weight: 800;
            letter-spacing: 1.7px;
        }
        .top-header .brand-subtitle {
            color: #c7e5e4;
            font-size: 10px;
            letter-spacing: .35px;
            line-height: 1.4;
        }
        .top-header .header-actions { right: 22px; gap: 9px; }
        .top-header .header-button {
            width: 39px;
            height: 39px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(255,255,255,.16);
            border-radius: 12px;
            background: rgba(255,255,255,.09);
            color: #fff;
            transition: background .2s ease, transform .2s ease;
        }
        .top-header .header-button:hover {
            background: rgba(255,255,255,.18);
            transform: translateY(-1px);
        }

        .index-menu-button {
            top: 12px;
            left: 13px;
            width: 43px;
            height: 43px;
            border: 1px solid rgba(255,255,255,.15);
            border-radius: 12px;
            background: rgba(255,255,255,.09);
            color: #fff;
            font-size: 23px;
            box-shadow: 0 4px 12px rgba(0,0,0,.08);
        }
        .index-menu-button:hover { background: rgba(255,255,255,.18); }

        .index-sidebar {
            top: 70px;
            height: calc(100vh - 70px);
            width: 276px;
            left: -290px;
            padding: 23px 16px;
            background: #fff;
            border-right: 1px solid var(--glame-border);
            box-shadow: 14px 0 35px rgba(16,42,67,.10);
        }
        .index-sidebar .sidebar-title {
            margin: 10px 12px 12px;
            color: #8a9aa6;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1.5px;
        }
        .index-sidebar .sidebar-link {
            min-height: 46px;
            padding: 12px 14px;
            margin-bottom: 5px;
            border: 1px solid transparent;
            border-radius: 12px;
            color: #425666;
            font-size: 13px;
            font-weight: 600;
            transition: all .2s ease;
        }
        .index-sidebar .sidebar-link:hover {
            background: #edf8f6;
            color: var(--glame-teal-dark);
            border-color: #d9eeea;
            transform: translateX(2px);
        }
        .index-sidebar .sidebar-link.active {
            color: #fff;
            background: linear-gradient(135deg, var(--glame-teal), #176b8a);
            box-shadow: 0 7px 16px rgba(15,139,141,.20);
        }
        .index-sidebar .sidebar-link-icon { font-size: 17px; }
        .index-sidebar .sidebar-profile {
            border-top-color: #edf1f4;
            margin-top: 28px;
        }
        .index-sidebar .sidebar-avatar {
            background: linear-gradient(135deg, #e3f6f1, #e8f0fb);
            color: var(--glame-teal-dark);
        }
        .index-sidebar .sidebar-user-info strong { color: var(--glame-ink); }
        .index-sidebar .sidebar-user-info span { color: var(--glame-muted); }
        .index-sidebar .sidebar-logout {
            font-weight: 600;
            border: 1px solid transparent;
        }
        .index-sidebar .sidebar-logout:hover {
            background: #fff2f0;
            border-color: #ffe0dc;
        }
        .index-sidebar-overlay { inset: 70px 0 0 0; }

        .index-main-content {
            min-height: calc(100vh - 70px);
            padding: 30px 28px 48px;
        }
        .index-content-container { max-width: 1160px; }

        .index-page-header,
        .index-welcome,
        .index-feature-card,
        .index-quick-card,
        .index-objective,
        .index-card {
            border: 1px solid rgba(220,230,236,.9);
            box-shadow: var(--glame-shadow);
        }

        .index-page-header {
            position: relative;
            overflow: hidden;
            padding: 27px 22px;
            margin-bottom: 22px;
            border-radius: 20px;
            background: linear-gradient(135deg, #fff 0%, #f1faf8 100%);
        }
        .index-page-header::before {
            content: "";
            position: absolute;
            width: 170px;
            height: 170px;
            top: -100px;
            right: 8%;
            border: 25px solid rgba(15,139,141,.055);
            border-radius: 50%;
            pointer-events: none;
        }
        .index-page-header h1 {
            position: relative;
            color: var(--glame-navy);
            font-size: clamp(22px, 3vw, 28px);
            font-weight: 800;
            letter-spacing: -.5px;
        }
        .index-page-header p {
            position: relative;
            color: var(--glame-muted);
            line-height: 1.6;
        }

        .index-welcome {
            position: relative;
            overflow: hidden;
            padding: clamp(24px, 4vw, 38px);
            margin-bottom: 25px;
            border-radius: 22px;
            background:
                radial-gradient(circle at 92% 12%, rgba(255,255,255,.16), transparent 25%),
                linear-gradient(120deg, #202C5A 0%, #14566a 57%, #2DBFA3 100%);
            color: #fff;
        }
        .index-welcome::after {
            content: "";
            position: absolute;
            right: -35px;
            bottom: -85px;
            width: 220px;
            height: 220px;
            border: 1px solid rgba(255,255,255,.15);
            border-radius: 50%;
            box-shadow: 0 0 0 22px rgba(255,255,255,.035), 0 0 0 46px rgba(255,255,255,.025);
            pointer-events: none;
        }
        .index-welcome-content { position: relative; z-index: 1; gap: 20px; }
        .index-welcome-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            width: 76px;
            height: 76px;
            border: 1px solid rgba(255,255,255,.20);
            border-radius: 22px;
            background: rgba(255,255,255,.12);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.15);
            font-size: 38px;
        }
        .index-welcome h1 {
            margin-bottom: 9px;
            color: #fff;
            font-size: clamp(23px, 3.5vw, 31px);
            font-weight: 800;
            letter-spacing: -.6px;
        }
        .index-welcome p {
            max-width: 690px;
            color: #dceced;
            font-size: 14px;
            line-height: 1.75;
        }

        .index-section { margin-bottom: 28px; }
        .index-section-title {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 15px;
            color: var(--glame-navy);
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -.3px;
        }

        .index-feature-grid { gap: 16px; }
        .index-feature-card {
            position: relative;
            overflow: hidden;
            min-height: 228px;
            padding: 21px;
            border-radius: 18px;
            background: linear-gradient(180deg, #fff 0%, #fbfdfd 100%);
            transition: transform .22s ease, box-shadow .22s ease, border-color .22s ease;
        }
        .index-feature-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--glame-teal), #78c7b7);
            opacity: .9;
        }
        .index-feature-card:hover {
            transform: translateY(-4px);
            border-color: #cde6e2;
            box-shadow: 0 17px 35px rgba(16,42,67,.11);
        }
        .index-feature-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 55px;
            height: 55px;
            margin-bottom: 16px;
            border: 1px solid #dcefeb;
            border-radius: 16px;
            background: linear-gradient(135deg, #e8f7f3, #edf3fb);
            font-size: 28px;
        }
        .index-feature-card h3 {
            margin-bottom: 8px;
            color: var(--glame-navy);
            font-size: 17px;
            font-weight: 800;
        }
        .index-feature-card p {
            color: var(--glame-muted);
            font-size: 13px;
            line-height: 1.65;
        }
        .index-feature-button {
            padding: 11px 13px;
            border: 1px solid rgba(255,255,255,.12);
            border-radius: 11px;
            background: linear-gradient(135deg, var(--glame-teal), #176b8a);
            color: #fff;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .15px;
            box-shadow: 0 5px 12px rgba(15,139,141,.13);
            transition: transform .2s ease, box-shadow .2s ease, filter .2s ease;
        }
        .index-feature-button:hover {
            background: linear-gradient(135deg, #0b7c7e, #145a77);
            box-shadow: 0 8px 18px rgba(15,139,141,.22);
            transform: translateY(-2px);
        }

        .index-quick-grid { gap: 16px; }
        .index-quick-card {
            position: relative;
            min-height: 140px;
            padding: 20px;
            border-radius: 17px;
            background: #fff;
            transition: transform .22s ease, box-shadow .22s ease, border-color .22s ease;
        }
        .index-quick-card:hover {
            transform: translateY(-3px);
            border-color: #cde6e2;
            box-shadow: 0 14px 28px rgba(16,42,67,.10);
        }
        .index-quick-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 46px;
            height: 46px;
            margin-bottom: 13px;
            border-radius: 14px;
            background: var(--glame-mint);
            font-size: 25px;
        }
        .index-quick-title {
            color: var(--glame-navy);
            font-size: 14px;
            font-weight: 800;
        }
        .index-quick-description {
            color: var(--glame-muted);
            font-size: 12px;
            line-height: 1.6;
        }

        .index-objective {
            align-items: center;
            padding: 22px;
            border-radius: 18px;
            background: linear-gradient(110deg, #eaf7f3 0%, #f7fbff 100%);
        }
        .index-objective-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 55px;
            height: 55px;
            flex-shrink: 0;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 5px 14px rgba(16,42,67,.06);
        }
        .index-objective h2 {
            color: var(--glame-navy);
            font-size: 17px;
            font-weight: 800;
        }
        .index-objective p {
            color: #526b78;
            line-height: 1.7;
        }

        .index-card {
            padding: clamp(19px, 3vw, 28px);
            border-radius: 20px;
            background: #fff;
        }
        .index-card h2 {
            color: var(--glame-navy);
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -.3px;
        }
        .index-card h3 { color: var(--glame-navy); }
        .index-card p { color: var(--glame-muted); line-height: 1.7; }

        .index-activity {
            padding: 16px;
            border: 1px solid var(--glame-border);
            border-radius: 14px;
            background: #fcfefe;
            transition: border-color .2s ease, background .2s ease;
        }
        .index-activity:hover {
            border-color: #cde6e2;
            background: #f6fbfa;
        }
        .index-activity-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            flex-shrink: 0;
            border-radius: 14px;
            background: #eaf7f3;
        }
        .index-activity h3 { color: var(--glame-navy); font-weight: 800; }
        .index-activity p { color: var(--glame-muted); line-height: 1.55; }

        .progress-summary { gap: 14px; }
        .progress-box {
            border: 1px solid #deebe9;
            border-radius: 16px;
            background: linear-gradient(145deg, #f5fbfa, #f7faff);
        }
        .progress-number { color: var(--glame-teal-dark); font-weight: 800; }
        .progress-label { color: var(--glame-muted); font-weight: 600; }
        .progress-bar-container {
            height: 12px;
            background: #e6edf0;
            border-radius: 999px;
        }
        .progress-bar {
            background: linear-gradient(90deg, var(--glame-teal), #69c3ac);
            box-shadow: 0 0 12px rgba(15,139,141,.16);
        }

        .setting-row { border-bottom-color: #edf1f4; }
        .setting-name { color: var(--glame-ink); }
        .setting-description { color: var(--glame-muted); line-height: 1.5; }

        input[type="checkbox"] {
            accent-color: var(--glame-teal);
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        a:focus-visible, button:focus-visible, input:focus-visible {
            outline: 3px solid rgba(15,139,141,.35);
            outline-offset: 3px;
        }

        @media (max-width: 900px) {
            .top-header .header-actions { right: 12px; }
            .top-header .brand-name { font-size: 19px; }
            .index-main-content { padding: 24px 18px 38px; }
            .index-feature-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 650px) {
            .top-header { min-height: 66px; padding: 8px 10px; }
            .top-header .brand { gap: 6px; }
            .top-header .brand-logo { width: 35px; height: 35px; }
            .top-header .brand-name { font-size: 16px; letter-spacing: 1.1px; }
            .top-header .brand-subtitle { max-width: 190px; font-size: 8px; }
            .top-header .header-actions { right: 8px; gap: 5px; }
            .top-header .header-button { width: 32px; height: 32px; border-radius: 10px; }
            .index-menu-button { top: 11px; left: 8px; width: 39px; height: 39px; }
            .index-sidebar { top: 66px; height: calc(100vh - 66px); }
            .index-sidebar-overlay { inset: 66px 0 0 0; }
            .index-main-content { padding: 18px 12px 30px; }
            .index-welcome { padding: 23px 19px; border-radius: 18px; }
            .index-welcome-content { align-items: flex-start; gap: 13px; }
            .index-welcome-icon { width: 53px; height: 53px; border-radius: 15px; font-size: 27px; }
            .index-welcome h1 { font-size: 22px; }
            .index-welcome p { font-size: 13px; }
            .index-feature-grid { grid-template-columns: 1fr; }
            .index-feature-card { min-height: 0; padding: 20px; }
            .index-feature-icon { width: 48px; height: 48px; font-size: 25px; }
            .index-quick-grid { grid-template-columns: 1fr; }
            .index-quick-card { min-height: 0; }
            .index-objective { align-items: flex-start; padding: 18px; }
            .index-objective-icon { width: 45px; height: 45px; }
            .progress-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 380px) {
            .top-header .brand-subtitle { max-width: 150px; }
            .top-header .brand-name { font-size: 14px; }
            .top-header .header-actions { right: 5px; }
            .top-header .header-button { width: 29px; height: 29px; }
            .index-menu-button { width: 35px; height: 35px; }
            .index-welcome-content { flex-direction: column; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
            }
        }

        /* Polished, accessible menu and synchronized profile avatars */
        .index-menu-button {
            position: fixed;
            top: 12px;
            left: 12px;
            width: 44px;
            height: 44px;
            border: 1px solid rgba(255,255,255,.24);
            border-radius: 13px;
            background: rgba(255,255,255,.14);
            color: #fff;
            font-size: 23px;
            line-height: 1;
            box-shadow: 0 5px 16px rgba(15,23,42,.12);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            z-index: 1200;
        }
        .index-menu-button:hover,
        .index-menu-button:focus-visible {
            background: rgba(255,255,255,.25);
            outline: 3px solid rgba(255,255,255,.3);
            outline-offset: 2px;
        }
        .index-sidebar {
            width: min(300px, 88vw);
            left: 0;
            top: 70px;
            height: calc(100dvh - 70px);
            padding: 22px 16px 26px;
            border-radius: 0 18px 0 0;
            transform: translateX(-105%);
            visibility: hidden;
            transition: transform .28s ease, visibility .28s ease;
            z-index: 1150;
            overscroll-behavior: contain;
        }
        .index-sidebar.open {
            transform: translateX(0);
            visibility: visible;
        }
        .index-sidebar-overlay {
            inset: 70px 0 0 0;
            background: rgba(15,23,42,.48);
            backdrop-filter: blur(2px);
            -webkit-backdrop-filter: blur(2px);
            z-index: 1100;
            opacity: 0;
            pointer-events: none;
            transition: opacity .25s ease;
        }
        .index-sidebar-overlay.show {
            display: block;
            opacity: 1;
            pointer-events: auto;
        }
        .index-sidebar .sidebar-profile-user {
            border-radius: 14px;
            background: #f8fafc;
            padding: 12px;
            margin-top: 8px;
        }
        .index-sidebar .sidebar-avatar,
        .header-profile-avatar {
            flex: 0 0 auto;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border-radius: 50%;
            background: linear-gradient(135deg,#0f766e,#2dd4bf);
            color: #fff;
            font-weight: 800;
        }
        .index-sidebar .sidebar-avatar { width: 42px; height: 42px; font-size: 16px; }
        .index-sidebar .sidebar-avatar img,
        .header-profile-avatar img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .sidebar-profile-link { display:block; color:inherit; text-decoration:none; border-radius:14px; }
        .sidebar-profile-link:hover .sidebar-profile-user { background:#eefaf8; }
        .top-header .header-actions { display:flex; align-items:center; gap:10px; }
        .top-header .header-button {
            display:inline-flex;
            align-items:center;
            justify-content:center;
            overflow:hidden;
            border-radius:13px;
            transition:transform .18s ease, background .18s ease;
        }
        .top-header .header-button:hover { transform:translateY(-1px); }
        .top-header .header-profile-avatar { width:42px; height:42px; border:2px solid rgba(255,255,255,.75); font-size:16px; }
        @media (max-width: 700px) {
            .top-header { padding-left:64px !important; padding-right:12px !important; }
            .top-header .brand { min-width:0; }
            .top-header .brand-text { min-width:0; }
            .top-header .brand-subtitle { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
            .top-header .header-actions { gap:6px; }
            .top-header .header-profile-avatar { width:36px; height:36px; }
            .index-menu-button { top:10px; left:10px; width:40px; height:40px; }
            .index-sidebar { top:66px; height:calc(100dvh - 66px); }
            .index-sidebar-overlay { inset:66px 0 0 0; }
        }
        @media (max-width: 380px) {
            .top-header .brand-subtitle { display:none; }
            .top-header .brand-name { font-size:14px; }
            .top-header .header-button { width:31px; height:31px; }
            .top-header .header-profile-avatar { width:31px; height:31px; }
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


/* Dashboard: clearer welcome, quick-start hierarchy, and progress cards */
.index-main-content { min-width:0; }
.index-content-container { max-width:1280px; margin-inline:auto; }
.index-welcome { border-radius:24px; overflow:hidden; box-shadow:0 16px 36px rgba(85,53,141,.15); }
.index-welcome-content { position:relative; z-index:1; }
.index-section { margin-top:30px; }
.index-section-title { color:var(--glame-purple-deep); letter-spacing:-.02em; }
.index-feature-grid,.index-quick-grid { gap:18px; }
.index-feature-card,.index-quick-card { background:#fff; padding:22px; }
.index-feature-card:hover,.index-quick-card:hover { transform:translateY(-3px); }
.index-progress-summary,.progress-box { border-radius:18px; }
.progress-bar-container { background:#EEE8F6; border-radius:999px; overflow:hidden; }
.progress-bar { border-radius:999px; }
.index-activity { border-bottom:1px solid var(--glame-border); padding:14px 0; }
.index-activity:last-child { border-bottom:0; }
.index-objective { background:#FFFDF7; border:1px solid #F2E7C6; border-radius:16px; }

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


        /* =====================================================
           GLAME DASHBOARD — REFERENCE-INSPIRED POLISH
           Visual-only overrides. Existing PHP routing and page
           structure remain unchanged.
        ===================================================== */
        :root {
            --glame-cream: #fff8e7;
            --glame-purple: #6848ed;
            --glame-yellow: #ffcc3e;
            --glame-blue: #35a8f4;
            --glame-green: #2fc2a4;
            --glame-coral: #ff696f;
            --glame-navy: #202b59;
            --glame-line: #28345f;
        }

        body {
            background: var(--glame-cream);
            color: var(--glame-navy);
            font-family: "Trebuchet MS", "Segoe UI", Arial, sans-serif;
        }
        .top-header {
            min-height: 76px;
            background: var(--glame-cream);
            color: var(--glame-navy);
            border-bottom: 0;
            box-shadow: none;
        }
        .top-header .brand-name { color: var(--glame-navy); letter-spacing: 1.5px; }
        .top-header .brand-subtitle { color: #626b87; }
        .top-header .brand-logo {
            background: #fff;
            border: 2px solid var(--glame-line);
            border-radius: 15px;
            box-shadow: 0 3px 0 var(--glame-line);
        }
        .top-header .header-button {
            color: var(--glame-navy);
            background: var(--glame-yellow);
            border: 2px solid var(--glame-line);
            border-radius: 50%;
            box-shadow: 0 3px 0 var(--glame-line);
        }
        .index-menu-button {
            top: 15px;
            left: 14px;
            color: var(--glame-navy);
            background: #fff;
            border: 2px solid var(--glame-line);
            border-radius: 15px;
            box-shadow: 0 3px 0 var(--glame-line);
        }
        .index-sidebar {
            background: #fffdf7;
            border-right: 2px solid var(--glame-line);
            box-shadow: 7px 0 0 rgba(32,43,89,.08);
        }
        .index-sidebar .sidebar-link { color: var(--glame-navy); }
        .index-sidebar .sidebar-link:hover { background: #fff0bd; color: var(--glame-navy); border-color: #f3d56f; }
        .index-sidebar .sidebar-link.active {
            background: var(--glame-purple);
            color: #fff;
            border-color: var(--glame-line);
            box-shadow: 0 3px 0 var(--glame-line);
        }
        .index-main-content { padding-top: 24px; }
        .index-content-container { max-width: 1040px; }
        .index-welcome {
            position: relative;
            overflow: hidden;
            min-height: 250px;
            padding: 30px 28px;
            border: 3px solid var(--glame-line);
            border-radius: 30px;
            background: var(--glame-purple);
            color: #fff;
            box-shadow: 0 6px 0 var(--glame-line);
        }
        .index-welcome::before {
            content: "";
            position: absolute;
            width: 180px;
            height: 180px;
            right: -28px;
            top: -50px;
            border-radius: 50%;
            background: var(--glame-yellow);
        }
        .index-welcome::after {
            content: "✦";
            position: absolute;
            right: 25px;
            top: 112px;
            color: #27d8b6;
            font-size: 43px;
            line-height: 1;
            box-shadow: none;
            border: 0;
        }
        .index-welcome-content { position: relative; z-index: 1; gap: 18px; }
        .index-welcome-icon {
            width: 58px;
            height: 58px;
            border: 2px solid var(--glame-line);
            border-radius: 17px;
            background: var(--glame-yellow);
            color: var(--glame-navy);
            font-size: 29px;
        }
        .index-welcome h1 { color: #fff; font-size: clamp(25px, 3.2vw, 34px); }
        .index-welcome p { color: #f5f1ff; max-width: 640px; line-height: 1.65; }
        .index-section-title { color: var(--glame-navy); font-weight: 900; }
        .index-feature-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 15px; }
        .index-feature-card {
            min-height: 195px;
            padding: 20px;
            border: 3px solid var(--glame-line);
            border-radius: 23px;
            box-shadow: 0 5px 0 var(--glame-line);
            background: var(--glame-blue);
            color: var(--glame-navy);
        }
        .index-feature-card:nth-child(2) { background: var(--glame-green); }
        .index-feature-card:nth-child(3) { background: var(--glame-coral); }
        .index-feature-card:nth-child(4) { background: var(--glame-yellow); }
        .index-feature-card::before { display: none; }
        .index-feature-card:hover { transform: translateY(-2px); border-color: var(--glame-line); box-shadow: 0 7px 0 var(--glame-line); }
        .index-feature-icon {
            width: 48px;
            height: 48px;
            margin-bottom: 13px;
            border: 2px solid var(--glame-line);
            border-radius: 15px;
            background: rgba(255,255,255,.9);
            font-size: 24px;
        }
        .index-feature-card h3 { color: var(--glame-navy); font-weight: 900; }
        .index-feature-card p { color: #26365f; }
        .index-feature-button {
            align-self: flex-start;
            padding: 10px 15px;
            border: 2px solid var(--glame-line);
            border-radius: 12px;
            background: #fff;
            color: var(--glame-navy);
            box-shadow: 0 3px 0 var(--glame-line);
        }
        .index-feature-button:hover { background: #fff8e7; color: var(--glame-navy); transform: translateY(-1px); }
        .index-quick-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 15px; }
        .index-quick-card {
            min-height: 135px;
            border: 3px solid var(--glame-line);
            border-radius: 22px;
            box-shadow: 0 5px 0 var(--glame-line);
            background: #fff;
        }
        .index-quick-card:hover { border-color: var(--glame-line); box-shadow: 0 7px 0 var(--glame-line); }
        .index-quick-icon { border: 2px solid var(--glame-line); border-radius: 14px; color: var(--glame-navy); }
        .index-quick-card:nth-child(1) .index-quick-icon { background: var(--glame-yellow); }
        .index-quick-card:nth-child(2) .index-quick-icon { background: var(--glame-blue); }
        .index-quick-card:nth-child(3) .index-quick-icon { background: #c6b7ff; }
        .index-quick-title { color: var(--glame-navy); }
        .index-quick-description { color: #626b87; }
        .index-objective, .index-card {
            border: 3px solid var(--glame-line);
            border-radius: 22px;
            box-shadow: 0 5px 0 var(--glame-line);
            background: #fff;
        }
        .index-objective { background: #fff; }
        .index-objective-icon { border: 2px solid var(--glame-line); background: var(--glame-yellow); }
        .index-objective h2, .index-card h2 { color: var(--glame-navy); }
        .index-sidebar .sidebar-avatar { border: 2px solid var(--glame-line); background: var(--glame-yellow); color: var(--glame-navy); }
        .index-sidebar .sidebar-logout:hover { background: #fff0bd; border-color: #f3d56f; }

        @media (max-width: 650px) {
            .top-header { min-height: 70px; padding: 8px 12px; }
            .top-header .brand { left: 70px; transform: none; position: absolute; justify-content: flex-start; }
            .top-header .brand-logo { width: 39px; height: 39px; }
            .top-header .brand-name { font-size: 18px; }
            .top-header .brand-subtitle { font-size: 9px; }
            .top-header .header-actions { right: 12px; }
            .index-main-content { padding: 18px 12px 32px; }
            .index-welcome { padding: 23px 20px; min-height: 225px; }
            .index-welcome-content { align-items: flex-start; }
            .index-welcome-icon { width: 48px; height: 48px; font-size: 23px; }
            .index-welcome::before { width: 125px; height: 125px; right: -35px; top: -30px; }
            .index-welcome::after { right: 13px; top: 82px; font-size: 32px; }
            .index-feature-grid, .index-quick-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .index-feature-card { padding: 15px; min-height: 205px; }
            .index-feature-card h3 { font-size: 15px; }
            .index-feature-card p { font-size: 12px; }
            .index-feature-button { font-size: 11px; }
            .index-quick-card { padding: 15px; }
        }
        @media (max-width: 390px) {
            .index-feature-grid, .index-quick-grid { grid-template-columns: 1fr; }
            .index-welcome-content { flex-direction: column; }
            .top-header .brand-subtitle { max-width: 155px; }
        }

</style>



<style id="glame-login-matched-polish">
/* GLAME dashboard theme matched to login.php: deep blue, navy, and teal. */
:root {
  --glame-navy: #102B49;
  --glame-blue: #173B63;
  --glame-teal: #43B5A0;
  --glame-light: #DCE8F2;
  --glame-white: #F8FAFC;
  --glame-muted: #A8B7C9;
  --glame-border: rgba(16, 43, 73, .18);
}
html { background: var(--glame-light); }
body { background: #DCE8F2 !important; color: var(--glame-navy) !important; }
.top-header, header.top-header {
  background: linear-gradient(115deg, #102B49 0%, #173B63 58%, #0878D1 100%) !important;
  color: var(--glame-white) !important;
  border: 0 !important;
  box-shadow: 0 5px 18px rgba(16, 43, 73, .20) !important;
}
.top-header .brand-name, .top-header .brand-subtitle, .top-header .brand-icon,
.top-header .brand, .top-header a { color: var(--glame-white) !important; }
.top-header .header-button, .top-header .header-btn {
  background: rgba(255,255,255,.12) !important;
  color: var(--glame-white) !important;
  border: 1px solid rgba(255,255,255,.28) !important;
  border-radius: 13px !important;
}
.index-sidebar, .sidebar, .student-sidebar, .mobile-sidebar, .investigate-sidebar {
  background: #F8FAFC !important;
  color: var(--glame-navy) !important;
  border-right: 1px solid rgba(16, 43, 73, .18) !important;
}
.index-sidebar .sidebar-title, .sidebar-title { color: #52677D !important; }
.index-sidebar .sidebar-link, .sidebar .sidebar-link, .student-sidebar a,
.mobile-sidebar a, .investigate-sidebar a { color: var(--glame-navy) !important; }
.index-sidebar a.active, .sidebar a.active, .student-sidebar a.active,
.mobile-sidebar a.active, .investigate-sidebar a.active, [aria-current="page"] {
  background: var(--glame-teal) !important;
  color: #061522 !important;
  border: 1px solid rgba(16, 43, 73, .16) !important;
  border-radius: 12px !important;
  box-shadow: 0 3px 0 rgba(16, 43, 73, .18) !important;
}
.index-menu-button, .menu-button, .mobile-menu-button, button[aria-label*="menu" i] {
  background: var(--glame-teal) !important;
  color: #061522 !important;
  border: 1px solid rgba(16, 43, 73, .20) !important;
  box-shadow: 0 3px 0 rgba(16, 43, 73, .18) !important;
}
.index-welcome, .welcome-card, .intro-banner {
  background: linear-gradient(120deg, #102B49 0%, #173B63 72%, #0878D1 100%) !important;
  color: var(--glame-white) !important;
  border: 1px solid rgba(255,255,255,.18) !important;
  border-radius: 22px !important;
  box-shadow: 0 6px 18px rgba(16, 43, 73, .16) !important;
}
.index-welcome h1, .index-welcome h2, .index-welcome p, .welcome-card h1,
.welcome-card h2, .welcome-card p, .intro-banner h1, .intro-banner h2, .intro-banner p { color: var(--glame-white) !important; }
.index-feature-button, .primary-button, .btn-primary, input[type="submit"] {
  background: linear-gradient(135deg, #DCE8F2, #43B5A0) !important;
  color: #061522 !important;
  border: 1px solid rgba(16, 43, 73, .18) !important;
  border-radius: 12px !important;
  box-shadow: 0 4px 12px rgba(16, 43, 73, .12) !important;
  font-weight: 750 !important;
}
.index-feature-card, .index-quick-card, .card, .panel, .content-card, .stat-card,
.activity-card, .lesson-card, .game-card, .investigation-card, .progress-card,
.profile-card, .quick-action-card, .dashboard-card, .section-card {
  border-color: rgba(16, 43, 73, .18) !important;
}
:focus-visible { outline: 3px solid var(--glame-teal) !important; outline-offset: 3px; }
table th { background: var(--glame-navy) !important; color: var(--glame-white) !important; }
table td { border-color: #DCE8F2 !important; }
@media (max-width: 700px) {
  .top-header { background: linear-gradient(115deg, #102B49, #173B63, #0878D1) !important; }
  .index-welcome { color: var(--glame-white) !important; }
}
</style>

</head>


<body>


<!-- =========================================================
     HEADER
========================================================= -->

<header class="top-header">


    <!-- BRAND -->

    <div class="brand">


        <div class="brand-icon brand-logo">

            <img
                src="./G-logo.png"
                alt="MeasureMate Logo"
            >

        </div>


        <div class="brand-text">

            <div class="brand-name">

                GLAME

            </div>


            <div class="brand-subtitle">

                Games.
                Lessons.
                Activity.
                Measure.
                Explore.

            </div>

        </div>

    </div>


    <!-- HEADER BUTTONS -->

    <div class="header-actions">


        <!-- SETTINGS -->

        <button
            class="header-button"
            onclick="window.location.href='index.php?page=settings'"
            title="Settings"
        >

            ⚙️

        </button>


        <!-- PROFILE -->

        <a
            href="profile.php"
            class="header-button header-profile-avatar"
            title="View profile"
            aria-label="Open your profile"
            style="text-decoration: none;"
        >
            <?php if ($userProfilePic !== ""): ?>
                <img src="<?php echo htmlspecialchars($userProfilePic, ENT_QUOTES, "UTF-8"); ?>" alt="Your profile photo">
            <?php else: ?>
                <?php echo htmlspecialchars($profileInitial, ENT_QUOTES, "UTF-8"); ?>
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

<aside
    class="index-sidebar"
    id="indexSidebar"
>


    <!-- STUDENT -->

    <div class="sidebar-title">

        STUDENT

    </div>


    <!-- HOME -->

    <a
        href="index.php?page=home"
        class="sidebar-link
        <?php echo ($page === "home")
            ? "active"
            : ""; ?>"
    >

        <span class="sidebar-link-icon">

            🏠

        </span>


        <span>

            Home

        </span>

    </a>
    
        <!-- GAMES -->

    <a
        href="games.php"
        class="sidebar-link"
    >

        <span class="sidebar-link-icon">

            🎮

        </span>


        <span>

            Games

        </span>

    </a>



    <!-- LESSONS -->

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
    
        <!-- ACTIVITIES -->

    <a
        href="activities.php"
        class="sidebar-link"
    >

        <span class="sidebar-link-icon">

            📝

        </span>


        <span>

            Activities

        </span>

    </a>


    <!-- MEASURE -->

    <a
        href="measure.php"
        class="sidebar-link"
    >

        <span class="sidebar-link-icon">

            📏

        </span>


        <span>

            Measure

        </span>

    </a>


    <!-- INVESTIGATE -->

    <a
        href="investigate.php"
        class="sidebar-link"
    >

        <span class="sidebar-link-icon">

            🔎

        </span>


        <span>

            Explore

        </span>

    </a>







    <!-- PROGRESS -->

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


    <!-- SETTINGS -->

    <div class="sidebar-title">

        ACCOUNT

    </div>


    <!-- SETTINGS -->

    <a
        href="index.php?page=settings"
        class="sidebar-link
        <?php echo ($page === "settings")
            ? "active"
            : ""; ?>"
    >

        <span class="sidebar-link-icon">

            ⚙️

        </span>


        <span>

            Settings

        </span>

    </a>

                 <a
            href="logout.php"
            class="sidebar-logout"
            onclick="
                return confirm(
                    'Are you sure you want to logout?'
                );
            "
        >

            🚪 Logout

        </a>


    <!-- PROFILE -->

    <div class="sidebar-profile">


        <a href="profile.php" class="sidebar-profile-link" aria-label="View your profile">
            <div class="sidebar-profile-user">
                <div class="sidebar-avatar">
                    <?php if ($userProfilePic !== ""): ?>
                        <img src="<?php echo htmlspecialchars($userProfilePic, ENT_QUOTES, "UTF-8"); ?>" alt="Your profile photo">
                    <?php else: ?>
                        <?php echo htmlspecialchars($profileInitial, ENT_QUOTES, "UTF-8"); ?>
                    <?php endif; ?>
                </div>
                <div class="sidebar-user-info">
                    <strong><?php echo htmlspecialchars($userName, ENT_QUOTES, "UTF-8"); ?></strong>
                    <span>Student · View profile</span>
                </div>
            </div>
        </a>


        <!-- LOGOUT -->

       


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
     MAIN CONTENT
========================================================= -->

<main class="index-main-content">


    <div class="index-content-container">



<?php if ($page === "home"): ?>


    <!-- =====================================================
         HOME
    ====================================================== -->

    <section class="index-welcome">


        <div class="index-welcome-content">


            <div class="index-welcome-icon">

                📚✨

            </div>


            <div>


                <h1>

                    Welcome to GLAME!

                </h1>


                <p>

                    Discover new ideas, explore interactive
                    lessons, explore questions, and test
                    what you know through fun learning
                    activities.

                </p>


            </div>


        </div>


    </section>



    <!-- START LEARNING -->

    <section class="index-section">


        <h2 class="index-section-title">

            🌟 Start Your Learning Journey

        </h2>


        <div class="index-feature-grid">


            <!-- LESSONS -->

            <article class="index-feature-card">


                <div class="index-feature-icon">

                    📚

                </div>


                <h3>

                    Lessons

                </h3>


                <p>

                    Learn about measurement, standard units,
                    organizing data, and scientific investigation.

                </p>


                <a
                    href="lessons.php"
                    class="index-feature-button"
                >

                    Start Learning

                </a>


            </article>



            <!-- INVESTIGATE -->

            <article class="index-feature-card">


                <div class="index-feature-icon">

                    🔎

                </div>


                <h3>

                    Explore

                </h3>


                <p>

                    Discover answers through interactive
                    scientific exploration activities.

                </p>


                <a
                    href="investigate.php"
                    class="index-feature-button"
                >

                    Explore

                </a>


            </article>



            <!-- GAMES -->

            <article class="index-feature-card">


                <div class="index-feature-icon">

                    🎮

                </div>


                <h3>

                    Games

                </h3>


                <p>

                    Test what you have learned through
                    fun measurement and science challenges.

                </p>


                <a
                    href="games.php"
                    class="index-feature-button"
                >

                    Play Games

                </a>


            </article>



            <!-- PROGRESS -->

            <article class="index-feature-card">


                <div class="index-feature-icon">

                    📊

                </div>


                <h3>

                    My Progress

                </h3>


                <p>

                    Check your learning progress,
                    completed lessons, and achievements.

                </p>


                <a
                    href="index.php?page=progress"
                    class="index-feature-button"
                >

                    View Progress

                </a>


            </article>


        </div>

    </section>



    <!-- QUICK ACTIVITIES -->

    <section class="index-section">


        <h2 class="index-section-title">

            ⚡ Quick Activities

        </h2>


        <div class="index-quick-grid">


            <!-- MEASURE -->

            <a
                href="measure.php"
                class="index-quick-card"
            >

                <span class="index-quick-icon">

                    📏

                </span>


                <span class="index-quick-title">

                    Measure

                </span>


                <span class="index-quick-description">

                    Practice measurement skills and standard units.

                </span>

            </a>



            <!-- GAMES -->

            <a
                href="games.php"
                class="index-quick-card"
            >

                <span class="index-quick-icon">

                    🎮

                </span>


                <span class="index-quick-title">

                    Practice Games

                </span>


                <span class="index-quick-description">

                    Learn while playing interactive games.

                </span>

            </a>



            <!-- ACTIVITIES -->

            <a
                href="index.php?page=activities"
                class="index-quick-card"
            >

                <span class="index-quick-icon">

                    📝

                </span>


                <span class="index-quick-title">

                    Activities

                </span>


                <span class="index-quick-description">

                    Complete learning activities and practice.

                </span>

            </a>


        </div>

    </section>



    <!-- LEARNING GOAL -->

    <section class="index-objective">


        <div class="index-objective-icon">

            💡

        </div>


        <div>


            <h2>

                Today's Learning Goal

            </h2>


            <p>

                Make accurate measurements using standard
                units for physical quantities and organize
                collected data when carrying out a scientific
                investigation.

            </p>


        </div>


    </section>



<?php elseif ($page === "activities"): ?>


    <!-- =====================================================
         ACTIVITIES
    ====================================================== -->

    <section class="index-page-header">


        <h1>

            📝 Activities

        </h1>


        <p>

            Complete activities and practice what you have learned.

        </p>


    </section>



    <section class="index-card">


        <h2>

            Learning Activities

        </h2>


        <p>

            Choose an activity below to practice your
            measurement and science skills.

        </p>



        <!-- ACTIVITY 1 -->

        <div class="index-activity">


            <div class="index-activity-icon">

                📏

            </div>


            <div>


                <h3>

                    Standard Units Activity

                </h3>


                <p>

                    Identify appropriate units for different
                    physical quantities.

                </p>


            </div>


        </div>



        <!-- ACTIVITY 2 -->

        <div class="index-activity">


            <div class="index-activity-icon">

                📊

            </div>


            <div>


                <h3>

                    Organizing Data

                </h3>


                <p>

                    Practice organizing measurements into
                    simple tables and data sets.

                </p>


            </div>


        </div>



        <!-- ACTIVITY 3 -->

        <div class="index-activity">


            <div class="index-activity-icon">

                🔬

            </div>


            <div>


                <h3>

                    Investigation Activity

                </h3>


                <p>

                    Observe evidence, analyze data, and
                    develop a scientific conclusion.

                </p>


            </div>


        </div>


    </section>



<?php elseif ($page === "progress"): ?>


    <!-- =====================================================
         PROGRESS
    ====================================================== -->

    <section class="index-page-header">


        <h1>

            📊 My Progress

        </h1>


        <p>

            Track your learning progress in MeasureMate.

        </p>


    </section>



    <section class="index-card">


        <h2>

            Learning Progress

        </h2>


        <div class="progress-summary">


            <div class="progress-box">


                <span class="progress-number">

                    0

                </span>


                <span class="progress-label">

                    Lessons Completed

                </span>


            </div>



            <div class="progress-box">


                <span class="progress-number">

                    0

                </span>


                <span class="progress-label">

                    Games Completed

                </span>


            </div>



            <div class="progress-box">


                <span class="progress-number">

                    0

                </span>


                <span class="progress-label">

                    Activities Completed

                </span>


            </div>



            <div class="progress-box">


                <span class="progress-number">

                    0

                </span>


                <span class="progress-label">

                    Achievements

                </span>


            </div>


        </div>



        <h3>

            Overall Progress

        </h3>


        <div class="progress-bar-container">


            <div class="progress-bar"></div>


        </div>


        <p>

            0% completed

        </p>


        <p>

            Complete lessons, games, and activities to
            increase your progress.

        </p>


    </section>



<?php elseif ($page === "settings"): ?>


    <!-- =====================================================
         SETTINGS
    ====================================================== -->

    <section class="index-page-header">


        <h1>

            ⚙️ Settings

        </h1>


        <p>

            Manage your MeasureMate preferences.

        </p>


    </section>



    <section class="index-card">


        <h2>

            Preferences

        </h2>



        <!-- SOUND -->

        <div class="setting-row">


            <div>


                <div class="setting-name">

                    🔊 Sound Effects

                </div>


                <div class="setting-description">

                    Enable sounds during learning activities.

                </div>


            </div>


            <input
                type="checkbox"
                id="soundToggle"
                checked
            >


        </div>



        <!-- REMINDERS -->

        <div class="setting-row">


            <div>


                <div class="setting-name">

                    🔔 Learning Reminders

                </div>


                <div class="setting-description">

                    Receive reminders to continue learning.

                </div>


            </div>


            <input
                type="checkbox"
                id="reminderToggle"
            >


        </div>



        <!-- ACCOUNT -->

        <div class="setting-row">


            <div>


                <div class="setting-name">

                    👤 Account

                </div>


                <div class="setting-description">

                    <?php
                    echo htmlspecialchars($userEmail);
                    ?>

                </div>


            </div>


            <a
                href="profile.php"
                class="index-feature-button"
                style="
                    margin-top: 0;
                    width: auto;
                "
            >

                Profile

            </a>


        </div>


    </section>



<?php endif; ?>


    </div>

</main>



<!-- =========================================================
     JAVASCRIPT
========================================================= -->

<script>
/* ===== INLINED FROM assets/js/app.js ===== */

</script>


<script>


/* =====================================================
   INDEX SIDEBAR
===================================================== */

function toggleIndexSidebar() {
    const sidebar = document.getElementById("indexSidebar");
    const overlay = document.getElementById("indexSidebarOverlay");
    const button = document.getElementById("indexMenuButton");
    if (!sidebar || !overlay) return;

    const shouldOpen = !sidebar.classList.contains("open");
    sidebar.classList.toggle("open", shouldOpen);
    overlay.classList.toggle("show", shouldOpen);
    if (button) {
        button.setAttribute("aria-expanded", shouldOpen ? "true" : "false");
        button.setAttribute("aria-label", shouldOpen ? "Close navigation menu" : "Open navigation menu");
        button.textContent = shouldOpen ? "×" : "☰";
    }
    document.body.style.overflow = shouldOpen && window.innerWidth <= 900 ? "hidden" : "";
}

function closeIndexSidebar() {
    const sidebar = document.getElementById("indexSidebar");
    const overlay = document.getElementById("indexSidebarOverlay");
    const button = document.getElementById("indexMenuButton");
    if (!sidebar || !overlay) return;

    sidebar.classList.remove("open");
    overlay.classList.remove("show");
    if (button) {
        button.setAttribute("aria-expanded", "false");
        button.setAttribute("aria-label", "Open navigation menu");
        button.textContent = "☰";
    }
    document.body.style.overflow = "";
}

/* =====================================================
   CLOSE SIDEBAR WHEN CLICKING A LINK
===================================================== */

document
    .querySelectorAll(
        ".index-sidebar a"
    )
    .forEach(function(link) {

        link.addEventListener(
            "click",
            function() {

                closeIndexSidebar();

            }
        );

    });


/* =====================================================
   CLOSE SIDEBAR WITH ESC
===================================================== */

document.addEventListener(
    "keydown",
    function(event) {

        if (event.key === "Escape") {

            closeIndexSidebar();

        }

    }
);


/* =====================================================
   CLOSE SIDEBAR WHEN WINDOW GETS BIGGER
===================================================== */

window.addEventListener(
    "resize",
    function() {

        if (window.innerWidth > 900) {

            closeIndexSidebar();

        }

    }
);

</script>



<script src="glame-voice.js?v=1.3" defer></script>
</body>

</html>