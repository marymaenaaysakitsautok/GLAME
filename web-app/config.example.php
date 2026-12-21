<?php
// Copy this file to config.php and enter your own database credentials.
if (session_status() !== PHP_SESSION_ACTIVE) {
    $isSecureSession = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isSecureSession,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

if (!isset($conn) || !($conn instanceof mysqli)) {
    mysqli_report(MYSQLI_REPORT_OFF);
    $DB_HOST = 'YOUR_DATABASE_HOST';
    $DB_USER = 'YOUR_DATABASE_USERNAME';
    $DB_PASS = 'YOUR_DATABASE_PASSWORD';
    $DB_NAME = 'YOUR_DATABASE_NAME';

    $conn = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, 3306);
    if (!$conn) {
        error_log('GLAME database connection failed: ' . mysqli_connect_error());
        http_response_code(500);
        exit('Database connection failed. Please contact the administrator.');
    }
    mysqli_set_charset($conn, 'utf8mb4');
}
