<?php

// Resolve the MeasureMate app root from this student page's location.
$measuremateRoot = __DIR__;

require_once __DIR__ . '/check_login.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/glame_session_access.php';


/*
|--------------------------------------------------------------------------
| CURRENT USER
|--------------------------------------------------------------------------
*/

$userId    = $_SESSION["user_id"] ?? 0;
$userName  = $_SESSION["user_name"] ?? "Student";
$userEmail = $_SESSION["user_email"] ?? "";
$userRole  = $_SESSION["user_role"] ?? "student";

if (empty($_SESSION['measure_csrf'])) {
    $_SESSION['measure_csrf'] = bin2hex(random_bytes(32));
}
$measureCsrfToken = (string)$_SESSION['measure_csrf'];

// Ensure the database connection is available, then load the saved profile photo
// (same behaviour as index.php so the header/sidebar avatar stays in sync).
if (!isset($conn) || !($conn instanceof mysqli)) {
    require_once __DIR__ . '/config.php';
require_once __DIR__ . '/glame_session_access.php';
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
| CURRENT PAGE
|--------------------------------------------------------------------------
*/

$measureTeacherId = glameGetAssignedTeacherId($conn, (int)$userId);
$measureAccess = array_fill(1, 8, false);
for ($measureWeek = 1; $measureWeek <= 8; $measureWeek++) {
    $measureAccess[$measureWeek] = glameSessionIsUnlocked($conn, (int)$userId, $measureWeek);
}
$measureRequested = isset($_GET["week"]) || isset($_GET["session"]);
$measureSession = max(1, min(8, (int)($_GET["week"] ?? $_GET["session"] ?? 1)));
if ($measureRequested) glameRequireSessionAccess($conn, (int)$userId, $measureSession, "Measure");

$currentPage = "measure";

?>

<!DOCTYPE html>

<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Measure - MeasureMate</title>

<style>

/* =====================================================================
   GLAME STUDENT UI — MEASURE PAGE
   One consolidated stylesheet that reproduces the final, effective
   design of index.php (header, menu button, sidebar, cards, buttons).
===================================================================== */

:root {
    --glame-ink: #17283f;
    --glame-muted: #64748b;
    --glame-navy: #1c304b;
    --glame-blue: #294866;
    --glame-teal: #55bcae;
    --glame-teal-dark: #218d87;
    --glame-paper: #f3f6fa;
    --glame-white: #ffffff;
    --glame-border: #dce5ee;
    --glame-shadow: 0 10px 28px rgba(23, 40, 63, .075);
    --glame-shadow-sm: 0 7px 20px rgba(23, 40, 63, .055);
    --glame-shadow-hover: 0 13px 28px rgba(23, 40, 63, .09);
    --glame-danger: #b64d4d;
    --header-h: 70px;
    --menu-size: 42px;
    --control-size: 40px;
}

*, *::before, *::after { box-sizing: border-box; }

html {
    background: var(--glame-paper);
    scroll-behavior: smooth;
    max-width: 100%;
    overflow-x: hidden;
}

body {
    margin: 0;
    min-height: 100vh;
    max-width: 100%;
    overflow-x: hidden;
    background: linear-gradient(135deg, #f5f7fb 0%, #edf3f7 100%);
    color: var(--glame-ink);
    font-family: Inter, "Segoe UI", Roboto, Arial, sans-serif;
    font-size: 15px;
    line-height: 1.5;
    -webkit-font-smoothing: antialiased;
}

button, input, select, textarea { font: inherit; }
button, a { -webkit-tap-highlight-color: transparent; }
a { text-decoration: none; }
img, svg, canvas, video { max-width: 100%; }

a:focus-visible,
button:focus-visible {
    outline: 3px solid rgba(85, 188, 174, .55);
    outline-offset: 3px;
}


/* =====================================================
   TOPBAR + MENU BUTTON
   Matches the lessons.php topbar (70px desktop / 66px phones).
   Scoped to header.top-header and marked !important because
   assets/css/glame-mobile.css and glame-student-layout.css load after
   this stylesheet and can otherwise override these values.
===================================================== */
header.top-header {
    position: fixed !important;
    top: 0 !important; left: 0 !important; right: 0 !important;
    width: 100% !important;
    height: var(--header-h) !important;
    min-height: var(--header-h) !important;
    box-sizing: border-box !important;
    padding: 10px 24px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    background: rgba(255, 255, 255, .96) !important;
    color: var(--glame-ink) !important;
    border: 0 !important;
    border-bottom: 1px solid var(--glame-border) !important;
    border-radius: 0 !important;
    box-shadow: 0 4px 18px rgba(23, 40, 63, .045) !important;
    -webkit-backdrop-filter: blur(12px) !important;
    backdrop-filter: blur(12px) !important;
    z-index: 1200 !important;
}

header.top-header .brand {
    position: absolute !important;
    left: 50% !important;
    top: 50% !important;
    transform: translate(-50%, -50%) !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 10px !important;
    min-width: 0 !important;
    max-width: calc(100% - 190px) !important;
    margin: 0 !important;
    text-align: center !important;
    text-decoration: none !important;
}

header.top-header .brand-logo {
    width: 44px !important; height: 44px !important;
    min-width: 44px !important;
    flex: 0 0 44px !important;
    padding: 5px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    box-sizing: border-box !important;
    background: #eef5f8 !important;
    border: 1px solid #d7e3ea !important;
    border-radius: 15px !important;
}

header.top-header .brand-logo img {
    display: block !important;
    width: 100% !important; height: 100% !important;
    object-fit: contain !important;
}

header.top-header .brand-text {
    min-width: 0 !important;
    text-align: center !important;
}

header.top-header .brand-name {
    margin: 0 !important;
    font-size: 22px !important;
    line-height: 1.2 !important;
    font-weight: 850 !important;
    letter-spacing: 1.5px !important;
    color: transparent !important;
    background: linear-gradient(90deg, #1685d1, #218d87, #7b55cf) !important;
    -webkit-background-clip: text !important;
    background-clip: text !important;
    -webkit-text-fill-color: transparent !important;
}

header.top-header .brand-subtitle {
    display: block !important;
    margin-top: 2px !important;
    font-size: 10px !important;
    line-height: 1.4 !important;
    font-weight: 700 !important;
    letter-spacing: .7px !important;
    color: var(--glame-muted) !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
}

header.top-header .header-actions {
    position: absolute !important;
    top: 50% !important;
    right: 24px !important;
    transform: translateY(-50%) !important;
    display: flex !important;
    align-items: center !important;
    justify-content: flex-end !important;
    gap: 9px !important;
    margin: 0 !important;
}

header.top-header .header-button {
    width: 39px !important; height: 39px !important;
    min-width: 39px !important; min-height: 39px !important;
    box-sizing: border-box !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    overflow: hidden !important;
    padding: 0 !important;
    border: 1px solid #dbe5ec !important;
    border-radius: 13px !important;
    background: #f0f5f8 !important;
    color: var(--glame-navy) !important;
    font-size: 19px !important;
    line-height: 1 !important;
    text-decoration: none !important;
    transition: background .2s ease, border-color .2s ease, transform .2s ease;
}

header.top-header .header-button:hover {
    background: transparent !important;
    border-color: transparent !important;
    transform: none !important;
    box-shadow: none !important;
    outline: none !important;
}

header.top-header .header-profile-avatar {
    width: 42px !important;
    height: 42px !important;
    min-width: 42px !important;
    min-height: 42px !important;
    border: 2px solid #d9e8eb !important;
    border-radius: 50% !important;
    background: linear-gradient(135deg, #218d87, #6bc7b6) !important;
    color: #fff !important;
    font-size: 16px !important;
    font-weight: 800 !important;
    overflow: hidden !important;
    outline: none !important;
    box-shadow: none !important;
    transform: none !important;
    -webkit-tap-highlight-color: transparent !important;
}

header.top-header .header-profile-avatar:hover {
    background: linear-gradient(135deg, #218d87, #6bc7b6) !important;
    transform: none !important;
    box-shadow: none !important;
    outline: none !important;
}

.header-profile-avatar img,
.sidebar-avatar img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50% !important;
}
/* Menu button (hamburger / close) */
button.index-menu-button {
    position: fixed !important;
    top: calc((var(--header-h) - var(--menu-size)) / 2) !important;
    left: 16px !important;
    width: var(--menu-size) !important; height: var(--menu-size) !important;
    min-width: var(--menu-size) !important; min-height: var(--menu-size) !important;
    padding: 0 !important;
    box-sizing: border-box !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    border: 1px solid rgba(23, 43, 67, .18) !important;
    border-radius: 12px !important;
    background: linear-gradient(135deg, #D5EAF5 0%, #63C5B5 100%) !important;
    color: #172B43 !important;
    font-size: 23px !important;
    font-weight: 800 !important;
    line-height: 1 !important;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(23, 43, 67, .18) !important;
    transition: background .2s ease, box-shadow .2s ease;
    z-index: 1210 !important;
}

button.index-menu-button::after { content: ""; position: absolute; inset: -4px; } /* larger tap area */

button.index-menu-button:hover {
    background: linear-gradient(135deg, #B9DFED 0%, #42B6A7 100%) !important;
    box-shadow: 0 5px 14px rgba(23, 43, 67, .22) !important;
}

@media (max-width: 650px) {
    :root { --header-h: 66px; --menu-size: 38px; }

    header.top-header {
        height: 66px !important; min-height: 66px !important;
        padding: 8px 10px 8px 60px !important;
    }
    header.top-header .brand {
        left: 60px !important; right: auto !important;
        top: 50% !important;
        transform: translateY(-50%) !important;
        justify-content: flex-start !important;
        gap: 7px !important;
        max-width: calc(100% - 160px) !important;
    }
    header.top-header .brand-logo {
        width: 37px !important; height: 37px !important;
        min-width: 37px !important; flex-basis: 37px !important;
        padding: 4px !important;
        border-radius: 12px !important;
    }
    header.top-header .brand-text { text-align: left !important; }
    header.top-header .brand-name { font-size: 17px !important; }
    header.top-header .brand-subtitle {
        font-size: 8px !important;
        letter-spacing: .35px !important;
        max-width: 190px !important;
    }
    header.top-header .header-actions { right: 9px !important; gap: 5px !important; }
    header.top-header .header-button {
        width: 34px !important; height: 34px !important;
        min-width: 34px !important; min-height: 34px !important;
        border-radius: 10px !important;
        font-size: 15px !important;
    }
    header.top-header .header-profile-avatar {
        width: 34px !important; height: 34px !important;
        min-width: 34px !important; min-height: 34px !important;
        font-size: 14px !important;
    }
    button.index-menu-button {
        top: 12px !important; left: 10px !important;
        font-size: 22px !important;
    }
}

@media (max-width: 380px) {
    header.top-header .brand-subtitle { display: none !important; }
    header.top-header .brand-name { font-size: 15px !important; }
    header.top-header .header-actions { right: 6px !important; }
    header.top-header .header-button,
    header.top-header .header-profile-avatar {
        width: 30px !important; height: 30px !important;
        min-width: 30px !important; min-height: 30px !important;
    }
}

/* =====================================================================
   SIDEBAR
===================================================================== */

aside.index-sidebar {
    position: fixed !important;
    top: var(--header-h) !important;
    left: 0 !important;
    width: min(300px, 84vw) !important;
    height: calc(100vh - var(--header-h)) !important;
    height: calc(100dvh - var(--header-h)) !important;
    padding: 22px 16px 26px;
    background: #fff;
    color: var(--glame-ink);
    border-right: 1px solid var(--glame-border);
    border-radius: 0 18px 0 0;
    box-shadow: 12px 0 32px rgba(23, 40, 63, .08);
    overflow-x: hidden;
    overflow-y: auto;
    overscroll-behavior: contain;
    transform: translateX(-105%) !important;
    visibility: hidden !important;
    transition: transform .28s ease, visibility .28s ease;
    z-index: 1150 !important;
}

aside.index-sidebar.open {
    transform: translateX(0) !important;
    visibility: visible !important;
}

.index-sidebar .sidebar-title {
    margin: 10px 12px 12px;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.4px;
    color: #8493a4;
}

.index-sidebar .sidebar-link {
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 46px;
    padding: 12px 14px;
    margin-bottom: 5px;
    border: 1px solid transparent;
    border-radius: 11px;
    color: #475a70;
    font-size: 13px;
    font-weight: 650;
    transition: background .2s ease, color .2s ease, border-color .2s ease, transform .2s ease;
}

.index-sidebar .sidebar-link:hover {
    background: #eef8f6;
    border-color: #d9efea;
    color: var(--glame-teal-dark);
    transform: translateX(2px);
}

.index-sidebar .sidebar-link.active {
    background: linear-gradient(110deg, var(--glame-navy), #315a70);
    border-color: transparent;
    color: #fff;
    box-shadow: 0 5px 12px rgba(28, 48, 75, .15);
}

.index-sidebar .sidebar-link.active:hover { transform: none; }

.index-sidebar .sidebar-link-icon {
    width: 25px;
    flex-shrink: 0;
    text-align: center;
    font-size: 17px;
}

.index-sidebar .sidebar-logout {
    display: block;
    margin-top: 8px;
    padding: 10px 12px;
    border: 1px solid transparent;
    border-radius: 10px;
    color: var(--glame-danger);
    font-size: 14px;
    font-weight: 600;
    transition: background .2s ease, border-color .2s ease;
}

.index-sidebar .sidebar-logout:hover {
    background: #fff1f0;
    border-color: #f8dedd;
}

.index-sidebar .sidebar-profile {
    margin-top: 28px;
    padding-top: 18px;
    border-top: 1px solid #e9eef3;
}

.sidebar-profile-link {
    display: block;
    color: inherit;
    border-radius: 12px;
}

.index-sidebar .sidebar-profile-user {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 8px;
    padding: 12px;
    border-radius: 12px;
    background: #f7f9fb;
    transition: background .2s ease;
}

.sidebar-profile-link:hover .sidebar-profile-user { background: #eef8f6; }

.index-sidebar .sidebar-avatar {
    width: 42px;
    height: 42px;
    flex: 0 0 auto;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border: 1px solid #d6e8e5;
    border-radius: 50%;
    background: linear-gradient(135deg, #e6f6f2, #e9f0f8);
    color: var(--glame-teal-dark);
    font-size: 16px;
    font-weight: 800;
}

.index-sidebar .sidebar-avatar img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.index-sidebar .sidebar-user-info {
    min-width: 0;
    display: flex;
    flex-direction: column;
}

.index-sidebar .sidebar-user-info strong {
    font-size: 14px;
    color: var(--glame-ink);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.index-sidebar .sidebar-user-info span {
    font-size: 12px;
    color: var(--glame-muted);
}

/* Overlay sits below the header, above the page */
.index-sidebar-overlay {
    position: fixed !important;
    inset: var(--header-h) 0 0 0 !important;
    background: rgba(18, 32, 50, .42);
    -webkit-backdrop-filter: blur(2px);
    backdrop-filter: blur(2px);
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
    transition: opacity .25s ease, visibility .25s ease;
    z-index: 1100 !important;
}

.index-sidebar-overlay.show {
    opacity: 1;
    visibility: visible;
    pointer-events: auto;
}


/* =====================================================================
   MAIN CONTENT
===================================================================== */

.index-main-content {
    min-width: 0;
    min-height: 100vh;
    padding: calc(var(--header-h) + 28px) 28px 48px;
}

.index-content-container {
    width: 100%;
    max-width: 1160px;
    margin: 0 auto;
}

.measure-page {
    width: 100%;
    min-width: 0;
}


/* =====================================================================
   SHARED CARD SURFACE
===================================================================== */

.measure-header,
.measure-intro,
.measurement-card,
.challenge-card {
    background: var(--glame-white);
    border: 1px solid var(--glame-border);
    border-radius: 18px;
    box-shadow: var(--glame-shadow);
}


/* =====================================================================
   PAGE HEADER
===================================================================== */

.measure-header {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 22px;
    margin-bottom: 22px;
}

.measure-header-icon {
    width: 56px;
    height: 56px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #d9ebe7;
    border-radius: 15px;
    background: linear-gradient(135deg, #e8f7f3, #edf3fa);
    font-size: 28px;
}

.measure-header h1 {
    margin: 0 0 4px;
    color: var(--glame-ink);
    font-size: clamp(22px, 3vw, 28px);
    font-weight: 800;
    letter-spacing: -.35px;
    line-height: 1.2;
}

.measure-header p {
    margin: 0;
    color: var(--glame-muted);
    font-size: 14px;
    line-height: 1.6;
}


/* =====================================================================
   INTRO
===================================================================== */

.measure-intro {
    padding: clamp(19px, 3vw, 28px);
    margin-bottom: 22px;
    background: linear-gradient(110deg, #edf8f6, #fff);
}

.measure-intro h2 {
    margin: 0 0 10px;
    color: var(--glame-ink);
    font-size: 20px;
    font-weight: 800;
    letter-spacing: -.3px;
}

.measure-intro p {
    margin: 0;
    color: var(--glame-muted);
    font-size: 14px;
    line-height: 1.7;
}


/* =====================================================================
   MEASUREMENT TYPES
===================================================================== */

.measurement-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 22px;
}

.measurement-card {
    position: relative;
    overflow: hidden;
    min-width: 0;
    padding: 22px;
    box-shadow: var(--glame-shadow-sm);
    transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
}

.measurement-card::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, #218d87, #77c9b9);
}

.measurement-card:hover {
    transform: translateY(-3px);
    border-color: #c7e5df;
    box-shadow: var(--glame-shadow-hover);
}

.measurement-card-icon {
    width: 51px;
    height: 51px;
    margin-bottom: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #d9ebe7;
    border-radius: 15px;
    background: linear-gradient(135deg, #e8f7f3, #edf3fa);
    font-size: 26px;
}

.measurement-card h3 {
    margin: 0 0 8px;
    color: var(--glame-ink);
    font-size: 17px;
    font-weight: 800;
}

.measurement-card p {
    margin: 0;
    color: var(--glame-muted);
    font-size: 13px;
    line-height: 1.7;
}


/* =====================================================================
   CHALLENGE
===================================================================== */

.challenge-card {
    margin-top: 0;
    padding: clamp(19px, 3vw, 28px);
}

.challenge-top {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 20px;
}

.challenge-title {
    margin: 0;
    color: var(--glame-ink);
    font-size: 20px;
    font-weight: 800;
    letter-spacing: -.3px;
}

.score-box {
    padding: 9px 15px;
    border: 1px solid #d9ebe7;
    border-radius: 12px;
    background: #e9f6f3;
    color: var(--glame-teal-dark);
    font-size: 14px;
    font-weight: 800;
    white-space: nowrap;
}

.question-progress {
    height: 10px;
    margin-bottom: 22px;
    overflow: hidden;
    border-radius: 999px;
    background: #e7eef2;
}

.question-progress-bar {
    width: 0%;
    height: 100%;
    border-radius: 999px;
    background: linear-gradient(90deg, #218d87, #65c6b3);
    transition: width .3s ease;
}

.question-number {
    margin-bottom: 6px;
    color: var(--glame-teal-dark);
    font-size: 13px;
    font-weight: 800;
    letter-spacing: .3px;
}

.question-text {
    margin-bottom: 22px;
    color: var(--glame-ink);
    font-size: clamp(17px, 2.2vw, 21px);
    font-weight: 800;
    line-height: 1.5;
}

.answer-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 18px;
}

.answer-button {
    width: 100%;
    min-height: 52px;
    padding: 13px 15px;
    border: 2px solid var(--glame-border);
    border-radius: 12px;
    background: #fbfcfd;
    color: var(--glame-ink);
    font-size: 15px;
    font-weight: 650;
    line-height: 1.4;
    text-align: left;
    cursor: pointer;
    transition: border-color .2s ease, background .2s ease, transform .2s ease;
}

.answer-button:hover:not(:disabled) {
    border-color: var(--glame-teal);
    background: #eef8f6;
    transform: translateY(-1px);
}

.answer-button.correct {
    background: #dcfce7;
    border-color: #22c55e;
    color: #166534;
}

.answer-button.wrong {
    background: #fee2e2;
    border-color: #ef4444;
    color: #991b1b;
}

.answer-button.disabled,
.answer-button:disabled { cursor: default; }

.feedback-box {
    display: none;
    margin-bottom: 18px;
    padding: 14px 16px;
    border-radius: 14px;
    font-size: 14px;
    font-weight: 650;
    line-height: 1.6;
}

.feedback-box.correct-feedback {
    display: block;
    background: #dcfce7;
    color: #166534;
    border: 1px solid #86efac;
}

.feedback-box.wrong-feedback {
    display: block;
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fca5a5;
}

.challenge-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

/* Buttons — same treatment as .index-feature-button on index.php */
.challenge-button {
    display: inline-block;
    max-width: 100%;
    padding: 12px 22px;
    border: 1px solid transparent;
    border-radius: 10px;
    background: linear-gradient(105deg, #d9edf0, #59bfae);
    color: #102c3b;
    font-size: 14px;
    font-weight: 800;
    line-height: 20px;
    text-align: center;
    cursor: pointer;
    transition: background .2s ease, transform .2s ease;
}

.challenge-button:hover {
    background: linear-gradient(105deg, #cbe7e9, #43ad9d);
    transform: translateY(-1px);
}

.challenge-button:active { transform: translateY(1px); }

.next-button,
.restart-button { display: none; }

.challenge-start,
.challenge-result {
    text-align: center;
    padding: 18px 8px;
}

.challenge-result { display: none; }

.challenge-start-icon,
.result-icon {
    margin-bottom: 12px;
    font-size: 54px;
    line-height: 1.1;
}

.challenge-start h2,
.challenge-result h2 {
    margin: 0 0 10px;
    color: var(--glame-ink);
    font-size: 22px;
    font-weight: 800;
    letter-spacing: -.3px;
}

.challenge-start p {
    max-width: 650px;
    margin: 0 auto 22px;
    color: var(--glame-muted);
    font-size: 14px;
    line-height: 1.7;
}

.result-score {
    margin: 10px 0;
    color: var(--glame-teal-dark);
    font-size: 36px;
    font-weight: 800;
}

.result-message {
    max-width: 560px;
    margin: 0 auto 24px;
    color: var(--glame-muted);
    font-size: 14px;
    line-height: 1.7;
}


/* =====================================================================
   RESPONSIVE
===================================================================== */

@media (max-width: 900px) {
    .index-main-content { padding: calc(var(--header-h) + 22px) 18px 38px; }
    .measurement-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

@media (max-width: 768px) {
    .answer-grid { grid-template-columns: 1fr; }
    .challenge-top { flex-direction: column; align-items: flex-start; }
}

@media (max-width: 650px) {
    :root {
        --header-h: 66px;
        --menu-size: 38px;
        --control-size: 38px;
    }

    .index-main-content { padding: calc(var(--header-h) + 16px) 12px 30px; }

    .measure-header { padding: 18px; gap: 13px; align-items: flex-start; border-radius: 16px; }
    .measure-header-icon { width: 48px; height: 48px; font-size: 24px; }
    .measure-header h1 { font-size: 22px; }

    .measurement-grid { grid-template-columns: 1fr; gap: 14px; }
    .measurement-card { padding: 20px; }
}

@media (max-width: 380px) {
    :root { --control-size: 36px; }
}

@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
        scroll-behavior: auto !important;
        transition-duration: .01ms !important;
        animation-duration: .01ms !important;
        animation-iteration-count: 1 !important;
    }
}


/* TPIC-aligned Measure workspace */
.glame-flow{display:flex;flex-wrap:wrap;gap:8px;margin-top:18px}
.glame-flow span{padding:8px 11px;border:1px solid #dce5ee;border-radius:10px;background:#f7fafc;color:#52657a;font-size:12px;font-weight:800}
.glame-flow .flow-current{background:#e5f4f1;border-color:#b9dfd7;color:#167d77}
.measure-session-panel,.measure-workspace,.measurement-log-card{margin-bottom:20px;padding:22px;background:#fff;border:1px solid var(--glame-border);border-radius:18px;box-shadow:var(--glame-shadow)}
.session-panel-heading,.log-heading,.tool-card-top{display:flex;justify-content:space-between;align-items:flex-start;gap:16px}
.session-panel-heading h2,.log-heading h2{margin:3px 0 5px;font-size:20px;color:var(--glame-ink)}
.session-panel-heading p,.log-heading p{margin:0;color:var(--glame-muted);font-size:13px}
.eyebrow{display:block;color:var(--glame-teal-dark);font-size:10px;font-weight:850;letter-spacing:1.2px}
.session-count{padding:8px 12px;background:#eaf6f3;border:1px solid #d1e9e3;border-radius:10px;color:#218d87;font-size:12px;font-weight:800;white-space:nowrap}
.session-selector{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px;margin-top:18px}
.session-choice{display:flex;align-items:center;gap:10px;min-height:54px;padding:9px 11px;text-align:left;border:1px solid #dce5ee;border-radius:12px;background:#fbfcfd;color:#43566b;cursor:pointer;transition:.2s}
.session-choice b{display:grid;place-items:center;width:30px;height:30px;flex:0 0 30px;border-radius:9px;background:#edf3f7;color:#294866;font-size:12px}
.session-choice span{font-size:12px;font-weight:750;line-height:1.3}
.session-choice:hover,.session-choice.active{border-color:#8bcfc1;background:#eef8f6;color:#167d77}
.session-choice.active b{background:#218d87;color:white}
.session-choice:disabled{opacity:.48;cursor:not-allowed;background:#eef1f4;border-style:dashed}.session-choice:disabled:hover{border-color:#dce5ee;background:#eef1f4;color:#64748b}
.measure-session-heading{display:flex;align-items:center;gap:14px;margin-bottom:18px}
.measure-session-icon{display:grid;place-items:center;width:54px;height:54px;flex:0 0 54px;border-radius:15px;background:linear-gradient(135deg,#e8f7f3,#edf3fa);font-size:27px}
.measure-session-heading h2{margin:2px 0 3px;color:var(--glame-ink);font-size:22px}
.measure-session-heading p{margin:0;color:var(--glame-muted);font-size:13px}
.measure-instructions-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:18px}
.instruction-card{padding:15px 16px;border:1px solid #dce8ef;border-radius:13px;background:#f8fbfd}
.instruction-card h3{margin:0 0 7px;color:#294866;font-size:14px}
.instruction-card p{margin:0;color:#5c6e80;font-size:13px;line-height:1.65}
.tagalog-card{background:#f2f8f5;border-color:#d7eae2}
.tagalog-card h3{color:#218d87}
.measure-tool-card{padding:19px;border:1px solid #dce5ee;border-radius:15px;background:#fff}
.tool-card-top{align-items:center;margin-bottom:8px}
.tool-card-top h3{margin:3px 0 0;font-size:18px;color:var(--glame-ink)}
.simulated-label{padding:6px 9px;border-radius:8px;background:#fff5dc;color:#8a6418;font-size:11px;font-weight:800}
.measure-task-description{margin:8px 0 16px;color:#627387;font-size:13px;line-height:1.65}
.measure-task-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px}
.measure-field{display:flex;flex-direction:column;gap:6px;min-width:0}
.measure-field label{color:#344b62;font-size:12px;font-weight:800}
.measure-field input,.measure-field select,.measure-field textarea{width:100%;min-height:44px;padding:10px 12px;border:1px solid #cfdbe5;border-radius:10px;background:#fff;color:#20354b;font-size:14px}
.measure-field textarea{min-height:84px;resize:vertical}
.measure-field small{color:#738397;font-size:11px;line-height:1.45}
.measure-data-table{width:100%;border-collapse:collapse;margin:12px 0;font-size:13px}
.measure-data-table th,.measure-data-table td{padding:10px;border:1px solid #dce5ee;text-align:left}
.measure-data-table th{background:#edf4f7;color:#294866}
.measure-data-table input{width:100%;min-width:75px;min-height:38px;padding:7px;border:1px solid #cfdbe5;border-radius:7px}
.measure-action-row{display:flex;flex-wrap:wrap;gap:9px;margin-top:17px}
.measure-secondary-button{min-height:42px;padding:10px 15px;border:1px solid #d4e0e8;border-radius:10px;background:#f6f9fb;color:#294866;font-size:13px;font-weight:800;cursor:pointer}
.measure-secondary-button:hover{background:#eaf4f5;border-color:#b8dcd5}
.measure-feedback{display:none;margin-top:15px;padding:12px 14px;border-radius:11px;font-size:13px;font-weight:700;line-height:1.6}
.measure-feedback.show{display:block}
.measure-feedback.success{background:#e5f7eb;border:1px solid #a8dfb9;color:#17633a}
.measure-feedback.info{background:#fff6df;border:1px solid #f1d994;color:#795914}
.measure-feedback.error{background:#fff0ef;border:1px solid #f2c4c0;color:#983b35}
.measure-hint{margin-top:12px;padding:12px 14px;border-left:3px solid #55bcae;background:#f0f8f6;color:#456477;font-size:13px;line-height:1.6}
.measure-result-panel{margin-top:15px;padding:16px;border:1px solid #d5e9e2;border-radius:12px;background:#f3faf7;color:#315c54;font-size:13px;line-height:1.65}
.measure-result-panel h4{margin:0 0 8px;color:#176e68}
.measure-navigation{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:18px}
.measure-navigation span{color:#718195;font-size:12px;text-align:center}
.measurement-log-card{overflow:hidden}
.measure-log-table-wrap{overflow-x:auto;margin-top:15px}
.measure-log-table{width:100%;border-collapse:collapse;min-width:650px;font-size:12px}
.measure-log-table th,.measure-log-table td{padding:11px 10px;border-bottom:1px solid #e5ebf0;text-align:left}
.measure-log-table th{background:#f3f7fa;color:#40566d;font-weight:800}
.storage-note{margin:12px 0 0;color:#7a8998;font-size:11px}
.measure-inline-note{padding:10px 12px;background:#f2f7fa;border-radius:9px;color:#586e82;font-size:12px}
.measure-complete-pill{display:inline-block;padding:4px 8px;border-radius:20px;background:#e2f5e9;color:#17633a;font-size:10px;font-weight:800}
@media(max-width:850px){.session-selector{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.measure-session-panel,.measure-workspace,.measurement-log-card{padding:15px;border-radius:15px}.session-panel-heading,.log-heading{flex-direction:column}.measure-instructions-grid,.measure-task-grid{grid-template-columns:1fr}.measure-session-heading h2{font-size:19px}.tool-card-top{align-items:flex-start;flex-direction:column}.measure-navigation{flex-wrap:wrap}.measure-navigation span{order:3;width:100%}.measure-action-row button{flex:1 1 100%}.session-choice{min-height:58px;padding:8px}.session-choice span{font-size:11px}}


/* Clearer Measure page hierarchy and spacing */
.measure-page{max-width:1120px;margin:0 auto;display:flex;flex-direction:column;gap:18px}
.measure-header{position:relative;display:flex;align-items:center;gap:18px;margin:0;padding:24px 28px;border:1px solid #d9e5ee;border-radius:20px;background:linear-gradient(115deg,#fff 0%,#f0f8fa 58%,#e8f6f2 100%);box-shadow:0 8px 24px rgba(23,40,63,.055)}
.measure-header-icon{width:62px;height:62px;border-radius:18px;font-size:30px;background:#e2f2f1;border:1px solid #cfe7e2}
.measure-hero-copy{min-width:0}.measure-hero-copy .eyebrow{margin-bottom:4px}.measure-header h1{font-size:30px;margin:0 0 5px}.measure-header p{font-size:14px}.measure-hero-tag{margin-left:auto;align-self:center;padding:8px 12px;border:1px solid #d4e5ed;border-radius:30px;background:#fff;color:#496278;font-size:12px;font-weight:800;white-space:nowrap}
.measure-intro{display:grid;grid-template-columns:minmax(220px,1fr) auto;align-items:center;gap:18px;margin:0;padding:17px 21px;border-radius:16px;background:#fff;box-shadow:0 5px 18px rgba(23,40,63,.04)}
.measure-intro h2{font-size:16px;margin:0 0 4px}.measure-intro p{font-size:13px;line-height:1.55}.glame-flow{display:flex;flex-wrap:wrap;justify-content:flex-end;gap:6px;margin:0}.glame-flow span{padding:7px 9px;font-size:11px;border-radius:8px}
.measure-session-panel{margin:0;padding:20px 22px;border-radius:17px}.session-panel-heading{align-items:center}.session-panel-heading h2{font-size:19px}.session-panel-heading p{margin-top:3px}.session-count{font-size:12px;padding:8px 13px}.session-selector{grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-top:15px}.session-choice{min-height:60px;padding:10px 12px;background:#fff}.session-choice b{width:34px;height:34px;flex-basis:34px}.session-choice span{font-size:12px}
.measure-workspace{margin:0;padding:22px;border-radius:18px}.measure-session-heading{align-items:flex-start;margin-bottom:16px;padding-bottom:15px;border-bottom:1px solid #e8eef3}.measure-session-icon{width:50px;height:50px;flex-basis:50px}.measure-session-heading h2{font-size:21px;line-height:1.3}.measure-session-heading p{font-size:12px}.measure-instructions-grid{gap:12px;margin-bottom:15px}.instruction-card{padding:14px 16px}.instruction-card h3{font-size:13px;margin-bottom:5px}.instruction-card p{font-size:13px;line-height:1.6}.measure-tool-card{padding:19px;background:#fbfdfe;border-color:#e0e8ef}.tool-card-top h3{font-size:17px}.measure-task-description{max-width:850px;font-size:13px}.measure-task-grid{gap:12px}.measure-action-row{padding-top:14px;border-top:1px solid #e8eef3}.measure-navigation{margin-top:15px;padding-top:14px;border-top:1px solid #e8eef3}.measurement-log-card{margin:0;padding:20px 22px;border-radius:17px}
.measure-feedback{font-size:13px}.measure-field label{font-size:13px}.measure-field input,.measure-field select,.measure-field textarea{min-height:46px}
@media(max-width:900px){.measure-intro{grid-template-columns:1fr}.glame-flow{justify-content:flex-start}.session-selector{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:650px){.measure-page{gap:13px}.measure-header{padding:17px;gap:12px;flex-wrap:wrap}.measure-header-icon{width:48px;height:48px;font-size:24px}.measure-header h1{font-size:24px}.measure-header p{font-size:13px}.measure-hero-tag{margin-left:60px;margin-top:-8px;font-size:11px}.measure-intro{padding:15px}.glame-flow{gap:5px}.glame-flow span{font-size:10px;padding:6px 7px}.measure-session-panel,.measure-workspace,.measurement-log-card{padding:15px}.session-panel-heading,.log-heading{flex-direction:column;align-items:flex-start}.session-count{align-self:flex-start}.session-selector{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.session-choice{min-height:58px;padding:8px}.session-choice b{width:29px;height:29px;flex-basis:29px}.session-choice span{font-size:11px}.measure-session-heading h2{font-size:18px}.measure-instructions-grid,.measure-task-grid{grid-template-columns:1fr}.tool-card-top{align-items:flex-start;flex-direction:column}.measure-navigation{flex-wrap:wrap}.measure-navigation span{order:3;width:100%}.measure-action-row button{flex:1 1 100%}.measure-data-table{font-size:11px}.measure-data-table th,.measure-data-table td{padding:7px}}
@media(max-width:380px){.session-choice{gap:6px}.session-choice span{font-size:10px}.measure-hero-tag{margin-left:0}}

    
    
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

<link rel="stylesheet" href="assets/css/glame-mobile.css?v=1">
<link rel="stylesheet" href="assets/css/glame-student-layout.css?v=4">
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

<button class="index-menu-button" id="indexMenuButton" onclick="toggleIndexSidebar()" aria-label="Open navigation menu" aria-controls="indexSidebar" aria-expanded="false" type="button">☰</button>
<header class="top-header">
    <a href="index.php?page=home" class="brand" aria-label="GLAME home">
        <div class="brand-logo"><img src="./G-logo.png" alt="GLAME Logo"></div>
        <div class="brand-text">
            <div class="brand-name">GLAME</div>
            <div class="brand-subtitle">Games. Lessons. Activity. Measure. Explore.</div>
        </div>
    </a>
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
     SIDEBAR
========================================================= -->

<aside class="index-sidebar" id="indexSidebar" aria-label="Student navigation">
    <div class="sidebar-title">STUDENT LEARNING</div>
    <a class="sidebar-link " href="index.php?page=home"><span class="sidebar-link-icon">🏠</span><span>Home</span></a>
    <a class="sidebar-link " href="games.php"><span class="sidebar-link-icon">🎮</span><span>Games</span></a>
    <a class="sidebar-link " href="lessons.php"><span class="sidebar-link-icon">📚</span><span>Lessons</span></a>
    <a class="sidebar-link " href="activities.php"><span class="sidebar-link-icon">📝</span><span>Activities</span></a>
    <a class="sidebar-link active" href="measure.php"><span class="sidebar-link-icon">📏</span><span>Measure</span></a>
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


<div class="index-content-container">



<div class="measure-page">
    <section class="measure-header">
        <div class="measure-header-icon">📏</div>
        <div class="measure-hero-copy">
            <span class="eyebrow">GLAME · STEP 4 OF 5</span>
            <h1>Measure</h1>
            <p>Measure objects, write down your results, and use the correct units.</p>
        </div>
        <div class="measure-hero-tag">Grade 7 Science</div>
    </section>

    <section class="measure-intro">
        <div class="measure-intro-copy">
            <h2>How to use this page</h2>
            <p>Choose a session. Read the steps and do the task. Use real tools when you can. Values from virtual tools are marked <strong>Simulated</strong>.</p>
        </div>
        <div class="glame-flow" aria-label="G-L-A-M-E learning sequence">
            <span>1&nbsp; Games</span><span>2&nbsp; Lessons</span><span>3&nbsp; Activities</span><span class="flow-current">4&nbsp; Measure</span><span>5&nbsp; Experiment</span>
        </div>
    </section>

    <section class="measure-session-panel">
        <div class="session-panel-heading">
            <div><span class="eyebrow">START HERE</span><h2>Choose a session</h2><p>Choose the session you want to work on.</p></div>
            <div class="session-count" id="measureSessionCount">Session 1 of 8</div>
        </div>
        <div class="session-selector" id="measureSessionSelector" aria-label="Choose measurement session">
            <button type="button" class="session-choice active" data-session="1" <?= empty($measureAccess[1]) ? "disabled aria-label=\"Session 1 locked by teacher\"" : "" ?>><b>01</b><span>Physical quantities<?= empty($measureAccess[1]) ? " · 🔒" : "" ?></span></button>
            <button type="button" class="session-choice" data-session="2" <?= empty($measureAccess[2]) ? "disabled aria-label=\"Session 2 locked by teacher\"" : "" ?>><b>02</b><span>Length<?= empty($measureAccess[2]) ? " · 🔒" : "" ?></span></button>
            <button type="button" class="session-choice" data-session="3" <?= empty($measureAccess[3]) ? "disabled aria-label=\"Session 3 locked by teacher\"" : "" ?>><b>03</b><span>Mass<?= empty($measureAccess[3]) ? " · 🔒" : "" ?></span></button>
            <button type="button" class="session-choice" data-session="4" <?= empty($measureAccess[4]) ? "disabled aria-label=\"Session 4 locked by teacher\"" : "" ?>><b>04</b><span>Volume<?= empty($measureAccess[4]) ? " · 🔒" : "" ?></span></button>
            <button type="button" class="session-choice" data-session="5" <?= empty($measureAccess[5]) ? "disabled aria-label=\"Session 5 locked by teacher\"" : "" ?>><b>05</b><span>Time & temperature<?= empty($measureAccess[5]) ? " · 🔒" : "" ?></span></button>
            <button type="button" class="session-choice" data-session="6" <?= empty($measureAccess[6]) ? "disabled aria-label=\"Session 6 locked by teacher\"" : "" ?>><b>06</b><span>Accuracy & error<?= empty($measureAccess[6]) ? " · 🔒" : "" ?></span></button>
            <button type="button" class="session-choice" data-session="7" <?= empty($measureAccess[7]) ? "disabled aria-label=\"Session 7 locked by teacher\"" : "" ?>><b>07</b><span>Organizing data<?= empty($measureAccess[7]) ? " · 🔒" : "" ?></span></button>
            <button type="button" class="session-choice" data-session="8" <?= empty($measureAccess[8]) ? "disabled aria-label=\"Session 8 locked by teacher\"" : "" ?>><b>08</b><span>Investigation<?= empty($measureAccess[8]) ? " · 🔒" : "" ?></span></button>
        </div>
    </section>

    <section class="measure-workspace" id="measureWorkspace" aria-live="polite">
        <div class="measure-session-heading">
            <div class="measure-session-icon" id="measureSessionIcon">📐</div>
            <div><span class="eyebrow" id="measureWeekLabel">SESSION 1 · MEASURE</span><h2 id="measureSessionTitle">Measure It – Handspan vs. Ruler</h2><p id="measureCompetency">Physical quantities and standard units (SI)</p></div>
        </div>
        <div class="measure-instructions-grid">
            <div class="instruction-card"><h3>📖 Instructions</h3><p id="measureInstructions"></p></div>
            <div class="instruction-card tagalog-card"><h3>🇵🇭 Panuto</h3><p id="measureTagalog"></p></div>
        </div>
        <div class="measure-tool-card">
            <div class="tool-card-top"><div><span class="eyebrow">MEASUREMENT TASK</span><h3 id="measureTaskTitle">Handspan and ruler comparison</h3></div><span class="simulated-label" id="measureModeLabel">Use a real tool when available</span></div>
            <p class="measure-task-description" id="measureTaskDescription"></p>
            <div id="measureTaskArea"></div>
            <div class="measure-feedback" id="measureFeedback" role="status" aria-live="polite"></div>
            <div class="measure-action-row">
                <button type="button" class="challenge-button" id="checkMeasureButton">Check Answer</button>
                <button type="button" class="measure-secondary-button" id="hintMeasureButton">💡 Show Hint</button>
                <button type="button" class="measure-secondary-button" id="saveMeasureButton">Save measurement</button>
            </div>
            <div class="measure-hint" id="measureHint" hidden></div>
        </div>
        <div class="measure-result-panel" id="measureResultPanel" hidden></div>
        <div class="measure-navigation">
            <button type="button" class="measure-secondary-button" id="previousMeasureSession">← Previous</button>
            <span id="measureCompletionText">Finish the task to save your progress.</span>
            <button type="button" class="challenge-button" id="nextMeasureSession">Next →</button>
        </div>
    </section>

    <section class="measurement-log-card">
        <div class="log-heading"><div><span class="eyebrow">YOUR SAVED WORK</span><h2>Saved Measurements</h2><p>Your saved results are used in Session 7 to build a data table.</p></div></div>
        <div class="measure-log-table-wrap">
            <table class="measure-log-table"><thead><tr><th>Session</th><th>Tool or task</th><th>Reading</th><th>Unit</th><th>Source</th><th>Date saved</th></tr></thead><tbody id="measureLogBody"><tr><td colspan="6">No measurements saved yet.</td></tr></tbody></table>
        </div>
        <p class="storage-note">Your saved results stay in this browser on this device. Clearing browser data may remove them.</p>
    </section>
</div>



</div>


</div>


</main>



<!-- =========================================================
     JAVASCRIPT
========================================================= -->

<script>


/* =====================================================
   SIDEBAR (same behaviour as index.php)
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

/* Close sidebar when clicking a link */
document.querySelectorAll(".index-sidebar a").forEach(function (link) {
    link.addEventListener("click", function () {
        closeIndexSidebar();
    });
});

/* Close sidebar with ESC */
document.addEventListener("keydown", function (event) {
    if (event.key === "Escape") {
        closeIndexSidebar();
    }
});

/* Close sidebar when the window gets bigger */
window.addEventListener("resize", function () {
    if (window.innerWidth > 900) {
        closeIndexSidebar();
    }
});



/* =====================================================
   TPIC-ALIGNED MEASURE MODULE · SESSIONS 1–8
   Browser-only progress and measurement log.
===================================================== */
(function () {
    "use strict";

    const STORAGE_KEY = "glame.v1.measurelog";
    const MEASURE_CSRF = <?= json_encode($measureCsrfToken) ?>;
    const PROGRESS_KEY = "glame.v1.measureprogress";
    const sessions = {
        1: {
            icon:"📏", title:"Measure It – Handspan vs. Ruler", competency:"Physical quantities and standard units (SI)",
            instructions:"Measure the desk first with a handspan, then with a ruler or meterstick. Record the handspan count and the length in centimeters. Finally, explain why standard units are important.",
            tagalog:"Sukatin muna ang mesa gamit ang dangkal, pagkatapos ay gamit ang ruler o meterstick. Itala ang bilang ng dangkal at ang haba sa sentimetro. Ipaliwanag kung bakit mahalaga ang mga karaniwang yunit.",
            task:"Compare a non-standard unit with a standard unit",
            description:"Use a real desk if a ruler or meterstick is available. If you use the example values below, treat them only as simulated practice data.",
            hint:"A handspan can differ from person to person. A standard ruler or meterstick gives a shared unit. Always include cm with a length reading.",
            fields:[
                {id:"handspans",label:"Number of handspans",unit:"handspans",type:"number",placeholder:"e.g. 8",help:"Enter the number you actually counted."},
                {id:"deskLength",label:"Desk length",unit:"cm",type:"number",placeholder:"Enter length in cm",help:"Measure from one edge to the other."},
                {id:"reason",label:"Why do scientists use standard units?",type:"text",placeholder:"Write one sentence",help:"Explain how standard units help people compare results."}
            ],
            mode:"Real measurement preferred"
        },
        2: {
            icon:"📐",title:"Virtual Ruler Lab",competency:"Measuring length using standard units",
            instructions:"Estimate the object's length first. Place the zero mark of the ruler at the object's left edge. Read the right edge at eye level, then enter the length and unit. If the object does not start at zero, subtract the starting mark from the ending mark.",
            tagalog:"Tantiyahin muna ang haba ng bagay. Itapat ang zero mark ng ruler sa kaliwang dulo. Basahin ang kanang dulo sa antas ng mata, pagkatapos ay ilagay ang haba at yunit. Kung hindi nagsisimula sa zero ang bagay, ibawas ang panimulang marka sa huling marka.",
            task:"Ruler reading and length measurement",
            description:"Practice ruler reading using the clearly stated simulated scale below. In a real activity, use the actual ruler scale and enter your own reading. The sample scale starts at 2.0 cm and ends at 9.5 cm.",
            hint:"When a ruler reading does not start at zero: length = ending mark − starting mark. For the sample scale, subtract 2.0 cm from 9.5 cm.",
            fields:[
                {id:"estimate",label:"Your estimate",unit:"cm",type:"number",placeholder:"Estimate in cm"},
                {id:"startMark",label:"Starting mark (sample scale)",unit:"cm",type:"number",value:"2.0",readonly:true},
                {id:"endMark",label:"Ending mark (sample scale)",unit:"cm",type:"number",value:"9.5",readonly:true},
                {id:"lengthReading",label:"Calculated length",unit:"cm",type:"number",placeholder:"Enter length in cm"}
            ],
            mode:"Sample ruler scale · Simulated"
        },
        3: {
            icon:"⚖️",title:"Virtual Triple Beam Balance",competency:"Measuring mass using standard units",
            instructions:"Place the object on the balance pan. Check that the pointer starts at zero. Move the three riders until the pointer returns to zero. Add the three beam readings and enter the total mass with its unit. You may also use the digital-scale Tare mode.",
            tagalog:"Ilagay ang bagay sa pan ng timbangan. Tiyaking nasa zero ang pointer. Ilipat ang tatlong rider hanggang bumalik sa zero ang pointer. Pagsamahin ang tatlong basa at ilagay ang kabuuang masa kasama ang yunit. Maaari ring gamitin ang Tare mode ng digital scale.",
            task:"Read and combine the balance readings",
            description:"Simulated triple-beam practice reading: 100 g + 40 g + 3.6 g. Add the three beam values, then enter the total. For an actual object, use a real balance and record its displayed reading instead.",
            hint:"Add all beam readings: hundreds + tens + decimal beam. The unit for this example is grams (g). Check that the balance is zero before measuring.",
            fields:[
                {id:"beamHundreds",label:"First beam",unit:"g",type:"number",value:"100",readonly:true},
                {id:"beamTens",label:"Second beam",unit:"g",type:"number",value:"40",readonly:true},
                {id:"beamDecimals",label:"Third beam",unit:"g",type:"number",value:"3.6",readonly:true},
                {id:"massReading",label:"Total mass",unit:"g",type:"number",placeholder:"Enter total mass in g"}
            ],
            mode:"Triple beam example · Simulated"
        },
        4: {
            icon:"🧪",title:"Virtual Graduated Cylinder Lab",competency:"Measuring volume using standard units",
            instructions:"Read the bottom of the meniscus at eye level. For an irregular solid, record the initial water level, place the object in the cylinder, record the final level, and subtract. For a regular solid, measure length, width, and height and multiply them.",
            tagalog:"Basahin ang pinakailalim ng meniskus sa antas ng mata. Para sa di-regular na solid, itala ang unang lebel ng tubig, ilagay ang bagay sa silindro, itala ang huling lebel, at ibawas. Para sa regular na solid, sukatin ang haba, lapad, at taas at i-multiply ang mga ito.",
            task:"Graduated cylinder, water displacement, and solid volume",
            description:"Complete the three parts. Part A uses a simulated target reading of 45 mL. Part B uses initial 35 mL and final 50 mL. Part C uses a block measuring 3 cm × 2 cm × 2 cm. These are practice values, not real measurements.",
            hint:"Read the bottom of the meniscus. Displacement volume = final level − initial level. Regular solid volume = length × width × height. 1 mL = 1 cm³.",
            fields:[
                {id:"liquidVolume",label:"Part A · Liquid volume",unit:"mL",type:"number",placeholder:"Enter 45"},
                {id:"initialVolume",label:"Part B · Initial water level",unit:"mL",type:"number",value:"35",readonly:true},
                {id:"finalVolume",label:"Part B · Final water level",unit:"mL",type:"number",value:"50",readonly:true},
                {id:"displacement",label:"Part B · Object volume",unit:"mL",type:"number",placeholder:"Enter final − initial"},
                {id:"blockVolume",label:"Part C · Block volume",unit:"cm³",type:"number",placeholder:"Enter l × w × h"}
            ],
            mode:"Graduated cylinder examples · Simulated"
        },
        5: {
            icon:"⏱️",title:"Virtual Stopwatch & Thermometer Lab",competency:"Measuring time and temperature using standard units",
            instructions:"For the stopwatch station, time 10 swings or the stated event and repeat for three trials. Record each time in seconds. For the thermometer station, place the thermometer in the liquid, wait until the reading is stable, read at eye level, and record the temperature in °C.",
            tagalog:"Sa stopwatch station, sukatin ang oras ng 10 indayog o ng nakasaad na pangyayari at ulitin nang tatlong pagsubok. Itala ang bawat oras sa segundo. Sa thermometer station, ilagay ang termometro sa likido, hintaying maging matatag ang basa, tingnan sa antas ng mata, at itala ang temperatura sa °C.",
            task:"Record stopwatch trials and thermometer readings",
            description:"Enter three stopwatch trials and the three thermometer readings from your real tools or the virtual display. Virtual readings must be identified as simulated. Do not use a timer in this Measure activity.",
            hint:"The SI base unit of time is second (s). Degree Celsius (°C) is commonly used for classroom temperature readings; kelvin (K) is the SI base unit for temperature.",
            fields:[
                {id:"timeTrial1",label:"Stopwatch · Trial 1",unit:"s",type:"number",placeholder:"Seconds"},
                {id:"timeTrial2",label:"Stopwatch · Trial 2",unit:"s",type:"number",placeholder:"Seconds"},
                {id:"timeTrial3",label:"Stopwatch · Trial 3",unit:"s",type:"number",placeholder:"Seconds"},
                {id:"tempIce",label:"Thermometer · Ice water",unit:"°C",type:"number",placeholder:"Temperature in °C"},
                {id:"tempRoom",label:"Thermometer · Room water",unit:"°C",type:"number",placeholder:"Temperature in °C"},
                {id:"tempHot",label:"Thermometer · Hot water",unit:"°C",type:"number",placeholder:"Temperature in °C"}
            ],
            mode:"Enter actual or clearly labeled simulated readings"
        },
        6: {
            icon:"🎯",title:"Repeat & Average Lab",competency:"Accuracy, precision, and sources of error in measurement",
            instructions:"Measure the same pencil five times and record each reading in centimeters. Keep the object and tool the same. Calculate the mean and range. In Faulty-tool practice, identify zero error, parallax, wrong tool, or reading error before correcting the data.",
            tagalog:"Sukatin ang parehong lapis nang limang beses at itala ang bawat basa sa sentimetro. Gamitin ang parehong bagay at kasangkapan. Kalkulahin ang mean at range. Sa Faulty-tool practice, tukuyin ang zero error, parallax, maling kasangkapan, o maling basa bago itama ang datos.",
            task:"Five repeated measurements · mean and range",
            description:"Enter five readings of one object. The TPIC uses a virtual pencil with a hidden accepted length of 15.0 cm for simulated practice. Small reading differences do not mean the pencil itself changes length.",
            hint:"Mean = (sum of all readings) ÷ number of trials. Range = highest reading − lowest reading. Accuracy is closeness to the accepted value; precision is closeness of repeated readings to one another.",
            fields:[
                {id:"repeat1",label:"Trial 1",unit:"cm",type:"number",placeholder:"cm"},
                {id:"repeat2",label:"Trial 2",unit:"cm",type:"number",placeholder:"cm"},
                {id:"repeat3",label:"Trial 3",unit:"cm",type:"number",placeholder:"cm"},
                {id:"repeat4",label:"Trial 4",unit:"cm",type:"number",placeholder:"cm"},
                {id:"repeat5",label:"Trial 5",unit:"cm",type:"number",placeholder:"cm"}
            ],
            mode:"Five repeated readings"
        },
        7: {
            icon:"📊",title:"Data Table Builder",competency:"Organizing collected data using tables and graphs",
            instructions:"Choose saved measurements that belong to the same kind of quantity and use consistent units. Give the table a clear title, enter column headings with units, and calculate the average where appropriate. Fix missing titles, missing units, or mixed units before continuing.",
            tagalog:"Pumili ng mga naka-save na sukat na magkapareho ang uri ng pisikal na dami at gumamit ng magkakatugmang yunit. Lagyan ng malinaw na pamagat ang talahanayan, ilagay ang mga heading na may yunit, at kalkulahin ang average kung naaangkop. Ayusin ang nawawalang pamagat, yunit, o magkakahalong yunit bago magpatuloy.",
            task:"Build a titled table from your saved measurement log",
            description:"Your saved measurements are listed below. Select entries with the same unit and physical quantity. The builder checks the title and unit consistency before creating a table preview.",
            hint:"A complete data table needs a title, column headings, values, and units. Do not mix cm and m in one data column unless you convert them first.",
            fields:[],
            mode:"Uses your saved measurement log"
        },
        8: {
            icon:"🔬",title:"Pendulum Lab – Measure for the Investigation",competency:"Carrying out a scientific investigation using accurate measurements and organized data",
            instructions:"Set the pendulum string to 20, 40, 60, 80, and 100 cm. Time 10 swings at each length and repeat for three trials. Keep the mass and release angle fixed. Record every trial with its unit, then calculate the mean time for each length.",
            tagalog:"Itakda ang haba ng tali ng pendulum sa 20, 40, 60, 80, at 100 cm. Orasan ang 10 indayog sa bawat haba at ulitin nang tatlong pagsubok. Panatilihing pareho ang masa at anggulo ng pagbitaw. Itala ang bawat pagsubok kasama ang yunit, pagkatapos ay kalkulahin ang mean na oras sa bawat haba.",
            task:"Pendulum investigation measurement table",
            description:"Investigation question: Does the length of a pendulum affect the time of its swing? Enter three measured or clearly labeled simulated trials for each string length. The mean is calculated from your entries; no trial results are prefilled.",
            hint:"Independent variable: length of string (cm). Dependent variable: time for 10 swings (s). Controlled variables: mass of bob and release angle. Mean time = (Trial 1 + Trial 2 + Trial 3) ÷ 3.",
            fields:[],
            mode:"Enter actual or clearly labeled simulated readings"
        }
    };

    const unlockedMeasureSessions = <?= json_encode(array_values(array_map('intval', array_keys(array_filter($measureAccess)))), JSON_UNESCAPED_SLASHES) ?>;
    let activeSession = unlockedMeasureSessions.length ? unlockedMeasureSessions[0] : 0;
    const $ = id => document.getElementById(id);
    const safeRead = key => { try { return JSON.parse(localStorage.getItem(key) || "[]"); } catch(e) { return []; } };
    const safeWrite = (key,value) => { try { localStorage.setItem(key,JSON.stringify(value)); return true; } catch(e) { return false; } };
    const getLogs = () => safeRead(STORAGE_KEY);
    const getProgress = () => { try { return JSON.parse(localStorage.getItem(PROGRESS_KEY) || "{}"); } catch(e) { return {}; } };
    const setProgress = data => { try { localStorage.setItem(PROGRESS_KEY,JSON.stringify(data)); } catch(e) {} };
    const esc = value => String(value ?? "").replace(/[&<>"']/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
    const num = id => { const el=$(id); return el && el.value.trim()!=="" ? Number(el.value) : NaN; };
    const unitOf = id => ({handspans:"handspans",deskLength:"cm",estimate:"cm",startMark:"cm",endMark:"cm",lengthReading:"cm",beamHundreds:"g",beamTens:"g",beamDecimals:"g",massReading:"g",liquidVolume:"mL",initialVolume:"mL",finalVolume:"mL",displacement:"mL",blockVolume:"cm³",timeTrial1:"s",timeTrial2:"s",timeTrial3:"s",tempIce:"°C",tempRoom:"°C",tempHot:"°C",repeat1:"cm",repeat2:"cm",repeat3:"cm",repeat4:"cm",repeat5:"cm"}[id] || "");
    function renderFields(fields) {
        return '<div class="measure-task-grid">'+fields.map(f=>'<div class="measure-field"><label for="'+esc(f.id)+'">'+esc(f.label)+(f.unit?' ('+esc(f.unit)+')':'')+'</label><input id="'+esc(f.id)+'" type="'+(f.type||'number')+'" '+(f.value!==undefined?'value="'+esc(f.value)+'" ':'')+(f.readonly?'readonly ':'')+' '+(f.type==="number"?'step="any" min="0" ':'')+'placeholder="'+esc(f.placeholder||'Enter your answer')+'"><small>'+esc(f.help|| (f.readonly?'Provided sample value.':'Enter your reading. Use the unit shown.'))+'</small></div>').join('')+'</div>'+( [5,6].includes(activeSession) ? '<div class="measure-field" style="margin-top:12px"><label for="readingSource">Reading source</label><select id="readingSource"><option value="actual">Actual measurement</option><option value="simulated">Simulated practice value</option></select><small>Choose simulated when using a virtual instrument or practice data.</small></div>' : '');
    }
    function renderSession(n) {
        if (!unlockedMeasureSessions.includes(Number(n))) {
            $("measureFeedback").className="measure-feedback show error";
            $("measureFeedback").textContent="This session is locked. Please wait for your teacher to unlock it.";
            return;
        }
        activeSession=n;
        const d=sessions[n], progress=getProgress();
        $("measureSessionCount").textContent="Session "+n+" of 8";
        $("measureWeekLabel").textContent="SESSION "+n+" · MEASURE";
        $("measureSessionIcon").textContent=d.icon;
        $("measureSessionTitle").textContent=d.title;
        $("measureCompetency").textContent=d.competency;
        $("measureInstructions").textContent=d.instructions;
        $("measureTagalog").textContent=d.tagalog;
        $("measureTaskTitle").textContent=d.task;
        $("measureTaskDescription").textContent=d.description;
        $("measureModeLabel").textContent=d.mode;
        $("measureHint").textContent=d.hint;
        $("measureHint").hidden=true;
        $("measureFeedback").className="measure-feedback";
        $("measureFeedback").textContent="";
        $("measureResultPanel").hidden=true;
        $("measureCompletionText").innerHTML=progress[n] ? '<span class="measure-complete-pill">Task recorded</span>' : 'Finish the task to save your progress.';
        document.querySelectorAll(".session-choice").forEach(b=>b.classList.toggle("active",Number(b.dataset.session)===n));
        const availableIndex = unlockedMeasureSessions.indexOf(n);
        $("previousMeasureSession").disabled=availableIndex <= 0;
        $("nextMeasureSession").disabled=availableIndex < 0 || availableIndex >= unlockedMeasureSessions.length-1;
        $("nextMeasureSession").textContent="Next →";
        if(n===7) renderTableBuilder();
        else if(n===8) renderPendulumTable();
        else $("measureTaskArea").innerHTML=renderFields(d.fields);
    }
    function renderTableBuilder() {
        const logs=getLogs();
        const options=logs.map((x,i)=>({x,i})).filter(({x})=>[2,3,4,5,6].includes(Number(x.session))).map(({x,i})=>'<label class="log-select-row"><input type="checkbox" class="session7-log" value="'+i+'"> <span>Session '+esc(x.session)+' · '+esc(x.tool)+' · '+esc(x.reading)+' '+esc(x.unit)+'</span></label>').join("");
        $("measureTaskArea").innerHTML='<div class="measure-field"><label for="tableTitle">Data table title</label><input id="tableTitle" placeholder="e.g. Repeated Length Measurements"></div><div class="measure-task-grid" style="margin-top:12px"><div class="measure-field"><label for="tableColumn1">First column heading</label><input id="tableColumn1" placeholder="e.g. Trial"></div><div class="measure-field"><label for="tableColumn2">Measurement heading with unit</label><input id="tableColumn2" placeholder="e.g. Length (cm)"></div></div><p class="measure-inline-note">Select saved entries below. Choose one consistent measurement type and unit.</p><div class="saved-log-select">'+(options||'<p>No saved measurements yet. Complete another session and save a reading first.</p>')+'</div>';
    }
    function renderPendulumTable() {
        const lengths=[20,40,60,80,100];
        $("measureTaskArea").innerHTML='<p class="measure-inline-note"><strong>Controlled variables:</strong> fixed bob mass and fixed release angle. Enter three trial times in seconds for each string length.</p><div class="measure-field" style="margin:12px 0"><label for="readingSource">Reading source</label><select id="readingSource"><option value="actual">Actual measurement</option><option value="simulated">Simulated practice value</option></select><small>Choose simulated when using a virtual pendulum or practice data.</small></div><div class="measure-log-table-wrap"><table class="measure-data-table"><thead><tr><th>String length (cm)</th><th>Trial 1 (s)</th><th>Trial 2 (s)</th><th>Trial 3 (s)</th></tr></thead><tbody>'+lengths.map((l,i)=>'<tr><th>'+l+'</th>'+[1,2,3].map(t=>'<td><input type="number" min="0" step="any" id="pend_'+i+'_'+t+'" aria-label="'+l+' cm trial '+t+'" placeholder="seconds"></td>').join('')+'</tr>').join('')+'</tbody></table></div>';
    }
    function feedback(kind,msg) {
        $("measureFeedback").className="measure-feedback show "+kind;
        $("measureFeedback").textContent=msg;
        if (window.GlameAndroid && window.GlameAndroid.playSound) {
            window.GlameAndroid.playSound(kind === "success" ? "correct" : (kind === "error" ? "wrong" : "click"));
        }
    }
    function saveLog(tool,reading,unit,simulated) {
        const logs=getLogs();
        logs.push({session:activeSession,tool,reading,unit,simulated:!!simulated,savedAt:new Date().toISOString()});
        const ok=safeWrite(STORAGE_KEY,logs);
        renderLog();
        // Persist each numeric trial to the learner's account, not only this browser.
        const numericValues = String(reading).match(/-?\d+(?:\.\d+)?/g) || [];
        const payload = numericValues.map((value,index)=>({
            session:activeSession, tool:String(tool).slice(0,120), object:String(tool).slice(0,180),
            reading:Number(value), unit:String(unit).slice(0,20), trial:index+1, simulated:!!simulated
        })).filter(x=>Number.isFinite(x.reading));
        if (payload.length) {
            const fd=new FormData();
            fd.append("action","save_readings");
            fd.append("csrf_token",MEASURE_CSRF);
            fd.append("readings",JSON.stringify(payload));
            fetch("measure_api.php",{method:"POST",body:fd,credentials:"same-origin"})
                .then(r=>r.json()).then(data=>{
                    if(!data.success) console.warn("GLAME measurement sync:",data.message||"not saved");
                }).catch(err=>console.warn("GLAME measurement sync failed:",err));
        }
        if(!ok) feedback("error","Your browser could not save this entry. Check its storage settings and try again.");
        return ok;
    }
    function markComplete() {
        const p=getProgress(); p[activeSession]=true; setProgress(p);
        $("measureCompletionText").innerHTML='<span class="measure-complete-pill">Task recorded</span>';
        const fd=new FormData();
        fd.append("action","complete_measure");
        fd.append("csrf_token",MEASURE_CSRF);
        fd.append("session",String(activeSession));
        fetch("measure_api.php",{method:"POST",body:fd,credentials:"same-origin"})
            .then(r=>r.json()).then(data=>{
                if(!data.success) console.warn("GLAME measure completion:",data.message||"not saved");
            }).catch(err=>console.warn("GLAME measure completion sync failed:",err));
    }
    function showResult(title,html) {
        $("measureResultPanel").hidden=false;
        $("measureResultPanel").innerHTML="<h4>"+esc(title)+"</h4>"+html;
    }
    function validateAndSave() {
        const n=activeSession;
        if(n===7) return buildDataTable();
        if(n===8) return calculatePendulum();
        const ids=sessions[n].fields.map(f=>f.id);
        const values={};
        for(const id of ids) {
            const el=$(id);
            if(!el) continue;
            if(el.value.trim()==="" && !el.readOnly) { feedback("error","Fill in all required boxes first."); el.focus(); return; }
            if(el.type==="number" && el.value.trim()!=="" && !Number.isFinite(Number(el.value))) { feedback("error","Enter a valid number."); el.focus(); return; }
            values[id]=el.value.trim();
        }
        let message="", result="", tool="", reading="", unit="", simulated=false;
        if(n===1) {
            if(!Number.isFinite(Number(values.handspans)) || Number(values.handspans)<=0 || Number(values.deskLength)<=0 || !values.reason) { feedback("error","Enter the handspan count, desk length, and one sentence."); return; }
            tool="Handspan and ruler"; reading=values.deskLength; unit="cm"; simulated=false;
            message="Your answers are saved. Different people may get different handspan counts. A ruler gives a standard measurement that people can compare.";
            result="<p>Handspans: <strong>"+esc(values.handspans)+"</strong></p><p>Desk length: <strong>"+esc(values.deskLength)+" cm</strong></p><p>Explanation: "+esc(values.reason)+"</p>";
        } else if(n===2) {
            const expected=9.5-2.0, answer=Number(values.lengthReading);
            if(!Number.isFinite(answer)||answer<=0) { feedback("error","Enter the length in cm."); return; }
            if(Math.abs(answer-expected)>0.1) { feedback("info","Try again. Subtract 2.0 cm from 9.5 cm."); return; }
            tool="Virtual ruler scale";reading=answer;unit="cm";simulated=true;
            message="Correct! The length is 9.5 cm − 2.0 cm = 7.5 cm.";
            result="<p>Accepted reading: <strong>7.5 cm</strong> (within ±0.1 cm).</p>";
        } else if(n===3) {
            const answer=Number(values.massReading);
            if(!Number.isFinite(answer)||answer<=0) { feedback("error","Enter the total mass in g."); return; }
            if(Math.abs(answer-143.6)>0.1) { feedback("info","Try again. Add 100 g + 40 g + 3.6 g."); return; }
            tool="Virtual triple beam balance";reading=answer;unit="g";simulated=true;
            message="Correct! The total mass is 143.6 g.";
            result="<p>Accepted mass: <strong>143.6 g</strong> (within ±0.1 g).</p>";
        } else if(n===4) {
            const liquid=Number(values.liquidVolume), disp=Number(values.displacement), block=Number(values.blockVolume);
            if(!Number.isFinite(liquid)||!Number.isFinite(disp)||!Number.isFinite(block)) { feedback("error","Complete all three volume answers."); return; }
            if(Math.abs(liquid-45)>1||Math.abs(disp-15)>1||Math.abs(block-12)>0.1) { feedback("info","Check your answers: Part A is 45 mL. Part B is 50 − 35 mL. Part C is 3 × 2 × 2 cm³."); return; }
            tool="Graduated cylinder and volume";reading=liquid;unit="mL";simulated=true;
            message="Correct! The displaced water is 15 mL. The block volume is 12 cm³. 1 mL = 1 cm³.";
            result="<p>Liquid: <strong>45 mL</strong> · Displacement: <strong>15 mL</strong> · Block: <strong>12 cm³</strong>.</p>";
        } else if(n===5) {
            const times=[values.timeTrial1,values.timeTrial2,values.timeTrial3].map(Number);
            const temps=[values.tempIce,values.tempRoom,values.tempHot].map(Number);
            if(times.some(x=>!Number.isFinite(x)||x<=0)||temps.some(x=>!Number.isFinite(x))) { feedback("error","Enter the three time readings and three temperature readings. Use the units shown."); return; }
            tool="Stopwatch and thermometer";reading=times.join(", ");unit="s";simulated=$("readingSource")?.value==="simulated";
            const mean=times.reduce((a,b)=>a+b,0)/3;
            message="Your time and temperature readings are saved. Use the same units when you compare them.";
            result="<p>Mean time for the three trials: <strong>"+mean.toFixed(2)+" s</strong></p><p>Temperatures: "+temps.map(x=>x+" °C").join(", ")+"</p>";
        } else if(n===6) {
            const vals=[1,2,3,4,5].map(i=>Number(values["repeat"+i]));
            if(vals.some(x=>!Number.isFinite(x)||x<=0)) { feedback("error","Enter all five readings in cm."); return; }
            const mean=vals.reduce((a,b)=>a+b,0)/vals.length, range=Math.max(...vals)-Math.min(...vals);
            tool="Repeated ruler measurements";reading=vals.join(", ");unit="cm";simulated=$("readingSource")?.value==="simulated";
            message="Your five readings are saved. Use the mean to compare with the accepted value. Use the range to see how close the readings are to each other.";
            result="<p>Mean: <strong>"+mean.toFixed(2)+" cm</strong></p><p>Range: <strong>"+range.toFixed(2)+" cm</strong></p>";
        }
        saveLog(tool,reading,unit,simulated);
        if(n===4) {
            saveLog("Water displacement",values.displacement,"mL",true);
            saveLog("Regular solid volume",values.blockVolume,"cm³",true);
        }
        if(n===5) {
            saveLog("Thermometer · ice water",values.tempIce,"°C",simulated);
            saveLog("Thermometer · room water",values.tempRoom,"°C",simulated);
            saveLog("Thermometer · hot water",values.tempHot,"°C",simulated);
        }
        markComplete();
        feedback("success",message);
        showResult("Measurement result",result);
    }
    function buildDataTable() {
        const title=$("tableTitle").value.trim(), h1=$("tableColumn1").value.trim(), h2=$("tableColumn2").value.trim();
        const selected=[...document.querySelectorAll(".session7-log:checked")].map(x=>getLogs()[Number(x.value)]).filter(Boolean);
        if(!title||!h1||!h2||selected.length===0) { feedback("error","Add a table title and both column headings. Then choose at least one saved measurement."); return; }
        const units=[...new Set(selected.map(x=>x.unit))];
        if(units.length!==1) { feedback("error","The selected readings use different units. Choose readings with the same unit or convert them first."); return; }
        if(!h2.includes(units[0])) { feedback("error","Add the selected unit ("+units[0]+") in the measurement column heading."); return; }

        const expanded=[];
        selected.forEach(log=>{
            const values=String(log.reading).match(/-?\d+(?:\.\d+)?/g)||[];
            values.forEach((value,index)=>{
                const numeric=Number(value);
                if(!Number.isFinite(numeric)) return;
                expanded.push({
                    label:"Session "+Number(log.session)+" · "+String(log.tool||"Measurement")+(values.length>1?" · Trial "+(index+1):""),
                    reading:numeric,unit:String(log.unit),session:Number(log.session),
                    tool:String(log.tool||"Measurement"),simulated:!!log.simulated
                });
            });
        });
        if(!expanded.length){ feedback("error","The selected records do not contain numeric measurements."); return; }
        const numbers=expanded.map(row=>row.reading);
        const avg=numbers.reduce((a,b)=>a+b,0)/numbers.length;
        const rows=expanded.map((row,index)=>"<tr><td>"+esc(row.label)+"</td><td>"+row.reading+" "+esc(row.unit)+"</td></tr>").join("");
        const preview='<p><strong>'+esc(title)+'</strong></p><table class="measure-data-table"><thead><tr><th>'+esc(h1)+'</th><th>'+esc(h2)+'</th></tr></thead><tbody>'+rows+'</tbody></table><p>Average of numeric readings: <strong>'+avg.toFixed(2)+" "+esc(units[0])+'</strong></p>';
        showResult("Data table preview",preview);
        feedback("info","Saving your data table to your GLAME account…");

        const form=new FormData();
        form.append("action","save_data_table");
        form.append("csrf_token",MEASURE_CSRF);
        form.append("data_table",JSON.stringify({
            title:title,column1:h1,column2:h2,unit:units[0],rows:expanded
        }));
        fetch("measure_api.php",{method:"POST",body:form,credentials:"same-origin"})
            .then(response=>response.json())
            .then(data=>{
                if(!data || !data.success) throw new Error(data && data.message ? data.message : "The data table could not be saved.");
                showResult("Saved data table",preview+'<p><strong>Saved to your GLAME account.</strong> Table ID: '+Number(data.table_id)+'</p>');
                feedback("success","Your data table and average have been saved. Your teacher can review this work.");
                markComplete();
            })
            .catch(error=>{
                feedback("error",error.message||"Your data table could not be saved. Please try again.");
            });
    }
    function calculatePendulum() {
        const rows=[];
        for(let i=0;i<5;i++) {
            const vals=[1,2,3].map(t=>Number($("pend_"+i+"_"+t).value));
            if(vals.some(x=>!Number.isFinite(x)||x<=0)) { feedback("error","Enter three time readings for each of the five string lengths."); return; }
            rows.push({length:[20,40,60,80,100][i],trials:vals,mean:vals.reduce((a,b)=>a+b,0)/3});
        }
        const body=rows.map(r=>"<tr><td>"+r.length+" cm</td><td>"+r.trials.map(x=>x.toFixed(2)).join(", ")+" s</td><td>"+r.mean.toFixed(2)+" s</td></tr>").join("");
        showResult("Pendulum results · mean time",'<table class="measure-data-table"><thead><tr><th>String length</th><th>Three trials</th><th>Mean time</th></tr></thead><tbody>'+body+'</tbody></table><p>Use this table to investigate how changing string length relates to the time for 10 swings.</p>');
        const isSimulated=$("readingSource")?.value==="simulated";
        rows.forEach(r=>saveLog("Pendulum · "+r.length+" cm",r.trials.join(", "), "s", isSimulated));
        markComplete();
        feedback("success","All 15 readings are saved. The mean time for each string length is ready. Keep the bob mass and release angle the same.");
    }
    function renderLog() {
        const logs=getLogs();
        $("measureLogBody").innerHTML=logs.length?logs.slice().reverse().map(x=>"<tr><td>Session "+esc(x.session)+"</td><td>"+esc(x.tool)+"</td><td>"+esc(x.reading)+"</td><td>"+esc(x.unit)+"</td><td>"+(x.simulated?"Simulated":"Learner entry")+"</td><td>"+esc(new Date(x.savedAt).toLocaleString())+"</td></tr>").join(""):'<tr><td colspan="6">No measurements saved yet.</td></tr>';
    }


    document.querySelectorAll(".session-choice").forEach(b=>b.addEventListener("click",()=>renderSession(Number(b.dataset.session))));
    $("checkMeasureButton").addEventListener("click",validateAndSave);
    $("saveMeasureButton").addEventListener("click",()=>{
        if(activeSession===7||activeSession===8){validateAndSave();return;}
        const n=activeSession, ids=sessions[n].fields.map(f=>f.id), entries=ids.filter(id=>$(id)&&$(id).value.trim()!=="");
        if(!entries.length){feedback("error","Enter a reading before you save.");return;}
        const simulated=[2,3,4].includes(n) || $("readingSource")?.value==="simulated";
        entries.forEach(id=>saveLog(sessions[n].task+" · "+id,$(id).value.trim(),unitOf(id)||"record",simulated));
        feedback("success","Your entries are saved below. Select Check Answer to check the task and see the result.");
    });
    $("hintMeasureButton").addEventListener("click",()=>{$("measureHint").hidden=!$("measureHint").hidden;});
    $("previousMeasureSession").addEventListener("click",()=>{const i=unlockedMeasureSessions.indexOf(activeSession);if(i>0)renderSession(unlockedMeasureSessions[i-1]);});
    $("nextMeasureSession").addEventListener("click",()=>{const i=unlockedMeasureSessions.indexOf(activeSession);if(i>=0 && i<unlockedMeasureSessions.length-1)renderSession(unlockedMeasureSessions[i+1]);});
    fetch("measure_api.php?action=load", {credentials:"same-origin"})
        .then(r=>r.json()).then(data=>{
            if(data && data.success && Array.isArray(data.logs)){
                const legacyLogs=getLogs();
                const serverLogs=data.logs.map(x=>({
                    session:Number(x.session_id),tool:x.tool_name,reading:String(x.reading_value),
                    unit:x.unit,simulated:Number(x.is_simulated)===1,savedAt:x.measured_at,serverId:Number(x.id)
                }));
                const mergedLogs=serverLogs.slice();
                const pendingReadings=[];
                legacyLogs.forEach(log=>{
                    const numbers=String(log.reading).match(/-?\d+(?:\.\d+)?/g)||[];
                    const missingValues=[];
                    numbers.forEach((value,index)=>{
                        const numeric=Number(value);
                        const alreadySaved=data.logs.some(saved=>
                            Number(saved.session_id)===Number(log.session) &&
                            String(saved.tool_name)===String(log.tool) &&
                            Math.abs(Number(saved.reading_value)-numeric)<0.0001 &&
                            String(saved.unit)===String(log.unit) &&
                            Number(saved.is_simulated)===(log.simulated?1:0)
                        );
                        if(!alreadySaved){
                            missingValues.push(value);
                            pendingReadings.push({
                                session:Number(log.session),tool:String(log.tool||"Measurement"),
                                object:String(log.tool||"Measurement"),reading:numeric,unit:String(log.unit||"cm"),
                                trial:index+1,simulated:!!log.simulated
                            });
                        }
                    });
                    const duplicate=mergedLogs.some(saved=>
                        Number(saved.session)===Number(log.session) &&
                        String(saved.tool)===String(log.tool) &&
                        String(saved.reading)===String(log.reading) &&
                        String(saved.unit)===String(log.unit) &&
                        !!saved.simulated===!!log.simulated
                    );
                    if(!duplicate && (numbers.length===0 || missingValues.length>0)){
                        mergedLogs.push(numbers.length ? {...log,reading:missingValues.join(", ")} : log);
                    }
                });
                safeWrite(STORAGE_KEY,mergedLogs);

                if(pendingReadings.length){
                    const legacyForm=new FormData();
                    legacyForm.append("action","save_readings");
                    legacyForm.append("csrf_token",MEASURE_CSRF);
                    legacyForm.append("readings",JSON.stringify(pendingReadings));
                    fetch("measure_api.php",{method:"POST",body:legacyForm,credentials:"same-origin"})
                        .catch(error=>console.warn("Legacy measurement sync:",error));
                }

                const completed=getProgress()||{};
                (Array.isArray(data.completed_sessions)?data.completed_sessions:[]).forEach(n=>completed[Number(n)]=true);
                setProgress(completed);
                Object.keys(completed).forEach(sessionNumber=>{
                    if(completed[sessionNumber] && !(data.completed_sessions||[]).map(Number).includes(Number(sessionNumber))){
                        const completionForm=new FormData();
                        completionForm.append("action","complete_measure");
                        completionForm.append("csrf_token",MEASURE_CSRF);
                        completionForm.append("session",String(sessionNumber));
                        fetch("measure_api.php",{method:"POST",body:completionForm,credentials:"same-origin"}).catch(()=>{});
                    }
                });
                renderLog();
                if(activeSession>0) renderSession(activeSession);
            }
        }).catch(err=>console.warn("GLAME saved measurements could not be loaded:",err));
    if (activeSession > 0) renderSession(activeSession);
    else {
        $("measureSessionCount").textContent="No sessions unlocked";
        $("measureWorkspace").innerHTML='<div class="instruction-card"><h3>🔒 Waiting for your teacher</h3><p>Your teacher has not unlocked a Measure session yet. Please check again later.</p></div>';
    }
    renderLog();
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