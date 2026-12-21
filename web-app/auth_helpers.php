
<?php
require_once __DIR__ . '/config.php';

/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION CHECK
|--------------------------------------------------------------------------
| Support common connection variable names from config.php.
*/
if (!isset($conn) || !($conn instanceof mysqli)) {
    if (isset($mysqli) && $mysqli instanceof mysqli) {
        $conn = $mysqli;
    } elseif (isset($db) && $db instanceof mysqli) {
        $conn = $db;
    }
}

if (!isset($conn) || !($conn instanceof mysqli)) {
    http_response_code(500);
    exit('Database connection error. Please check config.php.');
}

/*
|--------------------------------------------------------------------------
| SESSION
|--------------------------------------------------------------------------
*/
if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

/*
|--------------------------------------------------------------------------
| HELPER FUNCTIONS
|--------------------------------------------------------------------------
*/
function glame_h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function glame_csrf(): string {
    if (empty($_SESSION['glame_csrf'])) {
        $_SESSION['glame_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['glame_csrf'];
}

function glame_verify_csrf(): bool {
    return isset($_POST['csrf_token'], $_SESSION['glame_csrf'])
        && is_string($_POST['csrf_token'])
        && hash_equals($_SESSION['glame_csrf'], $_POST['csrf_token']);
}

/*
|--------------------------------------------------------------------------
| ROLE ACCESS VALIDATION
|--------------------------------------------------------------------------
*/
function glame_require_role(array $roles): void {
    global $conn;

    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    $role = strtolower((string)($_SESSION['user_role'] ?? ''));

    if (!in_array($role, $roles, true)) {
        http_response_code(403);
        exit('Access denied. Your account does not have permission to view this page.');
    }

    $uid = (int)$_SESSION['user_id'];

    $check = $conn->prepare("
        SELECT role, account_status
        FROM users
        WHERE id = ?
        LIMIT 1
    ");

    if (!$check) {
        http_response_code(503);
        exit('Unable to verify your account. Please try again.');
    }

    $check->bind_param('i', $uid);
    $check->execute();

    $result = $check->get_result();
    $account = $result ? $result->fetch_assoc() : null;

    $check->close();

    if (
        !$account ||
        strtolower((string)$account['role']) !== $role ||
        ($account['account_status'] ?? 'active') !== 'active'
    ) {
        $_SESSION = [];
        session_destroy();

        header('Location: login.php');
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| LOGIN SESSION
|--------------------------------------------------------------------------
*/
function glame_login_user(array $user): void {
    session_regenerate_id(true);

    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'] ?? '';
    $_SESSION['user_role'] = strtolower($user['role']);
    $_SESSION['school_name'] = $user['school_name'] ?? '';
    $_SESSION['teacher_id'] = $user['teacher_id'] ?? null;
}

/*
|--------------------------------------------------------------------------
| ROLE REDIRECTION
|--------------------------------------------------------------------------
*/
function glame_redirect_role(string $role): void {
    if ($role === 'admin') {
        header('Location: admin_invitations.php');
    } elseif ($role === 'teacher') {
        header('Location: teacher.php');
    } else {
        header('Location: index.php?page=home');
    }

    exit;
}
