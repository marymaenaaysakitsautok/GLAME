<?php

// Resolve the MeasureMate app root from this student page's location.
$measuremateRoot = __DIR__;

require_once __DIR__ . '/check_login.php';


// Safe output helper. Some check_login.php versions do not define h().
if (!function_exists('h')) {
    function h($value)
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}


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
    require_once __DIR__ . '/glame_session_access.php';
}

$userProfilePic = "";
if (isset($conn) && $conn instanceof mysqli && $userId) {
    $profileStmt = $conn->prepare("SELECT profile_pic FROM users WHERE id = ? LIMIT 1");
    if ($profileStmt) {
        $profileStmt->bind_param("i", $userId);
        if ($profileStmt->execute()) {
            $profileStmt->bind_result($profilePicValue);
            if ($profileStmt->fetch()) {
                $candidatePic = trim((string)($profilePicValue ?? ""));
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

$nameParts = preg_split('/\s+/', trim((string)$userName));
$firstName = ($nameParts[0] ?? "") !== "" ? $nameParts[0] : "Student";


/*
|--------------------------------------------------------------------------
| STUDENT-ONLY DASHBOARD
|--------------------------------------------------------------------------
| Only users with the "student" role can access this page.
| Teachers are redirected to their own dashboard.
|--------------------------------------------------------------------------
*/

if ($userRole !== "student") {

    if ($userRole === "teacher") {
        header("Location: " . (basename(__DIR__) === "student" ? "../dashboard.php" : "dashboard.php"));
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

require_once __DIR__ . '/glame_session_access.php';
$dashboardTeacherId = glameGetAssignedTeacherId($conn, (int)$userId);
$glameSessionAccess = glameGetSessionAccess($conn, $dashboardTeacherId);

$page = $_GET["page"] ?? "home";
if (!is_string($page)) { $page = "home"; }

$allowedPages = [
    "home", "lessons", "measure", "investigate",
    "games", "activities", "progress", "settings"
];

if (!in_array($page, $allowedPages, true)) {
    $page = "home";
}
// The Activities landing page is part of the session flow and follows the same teacher lock.
if ($page === "activities") {
    $activityLandingSession = max(1, min(8, (int)($_GET["week"] ?? $_GET["session"] ?? 1)));
    glameRequireSessionAccess($conn, (int)$userId, $activityLandingSession, "Activities");
}

/* Standalone student pages */
$standalonePages = [
    "lessons"     => "lessons.php",
    "measure"     => "measure.php",
    "investigate" => "investigate.php",
    "games"       => "games.php",
    // My Progress is a full standalone page with its own data and layout.
    // Route the dashboard page parameter to that page instead of the old placeholder.
    "progress"    => "progress.php",
];

if (isset($standalonePages[$page])) {
    $target = $standalonePages[$page];
    $requestedWeek = (int)($_GET["week"] ?? 0);
    if ($requestedWeek >= 1 && $requestedWeek <= 8) $target .= "?week=" . $requestedWeek;
    header("Location: " . $target);
    exit();
}

$pageTitles = [
    "home"       => "Home",
    "lessons"    => "Lessons",
    "measure"    => "Measure",
    "investigate" => "Explore",
    "games"      => "Games",
    "activities" => "Activities",
    "progress"   => "My Progress",
    "settings"   => "Settings"
];

$currentTitle = $pageTitles[$page] ?? "Home";


/*
|--------------------------------------------------------------------------
| LEARNING PROGRESS (DATABASE-DRIVEN)
|--------------------------------------------------------------------------
| The original page showed hard-coded zeros. This version reads real
| numbers, but index.php alone cannot know your table names, so each
| source is configured here.
|
| Fill in a source with the real table that stores ONE ROW PER COMPLETED
| ITEM for a student, e.g.:
|
|   'lessons' => [
|       'table'        => 'lesson_progress',   // rows completed by students
|       'user_column'  => 'user_id',           // column holding the student id
|       'total_table'  => 'lessons',           // optional: table of ALL lessons
|   ],
|
| While a source is left as null, the page shows an honest "not connected"
| state. It never shows made-up numbers.
|--------------------------------------------------------------------------
*/

$GLAME_PROGRESS_SOURCES = [
    'lessons'      => null,
    'games'        => null,
    'activities'   => null,
    'achievements' => null,
];

function glame_ident_ok($value)
{
    return is_string($value) && preg_match('/^[A-Za-z0-9_]{1,64}$/', $value) === 1;
}

function glame_table_has_column($conn, $table, $column)
{
    if (!glame_ident_ok($table) || !glame_ident_ok($column)) { return false; }
    $sql = "SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    if (!$stmt) { return false; }
    $stmt->bind_param("ss", $table, $column);
    $ok = false;
    if ($stmt->execute()) {
        $stmt->store_result();
        $ok = $stmt->num_rows > 0;
    }
    $stmt->close();
    return $ok;
}

function glame_table_exists($conn, $table)
{
    if (!glame_ident_ok($table)) { return false; }
    $sql = "SELECT 1 FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    if (!$stmt) { return false; }
    $stmt->bind_param("s", $table);
    $ok = false;
    if ($stmt->execute()) {
        $stmt->store_result();
        $ok = $stmt->num_rows > 0;
    }
    $stmt->close();
    return $ok;
}

/** Count rows completed by this student, or null if the source is not configured/valid. */
function glame_count_done($conn, $cfg, $userId)
{
    if (!is_array($cfg) || !$userId) { return null; }
    $table = $cfg['table'] ?? null;
    $col   = $cfg['user_column'] ?? 'user_id';
    if (!glame_table_has_column($conn, $table, $col)) { return null; }

    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM `$table` WHERE `$col` = ?");
    if (!$stmt) { return null; }
    $stmt->bind_param("i", $userId);
    $count = null;
    if ($stmt->execute()) {
        $stmt->bind_result($countValue);
        if ($stmt->fetch()) { $count = (int)$countValue; }
    }
    $stmt->close();
    return $count;
}

/** Count all items available (e.g. all lessons), or null. */
function glame_count_total($conn, $cfg)
{
    if (!is_array($cfg)) { return null; }
    $table = $cfg['total_table'] ?? null;
    if (!glame_table_exists($conn, $table)) { return null; }
    $res = $conn->query("SELECT COUNT(*) AS c FROM `$table`");
    if ($res && ($row = $res->fetch_assoc())) { return (int)$row['c']; }
    return null;
}

$progress = [
    'lessons'      => ['done' => null, 'total' => null],
    'games'        => ['done' => null, 'total' => null],
    'activities'   => ['done' => null, 'total' => null],
    'achievements' => ['done' => null, 'total' => null],
];
$progressConnected = false;

if (in_array($page, ["home", "progress"], true) && isset($conn) && $conn instanceof mysqli) {
    foreach ($GLAME_PROGRESS_SOURCES as $key => $cfg) {
        $progress[$key]['done']  = glame_count_done($conn, $cfg, $userId);
        $progress[$key]['total'] = glame_count_total($conn, $cfg);
        if ($progress[$key]['done'] !== null) { $progressConnected = true; }
    }
}

// Overall completion only where both a real "done" and a real "total" exist.
$overallDone = 0; $overallTotal = 0;
foreach (['lessons', 'games', 'activities'] as $k) {
    if ($progress[$k]['done'] !== null && $progress[$k]['total']) {
        $overallDone  += min($progress[$k]['done'], $progress[$k]['total']);
        $overallTotal += $progress[$k]['total'];
    }
}
$overallPercent = $overallTotal > 0 ? (int)round(($overallDone / $overallTotal) * 100) : null;

function glame_stat($value)
{
    return $value === null ? "—" : (string)(int)$value;
}


/*
|--------------------------------------------------------------------------
| NAVIGATION DEFINITION
|--------------------------------------------------------------------------
*/

$navLearn = [
    ["Home",       "🏠", "index.php?page=home",     "home"],
    ["Games",      "🎮", "games.php",               "games"],
    ["Lessons",    "📚", "lessons.php",             "lessons"],
    ["Activities", "📝", "index.php?page=activities", "activities"],
    ["Measure",    "📏", "measure.php",             "measure"],
    ["Explore",    "🔎", "investigate.php",         "investigate"],
];

$navAccount = [
    ["My Progress", "📊", "progress.php", "progress"],
    ["Settings",    "⚙️", "index.php?page=settings", "settings"],
];

function glame_nav_link($item, $page)
{
    [$label, $icon, $href, $key] = $item;
    $active = ($key !== null && $page === $key);
    echo '<a href="' . htmlspecialchars($href, ENT_QUOTES, "UTF-8") . '" class="nav-link'
        . ($active ? ' active' : '') . '" title="' . htmlspecialchars($label, ENT_QUOTES, "UTF-8") . '"'
        . ($active ? ' aria-current="page"' : '') . '>'
        . '<span class="nav-icon" aria-hidden="true">' . $icon . '</span>'
        . '<span>' . htmlspecialchars($label, ENT_QUOTES, "UTF-8") . '</span></a>';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($currentTitle, ENT_QUOTES, "UTF-8"); ?> - GLAME</title>

<style>
/* =====================================================================
   GLAME STUDENT DASHBOARD — single, self-contained design system
   (replaces the previous stacked/overriding style layers)
===================================================================== */

:root {
    --navy-900: #14233a;
    --navy-800: #1c304b;
    --navy-700: #294866;
    --teal-600: #1b7f7a;
    --teal-500: #218d87;
    --teal-400: #55bcae;
    --teal-100: #e4f4f1;
    --purple-500: #6f4bc4;
    --purple-100: #eee8fa;
    --gold-500: #e8a920;
    --gold-100: #fdf3d9;
    --blue-500: #2a7fc0;
    --blue-100: #e3f0fa;
    --red-600: #b64d4d;
    --red-100: #fdeeee;

    --bg: #f3f6fa;
    --surface: #ffffff;
    --surface-alt: #f7f9fb;
    --border: #dce5ee;
    --text: #17283f;
    --text-muted: #5c6b7e;

    --radius-sm: 10px;
    --radius: 16px;
    --radius-lg: 22px;
    --shadow-sm: 0 2px 8px rgba(23, 40, 63, .06);
    --shadow: 0 8px 24px rgba(23, 40, 63, .07);
    --shadow-lg: 0 14px 34px rgba(23, 40, 63, .12);

    --header-h: 68px;
    --sidebar-w: 268px;
    --focus: 0 0 0 3px rgba(33, 141, 135, .35);
}

*, *::before, *::after { box-sizing: border-box; }

html { scroll-behavior: smooth; -webkit-text-size-adjust: 100%; }

body {
    margin: 0;
    min-height: 100vh;
    background: var(--bg);
    color: var(--text);
    font-family: Inter, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    font-size: 16px;
    line-height: 1.55;
    -webkit-font-smoothing: antialiased;
    overflow-x: hidden;
}

body.nav-locked { overflow: hidden; }

img { max-width: 100%; height: auto; display: block; }
a { color: inherit; text-decoration: none; }
h1, h2, h3, p { margin: 0; }

a:focus-visible, button:focus-visible, input:focus-visible {
    outline: none;
    box-shadow: var(--focus);
}

.sr-only {
    position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px;
    overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0;
}

.skip-link {
    position: absolute; left: 12px; top: -60px; z-index: 2000;
    background: var(--navy-800); color: #fff; padding: 10px 16px;
    border-radius: var(--radius-sm); font-weight: 700; transition: top .15s;
}
.skip-link:focus { top: 10px; }

/* ---------------------------------------------------------------
   HEADER
--------------------------------------------------------------- */
.top-header {
    position: fixed; inset: 0 0 auto 0;
    height: var(--header-h);
    display: flex; align-items: center; justify-content: space-between;
    gap: 12px;
    padding: 0 20px;
    background: rgba(255,255,255,.96);
    border-bottom: 1px solid var(--border);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    z-index: 1200;
}

.header-left { display: flex; align-items: center; gap: 12px; min-width: 0; }

.menu-button {
    display: none;
    flex: 0 0 auto;
    width: 44px; height: 44px;
    align-items: center; justify-content: center;
    border: 1px solid rgba(23, 43, 67, .15);
    border-radius: 12px;
    background: linear-gradient(135deg, #d5eaf5 0%, #63c5b5 100%);
    color: #172b43;
    font-size: 22px; line-height: 1; font-weight: 800;
    cursor: pointer;
    transition: transform .15s, box-shadow .15s;
}
.menu-button:hover { transform: translateY(-1px); box-shadow: var(--shadow-sm); }

.brand { display: flex; align-items: center; gap: 11px; min-width: 0; }

.brand-logo {
    flex: 0 0 auto;
    width: 42px; height: 42px; padding: 5px;
    border-radius: 13px;
    background: #eef5f8; border: 1px solid #d7e3ea;
}
.brand-logo img { width: 100%; height: 100%; object-fit: contain; }

.brand-text { min-width: 0; }
.brand-name {
    font-size: 20px; font-weight: 800; letter-spacing: 1.5px; line-height: 1.1;
    color: var(--navy-800);
}
.brand-subtitle {
    font-size: 10.5px; font-weight: 600; letter-spacing: .6px;
    color: var(--text-muted);
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}

.header-actions { display: flex; align-items: center; gap: 10px; flex: 0 0 auto; }

.header-date {
    font-size: 13px; font-weight: 600; color: var(--text-muted);
    padding: 8px 14px; border-radius: 999px;
    background: var(--surface-alt); border: 1px solid var(--border);
    white-space: nowrap;
}

.header-button {
    width: 42px; height: 42px;
    display: inline-flex; align-items: center; justify-content: center;
    border: 1px solid var(--border);
    border-radius: 12px;
    background: var(--surface-alt);
    font-size: 18px; color: var(--navy-800);
    cursor: pointer;
    transition: background .15s, transform .15s, border-color .15s;
}
.header-button:hover { background: var(--teal-100); border-color: #c7e6e0; transform: translateY(-1px); }

.avatar {
    display: inline-flex; align-items: center; justify-content: center;
    overflow: hidden; border-radius: 50%;
    background: linear-gradient(135deg, var(--teal-500), #6bc7b6);
    color: #fff; font-weight: 800;
}
.avatar img { width: 100%; height: 100%; object-fit: cover; }
.header-avatar { width: 42px; height: 42px; font-size: 16px; border: 2px solid #d9e8eb; }

/* ---------------------------------------------------------------
   SIDEBAR — simple index-sidebar layout
--------------------------------------------------------------- */
.index-sidebar {
    position: fixed;
    top: var(--header-h); left: 0; bottom: 0;
    width: var(--sidebar-w);
    display: flex; flex-direction: column;
    padding: 20px 14px 16px;
    background: var(--surface);
    border-right: 1px solid var(--border);
    overflow-y: auto; overscroll-behavior: contain;
    z-index: 1100;
}
.sidebar-title {
    margin: 14px 12px 8px;
    font-size: 10.5px; font-weight: 800; letter-spacing: 1.4px;
    color: #8493a4; text-transform: uppercase;
}
.sidebar-title:first-child { margin-top: 2px; }
.sidebar-link {
    display: flex; align-items: center; gap: 12px;
    min-height: 46px; padding: 10px 14px; margin-bottom: 4px;
    border-radius: 12px;
    color: #43566b; font-size: 14.5px; font-weight: 600;
    transition: background .15s, color .15s, transform .15s;
}
.sidebar-link:hover { background: var(--teal-100); color: var(--teal-600); transform: translateX(2px); }
.sidebar-link.active {
    background: linear-gradient(110deg, var(--navy-800), #315a70);
    color: #fff;
    box-shadow: 0 5px 12px rgba(28, 48, 75, .18);
}
.sidebar-link-icon { width: 24px; text-align: center; font-size: 18px; flex: 0 0 24px; }
.sidebar-logout {
    display: flex; align-items: center; gap: 10px;
    min-height: 44px; margin-top: 8px; padding: 10px 14px;
    border-radius: 12px;
    color: var(--red-600); font-size: 14px; font-weight: 700;
    transition: background .15s;
}
.sidebar-logout:hover { background: var(--red-100); }
.sidebar-profile { margin-top: auto; padding-top: 16px; border-top: 1px solid var(--border); }
.sidebar-profile-link { display: block; border-radius: 14px; padding: 10px; background: var(--surface-alt); transition: background .15s; }
.sidebar-profile-link:hover { background: var(--teal-100); }
.sidebar-profile-user { display: flex; align-items: center; gap: 11px; min-width: 0; }
.sidebar-avatar { width: 42px; height: 42px; font-size: 16px; flex: 0 0 42px; display:flex; align-items:center; justify-content:center; overflow:hidden; border-radius:50%; background:linear-gradient(135deg,var(--teal-500),#6bc7b6); color:#fff; font-weight:800; }
.sidebar-avatar img { width:100%; height:100%; object-fit:cover; }
.sidebar-user-info { min-width: 0; display: flex; flex-direction: column; }
.sidebar-user-info strong { font-size: 14px; color: var(--text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sidebar-user-info span { font-size: 12px; color: var(--text-muted); }


.nav-overlay {
    display: none;
    position: fixed;
    inset: var(--header-h) 0 0 0;
    background: rgba(15, 28, 44, .42);
    z-index: 1050;
}
.nav-overlay.show { display: block; }

/* ---------------------------------------------------------------
   MAIN CONTENT
--------------------------------------------------------------- */
.main {
    position: relative;
    display: block;
    margin-left: var(--sidebar-w);
    width: calc(100% - var(--sidebar-w));
    padding: calc(var(--header-h) + 28px) 32px 56px;
    min-width: 0;
    min-height: 100vh;
    z-index: 1;
}
.container { width: 100%; max-width: 1120px; margin: 0 auto; }

/* Welcome banner */
.welcome {
    position: relative; overflow: hidden;
    padding: clamp(24px, 4vw, 40px);
    margin-bottom: 28px;
    border-radius: var(--radius-lg);
    background: linear-gradient(118deg, #1c304b 0%, #294d67 58%, #258f8a 100%);
    color: #fff;
    box-shadow: var(--shadow-lg);
}
.welcome::after {
    content: ""; position: absolute; right: -50px; bottom: -110px;
    width: 250px; height: 250px; border-radius: 50%;
    border: 1px solid rgba(255,255,255,.14);
    box-shadow: 0 0 0 24px rgba(255,255,255,.03), 0 0 0 50px rgba(255,255,255,.02);
    pointer-events: none;
}
.welcome-inner { position: relative; z-index: 1; display: flex; align-items: center; gap: 22px; }
.welcome-icon {
    flex: 0 0 68px; width: 68px; height: 68px;
    display: flex; align-items: center; justify-content: center;
    border-radius: 19px; font-size: 32px;
    background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.22);
}
.welcome-eyebrow {
    font-size: 12px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;
    color: #bfe3df; margin-bottom: 6px;
}
.welcome h1 { font-size: clamp(24px, 3.4vw, 34px); font-weight: 800; letter-spacing: -.7px; line-height: 1.15; margin-bottom: 10px; }
.welcome p { max-width: 660px; font-size: 15px; line-height: 1.7; color: #e2edf3; }

/* Sections */
.section { margin-bottom: 32px; }
.section-title {
    display: flex; align-items: center; gap: 9px;
    margin-bottom: 14px;
    font-size: 20px; font-weight: 800; letter-spacing: -.3px; color: var(--text);
}
.section-sub { margin: -8px 0 14px; font-size: 14px; color: var(--text-muted); }

/* Cards */
.card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
}
.card-pad { padding: clamp(20px, 3vw, 28px); }
.card h2 { font-size: 20px; font-weight: 800; letter-spacing: -.3px; margin-bottom: 8px; }
.card h3 { font-size: 16px; font-weight: 800; margin-bottom: 6px; }
.card p { color: var(--text-muted); font-size: 14.5px; line-height: 1.7; }

/* Feature cards */
.feature-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }

.feature-card {
    position: relative; overflow: hidden;
    display: flex; flex-direction: column;
    padding: 22px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    transition: transform .2s, box-shadow .2s, border-color .2s;
}
.feature-card::before {
    content: ""; position: absolute; inset: 0 0 auto 0; height: 4px;
    background: var(--accent, var(--teal-500));
}
.feature-card:hover { transform: translateY(-3px); box-shadow: var(--shadow-lg); border-color: #c9dbe6; }
.feature-card.tone-teal   { --accent: var(--teal-500);   --accent-bg: var(--teal-100); }
.feature-card.tone-blue   { --accent: var(--blue-500);   --accent-bg: var(--blue-100); }
.feature-card.tone-gold   { --accent: var(--gold-500);   --accent-bg: var(--gold-100); }
.feature-card.tone-purple { --accent: var(--purple-500); --accent-bg: var(--purple-100); }

.feature-icon {
    width: 52px; height: 52px; margin-bottom: 14px;
    display: flex; align-items: center; justify-content: center;
    border-radius: 15px; font-size: 26px;
    background: var(--accent-bg, var(--teal-100));
}
.feature-card h3 { font-size: 17px; font-weight: 800; margin-bottom: 7px; }
.feature-card p { flex: 1; margin-bottom: 18px; font-size: 13.5px; line-height: 1.65; color: var(--text-muted); }

.btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 8px;
    min-height: 44px; padding: 10px 18px;
    border: 1px solid transparent; border-radius: 12px;
    background: var(--navy-800); color: #fff;
    font: inherit; font-size: 13.5px; font-weight: 700;
    cursor: pointer;
    transition: transform .15s, box-shadow .15s, background .15s;
}
.btn:hover { background: var(--navy-700); transform: translateY(-1px); box-shadow: var(--shadow-sm); }
.btn-block { width: 100%; }
.feature-card .btn { align-self: flex-start; background: var(--accent, var(--navy-800)); }
.feature-card .btn:hover { filter: brightness(.92); background: var(--accent, var(--navy-800)); }

/* Quick activities */
.quick-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
.quick-card {
    display: flex; align-items: flex-start; gap: 14px;
    padding: 18px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    transition: transform .2s, box-shadow .2s, border-color .2s;
}
.quick-card:hover { transform: translateY(-2px); box-shadow: var(--shadow); border-color: #c9dbe6; }
.quick-icon {
    flex: 0 0 46px; width: 46px; height: 46px;
    display: flex; align-items: center; justify-content: center;
    border-radius: 13px; font-size: 23px; background: var(--teal-100);
}
.quick-title { display: block; font-size: 15px; font-weight: 800; margin-bottom: 3px; }
.quick-desc { display: block; font-size: 13px; color: var(--text-muted); line-height: 1.55; }

/* Goal */
.goal {
    display: flex; align-items: center; gap: 16px;
    padding: 22px;
    border-radius: var(--radius);
    background: linear-gradient(110deg, var(--teal-100), #fff);
    border: 1px solid var(--border);
    box-shadow: var(--shadow-sm);
}
.goal-icon {
    flex: 0 0 52px; width: 52px; height: 52px;
    display: flex; align-items: center; justify-content: center;
    border-radius: 15px; font-size: 26px; background: #fff;
    border: 1px solid #d8ebe7;
}
.goal h2 { font-size: 17px; font-weight: 800; margin-bottom: 5px; }
.goal p { font-size: 14px; color: var(--text-muted); line-height: 1.7; }

/* Progress */
.stat-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin: 18px 0 24px; }
.stat {
    padding: 20px 14px; text-align: center;
    background: var(--surface-alt);
    border: 1px solid var(--border);
    border-radius: var(--radius);
}
.stat-value { display: block; font-size: 30px; font-weight: 800; line-height: 1.1; color: var(--teal-600); }
.stat-of { font-size: 14px; font-weight: 700; color: var(--text-muted); }
.stat-label { display: block; margin-top: 6px; font-size: 12.5px; font-weight: 600; color: var(--text-muted); }

.bar-track {
    width: 100%; height: 12px; margin: 10px 0 8px;
    background: #e7eef2; border-radius: 999px; overflow: hidden;
}
.bar-fill { height: 100%; background: linear-gradient(90deg, var(--teal-500), #65c6b3); border-radius: 999px; transition: width .6s ease; }

.progress-strip { display: flex; align-items: center; gap: 18px; padding: 20px 22px; flex-wrap: wrap; }
.progress-strip .grow { flex: 1 1 260px; min-width: 0; }
.progress-strip strong { font-size: 15px; }
.pct { font-size: 28px; font-weight: 800; color: var(--teal-600); }

.notice {
    display: flex; gap: 12px; align-items: flex-start;
    padding: 16px 18px;
    background: var(--gold-100);
    border: 1px solid #f0dca4;
    border-radius: var(--radius-sm);
    font-size: 14px; color: #5b4a12; line-height: 1.6;
}
.notice code { background: rgba(0,0,0,.06); padding: 1px 6px; border-radius: 6px; font-size: 12.5px; }

/* Page header (inner pages) */
.page-header { padding: 24px 26px; margin-bottom: 22px; }
.page-header h1 { font-size: clamp(22px, 3vw, 28px); font-weight: 800; letter-spacing: -.5px; margin-bottom: 6px; }
.page-header p { color: var(--text-muted); font-size: 14.5px; }

/* Activity list */
.list { margin-top: 18px; display: grid; gap: 12px; }
.list-item {
    display: flex; align-items: center; gap: 14px;
    padding: 16px;
    background: var(--surface-alt);
    border: 1px solid var(--border);
    border-radius: 14px;
}
.list-icon {
    flex: 0 0 48px; width: 48px; height: 48px;
    display: flex; align-items: center; justify-content: center;
    border-radius: 14px; font-size: 24px; background: var(--teal-100);
}
.list-item h3 { margin-bottom: 3px; }
.list-item p { font-size: 13.5px; line-height: 1.55; }

/* Settings */
.setting-row {
    display: flex; align-items: center; justify-content: space-between; gap: 18px;
    padding: 18px 0; border-bottom: 1px solid var(--border);
}
.setting-row:last-child { border-bottom: 0; padding-bottom: 0; }
.setting-row:first-of-type { padding-top: 6px; }
.setting-name { font-size: 15px; font-weight: 700; }
.setting-desc { margin-top: 2px; font-size: 13px; color: var(--text-muted); overflow-wrap: anywhere; }

.switch { position: relative; flex: 0 0 auto; width: 52px; height: 30px; display: inline-block; }
.switch input { position: absolute; opacity: 0; width: 100%; height: 100%; margin: 0; cursor: pointer; z-index: 1; }
.switch .slider {
    position: absolute; inset: 0; border-radius: 999px;
    background: #c5cfda; transition: background .2s;
}
.switch .slider::before {
    content: ""; position: absolute; left: 3px; top: 3px;
    width: 24px; height: 24px; border-radius: 50%;
    background: #fff; box-shadow: 0 1px 4px rgba(0,0,0,.25);
    transition: transform .2s;
}
.switch input:checked + .slider { background: var(--teal-500); }
.switch input:checked + .slider::before { transform: translateX(22px); }
.switch input:focus-visible + .slider { box-shadow: var(--focus); }

.save-hint { margin-top: 14px; font-size: 12.5px; color: var(--text-muted); min-height: 18px; }

/* Hero actions */
.hero-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 20px; }
.btn-light { background: #fff; color: var(--navy-800); }
.btn-light:hover { background: var(--teal-100); color: var(--navy-900); }
.btn-ghost { background: rgba(255,255,255,.12); color: #fff; border-color: rgba(255,255,255,.3); }
.btn-ghost:hover { background: rgba(255,255,255,.22); }

/* Learning path */
.path { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0; counter-reset: step; }
.path-step {
    position: relative; display: block;
    padding: 18px 16px 18px 18px;
    background: var(--surface);
    border: 1px solid var(--border);
    margin-left: -1px;
    transition: background .15s, border-color .15s;
}
.path-step:first-child { border-radius: var(--radius) 0 0 var(--radius); margin-left: 0; }
.path-step:last-child  { border-radius: 0 var(--radius) var(--radius) 0; }
.path-step:hover { background: var(--teal-100); border-color: #c7e6e0; z-index: 1; }
.path-num {
    display: inline-flex; align-items: center; justify-content: center;
    width: 28px; height: 28px; margin-bottom: 10px;
    border-radius: 50%; background: var(--navy-800); color: #fff;
    font-size: 13px; font-weight: 800;
}
.path-step strong { display: block; font-size: 15px; margin-bottom: 3px; }
.path-step span.d { display: block; font-size: 12.5px; color: var(--text-muted); line-height: 1.5; }

/* Layout transitions */
.main, .index-sidebar { transition: margin-left .2s ease, width .2s ease, transform .26s ease; }

/* ---------------------------------------------------------------
   RESPONSIVE
--------------------------------------------------------------- */
@media (max-width: 1180px) {
    .feature-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .stat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

/* Tablet & mobile: sidebar becomes an off-canvas drawer */
@media (max-width: 960px) {
    .menu-button { display: inline-flex; }
    .header-date { display: none; }

    .index-sidebar {
        width: min(300px, 86vw);
        transform: translateX(-105%);
        visibility: hidden;
        transition: transform .26s ease, visibility .26s;
        box-shadow: 14px 0 34px rgba(23, 40, 63, .18);
    }
    .index-sidebar.open { transform: translateX(0); visibility: visible; }

    .main { margin-left: 0; width: 100%; padding: calc(var(--header-h) + 22px) 22px 44px; }
}

@media (max-width: 700px) {
    :root { --header-h: 62px; }
    .top-header { padding: 0 12px; }
    .brand-name { font-size: 17px; letter-spacing: 1.1px; }
    .brand-logo { width: 38px; height: 38px; }
    .header-button, .header-avatar { width: 38px; height: 38px; }
    .header-actions { gap: 8px; }

    .main { width: 100%; padding: calc(var(--header-h) + 16px) 14px 36px; }

    .welcome { border-radius: 18px; }
    .welcome-inner { align-items: flex-start; gap: 14px; }
    .welcome-icon { flex-basis: 50px; width: 50px; height: 50px; font-size: 24px; border-radius: 15px; }
    .welcome p { font-size: 14px; }

    .feature-grid, .quick-grid { grid-template-columns: minmax(0, 1fr); }
    .feature-card .btn { align-self: stretch; }
    .path { grid-template-columns: minmax(0, 1fr); }
    .path-step, .path-step:first-child, .path-step:last-child {
        border-radius: 0; margin-left: 0; margin-top: -1px;
        display: flex; align-items: center; gap: 14px;
    }
    .path-step:first-child { border-radius: var(--radius) var(--radius) 0 0; margin-top: 0; }
    .path-step:last-child { border-radius: 0 0 var(--radius) var(--radius); }
    .path-num { margin-bottom: 0; flex: 0 0 28px; }
    .hero-actions .btn { flex: 1 1 100%; }
    .section-title { font-size: 18px; }

    .goal { align-items: flex-start; padding: 18px; }
    .page-header { padding: 20px; }
}

@media (max-width: 400px) {
    .brand-subtitle { display: none; }
    .welcome-inner { flex-direction: column; }
    .stat-grid { gap: 10px; }
    .stat { padding: 16px 8px; }
    .stat-value { font-size: 26px; }
}

@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
        scroll-behavior: auto !important;
        transition-duration: .01ms !important;
        animation-duration: .01ms !important;
    }
}


/* =========================================================
   GLAME SHARED TOPBAR — MATCHED TO activities.php
   Header-only overrides; page content and PHP behavior retained.
========================================================= */
:root { --header-h: 70px; --menu-size: 42px; }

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
    background: rgba(255,255,255,.96) !important;
    color: var(--glame-ink, #172b43) !important;
    border: 0 !important;
    border-bottom: 1px solid var(--glame-border, #dbe5ec) !important;
    border-radius: 0 !important;
    box-shadow: 0 4px 18px rgba(23,40,63,.045) !important;
    -webkit-backdrop-filter: blur(12px) !important;
    backdrop-filter: blur(12px) !important;
    z-index: 1200 !important;
}
header.top-header .brand {
    position: absolute !important;
    left: 50% !important;
    top: 50% !important;
    transform: translate(-50%,-50%) !important;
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
    min-width: 44px !important; flex: 0 0 44px !important;
    padding: 5px !important;
    display: flex !important; align-items: center !important; justify-content: center !important;
    box-sizing: border-box !important;
    background: #eef5f8 !important;
    border: 1px solid #d7e3ea !important;
    border-radius: 15px !important;
}
header.top-header .brand-logo img {
    display: block !important; width: 100% !important; height: 100% !important;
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
    background: linear-gradient(90deg,#1685d1,#218d87,#7b55cf) !important;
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
    color: var(--glame-muted, #718096) !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
}
header.top-header .header-actions {
    position: absolute !important;
    top: 50% !important; right: 24px !important;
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
    align-items: center !important; justify-content: center !important;
    overflow: hidden !important; padding: 0 !important;
    border: 1px solid #dbe5ec !important;
    border-radius: 13px !important;
    background: #f0f5f8 !important;
    color: #172b43 !important;
    font-size: 19px !important;
    line-height: 1 !important;
    text-decoration: none !important;
}
header.top-header .header-button:hover {
    background: #e5f4f1 !important;
    border-color: #c7e6e0 !important;
}
header.top-header .header-profile-avatar,
header.top-header .header-avatar,
header.top-header .avatar {
    width: 42px !important; height: 42px !important;
    min-width: 42px !important; min-height: 42px !important;
    box-sizing: border-box !important;
    display: inline-flex !important;
    align-items: center !important; justify-content: center !important;
    overflow: hidden !important;
    border: 2px solid #d9e8eb !important;
    border-radius: 50% !important;
    background: linear-gradient(135deg,#218d87,#6bc7b6) !important;
    color: #fff !important;
    font-size: 16px !important;
    font-weight: 800 !important;
    text-decoration: none !important;
}
header.top-header .header-profile-avatar img,
header.top-header .header-avatar img,
header.top-header .avatar img {
    display: block !important; width: 100% !important; height: 100% !important;
    object-fit: cover !important;
}
/* Activities uses a separate, fixed hamburger. Preserve each page's own
   button ID and click handler while matching its size and placement. */
.index-menu-button, .menu-button, button.topbar-menu-button {
    position: fixed !important;
    top: 14px !important; left: 16px !important;
    width: 42px !important; height: 42px !important;
    min-width: 42px !important; min-height: 42px !important;
    padding: 0 !important;
    display: flex !important;
    align-items: center !important; justify-content: center !important;
    box-sizing: border-box !important;
    border: 1px solid rgba(23,43,67,.18) !important;
    border-radius: 12px !important;
    background: linear-gradient(135deg,#d5eaf5 0%,#63c5b5 100%) !important;
    color: #172b43 !important;
    font-size: 23px !important;
    font-weight: 800 !important;
    line-height: 1 !important;
    box-shadow: 0 4px 12px rgba(23,43,67,.18) !important;
    z-index: 1210 !important;
}
header.top-header .header-date { display: none !important; }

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
        padding: 4px !important; border-radius: 12px !important;
    }
    header.top-header .brand-name { font-size: 17px !important; }
    header.top-header .brand-subtitle {
        font-size: 8px !important; letter-spacing: .35px !important;
        max-width: 190px !important;
    }
    header.top-header .header-actions {
        right: 9px !important; gap: 5px !important;
    }
    header.top-header .header-button {
        width: 34px !important; height: 34px !important;
        min-width: 34px !important; min-height: 34px !important;
        border-radius: 10px !important; font-size: 15px !important;
    }
    header.top-header .header-profile-avatar,
    header.top-header .header-avatar,
    header.top-header .avatar {
        width: 34px !important; height: 34px !important;
        min-width: 34px !important; min-height: 34px !important;
        font-size: 14px !important;
    }
    .index-menu-button, .menu-button, button.topbar-menu-button {
        top: 12px !important; left: 10px !important;
        width: 38px !important; height: 38px !important;
        min-width: 38px !important; min-height: 38px !important;
        font-size: 22px !important;
    }
}
@media (max-width: 380px) {
    header.top-header .brand-subtitle { display: none !important; }
    header.top-header .brand-name { font-size: 15px !important; }
    header.top-header .header-actions { right: 6px !important; }
    header.top-header .header-button,
    header.top-header .header-profile-avatar,
    header.top-header .header-avatar,
    header.top-header .avatar {
        width: 30px !important; height: 30px !important;
        min-width: 30px !important; min-height: 30px !important;
    }
}

</style>
<link rel="stylesheet" href="assets/css/glame-student-layout.css?v=4">

<style id="glame-compact-home">
/* Compact, full-width student home dashboard */
.main { padding-left: clamp(16px, 2vw, 28px); padding-right: clamp(16px, 2vw, 28px); }
.main > .container { width: 100%; max-width: none; }
.home-dashboard { width: 100%; max-width: 1600px; margin: 0 auto; }
.home-hero {
    position: relative; isolation: isolate; overflow: hidden;
    display: flex; align-items: center; justify-content: space-between; gap: 22px;
    min-height: 148px; padding: 24px 30px; margin: 0 0 16px;
    border: 1px solid rgba(255,255,255,.12); border-radius: 20px;
    color: #fff; background: linear-gradient(112deg,#172b43 0%,#24536a 58%,#218d87 100%);
    box-shadow: 0 10px 26px rgba(23,43,67,.12);
}
.home-hero::after {
    content:""; position:absolute; z-index:-1; width:250px; height:250px; right:10%; top:-155px;
    border:1px solid rgba(255,255,255,.16); border-radius:50%;
    box-shadow:0 0 0 24px rgba(255,255,255,.035),0 0 0 50px rgba(255,255,255,.025);
}
.home-hero-copy { min-width:0; }
.home-kicker { display:block; margin-bottom:6px; color:#bce6df; font-size:10px; font-weight:800; letter-spacing:1.5px; }
.home-hero h1 { margin:0 0 6px; color:#fff; font-size:clamp(23px,2.2vw,30px); line-height:1.15; font-weight:850; letter-spacing:-.5px; }
.home-hero p { max-width:620px; color:rgba(255,255,255,.82); font-size:13px; line-height:1.5; }
.home-hero-actions { display:flex; align-items:center; gap:9px; flex:0 0 auto; }
.home-primary-action,.home-secondary-action {
    min-height:40px; display:inline-flex; align-items:center; justify-content:center; gap:12px;
    padding:9px 14px; border-radius:11px; font-size:12px; font-weight:800; white-space:nowrap;
    transition:transform .18s,background .18s;
}
.home-primary-action { background:#fff; color:#17374c; }
.home-secondary-action { color:#fff; border:1px solid rgba(255,255,255,.35); background:rgba(255,255,255,.10); }
.home-primary-action:hover,.home-secondary-action:hover { transform:translateY(-2px); }
.home-hero-mark { position:absolute; right:28px; bottom:-28px; color:rgba(255,255,255,.08); font-size:120px; pointer-events:none; }

.home-progress {
    display:grid; grid-template-columns:minmax(190px,.85fr) minmax(180px,1.6fr) auto auto;
    align-items:center; gap:18px; padding:13px 18px; margin-bottom:20px;
    border:1px solid #dce7ed; border-radius:15px; background:#fff;
    box-shadow:0 3px 12px rgba(23,40,63,.045);
}
.home-progress-heading,.home-panel-heading { display:flex; align-items:center; gap:10px; min-width:0; }
.home-section-icon { width:36px; height:36px; flex:0 0 36px; display:grid; place-items:center; border-radius:11px; background:#e6f4f1; font-size:17px; }
.home-progress-heading strong,.home-panel-heading strong { display:block; color:#1b3048; font-size:13px; font-weight:800; }
.home-progress-heading small,.home-panel-heading small { display:block; margin-top:2px; color:#758496; font-size:11px; }
.home-progress-meter { min-width:0; }
.home-progress-track { height:8px; overflow:hidden; border-radius:20px; background:#e9eff2; }
.home-progress-track span { display:block; height:100%; border-radius:20px; background:linear-gradient(90deg,#218d87,#6bc7b6); }
.home-progress-meter small { display:block; margin-top:5px; color:#748394; font-size:10px; }
.home-progress-percent { color:#21877f; font-size:22px; font-weight:850; }
.home-progress-link { color:#237e79; font-size:11px; font-weight:800; white-space:nowrap; }
.home-progress-counts { display:flex; flex-wrap:wrap; gap:12px; }
.home-progress-counts strong { color:#40556a; font-size:11px; }

.home-content-grid { display:grid; grid-template-columns:minmax(0,1.65fr) minmax(255px,.75fr); align-items:start; gap:18px; }
.home-learning-area,.home-side-area { min-width:0; }
.home-section-heading { display:flex; align-items:flex-end; justify-content:space-between; gap:12px; margin:0 0 12px; }
.home-kicker-dark { margin-bottom:3px; color:#21877f; }
.home-section-heading h2 { color:#1b3048; font-size:19px; line-height:1.2; font-weight:850; letter-spacing:-.3px; }
.home-heading-note { color:#8290a0; font-size:10px; white-space:nowrap; }
.home-module-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:11px; }
.home-module-card {
    position:relative; min-height:112px; display:flex; align-items:center; gap:13px;
    padding:16px 38px 16px 15px; border:1px solid #dfe8ee; border-radius:15px;
    background:#fff; box-shadow:0 3px 12px rgba(23,40,63,.045);
    transition:transform .18s,border-color .18s,box-shadow .18s;
}
.home-module-card:hover { transform:translateY(-2px); border-color:#b9d9d5; box-shadow:0 8px 20px rgba(23,40,63,.08); }
.home-module-icon { width:46px; height:46px; flex:0 0 46px; display:grid; place-items:center; border-radius:13px; font-size:23px; background:#e6f4f1; }
.module-games .home-module-icon { background:#e8f1fb; }
.module-explore .home-module-icon { background:#f0eafa; }
.module-activities .home-module-icon { background:#fff4dc; }
.module-measure .home-module-icon { background:#eaf2df; }
.home-module-content { min-width:0; }
.home-module-content strong { display:block; margin-bottom:4px; color:#1b3048; font-size:14px; font-weight:850; }
.home-module-content small { display:block; color:#748394; font-size:11px; line-height:1.45; }
.home-module-arrow { position:absolute; right:14px; top:14px; color:#8ba0ad; font-size:16px; }

.home-tools-panel,.home-path-panel {
    padding:16px; border:1px solid #dfe8ee; border-radius:15px; background:#fff;
    box-shadow:0 3px 12px rgba(23,40,63,.045);
}
.home-tools-panel .home-panel-heading,.home-path-panel .home-panel-heading { margin-bottom:11px; }
.home-tool-link { display:flex; align-items:center; gap:10px; padding:10px 0; border-top:1px solid #edf1f4; }
.home-tool-icon { width:34px; height:34px; flex:0 0 34px; display:grid; place-items:center; border-radius:10px; background:#f0f5f7; font-size:17px; }
.home-tool-link b { display:block; color:#2b4055; font-size:11px; font-weight:800; }
.home-tool-link small { display:block; margin-top:2px; color:#83909e; font-size:10px; }
.home-tool-arrow { margin-left:auto; color:#25857e; font-size:16px; }
.home-goal-panel { margin-top:13px; padding:17px; border-radius:15px; color:#fff; background:linear-gradient(135deg,#21465b,#218d87); }
.home-goal-icon { display:grid; place-items:center; width:34px; height:34px; margin-bottom:11px; border-radius:10px; background:rgba(255,255,255,.14); font-size:18px; }
.home-goal-panel .home-kicker { color:#bce6df; font-size:9px; }
.home-goal-panel h3 { margin:0 0 6px; color:#fff; font-size:15px; font-weight:850; }
.home-goal-panel p { color:rgba(255,255,255,.82); font-size:11px; line-height:1.55; }

.home-path-panel {
    width: 100%;
    margin-top: 14px;
    padding: 16px 20px;
    box-sizing: border-box;
}

.home-path-steps {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    align-items: center;
    gap: 12px;
    width: 100%;
}

.home-path-steps > div {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    min-width: 0;
    min-height: 54px;
    padding: 8px;
    box-sizing: border-box;
    border-radius: 10px;
    color: #344c60;
    background: #f5f8fa;
    border: 1px solid #e7edf1;
    font-size: 12px;
    cursor: default;
}

.home-path-steps > div span {
    width: 29px;
    height: 29px;
    flex: 0 0 29px;
    display: grid;
    place-items: center;
    border-radius: 8px;
    color: #fff;
    background: #244a60;
    font-size: 12px;
    font-weight: 800;
}

.home-path-steps > div b {
    font-size: 12px;
    font-weight: 750;
    white-space: nowrap;
}

.home-path-steps i {
    display: none;
}

@media (max-width: 760px) {
    .home-path-steps {
        gap: 7px;
    }

    .home-path-steps > div {
        flex-direction: column;
        gap: 5px;
        min-height: 65px;
        padding: 7px 3px;
    }

    .home-path-steps > div b {
        font-size: 10px;
        white-space: normal;
        text-align: center;
    }
}

@media (min-width:1500px) {
    .home-content-grid { grid-template-columns:minmax(0,1.8fr) minmax(290px,.7fr); gap:22px; }
    .home-module-card { min-height:124px; padding:18px 42px 18px 18px; }
}
@media (max-width:1050px) {
    .home-content-grid { grid-template-columns:minmax(0,1fr) minmax(235px,.72fr); }
    .home-hero { padding:21px 22px; }
    .home-hero-actions { flex-wrap:wrap; justify-content:flex-end; }
    .home-progress { grid-template-columns:minmax(170px,.9fr) minmax(150px,1.3fr) auto; }
    .home-progress-link { grid-column:2 / -1; justify-self:end; }
}
@media (max-width:760px) {
    .main { padding:calc(var(--header-h) + 14px) 14px 30px; }
    .home-hero { align-items:flex-start; flex-direction:column; gap:14px; min-height:0; padding:20px; }
    .home-hero-actions { justify-content:flex-start; }
    .home-hero-mark { right:12px; bottom:-36px; }
    .home-content-grid { grid-template-columns:minmax(0,1fr); }
    .home-side-area { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
    .home-goal-panel { margin-top:0; }
    .home-path-panel { margin-top:12px; }
    .home-progress { grid-template-columns:minmax(0,1fr) auto; gap:10px 14px; }
    .home-progress-heading { grid-column:1 / -1; }
    .home-progress-meter { grid-column:1; }
    .home-progress-percent { grid-column:2; grid-row:2; }
    .home-progress-link { grid-column:1 / -1; justify-self:end; }
}
@media (max-width:520px) {
    .home-module-grid { grid-template-columns:minmax(0,1fr); gap:9px; }
    .home-module-card { min-height:84px; padding:12px 36px 12px 12px; }
    .home-module-icon { width:40px; height:40px; flex-basis:40px; font-size:20px; }
    .home-section-heading h2 { font-size:17px; }
    .home-heading-note { display:none; }
    .home-side-area { grid-template-columns:minmax(0,1fr); }
    .home-hero-actions { width:100%; }
    .home-primary-action { flex:1 1 auto; }
    .home-secondary-action { flex:0 0 auto; }
    .home-path-steps { flex-wrap:wrap; justify-content:flex-start; gap:8px; }
    .home-path-steps i { display:none; }
}
@media (prefers-reduced-motion:reduce) {
    .home-module-card,.home-primary-action,.home-secondary-action { transition:none; }
}
    
    .home-path-panel h2 {
    margin-bottom: 6px;
    line-height: 1.3;
}

.home-path-panel br {
    display: none;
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

<a href="#mainContent" class="skip-link">Skip to main content</a>

<!-- =========================================================
     HEADER
========================================================= -->
<header class="top-header">

    <div class="header-left">
        <button class="menu-button" id="menuButton" type="button"
                aria-label="Open navigation menu"
                aria-controls="sidebar" aria-expanded="false">☰</button>

        <a href="index.php?page=home" class="brand" aria-label="GLAME home">
            <div class="brand-logo">
                <img src="./G-logo.png" alt="GLAME logo">
            </div>
            <div class="brand-text">
                <div class="brand-name">GLAME</div>
                <div class="brand-subtitle">Games • Learning • Activities • Measure • Explore</div>
            </div>
        </a>
    </div>

    <div class="header-actions">
        <span class="header-date" id="headerDate" aria-live="off"></span>

        <a href="index.php?page=settings" class="header-button" title="Settings" aria-label="Settings">⚙️</a>

        <a href="profile.php" class="avatar header-avatar" title="View profile" aria-label="Open your profile">
            <?php if ($userProfilePic !== ""): ?>
                <img src="<?php echo htmlspecialchars($userProfilePic, ENT_QUOTES, "UTF-8"); ?>" alt="Your profile photo">
            <?php else: ?>
                <?php echo htmlspecialchars($profileInitial, ENT_QUOTES, "UTF-8"); ?>
            <?php endif; ?>
        </a>
    </div>

</header>


<!-- =========================================================
     SIDEBAR
========================================================= -->
<aside class="index-sidebar" id="sidebar" aria-label="Student navigation">

    <div class="sidebar-title">STUDENT LEARNING</div>

    <a class="sidebar-link <?php echo $page === 'home' ? 'active' : ''; ?>" href="index.php?page=home">
        <span class="sidebar-link-icon">⌂</span><span>Home</span>
    </a>
    <a class="sidebar-link" href="games.php">
        <span class="sidebar-link-icon">🎮</span><span>Games</span>
    </a>
    <a class="sidebar-link" href="lessons.php">
        <span class="sidebar-link-icon">📚</span><span>Lessons</span>
    </a>
<a class="sidebar-link <?= basename($_SERVER['PHP_SELF']) === 'activities.php' ? 'active' : ''; ?>"
   href="activities.php">
    <span class="sidebar-link-icon">📝</span>
    <span>Activities</span>
</a>
    </a>
    <a class="sidebar-link" href="measure.php">
        <span class="sidebar-link-icon">📏</span><span>Measure</span>
    </a>
    <a class="sidebar-link" href="investigate.php">
        <span class="sidebar-link-icon">🔬</span><span>Explore</span>
    </a>

    <div class="sidebar-title">ACCOUNT</div>
    <a class="sidebar-link <?php echo $page === 'progress' ? 'active' : ''; ?>" href="progress.php">
        <span class="sidebar-link-icon">📊</span><span>My Progress</span>
    </a>
    <a class="sidebar-link <?php echo $page === 'settings' ? 'active' : ''; ?>" href="index.php?page=settings">
        <span class="sidebar-link-icon">⚙️</span><span>Settings</span>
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
                        <img src="<?= h($userProfilePic) ?>" alt="Your profile photo">
                    <?php else: ?>
                        <?= h($profileInitial) ?>
                    <?php endif; ?>
                </div>
                <div class="sidebar-user-info">
                    <strong><?= h($userName) ?></strong>
                    <span>Student account · View profile</span>
                </div>
            </div>
        </a>
    </div>

</aside>

<div class="nav-overlay index-sidebar-overlay" id="navOverlay"></div>


<!-- =========================================================
     MAIN CONTENT
========================================================= -->
<main class="main" id="mainContent">
<div class="container">

<?php if ($page === "home"): ?>

    <div class="home-dashboard">

        <!-- Compact welcome header -->
        <section class="home-hero">
            <div class="home-hero-copy">
                <span class="home-kicker">YOUR LEARNING SPACE</span>
                <h1>Welcome to GLAME, <?php echo htmlspecialchars($firstName, ENT_QUOTES, "UTF-8"); ?>!</h1>
                <p>Ready to learn something new today? Choose a topic and keep moving forward.</p>
            </div>
            <div class="home-hero-actions">
                <a href="lessons.php" class="home-primary-action">📚 Continue learning <span aria-hidden="true">→</span></a>
                <a href="measure.php" class="home-secondary-action">📏 Measure</a>
            </div>
            <div class="home-hero-mark" aria-hidden="true">✦</div>
        </section>

        <?php if ($progressConnected): ?>
        <section class="home-progress">
            <div class="home-progress-heading">
                <span class="home-section-icon">📈</span>
                <div>
                    <strong>Your learning progress</strong>
                    <small>Every step counts. Keep it up!</small>
                </div>
            </div>
            <?php if ($overallPercent !== null): ?>
                <div class="home-progress-meter">
                    <div class="home-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100"
                         aria-valuenow="<?php echo $overallPercent; ?>" aria-label="Overall progress">
                        <span style="width: <?php echo $overallPercent; ?>%"></span>
                    </div>
                    <small><?php echo (int)$overallDone; ?> of <?php echo (int)$overallTotal; ?> completed</small>
                </div>
                <strong class="home-progress-percent"><?php echo $overallPercent; ?>%</strong>
            <?php else: ?>
                <div class="home-progress-meter home-progress-counts">
                    <strong>Lessons <?php echo glame_stat($progress['lessons']['done']); ?></strong>
                    <strong>Games <?php echo glame_stat($progress['games']['done']); ?></strong>
                    <strong>Activities <?php echo glame_stat($progress['activities']['done']); ?></strong>
                </div>
                <a href="progress.php" class="home-progress-link">Details →</a>
            <?php endif; ?>
            <?php if ($overallPercent !== null): ?>
                <a href="progress.php" class="home-progress-link">View progress →</a>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <div class="home-content-grid">
            <section class="home-learning-area">
                <div class="home-section-heading">
                    <div>
                        
                        <span class="home-kicker home-kicker-dark">🧭 A SIMPLE LEARNING PATH</span>

                        
<section class="home-path-panel">
                            <h2>Follow these steps at your own pace.</h2> <br>
<div class="home-path-steps">
    <div><span>G</span><b>Games</b></div>
    <i aria-hidden="true">›</i>

    <div><span>L</span><b>Lessons</b></div>
    <i aria-hidden="true">›</i>

    <div><span>A</span><b>Activities</b></div>
    <i aria-hidden="true">›</i>

    <div><span>M</span><b>Measure</b></div>
    <i aria-hidden="true">›</i>

    <div><span>E</span><b>Explore</b></div>
</div>
</section>
            </section>
                    </div>
                    <span class="home-heading-note">Learn • Practice • Discover</span>
                </div>

                <div class="home-module-grid">
                    <a href="games.php" class="home-module-card module-games">
                        <span class="home-module-icon">🎮</span>
                        <span class="home-module-content">
                            <strong>Games</strong>
                            <small>Test your skills through fun learning challenges.</small>
                        </span>
                        <span class="home-module-arrow" aria-hidden="true">↗</span>
                    </a>

                    <a href="lessons.php" class="home-module-card module-lessons">
                        <span class="home-module-icon">📚</span>
                        <span class="home-module-content">
                            <strong>Lessons</strong>
                            <small>Build your knowledge with guided learning topics.</small>
                        </span>
                        <span class="home-module-arrow" aria-hidden="true">↗</span>
                    </a>

                    <a href="activities.php" class="home-module-card module-activities">
                        <span class="home-module-icon">📝</span>
                        <span class="home-module-content">
                            <strong>Activities</strong>
                            <small>Practice what you have learned.</small>
                        </span>
                        <span class="home-module-arrow" aria-hidden="true">↗</span>
                    </a>

                    <a href="measure.php" class="home-module-card module-measure">
                        <span class="home-module-icon">📏</span>
                        <span class="home-module-content">
                            <strong>Measure</strong>
                            <small>Explore measurement tools and practice using standard units.</small>
                        </span>
                        <span class="home-module-arrow" aria-hidden="true">↗</span>
                    </a>

                    <a href="investigate.php" class="home-module-card module-explore">
                        <span class="home-module-icon">🔬</span>
                        <span class="home-module-content">
                            <strong>Explore</strong>
                            <small>Investigate questions and discover answers.</small>
                        </span>
                        <span class="home-module-arrow" aria-hidden="true">↗</span>
                    </a>
                </div> <br>


            <aside class="home-side-area">


                <section class="home-goal-panel">
                    <span class="home-goal-icon">💡</span>
                    <span class="home-kicker">TODAY'S LEARNING GOAL</span>
                    <h3>Think like a scientist</h3>
                    <p>Make accurate measurements using standard units and organize your data when carrying out an investigation.</p>
                </section>
            </aside>
        </div>
    </div>


<?php elseif ($page === "activities"): ?>

    <section class="card page-header">
        <h1>📝 Activities</h1>
        <p>Complete activities and practice what you have learned.</p>
    </section>

    <section class="card card-pad">
        <h2>Learning activities</h2>
        <p>These are the skills you will practice. Open Measure, Games, or Explore to try them.</p>

        <div class="list">
            <div class="list-item">
                <div class="list-icon" aria-hidden="true">📏</div>
                <div>
                    <h3>Standard Units Activity</h3>
                    <p>Identify appropriate units for different physical quantities.</p>
                </div>
            </div>

            <div class="list-item">
                <div class="list-icon" aria-hidden="true">📊</div>
                <div>
                    <h3>Organizing Data</h3>
                    <p>Practice organizing measurements into simple tables and data sets.</p>
                </div>
            </div>

            <div class="list-item">
                <div class="list-icon" aria-hidden="true">🔬</div>
                <div>
                    <h3>Investigation Activity</h3>
                    <p>Observe evidence, analyze data, and develop a scientific conclusion.</p>
                </div>
            </div>
        </div>
    </section>


<?php elseif ($page === "progress"): ?>

    <section class="card page-header">
        <h1>📊 My Progress</h1>
        <p>Track your learning progress in GLAME.</p>
    </section>

    <section class="card card-pad">
        <h2>Learning progress</h2>

        <?php if (!$progressConnected): ?>
            <div class="notice" role="status">
                <span aria-hidden="true">ℹ️</span>
                <div>
                    Progress tracking is not connected yet, so no numbers are shown instead of
                    made-up ones. Set the table names in
                    <code>$GLAME_PROGRESS_SOURCES</code> at the top of <code>index.php</code>.
                </div>
            </div>
        <?php endif; ?>

        <div class="stat-grid">
            <?php
            $stats = [
                ["lessons",      "Lessons completed"],
                ["games",        "Games completed"],
                ["activities",   "Activities completed"],
                ["achievements", "Achievements"],
            ];
            foreach ($stats as [$key, $label]):
                $d = $progress[$key]['done'];
                $t = $progress[$key]['total'];
            ?>
            <div class="stat">
                <span class="stat-value">
                    <?php echo glame_stat($d); ?>
                    <?php if ($d !== null && $t): ?><span class="stat-of">/ <?php echo (int)$t; ?></span><?php endif; ?>
                </span>
                <span class="stat-label"><?php echo htmlspecialchars($label, ENT_QUOTES, "UTF-8"); ?></span>
            </div>
            <?php endforeach; ?>
        </div>

        <h3>Overall progress</h3>
        <?php if ($overallPercent !== null): ?>
            <div class="bar-track" role="progressbar" aria-valuemin="0" aria-valuemax="100"
                 aria-valuenow="<?php echo $overallPercent; ?>" aria-label="Overall progress">
                <div class="bar-fill" style="width: <?php echo $overallPercent; ?>%"></div>
            </div>
            <p><?php echo $overallPercent; ?>% completed
               (<?php echo (int)$overallDone; ?> of <?php echo (int)$overallTotal; ?> items)</p>
        <?php else: ?>
            <p>Overall completion appears once lessons, games, or activities report both a completed count and a total.</p>
        <?php endif; ?>

        <p style="margin-top:10px">Complete lessons, games, and activities to increase your progress.</p>
    </section>


<?php elseif ($page === "settings"): ?>

    <section class="card page-header">
        <h1>⚙️ Settings</h1>
        <p>Manage your GLAME preferences.</p>
    </section>

    <section class="card card-pad">
        <h2>Preferences</h2>

        <div class="setting-row">
            <div>
                <div class="setting-name">🔊 Sound effects</div>
                <div class="setting-desc">Enable sounds during learning activities.</div>
            </div>
            <label class="switch">
                <input type="checkbox" id="soundToggle" data-key="glame_sound" data-default="1"
                       aria-label="Sound effects">
                <span class="slider"></span>
            </label>
        </div>

        <div class="setting-row">
            <div>
                <div class="setting-name">🔔 Learning reminders</div>
                <div class="setting-desc">Show reminders to continue learning.</div>
            </div>
            <label class="switch">
                <input type="checkbox" id="reminderToggle" data-key="glame_reminders" data-default="0"
                       aria-label="Learning reminders">
                <span class="slider"></span>
            </label>
        </div>

        <div class="setting-row">
            <div>
                <div class="setting-name">👤 Account</div>
                <div class="setting-desc"><?php echo htmlspecialchars($userEmail, ENT_QUOTES, "UTF-8"); ?></div>
            </div>
            <a href="profile.php" class="btn">Profile</a>
        </div>

        <div class="save-hint" id="saveHint" role="status" aria-live="polite"></div>
    </section>

<?php else: ?>
    <section class="card page-header">
        <h1>Welcome to GLAME</h1>
        <p>Select a learning section from the sidebar to continue.</p>
        <a href="index.php?page=home" class="btn">Go to Home</a>
    </section>
<?php endif; ?>

</div>
</main>


<script>
(function () {
    "use strict";

    var sidebar  = document.getElementById("sidebar");
    var overlay  = document.getElementById("navOverlay");
    var button   = document.getElementById("menuButton");
    var mobileMq = window.matchMedia("(max-width: 960px)");

    function setOpen(open) {
        if (!sidebar || !overlay || !button) { return; }
        sidebar.classList.toggle("open", open);
        overlay.classList.toggle("show", open);
        document.body.classList.toggle("nav-locked", open && mobileMq.matches);
        button.setAttribute("aria-expanded", open ? "true" : "false");
        button.setAttribute("aria-label", open ? "Close navigation menu" : "Open navigation menu");
        button.textContent = open ? "×" : "☰";
    }

    if (button) {
        button.addEventListener("click", function () {
            setOpen(!sidebar.classList.contains("open"));
        });
    }
    if (overlay) { overlay.addEventListener("click", function () { setOpen(false); }); }

    // Close the drawer after choosing a link.
    if (sidebar) {
        sidebar.querySelectorAll("a").forEach(function (link) {
            link.addEventListener("click", function () { setOpen(false); });
        });
    }

    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape" && sidebar && sidebar.classList.contains("open")) {
            setOpen(false);
            if (button) { button.focus(); }
        }
    });

    // Reset drawer state when switching to the desktop layout.
    var onChange = function () { if (!mobileMq.matches) { setOpen(false); } };
    if (mobileMq.addEventListener) { mobileMq.addEventListener("change", onChange); }
    else if (mobileMq.addListener) { mobileMq.addListener(onChange); }

    // Logout confirmation (kept from the original page).
    var logout = document.getElementById("logoutLink");
    if (logout) {
        logout.addEventListener("click", function (e) {
            if (!window.confirm("Are you sure you want to logout?")) { e.preventDefault(); }
        });
    }

    // Today's date, in the student's own time zone.
    var dateEl = document.getElementById("headerDate");
    if (dateEl) {
        try {
            dateEl.textContent = new Date().toLocaleDateString(undefined, {
                weekday: "long", month: "long", day: "numeric"
            });
        } catch (err) { dateEl.style.display = "none"; }
    }

    // Settings toggles: persisted on this device.
    var toggles = document.querySelectorAll("input[data-key]");
    var hint = document.getElementById("saveHint");
    toggles.forEach(function (input) {
        var key = input.getAttribute("data-key");
        var fallback = input.getAttribute("data-default") === "1";
        var stored = null;
        try { stored = window.localStorage.getItem(key); } catch (err) { stored = null; }
        input.checked = stored === null ? fallback : stored === "1";

        input.addEventListener("change", function () {
            var saved = true;
            try { window.localStorage.setItem(key, input.checked ? "1" : "0"); }
            catch (err) { saved = false; }
            if (hint) {
                hint.textContent = saved
                    ? "Saved on this device."
                    : "Could not save: your browser is blocking local storage.";
            }
        });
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
</body>
</html>