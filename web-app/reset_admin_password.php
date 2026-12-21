
<?php
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string)($_POST['password'] ?? '');

    if (strlen($password) < 12) {
        exit('Password must be at least 12 characters.');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare(
        "UPDATE users
         SET password = ?
         WHERE id = 3
         AND role = 'admin'
         AND account_status = 'active'"
    );

    if (!$stmt) {
        exit('Database error: ' . htmlspecialchars($conn->error));
    }

    $stmt->bind_param('s', $hash);

    if ($stmt->execute() && $stmt->affected_rows >= 0) {
        echo 'Administrator password reset successfully. Delete this file now.';
    } else {
        echo 'Password reset failed.';
    }

    $stmt->close();
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reset GLAME Administrator Password</title>
</head>
<body>
    <h2>Reset Administrator Password</h2>

    <form method="POST">
        <input
            type="password"
            name="password"
            placeholder="Enter new password"
            minlength="12"
            required
        >
        <button type="submit">Reset Password</button>
    </form>
</body>
</html>
