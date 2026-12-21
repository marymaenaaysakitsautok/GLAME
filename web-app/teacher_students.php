<?php
/* =========================================================
   GLAME — TEACHER STUDENT MANAGEMENT
   Synced with the current GLAME profile and learning records
========================================================= */

date_default_timezone_set('Asia/Manila');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/auth_helpers.php';
glame_require_role(['teacher']);

$teacherId = (int)($_SESSION['user_id'] ?? 0);
$teacherName = (string)($_SESSION['user_name'] ?? $_SESSION['name'] ?? 'Teacher');
$schoolName = (string)($_SESSION['school_name'] ?? '');
$activeTab = 'students';
$ok = '';
$err = '';
$edit = null;
$students = [];

function glame_ts_columns(mysqli $db, string $table): array {
    $columns = [];
    $safe = str_replace('`', '', $table);
    $result = $db->query("SHOW COLUMNS FROM `{$safe}`");
    while ($row = $result->fetch_assoc()) $columns[strtolower($row['Field'])] = $row['Field'];
    return $columns;
}
function glame_ts_has_table(mysqli $db, string $table): bool {
    $stmt = $db->prepare('SELECT COUNT(*) AS n FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    $stmt->bind_param('s', $table);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int)($row['n'] ?? 0) > 0;
}
function glame_ts_valid_date(string $date): bool {
    if ($date === '') return true;
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return false;
    return checkdate((int)substr($date, 5, 2), (int)substr($date, 8, 2), (int)substr($date, 0, 4));
}
function glame_student_initial(string $name): string {
    $name = trim($name);
    return $name !== '' ? strtoupper(mb_substr($name, 0, 1)) : 'S';
}

$userColumns = glame_ts_columns($conn, 'users');
$hasUserColumn = static function(string $column) use ($userColumns): bool { return isset($userColumns[strtolower($column)]); };

if (!$hasUserColumn('username')) {
    $err = 'The users table does not have a username column. Add users.username before creating student accounts.';
}

/* Load the same teacher profile photo used by teacher_activities_stacked.php. */
$teacherProfilePhoto = '';
try {
    if ($teacherId > 0 && isset($userColumns['profile_pic'])) {
        $teacherPhotoColumn = $userColumns['profile_pic'];
        $teacherPhotoStmt = $conn->prepare("SELECT `{$teacherPhotoColumn}` AS profile_pic FROM users WHERE id = ? LIMIT 1");
        $teacherPhotoStmt->bind_param('i', $teacherId);
        $teacherPhotoStmt->execute();
        $teacherPhotoRow = $teacherPhotoStmt->get_result()->fetch_assoc();
        $teacherProfilePhoto = (string)($teacherPhotoRow['profile_pic'] ?? '');
        $teacherPhotoStmt->close();
    }
} catch (Throwable $teacherPhotoError) {
    $teacherProfilePhoto = '';
}

/* Create and update use the same users fields read by profile.php. */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!glame_verify_csrf()) {
        $err = 'Your session expired. Please refresh the page and try again.';
    } else {
        $action = (string)($_POST['action'] ?? '');
        if (!empty($_SESSION['glame_teacher_unlocked']) === false) {
            $err = 'Please unlock your teacher dashboard before managing student accounts.';
        } elseif ($action === 'create' || $action === 'update') {
            $id = (int)($_POST['student_id'] ?? 0);
            $name = trim((string)($_POST['name'] ?? ''));
            $username = trim((string)($_POST['username'] ?? ''));
            $phone = trim((string)($_POST['phone'] ?? ''));
            $birthdate = trim((string)($_POST['birthdate'] ?? ''));
            $gender = trim((string)($_POST['gender'] ?? ''));
            $address = trim((string)($_POST['address'] ?? ''));
            $grade = trim((string)($_POST['grade_level'] ?? ''));
            $section = trim((string)($_POST['section'] ?? ''));

            if ($name === '' || mb_strlen($name) > 150) $err = 'Enter the student’s full name (maximum 150 characters).';
            elseif (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) $err = 'Username must be 3–50 characters and may contain only letters, numbers, dots, underscores, or hyphens.';
            elseif (!glame_ts_valid_date($birthdate)) $err = 'Choose a valid birthdate.';
            elseif (mb_strlen($phone) > 40 || mb_strlen($gender) > 40 || mb_strlen($address) > 2000 || mb_strlen($grade) > 50 || mb_strlen($section) > 100) $err = 'One or more fields exceed the allowed length.';
            elseif (!$hasUserColumn('teacher_id')) $err = 'The users table is missing teacher_id, so student ownership cannot be verified.';
            else {
                $password = (string)($_POST['password'] ?? '');
                if ($action === 'create' && strlen($password) < 8) $err = 'The temporary password must contain at least 8 characters.';
                else {
                    $check = $conn->prepare('SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1');
                    $checkId = $action === 'update' ? $id : 0;
                    $check->bind_param('si', $username, $checkId);
                    $check->execute();
                    $usernameTaken = (bool)$check->get_result()->fetch_assoc();
                    $check->close();
                    if ($usernameTaken) $err = 'That username is already used by another account.';
                    else {
                        $fields = [
                            'name' => $name,
                            'username' => $username,
                            'phone' => $phone,
                            'birthdate' => ($birthdate !== '' ? $birthdate : null),
                            'gender' => $gender,
                            'address' => $address,
                            'grade_level' => $grade,
                            'section' => $section
                        ];
                        if ($action === 'create') {
                            $fields['password'] = password_hash($password, PASSWORD_DEFAULT);
                            $fields['role'] = 'student';
                            $fields['teacher_id'] = $teacherId;
                            if ($hasUserColumn('school_name')) $fields['school_name'] = $schoolName;
                            if ($hasUserColumn('account_status')) $fields['account_status'] = 'active';
                        }
                        $set = [];
                        $values = [];
                        $types = '';
                        foreach ($fields as $field => $value) {
                            if ($hasUserColumn($field)) {
                                $set[] = '`' . $userColumns[strtolower($field)] . '` = ?';
                                $values[] = $value;
                                $types .= 's';
                            }
                        }
                        if ($action === 'create') {
                            $fieldNames = [];
                            foreach ($fields as $field => $value) if ($hasUserColumn($field)) $fieldNames[] = '`' . $userColumns[strtolower($field)] . '`';
                            if (!isset($userColumns['name'], $userColumns['username'], $userColumns['password'], $userColumns['role'], $userColumns['teacher_id'])) {
                                $err = 'The users table is missing one or more required account columns.';
                            } else {
                                $placeholders = implode(', ', array_fill(0, count($fieldNames), '?'));
                                $sql = 'INSERT INTO users (' . implode(', ', $fieldNames) . ') VALUES (' . $placeholders . ')';
                                try {
                                    $stmt = $conn->prepare($sql);
                                    $stmt->bind_param($types, ...$values);
                                    $stmt->execute();
                                    $stmt->close();
                                    $ok = 'Student account created successfully. Share the username and temporary password with the student.';
                                } catch (mysqli_sql_exception $e) {
                                    error_log('GLAME student create: ' . $e->getMessage());
                                    $err = 'Unable to create the student account. Check the username and database fields, then try again.';
                                }
                            }
                        } else {
                            if ($id <= 0) $err = 'Select a valid student account.';
                            else {
                                $values[] = $id; $types .= 'i';
                                $values[] = $teacherId; $types .= 'i';
                                $sql = 'UPDATE users SET ' . implode(', ', $set) . " WHERE id = ? AND teacher_id = ? AND LOWER(COALESCE(role,'student')) = 'student' LIMIT 1";
                                try {
                                    $stmt = $conn->prepare($sql);
                                    $stmt->bind_param($types, ...$values);
                                    $stmt->execute();
                                    $stmt->close();
                                    $ok = 'Student information updated successfully. The changes will appear on the student profile.';
                                } catch (mysqli_sql_exception $e) {
                                    error_log('GLAME student update: ' . $e->getMessage());
                                    $err = 'Unable to update the student information. Please try again.';
                                }
                            }
                        }
                    }
                }
            }
        } elseif ($action === 'reset') {
            $id = (int)($_POST['student_id'] ?? 0);
            $newPassword = (string)($_POST['new_password'] ?? '');
            if ($id <= 0 || strlen($newPassword) < 8) $err = 'The new password must contain at least 8 characters.';
            else {
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ? AND teacher_id = ? AND LOWER(COALESCE(role,'student')) = 'student' LIMIT 1");
                $stmt->bind_param('sii', $hashedPassword, $id, $teacherId);
                $stmt->execute();
                $changed = $stmt->affected_rows;
                $stmt->close();
                if ($changed >= 0) $ok = 'Student password updated successfully.';
            }
        }
    }
}

/* Load edit record, including the exact personal fields displayed by profile.php. */
$editId = (int)($_GET['edit'] ?? 0);
if ($editId > 0) {
    $selectFields = ['id','name','username','phone','birthdate','gender','address','grade_level','section','profile_pic'];
    $selectSql = [];
    foreach ($selectFields as $field) $selectSql[] = isset($userColumns[$field]) ? '`' . $userColumns[$field] . '`' : "'' AS `{$field}`";
    $stmt = $conn->prepare("SELECT " . implode(', ', $selectSql) . " FROM users WHERE id = ? AND teacher_id = ? AND LOWER(COALESCE(role,'student')) = 'student' LIMIT 1");
    $stmt->bind_param('ii', $editId, $teacherId);
    $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

/* Student directory: personal and class information only.
   Learning summaries and stage-level records belong to teacher.php?tab=student_progress. */
$studentSelect = ['u.id','u.name'];
foreach (['username','phone','birthdate','gender','address','grade_level','section','created_at','profile_pic'] as $field) {
    $studentSelect[] = isset($userColumns[$field]) ? 'u.`' . $userColumns[$field] . '` AS `' . $field . '`' : "'' AS `{$field}`";
}
$sql = 'SELECT ' . implode(', ', $studentSelect) . " FROM users u WHERE u.teacher_id = ? AND LOWER(COALESCE(u.role,'student')) = 'student' ORDER BY u.name ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $teacherId);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) $students[] = $row;
$stmt->close();
$totalStudents = count($students);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#102B49">
<title>Manage Students | GLAME Teacher</title>
<style>
:root {
    --navy:#173B63;
    --navy-dark:#102B49;
    --navy-soft:#234F79;
    --blue:#0878D1;
    --blue-light:#DCE8F2;
    --teal:#43B5A0;
    --teal-dark:#329985;
    --teal-light:#E5F6F2;
    --green:#16856F;
    --orange:#C77B25;
    --red:#C94747;
    --background:#F2F6FA;
    --surface:#FFFFFF;
    --text:#19324D;
    --muted:#647B91;
    --border:#D7E3EE;
    --shadow:0 8px 25px rgba(16,43,73,.08);
    --shadow-small:0 3px 12px rgba(16,43,73,.06);
    --radius:16px;
    --sidebar-width:255px;
}
*{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth}
body{font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif;background:var(--background);color:var(--text);min-height:100vh;font-size:14px}
button,input{font:inherit}button{cursor:pointer}a{color:inherit;text-decoration:none}
/* SIDEBAR — matches teacher.php */
.sidebar{position:fixed;left:0;top:0;width:var(--sidebar-width);height:100vh;background:linear-gradient(180deg,#102B49 0%,#173B63 100%);color:#fff;display:flex;flex-direction:column;z-index:1200;box-shadow:5px 0 22px rgba(16,43,73,.08);transition:transform .25s ease}
.brand{padding:25px 22px;border-bottom:1px solid rgba(255,255,255,.10)}
.brand-row{display:flex;align-items:center;gap:12px}
.brand-icon{width:44px;height:44px;display:flex;align-items:center;justify-content:center;border-radius:12px;background:rgba(255,255,255,.10);font-size:22px;flex-shrink:0}
.brand-title{font-size:20px;font-weight:800;letter-spacing:.5px}
.brand-subtitle{margin-top:5px;font-size:11px;line-height:1.5;color:rgba(255,255,255,.65)}
.sidebar-section{padding:20px 14px 7px;font-size:10px;font-weight:800;letter-spacing:1px;color:rgba(255,255,255,.48);text-transform:uppercase}
.nav{padding:0 12px 14px;overflow-y:auto;overscroll-behavior:contain;scrollbar-width:thin;scrollbar-color:rgba(255,255,255,.2) transparent}
.nav-link{display:flex;align-items:center;gap:12px;padding:12px 13px;margin-bottom:4px;border-radius:11px;color:rgba(255,255,255,.76);font-size:13px;font-weight:650;transition:background .2s,color .2s,transform .2s}
.nav-link:hover{background:rgba(255,255,255,.09);color:#fff;transform:translateX(2px)}
.nav-link.active{background:#fff;color:var(--navy);box-shadow:0 4px 12px rgba(0,0,0,.08)}
.nav-icon{width:22px;text-align:center;font-size:17px;flex-shrink:0}
.sidebar-footer{margin-top:auto;padding:16px;border-top:1px solid rgba(255,255,255,.10)}
.teacher-mini{display:flex;align-items:center;gap:10px;padding:10px;border-radius:12px;background:rgba(255,255,255,.07);min-width:0}
.teacher-avatar{width:38px;height:38px;border-radius:50%;background:#fff;color:var(--navy);display:flex;align-items:center;justify-content:center;font-weight:800;flex-shrink:0}
.teacher-mini-info{min-width:0;flex:1}
.teacher-mini-name{font-size:13px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.teacher-mini-role{font-size:11px;color:rgba(255,255,255,.58)}
/* MAIN + TOPBAR */
.main{margin-left:var(--sidebar-width);min-height:100vh;min-width:0}
.topbar{position:sticky;top:0;z-index:900;min-height:72px;background:rgba(255,255,255,.96);backdrop-filter:blur(12px);border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;padding:0 30px;gap:16px}
.topbar-left{display:flex;align-items:center;gap:12px;min-width:0}
.mobile-menu{display:none;align-items:center;justify-content:center;width:40px;height:40px;border:0;border-radius:10px;background:var(--blue-light);color:var(--blue);font-size:19px}
.top-title{font-size:16px;font-weight:800;color:var(--navy)}
.top-subtitle{font-size:12px;color:var(--muted);margin-top:2px}
.topbar-right{display:flex;align-items:center;gap:12px}
.teacher-top{display:flex;align-items:center;gap:10px}
.top-avatar{width:38px;height:38px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:var(--teal-light);color:var(--green);font-weight:800}
.top-name{font-size:12px;font-weight:750;color:var(--navy)}
.top-role{font-size:11px;color:var(--muted)}
.sidebar-overlay{display:none;position:fixed;inset:0;background:rgba(9,28,45,.52);backdrop-filter:blur(2px);z-index:1100}
/* PAGE CONTENT */
.content{max-width:1600px;margin:0 auto;padding:28px 30px 48px}
.breadcrumb{display:flex;align-items:center;gap:8px;color:#8293A5;font-size:11px;font-weight:650;margin-bottom:12px}
.breadcrumb span:last-child{color:var(--teal-dark)}
.page-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;margin-bottom:23px}
.heading-copy{min-width:0}
.eyebrow{display:inline-flex;align-items:center;gap:7px;margin-bottom:8px;color:var(--teal-dark);font-size:10px;font-weight:850;letter-spacing:1.15px;text-transform:uppercase}
.eyebrow:before{content:"";width:18px;height:2px;border-radius:4px;background:var(--teal)}
.page-heading h1{color:var(--navy);font-size:27px;line-height:1.2;font-weight:850;letter-spacing:-.65px}
.page-heading p{margin-top:7px;color:var(--muted);font-size:13px;line-height:1.6}
.heading-tag{display:inline-flex;align-items:center;gap:8px;padding:9px 13px;border:1px solid #D9E9E7;border-radius:10px;background:#F2FBF8;color:#258675;font-size:11px;font-weight:750;white-space:nowrap}
/* STAT CARDS */
.stats-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:15px;margin-bottom:22px}.student-count-grid{grid-template-columns:minmax(220px,280px)}
.stat-card{position:relative;display:flex;align-items:center;gap:14px;min-width:0;padding:18px;background:var(--surface);border:1px solid var(--border);border-radius:14px;box-shadow:var(--shadow-small);overflow:hidden}
.stat-card:after{content:"";position:absolute;width:82px;height:82px;right:-34px;top:-37px;border-radius:50%;background:var(--stat-tint, #E5F6F2);opacity:.75}
.stat-icon{width:43px;height:43px;display:flex;align-items:center;justify-content:center;flex-shrink:0;border-radius:12px;background:var(--stat-tint,#E5F6F2);color:var(--stat-color,var(--green));font-size:19px}
.stat-info{min-width:0;position:relative;z-index:1}
.stat-label{font-size:10px;font-weight:800;letter-spacing:.55px;color:#8091A3;text-transform:uppercase}
.stat-value{margin-top:3px;color:var(--navy);font-size:23px;font-weight:850;line-height:1.15;letter-spacing:-.5px}
.stat-note{margin-top:3px;color:#8A9AAA;font-size:10px}
/* PANELS + FORMS */
.panel{background:#fff;border:1px solid var(--border);border-radius:var(--radius);box-shadow:var(--shadow-small);margin-bottom:22px;overflow:hidden}
.panel-header{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:20px 23px;border-bottom:1px solid #E8EEF4}
.panel-heading{display:flex;align-items:center;gap:12px;min-width:0}
.panel-icon{width:39px;height:39px;display:flex;align-items:center;justify-content:center;border-radius:11px;background:var(--teal-light);font-size:18px;flex-shrink:0}
.panel-kicker{font-size:9px;font-weight:850;letter-spacing:1px;color:#8294A6;text-transform:uppercase}
.panel-title{margin-top:2px;color:var(--navy);font-size:15px;font-weight:800}
.panel-description{margin-top:3px;color:#8494A4;font-size:11px}
.panel-body{padding:22px 23px}
.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:17px 20px}
.form-field{min-width:0}
.form-field.full{grid-column:1/-1}
.form-label{display:block;margin-bottom:7px;color:#3C536A;font-size:11px;font-weight:800}
.form-control{display:block;width:100%;min-height:43px;padding:10px 12px;border:1px solid #D8E2EC;border-radius:9px;background:#fff;color:var(--text);font-size:12px;outline:none;transition:border-color .2s,box-shadow .2s}
.form-control::placeholder{color:#A4B0BC}
.form-control:focus{border-color:var(--teal);box-shadow:0 0 0 3px rgba(67,181,160,.13)}
.form-hint{margin-top:6px;color:#8A9AAA;font-size:10px;line-height:1.5}
.form-actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:21px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:40px;padding:9px 15px;border:1px solid transparent;border-radius:9px;font-size:12px;font-weight:800;transition:all .2s}
.btn-primary{background:var(--teal);border-color:var(--teal);color:#073C3A;box-shadow:0 4px 10px rgba(67,181,160,.16)}
.btn-primary:hover{background:#35A58F;border-color:#35A58F;transform:translateY(-1px)}
.btn-light{background:#F3F6F9;border-color:#E0E8EF;color:#61758A}
.btn-light:hover{background:#E9F0F5;color:var(--navy)}
.btn-navy{background:var(--navy);border-color:var(--navy);color:#fff}
.btn-navy:hover{background:var(--navy-soft)}
/* ALERTS */
.alert{display:flex;align-items:flex-start;gap:10px;padding:13px 15px;margin-bottom:18px;border-radius:10px;font-size:12px;font-weight:650;line-height:1.55}
.alert-success{background:#EAF8F1;border:1px solid #CBEBDD;color:#177454}
.alert-error{background:#FFF0F1;border:1px solid #F2D2D7;color:#AD3546}
.alert-symbol{width:19px;height:19px;display:flex;align-items:center;justify-content:center;flex-shrink:0;border-radius:50%;background:currentColor;color:#fff;font-size:11px}
/* TABLE TOOLBAR + TABLE */
.table-toolbar{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:17px 22px;border-bottom:1px solid #E8EEF4}
.table-count{display:flex;align-items:center;gap:8px;color:var(--navy);font-size:12px;font-weight:800}
.count-pill{display:inline-flex;align-items:center;justify-content:center;min-width:25px;height:23px;padding:0 7px;border-radius:7px;background:var(--teal-light);color:var(--teal-dark);font-size:11px}
.directory-tools{display:flex;align-items:center;justify-content:flex-end;gap:10px;flex:1}.progress-page-link{display:inline-flex;align-items:center;justify-content:center;min-height:37px;padding:0 12px;border-radius:9px;background:var(--teal-light);color:var(--teal-dark);font-size:10px;font-weight:850;white-space:nowrap}.progress-page-link:hover{background:var(--teal);color:#fff}.search-box{position:relative;width:min(280px,100%)}
.search-box input{width:100%;height:37px;padding:8px 12px 8px 35px;border:1px solid #DCE5ED;border-radius:9px;background:#FAFCFD;color:var(--text);font-size:11px;outline:none}
.search-box input:focus{border-color:var(--teal);box-shadow:0 0 0 3px rgba(67,181,160,.1)}
.search-icon{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#91A1B0;font-size:13px;pointer-events:none}
.table-wrap{width:100%;overflow-x:auto;scrollbar-width:thin;scrollbar-color:#C6D2DD #F3F6F9}
.student-table{width:100%;min-width:1180px;border-collapse:separate;border-spacing:0}
.student-table thead th{padding:13px 15px;background:#F6F9FB;border-bottom:1px solid #E5ECF2;color:#71869A;font-size:9px;font-weight:850;letter-spacing:.75px;text-align:left;text-transform:uppercase;white-space:nowrap}
.student-table tbody td{padding:14px 15px;border-bottom:1px solid #EDF1F5;color:#52677C;font-size:11px;vertical-align:middle}
.student-table tbody tr{transition:background .15s}
.student-table tbody tr:hover{background:#F8FBFC}
.student-table tbody tr:last-child td{border-bottom:0}
.student-cell{display:flex;align-items:center;gap:10px;min-width:180px}
.student-avatar{width:36px;height:36px;display:flex;align-items:center;justify-content:center;flex-shrink:0;border-radius:10px;background:#E9F2F8;color:var(--navy);font-size:12px;font-weight:850}.student-avatar-image{object-fit:cover;border:1px solid #E5ECF2}.student-address{max-width:220px;min-width:150px;white-space:normal;line-height:1.45;overflow-wrap:anywhere;color:#647B91}
.student-name{color:var(--navy);font-size:11px;font-weight:800}
.student-sub{margin-top:2px;color:#91A0AE;font-size:9px}
.username{color:#647B91;font-weight:650}
.grade-chip{display:inline-flex;padding:5px 8px;border-radius:7px;background:#F0F4F8;color:#526B82;font-size:10px;font-weight:750;white-space:nowrap}

.row-actions{display:flex;align-items:center;gap:7px;flex-wrap:wrap}
.action-link{display:inline-flex;align-items:center;justify-content:center;min-height:30px;padding:6px 9px;border:1px solid #DCE6EF;border-radius:7px;background:#EFF4F8;color:var(--navy);font-size:10px;font-weight:800;white-space:nowrap}
.action-link:hover{background:var(--navy);border-color:var(--navy);color:#fff}
.reset-form{display:flex;align-items:center;gap:5px}
.reset-form input{width:112px;height:30px;padding:5px 8px;border:1px solid #DCE5ED;border-radius:7px;font-size:10px;outline:none}
.reset-form input:focus{border-color:var(--teal);box-shadow:0 0 0 2px rgba(67,181,160,.12)}
.reset-form button{height:30px;padding:0 9px;border:1px solid var(--navy);border-radius:7px;background:var(--navy);color:#fff;font-size:10px;font-weight:800}
.reset-form button:hover{background:var(--navy-soft)}
.empty-state{padding:48px 20px!important;text-align:center!important;color:#8293A4!important}
.empty-icon{display:block;margin-bottom:9px;font-size:28px}
.empty-title{display:block;color:var(--navy);font-size:13px;font-weight:800}
.empty-copy{display:block;margin-top:4px;font-size:11px;font-weight:500}
.current-student-photo{display:flex;align-items:center;gap:12px;margin:0 0 18px;padding:12px;border:1px solid #E5ECF2;border-radius:12px;background:#F8FBFD;color:#61778C;font-size:11px;font-weight:700}.current-student-photo img{width:52px;height:52px;border-radius:50%;object-fit:cover;border:2px solid #fff;box-shadow:0 2px 8px rgba(16,43,73,.12)}
/* MOBILE / TABLET */
@media(max-width:1200px){.stats-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.content{padding-left:23px;padding-right:23px}}
@media(max-width:900px){.sidebar{transform:translateX(-100%)}.sidebar.open{transform:translateX(0)}.sidebar-overlay.open{display:block}.main{margin-left:0;width:100%}.mobile-menu{display:inline-flex}.topbar{padding:0 20px}.content{padding-bottom:35px}}
@media(max-width:650px){.topbar{min-height:64px;padding:9px 13px;gap:8px}.topbar-left{gap:9px;flex:1}.top-title{font-size:14px}.top-subtitle{display:none}.top-name,.top-role{display:none}.top-avatar{width:35px;height:35px}.content{padding:19px 13px 30px}.page-heading{flex-direction:column;gap:12px;margin-bottom:18px}.page-heading h1{font-size:23px}.page-heading p{font-size:12px}.heading-tag{font-size:10px}.stats-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.stat-card{padding:13px 11px;gap:9px}.stat-icon{width:36px;height:36px;font-size:16px}.stat-value{font-size:20px}.stat-label{font-size:9px}.stat-note{font-size:9px}.panel{border-radius:13px;margin-bottom:16px}.panel-header{padding:16px}.panel-body{padding:17px 15px}.panel-title{font-size:14px}.panel-description{font-size:10px}.form-grid{grid-template-columns:1fr;gap:14px}.form-field.full{grid-column:auto}.form-actions{flex-direction:column;align-items:stretch}.form-actions .btn{width:100%}.table-toolbar{align-items:flex-start;flex-direction:column;padding:15px}.directory-tools{width:100%;align-items:stretch;flex-direction:column}.progress-page-link{width:100%}.search-box{width:100%}.student-table{min-width:1180px}.alert{font-size:11px}}
@media(max-width:360px){.content{padding-left:10px;padding-right:10px}.stats-grid{gap:8px}.stat-card{padding:11px 9px}.stat-value{font-size:18px}.panel-body{padding:15px 12px}}
@media(prefers-reduced-motion:reduce){*,*::before,*::after{scroll-behavior:auto!important;transition:none!important}}

/* =========================================================
   TEACHER SIDEBAR + TOPBAR — synced to teacher_activities_stacked.php
   Presentation only; student-management logic and page content stay intact.
========================================================= */
.sidebar{background:linear-gradient(180deg,#102B49 0%,#14395D 58%,#102B49 100%)!important;border-right:1px solid rgba(255,255,255,.07);box-shadow:8px 0 30px rgba(12,35,58,.10)}
.brand{padding:25px 21px 23px!important;border-bottom-color:rgba(255,255,255,.09)!important}
.brand-icon{width:46px!important;height:46px!important;border-radius:14px!important;background:rgba(67,181,160,.16)!important;color:#BDECE3!important;border:1px solid rgba(111,215,196,.20)!important}
.brand-title{font-size:21px!important;letter-spacing:1.1px!important}
.brand-subtitle{color:rgba(231,242,250,.66)!important;line-height:1.55!important}
.sidebar-section{padding:22px 17px 9px!important;color:rgba(207,225,239,.48)!important;font-size:9px!important;letter-spacing:1.25px!important}
.nav{padding:0 11px 14px!important;overflow-y:auto;overscroll-behavior:contain;scrollbar-width:thin;scrollbar-color:rgba(255,255,255,.2) transparent}
.nav-link{min-height:44px;padding:11px 13px!important;margin-bottom:5px!important;border:1px solid transparent!important;border-radius:12px!important;color:rgba(240,247,252,.76)!important;font-size:13px!important;font-weight:650!important;transition:background .18s ease,border-color .18s ease,transform .18s ease!important}
.nav-link:hover{background:rgba(67,181,160,.12)!important;border-color:rgba(67,181,160,.12)!important;color:#fff!important;transform:translateX(2px)}
.nav-link.active{background:linear-gradient(100deg,#43B5A0,#72CEBC)!important;color:#102B49!important;box-shadow:0 6px 16px rgba(30,157,137,.20)!important;font-weight:800!important}
.nav-icon{width:23px!important;font-size:16px!important}
.sidebar-footer{border-top-color:rgba(255,255,255,.09)!important}
.teacher-mini{padding:11px!important;border:1px solid rgba(255,255,255,.08)!important;background:rgba(255,255,255,.055)!important}
.teacher-sidebar-profile-link{display:flex;align-items:center;gap:10px;width:100%;color:#fff;text-decoration:none;cursor:pointer;transition:background .18s ease,border-color .18s ease,transform .18s ease}
.teacher-sidebar-profile-link:hover{background:rgba(67,181,160,.13)!important;border-color:rgba(111,215,196,.24)!important;transform:translateY(-1px)}
.teacher-sidebar-profile-link:focus-visible{outline:3px solid rgba(111,215,196,.55);outline-offset:3px}
.teacher-avatar{background:#43B5A0!important;color:#102B49!important;box-shadow:0 3px 10px rgba(0,0,0,.12);overflow:hidden}
.teacher-avatar img{display:block;width:100%;height:100%;object-fit:cover;border-radius:50%}
.sidebar-profile-settings{margin-left:auto;flex:0 0 auto;color:#9CCFC5;font-size:14px}
.teacher-mini-role{font-size:10px!important;color:rgba(231,242,250,.62)!important}
.main{min-width:0}
.topbar{height:auto!important;min-height:76px!important;padding:13px 32px!important;background:rgba(255,255,255,.91)!important;border-bottom:1px solid rgba(220,230,239,.9)!important;box-shadow:0 4px 18px rgba(16,43,73,.035)!important;backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px)}
.topbar-left{display:flex;align-items:center;gap:12px;min-width:0}
.top-title{color:#173B63!important;font-size:16px!important;font-weight:800!important;letter-spacing:-.25px!important}
.top-subtitle{color:#73889B!important;font-size:11px!important}
.topbar-right{display:flex;align-items:center;gap:12px}
.teacher-top{display:flex;align-items:center;gap:10px}
.teacher-profile-link{display:flex;align-items:center;gap:10px;color:inherit;text-decoration:none;border-radius:14px;padding:5px 8px;transition:background .18s ease}
.teacher-profile-link:hover{background:#f0f5fa}
.top-avatar{width:38px;height:38px;flex:0 0 38px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:#E2F3EF!important;color:#167B70!important;border:1px solid #C9E8E1;font-weight:800;overflow:hidden}
.top-name{color:#173B63!important;font-size:12px;font-weight:800}
.top-role{color:#7A8EA1!important;font-size:11px}
.profile-edit-icon{font-size:14px;color:#66819a;margin-left:2px}
.teacher-profile-link{cursor:pointer!important;position:relative;z-index:1}
.teacher-profile-link:focus-visible{outline:3px solid rgba(67,181,160,.45);outline-offset:3px}
.top-avatar img{display:block;width:100%;height:100%;object-fit:cover;border-radius:50%}
.mobile-menu{display:none;align-items:center;justify-content:center;flex:0 0 40px;width:40px!important;height:40px!important;border:1px solid #c8d9e8!important;border-radius:12px!important;background:#e8f2fa!important;color:#173B63!important;box-shadow:0 3px 8px rgba(16,43,73,.07);font-size:20px!important}
.sidebar-overlay{z-index:1100;background:rgba(9,28,45,.48);backdrop-filter:blur(2px);-webkit-backdrop-filter:blur(2px)}
@media(max-width:900px){.sidebar{width:min(290px,86vw)!important;transform:translateX(-100%)}.sidebar.open{transform:translateX(0)}.sidebar-overlay.open{display:block}.main{margin-left:0!important;width:100%}.mobile-menu{display:inline-flex}.topbar{padding:12px 17px!important}}
@media(max-width:650px){.topbar{min-height:64px!important;padding:9px 12px!important;gap:8px}.topbar-left{gap:9px;flex:1}.top-title{font-size:14px!important;line-height:1.25}.top-subtitle{display:block!important;margin-top:2px;font-size:10px!important;line-height:1.25;color:#6b8298!important}.top-name,.top-role{display:none}.teacher-profile-link{padding:3px}.profile-edit-icon{display:none}.top-avatar{width:37px;height:37px;flex-basis:37px}.mobile-menu{display:inline-flex;flex:0 0 40px;width:40px!important;height:40px!important}.sidebar{width:min(290px,86vw)!important}}

.logout-confirm-overlay {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 999999;
    background: rgba(12, 22, 42, 0.58);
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
    border: 1px solid #e5eaf2;
    border-radius: 18px;
    text-align: center;
    box-shadow: 0 18px 55px rgba(15, 32, 60, 0.18);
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
    background: #edf2fa;
    color: #263f68;
    font-size: 27px;
}

.logout-confirm-box h3 {
    margin: 0 0 10px;
    color: #1e3152;
    font-size: 21px;
    font-weight: 700;
}

.logout-confirm-box p {
    margin: 0;
    color: #778397;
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
    background: #eef1f6;
    color: #526078;
}

.logout-cancel-btn:hover {
    background: #e1e7f0;
}

.logout-yes-btn {
    background: #263f68;
    color: #ffffff;
}

.logout-yes-btn:hover {
    background: #1b3053;
    box-shadow: 0 4px 12px rgba(38, 63, 104, 0.22);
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
            <button type="button" class="logout-cancel-btn" onclick="closeLogoutConfirmation()">
                Cancel
            </button>

            <button type="button" class="logout-yes-btn" id="confirmLogoutBtn">
                Log Out
            </button>
        </div>
    </div>
</div>
<body>

<!-- SIDEBAR: MATCHED TO teacher_activities_stacked.php -->
<aside class="sidebar" id="sidebar">
    <div class="brand">
        <div class="brand-row">
            <div class="brand-icon">🎓</div>
            <div>
                <div class="brand-title">GLAME</div>
                <div class="brand-subtitle">Games • Lessons • Activities<br>Measure • Explore</div>
            </div>
        </div>
    </div>


    <div class="sidebar-section">Teacher Workspace</div>
    <nav class="nav">
        <a href="teacher.php?tab=overview" class="nav-link"><span class="nav-icon">📊</span><span>Overview</span></a>
        <a href="teacher.php?tab=session_access" class="nav-link"><span class="nav-icon">🔐</span><span>GLAME Session Access</span></a>
        <a href="teacher_students.php" class="nav-link active" aria-current="page"><span class="nav-icon">👨‍🎓</span><span>Manage Students</span></a>

        <div class="sidebar-section">Student Overview</div>
        <a href="teacher.php?tab=student_progress" class="nav-link"><span class="nav-icon">📈</span><span>Student Progress</span></a>
        <a href="teacher.php?tab=games" class="nav-link"><span class="nav-icon">🎮</span><span>Games Overview</span></a>
        <a href="teacher.php?tab=content" class="nav-link"><span class="nav-icon">📚</span><span>Lesson Management</span></a>
        <a href="teacher.php?tab=activities" class="nav-link"><span class="nav-icon">📝</span><span>Student Activities</span></a>
        <a href="teacher.php?tab=measure" class="nav-link"><span class="nav-icon">📏</span><span>Measure Tracking</span></a>
        <a href="teacher.php?tab=investigations" class="nav-link"><span class="nav-icon">🔬</span><span>Explore Overview</span></a>

        <div class="sidebar-section">Learning Content</div>
        <a href="teacher.php?tab=share" class="nav-link"><span class="nav-icon">🔗</span><span>Share</span></a>

        <div class="sidebar-section">Administration</div>
        <a href="teacher.php?tab=settings" class="nav-link"><span class="nav-icon">⚙️</span><span>Settings</span></a>
<a href="logout.php" class="nav-link" onclick="return showLogoutConfirmation(event, this);">
    <span class="nav-icon">🚪</span>
    <span>Logout</span>
</a>
    </nav>

    <div class="sidebar-footer">
        <a class="teacher-mini teacher-sidebar-profile-link" href="teacher_profile.php" title="Open teacher profile settings" aria-label="Open teacher profile settings">
            <div class="teacher-avatar">
                <?php if ($teacherProfilePhoto !== ''): ?>
                    <img src="<?= glame_h($teacherProfilePhoto) ?>" alt="Teacher profile photo">
                <?php else: ?>
                    <?= glame_h(glame_student_initial($teacherName)) ?>
                <?php endif; ?>
            </div>
            <div class="teacher-mini-info">
                <div class="teacher-mini-name"><?= glame_h($teacherName) ?></div>
                <div class="teacher-mini-role">Teacher Account · Profile settings</div>
            </div>
            <span class="sidebar-profile-settings" aria-hidden="true">⚙</span>
        </a>
    </div>
</aside>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<main class="main">
    <!-- TOPBAR: MATCHED TO teacher_activities_stacked.php -->
    <header class="topbar">
        <div class="topbar-left">
            <button class="mobile-menu" type="button" onclick="toggleSidebar()" aria-label="Open navigation menu" aria-controls="sidebar" aria-expanded="false" id="menuButton">☰</button>
            <div>
                <div class="top-title">GLAME Teacher Dashboard</div>
            </div>
        </div>
        <div class="topbar-right">
            <a class="teacher-top teacher-profile-link" href="teacher_profile.php" title="Open teacher profile settings" aria-label="Open teacher profile settings">
                <div class="top-avatar">
                    <?php if ($teacherProfilePhoto !== ''): ?>
                        <img src="<?= glame_h($teacherProfilePhoto) ?> " alt="Teacher profile photo">
                    <?php else: ?>
                        <?= glame_h(glame_student_initial($teacherName)) ?>
                    <?php endif; ?>
                </div>⚙
                <div>
                    <div class="top-name"><?= glame_h($teacherName) ?></div>
                    <div class="top-role">Teacher · Profile settings</div>
                </div>
                
            </a>
        </div>
    </header>

    <div class="content">


        <?php if ($ok !== ''): ?>
            <div class="alert alert-success" role="status"><span class="alert-symbol">✓</span><span><?= glame_h($ok) ?></span></div>
        <?php endif; ?>
        <?php if ($err !== ''): ?>
            <div class="alert alert-error" role="alert"><span class="alert-symbol">!</span><span><?= glame_h($err) ?></span></div>
        <?php endif; ?>

        <!-- PAGE INTRO -->
        <section class="page-heading">
            <div class="heading-copy">
                <div class="eyebrow">STUDENT MANAGEMENT</div>
                <h1>Manage Students</h1>
                <p>Create and manage student accounts, and keep each student’s personal and class information up to date.</p>
            </div>
            <div class="heading-tag">🎓 Teacher Workspace</div>
        </section>

        <!-- STUDENT COUNT -->
        <section class="stats-grid student-count-grid" aria-label="Student directory overview">
            <article class="stat-card" style="--stat-tint:#E5F6F2;--stat-color:#16856F">
                <div class="stat-icon">👨‍🎓</div>
                <div class="stat-info"><div class="stat-label">My Students</div><div class="stat-value"><?= number_format($totalStudents) ?></div><div class="stat-note">Accounts assigned to you</div></div>
            </article>
        </section>

        <!-- CREATE / EDIT STUDENT -->
        <section class="panel" id="studentForm">
            <div class="panel-header">
                <div class="panel-heading">
                    <div class="panel-icon"><?= $edit ? '✏️' : '➕' ?></div>
                    <div>
                        <div class="panel-kicker">ACCOUNT MANAGEMENT</div>
                        <div class="panel-title"><?= $edit ? 'Edit Student Information' : 'Create Student Account' ?></div>
                        <div class="panel-description"><?= $edit ? 'Update the selected student’s class information.' : 'Add a student account under your teacher profile.' ?></div>
                    </div>
                </div>
            </div>
            <div class="panel-body">
                <form method="POST" action="<?= $edit ? 'teacher_students.php?edit=' . (int)$edit['id'] . '#studentForm' : 'teacher_students.php#studentForm' ?>" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= glame_h(glame_csrf()) ?>">
                    <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
                    <?php if ($edit): ?><input type="hidden" name="student_id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
                    <?php if ($edit && !empty($edit['profile_pic'])): ?>
                        <div class="current-student-photo"><img src="<?= glame_h($edit['profile_pic']) ?>" alt="Student profile photo"><span>Current student profile photo</span></div>
                    <?php endif; ?>
                    <div class="form-grid">
                        <div class="form-field">
                            <label class="form-label" for="studentName">Student Full Name *</label>
                            <input class="form-control" type="text" id="studentName" name="name" maxlength="150" required value="<?= glame_h($edit['name'] ?? '') ?>" placeholder="Enter complete name">
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="studentUsername">Username *</label>
                            <input class="form-control" type="text" id="studentUsername" name="username" maxlength="50" minlength="3" pattern="[A-Za-z0-9._-]{3,50}" required value="<?= glame_h($edit['username'] ?? '') ?>" placeholder="example: grade7-001" autocomplete="off">
                        </div>
                        <?php if (!$edit): ?>
                        <div class="form-field">
                            <label class="form-label" for="studentPassword">Temporary Password *</label>
                            <input class="form-control" type="password" id="studentPassword" name="password" required minlength="8" autocomplete="new-password" placeholder="At least 8 characters">
                            <div class="form-hint">The student can use this password to sign in. Share it privately.</div>
                        </div>
                        <?php endif; ?>
                        <div class="form-field">
                            <label class="form-label" for="studentPhone">Phone Number</label>
                            <input class="form-control" type="tel" id="studentPhone" name="phone" maxlength="40" value="<?= glame_h($edit['phone'] ?? '') ?>" placeholder="09XX XXX XXXX">
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="studentBirthdate">Birthdate</label>
                            <input class="form-control" type="date" id="studentBirthdate" name="birthdate" value="<?= glame_h($edit['birthdate'] ?? '') ?>">
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="studentGender">Gender</label>
                            <select class="form-control" id="studentGender" name="gender">
                                <option value="" <?= empty($edit['gender']) ? 'selected' : '' ?>>Not provided</option>
                                <option value="Female" <?= ($edit['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                                <option value="Male" <?= ($edit['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
                                <option value="Other" <?= ($edit['gender'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="gradeLevel">Grade Level</label>
                            <input class="form-control" type="text" id="gradeLevel" name="grade_level" maxlength="50" value="<?= glame_h($edit['grade_level'] ?? '') ?>" placeholder="Example: Grade 3">
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="studentSection">Section</label>
                            <input class="form-control" type="text" id="studentSection" name="section" maxlength="100" value="<?= glame_h($edit['section'] ?? '') ?>" placeholder="Enter section">
                        </div>
                        <div class="form-field full">
                            <label class="form-label" for="studentAddress">Complete Address</label>
                            <textarea class="form-control" id="studentAddress" name="address" maxlength="2000" rows="3" placeholder="House / street, barangay, municipality or city, province, postal code"><?= glame_h($edit['address'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button class="btn btn-primary" type="submit"><?= $edit ? '✓ Save Changes' : '＋ Create Student Account' ?></button>
                        <?php if ($edit): ?><a class="btn btn-light" href="teacher_students.php">Cancel Editing</a><?php endif; ?>
                    </div>
                </form>
            </div>
        </section>

        <!-- STUDENT DIRECTORY -->
        <section class="panel">
            <div class="panel-header">
                <div class="panel-heading">
                    <div class="panel-icon">👥</div>
                    <div>
                        <div class="panel-kicker">YOUR CLASSROOM</div>
                        <div class="panel-title">Student Directory</div>
                        <div class="panel-description">View and manage your students’ personal and class information.</div>
                    </div>
                </div>
            </div>

            <div class="table-toolbar">
                <div class="table-count">Registered Students <span class="count-pill"><?= number_format($totalStudents) ?></span></div>
                <div class="directory-tools">
                    <a class="progress-page-link" href="teacher.php?tab=student_progress">📈 View Student Progress</a>
                    <label class="search-box">
                        <span class="search-icon">⌕</span>
                        <input type="search" id="studentSearch" placeholder="Search name, username, phone, grade..." aria-label="Search students">
                    </label>
                </div>
            </div>

            <div class="table-wrap">
                <table class="student-table">
                    <thead>
                        <tr>
                            <th>Student</th><th>Username</th><th>Phone Number</th><th>Birthdate</th><th>Gender</th><th>Grade Level</th><th>Section</th><th>Complete Address</th><th>Manage</th>
                        </tr>
                    </thead>
                    <tbody id="studentTableBody">
                    <?php if ($totalStudents > 0): ?>
                        <?php foreach ($students as $st): ?>
                            <tr class="student-row">
                                <td>
                                    <div class="student-cell">
                                        <?php if (!empty($st['profile_pic'])): ?>
                                            <img class="student-avatar student-avatar-image" src="<?= glame_h($st['profile_pic']) ?>" alt="<?= glame_h($st['name']) ?> profile photo" loading="lazy">
                                        <?php else: ?>
                                            <div class="student-avatar"><?= glame_h(glame_student_initial((string)$st['name'])) ?></div>
                                        <?php endif; ?>
                                        <div><div class="student-name"><?= glame_h($st['name']) ?></div><div class="student-sub">Student ID: <?= (int)$st['id'] ?></div></div>
                                    </div>
                                </td>
                                <td class="username"><?= glame_h($st['username'] ?: '—') ?></td>
                                <td><?= glame_h($st['phone'] ?: 'Not provided') ?></td>
                                <td><?= !empty($st['birthdate']) ? glame_h(date('M j, Y', strtotime($st['birthdate']))) : 'Not provided' ?></td>
                                <td><?= glame_h($st['gender'] ?: 'Not provided') ?></td>
                                <td><span class="grade-chip"><?= glame_h($st['grade_level'] ?: 'Not set') ?></span></td>
                                <td><?= glame_h($st['section'] ?: 'Not set') ?></td>
                                <td><div class="student-address" title="<?= glame_h($st['address'] ?: 'Not provided') ?>"><?= glame_h($st['address'] ?: 'Not provided') ?></div></td>
                                <td>
                                    <div class="row-actions">
                                        <a class="action-link" href="teacher_students.php?edit=<?= (int)$st['id'] ?>#studentForm">✎ Edit</a>
                                        <form method="POST" class="reset-form" onsubmit="return confirm('Are you sure you want to reset this student password?');">
                                            <input type="hidden" name="csrf_token" value="<?= glame_h(glame_csrf()) ?>">
                                            <input type="hidden" name="action" value="reset">
                                            <input type="hidden" name="student_id" value="<?= (int)$st['id'] ?>">
                                            <input type="password" name="new_password" placeholder="New password" minlength="8" required autocomplete="new-password" aria-label="New password for <?= glame_h($st['name']) ?>">
                                            <button type="submit">Reset</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="noSearchResults" hidden><td colspan="9" class="empty-state"><span class="empty-icon">🔎</span><span class="empty-title">No matching students</span><span class="empty-copy">Try another name, username, phone number, grade, or section.</span></td></tr>
                    <?php else: ?>
                        <tr><td colspan="9" class="empty-state"><span class="empty-icon">🎓</span><span class="empty-title">No students yet</span><span class="empty-copy">Create your first student account using the form above.</span></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</main>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const button = document.getElementById('menuButton');
    if (!sidebar || !overlay) return;
    const isOpen = sidebar.classList.toggle('open');
    overlay.classList.toggle('open', isOpen);
    if (button) button.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    document.body.style.overflow = isOpen ? 'hidden' : '';
}
function closeSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const button = document.getElementById('menuButton');
    if (sidebar) sidebar.classList.remove('open');
    if (overlay) overlay.classList.remove('open');
    if (button) button.setAttribute('aria-expanded', 'false');
    document.body.style.overflow = '';
}
document.querySelectorAll('.nav-link').forEach(function(link) {
    link.addEventListener('click', closeSidebar);
});
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') closeSidebar();
});
window.addEventListener('resize', function() {
    if (window.innerWidth > 900) closeSidebar();
});
const studentSearch = document.getElementById('studentSearch');
if (studentSearch) {
    studentSearch.addEventListener('input', function() {
        const query = this.value.trim().toLowerCase();
        const rows = Array.from(document.querySelectorAll('.student-row'));
        let visible = 0;
        rows.forEach(function(row) {
            const match = row.textContent.toLowerCase().includes(query);
            row.hidden = !match;
            if (match) visible++;
        });
        const empty = document.getElementById('noSearchResults');
        if (empty) empty.hidden = visible !== 0 || query === '';
    });
}
</script>
    
        <script>
let logoutDestination = 'logout.php';

function showLogoutConfirmation(event, link) {
    event.preventDefault();

    logoutDestination = link.href;
    document.getElementById('logoutConfirm').classList.add('show');

    return false;
}

function closeLogoutConfirmation() {
    document.getElementById('logoutConfirm').classList.remove('show');
}

document.getElementById('confirmLogoutBtn').addEventListener('click', function () {
    window.location.href = logoutDestination;
});

document.getElementById('logoutConfirm').addEventListener('click', function (event) {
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
</body>
</html>
