
<?php
/*
|--------------------------------------------------------------------------
| GLAME - TEACHER FORGOT PASSWORD
|--------------------------------------------------------------------------
| Automatic Gmail SMTP password recovery
| Secure token generation
| 30-minute expiration
| Single-use reset link
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/auth_helpers.php';

date_default_timezone_set('Asia/Manila');

$error = '';
$success = '';
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $emailValue = trim((string)($_POST['email'] ?? ''));

    if (!glame_verify_csrf()) {

        $error = 'Your session has expired. Please refresh and try again.';

    } elseif (
        !filter_var($emailValue, FILTER_VALIDATE_EMAIL) ||
        strlen($emailValue) > 190
    ) {

        $error = 'Please enter a valid registered email address.';

    } else {

        // Generic response for registered accounts.
        $success = 'Password reset link sent. Check your email to continue.';

        try {

            /*
            |--------------------------------------------------------------------------
            | FIND ACTIVE TEACHER ACCOUNT
            |--------------------------------------------------------------------------
            */

            $stmt = $conn->prepare("
                SELECT id, name, email
                FROM users
                WHERE email = ?
                AND LOWER(role) = 'teacher'
                AND account_status = 'active'
                LIMIT 1
            ");

            if (!$stmt) {
                throw new Exception(
                    'Teacher lookup preparation failed: ' . $conn->error
                );
            }

            $stmt->bind_param('s', $emailValue);

            if (!$stmt->execute()) {
                throw new Exception(
                    'Teacher lookup execution failed: ' . $stmt->error
                );
            }

            $stmt->bind_result(
                $teacherId,
                $teacherName,
                $teacherEmail
            );

            /*
            |--------------------------------------------------------------------------
            | CHECK IF TEACHER ACCOUNT EXISTS
            |--------------------------------------------------------------------------
            */

            if (!$stmt->fetch()) {

                $stmt->close();

                $success = '';
                $error = 'No active teacher account was found with this email address. Please check your email and try again.';

            } else {

                $teacherId = (int)$teacherId;
                $teacherName = (string)$teacherName;
                $teacherEmail = (string)$teacherEmail;

                $stmt->close();

                /*
                |--------------------------------------------------------------------------
                | REMOVE OLD UNUSED RESET TOKENS
                |--------------------------------------------------------------------------
                */

                $del = $conn->prepare("
                    DELETE FROM password_reset_tokens
                    WHERE user_id = ?
                    AND used_at IS NULL
                ");

                if (!$del) {
                    throw new Exception(
                        'Old token cleanup preparation failed: ' . $conn->error
                    );
                }

                $del->bind_param('i', $teacherId);

                if (!$del->execute()) {
                    throw new Exception(
                        'Old token cleanup failed: ' . $del->error
                    );
                }

                $del->close();

                /*
                |--------------------------------------------------------------------------
                | GENERATE SECURE RESET TOKEN
                |--------------------------------------------------------------------------
                */

                $rawToken = bin2hex(random_bytes(32));

                // Store only the hashed token in the database.
                $tokenHash = hash('sha256', $rawToken);

                // Token expires after 30 minutes.
                $expiresAt = date(
                    'Y-m-d H:i:s',
                    time() + 1800
                );

                /*
                |--------------------------------------------------------------------------
                | SAVE RESET TOKEN
                |--------------------------------------------------------------------------
                */

                $ins = $conn->prepare("
                    INSERT INTO password_reset_tokens
                    (user_id, token_hash, expires_at)
                    VALUES (?, ?, ?)
                ");

                if (!$ins) {
                    throw new Exception(
                        'Token insertion preparation failed: ' . $conn->error
                    );
                }

                $ins->bind_param(
                    'iss',
                    $teacherId,
                    $tokenHash,
                    $expiresAt
                );

                if (!$ins->execute()) {
                    throw new Exception(
                        'Token insertion failed: ' . $ins->error
                    );
                }

                $ins->close();

                /*
                |--------------------------------------------------------------------------
                | LOAD PHPMailer AND SMTP CONFIGURATION
                |--------------------------------------------------------------------------
                */

                require_once __DIR__ . '/PHPMailer/Exception.php';
                require_once __DIR__ . '/PHPMailer/PHPMailer.php';
                require_once __DIR__ . '/PHPMailer/SMTP.php';

                require_once __DIR__ . '/mail_config.php';

                /*
                |--------------------------------------------------------------------------
                | BUILD RESET LINK
                |--------------------------------------------------------------------------
                */

                $scheme = (
                    !empty($_SERVER['HTTPS']) &&
                    $_SERVER['HTTPS'] !== 'off'
                ) ? 'https' : 'http';

                $host = $_SERVER['HTTP_HOST'] ?? '';

                if ($host === '') {
                    throw new Exception('Unable to determine website hostname.');
                }

                $basePath = rtrim(
                    str_replace(
                        '\\',
                        '/',
                        dirname($_SERVER['SCRIPT_NAME'] ?? '')
                    ),
                    '/'
                );

                $resetUrl = $scheme . '://' .
                    $host .
                    $basePath .
                    '/reset_password.php?token=' .
                    urlencode($rawToken);

                /*
                |--------------------------------------------------------------------------
                | SEND PASSWORD RESET EMAIL
                |--------------------------------------------------------------------------
                */

                $mail = new PHPMailer\PHPMailer\PHPMailer(true);

                $mail->isSMTP();

                $mail->Host = GLAME_SMTP_HOST;
                $mail->SMTPAuth = true;

                $mail->Username = GLAME_SMTP_USERNAME;
                $mail->Password = GLAME_SMTP_PASSWORD;

                $mail->SMTPSecure =
                    PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;

                $mail->Port = GLAME_SMTP_PORT;

                $mail->Timeout = 20;
                $mail->CharSet = 'UTF-8';

                // Keep SMTP transcript debugging disabled.
                $mail->SMTPDebug = 0;

                $mail->setFrom(
                    GLAME_MAIL_FROM,
                    GLAME_MAIL_FROM_NAME
                );

                $mail->addAddress(
                    $teacherEmail,
                    $teacherName
                );

                $mail->isHTML(true);

                $mail->Subject = 'Reset your GLAME account password';

                $mail->addCustomHeader(
                    'X-Entity-Ref-ID',
                    'GLAME-Password-Reset'
                );

                $safeName = htmlspecialchars(
                    $teacherName,
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                );

                $safeUrl = htmlspecialchars(
                    $resetUrl,
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                );

                $mail->Body = '
                    <!doctype html>
                    <html lang="en">
                    <head>
                        <meta charset="UTF-8">
                        <meta name="viewport" content="width=device-width, initial-scale=1">
                        <title>Reset your GLAME password</title>
                    </head>
                    <body style="margin:0;padding:24px;background-color:#f3f6fa;font-family:Arial,Helvetica,sans-serif;color:#173B63;">
                        <div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e3eaf1;border-radius:12px;overflow:hidden;">
                            <div style="padding:22px 28px;background:#173B63;color:#ffffff;">
                                <div style="font-size:22px;font-weight:700;letter-spacing:1px;">GLAME</div>
                                <div style="margin-top:5px;font-size:12px;color:#dce8f2;">Teacher Account Support</div>
                            </div>

                            <div style="padding:28px;">
                                <h2 style="margin:0 0 18px;color:#173B63;font-size:22px;">Reset your password</h2>

                                <p style="margin:0 0 16px;line-height:1.6;">Hello ' . $safeName . ',</p>

                                <p style="margin:0 0 20px;line-height:1.6;color:#425466;">
                                    We received a request to reset the password for your GLAME teacher account.
                                    Use the button below to choose a new password.
                                </p>

                                <p style="margin:26px 0;text-align:center;">
                                    <a href="' . $safeUrl . '" style="display:inline-block;padding:13px 24px;background:#43B5A0;color:#071321;text-decoration:none;border-radius:8px;font-weight:700;">
                                        Reset Password
                                    </a>
                                </p>

                                <p style="margin:0 0 12px;line-height:1.6;color:#425466;">
                                    This secure link expires in <strong>30 minutes</strong> and can only be used once.
                                </p>

                                <p style="margin:0 0 12px;line-height:1.6;color:#425466;">
                                    If the button does not work, copy and paste this address into your browser:
                                </p>

                                <p style="margin:0 0 22px;line-height:1.6;word-break:break-all;font-size:12px;">
                                    <a href="' . $safeUrl . '" style="color:#176b83;">' . $safeUrl . '</a>
                                </p>

                                <div style="border-top:1px solid #e3eaf1;padding-top:18px;">
                                    <p style="margin:0;line-height:1.6;font-size:13px;color:#667085;">
                                        If you did not request a password reset, you can ignore this email.
                                        Your password will remain unchanged.
                                    </p>
                                </div>
                            </div>

                            <div style="padding:16px 28px;background:#f8fafc;color:#667085;font-size:11px;line-height:1.5;">
                                This is an automated account-security message from GLAME. Please do not reply to this email.
                            </div>
                        </div>
                    </body>
                    </html>
                ';

                $mail->AltBody =
                    "GLAME TEACHER ACCOUNT - PASSWORD RESET\n\n" .
                    "Hello $teacherName,\n\n" .
                    "We received a request to reset the password for your GLAME teacher account.\n\n" .
                    "Open this link to choose a new password:\n" .
                    "$resetUrl\n\n" .
                    "This secure link expires in 30 minutes and can only be used once.\n\n" .
                    "If you did not request a password reset, you can ignore this email. Your password will remain unchanged.\n\n" .
                    "This is an automated account-security message from GLAME.";

                // Attempt to send the email.
                $mail->send();

                error_log(
                    'GLAME SMTP SUCCESS: Email accepted by SMTP server for teacher ID ' .
                    $teacherId
                );

            } // End registered teacher account check

        } catch (Throwable $e) {

            /*
            |--------------------------------------------------------------------------
            | LOG ERROR FOR ADMINISTRATOR
            |--------------------------------------------------------------------------
            */

            error_log(
                'GLAME PASSWORD RECOVERY ERROR: ' .
                $e->getMessage()
            );

            if (isset($mail) && $mail instanceof PHPMailer\PHPMailer\PHPMailer) {

                error_log(
                    'GLAME PHPMailer ErrorInfo: ' .
                    $mail->ErrorInfo
                );
            }

            /*
            |--------------------------------------------------------------------------
            | REMOVE TOKEN IF EMAIL SENDING FAILS
            |--------------------------------------------------------------------------
            */

            if (isset($tokenHash)) {

                $cleanup = $conn->prepare("
                    DELETE FROM password_reset_tokens
                    WHERE token_hash = ?
                ");

                if ($cleanup) {
                    $cleanup->bind_param('s', $tokenHash);
                    $cleanup->execute();
                    $cleanup->close();
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Teacher Password Recovery | GLAME</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    display: grid;
    place-items: center;
    padding: 22px;
    font-family: Inter, Arial, sans-serif;
    color: #f8fafc;

    background:
        linear-gradient(
            135deg,
            rgba(16,43,73,.88),
            rgba(23,59,99,.82)
        ),
        url('./Images/background.png') center/cover fixed;

    background-color: #173B63;
}

.panel {
    width: 100%;
    max-width: 440px;
    padding: 34px;

    border: 1px solid rgba(220,232,242,.22);
    border-radius: 22px;

    background: rgba(7,19,33,.72);

    box-shadow: 0 25px 70px rgba(0,0,0,.3);

    backdrop-filter: blur(10px);
}

.brand {
    text-align: center;
    font-size: 23px;
    font-weight: 800;
    letter-spacing: 2px;
    color: #43B5A0;
}

.eyebrow {
    margin: 22px 0 8px;
    color: #9bdccf;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.3px;
    text-align: center;
}

.panel h1 {
    margin: 0 0 10px;
    text-align: center;
    font-size: 26px;
}

.intro {
    margin: 0 0 25px;
    color: #d1dce9;
    font-size: 13px;
    line-height: 1.7;
    text-align: center;
}

.label {
    display: block;
    margin: 0 0 9px;
    font-size: 12px;
    font-weight: 600;
}

.field {
    width: 100%;
    height: 51px;
    padding: 0 14px;

    border: 1px solid rgba(203,213,225,.3);
    border-radius: 11px;

    background: rgba(3,12,23,.5);
    color: #fff;

    font: inherit;
    font-size: 13px;
}

.field:focus {
    outline: 2px solid rgba(67,181,160,.35);
    border-color: #43B5A0;
}

.submit {
    width: 100%;
    height: 51px;
    margin-top: 20px;

    border: 0;
    border-radius: 11px;

    background: linear-gradient(115deg,#DCE8F2,#43B5A0);

    color: #071522;
    font-weight: 800;
    cursor: pointer;
}

.submit:hover {
    opacity: .92;
}

.notice {
    margin: 0 0 18px;
    padding: 12px;
    border-radius: 10px;
    font-size: 12px;
    line-height: 1.6;
}

.error {
    border: 1px solid rgba(252,165,165,.35);
    background: rgba(127,29,29,.25);
    color: #fecaca;
}

.success {
    border: 1px solid rgba(67,181,160,.35);
    background: rgba(67,181,160,.12);
    color: #d8fff6;
}

.back {
    display: block;
    margin-top: 22px;
    color: #b9f1e7;
    text-align: center;
    font-size: 12px;
    text-decoration: none;
}

.back:hover {
    text-decoration: underline;
}

@media(max-width:420px) {

    .panel {
        padding: 27px 21px;
    }

}

</style>

</head>

<body>

<main class="panel">

    <div class="brand">GLAME</div>

    <div class="eyebrow">
        TEACHER ACCOUNT SUPPORT
    </div>

    <h1>Forgot your password?</h1>

    <p class="intro">
        Enter the email address registered to your teacher account.
        We'll send you a secure password reset link.
    </p>

    <?php if ($error !== ''): ?>

        <div class="notice error" role="alert">
            <?= glame_h($error) ?>
        </div>

    <?php endif; ?>

    <?php if ($success !== ''): ?>

        <div class="notice success" role="status">
            <?= glame_h($success) ?>
        </div>

    <?php endif; ?>

    <form method="post" autocomplete="on">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= glame_h(glame_csrf()) ?>"
        >

        <label class="label" for="email">
            Registered teacher email
        </label>

        <input
            class="field"
            type="email"
            id="email"
            name="email"
            maxlength="190"
            autocomplete="email"
            value="<?= glame_h($emailValue) ?>"
            placeholder="Enter your registered email"
            required
        >

        <button class="submit" type="submit">
            Send Reset Link
        </button>

    </form>

    <a class="back" href="login.php">
        ← Back to sign in
    </a>

</main>

<script>
/*
|--------------------------------------------------------------------------
| PREFILL EMAIL FROM THE GLAME LOGIN PAGE
|--------------------------------------------------------------------------
*/
(function () {
    const emailField = document.getElementById('email');

    if (!emailField || emailField.value.trim() !== '') {
        return;
    }

    try {
        const savedEmail = sessionStorage.getItem('glame_forgot_email');

        if (savedEmail) {
            emailField.value = savedEmail;
            sessionStorage.removeItem('glame_forgot_email');
        }
    } catch (error) {
        // The form remains usable if browser storage is unavailable.
    }
})();
</script>

</body>
</html>
