
<?php
require_once __DIR__ . '/check_login.php';
require_once __DIR__ . '/config.php';

/*
|--------------------------------------------------------------------------
| MeasureMate / GLAME - Read-Only Student Profile
| Only profile picture uploads are permitted.
|--------------------------------------------------------------------------
*/

$userId = (int)($_SESSION["user_id"] ?? 0);
$profileRole = strtolower(trim((string)($_SESSION["user_role"] ?? "")));

if ($userId <= 0) {
    header("Location: " . (basename(__DIR__) === "student" ? "../login.php" : "login.php"));
    exit();
}

if (!isset($conn) || !($conn instanceof mysqli)) {
    die("Database connection error. Please check config.php.");
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$message = "";
$messageType = "";
$uploadDir = __DIR__ . "/uploads/profile_pictures/";
$uploadUrl = "uploads/profile_pictures/";

/*
|--------------------------------------------------------------------------
| CSRF TOKEN
|--------------------------------------------------------------------------
*/

if (empty($_SESSION["profile_csrf"])) {
    $_SESSION["profile_csrf"] = bin2hex(random_bytes(32));
}

$linkedTeacher = null;
$linkedTeacherId = 0;
$linkStmt = @$conn->prepare("SELECT u.teacher_id, t.name AS teacher_name FROM users u LEFT JOIN users t ON t.id = u.teacher_id AND t.role = 'teacher' WHERE u.id = ? AND u.role = 'student' LIMIT 1");
if ($linkStmt) {
    $linkStmt->bind_param("i", $userId);
    $linkStmt->execute();
    $linkResult = $linkStmt->get_result();
    if ($linkResult && ($linkRow = $linkResult->fetch_assoc())) {
        $linkedTeacherId = (int)($linkRow["teacher_id"] ?? 0);
        if ($linkedTeacherId > 0) $linkedTeacher = (string)($linkRow["teacher_name"] ?? "Your teacher");
    }
    $linkStmt->close();
}

/*
|--------------------------------------------------------------------------
| PROCESS PROFILE PHOTO ONLY
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["join_teacher_class"])) {
    $submittedToken = (string)($_POST["csrf_token"] ?? "");
    $enteredCode = strtoupper(trim((string)($_POST["classroom_code"] ?? "")));
    if ($profileRole !== "student") {
        $message = "Only student accounts can join a teacher classroom.";
        $messageType = "error";
    } elseif (!hash_equals((string)($_SESSION["profile_csrf"] ?? ""), $submittedToken)) {
        $message = "Your session token is invalid. Please refresh the page.";
        $messageType = "error";
    } elseif ($linkedTeacherId > 0) {
        $message = "Your account is already connected to a teacher. Contact the teacher or administrator if you need to change classes.";
        $messageType = "error";
    } elseif (!preg_match('/^GLAME-[A-Z0-9]{6}$/', $enteredCode)) {
        $message = "Enter a valid classroom code in the GLAME-XXXXXX format.";
        $messageType = "error";
    } else {
        $codeLookup = @$conn->prepare("SELECT c.teacher_id, t.name FROM teacher_classroom_codes c INNER JOIN users t ON t.id = c.teacher_id AND t.role = 'teacher' WHERE c.code = ? LIMIT 1");
        if ($codeLookup) {
            $codeLookup->bind_param("s", $enteredCode);
            $codeLookup->execute();
            $codeResult = $codeLookup->get_result();
            $teacherCodeRow = $codeResult ? $codeResult->fetch_assoc() : null;
            $codeLookup->close();
            if (!$teacherCodeRow) {
                $message = "That classroom code is invalid. Check the code with your teacher.";
                $messageType = "error";
            } else {
                $joinTeacherId = (int)$teacherCodeRow["teacher_id"];
                $joinStmt = @$conn->prepare("UPDATE users SET teacher_id = ? WHERE id = ? AND role = 'student' AND teacher_id IS NULL");
                if ($joinStmt) {
                    $joinStmt->bind_param("ii", $joinTeacherId, $userId);
                    $joinStmt->execute();
                    $joined = $joinStmt->affected_rows === 1;
                    $joinStmt->close();
                    if ($joined) {
                        $linkedTeacherId = $joinTeacherId;
                        $linkedTeacher = (string)$teacherCodeRow["name"];
                        $message = "You joined " . $linkedTeacher . "’s classroom successfully.";
                        $messageType = "success";
                        $_SESSION["profile_csrf"] = bin2hex(random_bytes(32));
                    } else {
                        $message = "Your account could not be connected. It may already be assigned to a teacher.";
                        $messageType = "error";
                    }
                } else {
                    $message = "The database could not process classroom joining.";
                    $messageType = "error";
                }
            }
        } else {
            $message = "Classroom codes are not available. Please contact the administrator.";
            $messageType = "error";
        }
    }
} elseif ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES["profile_pic"])) {

    $submittedToken = $_POST["csrf_token"] ?? "";

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION["profile_csrf"], $submittedToken)
    ) {
        $message = "Your session token is invalid. Please refresh the page.";
        $messageType = "error";

    } elseif (
        !isset($_FILES["profile_pic"]) ||
        $_FILES["profile_pic"]["error"] === UPLOAD_ERR_NO_FILE
    ) {
        $message = "Please select a profile photo first.";
        $messageType = "error";

    } elseif ($_FILES["profile_pic"]["error"] !== UPLOAD_ERR_OK) {
        $message = "The photo could not be uploaded. Please try again.";
        $messageType = "error";

    } else {

        $photo = $_FILES["profile_pic"];
        $maxSize = 5 * 1024 * 1024; // 5 MB

        if ($photo["size"] <= 0 || $photo["size"] > $maxSize) {
            $message = "Please select an image smaller than 5 MB.";
            $messageType = "error";

        } else {

            $imageInfo = @getimagesize($photo["tmp_name"]);
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($photo["tmp_name"]);

            $allowedTypes = [
                "image/jpeg" => "jpg",
                "image/png"  => "png",
                "image/webp" => "webp"
            ];

            if (
                $imageInfo === false ||
                !isset($allowedTypes[$mimeType]) ||
                $imageInfo[0] > 6000 ||
                $imageInfo[1] > 6000
            ) {
                $message = "Use a valid JPG, PNG, or WEBP image (maximum 6000 × 6000 pixels).";
                $messageType = "error";

            } else {

                if (
                    !is_dir($uploadDir) &&
                    !mkdir($uploadDir, 0755, true) &&
                    !is_dir($uploadDir)
                ) {
                    $message = "The upload folder could not be created.";
                    $messageType = "error";

                } else {

                    $extension = $allowedTypes[$mimeType];

                    // Random filename prevents collisions and unsafe filenames.
                    $filename = bin2hex(random_bytes(16)) . "." . $extension;
                    $destination = $uploadDir . $filename;
                    $relativePath = $uploadUrl . $filename;

                    if (!move_uploaded_file($photo["tmp_name"], $destination)) {
                        $message = "Unable to save the uploaded photo.";
                        $messageType = "error";

                    } else {

                        /*
                         * IMPORTANT:
                         * Only profile_pic is updated.
                         * Name, email, phone, birthdate, address,
                         * gender and role cannot be changed here.
                         */
                        $stmt = $conn->prepare(
                            "UPDATE users SET profile_pic = ? WHERE id = ?"
                        );

                        if (!$stmt) {

                            @unlink($destination);
                            $message = "Database error while saving the photo.";
                            $messageType = "error";

                        } else {

                            $stmt->bind_param("si", $relativePath, $userId);

                            if ($stmt->execute() && $stmt->affected_rows >= 0) {
                                $message = "Profile photo updated successfully!";
                                $messageType = "success";
                                $_SESSION["profile_csrf"] = bin2hex(random_bytes(32));
                            } else {
                                @unlink($destination);
                                $message = "Unable to update the profile photo.";
                                $messageType = "error";
                            }

                            $stmt->close();
                        }
                    }
                }
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| LOAD ACCOUNT INFORMATION
|--------------------------------------------------------------------------
| This page does not update any personal information.
| Requires birthdate and address columns in the users table.
|--------------------------------------------------------------------------
*/

$sql = "
    SELECT
        id,
        name,
        email,
        phone,
        role,
        birthdate,
        address,
        gender,
        created_at,
        profile_pic
    FROM users
    WHERE id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die(
        "Unable to load your profile. Please confirm that the users table "
        . "contains birthdate and address columns."
    );
}

$stmt->bind_param("i", $userId);
$stmt->execute();

$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    $stmt->close();
    session_unset();
    session_destroy();
    header("Location: " . (basename(__DIR__) === "student" ? "../login.php" : "login.php"));
    exit();
}

$user = $result->fetch_assoc();
$stmt->close();

/*
|--------------------------------------------------------------------------
| DISPLAY VALUES
|--------------------------------------------------------------------------
*/

$userName = $user["name"] ?? "Student";
$userEmail = $user["email"] ?? "";
$userPhone = $user["phone"] ?? "";
$userRole = $user["role"] ?? "student";
$userBirthdate = $user["birthdate"] ?? "";
$userAddress = $user["address"] ?? "";
$userGender = $user["gender"] ?? "";
$userCreated = $user["created_at"] ?? "";
$userProfilePic = $user["profile_pic"] ?? "";

$displayRole = ucfirst(strtolower($userRole));

$firstLetter = strtoupper(
    substr(trim($userName) !== "" ? trim($userName) : "S", 0, 1)
);

$displayBirthdate = "Not provided";

if (!empty($userBirthdate) && $userBirthdate !== "0000-00-00") {
    $date = DateTime::createFromFormat("!Y-m-d", $userBirthdate);

    if ($date && $date->format("Y-m-d") === $userBirthdate) {
        $displayBirthdate = $date->format("F d, Y");
    }
}

$displayCreatedDate = "Not available";

if (!empty($userCreated)) {
    $timestamp = strtotime($userCreated);

    if ($timestamp !== false) {
        $displayCreatedDate = date("F d, Y", $timestamp);
    }
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$displayPhoto = trim($userProfilePic);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | MeasureMate</title>
<style>
        :root {
            --glame-ink: #202C5A;
            --glame-muted: #5D6786;
            --glame-navy: #202C5A;
            --glame-teal: #2DBFA3;
            --glame-teal-dark: #202C5A;
            --glame-mint: #DCE8F2;
            --glame-paper: #FFF8E7;
            --glame-border: #DCE8F2;
            --glame-shadow: 0 12px 34px rgba(16, 42, 67, .075);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            min-height: 100vh;
            background:
                radial-gradient(ellipse at 8% 0%, rgba(15,139,141,.07), transparent 32%),
                radial-gradient(ellipse at 95% 15%, rgba(74,125,167,.07), transparent 30%),
                var(--glame-paper);
            color: var(--glame-ink);
            font-family: Inter, "Segoe UI", Roboto, Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        /* HEADER */

        .top-header {
            position: relative;
            min-height: 70px;
            padding: 10px 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(16, 42, 67, .98);
            color: #fff;
            border-bottom: 1px solid rgba(255,255,255,.10);
            box-shadow: 0 5px 22px rgba(16,42,67,.14);
        }

        .brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-align: center;
        }

        .brand-logo {
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            border-radius: 13px;
            background: rgba(255,255,255,.10);
            font-size: 25px;
        }

        .brand-name {
            color: #fff;
            font-size: 21px;
            font-weight: 800;
            letter-spacing: 1.7px;
        }

        .brand-subtitle {
            margin-top: 3px;
            color: #c7e5e4;
            font-size: 10px;
            letter-spacing: .35px;
        }

        /* MAIN CONTENT */

        .profile-container {
            width: 100%;
            max-width: 1160px;
            margin: 0 auto;
            padding: 30px 28px 48px;
        }

        .page-title {
            position: relative;
            overflow: hidden;
            margin-bottom: 22px;
            padding: 27px 22px;
            text-align: center;
            border: 1px solid rgba(220,230,236,.9);
            border-radius: 20px;
            background: linear-gradient(135deg, #fff 0%, #f1faf8 100%);
            box-shadow: var(--glame-shadow);
        }

        .page-title h1 {
            position: relative;
            margin-bottom: 7px;
            color: var(--glame-navy);
            font-size: clamp(23px, 3vw, 29px);
            font-weight: 800;
        }

        .page-title p {
            position: relative;
            color: var(--glame-muted);
            font-size: 14px;
            line-height: 1.7;
        }

        /* MESSAGES */

        .message {
            margin-bottom: 20px;
            padding: 14px 17px;
            border-radius: 12px;
            font-size: 14px;
            line-height: 1.6;
        }

        .message.success {
            color: #166534;
            background: #ecfdf3;
            border: 1px solid #bbf7d0;
        }

        .message.error {
            color: #991b1b;
            background: #fff1f0;
            border: 1px solid #fecaca;
        }

        /* CARDS AND GRID */

        .profile-grid {
            display: grid;
            grid-template-columns: 320px minmax(0, 1fr);
            align-items: start;
            gap: 22px;
        }

        .card {
            min-width: 0;
            padding: 25px;
            border: 1px solid rgba(220,230,236,.9);
            border-radius: 20px;
            background: #fff;
            box-shadow: var(--glame-shadow);
        }

        .card-title {
            margin-bottom: 21px;
            color: var(--glame-navy);
            font-size: 20px;
            font-weight: 800;
        }

        /* PROFILE SUMMARY */

        .profile-summary {
            text-align: center;
        }

        .profile-picture {
            position: relative;
            width: 124px;
            height: 124px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            margin: 0 auto 17px;
            border: 4px solid #fff;
            border-radius: 50%;
            outline: 2px solid #d7eee8;
            background: linear-gradient(135deg, #0f766e, #2dd4bf);
            color: white;
            font-size: 45px;
            font-weight: 800;
            box-shadow: 0 7px 22px rgba(15,139,141,.17);
        }

        .profile-picture img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-summary h2 {
            margin-bottom: 7px;
            color: var(--glame-navy);
            font-size: 22px;
            overflow-wrap: anywhere;
        }

        .profile-email {
            color: var(--glame-muted);
            font-size: 13px;
            overflow-wrap: anywhere;
        }

        .role-badge {
            display: inline-block;
            margin-top: 14px;
            padding: 7px 15px;
            border: 1px solid #d6eee8;
            border-radius: 999px;
            background: var(--glame-mint);
            color: var(--glame-teal-dark);
            font-size: 12px;
            font-weight: 800;
        }

        .member-info {
            margin-top: 23px;
            padding-top: 15px;
            border-top: 1px solid #edf1f4;
            text-align: left;
        }

        .member-info-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 0;
            font-size: 13px;
        }

        .member-info-row span:first-child {
            color: var(--glame-muted);
        }

        .member-info-row span:last-child {
            color: var(--glame-ink);
            font-weight: 700;
            text-align: right;
            overflow-wrap: anywhere;
        }

        /* PHOTO UPLOAD */

        .photo-upload-area {
            margin-bottom: 23px;
            padding: 18px;
            border: 1px dashed #a9d8d0;
            border-radius: 15px;
            background: linear-gradient(135deg, #f0faf7, #f7fbff);
        }

        .photo-upload-area label {
            display: block;
            margin-bottom: 9px;
            color: var(--glame-navy);
            font-size: 14px;
            font-weight: 800;
        }

        .photo-upload-area input[type="file"] {
            width: 100%;
            min-width: 0;
            padding: 10px;
            border: 1px solid var(--glame-border);
            border-radius: 10px;
            background: #fff;
            color: var(--glame-ink);
            font-size: 12px;
        }

        .input-note {
            display: block;
            margin-top: 9px;
            color: var(--glame-muted);
            font-size: 12px;
            line-height: 1.6;
        }

        .preview-container {
            display: none;
            margin-top: 14px;
            text-align: center;
        }

        .preview-container.show {
            display: block;
        }

        .preview-container img {
            width: 92px;
            height: 92px;
            border: 3px solid #fff;
            border-radius: 50%;
            object-fit: cover;
            box-shadow: 0 3px 12px rgba(16,42,67,.13);
        }

        .preview-label {
            margin-top: 7px;
            color: var(--glame-muted);
            font-size: 12px;
        }

        /* READ-ONLY FIELDS */

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 17px;
        }

        .form-group {
            display: flex;
            min-width: 0;
            flex-direction: column;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-group label {
            margin-bottom: 8px;
            color: #425666;
            font-size: 13px;
            font-weight: 800;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            min-width: 0;
            padding: 12px 13px;
            border: 1px solid #DCE8F2;
            border-radius: 11px;
            outline: none;
            background: #f5f8fa;
            color: #536675;
            font: inherit;
            font-size: 13px;
            cursor: not-allowed;
            opacity: 1;
            -webkit-text-fill-color: #536675;
        }

        .form-group textarea {
            min-height: 83px;
            resize: vertical;
            line-height: 1.6;
        }

        .readonly-note {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            margin-bottom: 20px;
            padding: 12px 14px;
            border: 1px solid #dcefeb;
            border-radius: 12px;
            background: #f0faf7;
            color: #476b6a;
            font-size: 12px;
            line-height: 1.6;
        }

        /* BUTTONS */

        .button-row {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 22px;
        }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-height: 43px;
            padding: 12px 17px;
            border: 1px solid transparent;
            border-radius: 11px;
            text-align: center;
            text-decoration: none;
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
            transition: transform .2s ease, box-shadow .2s ease, background .2s ease;
        }

        .primary-button {
            background: linear-gradient(135deg, var(--glame-teal), #176b8a);
            color: #fff;
            box-shadow: 0 5px 12px rgba(15,139,141,.15);
        }

        .primary-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(15,139,141,.23);
        }

        .secondary-button {
            border-color: var(--glame-border);
            background: #fff;
            color: var(--glame-navy);
        }

        .secondary-button:hover {
            background: #f0faf7;
        }

        .logout-button {
            background: #fff2f0;
            color: #c03932;
            border-color: #ffe0dc;
        }

        .logout-button:hover {
            background: #ffe7e3;
        }

        /* ACCOUNT INFORMATION */

        .account-info {
            margin-top: 22px;
        }

        .info-list {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 13px;
        }

        .info-box {
            min-width: 0;
            padding: 16px;
            border: 1px solid #e5edf1;
            border-radius: 13px;
            background: #fbfdfd;
        }

        .info-box .label {
            margin-bottom: 7px;
            color: var(--glame-muted);
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .6px;
        }

        .info-box .value {
            color: var(--glame-navy);
            font-size: 13px;
            font-weight: 700;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        /* RESPONSIVE */

        @media (max-width: 900px) {
            .profile-container {
                padding: 24px 18px 38px;
            }

            .profile-grid {
                grid-template-columns: 280px minmax(0, 1fr);
                gap: 16px;
            }

            .card {
                padding: 20px;
            }

            .info-list {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .button-row .button {
                flex: 1 1 auto;
            }
        }

        @media (max-width: 700px) {
            .top-header {
                min-height: 66px;
                padding: 8px 12px;
            }

            .brand-logo {
                width: 36px;
                height: 36px;
                font-size: 21px;
            }

            .brand-name {
                font-size: 17px;
                letter-spacing: 1px;
            }

            .brand-subtitle {
                max-width: 240px;
                font-size: 9px;
            }

            .profile-container {
                padding: 18px 12px 30px;
            }

            .profile-grid {
                grid-template-columns: 1fr;
            }

            .profile-summary {
                padding: 24px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
            }

            .page-title {
                padding: 22px 15px;
                border-radius: 17px;
            }

            .card {
                border-radius: 17px;
            }
        }

        @media (max-width: 420px) {
            .brand-subtitle {
                max-width: 195px;
                white-space: normal;
                line-height: 1.4;
            }

            .info-list {
                grid-template-columns: 1fr;
            }

            .button-row {
                flex-direction: column;
            }

            .button-row .button {
                width: 100%;
            }

            .card-title {
                font-size: 18px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
            }
        }
    

/* GLAME STUDENT THEME — coordinated with the supplied student dashboard reference */
:root {
  --glame-cream: #FFF8E7;
  --glame-navy: #202C5A;
  --glame-purple: #6848EE;
  --glame-yellow: #FFC936;
  --glame-blue: #39A9F5;
  --glame-teal: #2DBFA3;
  --glame-coral: #FF686D;
  --glame-lilac: #C5B5F5;
  --glame-white: #FFFFFF;
  --glame-border: #202C5A;
  --glame-shadow: 0 5px 0 rgba(32,44,90,.92);
}
html { background: var(--glame-cream); }
body { background-color: var(--glame-cream) !important; color: var(--glame-navy) !important; }
button, input[type="submit"], input[type="button"], .btn, a.button, .button {
  border-color: var(--glame-navy);
}
button:focus-visible, a:focus-visible, input:focus-visible, select:focus-visible, textarea:focus-visible {
  outline: 3px solid var(--glame-teal);
  outline-offset: 2px;
}
/* Keep page content readable and bring common surfaces into the same visual system. */
.card, .stat-card, .summary-card, .content-card, .panel, .section-card,
.lesson-card, .game-card, .activity-card, .progress-card, .profile-card,
.investigation-card, .measure-card, .dashboard-card, .quick-action-card {
  border-color: rgba(32,44,90,.88) !important;
  box-shadow: 0 4px 0 rgba(32,44,90,.9) !important;
}
table th { background: var(--glame-navy) !important; color: var(--glame-white) !important; }
table td { border-color: #DCE8F2 !important; }

</style>
<style id="glame-self-contained-theme">

/* ===== INLINED FROM assets/css/style.css ===== */
/* =========================================================
   MEASUREMATE
   MAIN STYLESHEET
========================================================= */


/* =========================================================
   RESET
========================================================= */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}


html {
    scroll-behavior: smooth;
}


body {
    font-family:
        Arial,
        Helvetica,
        sans-serif;

    background: #eef5ff;

    color: #222;

    min-height: 100vh;
}


button,
a,
input {
    font-family: inherit;
}


a {
    text-decoration: none;
}


/* ---------- Header ---------- */
.top-header {
    position: fixed;
    top: 0; left: 0; right: 0;
    z-index: 1000;
    height: var(--header-h);
    padding: 10px 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255, 255, 255, .96);
    color: var(--ink);
    border-bottom: 1px solid var(--border);
    box-shadow: 0 4px 18px rgba(23, 40, 63, .045);
    -webkit-backdrop-filter: blur(12px);
    backdrop-filter: blur(12px);
}
.top-header .brand {
    position: absolute;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    text-align: center;
}
.top-header .brand-logo {
    width: 44px; height: 44px;
    padding: 5px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #eef5f8;
    border: 1px solid #d7e3ea;
    border-radius: 15px;
}
.top-header .brand-logo img { width: 100%; height: 100%; object-fit: contain; display: block; }
.top-header .brand-text { text-align: center; min-width: 0; }
.top-header .brand-name {
    font-size: 22px;
    font-weight: 850;
    letter-spacing: 1.5px;
    line-height: 1.25;
    color: #218d87; /* fallback when background-clip:text is unsupported */
    background: linear-gradient(90deg, #1685d1, #218d87, #7b55cf);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
}
.top-header .brand-subtitle {
    margin-top: 2px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: .7px;
    line-height: 1.4;
    color: var(--muted);
}
.top-header .header-actions {
    position: absolute;
    right: 22px;
    display: flex;
    align-items: center;
    gap: 9px;
}
.top-header .header-button {
    width: 39px; height: 39px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    padding: 0;
    font-size: 19px;
    color: var(--navy);
    background: #f0f5f8;
    border: 1px solid #dbe5ec;
    border-radius: 13px;
    transition: background .2s ease, border-color .2s ease, transform .2s ease;
}
.top-header .header-button:hover {
    background: #e5f4f1;
    border-color: #c7e6e0;
    transform: translateY(-1px);
}
.top-header .header-profile-avatar {
    width: 42px; height: 42px;
    font-size: 16px;
    font-weight: 800;
    color: #fff;
    background: linear-gradient(135deg, #218d87, #6bc7b6);
    border: 2px solid #d9e8eb;
    border-radius: 50%;
}
.top-header .header-profile-avatar:hover { background: linear-gradient(135deg, #218d87, #6bc7b6); }
.header-profile-avatar img { display: block; width: 100%; height: 100%; object-fit: cover; }

/* ---------- Menu button (hamburger / close) ---------- */
.index-menu-button {
    position: fixed;
    top: calc((var(--header-h) - var(--menu-size)) / 2.3);
    left: 16px;
    z-index: 1200;
    width: var(--menu-size);
    height: var(--menu-size);
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 23px;
    font-weight: 800;
    line-height: 1;
    color: #172b43;
    background: linear-gradient(135deg, #d5eaf5 0%, #63c5b5 100%);
    border: 1px solid rgba(23, 43, 67, .18);
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(23, 43, 67, .18);
    transition: background .2s ease, box-shadow .2s ease;
}
.index-menu-button::after { content: ""; position: absolute; inset: -4px; } /* larger tap area */
.index-menu-button:hover {
    color: #10263b;
    background: linear-gradient(135deg, #b9dfed 0%, #42b6a7 100%);
    box-shadow: 0 5px 14px rgba(23, 43, 67, .22);
}

/* ---------- Sidebar ---------- */
.index-sidebar {
    position: fixed;
    top: var(--header-h);
    left: 0;
    z-index: 1150;
    width: var(--sidebar-w);
    height: calc(100vh - var(--header-h));
    height: calc(100dvh - var(--header-h));
    padding: 22px 16px 26px;
    overflow-y: auto;
    overscroll-behavior: contain;
    background: #fff;
    color: var(--ink);
    border-right: 1px solid var(--border);
    border-radius: 0 18px 0 0;
    box-shadow: 12px 0 32px rgba(23, 40, 63, .08);
    transform: translateX(-105%);
    visibility: hidden;
    transition: transform .28s ease, visibility .28s ease;
}
.index-sidebar.open { transform: translateX(0); visibility: visible; }
.index-sidebar .sidebar-title {
    margin: 10px 12px 12px;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.4px;
    color: #8493a4;
}
.index-sidebar .sidebar-link {
    min-height: 46px;
    padding: 12px 14px;
    margin-bottom: 5px;
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 13px;
    font-weight: 650;
    color: #475a70;
    border: 1px solid transparent;
    border-radius: 11px;
    transition: all .2s ease;
}
.index-sidebar .sidebar-link:hover {
    color: var(--teal-dark);
    background: var(--tint);
    border-color: var(--tint-border);
    transform: translateX(2px);
}
.index-sidebar .sidebar-link.active {
    color: #fff;
    background: linear-gradient(110deg, var(--navy), #315a70);
    border-color: transparent;
    box-shadow: 0 5px 12px rgba(28, 48, 75, .15);
}
.index-sidebar .sidebar-link-icon { width: 25px; text-align: center; font-size: 17px; }
.index-sidebar .sidebar-logout {
    display: block;
    margin-top: 8px;
    padding: 10px 12px;
    font-size: 14px;
    font-weight: 600;
    color: var(--danger);
    border: 1px solid transparent;
    border-radius: 10px;
}
.index-sidebar .sidebar-logout:hover { background: #fff1f0; border-color: #f8dedd; }
.index-sidebar .sidebar-profile {
    margin-top: 28px;
    padding-top: 18px;
    border-top: 1px solid var(--border-soft);
}
.sidebar-profile-link { display: block; color: inherit; border-radius: 14px; }
.index-sidebar .sidebar-profile-user {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 8px;
    padding: 12px;
    background: #f7f9fb;
    border-radius: 12px;
}
.sidebar-profile-link:hover .sidebar-profile-user { background: #eefaf8; }
.index-sidebar .sidebar-avatar {
    width: 42px; height: 42px;
    flex: 0 0 auto;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    font-size: 16px;
    font-weight: 800;
    color: var(--teal-dark);
    background: linear-gradient(135deg, #e6f6f2, #e9f0f8);
    border: 1px solid #d6e8e5;
    border-radius: 50%;
}
.index-sidebar .sidebar-avatar img { display: block; width: 100%; height: 100%; object-fit: cover; }
.index-sidebar .sidebar-user-info { display: flex; flex-direction: column; min-width: 0; }
.index-sidebar .sidebar-user-info strong { font-size: 14px; color: var(--ink); overflow-wrap: anywhere; }
.index-sidebar .sidebar-user-info span { font-size: 12px; color: var(--muted); }

/* ---------- Overlay (starts below the header) ---------- */
.index-sidebar-overlay {
    position: fixed;
    inset: var(--header-h) 0 0 0;
    z-index: 1100;
    background: rgba(18, 32, 50, .42);
    -webkit-backdrop-filter: blur(2px);
    backdrop-filter: blur(2px);
    opacity: 0;
    pointer-events: none;
    transition: opacity .25s ease;
}
.index-sidebar-overlay.show { opacity: 1; pointer-events: auto; }



/* =========================================================
   MAIN CONTENT
========================================================= */

.main-content {
    margin-left: 280px;

    padding:
        100px
        55px
        50px;

    min-height: 100vh;
}


/* =========================================================
   WELCOME CARD
========================================================= */

.welcome-card {
    background:
        linear-gradient(
            135deg,
            #e9f4ff,
            #f5eaff
        );

    border-radius: 18px;

    padding: 30px;

    margin-bottom: 22px;

    box-shadow:
        0 5px 15px rgba(0, 0, 0, 0.07);
}


.welcome-content {
    display: flex;

    align-items: center;

    gap: 20px;
}


.welcome-icon {
    font-size: 46px;
}


.welcome-card h1 {
    font-size: 28px;

    margin-bottom: 8px;
}


.welcome-card p {
    max-width: 850px;

    color: #555;

    line-height: 1.55;
}


/* =========================================================
   LEARNING CARD
========================================================= */

.learning-card {
    background: white;

    border-radius: 18px;

    padding: 27px;

    margin-bottom: 28px;

    box-shadow:
        0 5px 14px rgba(0, 0, 0, 0.07);
}


.section-heading {
    display: flex;

    align-items: flex-start;

    gap: 12px;

    margin-bottom: 18px;
}


.section-heading-icon {
    font-size: 27px;
}


.learning-card h2 {
    font-size: 21px;

    margin-bottom: 6px;
}


.learning-card p {
    color: #555;
}


.primary-button {
    display: block;

    width: 100%;

    padding: 15px 20px;

    border: none;

    border-radius: 12px;

    background: #17639a;

    color: white;

    text-align: center;

    font-size: 16px;

    font-weight: 700;

    cursor: pointer;

    transition: 0.2s;
}


.primary-button:hover {
    background: #0f527f;

    transform: translateY(-1px);
}


.small-button {
    width: auto;

    display: inline-block;

    margin-top: 20px;
}


/* =========================================================
   DASHBOARD
========================================================= */

.dashboard-section {
    margin-top: 5px;
}


.dashboard-section > h2 {
    font-size: 21px;

    margin-bottom: 15px;
}


.feature-grid {
    display: grid;

    grid-template-columns:
        repeat(4, minmax(0, 1fr));

    gap: 12px;
}


.feature-card {
    background: white;

    border-radius: 16px;

    padding: 25px 15px 18px;

    text-align: center;

    border-top:
        5px solid #287be8;

    box-shadow:
        0 4px 11px rgba(0, 0, 0, 0.07);

    display: flex;

    flex-direction: column;

    min-height: 260px;
}


.lessons-card {
    border-top-color: #287be8;
}


.investigate-card {
    border-top-color: #8e24aa;
}


.games-card {
    border-top-color: #e28b00;
}


.progress-card {
    border-top-color: #42a847;
}


.feature-icon {
    font-size: 39px;

    margin-bottom: 12px;
}


.feature-card h3 {
    font-size: 18px;

    margin-bottom: 8px;
}


.feature-card p {
    color: #555;

    font-size: 14px;

    line-height: 1.45;

    flex: 1;
}


.feature-button {
    display: block;

    width: 100%;

    padding: 13px 8px;

    border-radius: 10px;

    background: #17639a;

    color: white;

    font-weight: 700;

    margin-top: 14px;

    transition: 0.2s;
}


.feature-button:hover {
    transform: translateY(-2px);
}


.investigate-card .feature-button {
    background: #7b1fa2;
}


.games-card .feature-button {
    background: #d77f00;
}


.progress-card .feature-button {
    background: #399942;
}


/* =========================================================
   QUICK ACTIVITIES
========================================================= */

.quick-section {
    margin-top: 30px;

    padding: 25px;

    background: white;

    border-radius: 18px;

    box-shadow:
        0 4px 11px rgba(0, 0, 0, 0.07);
}


.quick-section h2 {
    font-size: 21px;

    margin-bottom: 16px;
}


.quick-grid {
    display: grid;

    grid-template-columns:
        repeat(3, 1fr);

    gap: 15px;
}


.quick-card {
    display: flex;

    flex-direction: column;

    align-items: center;

    justify-content: center;

    text-align: center;

    padding: 22px 15px;

    border-radius: 14px;

    background: #f1f6ff;

    color: #222;

    transition: 0.2s;
}


.quick-card:hover {
    background: #e2efff;

    transform: translateY(-3px);
}


.quick-icon {
    font-size: 30px;

    margin-bottom: 7px;
}


.quick-title {
    font-size: 16px;

    font-weight: 700;
}


.quick-description {
    color: #666;

    font-size: 13px;

    margin-top: 5px;
}


/* =========================================================
   OBJECTIVE
========================================================= */

.objective-card {
    display: flex;

    gap: 18px;

    align-items: flex-start;

    margin-top: 30px;

    padding: 25px;

    border-radius: 18px;

    background: #fff8dc;

    border-left:
        5px solid #f0b400;

    box-shadow:
        0 4px 10px rgba(0, 0, 0, 0.05);
}


.objective-icon {
    font-size: 32px;
}


.objective-card h2 {
    font-size: 19px;

    margin-bottom: 8px;
}


.objective-card p {
    color: #555;

    line-height: 1.5;
}


/* =========================================================
   GENERAL PAGE HEADER
========================================================= */

.page-header {
    display: flex;

    align-items: center;

    gap: 18px;

    background: white;

    border-radius: 18px;

    padding: 28px;

    margin-bottom: 22px;

    box-shadow:
        0 5px 14px rgba(0, 0, 0, 0.07);
}


.page-header-icon {
    font-size: 45px;
}


.page-header h1 {
    font-size: 28px;

    margin-bottom: 5px;
}


.page-header p {
    color: #666;
}


/* =========================================================
   CONTENT CARD
========================================================= */

.content-card {
    background: white;

    padding: 30px;

    border-radius: 18px;

    box-shadow:
        0 5px 14px rgba(0, 0, 0, 0.07);
}


.content-card h2 {
    margin-bottom: 8px;
}


.content-card > p {
    color: #666;

    line-height: 1.5;
}


.empty-state {
    text-align: center;

    padding: 60px 20px;

    color: #777;
}


.empty-state > div {
    font-size: 55px;

    margin-bottom: 15px;
}


.empty-state h3 {
    color: #333;

    margin-bottom: 7px;
}


/* =========================================================
   INVESTIGATION
========================================================= */

.investigation-box {
    margin-top: 25px;

    padding: 30px;

    border-radius: 15px;

    background: #f6e9ff;

    text-align: center;
}


.investigation-box:first-letter {
    font-size: 40px;
}


.investigation-box h3 {
    margin: 10px 0 7px;
}


.investigation-box p {
    color: #666;
}


/* =========================================================
   GAMES
========================================================= */

.game-grid {
    display: grid;

    grid-template-columns:
        repeat(3, minmax(0, 1fr));

    gap: 18px;
}


.game-card {
    background: white;

    border-radius: 18px;

    padding: 28px;

    box-shadow:
        0 5px 14px rgba(0, 0, 0, 0.07);

    text-align: center;
}


.game-icon {
    font-size: 50px;

    margin-bottom: 15px;
}


.game-card h2 {
    font-size: 19px;

    margin-bottom: 10px;
}


.game-card p {
    color: #666;

    line-height: 1.5;

    min-height: 70px;
}


.game-card button {
    border: none;

    background: #7b1fa2;

    color: white;

    border-radius: 10px;

    padding: 13px 20px;

    font-weight: 700;

    cursor: pointer;

    margin-top: 15px;
}


.game-card button:hover {
    opacity: 0.9;
}


/* =========================================================
   ACTIVITIES
========================================================= */

.activity-list {
    display: flex;

    flex-direction: column;

    gap: 12px;

    margin-top: 22px;
}


.activity-item {
    display: flex;

    align-items: center;

    gap: 18px;

    padding: 20px;

    border-radius: 14px;

    background: #f4f8ff;
}


.activity-item > span {
    font-size: 30px;
}


.activity-item h3 {
    margin-bottom: 5px;
}


.activity-item p {
    color: #666;

    font-size: 14px;
}


/* =========================================================
   PROGRESS
========================================================= */

.progress-grid {
    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 15px;

    margin-bottom: 20px;
}


.stat-card {
    background: white;

    padding: 25px 15px;

    border-radius: 16px;

    text-align: center;

    box-shadow:
        0 5px 13px rgba(0, 0, 0, 0.07);
}


.stat-icon {
    display: block;

    font-size: 30px;

    margin-bottom: 10px;
}


.stat-number {
    display: block;

    font-size: 28px;

    font-weight: 700;

    color: #287be8;
}


.stat-label {
    display: block;

    color: #666;

    font-size: 14px;

    margin-top: 5px;
}


.progress-detail {
    margin-top: 10px;
}


.progress-bar-container {
    height: 18px;

    border-radius: 20px;

    background: #e5e5e5;

    overflow: hidden;

    margin: 20px 0 10px;
}


.progress-bar {
    height: 100%;

    background:
        linear-gradient(
            90deg,
            #287be8,
            #8e24aa
        );

    border-radius: 20px;
}


/* =========================================================
   TEACHER
========================================================= */

.teacher-notice {
    margin-top: 25px;

    padding: 22px;

    border-radius: 14px;

    background: #fff6dd;

    border-left: 5px solid #f0b400;
}


/* =========================================================
   SETTINGS
========================================================= */

.settings-card {
    max-width: 900px;
}


.setting-row {
    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 20px;

    padding: 20px 0;

    border-bottom: 1px solid #eee;
}


.setting-row:last-child {
    border-bottom: none;
}


.setting-row h3 {
    margin-bottom: 5px;
}


.setting-row p {
    color: #666;

    font-size: 14px;
}


/* =========================================================
   TOGGLE SWITCH
========================================================= */

.switch {
    position: relative;

    display: inline-block;

    width: 52px;

    height: 28px;

    flex-shrink: 0;
}


.switch input {
    opacity: 0;

    width: 0;

    height: 0;
}


.slider {
    position: absolute;

    inset: 0;

    cursor: pointer;

    background: #ccc;

    border-radius: 30px;

    transition: 0.2s;
}


.slider::before {
    content: "";

    position: absolute;

    width: 22px;

    height: 22px;

    left: 3px;

    top: 3px;

    background: white;

    border-radius: 50%;

    transition: 0.2s;
}


.switch input:checked + .slider {
    background: #287be8;
}


.switch input:checked + .slider::before {
    transform: translateX(24px);
}


/* =========================================================
   TABLET
========================================================= */

@media (max-width: 1100px) {

    .main-content {
        padding-left: 35px;

        padding-right: 35px;
    }


    .feature-grid {
        grid-template-columns:
            repeat(2, 1fr);
    }


    .game-grid {
        grid-template-columns:
            repeat(2, 1fr);
    }


    .progress-grid {
        grid-template-columns:
            repeat(2, 1fr);
    }

}


/* =========================================================
   MOBILE
========================================================= */

@media (max-width: 800px) {

    .top-header {
        height: 65px;

        padding: 0 15px;
    }


    .brand-name {
        font-size: 19px;
    }


    .brand-subtitle {
        display: none;
    }


    .header-actions {
        display: none;
    }


    .mobile-menu-button {
        display: block;
    }


    .sidebar {
        top: 65px;

        width: 280px;

        transform:
            translateX(-105%);

        transition:
            transform 0.25s ease;
    }


    .sidebar.open {
        transform:
            translateX(0);
    }


    .sidebar-overlay {
        position: fixed;

        display: block;

        inset: 65px 0 0 0;

        background:
            rgba(0, 0, 0, 0.4);

        opacity: 0;

        visibility: hidden;

        transition: 0.25s;

        z-index: 850;
    }


    .sidebar-overlay.active {
        opacity: 1;

        visibility: visible;
    }


    .main-content {
        margin-left: 0;

        padding:
            100px
            15px
            35px;
    }


    .welcome-card {
        padding: 22px;
    }


    .welcome-content {
        align-items: flex-start;
    }


    .welcome-icon {
        font-size: 34px;
    }


    .welcome-card h1 {
        font-size: 22px;
    }


    .welcome-card p {
        font-size: 14px;
    }


    .feature-grid {
        grid-template-columns: 1fr;
    }


    .quick-grid {
        grid-template-columns: 1fr;
    }


    .game-grid {
        grid-template-columns: 1fr;
    }


    .progress-grid {
        grid-template-columns: 1fr 1fr;
    }


    .page-header {
        padding: 22px;
    }


    .page-header-icon {
        font-size: 35px;
    }


    .page-header h1 {
        font-size: 23px;
    }


    .objective-card {
        flex-direction: column;
    }

}


/* =========================================================
   SMALL PHONES
========================================================= */

@media (max-width: 480px) {

    .main-content {
        padding-left: 10px;

        padding-right: 10px;
    }


    .learning-card,
    .content-card,
    .quick-section {
        padding: 20px;
    }


    .progress-grid {
        grid-template-columns: 1fr;
    }


    .setting-row {
        align-items: flex-start;
    }

}

/* ==========================================================
   GLAME STUDENT UI THEME — consistent cream / purple / gold
   Shared across student-facing pages. Layout and functionality
   are intentionally preserved; this layer unifies appearance.
   ========================================================== */
:root {
  --glame-cream: #fff8e6;
  --glame-navy: #172b5b;
  --glame-purple: #6848ed;
  --glame-gold: #ffca3a;
  --glame-blue: #36a8f5;
  --glame-teal: #2fc0a2;
  --glame-coral: #ff686d;
  --glame-lilac: #c9b4ff;
  --glame-white: #ffffff;
  --glame-muted: #66708a;
  --glame-outline: 2px solid var(--glame-navy);
  --glame-shadow: 0 5px 0 var(--glame-navy);
}

/* Shared page foundation */
body {
  font-family: 'Nunito', 'Poppins', 'Trebuchet MS', Arial, sans-serif !important;
  color: var(--glame-navy) !important;
}
.top-header, .investigate-header, .topbar {
  color: var(--glame-navy) !important;
}
.brand-name, .brand-title, .brand-text, .brand-title *, .header-title,
.page-title, .index-page-header h1, .measure-header h1,
.investigate-brand-name, .top-title {
  color: var(--glame-navy) !important;
  font-weight: 900 !important;
  letter-spacing: -.025em;
}
.brand-subtitle, .brand-sub, .top-subtitle, .page-subtitle,
.index-page-header p, .header-subtitle {
  color: var(--glame-muted) !important;
}

/* Common cards, panels, tiles and learning activities */
.card, .progress-card, .activity-card, .games-card, .game-card,
.lesson-card, .investigation-card, .measure-card, .profile-summary,
.profile-grid > .card, .activity-tile, .progress-item,
.index-welcome, .intro-banner, .coin-box {
  border: var(--glame-outline) !important;
  border-radius: 24px !important;
  box-shadow: var(--glame-shadow) !important;
}
.card, .progress-card, .profile-grid > .card { background: var(--glame-white); }
button, .button, .primary-button, .btn, input[type="submit"],
.header-button, .header-btn, .menu-button {
  border-radius: 16px;
  font-family: inherit !important;
  font-weight: 800 !important;
}
.primary-button, .button.primary, .btn-primary, input[type="submit"] {
  background: var(--glame-gold) !important;
  color: var(--glame-navy) !important;
  border: 2px solid var(--glame-navy) !important;
  box-shadow: 0 4px 0 var(--glame-navy) !important;
}
.primary-button:hover, .button.primary:hover, .btn-primary:hover,
input[type="submit"]:hover { filter: brightness(1.03); transform: translateY(-1px); }
input:not([type="checkbox"]):not([type="radio"]), select, textarea {
  border: 2px solid #d5dbee;
  border-radius: 12px;
  color: var(--glame-navy);
  font-family: inherit;
}

/* Sidebar and navigation */
.index-sidebar, .sidebar, .investigate-sidebar {
  background: var(--glame-cream) !important;
  color: var(--glame-navy) !important;
  border-right: 2px solid var(--glame-navy) !important;
}
.sidebar-link, .nav-link, .sidebar-link-icon {
  color: var(--glame-navy) !important;
  font-weight: 750;
}
.sidebar-link.active, .nav-link.active {
  background: var(--glame-purple) !important;
  color: #fff !important;
  border: 2px solid var(--glame-navy) !important;
  border-radius: 14px !important;
}
.sidebar-link.active *, .nav-link.active * { color: #fff !important; }
.header-profile-avatar, .sidebar-avatar, .avatar, .teacher-avatar {
  border: 2px solid var(--glame-navy) !important;
  background: var(--glame-gold) !important;
  color: var(--glame-navy) !important;
  font-weight: 900 !important;
}

/* Dashboard welcome panel: screenshot's signature purple + yellow */
.index-welcome, .welcome-card, .intro-banner {
  background: var(--glame-purple) !important;
  color: #fff !important;
}
.index-welcome h1, .index-welcome h2, .index-welcome p,
.welcome-card h1, .welcome-card h2, .welcome-card p,
.intro-banner h1, .intro-banner h2, .intro-banner p,
.index-welcome strong, .welcome-card strong, .intro-banner strong {
  color: #fff !important;
}

/* Consistent typography scale across every student page */
body { font-size: 16px !important; line-height: 1.5 !important; }
p, li, label, input, select, textarea, button, .button, .btn { font-size: 1rem; }
h1, .page-title, .index-page-header h1, .measure-header h1 { font-size: clamp(1.65rem, 4vw, 2rem) !important; line-height: 1.18 !important; }
h2, .section-title, .card-title { font-size: clamp(1.25rem, 3vw, 1.5rem) !important; line-height: 1.25 !important; }
h3 { font-size: 1.125rem !important; line-height: 1.3 !important; }
small, .muted, .text-muted, .card-description, .activity-description { font-size: .875rem !important; line-height: 1.45 !important; }

/* Consistent headings and spacing rhythm */
h1, h2, h3, h4, .section-title, .card-title {
  color: var(--glame-navy);
  font-weight: 900 !important;
  letter-spacing: -.02em;
}
.section-title { margin-bottom: 12px; }
small, .muted, .text-muted, .card-description, .activity-description {
  color: var(--glame-muted);
}

/* Colorful learning tiles echoing the supplied dashboard reference */
.activity-card.measure, .stat-blue, .tile-blue { background: var(--glame-blue) !important; }
.activity-card.lessons, .stat-teal, .tile-teal { background: var(--glame-teal) !important; }
.activity-card.games, .stat-coral, .tile-coral { background: var(--glame-coral) !important; }
.activity-card.investigate, .stat-gold, .tile-gold { background: var(--glame-gold) !important; }
.activity-card, .lesson-card, .investigation-card, .measure-card { color: var(--glame-navy); }

/* Responsive guardrails: avoid horizontal page overflow on phones */
html, body { max-width: 100%; overflow-x: hidden; }
img, video, canvas, svg { max-width: 100%; }
@media (max-width: 700px) {
  .index-content-container, .investigate-container, .profile-container,
  .progress-container, .content { width: 100% !important; max-width: 100% !important; }
  .index-content-container, .investigate-container, .profile-container,
  .progress-container { padding-left: 16px !important; padding-right: 16px !important; }
  .activity-card, .lesson-card, .investigation-card, .measure-card,
  .card, .progress-card { max-width: 100%; }
  table { width: 100%; }
}


/* ===== INLINED FROM assets/css/student-theme.css ===== */
/* GLAME shared student visual theme — based on the supplied dashboard reference */
:root{--gl-cream:#fff8e7;--gl-purple:#6846f4;--gl-yellow:#ffca35;--gl-navy:#172b5c;--gl-blue:#36a8f5;--gl-teal:#2dc1a2;--gl-coral:#ff686d;--gl-lilac:#c9b4ff;--gl-white:#fff;--gl-muted:#65708a;--gl-border:3px solid var(--gl-navy);--gl-shadow:0 5px 0 var(--gl-navy);--gl-radius:24px}
html{background:var(--gl-cream)!important;scroll-behavior:smooth}
body{background:var(--gl-cream)!important;color:var(--gl-navy)!important;font-family:Nunito,'Trebuchet MS',Arial,sans-serif!important;font-size:15px;line-height:1.5}
body *{box-sizing:border-box}
h1,h2,h3,h4,h5,h6,.page-title,.section-title{color:var(--gl-navy)!important;font-weight:800!important;letter-spacing:-.02em}
.top-header,.topbar,.navbar,.main-header,.site-header{background:var(--gl-cream)!important;color:var(--gl-navy)!important;border-color:var(--gl-navy)!important;box-shadow:none!important}
main,.main-content,.page-content,.content,.dashboard-content,.container,.page-container{color:var(--gl-navy)}
.card,.stat-card,.overview-card,.lesson-card,.game-card,.activity-card,.progress-card,.profile-card,.content-card,.feature-card,.panel,.widget,.section-card,.investigation-card{border:var(--gl-border)!important;border-radius:var(--gl-radius)!important;background:var(--gl-white)!important;color:var(--gl-navy)!important;box-shadow:var(--gl-shadow)!important;overflow:hidden}
button,.btn,a.btn,input[type=submit],input[type=button],.primary-btn,.primary-button,.action-btn{border:2px solid var(--gl-navy)!important;border-radius:16px!important;font:inherit;font-weight:800!important;transition:transform .15s ease,filter .15s ease;box-shadow:0 3px 0 var(--gl-navy)}
button:hover,.btn:hover,a.btn:hover,input[type=submit]:hover,input[type=button]:hover,.primary-btn:hover,.primary-button:hover,.action-btn:hover{transform:translateY(-1px);filter:brightness(1.03)}
.btn-primary,.primary-btn,.primary-button,.button-primary,input[type=submit]{background:var(--gl-yellow)!important;color:var(--gl-navy)!important}
.btn-secondary,.secondary-btn,.button-secondary{background:#fff!important;color:var(--gl-navy)!important}
a{color:var(--gl-purple)}
input,select,textarea{border:2px solid #b8c2dd!important;border-radius:12px!important;color:var(--gl-navy)!important;background:#fff!important;font:inherit!important;max-width:100%}
input:focus,select:focus,textarea:focus{outline:3px solid #d7ccff!important;border-color:var(--gl-purple)!important}
table{width:100%;border-collapse:separate;border-spacing:0;border:2px solid var(--gl-navy);border-radius:16px;overflow:hidden;background:#fff;color:var(--gl-navy)}
th{background:#eee9ff!important;color:var(--gl-navy)!important;font-weight:800!important}td,th{padding:12px;border-bottom:1px solid #e4e8f2;text-align:left}tr:last-child td{border-bottom:0}
.badge,.pill,.status-badge{border-radius:999px!important;font-weight:800!important}
.sidebar,.side-nav,.sidebar-nav{background:var(--gl-cream)!important;border-color:var(--gl-navy)!important;color:var(--gl-navy)!important}
.sidebar a,.side-nav a,.sidebar-nav a{color:var(--gl-navy)!important;border-radius:12px}
.sidebar a.active,.side-nav a.active,.sidebar-nav a.active{background:var(--gl-yellow)!important;color:var(--gl-navy)!important}
img{max-width:100%;height:auto}
@media(max-width:700px){body{font-size:14px!important}.container,.page-container,.main-content,.page-content{width:100%!important;max-width:100%!important;padding-left:14px!important;padding-right:14px!important}.card,.stat-card,.overview-card,.lesson-card,.game-card,.activity-card,.progress-card,.profile-card,.content-card,.feature-card,.panel,.widget,.section-card,.investigation-card{border-radius:20px!important}.table-responsive{overflow-x:auto}table{font-size:13px}td,th{padding:9px 8px}}

</style>

<style id="glame-consistent-navigation-theme">
/* Shared GLAME navigation theme — applied consistently across student pages */
:root {
  --glame-cream: #fffaf0;
  --glame-purple: #59408f;
  --glame-purple-dark: #39275f;
  --glame-lilac: #eee7fb;
  --glame-yellow: #ffd66b;
  --glame-ink: #29233b;
  --glame-border: #e4dcef;
}
/* Main top bar */
.top-header, header.top-header, .topbar, .top-bar, .main-topbar, .dashboard-header {
  background: var(--glame-purple) !important;
  color: #fff !important;
  border-bottom: 3px solid var(--glame-yellow) !important;
  box-shadow: 0 4px 14px rgba(57,39,95,.14) !important;
}
.top-header *, header.top-header *, .topbar *, .top-bar *, .main-topbar *, .dashboard-header * {
  color: inherit;
}
.top-header a, .topbar a, .top-bar a, .main-topbar a, .dashboard-header a { color:#fff !important; }
.top-header button, .topbar button, .top-bar button, .main-topbar button, .dashboard-header button {
  border-radius: 10px;
}
/* Mobile menu button: same strong color on every page */
.index-menu-button, .menu-button, .mobile-menu-button, button[aria-label*="menu" i] {
  background: var(--glame-yellow) !important;
  color: var(--glame-purple-dark) !important;
  border: 2px solid rgba(255,255,255,.7) !important;
  box-shadow: 0 3px 10px rgba(35,23,58,.18) !important;
  font-weight: 800 !important;
}
.index-menu-button:hover, .menu-button:hover, .mobile-menu-button:hover,
.index-menu-button:focus-visible, .menu-button:focus-visible, .mobile-menu-button:focus-visible {
  background: #ffe49a !important;
  color: var(--glame-purple-dark) !important;
  transform: translateY(-1px);
  outline: 2px solid #fff !important;
  outline-offset: 2px;
}
/* Sidebar and its active/current link */
.index-sidebar, .sidebar, .student-sidebar, .mobile-sidebar {
  background: var(--glame-cream) !important;
  border-right: 1px solid var(--glame-border) !important;
  box-shadow: 5px 0 22px rgba(57,39,95,.13) !important;
}
.index-sidebar .sidebar-title, .sidebar .sidebar-title, .student-sidebar .sidebar-title {
  color: var(--glame-purple) !important;
}
.index-sidebar .sidebar-link, .sidebar .sidebar-link, .student-sidebar .sidebar-link,
.mobile-sidebar a {
  color: var(--glame-ink) !important;
  border-radius: 11px !important;
  transition: background .18s ease, color .18s ease, transform .18s ease;
}
.index-sidebar .sidebar-link:hover, .sidebar .sidebar-link:hover, .student-sidebar .sidebar-link:hover,
.mobile-sidebar a:hover {
  background: var(--glame-lilac) !important;
  color: var(--glame-purple-dark) !important;
}
.index-sidebar .sidebar-link.active, .sidebar .sidebar-link.active,
.student-sidebar .sidebar-link.active, .mobile-sidebar a.active {
  background: var(--glame-purple) !important;
  color: #fff !important;
  box-shadow: 0 3px 8px rgba(57,39,95,.16);
}
.index-sidebar .sidebar-link.active *, .sidebar .sidebar-link.active *,
.student-sidebar .sidebar-link.active * { color: inherit !important; }
/* Responsive safety: keep the menu usable and avoid horizontal overflow */
@media (max-width: 768px) {
  .index-menu-button, .menu-button, .mobile-menu-button {
    width: 44px !important; height: 44px !important;
    left: 10px !important; top: 10px !important;
    border-radius: 12px !important; z-index: 1201 !important;
  }
  .index-sidebar, .sidebar, .student-sidebar, .mobile-sidebar {
    max-width: min(84vw, 300px) !important;
    box-sizing: border-box !important;
  }
  .top-header, header.top-header, .topbar, .top-bar, .main-topbar, .dashboard-header {
    min-height: 62px;
  }
}
</style>

<link rel="stylesheet" href="assets/css/glame-student-layout.css?v=4">

<style id="profile-exact-lessons-header-sidebar">
:root {
    --header-h: 76px;
    --menu-size: 42px;
    --sidebar-w: min(300px, 84vw);
    --ink: #17283f;
    --muted: #64748b;
    --navy: #1c304b;
    --teal: #55bcae;
    --teal-dark: #218d87;
    --border: #dce5ee;
    --border-soft: #e9eef3;
    --tint: #eef8f6;
    --tint-border: #d9efea;
    --danger: #b64d4d;
}
html, body { max-width:100%; overflow-x:hidden; }
body { padding-top:0 !important; }
.top-header {
    position:fixed !important; top:0 !important; left:0 !important; right:0 !important;
    z-index:1000 !important; width:100% !important; height:var(--header-h) !important;
    min-height:var(--header-h) !important; box-sizing:border-box !important;
    padding:10px 24px !important; display:flex !important; align-items:center !important;
    justify-content:center !important; background:rgba(255,255,255,.96) !important;
    color:var(--ink) !important; border:0 !important; border-bottom:1px solid var(--border) !important;
    border-radius:0 !important; box-shadow:0 4px 18px rgba(23,40,63,.045) !important;
    -webkit-backdrop-filter:blur(12px) !important; backdrop-filter:blur(12px) !important;
}
.top-header .header-left {
    position:absolute !important; inset:0 auto 0 0 !important; width:100% !important;
    display:flex !important; align-items:center !important; justify-content:center !important;
}
.top-header .brand {
    position:absolute !important; left:50% !important; top:50% !important;
    transform:translate(-50%,-50%) !important; display:flex !important;
    align-items:center !important; justify-content:center !important; gap:10px !important;
    min-width:0 !important; max-width:calc(100% - 190px) !important;
    margin:0 !important; text-align:center !important; text-decoration:none !important;
    pointer-events:auto !important;
}
.top-header .brand-logo {
    width:44px !important; height:44px !important; min-width:44px !important;
    flex:0 0 44px !important; padding:5px !important; display:flex !important;
    align-items:center !important; justify-content:center !important; box-sizing:border-box !important;
    background:#eef5f8 !important; border:1px solid #d7e3ea !important; border-radius:15px !important;
}
.top-header .brand-logo img { display:block !important; width:100% !important; height:100% !important; object-fit:contain !important; }
.top-header .brand-text { min-width:0 !important; text-align:center !important; }
.top-header .brand-name {
    margin:0 !important; font-size:22px !important; line-height:1.2 !important;
    font-weight:850 !important; letter-spacing:1.5px !important; color:transparent !important;
    background:linear-gradient(90deg,#1685d1,#218d87,#7b55cf) !important;
    -webkit-background-clip:text !important; background-clip:text !important;
    -webkit-text-fill-color:transparent !important;
}
.top-header .brand-subtitle {
    display:block !important; margin-top:2px !important; font-size:10px !important;
    line-height:1.4 !important; font-weight:700 !important; letter-spacing:.7px !important;
    color:var(--muted) !important; white-space:nowrap !important; overflow:hidden !important;
    text-overflow:ellipsis !important;
}
.top-header .header-actions {
    position:absolute !important; top:50% !important; right:24px !important;
    transform:translateY(-50%) !important; display:flex !important; align-items:center !important;
    justify-content:flex-end !important; gap:9px !important; margin:0 !important; z-index:2 !important;
}
.top-header .header-button {
    width:39px !important; height:39px !important; min-width:39px !important; min-height:39px !important;
    box-sizing:border-box !important; display:inline-flex !important; align-items:center !important;
    justify-content:center !important; overflow:hidden !important; padding:0 !important;
    border:1px solid #dbe5ec !important; border-radius:13px !important; background:#f0f5f8 !important;
    color:#172b43 !important; font-size:19px !important; line-height:1 !important; text-decoration:none !important;
}
.top-header .header-button:hover { background:#e5f4f1 !important; border-color:#c7e6e0 !important; }
.top-header .header-profile-avatar {
    width:42px !important; height:42px !important; min-width:42px !important; min-height:42px !important;
    display:inline-flex !important; align-items:center !important; justify-content:center !important;
    overflow:hidden !important; border:2px solid #d9e8eb !important; border-radius:50% !important;
    background:linear-gradient(135deg,#218d87,#6bc7b6) !important; color:#fff !important;
    font-size:16px !important; font-weight:800 !important;
}
.top-header .header-profile-avatar img { display:block !important; width:100% !important; height:100% !important; object-fit:cover !important; }
#profileMenuButton.menu-button {
    position:fixed !important; top:17px !important; left:16px !important; z-index:1210 !important;
    width:42px !important; height:42px !important; min-width:42px !important; min-height:42px !important;
    padding:0 !important; display:flex !important; align-items:center !important; justify-content:center !important;
    box-sizing:border-box !important; border:1px solid rgba(23,43,67,.18) !important;
    border-radius:12px !important; background:linear-gradient(135deg,#d5eaf5 0%,#63c5b5 100%) !important;
    color:#172b43 !important; font-size:23px !important; font-weight:800 !important; line-height:1 !important;
    box-shadow:0 4px 12px rgba(23,43,67,.18) !important; cursor:pointer !important;
}
#profileMenuButton.menu-button:hover { background:linear-gradient(135deg,#b9dfed 0%,#42b6a7 100%) !important; }
.index-sidebar {
    position:fixed !important; top:var(--header-h) !important; left:0 !important; z-index:1150 !important;
    width:var(--sidebar-w) !important; height:calc(100vh - var(--header-h)) !important;
    height:calc(100dvh - var(--header-h)) !important; padding:22px 16px 26px !important;
    overflow-y:auto !important; overscroll-behavior:contain !important; background:#fff !important;
    color:var(--ink) !important; border-right:1px solid var(--border) !important;
    border-radius:0 18px 0 0 !important; box-shadow:12px 0 32px rgba(23,40,63,.08) !important;
    transform:translateX(-105%) !important; visibility:hidden !important;
    transition:transform .28s ease, visibility .28s ease !important;
}
.index-sidebar.open { transform:translateX(0) !important; visibility:visible !important; }
.index-sidebar .sidebar-title { margin:10px 12px 12px !important; font-size:10px !important; font-weight:800 !important; letter-spacing:1.4px !important; color:#8493a4 !important; }
.index-sidebar .sidebar-link {
    min-height:46px !important; padding:12px 14px !important; margin-bottom:5px !important;
    display:flex !important; align-items:center !important; gap:12px !important; font-size:13px !important;
    font-weight:650 !important; color:#475a70 !important; border:1px solid transparent !important;
    border-radius:11px !important; transition:all .2s ease !important;
}
.index-sidebar .sidebar-link:hover { color:var(--teal-dark) !important; background:var(--tint) !important; border-color:var(--tint-border) !important; transform:translateX(2px) !important; }
.index-sidebar .sidebar-link.active { color:#fff !important; background:linear-gradient(110deg,var(--navy),#315a70) !important; border-color:transparent !important; box-shadow:0 5px 12px rgba(28,48,75,.15) !important; }
.index-sidebar .sidebar-link-icon { width:25px !important; text-align:center !important; font-size:17px !important; }
.index-sidebar .sidebar-logout { display:block !important; margin-top:8px !important; padding:10px 12px !important; font-size:14px !important; font-weight:600 !important; color:var(--danger) !important; border:1px solid transparent !important; border-radius:10px !important; }
.index-sidebar .sidebar-logout:hover { background:#fff1f0 !important; border-color:#f8dedd !important; }
.index-sidebar .sidebar-profile { margin-top:28px !important; padding-top:18px !important; border-top:1px solid var(--border-soft) !important; }
.index-sidebar .sidebar-profile-link { display:block !important; color:inherit !important; border-radius:14px !important; }
.index-sidebar .sidebar-profile-user { display:flex !important; align-items:center !important; gap:10px !important; margin-top:8px !important; padding:12px !important; background:#f7f9fb !important; border-radius:12px !important; }
.index-sidebar .sidebar-profile-link:hover .sidebar-profile-user { background:#eefaf8 !important; }
.index-sidebar .sidebar-avatar { width:42px !important; height:42px !important; flex:0 0 auto !important; display:inline-flex !important; align-items:center !important; justify-content:center !important; overflow:hidden !important; font-size:16px !important; font-weight:800 !important; color:var(--teal-dark) !important; background:linear-gradient(135deg,#e6f6f2,#e9f0f8) !important; border:1px solid #d6e8e5 !important; border-radius:50% !important; }
.index-sidebar .sidebar-avatar img { display:block !important; width:100% !important; height:100% !important; object-fit:cover !important; }
.index-sidebar .sidebar-user-info { display:flex !important; flex-direction:column !important; min-width:0 !important; }
.index-sidebar .sidebar-user-info strong { font-size:14px !important; color:var(--ink) !important; overflow-wrap:anywhere !important; }
.index-sidebar .sidebar-user-info span { font-size:12px !important; color:var(--muted) !important; }
.index-sidebar-overlay {
    position:fixed !important; inset:var(--header-h) 0 0 0 !important; z-index:1100 !important;
    background:rgba(18,32,50,.42) !important; -webkit-backdrop-filter:blur(2px) !important;
    backdrop-filter:blur(2px) !important; opacity:0 !important; pointer-events:none !important;
    transition:opacity .25s ease !important;
}
.index-sidebar-overlay.show { opacity:1 !important; pointer-events:auto !important; }
.profile-container { margin-top:var(--header-h) !important; }
@media (max-width:650px) {
    :root { --header-h:66px; --menu-size:38px; }
    .top-header { height:66px !important; min-height:66px !important; padding:8px 10px 8px 60px !important; }
    .top-header .brand { left:60px !important; right:auto !important; top:50% !important; transform:translateY(-50%) !important; justify-content:flex-start !important; gap:7px !important; max-width:calc(100% - 160px) !important; }
    .top-header .brand-logo { width:37px !important; height:37px !important; min-width:37px !important; flex-basis:37px !important; padding:4px !important; border-radius:12px !important; }
    .top-header .brand-name { font-size:17px !important; }
    .top-header .brand-subtitle { font-size:8px !important; letter-spacing:.35px !important; max-width:190px !important; }
    .top-header .header-actions { right:9px !important; gap:5px !important; }
    .top-header .header-button { width:34px !important; height:34px !important; min-width:34px !important; min-height:34px !important; border-radius:10px !important; font-size:15px !important; }
    .top-header .header-profile-avatar { width:34px !important; height:34px !important; min-width:34px !important; min-height:34px !important; font-size:14px !important; }
    #profileMenuButton.menu-button { top:14px !important; left:10px !important; width:38px !important; height:38px !important; min-width:38px !important; min-height:38px !important; font-size:22px !important; }
    .profile-container { margin-top:var(--header-h) !important; }
}
@media (max-width:380px) {
    .top-header .brand-subtitle { display:none !important; }
    .top-header .brand-name { font-size:15px !important; }
    .top-header .header-actions { right:6px !important; }
    .top-header .header-button, .top-header .header-profile-avatar { width:30px !important; height:30px !important; min-width:30px !important; min-height:30px !important; }
}
@media (prefers-reduced-motion:reduce) { .index-sidebar, .index-sidebar-overlay { transition:none !important; } }
</style>


<style id="glame-student-polish">

/* GLAME student UI refinement — page-local design layer */
:root {
  --glame-purple:#7650B8; --glame-purple-deep:#55358D; --glame-cream:#FFF8E9;
  --glame-white:#FFFFFF; --glame-yellow:#FFD65A; --glame-teal:#65C9C0;
  --glame-coral:#FF8C78; --glame-ink:#24304A; --glame-muted:#74788A;
  --glame-border:#E8E1F0; --glame-shadow:0 12px 32px rgba(65,43,104,.09);
  --glame-radius:20px;
}
html { scroll-behavior:smooth; }
body { color:var(--glame-ink); background:var(--glame-cream); font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif; }
button, input, select, textarea { font:inherit; }
button, a, input, select, textarea { -webkit-tap-highlight-color:transparent; }
a { transition:color .18s ease, background-color .18s ease, transform .18s ease; }
:where(button,[type=button],[type=submit],.btn,.primary-button,.secondary-button,.activity-button,.game-button,.challenge-button,.start-button,.next-button,.check-button,.investigation-button) {
  transition:transform .18s ease,box-shadow .18s ease,background-color .18s ease,border-color .18s ease;
}
:where(button,[type=button],[type=submit],.btn,.primary-button,.secondary-button,.activity-button,.game-button,.challenge-button,.start-button,.next-button,.check-button,.investigation-button):focus-visible,
a:focus-visible,input:focus-visible,select:focus-visible,textarea:focus-visible {
  outline:3px solid rgba(255,214,90,.95); outline-offset:3px;
}
:where(input:not([type=checkbox]):not([type=radio]),select,textarea) {
  max-width:100%; border-color:var(--glame-border); border-radius:12px;
}
:where(input:not([type=checkbox]):not([type=radio]),select,textarea):focus {
  border-color:var(--glame-purple); box-shadow:0 0 0 3px rgba(118,80,184,.13); outline:none;
}
:where(.index-sidebar,.sidebar,.investigate-sidebar) {
  background:linear-gradient(180deg,#55358D 0%,#6744A2 58%,#7650B8 100%);
  box-shadow:8px 0 28px rgba(57,36,91,.10);
}
:where(.top-header,.topbar,.investigate-header) {
  background:linear-gradient(110deg,#7650B8 0%,#6843A0 100%);
  color:#fff; box-shadow:0 8px 24px rgba(85,53,141,.12);
}
:where(.index-sidebar,.sidebar,.investigate-sidebar) :where(.sidebar-link,.nav-link) {
  border-radius:12px; transition:background .18s ease,transform .18s ease;
}
:where(.index-sidebar,.sidebar,.investigate-sidebar) :where(.sidebar-link,.nav-link):hover {
  background:rgba(255,255,255,.13); transform:translateX(2px);
}
:where(.index-sidebar,.sidebar,.investigate-sidebar) :where(.sidebar-link.active,.nav-link.active) {
  background:var(--glame-yellow); color:var(--glame-purple-deep); font-weight:750;
  box-shadow:0 5px 14px rgba(35,20,65,.12);
}
:where(.index-sidebar,.sidebar,.investigate-sidebar) :where(.sidebar-link.active,.nav-link.active) .sidebar-link-icon,
:where(.index-sidebar,.sidebar,.investigate-sidebar) :where(.sidebar-link.active,.nav-link.active) .nav-icon { color:var(--glame-purple-deep); }
:where(.index-menu-button,.menu-button,.investigate-menu-button) {
  background:var(--glame-yellow)!important; color:var(--glame-purple-deep)!important;
  border:0!important; border-radius:12px!important; box-shadow:0 5px 14px rgba(35,20,65,.14);
  min-width:42px; min-height:42px;
}
:where(.index-menu-button,.menu-button,.investigate-menu-button):hover { transform:translateY(-1px); }
:where(.index-page-header,.games-header,.measure-header,.investigate-intro,.page-title) { margin-bottom:24px; }
:where(.index-page-header h1,.games-header h1,.measure-header h1,.investigate-intro h1,.page-title h1) { color:var(--glame-ink); letter-spacing:-.035em; line-height:1.15; }
:where(.index-card,.index-feature-card,.index-quick-card,.activity-card,.game-card,.measurement-card,.challenge-card,.investigation-card,.progress-card,.achievement-card,.card,.detail-card,.completion-card,.guide-panel,.intro-banner) {
  border:1px solid var(--glame-border); border-radius:var(--glame-radius); box-shadow:var(--glame-shadow);
  transition:transform .2s ease,box-shadow .2s ease,border-color .2s ease;
}
:where(.index-feature-card,.index-quick-card,.activity-card,.game-card,.measurement-card,.challenge-card,.investigation-card,.achievement-card,.card):hover {
  border-color:#D4C4EA; box-shadow:0 16px 34px rgba(65,43,104,.12);
}
:where(.activity-button,.game-button,.challenge-button,.start-button,.next-button,.check-button,.investigation-button,.primary-button,.btn.primary,.index-feature-button) {
  border-radius:12px; font-weight:750; min-height:44px;
}
:where(.activity-button,.game-button,.challenge-button,.start-button,.next-button,.check-button,.investigation-button,.primary-button,.btn.primary,.index-feature-button):hover {
  transform:translateY(-1px); box-shadow:0 8px 18px rgba(85,53,141,.18);
}
:where(.activity-icon,.game-card-icon,.measurement-card-icon,.investigation-card-icon,.index-feature-icon,.index-quick-icon) { border-radius:16px; }
:where(.flash,.message,.activity-feedback,.feedback-box,.result-message,.reset-message,.reset-success,.reset-error) { border-radius:14px; }
img { max-width:100%; }
@media (prefers-reduced-motion:reduce) {
  *,*::before,*::after { scroll-behavior:auto!important; animation-duration:.01ms!important; animation-iteration-count:1!important; transition-duration:.01ms!important; }
}
@media (max-width:760px) {
  :where(.index-content-container,.main,.investigate-container,.profile-container,.progress-container) { width:100%; max-width:100%; }
  :where(.index-page-header,.games-header,.measure-header,.investigate-intro,.page-title) { margin-bottom:18px; }
  :where(.index-feature-grid,.index-quick-grid,.activities-grid,.measurement-grid,.investigation-grid,.badge-grid,.profile-grid,.form-grid) { grid-template-columns:minmax(0,1fr)!important; }
  :where(.activity-card,.game-card,.measurement-card,.challenge-card,.investigation-card,.progress-card,.achievement-card,.card) { min-width:0; }
  :where(.top-header,.topbar,.investigate-header) { max-width:100%; }
}
@media (max-width:380px) {
  :where(.index-content-container,.index-main-content,.main,.investigate-page,.profile-container) { padding-left:12px!important; padding-right:12px!important; }
  :where(.activity-button,.game-button,.challenge-button,.start-button,.next-button,.check-button,.investigation-button,.primary-button,.secondary-button) { max-width:100%; white-space:normal; }
}


/* Profile: accessible form layout, account summary, and photo upload */
.profile-container { max-width:1120px; margin-inline:auto; min-width:0; }
.profile-grid { align-items:start; gap:22px; }
.profile-grid .card { background:#fff; padding:clamp(18px,2.5vw,28px); }
.profile-summary { text-align:center; background:linear-gradient(160deg,#fff 0%,#F7F1FF 100%)!important; }
.profile-picture { border:4px solid #fff; box-shadow:0 0 0 2px #DCCEF1,0 10px 24px rgba(85,53,141,.15); object-fit:cover; }
.member-info-row { border-bottom:1px solid var(--glame-border); padding:12px 0; gap:12px; }
.member-info-row:last-child { border-bottom:0; }
.form-grid { gap:18px; }
.form-group { min-width:0; }
.form-group label { display:block; margin-bottom:7px; color:var(--glame-ink); font-weight:700; }
.form-group input,.form-group select,.form-group textarea { width:100%; box-sizing:border-box; min-height:44px; padding:10px 12px; }
.photo-upload-area { border:1.5px dashed #C8B5E5; border-radius:18px; background:#FBF8FF; padding:20px; }
.button-row { display:flex; flex-wrap:wrap; gap:10px; }
.message { padding:13px 16px; }
@media(max-width:760px) { .button-row > * { flex:1 1 100%; } }

</style>

<style id="glame-reference-redesign">
:root{
 --glame-purple:#7650B8;--glame-purple-dark:#55358D;--glame-cream:#FFF8E9;
 --glame-white:#FFFFFF;--glame-yellow:#FFD65A;--glame-teal:#65C9C0;
 --glame-coral:#FF8C78;--glame-navy:#24304A;--glame-muted:#74788A;
 --glame-line:#24304A;--glame-soft-line:#E8E1F0;
 --glame-card-shadow:0 5px 0 #24304A;--glame-radius:22px;
}
html{background:var(--glame-cream);scroll-behavior:smooth}
body{
 background:var(--glame-cream)!important;color:var(--glame-navy)!important;
 font-family:Inter,"Nunito",ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif!important;
}
body::before{background:transparent!important;opacity:0!important;content:none!important}
main,.main-content,.content,.page-content,.dashboard-content,.student-content,.container,.page-container{
 color:var(--glame-navy);
}
h1,h2,h3,h4,h5,h6{color:var(--glame-navy);letter-spacing:-.025em;line-height:1.2}
h1{font-weight:850}
p,.muted,.text-muted,.subtitle,.description{color:var(--glame-muted)}
/* White surfaces with the reference's confident navy outline and small offset shadow. */
.card,.panel,.content-card,.stat-card,.activity-card,.lesson-card,.game-card,.investigation-card,
.progress-card,.profile-card,.quick-action-card,.dashboard-card,.section-card,.result-card,
.question-card,.info-card,.achievement-card,.metric-card,.tool-card,.measure-card{
 background:var(--glame-white);
 border:2px solid var(--glame-navy);
 border-radius:var(--glame-radius);
 box-shadow:var(--glame-card-shadow);
 color:var(--glame-navy);
}
button,.btn,[type=button],[type=submit],.button,.primary-button,.secondary-button,
.start-button,.play-button,.action-button,.check-button,.next-button{
 min-height:42px;border-radius:15px;font-weight:800;
 transition:transform .16s ease,box-shadow .16s ease,filter .16s ease;
}
button:hover,.btn:hover,[type=button]:hover,[type=submit]:hover,.button:hover{
 transform:translateY(-1px);filter:brightness(1.02)
}
button:active,.btn:active,[type=button]:active,[type=submit]:active{transform:translateY(1px)}
:focus-visible{outline:3px solid var(--glame-yellow)!important;outline-offset:3px}
input:not([type=checkbox]):not([type=radio]),select,textarea{
 max-width:100%;background:#fff;border:2px solid var(--glame-navy)!important;
 border-radius:12px!important;color:var(--glame-navy);padding:10px 12px;
}
label{font-weight:750;color:var(--glame-navy)}
table{width:100%;border-collapse:separate;border-spacing:0;border-radius:14px;overflow:hidden}
th{background:#F0E9FB;color:var(--glame-navy);font-weight:800}
td,th{padding:12px;border-bottom:1px solid var(--glame-soft-line)}
tr:last-child td{border-bottom:0}
.badge,.status-badge,.pill,.tag{border-radius:999px;font-weight:800}
img{max-width:100%;height:auto}
svg,canvas{max-width:100%}
a{color:var(--glame-purple-dark)}
/* GLAME navigation: cream shell, purple identity, yellow menu control. */
.top-header,header.top-header,.topbar,.top-bar,.main-topbar,.dashboard-header,.investigate-header{
 background:var(--glame-cream)!important;color:var(--glame-navy)!important;
 border-bottom:2px solid var(--glame-navy)!important;box-shadow:none!important;
}
.top-header a,.topbar a,.top-bar a,.main-topbar a,.dashboard-header a{color:var(--glame-navy)!important}
.index-sidebar,.sidebar,.student-sidebar,.mobile-sidebar,.investigate-sidebar{
 background:var(--glame-cream)!important;color:var(--glame-navy)!important;
 border-right:2px solid var(--glame-navy)!important;box-shadow:none!important
}
.index-sidebar a,.sidebar a,.student-sidebar a,.mobile-sidebar a,.investigate-sidebar a{
 color:var(--glame-navy)!important;border-radius:12px!important
}
.index-sidebar a:hover,.sidebar a:hover,.student-sidebar a:hover,.mobile-sidebar a:hover,
.investigate-sidebar a:hover{background:#EEE6FA!important;color:var(--glame-purple-dark)!important}
.index-sidebar a.active,.sidebar a.active,.student-sidebar a.active,.mobile-sidebar a.active,
.investigate-sidebar a.active,[aria-current=page]{
 background:var(--glame-purple)!important;color:#fff!important
}
.index-menu-button,.menu-button,.mobile-menu-button,button[aria-label*="menu" i]{
 background:var(--glame-yellow)!important;color:var(--glame-purple-dark)!important;
 border:2px solid var(--glame-navy)!important;border-radius:15px!important;
 box-shadow:0 3px 0 var(--glame-navy)!important
}
/* Avoid accidental pink page-wide backgrounds from legacy rules. */
body,.app,.app-container,.page-wrapper,.main-wrapper,.content-wrapper,.dashboard-wrapper{
 background-color:var(--glame-cream)!important
}
.alert,.notice,.feedback,.message{border-radius:14px}
@media(max-width:700px){
 body{overflow-x:hidden}
 main,.main-content,.content,.page-content,.dashboard-content,.student-content,.container,.page-container{
  min-width:0;max-width:100%;box-sizing:border-box
 }
 .card,.panel,.content-card,.stat-card,.activity-card,.lesson-card,.game-card,.investigation-card,
 .progress-card,.profile-card,.quick-action-card,.dashboard-card,.section-card,.result-card,
 .question-card,.info-card,.achievement-card,.metric-card,.tool-card,.measure-card{
  border-radius:18px;box-shadow:0 4px 0 var(--glame-navy);min-width:0
 }
 table{display:block;max-width:100%;overflow-x:auto}
 button,.btn,[type=button],[type=submit],.button{max-width:100%;white-space:normal}
}
@media(prefers-reduced-motion:reduce){
 *,*::before,*::after{scroll-behavior:auto!important;transition:none!important;animation:none!important}
}

/* ========================================================= TOPBAR — MATCH ACTIVITIES.PHP ========================================================= */
.top-header{position:fixed!important;top:0!important;left:0!important;right:0!important;height:var(--header-h,76px)!important;min-height:var(--header-h,76px)!important;box-sizing:border-box!important;padding:8px 24px!important;display:flex!important;align-items:center!important;justify-content:center!important;background:rgba(255,255,255,.96)!important;color:var(--glame-ink)!important;border-bottom:1px solid var(--glame-border)!important;box-shadow:0 4px 18px rgba(23,40,63,.045)!important;-webkit-backdrop-filter:blur(12px)!important;backdrop-filter:blur(12px)!important;z-index:1200!important}
.top-header>.brand{position:absolute!important;left:50%!important;top:50%!important;transform:translate(-50%,-50%)!important;display:flex!important;align-items:center!important;justify-content:center!important;gap:10px!important;min-width:0!important;max-width:calc(100% - 180px)!important;text-align:center!important;text-decoration:none!important}
.top-header .brand-logo{width:44px!important;height:44px!important;padding:5px!important;flex:0 0 44px!important;display:flex!important;align-items:center!important;justify-content:center!important;background:#eef5f8!important;border:1px solid #d7e3ea!important;border-radius:15px!important;box-sizing:border-box!important}
.top-header .brand-logo img{width:100%!important;height:100%!important;object-fit:contain!important;display:block!important}
.top-header .brand-text{min-width:0!important;text-align:center!important}
.top-header .brand-name{font-size:22px!important;font-weight:850!important;letter-spacing:1.5px!important;color:transparent!important;background:linear-gradient(90deg,#1685d1,#218d87,#7b55cf)!important;-webkit-background-clip:text!important;background-clip:text!important;line-height:1.15!important}
.top-header .brand-subtitle{display:block!important;margin-top:2px!important;font-size:10px!important;font-weight:700!important;letter-spacing:.7px!important;line-height:1.4!important;color:var(--glame-muted)!important;white-space:nowrap!important;overflow:hidden!important;text-overflow:ellipsis!important}
.top-header .header-actions{position:absolute!important;right:24px!important;top:50%!important;transform:translateY(-50%)!important;display:flex!important;align-items:center!important;gap:9px!important}
.top-header .header-button{width:39px!important;height:39px!important;flex:0 0 39px!important;display:inline-flex!important;align-items:center!important;justify-content:center!important;overflow:hidden!important;box-sizing:border-box!important;padding:0!important;border:1px solid #dbe5ec!important;border-radius:13px!important;background:#f0f5f8!important;color:var(--glame-navy)!important;font-size:19px!important;text-decoration:none!important;cursor:pointer!important}
.top-header .header-button img{width:100%!important;height:100%!important;object-fit:cover!important;border-radius:inherit!important}
.top-header .header-button:hover{background:#e5f4f1!important;border-color:#c7e6e0!important}
.top-header .topbar-menu-button{position:absolute!important;top:50%!important;left:16px!important;transform:translateY(-50%)!important;z-index:1202!important}
@media(max-width:650px){.top-header{height:66px!important;min-height:66px!important;padding:8px 10px 8px 60px!important}.top-header>.brand{left:60px!important;top:50%!important;transform:translateY(-50%)!important;justify-content:flex-start!important;gap:7px!important;max-width:calc(100% - 150px)!important}.top-header .brand-logo{width:37px!important;height:37px!important;flex-basis:37px!important;padding:4px!important;border-radius:12px!important}.top-header .brand-text{text-align:left!important}.top-header .brand-name{font-size:17px!important;letter-spacing:1.2px!important}.top-header .brand-subtitle{display:none!important}.top-header .header-actions{right:9px!important;gap:5px!important}.top-header .header-button{width:34px!important;height:34px!important;flex-basis:34px!important;border-radius:10px!important;font-size:15px!important}.top-header .topbar-menu-button{left:10px!important;top:50%!important;width:38px!important;height:38px!important;transform:translateY(-50%)!important}}
@media(max-width:380px){.top-header{padding-left:54px!important;padding-right:8px!important}.top-header>.brand{left:54px!important;max-width:calc(100% - 132px)!important}.top-header .brand-name{font-size:15px!important}.top-header .header-actions{right:6px!important;gap:4px!important}.top-header .header-button{width:30px!important;height:30px!important;flex-basis:30px!important}.top-header .topbar-menu-button{left:8px!important;width:34px!important;height:34px!important}}

/* =========================================================
   PROFILE PAGE LAYOUT FIX — follow activities.php shell
   Keeps the existing profile content and PHP actions intact.
========================================================= */
:root { --header-h: 76px; }
html, body { width:100%; min-height:100%; }
body {
    margin:0 !important;
    padding-top:var(--header-h) !important;
    overflow-x:hidden;
}

/* Match the slide-out navigation used by activities.php. */
.index-sidebar {
    position:fixed !important;
    top:var(--header-h) !important;
    left:0 !important;
    width:min(300px,88vw) !important;
    height:calc(100dvh - var(--header-h)) !important;
    padding:22px 16px 26px !important;
    overflow-y:auto !important;
    overscroll-behavior:contain;
    transform:translateX(-105%);
    visibility:hidden;
    transition:transform .28s ease, visibility .28s ease;
    z-index:1150 !important;
    border-radius:0 18px 0 0;
}
.index-sidebar.open { transform:translateX(0); visibility:visible; }
.index-sidebar .sidebar-title {
    margin:8px 12px 10px;
    font-size:10px;
    font-weight:700;
    letter-spacing:1.4px;
    text-transform:uppercase;
}
.index-sidebar .sidebar-link {
    display:flex;
    align-items:center;
    gap:12px;
    width:100%;
    padding:12px 14px;
    margin:0 0 5px;
    font-size:14px;
    font-weight:650;
    border:1px solid transparent;
}
.index-sidebar .sidebar-link-icon { width:25px; flex:0 0 25px; text-align:center; font-size:17px; }
.index-sidebar .sidebar-logout { display:block; margin-top:8px; padding:10px 12px; }
.index-sidebar .sidebar-profile { margin-top:25px; padding-top:18px; border-top:1px solid var(--glame-border); }
.index-sidebar .sidebar-profile-user { display:flex; align-items:center; gap:10px; min-width:0; padding:12px; margin-top:8px; border-radius:12px; }
.index-sidebar .sidebar-avatar { width:42px; height:42px; flex:0 0 42px; display:flex; align-items:center; justify-content:center; overflow:hidden; border-radius:50%; }
.index-sidebar .sidebar-avatar img { display:block; width:100%; height:100%; object-fit:cover; }
.index-sidebar .sidebar-user-info { display:flex; flex-direction:column; min-width:0; }
.index-sidebar .sidebar-user-info strong, .index-sidebar .sidebar-user-info span { overflow-wrap:anywhere; }
.index-sidebar-overlay {
    position:fixed;
    inset:var(--header-h) 0 0;
    display:block;
    visibility:hidden;
    opacity:0;
    pointer-events:none;
    background:rgba(18,32,50,.42);
    backdrop-filter:blur(2px);
    -webkit-backdrop-filter:blur(2px);
    transition:opacity .25s ease, visibility .25s ease;
    z-index:1100;
}
.index-sidebar-overlay.show { visibility:visible; opacity:1; pointer-events:auto; }
.top-header .topbar-menu-button { width:42px; height:42px; display:flex; align-items:center; justify-content:center; padding:0; border-radius:12px; font-size:22px; line-height:1; }

/* The fixed header must not cover the first row of profile content. */
.profile-container {
    display:block !important;
    width:100% !important;
    max-width:1160px !important;
    min-height:calc(100vh - var(--header-h));
    margin:0 auto !important;
    padding:30px 28px 48px !important;
    box-sizing:border-box !important;
}
.profile-container > * { min-width:0; }
.profile-container .page-title { margin:0 0 20px; }
.profile-container > .card { width:100%; margin:0 0 22px; }
.profile-grid {
    display:grid !important;
    grid-template-columns:minmax(260px,320px) minmax(0,1fr) !important;
    align-items:start;
    gap:22px !important;
    width:100%;
}
.profile-grid > .card { min-width:0; width:100%; }
.profile-picture { flex:0 0 124px; }
.profile-picture img { display:block; width:100%; height:100%; object-fit:cover; }
.form-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
.form-group, .photo-upload-area, .readonly-note { min-width:0; }
.form-group input, .form-group textarea, .photo-upload-area input[type="file"] { max-width:100%; box-sizing:border-box; }
.button-row { align-items:stretch; }

@media (max-width:900px) {
    .profile-container { padding:24px 18px 38px !important; }
    .profile-grid { grid-template-columns:minmax(230px,280px) minmax(0,1fr) !important; gap:16px !important; }
}
@media (max-width:760px) {
    .profile-container { width:100% !important; padding:20px 16px 32px !important; }
    .profile-grid { grid-template-columns:minmax(0,1fr) !important; gap:16px !important; }
    .profile-summary { width:100%; }
    .form-grid { grid-template-columns:minmax(0,1fr); }
    .form-group.full { grid-column:auto; }
    .info-list { grid-template-columns:repeat(2,minmax(0,1fr)); }
}
@media (max-width:650px) {
    :root { --header-h:66px; }
    .top-header .topbar-menu-button { width:38px; height:38px; font-size:21px; }
}
@media (max-width:420px) {
    .profile-container { padding:16px 12px 28px !important; }
    .profile-container .page-title { padding:20px 14px; }
    .profile-grid > .card { padding:18px !important; }
    .info-list { grid-template-columns:minmax(0,1fr); }
    .button-row { flex-direction:column; }
    .button-row .button { width:100%; }
}



/* =========================================================
   PROFILE PAGE — MATCH LESSONS.PHP GLAME STUDENT THEME
   Theme-only overrides; preserve profile logic and layout.
========================================================= */
:root {
  --ink: #17283f !important; --muted: #64748b !important;
  --navy: #1c304b !important; --blue: #294866 !important;
  --teal: #55bcae !important; --teal-dark: #218d87 !important;
  --border: #dce5ee !important; --border-soft: #e9eef3 !important;
  --surface: #fbfcfd !important; --tint: #eef8f6 !important;
  --tint-border: #d9efea !important;
  --glame-ink: #17283f !important; --glame-navy: #1c304b !important;
  --glame-muted: #64748b !important; --glame-teal: #55bcae !important;
  --glame-teal-dark: #218d87 !important; --glame-mint: #eef8f6 !important;
  --glame-paper: #fbfcfd !important; --glame-cream: #fbfcfd !important;
  --glame-border: #dce5ee !important;
  --glame-shadow: 0 10px 28px rgba(23,40,63,.075) !important;
}
body { background: #fbfcfd !important; color: #17283f !important; }
.top-header { background: rgba(255,255,255,.96) !important; color:#17283f !important; border-bottom:1px solid #dce5ee !important; box-shadow:0 4px 18px rgba(23,40,63,.045) !important; }
.top-header .brand-name { background:linear-gradient(90deg,#1685d1,#218d87,#7b55cf) !important; -webkit-background-clip:text !important; background-clip:text !important; -webkit-text-fill-color:transparent !important; }
.top-header .brand-subtitle { color:#64748b !important; }
.top-header .brand-logo { background:#eef5f8 !important; border:1px solid #d7e3ea !important; }
.top-header .header-button { color:#17283f !important; background:#f0f5f8 !important; border:1px solid #dbe5ec !important; }
.top-header .header-button:hover { background:#eef8f6 !important; border-color:#d9efea !important; transform:none !important; box-shadow:none !important; }
.top-header .header-profile-avatar, .top-header .avatar { background:linear-gradient(135deg,#218d87,#6bc7b6) !important; border-color:#d9e8eb !important; }
.index-menu-button, .menu-button, .mobile-menu-button, button[aria-label*="menu" i] { background:linear-gradient(135deg,#d5eaf5 0%,#63c5b5 100%) !important; color:#17283f !important; border:1px solid rgba(23,43,67,.18) !important; box-shadow:0 4px 12px rgba(23,43,67,.18) !important; }
.index-menu-button:hover, .menu-button:hover, .mobile-menu-button:hover { background:linear-gradient(135deg,#b9dfed 0%,#42b6a7 100%) !important; transform:none !important; }
.index-sidebar, .sidebar, .student-sidebar, .mobile-sidebar { background:#fff !important; color:#17283f !important; border-right:1px solid #dce5ee !important; box-shadow:12px 0 32px rgba(23,40,63,.08) !important; }
.index-sidebar .sidebar-title, .sidebar .sidebar-title { color:#8493a4 !important; }
.index-sidebar .sidebar-link, .sidebar .sidebar-link, .student-sidebar .sidebar-link, .mobile-sidebar a, .nav-link { color:#475a70 !important; background:transparent !important; border:1px solid transparent !important; border-radius:11px !important; }
.index-sidebar .sidebar-link:hover, .sidebar .sidebar-link:hover, .student-sidebar .sidebar-link:hover, .mobile-sidebar a:hover, .nav-link:hover { color:#218d87 !important; background:#eef8f6 !important; border-color:#d9efea !important; transform:none !important; }
.index-sidebar .sidebar-link.active, .sidebar .sidebar-link.active, .student-sidebar .sidebar-link.active, .mobile-sidebar a.active, .nav-link.active, [aria-current="page"] { background:linear-gradient(110deg,#1c304b,#315a70) !important; color:#fff !important; border-color:transparent !important; box-shadow:0 5px 12px rgba(28,48,75,.15) !important; }
.index-sidebar .sidebar-link.active *, .sidebar .sidebar-link.active *, .nav-link.active * { color:#fff !important; }
.index-sidebar .sidebar-avatar, .sidebar-avatar { color:#218d87 !important; background:linear-gradient(135deg,#e6f6f2,#e9f0f8) !important; border:1px solid #d6e8e5 !important; }
.index-sidebar .sidebar-profile-user, .sidebar-profile-user { background:#f7f9fb !important; }
.index-sidebar .sidebar-profile-link:hover .sidebar-profile-user { background:#eef8f6 !important; }
.index-sidebar .sidebar-logout { color:#b64d4d !important; }
.index-sidebar .sidebar-logout:hover { background:#fff1f0 !important; border-color:#f8dedd !important; }
.profile-container { background:transparent !important; }
.page-title, .card { background:#fff !important; border:1px solid #dce5ee !important; border-radius:18px !important; box-shadow:0 10px 28px rgba(23,40,63,.075) !important; }
.page-title h1, .card-title, .profile-summary h2 { color:#1c304b !important; }
.page-title p, .profile-email, .member-info-row span:first-child, .info-box .label, .input-note, .preview-label { color:#64748b !important; }
.profile-picture { background:linear-gradient(135deg,#218d87,#6bc7b6) !important; outline-color:#d9efea !important; box-shadow:0 7px 22px rgba(33,141,135,.17) !important; }
.role-badge { background:#eef8f6 !important; border-color:#d9efea !important; color:#218d87 !important; }
.photo-upload-area { background:linear-gradient(135deg,#f0faf7,#f7fbff) !important; border-color:#a9d8d0 !important; }
.photo-upload-area label, .form-group label { color:#1c304b !important; }
.form-group input, .form-group textarea { background:#f5f8fa !important; border-color:#dce5ee !important; color:#536675 !important; }
.readonly-note { background:#eef8f6 !important; border-color:#d9efea !important; color:#476b6a !important; }
.info-box { background:#fbfcfd !important; border-color:#e5edf1 !important; }
.info-box .value, .member-info-row span:last-child { color:#1c304b !important; }
.primary-button { background:linear-gradient(135deg,#55bcae,#218d87) !important; color:#fff !important; box-shadow:0 5px 12px rgba(33,141,135,.15) !important; }
.primary-button:hover { box-shadow:0 8px 18px rgba(33,141,135,.23) !important; transform:translateY(-1px) !important; }
.secondary-button { border-color:#dce5ee !important; background:#fff !important; color:#1c304b !important; }
.secondary-button:hover { background:#eef8f6 !important; }
.message.success { color:#166534 !important; background:#ecfdf3 !important; border-color:#bbf7d0 !important; }
.message.error { color:#991b1b !important; background:#fff1f0 !important; border-color:#fecaca !important; }
.index-sidebar-overlay { background:rgba(18,32,50,.42) !important; }

    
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

<header class="top-header">
    <div class="header-left">
        <button class="menu-button" id="profileMenuButton" type="button" aria-label="Open navigation menu" aria-controls="profileSidebar" aria-expanded="false" onclick="toggleProfileSidebar()">☰</button>
        <a href="index.php?page=home" class="brand" aria-label="GLAME home">
            <div class="brand-logo"><img src="./G-logo.png" alt="GLAME logo"></div>
            <div class="brand-text">
                <div class="brand-name">GLAME</div>
                <div class="brand-subtitle">Games. Lessons. Activity. Measure. Explore.</div>
            </div>
        </a>
    </div>
    <div class="header-actions">
        <a href="index.php?page=settings" class="header-button" title="Settings" aria-label="Settings">⚙️</a>
        <a href="profile.php" class="header-button header-profile-avatar" title="View profile" aria-label="Open your profile">
            <?php if (!empty($userProfilePic)): ?>
                <img src="<?= htmlspecialchars((string)$userProfilePic, ENT_QUOTES, 'UTF-8') ?>" alt="Your profile photo">
            <?php else: ?>
                <?= htmlspecialchars((string)($profileInitial ?? strtoupper(substr(trim((string)($userName ?? 'Student')), 0, 1)) ?: 'S'), ENT_QUOTES, 'UTF-8') ?>
            <?php endif; ?>
        </a>
    </div>
</header>

<aside class="index-sidebar" id="profileSidebar" aria-label="Student navigation">
    <div class="sidebar-title">STUDENT LEARNING</div>
    <a class="sidebar-link " href="index.php?page=home"><span class="sidebar-link-icon">🏠</span><span>Home</span></a>
    <a class="sidebar-link " href="games.php"><span class="sidebar-link-icon">🎮</span><span>Games</span></a>
    <a class="sidebar-link " href="lessons.php"><span class="sidebar-link-icon">📚</span><span>Lessons</span></a>
    <a class="sidebar-link " href="activities.php"><span class="sidebar-link-icon">📝</span><span>Activities</span></a>
    <a class="sidebar-link " href="measure.php"><span class="sidebar-link-icon">📏</span><span>Measure</span></a>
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
        <a href="profile.php" class="sidebar-profile-link active" aria-current="page" aria-label="View your profile">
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
<div class="index-sidebar-overlay" id="profileSidebarOverlay" aria-hidden="true"></div>

<main class="profile-container">

    <section class="page-title">
        <h1>👤 My Profile</h1>
        <p>
            View your student information and personalize your account photo.
        </p>
    </section>


    <?php if ($profileRole === "student"): ?>
    <section class="card" style="margin:0 0 22px;padding:20px;border-radius:18px;">
        <h2 style="margin-top:0;">🏫 Classroom Connection</h2>
        <?php if ($linkedTeacherId > 0): ?>
            <p>You are connected to <strong><?= e($linkedTeacher ?: "your teacher") ?></strong>.</p>
        <?php else: ?>
            <p>Enter your teacher’s permanent GLAME classroom code to connect your student account.</p>
            <form method="POST" action="profile.php" style="display:flex;gap:10px;flex-wrap:wrap;align-items:end;">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION["profile_csrf"]) ?>">
                <div style="flex:1;min-width:220px;">
                    <label for="classroom_code" style="display:block;font-weight:700;margin-bottom:6px;">Classroom Code</label>
                    <input type="text" id="classroom_code" name="classroom_code" maxlength="12" placeholder="GLAME-ABC123" required style="width:100%;padding:12px;border:1px solid #d8d5df;border-radius:12px;text-transform:uppercase;">
                </div>
                <button type="submit" name="join_teacher_class" class="button primary-button">Join Classroom</button>
            </form>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if ($message !== ""): ?>
        <div
            class="message <?= e($messageType) ?>"
            role="status"
            aria-live="polite"
        >
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <div class="profile-grid">

        <!-- PROFILE SUMMARY -->
        <section class="card profile-summary">

            <div class="profile-picture">
                <?php if ($displayPhoto !== ""): ?>
                    <img
                        src="<?= e($displayPhoto) ?>"
                        alt="Student profile photo"
                    >
                <?php else: ?>
                    <?= e($firstLetter) ?>
                <?php endif; ?>
            </div>

            <h2><?= e($userName) ?></h2>

            <div class="profile-email">
                <?= e($userEmail) ?>
            </div>

            <div class="role-badge">
                <?= e($displayRole) ?> Account
            </div>

            <div class="member-info">

                <div class="member-info-row">
                    <span>👤 Account ID</span>
                    <span>#<?= e($userId) ?></span>
                </div>

                <div class="member-info-row">
                    <span>📅 Joined</span>
                    <span><?= e($displayCreatedDate) ?></span>
                </div>

                <div class="member-info-row">
                    <span>🔒 Account</span>
                    <span>Read-only</span>
                </div>

            </div>

        </section>

        <!-- PHOTO UPLOAD AND READ-ONLY DETAILS -->
        <section class="card">

            <h2 class="card-title">🖼️ Profile Photo</h2>

            <div class="readonly-note">
                <span>🔒</span>
                <span>
                    Your personal information is managed by your authorized
                    account administrator. You can change only your profile photo.
                </span>
            </div>

            <form
                method="POST"
                action="profile.php"
                enctype="multipart/form-data"
            >
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION["profile_csrf"]) ?>"
                >

                <div class="photo-upload-area">
                    <label for="profile_pic">Upload a new profile photo</label>

                    <input
                        type="file"
                        id="profile_pic"
                        name="profile_pic"
                        accept="image/jpeg,image/png,image/webp"
                        required
                    >

                    <span class="input-note">
                        Accepted formats: JPG, PNG, WEBP. Maximum file size: 5 MB.
                    </span>

                    <div class="preview-container" id="previewContainer">
                        <img id="photoPreview" src="" alt="Selected photo preview">
                        <div class="preview-label">Selected photo preview</div>
                    </div>
                </div>

                <button
                    type="submit"
                    class="button primary-button"
                >
                    📤 Upload Profile Picture
                </button>
            </form>

            <hr style="border:0;border-top:1px solid #edf1f4;margin:25px 0;">

            <h2 class="card-title">🔒 Personal Information</h2>

            <div class="form-grid">

                <div class="form-group full">
                    <label for="name">Full Name</label>
                    <input
                        type="text"
                        id="name"
                        value="<?= e($userName) ?>"
                        disabled
                    >
                </div>

                <div class="form-group full">
                    <label for="email">Email Address</label>
                    <input
                        type="email"
                        id="email"
                        value="<?= e($userEmail) ?>"
                        disabled
                    >
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input
                        type="text"
                        id="phone"
                        value="<?= e($userPhone !== "" ? $userPhone : "Not provided") ?>"
                        disabled
                    >
                </div>

                <div class="form-group">
                    <label for="birthdate">Birthdate</label>
                    <input
                        type="text"
                        id="birthdate"
                        value="<?= e($displayBirthdate) ?>"
                        disabled
                    >
                </div>

                <div class="form-group">
                    <label for="gender">Gender</label>
                    <input
                        type="text"
                        id="gender"
                        value="<?= e($userGender !== "" ? $userGender : "Not provided") ?>"
                        disabled
                    >
                </div>

                <div class="form-group">
                    <label for="role">Account Role</label>
                    <input
                        type="text"
                        id="role"
                        value="<?= e($displayRole) ?>"
                        disabled
                    >
                </div>

                <div class="form-group full">
                    <label for="address">Complete Address</label>
                    <textarea
                        id="address"
                        disabled
                    ><?= e($userAddress !== "" ? $userAddress : "Not provided") ?></textarea>
                </div>

            </div>


        </section>

    </div>

    
</main>

<script>
    const photoInput = document.getElementById("profile_pic");
    const previewContainer = document.getElementById("previewContainer");
    const photoPreview = document.getElementById("photoPreview");

    let currentPreviewUrl = null;

    photoInput.addEventListener("change", function () {
        const file = this.files && this.files[0];

        if (currentPreviewUrl) {
            URL.revokeObjectURL(currentPreviewUrl);
            currentPreviewUrl = null;
        }

        if (!file) {
            previewContainer.classList.remove("show");
            photoPreview.removeAttribute("src");
            return;
        }

        const allowedTypes = [
            "image/jpeg",
            "image/png",
            "image/webp"
        ];

        if (!allowedTypes.includes(file.type) || file.size > 5 * 1024 * 1024) {
            alert("Choose a JPG, PNG, or WEBP image smaller than 5 MB.");
            this.value = "";
            previewContainer.classList.remove("show");
            photoPreview.removeAttribute("src");
            return;
        }

        currentPreviewUrl = URL.createObjectURL(file);
        photoPreview.src = currentPreviewUrl;
        previewContainer.classList.add("show");
    });
</script>


<script>
(function () {
    const sidebar = document.getElementById("profileSidebar");
    const overlay = document.getElementById("profileSidebarOverlay");
    const button = document.getElementById("profileMenuButton");
    if (!sidebar || !overlay || !button) return;

    function setOpen(open) {
        sidebar.classList.toggle("open", open);
        overlay.classList.toggle("show", open);
        button.setAttribute("aria-expanded", open ? "true" : "false");
        button.setAttribute("aria-label", open ? "Close navigation menu" : "Open navigation menu");
        button.textContent = open ? "×" : "☰";
        document.body.style.overflow = open && window.innerWidth <= 960 ? "hidden" : "";
    }
    window.toggleProfileSidebar = function () { setOpen(!sidebar.classList.contains("open")); };
    window.closeProfileSidebar = function () { setOpen(false); };
    sidebar.querySelectorAll("a").forEach(function (link) {
        link.addEventListener("click", window.closeProfileSidebar);
    });
    overlay.addEventListener("click", window.closeProfileSidebar);
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") window.closeProfileSidebar();
    });
    window.addEventListener("resize", function () {
        if (window.innerWidth > 960) window.closeProfileSidebar();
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

<script src="glame-voice.js?v=1.3" defer></script>
</body>
</html>
