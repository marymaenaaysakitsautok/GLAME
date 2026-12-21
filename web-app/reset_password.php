<?php
require_once __DIR__ . '/auth_helpers.php';
$token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
$error = '';
$success = '';
$validUserId = 0;

if ($token !== '' && preg_match('/^[a-f0-9]{64}$/', $token)) {
    $hash = hash('sha256', $token);
    $check = $conn->prepare("SELECT user_id FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1");
    if ($check) {
        $check->bind_param('s', $hash);
        $check->execute();
        $check->bind_result($foundUserId);
        if ($check->fetch()) $validUserId = (int)$foundUserId;
        $check->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    if (!glame_verify_csrf()) {
        $error = 'Your session has expired. Please refresh and try again.';
    } elseif ($validUserId < 1) {
        $error = 'This reset link is invalid, expired, or has already been used. Please request a new one.';
    } elseif (strlen($password) < 8) {
        $error = 'Your new password must contain at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'The password confirmation does not match.';
    } else {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $conn->begin_transaction();
        $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ? AND LOWER(role) = 'teacher' AND account_status = 'active'");
        $ok = false;
        if ($update) {
            $update->bind_param('si', $newHash, $validUserId);
            $ok = $update->execute() && $update->affected_rows === 1;
            $update->close();
        }
        if ($ok) {
            $mark = $conn->prepare('UPDATE password_reset_tokens SET used_at = NOW() WHERE token_hash = ? AND used_at IS NULL');
            if ($mark) {
                $mark->bind_param('s', $hash);
                $ok = $mark->execute() && $mark->affected_rows === 1;
                $mark->close();
            } else { $ok = false; }
        }
        if ($ok) { $conn->commit(); $success = 'Your password has been updated. You can now sign in using your new password.'; $validUserId = 0; }
        else { $conn->rollback(); $error = 'We could not update your password. Please request a new reset link.'; }
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Reset Password | GLAME</title><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"><style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:22px;font-family:Inter,Arial,sans-serif;color:#f8fafc;background:linear-gradient(135deg,rgba(16,43,73,.88),rgba(23,59,99,.82)),url('./Images/background.png') center/cover fixed;background-color:#173B63}.panel{width:100%;max-width:440px;padding:34px;border:1px solid rgba(220,232,242,.22);border-radius:22px;background:rgba(7,19,33,.72);box-shadow:0 25px 70px rgba(0,0,0,.3);backdrop-filter:blur(10px)}.brand{text-align:center;font-size:23px;font-weight:800;letter-spacing:2px;color:#43B5A0}.eyebrow{margin:22px 0 8px;color:#9bdccf;font-size:10px;font-weight:800;letter-spacing:1.3px;text-align:center}.panel h1{margin:0 0 10px;text-align:center;font-size:26px}.intro{margin:0 0 25px;color:#d1dce9;font-size:13px;line-height:1.7;text-align:center}.label{display:block;margin:15px 0 9px;font-size:12px;font-weight:600}.field{width:100%;height:51px;padding:0 14px;border:1px solid rgba(203,213,225,.3);border-radius:11px;background:rgba(3,12,23,.5);color:#fff;font:inherit;font-size:13px}.field:focus{outline:2px solid rgba(67,181,160,.35);border-color:#43B5A0}.submit{width:100%;height:51px;margin-top:22px;border:0;border-radius:11px;background:linear-gradient(115deg,#DCE8F2,#43B5A0);color:#071522;font-weight:800;cursor:pointer}.notice{margin:0 0 18px;padding:12px;border-radius:10px;font-size:12px;line-height:1.6}.error{border:1px solid rgba(252,165,165,.35);background:rgba(127,29,29,.25);color:#fecaca}.success{border:1px solid rgba(67,181,160,.35);background:rgba(67,181,160,.12);color:#d8fff6}.back{display:block;margin-top:22px;color:#b9f1e7;text-align:center;font-size:12px;text-decoration:none}.back:hover{text-decoration:underline}@media(max-width:420px){.panel{padding:27px 21px}}
</style></head><body><main class="panel"><div class="brand">GLAME</div><div class="eyebrow">SECURE ACCOUNT RECOVERY</div><h1>Create a new password</h1><p class="intro">Choose a new password for your GLAME teacher account.</p>
<?php if ($error !== ''): ?><div class="notice error" role="alert"><?= glame_h($error) ?></div><?php endif; ?>
<?php if ($success !== ''): ?><div class="notice success" role="status"><?= glame_h($success) ?></div><?php endif; ?>
<?php if ($validUserId > 0): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= glame_h(glame_csrf()) ?>"><input type="hidden" name="token" value="<?= glame_h($token) ?>"><label class="label" for="password">New password</label><input class="field" type="password" id="password" name="password" minlength="8" autocomplete="new-password" required><label class="label" for="confirm_password">Confirm new password</label><input class="field" type="password" id="confirm_password" name="confirm_password" minlength="8" autocomplete="new-password" required><button class="submit" type="submit">Update Password</button></form><?php elseif ($success === ''): ?><div class="notice error">This reset link is invalid, expired, or has already been used. Please request a new one.</div><?php endif; ?><a class="back" href="login.php">← Back to sign in</a></main></body></html>
