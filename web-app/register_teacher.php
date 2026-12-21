
<?php
/* =========================================================
   GLAME - TEACHER REGISTRATION
   Individual Teacher PIN Registration
   Username = Complete Email Address
========================================================= */

date_default_timezone_set('Asia/Manila');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once __DIR__ . '/auth_helpers.php';

if (!empty($_SESSION['user_id'])) {
    glame_redirect_role(strtolower($_SESSION['user_role'] ?? 'student'));
}

$error = '';

$name        = trim((string)($_POST['name'] ?? ''));
$school      = trim((string)($_POST['school_name'] ?? ''));
$email       = strtolower(trim((string)($_POST['email'] ?? '')));

/* USERNAME IS THE COMPLETE EMAIL ADDRESS */
$username    = $email;

$pass        = (string)($_POST['password'] ?? '');
$confirm     = (string)($_POST['confirm_password'] ?? '');
$pin         = trim((string)($_POST['teacher_pin'] ?? ''));
$confirmPin  = trim((string)($_POST['confirm_teacher_pin'] ?? ''));
$code        = strtoupper(trim((string)($_POST['invitation_code'] ?? '')));

/* =========================================================
   PROCESS REGISTRATION
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!glame_verify_csrf()) {
        $error = 'Your session expired. Please refresh the page and try again.';

    } elseif ($name === '') {
        $error = 'Please enter your full name.';

    } elseif ($school === '') {
        $error = 'Please enter your school name.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';

    } elseif (
        strlen($email) > 190
    ) {
        $error = 'Your email address is too long.';

    } elseif (
        strlen($pass) < 8 ||
        !preg_match('/[A-Z]/', $pass) ||
        !preg_match('/[a-z]/', $pass) ||
        !preg_match('/[0-9]/', $pass)
    ) {
        $error = 'Password must be at least 8 characters and contain one uppercase letter, one lowercase letter, and one number.';

    } elseif ($pass !== $confirm) {
        $error = 'Your passwords do not match.';

    } elseif (!preg_match('/\A[0-9]{4}\z/', $pin)) {
        $error = 'Your Teacher PIN must contain exactly 4 digits.';

    } elseif ($pin !== $confirmPin) {
        $error = 'Your Teacher PIN and confirmation PIN do not match.';

    } elseif ($code === '') {
        $error = 'Please enter your teacher invitation code.';

    } elseif (!isset($conn) || !($conn instanceof mysqli)) {
        $error = 'Database connection is unavailable. Please check config.php.';

    } else {

        $transactionStarted = false;

        try {

            $conn->begin_transaction();
            $transactionStarted = true;

            /* VERIFY INVITATION CODE */
            $codeHash = hash('sha256', $code);

            $stmt = $conn->prepare("
                SELECT id, school_name, expires_at, used_at, revoked_at
                FROM teacher_invitation_codes
                WHERE code_hash = ?
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->bind_param('s', $codeHash);
            $stmt->execute();

            $invitation = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$invitation) {
                throw new Exception(
                    'Invalid invitation code. Please check your code.'
                );
            }

            if ($invitation['used_at'] !== null) {
                throw new Exception(
                    'This invitation code has already been used.'
                );
            }

            if ($invitation['revoked_at'] !== null) {
                throw new Exception(
                    'This invitation code has been revoked. Request a new one.'
                );
            }

            if (
                $invitation['expires_at'] !== null &&
                strtotime($invitation['expires_at']) < time()
            ) {
                throw new Exception(
                    'This invitation code has expired. Request a new one.'
                );
            }

            /* CHECK SCHOOL NAME */
            if (
                !empty($invitation['school_name']) &&
                strcasecmp(
                    trim($invitation['school_name']),
                    $school
                ) !== 0
            ) {
                throw new Exception(
                    'The school name does not match the school assigned to this invitation code.'
                );
            }

            /* CHECK DUPLICATE EMAIL OR USERNAME */
            $stmt = $conn->prepare("
                SELECT id
                FROM users
                WHERE LOWER(email) = LOWER(?)
                   OR LOWER(username) = LOWER(?)
                LIMIT 1
            ");

            $stmt->bind_param('ss', $email, $username);
            $stmt->execute();

            $existingUser = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($existingUser) {
                throw new Exception(
                    'That email address is already registered. Please use another email address.'
                );
            }

            /* HASH PASSWORD AND TEACHER PIN */
            $passwordHash = password_hash($pass, PASSWORD_DEFAULT);
            $teacherPinHash = password_hash($pin, PASSWORD_DEFAULT);

            if (!$passwordHash || !$teacherPinHash) {
                throw new Exception(
                    'Unable to secure your password or Teacher PIN. Please try again.'
                );
            }

            /* CREATE TEACHER ACCOUNT */
            $stmt = $conn->prepare("
                INSERT INTO users
                (
                    name,
                    email,
                    username,
                    password,
                    role,
                    school_name,
                    teacher_pin_hash
                )
                VALUES (?, ?, ?, ?, 'teacher', ?, ?)
            ");

            $stmt->bind_param(
                'ssssss',
                $name,
                $email,
                $username,
                $passwordHash,
                $school,
                $teacherPinHash
            );

            $stmt->execute();

            $teacherId = (int)$conn->insert_id;
            $stmt->close();

            if ($teacherId <= 0) {
                throw new Exception(
                    'Unable to create the teacher account.'
                );
            }

            /* MARK INVITATION AS USED */
            $invitationId = (int)$invitation['id'];

            $stmt = $conn->prepare("
                UPDATE teacher_invitation_codes
                SET used_at = NOW(),
                    redeemed_by = ?
                WHERE id = ?
                  AND used_at IS NULL
                  AND revoked_at IS NULL
            ");

            $stmt->bind_param(
                'ii',
                $teacherId,
                $invitationId
            );

            $stmt->execute();

            $updatedRows = $stmt->affected_rows;
            $stmt->close();

            if ($updatedRows !== 1) {
                throw new Exception(
                    'The invitation code could not be redeemed. Please request another code.'
                );
            }

            /* COMMIT REGISTRATION */
            $conn->commit();
            $transactionStarted = false;

            /* AUTOMATIC LOGIN */
            $user = [
                'id' => $teacherId,
                'name' => $name,
                'email' => $email,
                'role' => 'teacher',
                'school_name' => $school
            ];

            glame_login_user($user);

            glame_redirect_role('teacher');
            exit;

        } catch (Throwable $e) {

            if ($transactionStarted) {
                try {
                    $conn->rollback();
                } catch (Throwable $rollbackError) {
                    error_log($rollbackError->getMessage());
                }
            }

            error_log(
                'GLAME Teacher Registration Error: ' .
                $e->getMessage()
            );

            $error = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Teacher Registration | GLAME</title>

<link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
>

<style>

:root {
    --bg-dark: #173B63;
    --panel-dark: #102B49;
    --primary: #43B5A0;
    --primary-light: #DCE8F2;

    --glame-blue: #0878D1;
    --glame-orange: #FFAA00;
    --glame-red: #F3263E;
    --glame-green: #00C878;
    --glame-purple: #9639F5;

    --text-main: #F8FAFC;
    --text-muted: #A8B7C9;

    --glame-muted: rgba(224, 234, 245, 0.82);
    --glame-border: rgba(220, 232, 242, 0.18);
}

* {
    box-sizing: border-box;
}

html {
    min-height: 100%;
    background: var(--bg-dark);
}

body {
    margin: 0;
    min-height: 100vh;
    padding: 32px 18px;

    display: grid;
    place-items: center;

    color: var(--text-main);
    font-family: Inter, Arial, sans-serif;

    background:
        linear-gradient(
            135deg,
            rgba(16, 43, 73, 0.48),
            rgba(23, 59, 99, 0.35),
            rgba(16, 43, 73, 0.48)
        ),
        url("./Images/background.png") center center / cover no-repeat fixed;
}

/* REGISTRATION CARD */

.card {
    width: min(720px, 100%);
    padding: clamp(26px, 5vw, 42px);

    border: 1px solid var(--glame-border);
    border-radius: 24px;

    color: var(--text-main);

    background:
        linear-gradient(
            155deg,
            rgba(16, 43, 73, 0.96),
            rgba(10, 31, 53, 0.96)
        );

    box-shadow:
        0 30px 90px rgba(0, 0, 0, 0.38),
        0 8px 24px rgba(0, 0, 0, 0.18),
        inset 0 1px 0 rgba(255, 255, 255, 0.07);

    backdrop-filter: blur(18px);
    -webkit-backdrop-filter: blur(18px);
}

/* BRANDING */

.brand {
    display: flex;
    align-items: center;
    gap: 13px;

    width: fit-content;
    padding: 0;

    color: var(--primary-light);
    background: transparent;
}

.brand-logo {
    width: 56px;
    height: 56px;
    flex: 0 0 56px;

    display: flex;
    align-items: center;
    justify-content: center;

    border: 1px solid rgba(255, 255, 255, 0.19);
    border-radius: 16px;

    background: rgba(255, 255, 255, 0.10);

    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.16);
}

.brand-logo img {
    display: block;
    width: 43px;
    height: 43px;
    object-fit: contain;
}

.brand-text {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.brand-name {
    display: inline-block;

    font-size: 25px;
    font-weight: 800;
    letter-spacing: 1.8px;
    line-height: 1.2;
}

.brand-name .letter-g { color: #0878D1; }
.brand-name .letter-l { color: #FFAA00; }
.brand-name .letter-a { color: #F3263E; }
.brand-name .letter-m { color: #00C878; }
.brand-name .letter-e { color: #9639F5; }

.brand-caption {
    color: #C0D3E5;
    font-size: 10px;
    font-weight: 600;
    letter-spacing: 1.4px;
}

/* PAGE TEXT */

h1 {
    margin: 25px 0 8px;

    color: #FFFFFF;
    font-size: clamp(25px, 4vw, 30px);
    line-height: 1.2;
    letter-spacing: -0.7px;
}

.muted {
    max-width: 570px;
    margin: 0 0 27px;

    color: var(--glame-muted);
    font-size: 13px;
    line-height: 1.7;
}

/* FORM */

.grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0 16px;
}

.field {
    min-width: 0;
    margin-bottom: 17px;
}

.wide {
    grid-column: 1 / -1;
}

label {
    display: block;
    margin-bottom: 8px;

    color: #F3F7FC;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.15px;
}

/* INPUTS */

input {
    display: block;
    width: 100%;
    min-height: 48px;
    padding: 12px 14px;

    border: 1px solid rgba(203, 213, 225, 0.25);
    border-radius: 11px;

    outline: none;

    color: #FFFFFF;
    background: rgba(3, 12, 23, 0.34);

    font-family: inherit;
    font-size: 13px;

    transition:
        border-color 160ms ease,
        box-shadow 160ms ease,
        background 160ms ease;
}

input::placeholder {
    color: rgba(224, 234, 245, 0.45);
}

input:hover {
    border-color: rgba(67, 181, 160, 0.55);
}

input:focus {
    border-color: var(--primary);
    outline: none;

    background: rgba(3, 12, 23, 0.52);

    box-shadow: 0 0 0 4px rgba(67, 181, 160, 0.13);
}

input[readonly] {
    cursor: default;
    color: #B9F1E7;
    border-color: rgba(67, 181, 160, 0.35);
    background: rgba(67, 181, 160, 0.08);
}

input:-webkit-autofill,
input:-webkit-autofill:hover,
input:-webkit-autofill:focus {
    -webkit-text-fill-color: #FFFFFF;
    box-shadow: 0 0 0 1000px #102B49 inset;
    transition: background-color 9999s ease-in-out 0s;
}

/* PASSWORD AND PIN VISIBILITY */

.input-with-toggle {
    position: relative;
    width: 100%;
}

.input-with-toggle input {
    padding-right: 48px;
}

.toggle-password {
    position: absolute;
    top: 50%;
    right: 13px;
    transform: translateY(-50%);

    display: flex;
    align-items: center;
    justify-content: center;

    width: 27px;
    height: 27px;
    padding: 0;

    border: none;
    border-radius: 6px;

    color: #A8B7C9;
    background: transparent;

    cursor: pointer;
    transition: color 160ms ease, background 160ms ease;
}

.toggle-password:hover {
    color: #43B5A0;
    background: rgba(67, 181, 160, 0.12);
    transform: translateY(-50%);
    box-shadow: none;
}

.toggle-password:focus-visible {
    outline: 2px solid #43B5A0;
    outline-offset: 2px;
}

.toggle-password svg {
    width: 19px;
    height: 19px;
    stroke: currentColor;
    fill: none;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

/* HELP TEXT */

.password-help {
    margin-top: 10px;
    padding: 13px 14px;

    border: 1px solid rgba(67, 181, 160, 0.22);
    border-radius: 11px;

    color: rgba(224, 234, 245, 0.82);
    background: rgba(67, 181, 160, 0.075);

    font-size: 11px;
    line-height: 1.75;
}

.password-help strong {
    display: block;
    margin-bottom: 4px;

    color: #B9F1E7;
    font-size: 12px;
}

.password-rules {
    margin: 5px 0 0;
    padding-left: 18px;
}

.password-rules li {
    padding-left: 2px;
}

/* ERROR MESSAGE */

.error {
    margin: 0 0 20px;
    padding: 13px 15px;

    border: 1px solid rgba(248, 113, 113, 0.35);
    border-left: 3px solid #F87171;
    border-radius: 11px;

    color: #FFE1E3;
    background: rgba(127, 29, 29, 0.24);

    font-size: 12px;
    line-height: 1.6;
}

/* SUBMIT BUTTON */

.submit-button {
    display: block;
    width: 100%;
    min-height: 52px;

    margin-top: 5px;
    padding: 14px 18px;

    border: 1px solid rgba(220, 232, 242, 0.28);
    border-radius: 12px;

    color: #102B49;

    background:
        linear-gradient(
            115deg,
            #DCE8F2 0%,
            #9BDCCF 48%,
            #43B5A0 100%
        );

    box-shadow:
        0 10px 24px rgba(16, 111, 102, 0.19),
        inset 0 1px 0 rgba(255, 255, 255, 0.38);

    font-family: inherit;
    font-size: 13px;
    font-weight: 800;
    letter-spacing: 0.1px;

    cursor: pointer;

    transition:
        transform 160ms ease,
        box-shadow 160ms ease,
        filter 160ms ease;
}

.submit-button:hover {
    transform: translateY(-1px);
    filter: brightness(1.035);

    box-shadow:
        0 14px 28px rgba(16, 111, 102, 0.25),
        inset 0 1px 0 rgba(255, 255, 255, 0.42);
}

.submit-button:focus-visible,
.back a:focus-visible {
    outline: 3px solid rgba(67, 181, 160, 0.55);
    outline-offset: 3px;
}

.submit-button:active {
    transform: translateY(0);
}

/* BACK TO LOGIN */

.back {
    margin-top: 23px;

    color: var(--glame-muted);
    font-size: 12px;
    text-align: center;
}

.back a {
    color: #B9F1E7;
    font-weight: 700;
    text-decoration: none;

    transition: color 150ms ease;
}

.back a:hover {
    color: #FFFFFF;
    text-decoration: underline;
    text-underline-offset: 3px;
}

/* RESPONSIVE */

@media (max-width: 600px) {

    body {
        padding: 18px 12px;
        background-attachment: scroll;
    }

    .card {
        padding: 25px 20px;
        border-radius: 20px;
    }

    .brand-logo {
        width: 52px;
        height: 52px;
        flex-basis: 52px;
    }

    .brand-logo img {
        width: 40px;
        height: 40px;
    }

    .grid {
        grid-template-columns: 1fr;
    }

    .wide {
        grid-column: auto;
    }

    h1 {
        margin-top: 22px;
    }

    .field {
        margin-bottom: 15px;
    }
}

@media (prefers-reduced-motion: reduce) {

    *,
    *::before,
    *::after {
        scroll-behavior: auto !important;
        transition-duration: 0.01ms !important;
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
    }
}

</style>

</head>

<body>

<main class="card">

    <!-- GLAME BRAND -->
    <div class="brand">

        <div class="brand-logo">
            <img src="./G-logo.png" alt="GLAME logo">
        </div>

        <div class="brand-text">

            <div class="brand-name">
                <span class="letter-g">G</span><span class="letter-l">L</span><span class="letter-a">A</span><span class="letter-m">M</span><span class="letter-e">E</span>
            </div>

            <div class="brand-caption">
                Learning System
            </div>

        </div>

    </div>

    <h1>Teacher Registration</h1>

    <p class="muted">
        Register your teacher account to access the GLAME Learning System.
        Enter your details, create your personal Teacher PIN, and provide
        the invitation code given by your administrator.
    </p>

    <?php if ($error !== ''): ?>

        <div class="error">
            <?= glame_h($error) ?>
        </div>

    <?php endif; ?>

    <form method="POST" action="">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= glame_h(glame_csrf()) ?>"
        >

        <div class="grid">

            <!-- FULL NAME -->
            <div class="field wide">

                <label for="name">Full Name</label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    required
                    placeholder="Enter your Full Name"
                    maxlength="100"
                    value="<?= glame_h($name) ?>"
                    autocomplete="name"
                >

            </div>

            <!-- SCHOOL NAME -->
            <div class="field wide">

                <label for="school_name">School Name</label>

                <input
                    type="text"
                    id="school_name"
                    name="school_name"
                    required
                    placeholder="Enter your School Name"
                    maxlength="180"
                    value="<?= glame_h($school) ?>"
                    autocomplete="organization"
                >

            </div>

            <!-- EMAIL -->
            <div class="field">

                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    required
                    placeholder="Sample@gmail.com"
                    maxlength="190"
                    value="<?= glame_h($email) ?>"
                    autocomplete="email"
                >

            </div>

            <!-- USERNAME -->
            <div class="field">

                <label for="username">Username</label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Automatically generated from your email"
                    maxlength="190"
                    value="<?= glame_h($email) ?>"
                    autocomplete="username"
                    readonly
                >

                <div class="password-help">
                    Your complete email address will automatically become
                    your username, including the email domain.
                    You cannot manually edit it.
                </div>

            </div>

            <!-- PASSWORD -->
            <div class="field">

                <label for="password">Password</label>

                <div class="input-with-toggle">

                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        placeholder="Enter your password"
                        minlength="8"
                        autocomplete="new-password"
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        data-toggle="password"
                        aria-label="Show password"
                        aria-pressed="false"
                    >
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>

                </div>

                <div class="password-help">

                    <strong>Password Requirements</strong>

                    Your password must contain:

                    <ul class="password-rules">
                        <li>At least 8 characters</li>
                        <li>At least one uppercase letter (A–Z)</li>
                        <li>At least one lowercase letter (a–z)</li>
                        <li>At least one number (0–9)</li>
                        <li>Sample password: Teacher1234</li>
                    </ul>

                </div>

            </div>

            <!-- CONFIRM PASSWORD -->
            <div class="field">

                <label for="confirm_password">Confirm Password</label>

                <div class="input-with-toggle">

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        required
                        placeholder="Confirm your password"
                        minlength="8"
                        autocomplete="new-password"
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        data-toggle="confirm_password"
                        aria-label="Show confirmation password"
                        aria-pressed="false"
                    >
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>

                </div>

            </div>

            <!-- CREATE TEACHER PIN -->
            <div class="field">

                <label for="teacher_pin">Create Teacher PIN</label>

                <div class="input-with-toggle">

                    <input
                        type="password"
                        id="teacher_pin"
                        name="teacher_pin"
                        required
                        placeholder="Create your 4-digit PIN"
                        inputmode="numeric"
                        pattern="[0-9]{4}"
                        minlength="4"
                        maxlength="4"
                        autocomplete="new-password"
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        data-toggle="teacher_pin"
                        aria-label="Show Teacher PIN"
                        aria-pressed="false"
                    >
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>

                </div>

                <div class="password-help">

                    <strong>Your Personal Teacher PIN</strong>

                    Create your own 4-digit PIN. You will use this PIN
                    to unlock your teacher dashboard.

                    <br>
                    Keep your PIN private and do not share it with others.

                </div>

            </div>

            <!-- CONFIRM TEACHER PIN -->
            <div class="field">

                <label for="confirm_teacher_pin">Confirm Teacher PIN</label>

                <div class="input-with-toggle">

                    <input
                        type="password"
                        id="confirm_teacher_pin"
                        name="confirm_teacher_pin"
                        required
                        placeholder="Re-enter your 4-digit PIN"
                        inputmode="numeric"
                        pattern="[0-9]{4}"
                        minlength="4"
                        maxlength="4"
                        autocomplete="new-password"
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        data-toggle="confirm_teacher_pin"
                        aria-label="Show confirmation PIN"
                        aria-pressed="false"
                    >
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>

                </div>

            </div>

            <!-- INVITATION CODE -->
            <div class="field wide">

                <label for="invitation_code">Teacher Invitation Code</label>

                <input
                    type="text"
                    id="invitation_code"
                    name="invitation_code"
                    required
                    placeholder="Enter your invitation code"
                    maxlength="80"
                    autocomplete="off"
                    value=""
                >

            </div>

        </div>

        <button type="submit" class="submit-button">
            Create Teacher Account
        </button>

    </form>

    <div class="back">
        <a href="login.php">Back to Sign In</a>
    </div>

</main>

<script>

/* =========================================================
   SHOW / HIDE PASSWORD AND TEACHER PIN
========================================================= */

document.querySelectorAll('.toggle-password').forEach(function(button) {

    button.addEventListener('click', function() {

        const input = document.getElementById(
            this.getAttribute('data-toggle')
        );

        if (!input) return;

        const isVisible = input.type === 'text';

        input.type = isVisible ? 'password' : 'text';

        this.setAttribute('aria-pressed', String(!isVisible));

        this.setAttribute(
            'aria-label',
            isVisible ? 'Show password or PIN' : 'Hide password or PIN'
        );

        this.innerHTML = isVisible
            ? `<svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                <circle cx="12" cy="12" r="3"/>
               </svg>`
            : `<svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="m3 3 18 18"/>
                <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                <path d="M9.9 5.2A11 11 0 0 1 12 5c6.5 0 10 7 10 7a15 15 0 0 1-3.1 3.8"/>
                <path d="M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7c1.2 0 2.3-.2 3.3-.6"/>
               </svg>`;

    });

});


/* =========================================================
   AUTOMATIC USERNAME
   Complete email address becomes the username.
========================================================= */

const emailInput = document.getElementById('email');
const usernameInput = document.getElementById('username');

function updateUsername() {

    usernameInput.value = emailInput.value.trim().toLowerCase();

}

// Update username whenever email changes
emailInput.addEventListener('input', updateUsername);

// Generate username when page loads
updateUsername();

// Prevent manual editing
usernameInput.setAttribute('readonly', true);


/* =========================================================
   TEACHER PIN INPUT
========================================================= */

const pinFields = [
    document.getElementById('teacher_pin'),
    document.getElementById('confirm_teacher_pin')
];

pinFields.forEach(function(field) {

    field.addEventListener('input', function() {

        this.value = this.value
            .replace(/[^0-9]/g, '')
            .slice(0, 4);

    });

});


/* =========================================================
   FORM SUBMISSION VALIDATION
   Teacher PIN confirmation
========================================================= */

document.querySelector('form').addEventListener('submit', function(event) {

    const email = emailInput.value.trim().toLowerCase();

    if (!email) {

        event.preventDefault();

        alert('Please enter your email address.');

        emailInput.focus();

        return;
    }

    // Ensure the displayed username matches the email
    usernameInput.value = email;

    const pin = document.getElementById('teacher_pin').value;
    const confirmPin = document.getElementById('confirm_teacher_pin').value;

    if (!/^[0-9]{4}$/.test(pin)) {

        event.preventDefault();

        alert('Your Teacher PIN must contain exactly 4 digits.');

        return;
    }

    if (pin !== confirmPin) {

        event.preventDefault();

        alert('Your Teacher PIN and confirmation PIN do not match.');

    }

});

</script>

</body>
</html>
