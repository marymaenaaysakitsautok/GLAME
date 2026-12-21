<?php
declare(strict_types=1);

require_once __DIR__ . '/auth_helpers.php';
glame_require_role(['admin']);

mysqli_report(MYSQLI_REPORT_OFF);

$msg = '';
$err = '';
$generatedCode = '';
$generatedSchool = '';
$generatedExpiry = '';

if (!isset($conn) || !($conn instanceof mysqli)) {
    $err = 'The database service is temporarily unavailable. Please try again later.';
}

/**
 * Return a safe, display-ready date.
 */
function glame_format_admin_date(?string $value): string
{
    if (!$value) {
        return '—';
    }

    $timestamp = strtotime($value);
    return $timestamp === false ? $value : date('M j, Y · g:i A', $timestamp);
}

/**
 * Determine invitation status using the existing invitation table fields.
 */
function glame_invitation_status(array $row): string
{
    if (!empty($row['revoked_at'])) {
        return 'Revoked';
    }

    if (!empty($row['used_at'])) {
        return 'Used';
    }

    if (!empty($row['expires_at']) && strtotime((string)$row['expires_at']) < time()) {
        return 'Expired';
    }

    return 'Unused';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $err === '') {
    if (!glame_verify_csrf()) {
        $err = 'Your session has expired. Refresh the page and try again.';
    } elseif (isset($_POST['generate'])) {
        $school = trim((string)($_POST['school_name'] ?? ''));
        $expiresInput = trim((string)($_POST['expires_at'] ?? ''));

        if (mb_strlen($school) > 180) {
            $err = 'School name must not exceed 180 characters.';
        } else {
            $expiration = null;

            if ($expiresInput !== '') {
                $date = DateTime::createFromFormat('Y-m-d\TH:i', $expiresInput);
                $dateErrors = DateTime::getLastErrors();

                if (
                    !$date ||
                    ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
                ) {
                    $err = 'Enter a valid expiration date and time.';
                } else {
                    $expiration = $date->format('Y-m-d H:i:s');
                }
            }

            if ($err === '') {
                $adminId = (int)($_SESSION['user_id'] ?? 0);

                if ($adminId <= 0) {
                    $err = 'Your administrator session is invalid. Please sign in again.';
                } else {
                    $insert = $conn->prepare(
                        'INSERT INTO teacher_invitation_codes
                            (code_hash, school_name, expires_at, created_by)
                         VALUES (?, ?, ?, ?)'
                    );

                    $check = $conn->prepare(
                        'SELECT id FROM teacher_invitation_codes WHERE code_hash = ? LIMIT 1'
                    );

                    if (!$insert || !$check) {
                        $err = 'Unable to prepare invitation generation. Please try again.';
                    } else {
                        $created = false;

                        // Retry if an extremely unlikely hash collision is found.
                        for ($attempt = 0; $attempt < 5; $attempt++) {
                            try {
                                $rawCode = 'GLM-' . strtoupper(bin2hex(random_bytes(5)));
                            } catch (Throwable $exception) {
                                $rawCode = '';
                            }

                            if ($rawCode === '') {
                                break;
                            }

                            $codeHash = hash('sha256', $rawCode);
                            $check->bind_param('s', $codeHash);

                            if (!$check->execute()) {
                                break;
                            }

                            $checkResult = $check->get_result();
                            if ($checkResult && $checkResult->num_rows > 0) {
                                continue;
                            }

                            $schoolValue = $school;
                            $expirationValue = $expiration;
                            $insert->bind_param('sssi', $codeHash, $schoolValue, $expirationValue, $adminId);

                            if ($insert->execute()) {
                                $generatedCode = $rawCode;
                                $generatedSchool = $school !== '' ? $school : 'Any school';
                                $generatedExpiry = $expiration !== null
                                    ? glame_format_admin_date($expiration)
                                    : 'No expiration';
                                $msg = 'Invitation code generated successfully. Copy it now; it will not be shown again.';
                                $created = true;
                                break;
                            }

                            // A duplicate-key race can safely retry with a new random code.
                            if ((int)$conn->errno !== 1062) {
                                break;
                            }
                        }

                        if (!$created && $err === '') {
                            $err = 'Could not generate an invitation code. Please try again.';
                        }

                        $check->close();
                        $insert->close();
                    }
                }
            }
        }
    } elseif (isset($_POST['toggle_teacher'])) {
        $teacherId = filter_var($_POST['teacher_id'] ?? null, FILTER_VALIDATE_INT);
        $requestedStatus = (string)($_POST['new_status'] ?? '');

        if (!$teacherId || $teacherId <= 0 || !in_array($requestedStatus, ['active', 'disabled'], true)) {
            $err = 'Invalid teacher account request.';
        } else {
            $stmt = $conn->prepare(
                "UPDATE users
                 SET account_status = ?
                 WHERE id = ? AND LOWER(role) = 'teacher'"
            );

            if (!$stmt) {
                $err = 'Unable to update the teacher account. Please try again.';
            } else {
                $stmt->bind_param('si', $requestedStatus, $teacherId);

                if ($stmt->execute()) {
                    if ($stmt->affected_rows > 0) {
                        $msg = $requestedStatus === 'active'
                            ? 'Teacher account enabled successfully.'
                            : 'Teacher account disabled successfully.';
                    } else {
                        // Distinguish an unchanged status from a missing/non-teacher account.
                        $verify = $conn->prepare(
                            "SELECT id FROM users
                             WHERE id = ? AND LOWER(role) = 'teacher' LIMIT 1"
                        );

                        if ($verify) {
                            $verify->bind_param('i', $teacherId);
                            $verify->execute();
                            $verifyResult = $verify->get_result();
                            $msg = ($verifyResult && $verifyResult->num_rows > 0)
                                ? 'The teacher account already has that status.'
                                : 'Teacher account was not found.';
                            $verify->close();
                        } else {
                            $err = 'Unable to verify the teacher account status.';
                        }
                    }
                } else {
                    $err = 'Could not update the teacher account. Please try again.';
                }

                $stmt->close();
            }
        }
    } elseif (isset($_POST['revoke'])) {
        $inviteId = filter_var($_POST['invite_id'] ?? null, FILTER_VALIDATE_INT);

        if (!$inviteId || $inviteId <= 0) {
            $err = 'Invalid invitation code request.';
        } else {
            $stmt = $conn->prepare(
                'UPDATE teacher_invitation_codes
                 SET revoked_at = NOW()
                 WHERE id = ?
                   AND used_at IS NULL
                   AND revoked_at IS NULL
                   AND (expires_at IS NULL OR expires_at >= NOW())'
            );

            if (!$stmt) {
                $err = 'Unable to revoke the invitation code. Please try again.';
            } else {
                $stmt->bind_param('i', $inviteId);

                if ($stmt->execute()) {
                    $msg = $stmt->affected_rows > 0
                        ? 'Unused invitation code revoked successfully.'
                        : 'This code could not be revoked. It may already be used, expired, or revoked.';
                } else {
                    $err = 'Could not revoke the invitation code. Please try again.';
                }

                $stmt->close();
            }
        }
    }
}

$invitationRows = false;
$teacherRows = false;

if (isset($conn) && $conn instanceof mysqli) {
    // Use single-row lookups for related user details so a join cannot
    // multiply invitation rows if the users table contains unexpected duplicates.
    $invitationRows = $conn->query(
        "SELECT
            c.id,
            c.school_name,
            c.expires_at,
            c.created_at,
            c.used_at,
            c.revoked_at,
            (SELECT u.name FROM users u WHERE u.id = c.redeemed_by LIMIT 1) AS redeemed_name,
            (SELECT u.email FROM users u WHERE u.id = c.redeemed_by LIMIT 1) AS redeemed_email,
            (SELECT a.name FROM users a WHERE a.id = c.created_by LIMIT 1) AS creator_name
         FROM teacher_invitation_codes c
         ORDER BY c.id DESC"
    );

    $teacherRows = $conn->query(
        "SELECT id, name, email, school_name, created_at, account_status
         FROM users
         WHERE LOWER(role) = 'teacher'
         ORDER BY id DESC"
    );

    if (!$invitationRows || !$teacherRows) {
        $err = $err !== ''
            ? $err
            : 'Some management records could not be loaded. Please refresh the page or check the database connection.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#173B63">
    <title>Teacher Management | GLAME Administrator</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        :root {
            --bg-dark: #173B63;
            --panel-dark: #102B49;
            --primary: #43B5A0;
            --primary-light: #DCE8F2;
            --text-main: #F8FAFC;
            --text-muted: #A8B7C9;
            --border: rgba(255, 255, 255, 0.14);
            --surface: rgba(7, 19, 33, 0.55);
            --surface-soft: rgba(16, 43, 73, 0.78);
            --glame-blue: #0878D1;
            --glame-orange: #FFAA00;
            --glame-red: #F3263E;
            --glame-green: #00C878;
            --glame-purple: #9639F5;
        }

        * { box-sizing: border-box; }

        html { min-height: 100%; }

        body {
            min-height: 100vh;
            margin: 0;
            padding: 28px 20px 44px;
            color: var(--text-main);
            font-family: "Inter", Arial, sans-serif;
            background:
                radial-gradient(circle at 12% 8%, rgba(67, 181, 160, .14), transparent 30%),
                radial-gradient(circle at 88% 80%, rgba(8, 120, 209, .17), transparent 34%),
                linear-gradient(135deg, rgba(8, 24, 42, .62), rgba(16, 43, 73, .42)),
                url("./Images/background.png") center center / cover no-repeat fixed;
            background-color: var(--bg-dark);
        }

        button, input { font: inherit; }
        button, a { -webkit-tap-highlight-color: transparent; }
        a { color: inherit; text-decoration: none; }

        .page-shell {
            width: 100%;
            max-width: 1440px;
            margin: 0 auto;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 30px;
            padding: 17px 21px;
            border: 1px solid var(--border);
            border-radius: 20px;
            background: rgba(7, 19, 33, .58);
            box-shadow: 0 18px 48px rgba(0, 0, 0, .20), inset 0 1px 0 rgba(255,255,255,.06);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }

        .brand-logo {
            width: 54px;
            height: 54px;
            flex: 0 0 54px;
            display: grid;
            place-items: center;
            border: 1px solid rgba(220,232,242,.24);
            border-radius: 15px;
            background: rgba(220,232,242,.10);
            box-shadow: 0 8px 24px rgba(0,0,0,.18), inset 0 1px 0 rgba(255,255,255,.10);
        }

        .brand-logo img {
            display: block;
            width: 42px;
            height: 42px;
            object-fit: contain;
        }

        .brand-name {
            font-size: 24px;
            font-weight: 800;
            letter-spacing: 1.8px;
            line-height: 1.15;
        }

        .letter-g { color: var(--glame-blue); }
        .letter-l { color: var(--glame-orange); }
        .letter-a { color: var(--glame-red); }
        .letter-m { color: var(--glame-green); }
        .letter-e { color: var(--glame-purple); }

        .brand-caption {
            margin-top: 5px;
            color: #C0D3E5;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.25px;
            text-transform: uppercase;
        }

        .header-right {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 15px;
        }

        .admin-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 12px;
            border: 1px solid rgba(67,181,160,.25);
            border-radius: 999px;
            color: #BFEFE5;
            background: rgba(67,181,160,.09);
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .signout {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 40px;
            padding: 0 14px;
            border: 1px solid var(--border);
            border-radius: 11px;
            color: #E5EDF6;
            background: rgba(220,232,242,.07);
            font-size: 12px;
            font-weight: 700;
            transition: background .18s ease, border-color .18s ease;
        }

        .signout:hover {
            border-color: rgba(67,181,160,.45);
            background: rgba(67,181,160,.12);
        }

        .page-intro {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 20px;
            margin: 0 2px 23px;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 11px;
            color: #BFEFE5;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1.35px;
            text-transform: uppercase;
        }

        .page-intro h1 {
            margin: 0;
            font-size: clamp(27px, 3vw, 35px);
            font-weight: 800;
            letter-spacing: -1.1px;
            line-height: 1.2;
        }

        .page-intro p {
            max-width: 720px;
            margin: 9px 0 0;
            color: #D1DCE9;
            font-size: 13px;
            line-height: 1.75;
        }

        .panel {
            margin-bottom: 22px;
            padding: 23px;
            border: 1px solid var(--border);
            border-radius: 19px;
            background: linear-gradient(150deg, rgba(16,43,73,.88), rgba(7,19,33,.79));
            box-shadow: 0 18px 48px rgba(0,0,0,.19), inset 0 1px 0 rgba(255,255,255,.045);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .panel-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 18px;
        }

        .panel-title-wrap {
            display: flex;
            align-items: flex-start;
            gap: 13px;
        }

        .section-icon {
            width: 42px;
            height: 42px;
            flex: 0 0 42px;
            display: grid;
            place-items: center;
            border: 1px solid rgba(67,181,160,.25);
            border-radius: 13px;
            color: #8FE0D1;
            background: rgba(67,181,160,.10);
        }

        .panel h2 {
            margin: 1px 0 6px;
            font-size: 17px;
            font-weight: 800;
            letter-spacing: -.25px;
        }

        .panel-description {
            margin: 0;
            color: var(--text-muted);
            font-size: 11px;
            line-height: 1.7;
        }

        .notice {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin: 0 0 17px;
            padding: 12px 14px;
            border: 1px solid rgba(67,181,160,.22);
            border-radius: 12px;
            color: #D7F5EF;
            background: rgba(67,181,160,.08);
            font-size: 11px;
            line-height: 1.65;
        }

        .notice i { margin-top: 2px; color: #8FE0D1; }

        .alert {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 18px;
            padding: 13px 15px;
            border: 1px solid;
            border-radius: 12px;
            font-size: 12px;
            line-height: 1.65;
            overflow-wrap: anywhere;
        }

        .alert.success {
            border-color: rgba(67,181,160,.34);
            color: #D7F5EF;
            background: rgba(18,106,89,.24);
        }

        .alert.error {
            border-color: rgba(252,165,165,.35);
            color: #FECACA;
            background: rgba(127,29,29,.27);
        }

        .alert i { margin-top: 2px; }

        .generated-code {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-top: 13px;
            padding: 14px;
            border: 1px dashed rgba(67,181,160,.48);
            border-radius: 13px;
            background: rgba(3,12,23,.34);
        }

        .generated-code-label {
            display: block;
            margin-bottom: 5px;
            color: var(--text-muted);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .8px;
            text-transform: uppercase;
        }

        .generated-code-value {
            color: #B9F1E7;
            font-size: 19px;
            font-weight: 800;
            letter-spacing: 1.6px;
            overflow-wrap: anywhere;
        }

        .generated-meta {
            margin-top: 6px;
            color: var(--text-muted);
            font-size: 10px;
            line-height: 1.6;
        }

        .copy-button, .primary-button, .action-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 40px;
            padding: 0 14px;
            border: 1px solid transparent;
            border-radius: 10px;
            cursor: pointer;
            font-size: 11px;
            font-weight: 800;
            white-space: nowrap;
            transition: filter .18s ease, background .18s ease, border-color .18s ease;
        }

        .primary-button {
            min-height: 47px;
            padding: 0 19px;
            color: #061522;
            background: linear-gradient(115deg, #DCE8F2 0%, #9BDCCF 48%, #43B5A0 100%);
            box-shadow: 0 9px 22px rgba(16,111,102,.18), inset 0 1px 0 rgba(255,255,255,.35);
        }

        .copy-button {
            color: #061522;
            background: linear-gradient(115deg, #DCE8F2, #43B5A0);
        }

        .primary-button:hover, .copy-button:hover, .action-button:hover { filter: brightness(1.08); }

        .form-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto;
            align-items: end;
            gap: 14px;
        }

        .field label {
            display: block;
            margin-bottom: 8px;
            color: #F1F5F9;
            font-size: 11px;
            font-weight: 700;
        }

        .optional {
            margin-left: 4px;
            color: var(--text-muted);
            font-size: 10px;
            font-weight: 500;
        }

        .field input {
            width: 100%;
            min-width: 0;
            height: 46px;
            padding: 0 13px;
            border: 1px solid rgba(203,213,225,.27);
            border-radius: 11px;
            outline: none;
            color: #fff;
            color-scheme: dark;
            background: rgba(3,12,23,.43);
            font-size: 12px;
        }

        .field input::placeholder { color: #A8B7C9; }
        .field input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(67,181,160,.12);
        }

        .table-wrap {
            width: 100%;
            overflow-x: auto;
            border: 1px solid rgba(255,255,255,.10);
            border-radius: 13px;
            scrollbar-color: rgba(67,181,160,.55) rgba(3,12,23,.35);
        }

        table {
            width: 100%;
            min-width: 850px;
            border-collapse: collapse;
            text-align: left;
        }

        .teacher-table { min-width: 900px; }

        thead { background: rgba(3,12,23,.34); }

        th {
            padding: 14px 15px;
            border-bottom: 1px solid var(--border);
            color: #B8C8D9;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .75px;
            text-transform: uppercase;
            white-space: nowrap;
        }

        td {
            padding: 14px 15px;
            border-bottom: 1px solid rgba(255,255,255,.075);
            color: #E7EEF6;
            font-size: 11px;
            line-height: 1.6;
            vertical-align: middle;
        }

        tbody tr:last-child td { border-bottom: 0; }
        tbody tr:hover { background: rgba(220,232,242,.035); }

        .primary-cell {
            display: block;
            color: #F8FAFC;
            font-size: 11px;
            font-weight: 700;
        }

        .secondary-cell {
            display: block;
            margin-top: 3px;
            color: var(--text-muted);
            font-size: 10px;
            overflow-wrap: anywhere;
        }

        .status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 9px;
            border: 1px solid;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 800;
            white-space: nowrap;
        }

        .status::before {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
            content: "";
        }

        .status-unused, .status-active {
            border-color: rgba(67,181,160,.28);
            color: #83E0CF;
            background: rgba(67,181,160,.10);
        }

        .status-used {
            border-color: rgba(96,165,250,.30);
            color: #93C5FD;
            background: rgba(37,99,235,.13);
        }

        .status-expired {
            border-color: rgba(251,146,60,.30);
            color: #FDBA74;
            background: rgba(194,65,12,.13);
        }

        .status-revoked, .status-disabled {
            border-color: rgba(248,113,113,.30);
            color: #FCA5A5;
            background: rgba(185,28,28,.14);
        }

        .action-form { display: inline; }

        .action-button {
            min-height: 34px;
            padding: 0 11px;
            font-size: 10px;
        }

        .action-revoke {
            border-color: rgba(248,113,113,.24);
            color: #FCA5A5;
            background: rgba(185,28,28,.15);
        }

        .action-enable {
            border-color: rgba(67,181,160,.26);
            color: #9BE8DA;
            background: rgba(67,181,160,.12);
        }

        .action-disable {
            border-color: rgba(251,146,60,.25);
            color: #FDBA74;
            background: rgba(194,65,12,.13);
        }

        .empty-state {
            padding: 28px 16px;
            color: var(--text-muted);
            text-align: center;
            font-size: 12px;
        }

        .empty-state i {
            display: block;
            margin-bottom: 9px;
            color: #8FA6BC;
            font-size: 21px;
        }

        .table-expand-wrap {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            padding: 13px 8px 2px;
        }

        .table-expand-wrap[hidden] { display: none; }

        .table-expand-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            min-height: 36px;
            padding: 0 15px;
            border: 1px solid rgba(67,181,160,.38);
            border-radius: 9px;
            color: #DDF8F2;
            background: rgba(67,181,160,.10);
            font: inherit;
            font-size: 11px;
            font-weight: 750;
            cursor: pointer;
            transition: background .2s ease, border-color .2s ease;
        }

        .table-expand-button:hover {
            border-color: var(--primary);
            background: rgba(67,181,160,.19);
        }

        .table-expand-button i { font-size: 10px; }

        .table-expand-count {
            color: var(--text-muted);
            font-size: 10px;
        }

        .invitation-extra-row { display: none; }
        .invitation-extra-row.is-visible { display: table-row; }

        .table-note {
            margin: 12px 2px 0;
            color: var(--text-muted);
            font-size: 10px;
            line-height: 1.6;
        }

        .footer-note {
            padding: 4px 0;
            color: rgba(220,232,242,.68);
            font-size: 10px;
            text-align: center;
        }

        button:focus-visible, a:focus-visible, input:focus-visible {
            outline: 2px solid #8CE4D3;
            outline-offset: 3px;
        }

        @media (max-width: 900px) {
            body { padding: 22px 16px 35px; }
            .form-grid { grid-template-columns: 1fr 1fr; }
            .form-grid .form-submit { grid-column: 1 / -1; }
            .form-submit .primary-button { width: 100%; }
            .panel { padding: 20px; }
        }

        @media (max-width: 620px) {
            body {
                padding: 14px 11px 28px;
                background:
                    radial-gradient(circle at 15% 10%, rgba(67,181,160,.15), transparent 34%),
                    linear-gradient(135deg, rgba(8,24,42,.66), rgba(16,43,73,.48)),
                    url("./Images/background.png") center center / cover no-repeat;
                background-color: var(--bg-dark);
                background-attachment: scroll;
            }

            .topbar {
                align-items: flex-start;
                gap: 12px;
                margin-bottom: 23px;
                padding: 13px;
                border-radius: 16px;
            }

            .brand { gap: 10px; }
            .brand-logo { width: 45px; height: 45px; flex-basis: 45px; border-radius: 12px; }
            .brand-logo img { width: 35px; height: 35px; }
            .brand-name { font-size: 20px; letter-spacing: 1.3px; }
            .brand-caption { font-size: 8px; letter-spacing: .8px; }

            .header-right {
                flex-direction: column;
                align-items: flex-end;
                gap: 7px;
            }

            .admin-label { padding: 7px 9px; font-size: 9px; }
            .signout { min-height: 34px; padding: 0 10px; font-size: 10px; }

            .page-intro { display: block; margin-bottom: 18px; }
            .page-intro h1 { font-size: 27px; }
            .page-intro p { font-size: 12px; }

            .panel {
                margin-bottom: 16px;
                padding: 17px 14px;
                border-radius: 16px;
            }

            .panel-heading { margin-bottom: 15px; }
            .panel h2 { font-size: 15px; }
            .panel-description { font-size: 10px; }
            .section-icon { width: 38px; height: 38px; flex-basis: 38px; }

            .form-grid { grid-template-columns: 1fr; gap: 13px; }
            .form-grid .form-submit { grid-column: auto; }
            .field input { height: 45px; }
            .primary-button { width: 100%; }

            .generated-code {
                align-items: stretch;
                flex-direction: column;
            }

            .copy-button { width: 100%; min-height: 42px; }
            .generated-code-value { font-size: 17px; }

            table { min-width: 820px; }
            .teacher-table { min-width: 880px; }
            th, td { padding: 12px 11px; }
        }

        @media (max-width: 370px) {
            .brand-name { font-size: 18px; }
            .brand-caption { max-width: 155px; line-height: 1.5; }
            .admin-label { font-size: 8px; }
            .signout { font-size: 9px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
            }
        }
    </style>
</head>
<body>
<div class="page-shell">

    <header class="topbar">
        <div class="brand">
            <div class="brand-logo">
                <img src="./G-logo.png" alt="GLAME logo">
            </div>
            <div>
                <div class="brand-name" aria-label="GLAME">
                    <span class="letter-g">G</span><span class="letter-l">L</span><span class="letter-a">A</span><span class="letter-m">M</span><span class="letter-e">E</span>
                </div>
                <div class="brand-caption">GLAME Learning System</div>
            </div>
        </div>

        <div class="header-right">
            <span class="admin-label"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Administrator Panel</span>
            <a class="signout" href="logout.php"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Sign Out</a>
        </div>
    </header>

    <main>
        <section class="page-intro">
            <div>
                <div class="eyebrow"><i class="fa-solid fa-users-gear" aria-hidden="true"></i> Account administration</div>
                <h1>Teacher Management</h1>
                <p>Manage teacher registration invitations and monitor teacher accounts in the GLAME Learning System.</p>
            </div>
        </section>

        <?php if ($msg !== ''): ?>
            <div class="alert success" role="status">
                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                <div>
                    <?= glame_h($msg) ?>
                    <?php if ($generatedCode !== ''): ?>
                        <div class="generated-code">
                            <div>
                                <span class="generated-code-label">Your new invitation code · copy it now</span>
                                <div class="generated-code-value" id="generatedCode"><?= glame_h($generatedCode) ?></div>
                                <div class="generated-meta">
                                    School: <?= glame_h($generatedSchool) ?> · Expires: <?= glame_h($generatedExpiry) ?>
                                </div>
                            </div>
                            <button class="copy-button" type="button" id="copyCodeButton">
                                <i class="fa-regular fa-copy" aria-hidden="true"></i> Copy Code
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($err !== ''): ?>
            <div class="alert error" role="alert">
                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                <span><?= glame_h($err) ?></span>
            </div>
        <?php endif; ?>

        <section class="panel" aria-labelledby="generateHeading">
            <div class="panel-heading">
                <div class="panel-title-wrap">
                    <div class="section-icon"><i class="fa-solid fa-ticket" aria-hidden="true"></i></div>
                    <div>
                        <h2 id="generateHeading">Generate Invitation Code</h2>
                        <p class="panel-description">Create a secure, one-time invitation for a new teacher account.</p>
                    </div>
                </div>
            </div>

            <div class="notice">
                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                <span>Each invitation code can only be redeemed once. The readable code is displayed only after generation and is not stored in the database. Leave the expiration field blank to create a code that does not expire.</span>
            </div>

            <form method="post" class="form-grid" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= glame_h(glame_csrf()) ?>">

                <div class="field">
                    <label for="school_name">School Name <span class="optional">Optional</span></label>
                    <input
                        type="text"
                        id="school_name"
                        name="school_name"
                        maxlength="180"
                        placeholder="Enter school name"
                    >
                </div>

                <div class="field">
                    <label for="expires_at">Expiration Date and Time <span class="optional">Optional</span></label>
                    <input type="datetime-local" id="expires_at" name="expires_at">
                </div>

                <div class="form-submit">
                    <button class="primary-button" type="submit" name="generate" value="1">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i> Generate Unique Code
                    </button>
                </div>
            </form>
        </section>

        <section class="panel" aria-labelledby="invitationHeading">
            <div class="panel-heading">
                <div class="panel-title-wrap">
                    <div class="section-icon"><i class="fa-solid fa-key" aria-hidden="true"></i></div>
                    <div>
                        <h2 id="invitationHeading">Invitation Code Management</h2>
                        <p class="panel-description">Review invitation history and revoke codes that have not been used.</p>
                    </div>
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th scope="col">School</th>
                        <th scope="col">Status</th>
                        <th scope="col">Expiration Date</th>
                        <th scope="col">Redeemed By</th>
                        <th scope="col">Created By</th>
                        <th scope="col">Action</th>
                    </tr>
                    </thead>
                    <tbody id="invitationTableBody">
                    <?php if ($invitationRows && $invitationRows->num_rows > 0): ?>
                        <?php while ($row = $invitationRows->fetch_assoc()): ?>
                            <?php
                                $status = glame_invitation_status($row);
                                $statusClass = 'status-' . strtolower($status);
                            ?>
                            <tr class="invitation-data-row">
                                <td>
                                    <span class="primary-cell"><?= glame_h($row['school_name'] ?: 'Any school') ?></span>
                                </td>
                                <td>
                                    <span class="status <?= glame_h($statusClass) ?>"><?= glame_h($status) ?></span>
                                </td>
                                <td><?= glame_h($row['expires_at'] ? glame_format_admin_date((string)$row['expires_at']) : 'No expiration') ?></td>
                                <td>
                                    <?php if (!empty($row['redeemed_name']) || !empty($row['redeemed_email'])): ?>
                                        <span class="primary-cell"><?= glame_h($row['redeemed_name'] ?: 'Teacher') ?></span>
                                        <span class="secondary-cell"><?= glame_h($row['redeemed_email'] ?: '') ?></span>
                                    <?php else: ?>
                                        <span class="secondary-cell">Not redeemed</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= glame_h($row['creator_name'] ?: '—') ?></td>
                                <td>
                                    <?php if ($status === 'Unused'): ?>
                                        <form method="post" class="action-form" onsubmit="return confirm('Revoke this unused invitation code? It can no longer be redeemed.');">
                                            <input type="hidden" name="csrf_token" value="<?= glame_h(glame_csrf()) ?>">
                                            <input type="hidden" name="invite_id" value="<?= (int)$row['id'] ?>">
                                            <button class="action-button action-revoke" type="submit" name="revoke" value="1">
                                                <i class="fa-solid fa-ban" aria-hidden="true"></i> Revoke
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="secondary-cell">No action</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                                    No invitation codes found.
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="table-expand-wrap" id="invitationExpandWrap" hidden>
                <button type="button" class="table-expand-button" id="invitationExpandButton"
                        aria-expanded="false" aria-controls="invitationTableBody">
                    <span>Show more</span>
                    <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                </button>
                <span class="table-expand-count" id="invitationExpandCount"></span>
            </div>
            <p class="table-note"><i class="fa-solid fa-lock" aria-hidden="true"></i> Original invitation codes are intentionally not shown here because only their SHA-256 hashes are stored.</p>
        </section>

        <section class="panel" aria-labelledby="teachersHeading">
            <div class="panel-heading">
                <div class="panel-title-wrap">
                    <div class="section-icon"><i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i></div>
                    <div>
                        <h2 id="teachersHeading">Teacher Accounts</h2>
                        <p class="panel-description">Monitor registered teachers and manage access to the GLAME Learning System.</p>
                    </div>
                </div>
            </div>

            <div class="table-wrap">
                <table class="teacher-table">
                    <thead>
                    <tr>
                        <th scope="col">Teacher Name</th>
                        <th scope="col">Email Address</th>
                        <th scope="col">School Name</th>
                        <th scope="col">Date Created</th>
                        <th scope="col">Account Status</th>
                        <th scope="col">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($teacherRows && $teacherRows->num_rows > 0): ?>
                        <?php while ($teacher = $teacherRows->fetch_assoc()): ?>
                            <?php
                                $accountStatus = strtolower((string)($teacher['account_status'] ?? 'disabled'));
                                $isActive = $accountStatus === 'active';
                                $nextStatus = $isActive ? 'disabled' : 'active';
                            ?>
                            <tr>
                                <td><span class="primary-cell"><?= glame_h($teacher['name'] ?: '—') ?></span></td>
                                <td><?= glame_h($teacher['email'] ?: '—') ?></td>
                                <td><?= glame_h($teacher['school_name'] ?: '—') ?></td>
                                <td><?= glame_h(glame_format_admin_date((string)($teacher['created_at'] ?? ''))) ?></td>
                                <td>
                                    <span class="status <?= $isActive ? 'status-active' : 'status-disabled' ?>">
                                        <?= $isActive ? 'Active' : 'Disabled' ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="post" class="action-form" onsubmit="return confirm('<?= $isActive ? 'Disable' : 'Enable' ?> this teacher account?');">
                                        <input type="hidden" name="csrf_token" value="<?= glame_h(glame_csrf()) ?>">
                                        <input type="hidden" name="teacher_id" value="<?= (int)$teacher['id'] ?>">
                                        <input type="hidden" name="new_status" value="<?= glame_h($nextStatus) ?>">
                                        <button
                                            class="action-button <?= $isActive ? 'action-disable' : 'action-enable' ?>"
                                            type="submit"
                                            name="toggle_teacher"
                                            value="1"
                                        >
                                            <i class="fa-solid <?= $isActive ? 'fa-user-slash' : 'fa-user-check' ?>" aria-hidden="true"></i>
                                            <?= $isActive ? 'Disable' : 'Enable' ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <i class="fa-solid fa-users" aria-hidden="true"></i>
                                    No teacher accounts found.
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <p class="table-note"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Only accounts with the teacher role can be enabled or disabled from this page.</p>
        </section>
    </main>

    <footer class="footer-note">
        GLAME Learning System · Administrator Panel
    </footer>
</div>

<script>
(function () {
    const copyButton = document.getElementById('copyCodeButton');
    const codeElement = document.getElementById('generatedCode');

    // Keep the invitation history compact: show five records initially.
    const invitationBody = document.getElementById('invitationTableBody');
    const expandWrap = document.getElementById('invitationExpandWrap');
    const expandButton = document.getElementById('invitationExpandButton');
    const expandCount = document.getElementById('invitationExpandCount');

    if (invitationBody && expandWrap && expandButton) {
        const invitationRows = Array.from(
            invitationBody.querySelectorAll('tr.invitation-data-row')
        );
        const visibleLimit = 5;
        const hiddenRows = invitationRows.slice(visibleLimit);

        if (hiddenRows.length > 0) {
            hiddenRows.forEach(function (row) {
                row.classList.add('invitation-extra-row');
            });

            expandWrap.hidden = false;
            expandCount.textContent = invitationRows.length + ' total';

            expandButton.addEventListener('click', function () {
                const isExpanded = expandButton.getAttribute('aria-expanded') === 'true';

                hiddenRows.forEach(function (row) {
                    row.classList.toggle('is-visible', !isExpanded);
                });

                expandButton.setAttribute('aria-expanded', String(!isExpanded));
                expandButton.querySelector('span').textContent =
                    isExpanded ? 'Show more' : 'Show less';

                const icon = expandButton.querySelector('i');
                if (icon) {
                    icon.className = isExpanded
                        ? 'fa-solid fa-chevron-down'
                        : 'fa-solid fa-chevron-up';
                }
            });
        }
    }

    if (copyButton && codeElement) {
        copyButton.addEventListener('click', async function () {
            const code = codeElement.textContent.trim();

            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(code);
                } else {
                    const temporaryInput = document.createElement('textarea');
                    temporaryInput.value = code;
                    temporaryInput.setAttribute('readonly', '');
                    temporaryInput.style.position = 'absolute';
                    temporaryInput.style.left = '-9999px';
                    document.body.appendChild(temporaryInput);
                    temporaryInput.select();

                    const copied = document.execCommand('copy');
                    temporaryInput.remove();

                    if (!copied) {
                        throw new Error('Copy command was not successful.');
                    }
                }

                copyButton.innerHTML = '<i class="fa-solid fa-check" aria-hidden="true"></i> Copied';
                copyButton.setAttribute('aria-label', 'Invitation code copied');
            } catch (error) {
                copyButton.innerHTML = '<i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Copy failed';
            }
        });
    }
})();
</script>
</body>
</html>
