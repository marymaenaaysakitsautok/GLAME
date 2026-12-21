<?php
/*
|--------------------------------------------------------------------------
| GLAME Learning System - Unified Sign In
| Student: username | Teacher/Admin: registered email
| The account role is detected securely from the database.
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/auth_helpers.php';

// Redirect authenticated users to their role-specific dashboard.
if (!empty($_SESSION['user_id'])) {
    glame_redirect_role(strtolower((string)($_SESSION['user_role'] ?? 'student')));
}

$error = '';
$identityValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identityValue = trim((string)($_POST['identity'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (!glame_verify_csrf()) {
        $error = 'Your session has expired. Please refresh the page and try again.';
    } elseif ($identityValue === '' || $password === '') {
        $error = 'Please enter your username or email address and password.';
    } elseif (strlen($identityValue) > 190) {
        $error = 'Please check your sign-in details and try again.';
    } elseif (!isset($conn) || !($conn instanceof mysqli)) {
        $error = 'The sign-in service is temporarily unavailable. Please try again later.';
    } else {
        // Keep database details private and use a prepared statement.
        mysqli_report(MYSQLI_REPORT_OFF);

        $sql = "SELECT id, name, email, password, role, school_name, teacher_id
                FROM users
                WHERE account_status = 'active'
                  AND (
                        (LOWER(role) = 'student' AND username = ?)
                        OR
                        (LOWER(role) IN ('teacher', 'admin') AND email = ?)
                  )
                LIMIT 5";

        $stmt = $conn->prepare($sql);
        $authenticatedUser = null;

        if ($stmt) {
            $stmt->bind_param('ss', $identityValue, $identityValue);

            if ($stmt->execute()) {
                $stmt->bind_result(
                    $userId,
                    $userName,
                    $userEmail,
                    $passwordHash,
                    $userRole,
                    $schoolName,
                    $teacherId
                );

                // Check each matching identity in case a username and email overlap.
                while ($stmt->fetch()) {
                    if (password_verify($password, (string)$passwordHash)) {
                        $authenticatedUser = [
                            'id' => $userId,
                            'name' => $userName,
                            'email' => $userEmail,
                            'password' => $passwordHash,
                            'role' => $userRole,
                            'school_name' => $schoolName,
                            'teacher_id' => $teacherId,
                        ];
                        break;
                    }
                }
            }

            $stmt->close();

            if ($authenticatedUser !== null) {
                $authenticatedRole = strtolower((string)$authenticatedUser['role']);

                // Only supported account roles may enter the application.
                if (in_array($authenticatedRole, ['student', 'teacher', 'admin'], true)) {
                    glame_login_user($authenticatedUser);
                    glame_redirect_role($authenticatedRole);
                }
            }

            $error = 'The sign-in details are incorrect, or this account is inactive.';
        } else {
            $error = 'Unable to process your sign-in right now. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#071321">

    <title>Sign In | GLAME Learning System</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <style>
        /* =========================================================
           GLOBAL STYLES
        ========================================================= */

        :root {
            --bg-dark: #173B63;
            --panel-dark: #102B49;

            /* EXISTING GLAME THEME COLOR */
            --primary: #43B5A0;
            --primary-light: #DCE8F2;

            /* INDIVIDUAL GLAME LETTER COLORS - INSPIRED BY LOGO */
            --glame-blue: #0878D1;
            --glame-orange: #FFAA00;
            --glame-red: #F3263E;
            --glame-green: #00C878;
            --glame-purple: #9639F5;

            --text-main: #f8fafc;
            --text-muted: #a8b7c9;
            --border: rgba(255, 255, 255, 0.14);
            --danger: #fca5a5;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            min-height: 100%;
            scroll-behavior: smooth;
        }

        /* =========================================================
           FULL-PAGE BACKGROUND
        ========================================================= */

        body {
            min-height: 100vh;
            min-height: 100dvh;
            padding: 32px 20px;

            display: flex;
            align-items: center;
            justify-content: center;

            font-family: "Inter", Arial, sans-serif;
            color: var(--text-main);

            background:
                linear-gradient(
                    135deg,
                    rgba(16, 43, 73, 0.48),
                    rgba(23, 59, 99, 0.35),
                    rgba(16, 43, 73, 0.48)
                ),
                url("./Images/background.png") center center / cover no-repeat fixed;

            background-color: var(--bg-dark);
        }

        button,
        input {
            font: inherit;
        }

        button,
        a {
            -webkit-tap-highlight-color: transparent;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        button {
            cursor: pointer;
        }

        /* =========================================================
           PAGE LAYOUT
        ========================================================= */

        .page-container {
            width: 100%;
            max-width: 1060px;
            margin: auto;
        }

        .login-wrapper {
            width: 100%;
            min-height: 620px;

            display: grid;
            grid-template-columns: 1.05fr 0.95fr;

            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 25px;

            background: rgba(7, 17, 31, 0.32);

            backdrop-filter: blur(7px);
            -webkit-backdrop-filter: blur(7px);

            box-shadow:
                0 30px 90px rgba(0, 0, 0, 0.30),
                inset 0 1px 0 rgba(255, 255, 255, 0.04);
        }

        /* =========================================================
           LEFT BRANDING PANEL
        ========================================================= */

        .brand-panel {
            position: relative;

            display: flex;
            flex-direction: column;
            justify-content: space-between;

            padding: 42px;
            overflow: hidden;

            background:
                linear-gradient(
                    145deg,
                    rgba(10, 37, 61, 0.30),
                    rgba(5, 20, 36, 0.24)
                );
        }

        .brand-panel::before {
            content: "";
            position: absolute;

            width: 320px;
            height: 320px;
            top: -130px;
            right: -130px;

            border-radius: 50%;
            background: rgba(37, 99, 235, 0.12);
            filter: blur(5px);

            pointer-events: none;
        }

        .brand-panel::after {
            content: "";
            position: absolute;

            width: 250px;
            height: 250px;
            bottom: -130px;
            left: -100px;

            border-radius: 50%;
            background: rgba(37, 99, 235, 0.09);
            filter: blur(8px);

            pointer-events: none;
        }

        .brand-top,
        .brand-content,
        .brand-footer {
            position: relative;
            z-index: 1;
        }

        .brand-top {
            display: flex;
            align-items: center;
            gap: 13px;
        }

        .brand-logo {
            width: 56px;
            height: 56px;
            flex-shrink: 0;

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

        /* =========================================================
           GLAME NAME - EACH LETTER HAS ITS OWN LOGO-INSPIRED COLOR
        ========================================================= */

        .brand-name {
            display: inline-block;

            font-size: 25px;
            font-weight: 800;
            letter-spacing: 1.8px;
            line-height: 1.2;
        }

        .brand-name .letter-g {
            color: var(--glame-blue);
            text-shadow: 0 0 12px rgba(8, 120, 209, 0.20);
        }

        .brand-name .letter-l {
            color: var(--glame-orange);
            text-shadow: 0 0 12px rgba(255, 170, 0, 0.18);
        }

        .brand-name .letter-a {
            color: var(--glame-red);
            text-shadow: 0 0 12px rgba(243, 38, 62, 0.18);
        }

        .brand-name .letter-m {
            color: var(--glame-green);
            text-shadow: 0 0 12px rgba(0, 200, 120, 0.18);
        }

        .brand-name .letter-e {
            color: var(--glame-purple);
            text-shadow: 0 0 12px rgba(150, 57, 245, 0.18);
        }

        .brand-caption {
            margin-top: 5px;
            color: #c0d3e5;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 1.4px;
            text-transform: uppercase;
        }

        .brand-content {
            max-width: 420px;
            padding: 48px 0;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;

            margin-bottom: 24px;
            padding: 9px 13px;

            border: 1px solid rgba(147, 197, 253, 0.28);
            border-radius: 50px;

            color: #DCE8F2;
            background: rgba(37, 99, 235, 0.12);

            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.1px;
            text-transform: uppercase;
        }

        .eyebrow i {
            color: var(--primary-light);
        }

        .brand-heading {
            max-width: 440px;
            margin-bottom: 20px;

            font-size: clamp(34px, 4vw, 48px);
            font-weight: 800;
            line-height: 1.16;
            letter-spacing: -1.8px;
        }

        .brand-heading span {
            color: var(--primary-light);
        }

        .brand-description {
            max-width: 390px;

            color: #e0e8f2;
            font-size: 14px;
            line-height: 1.9;
        }

        .feature-list {
            display: grid;
            gap: 15px;
            margin-top: 30px;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 13px;

            color: #e0eaf5;
            font-size: 13px;
            line-height: 1.5;
        }

        .feature-icon {
            width: 35px;
            height: 35px;
            flex-shrink: 0;

            display: flex;
            align-items: center;
            justify-content: center;

            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 11px;

            color: var(--primary-light);
            background: rgba(255, 255, 255, 0.07);
        }

        .brand-footer {
            display: flex;
            align-items: center;
            gap: 9px;

            color: #d1deed;
            font-size: 11px;
            line-height: 1.6;
        }

        .brand-footer i {
            color: var(--primary-light);
        }

        /* =========================================================
           RIGHT LOGIN PANEL
        ========================================================= */

        .form-panel {
            display: flex;
            flex-direction: column;
            justify-content: center;

            padding: 48px 44px;

            background: rgba(6, 15, 28, 0.30);
        }

        .mobile-brand {
            display: none;
        }

        .form-heading {
            margin-bottom: 8px;

            font-size: 29px;
            font-weight: 800;
            letter-spacing: -0.8px;
        }

        .form-subheading {
            margin-bottom: 31px;

            color: #d1dce9;
            font-size: 13px;
            line-height: 1.7;
        }

        /* =========================================================
           UNIFIED LOGIN INTRODUCTION
        ========================================================= */

        .login-intro {
            margin-bottom: 27px;
        }

        .welcome-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 15px;
            color: #bfeee5;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 1.35px;
        }

        .welcome-label i {
            color: var(--primary);
        }

        .form-heading {
            margin-bottom: 9px;
            font-size: clamp(27px, 3vw, 32px);
            font-weight: 800;
            letter-spacing: -1.1px;
            line-height: 1.2;
        }

        .form-subheading {
            max-width: 360px;
            margin-bottom: 0;
            color: #d1dce9;
            font-size: 12px;
            line-height: 1.8;
        }

        .field-hint {
            margin-top: 8px;
            color: #bdccdc;
            font-size: 10px;
            line-height: 1.6;
        }

        .form-input {
            min-width: 0;
        }

        .form-input:focus-visible,
        .login-button:focus-visible,
        .forgot-button:focus-visible,
        .password-toggle:focus-visible {
            outline: 2px solid #8ce4d3;
            outline-offset: 3px;
        }

        .signup-text a {
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        /* =========================================================
           ERROR MESSAGE
        ========================================================= */

        .error-message {
            display: flex;
            align-items: flex-start;
            gap: 11px;

            margin-bottom: 22px;
            padding: 14px;

            border: 1px solid rgba(248, 113, 113, 0.28);
            border-radius: 12px;

            color: var(--danger);
            background: rgba(127, 29, 29, 0.25);

            font-size: 12px;
            line-height: 1.6;
        }

        .error-message i {
            margin-top: 2px;
        }

        /* =========================================================
           FORM FIELDS
        ========================================================= */

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 9px;

            color: #f1f5f9;
            font-size: 12px;
            font-weight: 600;
        }

        .input-wrapper {
            position: relative;
        }

        .input-icon {
            position: absolute;
            top: 50%;
            left: 16px;

            color: #b7c9dc;
            font-size: 14px;

            transform: translateY(-50%);
            pointer-events: none;
        }

        .form-input {
            width: 100%;
            height: 51px;

            padding: 0 45px 0 45px;

            border: 1px solid rgba(203, 213, 225, 0.30);
            border-radius: 12px;
            outline: none;

            color: #ffffff;
            background: rgba(4, 13, 26, 0.36);

            font-size: 13px;

            transition:
                border-color 0.2s ease,
                background 0.2s ease,
                box-shadow 0.2s ease;
        }

        .form-input::placeholder {
            color: #c0cddd;
            opacity: 0.85;
        }

        .form-input:hover {
            border-color: rgba(147, 197, 253, 0.50);
        }

        .form-input:focus {
            border-color: var(--primary);
            background: rgba(4, 13, 26, 0.55);

            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.18);
        }

        .password-toggle {
            position: absolute;
            top: 0;
            right: 0;

            width: 47px;
            height: 51px;

            display: flex;
            align-items: center;
            justify-content: center;

            border: none;
            border-radius: 0 12px 12px 0;

            color: #c0d0e2;
            background: transparent;

            transition: color 0.2s ease;
        }

        .password-toggle:hover,
        .password-toggle:focus-visible {
            color: var(--primary-light);
            outline: none;
        }

        /* =========================================================
           REMEMBER ME AND FORGOT PASSWORD
        ========================================================= */

        .form-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;

            margin: 4px 0 25px;
        }

        .remember-option {
            display: inline-flex;
            align-items: center;
            gap: 8px;

            color: #e0e8f2;
            font-size: 11px;

            cursor: pointer;
        }

        .remember-option input {
            width: 15px;
            height: 15px;
            accent-color: var(--primary);
            cursor: pointer;
        }

        .forgot-button {
            padding: 4px 0;

            border: none;
            color: var(--primary-light);
            background: transparent;

            font-size: 11px;
            font-weight: 600;
        }

        .forgot-button:hover {
            color: #c3fff5;
            text-decoration: underline;
        }

        /* =========================================================
           SIGN IN BUTTON
        ========================================================= */

        .login-button {
            width: 100%;
            min-height: 52px;

            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;

            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 12px;

            color: #061522;
            background: linear-gradient(135deg, #DCE8F2, #43B5A0);

            box-shadow: 0 8px 24px rgba(37, 99, 235, 0.20);

            font-size: 13px;
            font-weight: 800;

            transition:
                transform 0.2s ease,
                box-shadow 0.2s ease,
                filter 0.2s ease;
        }

        .login-button:hover {
            transform: translateY(-2px);
            filter: brightness(1.06);
            box-shadow: 0 12px 28px rgba(37, 99, 235, 0.30);
        }

        .login-button:active {
            transform: translateY(0);
        }

        .login-button:disabled {
            cursor: wait;
            opacity: 0.75;
            transform: none;
        }

        .button-spinner {
            display: none;
            width: 16px;
            height: 16px;

            border: 2px solid rgba(6, 21, 34, 0.30);
            border-top-color: #061522;
            border-radius: 50%;

            animation: spin 0.7s linear infinite;
        }

        .login-button.is-loading .button-spinner {
            display: inline-block;
        }

        .login-button.is-loading .button-text {
            opacity: 0.9;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* =========================================================
           CREATE ACCOUNT
        ========================================================= */

        .signup-text {
            margin-top: 25px;

            color: #d0dce9;
            font-size: 12px;
            line-height: 1.8;
            text-align: center;
        }

        .signup-text a {
            color: var(--primary-light);
            font-weight: 700;
        }

        .signup-text a:hover {
            color: #c3fff5;
            text-decoration: underline;
        }

        .form-divider {
            height: 1px;
            margin: 26px 0 18px;

            background: rgba(255, 255, 255, 0.18);
        }

        .security-note {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 7px;

            color: #c0cede;
            font-size: 10px;
            line-height: 1.6;
            text-align: center;
        }

        .security-note i {
            color: var(--primary-light);
        }

        /* =========================================================
           TABLET RESPONSIVE
        ========================================================= */

        @media (max-width: 900px) {
            body {
                padding: 25px 18px;
            }

            .login-wrapper {
                max-width: 720px;
                min-height: auto;
                grid-template-columns: 0.9fr 1.1fr;
            }

            .brand-panel {
                padding: 30px;
            }

            .brand-name {
                font-size: 22px;
            }

            .brand-caption {
                font-size: 9px;
                letter-spacing: 0.8px;
            }

            .brand-heading {
                font-size: 35px;
            }

            .brand-description {
                font-size: 13px;
            }

            .form-panel {
                padding: 38px 30px;
            }

            .form-heading {
                font-size: 26px;
            }
        }

        /* =========================================================
           MOBILE RESPONSIVE
        ========================================================= */

        @media (max-width: 720px) {
            body {
                min-height: 100vh;
                min-height: 100dvh;

                display: flex;
                align-items: center;
                justify-content: center;

                padding: 24px 16px;

                background:
                    linear-gradient(
                        135deg,
                        rgba(16, 43, 73, 0.48),
                        rgba(23, 59, 99, 0.35),
                        rgba(16, 43, 73, 0.48)
                    ),
                    url("./Images/background.png") center center / cover no-repeat;

                background-color: var(--bg-dark);
                background-attachment: scroll;
            }

            .page-container {
                width: 100%;
                max-width: 460px;
                margin: auto;
            }

            .login-wrapper {
                width: 100%;
                min-height: auto;

                display: block;
                overflow: hidden;

                border: 1px solid rgba(255, 255, 255, 0.20);
                border-radius: 23px;

                background: rgba(6, 15, 28, 0.40);

                backdrop-filter: blur(7px);
                -webkit-backdrop-filter: blur(7px);

                box-shadow:
                    0 24px 65px rgba(0, 0, 0, 0.30),
                    inset 0 1px 0 rgba(255, 255, 255, 0.06);
            }

            .brand-panel {
                display: none;
            }

            .form-panel {
                width: 100%;
                padding: 32px 25px 28px;

                background: rgba(6, 15, 28, 0.24);
            }

            .mobile-brand {
                width: 100%;

                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;

                gap: 10px;
                margin: 0 auto 30px;

                text-align: center;
            }

            .mobile-brand .brand-logo {
                width: 62px;
                height: 62px;

                display: flex;
                align-items: center;
                justify-content: center;

                margin: 0 auto;

                border: 1px solid rgba(255, 255, 255, 0.22);
                border-radius: 17px;

                background: rgba(255, 255, 255, 0.10);
                box-shadow: 0 8px 25px rgba(0, 0, 0, 0.18);
            }

            .mobile-brand .brand-logo img {
                display: block;

                width: 46px;
                height: 46px;

                margin: 0 auto;
                object-fit: contain;
            }

            .mobile-brand .brand-text {
                width: 100%;
                text-align: center;
            }

            .mobile-brand .brand-name {
                width: 100%;
                margin: 0;

                font-size: 25px;
                line-height: 1.3;
                text-align: center;
            }

            .mobile-brand .brand-caption {
                width: 100%;
                margin: 5px 0 0;

                color: #e0eaf5;
                font-size: 9px;
                letter-spacing: 1px;
                line-height: 1.7;
                text-align: center;
            }

            .login-intro {
                margin-bottom: 25px;
                text-align: center;
            }

            .welcome-label {
                justify-content: center;
            }

            .form-heading {
                margin-bottom: 9px;
                font-size: 27px;
                text-align: center;
            }

            .form-subheading {
                max-width: 310px;
                margin: 0 auto;
                font-size: 12px;
                line-height: 1.8;
                text-align: center;
            }

            .form-label {
                font-size: 12px;
            }

            .form-input {
                height: 52px;
                font-size: 13px;
            }

            .password-toggle {
                height: 52px;
            }

            .form-options {
                margin-top: 2px;
                margin-bottom: 23px;
            }

            .login-button {
                min-height: 53px;
            }

            .signup-text {
                margin-top: 23px;
                font-size: 12px;
            }

            .form-divider {
                margin-top: 23px;
            }
        }

        /* =========================================================
           SMALL MOBILE PHONES
        ========================================================= */

        @media (max-width: 380px) {
            body {
                padding: 16px 11px;
            }

            .login-wrapper {
                border-radius: 19px;
            }

            .form-panel {
                padding: 27px 18px 23px;
            }

            .mobile-brand {
                margin-bottom: 25px;
            }

            .mobile-brand .brand-logo {
                width: 56px;
                height: 56px;
                border-radius: 15px;
            }

            .mobile-brand .brand-logo img {
                width: 42px;
                height: 42px;
            }

            .mobile-brand .brand-name {
                font-size: 23px;
            }

            .mobile-brand .brand-caption {
                font-size: 8px;
                letter-spacing: 0.8px;
            }

            .form-heading {
                font-size: 25px;
            }

            .form-subheading {
                font-size: 11px;
            }

            .form-options {
                gap: 8px;
            }

            .remember-option,
            .forgot-button {
                font-size: 10px;
            }
        }

        /* =========================================================
           SHORT SCREENS / LANDSCAPE PHONES
        ========================================================= */

        @media (max-height: 700px) and (min-width: 721px) {
            body {
                padding-top: 20px;
                padding-bottom: 20px;
            }

            .login-wrapper {
                min-height: 560px;
            }

            .brand-panel {
                padding-top: 28px;
                padding-bottom: 28px;
            }

            .brand-content {
                padding: 25px 0;
            }

            .brand-heading {
                font-size: 37px;
            }

            .form-panel {
                padding-top: 28px;
                padding-bottom: 28px;
            }

            .form-subheading {
                margin-bottom: 22px;
            }

            .form-group {
                margin-bottom: 15px;
            }

            .form-divider {
                margin-top: 18px;
                margin-bottom: 13px;
            }
        }

        /* =========================================================
           SMOOTH LOGIN PAGE REVEAL (NO SECOND SPLASH SCREEN)
        ========================================================= */
        .page-container {
            opacity: 0;
            transform: translateY(12px);
            animation: glamePageReveal 650ms cubic-bezier(0.22, 1, 0.36, 1) 80ms forwards;
            will-change: opacity, transform;
        }

        .brand-panel,
        .form-panel {
            animation: glamePanelReveal 700ms cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        .brand-panel {
            animation-delay: 120ms;
        }

        .form-panel {
            animation-delay: 220ms;
        }

        @keyframes glamePageReveal {
            from {
                opacity: 0;
                transform: translateY(12px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes glamePanelReveal {
            from {
                opacity: 0.75;
                transform: translateY(8px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* =========================================================
           REDUCED MOTION
        ========================================================= */

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
    

        /* =========================================================
           FINAL UI POLISH — GLAME UNIFIED SIGN-IN
           Keeps the original two-panel layout and GLAME color identity.
        ========================================================= */

        :root {
            --primary: #43B5A0;
            --primary-light: #DCE8F2;
            --surface-glass: rgba(7, 19, 33, 0.42);
            --surface-border: rgba(220, 232, 242, 0.20);
        }

        body {
            background:
                radial-gradient(circle at 15% 15%, rgba(67, 181, 160, 0.16), transparent 30%),
                radial-gradient(circle at 85% 82%, rgba(8, 120, 209, 0.18), transparent 32%),
                linear-gradient(135deg, rgba(8, 24, 42, 0.56), rgba(16, 43, 73, 0.34)),
                url("./Images/background.png") center center / cover no-repeat fixed;
            background-color: var(--bg-dark);
        }

        .login-wrapper {
            position: relative;
            isolation: isolate;
            border: 1px solid var(--surface-border);
            border-radius: 28px;
            background: var(--surface-glass);
            box-shadow:
                0 34px 100px rgba(0, 0, 0, 0.38),
                0 8px 28px rgba(4, 13, 26, 0.20),
                inset 0 1px 0 rgba(255, 255, 255, 0.09);
        }

        .brand-panel {
            background:
                linear-gradient(150deg, rgba(11, 43, 70, 0.48), rgba(5, 20, 36, 0.30)),
                radial-gradient(circle at 12% 82%, rgba(67, 181, 160, 0.13), transparent 35%);
        }

        .brand-logo {
            border-color: rgba(220, 232, 242, 0.24);
            background: rgba(220, 232, 242, 0.11);
            box-shadow:
                0 10px 28px rgba(0, 0, 0, 0.20),
                inset 0 1px 0 rgba(255, 255, 255, 0.12);
        }

        .brand-heading {
            text-wrap: balance;
        }

        .brand-description {
            color: rgba(238, 246, 255, 0.88);
        }

        .feature-item {
            transition: transform 180ms ease, color 180ms ease;
        }

        .feature-item:hover {
            transform: translateX(4px);
            color: #ffffff;
        }

        .feature-icon {
            border-color: rgba(220, 232, 242, 0.17);
            background: rgba(220, 232, 242, 0.09);
        }

        .form-panel {
            background:
                linear-gradient(160deg, rgba(7, 19, 33, 0.48), rgba(7, 19, 33, 0.30));
        }

        .welcome-label {
            padding: 8px 11px;
            border: 1px solid rgba(67, 181, 160, 0.25);
            border-radius: 999px;
            background: rgba(67, 181, 160, 0.09);
        }

        .form-heading {
            color: #ffffff;
            text-wrap: balance;
        }

        .form-subheading {
            color: rgba(224, 234, 245, 0.86);
        }

        .form-label {
            color: #f5f8fc;
            letter-spacing: 0.15px;
        }

        .form-input {
            height: 54px;
            border-color: rgba(203, 213, 225, 0.27);
            border-radius: 13px;
            background: rgba(3, 12, 23, 0.43);
        }

        .form-input:hover {
            border-color: rgba(67, 181, 160, 0.58);
        }

        .form-input:focus {
            border-color: var(--primary);
            background: rgba(3, 12, 23, 0.62);
            box-shadow: 0 0 0 4px rgba(67, 181, 160, 0.13);
        }

        .password-toggle {
            height: 54px;
            border-radius: 0 13px 13px 0;
        }

        .remember-option,
        .field-hint {
            color: rgba(224, 234, 245, 0.82);
        }

        .login-button {
            min-height: 54px;
            border: 1px solid rgba(220, 232, 242, 0.30);
            border-radius: 13px;
            background: linear-gradient(115deg, #DCE8F2 0%, #9BDCCF 48%, #43B5A0 100%);
            box-shadow:
                0 10px 25px rgba(16, 111, 102, 0.20),
                inset 0 1px 0 rgba(255, 255, 255, 0.38);
            letter-spacing: 0.1px;
        }

        .login-button:hover {
            box-shadow:
                0 14px 30px rgba(16, 111, 102, 0.28),
                inset 0 1px 0 rgba(255, 255, 255, 0.42);
        }

        .error-message {
            border-color: rgba(252, 165, 165, 0.38);
            background: rgba(127, 29, 29, 0.30);
            box-shadow: inset 3px 0 0 rgba(248, 113, 113, 0.78);
        }

        .signup-text {
            color: rgba(224, 234, 245, 0.84);
        }

        .signup-text a {
            color: #b9f1e7;
        }

        .form-divider {
            background: linear-gradient(90deg, transparent, rgba(220, 232, 242, 0.24), transparent);
        }

        .security-note {
            color: rgba(224, 234, 245, 0.76);
        }

        .security-note i {
            color: #8fe0d1;
        }

        input:-webkit-autofill,
        input:-webkit-autofill:hover,
        input:-webkit-autofill:focus {
            -webkit-text-fill-color: #ffffff;
            box-shadow: 0 0 0 1000px #102b49 inset;
            transition: background-color 9999s ease-in-out 0s;
        }

        @media (max-width: 720px) {
            body {
                background:
                    radial-gradient(circle at 15% 10%, rgba(67, 181, 160, 0.15), transparent 34%),
                    linear-gradient(135deg, rgba(8, 24, 42, 0.58), rgba(16, 43, 73, 0.40)),
                    url("./Images/background.png") center center / cover no-repeat;
                background-color: var(--bg-dark);
                background-attachment: scroll;
            }

            .login-wrapper {
                border-radius: 24px;
                border-color: rgba(220, 232, 242, 0.23);
                box-shadow:
                    0 25px 70px rgba(0, 0, 0, 0.38),
                    inset 0 1px 0 rgba(255, 255, 255, 0.08);
            }

            .form-panel {
                background: rgba(7, 19, 33, 0.34);
            }
        }

        @media (max-width: 380px) {
            .form-input,
            .password-toggle {
                height: 51px;
            }

            .login-button {
                min-height: 52px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .feature-item {
                transition: none;
            }
        }

    </style>
</head>

<body>

<div class="page-container">

    <main class="login-wrapper">

        <!-- DESKTOP BRANDING PANEL -->

        <section class="brand-panel">

            <div class="brand-top">

                <div class="brand-logo">
                    <img
                        src="./G-logo.png"
                        alt="GLAME logo"
                    >
                </div>

                <div>
                    <div class="brand-name"><span class="letter-g">G</span><span class="letter-l">L</span><span class="letter-a">A</span><span class="letter-m">M</span><span class="letter-e">E</span></div>

                    <div class="brand-caption">
                        Learning System
                    </div>
                </div>

            </div>

            <div class="brand-content">

                <div class="eyebrow">
                    <i class="fa-solid fa-graduation-cap"></i>
                    Your learning journey starts here
                </div>

                <h1 class="brand-heading">
                    Discover more.
                    <br>
                    Learn <span>smarter.</span>
                </h1>

                <p class="brand-description">
                    Build your knowledge through interactive lessons,
                    engaging games, hands-on measurement activities,
                    and scientific exploration.
                </p>

                <div class="feature-list">

                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fa-solid fa-book-open"></i>
                        </div>

                        <span>
                            Learn through structured lessons
                        </span>
                    </div>

                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fa-solid fa-ruler-combined"></i>
                        </div>

                        <span>
                            Practice measurement and activities
                        </span>
                    </div>

                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fa-solid fa-flask"></i>
                        </div>

                        <span>
                            Explore, investigate, and improve
                        </span>
                    </div>

                </div>

            </div>

            <div class="brand-footer">
                <i class="fa-solid fa-shield-halved"></i>

                <span>
                    A learning space designed to help you grow.
                </span>
            </div>

        </section>

        <!-- LOGIN FORM PANEL -->

        <section class="form-panel">

            <!-- Mobile-only centered logo -->

            <div class="mobile-brand">

                <div class="brand-logo">
                    <img
                        src="./G-logo.png"
                        alt="GLAME logo"
                    >
                </div>

                <div class="brand-text">
                    <div class="brand-name"><span class="letter-g">G</span><span class="letter-l">L</span><span class="letter-a">A</span><span class="letter-m">M</span><span class="letter-e">E</span></div>

                    <div class="brand-caption">
                        Games · Lessons · Activities · Measure · Explore
                    </div>
                </div>

            </div>


            <div class="login-intro">
                <span class="welcome-label">
                    <i class="fa-solid fa-lock"></i>
                    SECURE ACCOUNT ACCESS
                </span>

                <h2 class="form-heading">Welcome to GLAME</h2>

                <p class="form-subheading">
Please sign in using your registered account credentials.
                </p>
            </div>

            <?php if (!empty($error)): ?>

                <div class="error-message" role="alert">
                    <i class="fa-solid fa-circle-exclamation"></i>

                    <span>
                        <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
                    </span>
                </div>

            <?php endif; ?>

            <form
                id="loginForm"
                aria-label="GLAME account sign in"
                method="POST"
                action=""
                autocomplete="on"
            >

                <input type="hidden" name="csrf_token" value="<?= glame_h(glame_csrf()) ?>">

                <!-- Student username or teacher/administrator email -->

                <div class="form-group">

                    <label class="form-label" for="identity">
                        Username or Email Address
                    </label>

                    <div class="input-wrapper">
                        <i class="fa-regular fa-user input-icon" aria-hidden="true"></i>

                        <input
                            type="text"
                            id="identity"
                            name="identity"
                            class="form-input"
                            placeholder="Enter your username or email address"
                            value="<?= glame_h($identityValue) ?>"
                            autocomplete="username"
                            autocapitalize="none"
                            spellcheck="false"
                            aria-describedby="identityHint"
                            maxlength="190"
                            required
                        >
                    </div>



                </div>

                <!-- Password -->

                <div class="form-group">

                    <label class="form-label" for="password">
                        Password
                    </label>

                    <div class="input-wrapper">

                        <i class="fa-solid fa-lock input-icon"></i>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-input"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            class="password-toggle"
                            id="togglePassword"
                            aria-label="Show password"
                            aria-pressed="false"
                        >
                            <i
                                class="fa-regular fa-eye"
                                id="passwordIcon"
                            ></i>
                        </button>

                    </div>

                </div>

                <!-- Remember / Forgot password -->

                <div class="form-options">

                    <label class="remember-option">
                        <input
                            type="checkbox"
                            id="rememberIdentity"
                        >

                        <span>Remember me</span>
                    </label>

                    <button
                        type="button"
                        class="forgot-button"
                        id="forgotPassword"
                    >
                        Forgot password?
                    </button>

                </div>

                <!-- Submit -->

                <button
                    type="submit"
                    class="login-button"
                    id="loginButton"
                >

                    <span class="button-spinner"></span>

                    <span class="button-text">
                        Sign in to GLAME
                    </span>

                    <i
                        class="fa-solid fa-arrow-right button-arrow"
                    ></i>

                </button>

            </form>

            <!-- Create account -->

            <p class="signup-text">
                Need an account?
                <a href="register_teacher.php">register with an invitation code</a>.
            </p>

            <div class="form-divider"></div>

            <div class="security-note">
                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>

                <span>Your account permissions and dashboard are assigned automatically.</span>
            </div>

        </section>

    </main>

</div>

<script>
    /*
    |--------------------------------------------------------------------------
    | PASSWORD VISIBILITY
    |--------------------------------------------------------------------------
    */

    const passwordInput = document.getElementById("password");
    const togglePassword = document.getElementById("togglePassword");
    const passwordIcon = document.getElementById("passwordIcon");

    togglePassword.addEventListener("click", function () {

        const showingPassword = passwordInput.type === "text";

        passwordInput.type = showingPassword ? "password" : "text";

        passwordIcon.className = showingPassword
            ? "fa-regular fa-eye"
            : "fa-regular fa-eye-slash";

        togglePassword.setAttribute(
            "aria-label",
            showingPassword ? "Show password" : "Hide password"
        );

        togglePassword.setAttribute(
            "aria-pressed",
            showingPassword ? "false" : "true"
        );

        passwordInput.focus();
    });


    /*
    |--------------------------------------------------------------------------
    | REMEMBER SIGN-IN IDENTITY
    |--------------------------------------------------------------------------
    | Stores the username or email only. The password is never saved.
    |--------------------------------------------------------------------------
    */

    const identityInput = document.getElementById("identity");
    const rememberIdentity = document.getElementById("rememberIdentity");
    const savedIdentityKey = "glame_saved_identity";

    try {

        const savedIdentity = localStorage.getItem(savedIdentityKey);

        if (savedIdentity && !identityInput.value) {
            identityInput.value = savedIdentity;
            rememberIdentity.checked = true;
        }

    } catch (error) {
        // Login remains usable if browser storage is unavailable.
    }


    /*
    |--------------------------------------------------------------------------
    | FORM SUBMISSION LOADING STATE
    |--------------------------------------------------------------------------
    */

    const loginForm = document.getElementById("loginForm");
    const loginButton = document.getElementById("loginButton");

    loginForm.addEventListener("submit", function (event) {

        if (!loginForm.checkValidity()) {
            return;
        }

        try {

            if (rememberIdentity.checked) {
                localStorage.setItem(
                    savedIdentityKey,
                    identityInput.value.trim()
                );
            } else {
                localStorage.removeItem(savedIdentityKey);
            }

        } catch (error) {
            // Continue login if browser storage is unavailable.
        }

        loginButton.disabled = true;
        loginButton.classList.add("is-loading");

        loginButton.querySelector(".button-text").textContent =
            "Signing in...";

        loginButton.querySelector(".button-arrow").style.display = "none";
    });


/*
|--------------------------------------------------------------------------
| FORGOT PASSWORD - AUTOMATIC EMAIL TRANSFER
|--------------------------------------------------------------------------
*/

document
    .getElementById("forgotPassword")
    .addEventListener("click", function () {

        const enteredIdentity = identityInput.value.trim();

        try {
            if (enteredIdentity !== "") {
                sessionStorage.setItem(
                    "glame_forgot_email",
                    enteredIdentity
                );
            } else {
                sessionStorage.removeItem("glame_forgot_email");
            }
        } catch (error) {
            // Continue even if browser storage is unavailable.
        }

        window.location.href = "forgot_password.php";
    });



</script>

</body>
</html>
