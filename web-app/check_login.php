<?php
/**
 * Shared MeasureMate login/session guard.
 * This file checks the session created by login.php; it does not redirect
 * unauthenticated visitors to index.php, which would create a redirect loop.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    $isSecureSession = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$isSecureSession,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}

// Normalize the existing session names used by the application.
if (!isset($_SESSION['user_id']) && isset($_SESSION['id'])) {
    $_SESSION['user_id'] = $_SESSION['id'];
}
if (!isset($_SESSION['user_role']) && isset($_SESSION['role'])) {
    $_SESSION['user_role'] = strtolower(trim((string) $_SESSION['role']));
}
if (isset($_SESSION['user_role'])) {
    $_SESSION['user_role'] = strtolower(trim((string) $_SESSION['user_role']));
}
if (!isset($_SESSION['user_name']) && isset($_SESSION['name'])) {
    $_SESSION['user_name'] = (string) $_SESSION['name'];
}
if (!isset($_SESSION['user_email']) && isset($_SESSION['email'])) {
    $_SESSION['user_email'] = (string) $_SESSION['email'];
}

// A valid login must have a user ID. Return directly to the login form if not.
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Direct URLs for student learning pages are student-only, even if a user
// bypasses the student dashboard navigation.
$glameStudentOnlyPages = ['activities.php','games.php','games-weekly-locked.php','investigate.php','lessons.php','measure.php','progress.php','profile.php'];
$currentScript = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
if (in_array($currentScript, $glameStudentOnlyPages, true) && strtolower((string)($_SESSION['user_role'] ?? '')) !== 'student') {
    http_response_code(403);
    exit('Access denied. This learning page is available to student accounts only.');
}
