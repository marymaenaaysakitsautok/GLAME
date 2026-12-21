<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/check_login.php';

$userId = (int)($_SESSION['user_id'] ?? 0);
$userRole = strtolower((string)($_SESSION['user_role'] ?? ''));
if ($userRole !== 'student' || $userId <= 0) {
    http_response_code(403);
    exit('Student access only.');
}
if (empty($_SESSION['teacher_lesson_csrf'])) {
    $_SESSION['teacher_lesson_csrf'] = bin2hex(random_bytes(32));
}
$lessonId = (int)($_GET['id'] ?? $_POST['lesson_id'] ?? 0);
$teacherId = 0;
$studentTeacher = $conn->prepare('SELECT teacher_id FROM users WHERE id = ? AND role = ? LIMIT 1');
if ($studentTeacher) {
    $roleParam = 'student';
    $studentTeacher->bind_param('is', $userId, $roleParam);
    $studentTeacher->execute();
    $studentTeacher->bind_result($teacherIdValue);
    if ($studentTeacher->fetch()) $teacherId = (int)$teacherIdValue;
    $studentTeacher->close();
}
if ($teacherId <= 0 || $lessonId <= 0) {
    http_response_code(404);
    exit('Lesson not found.');
}
$publishedCol = false;
try {
    $colResult = $conn->query("SHOW COLUMNS FROM lessons LIKE 'published'");
    $publishedCol = $colResult && $colResult->num_rows > 0;
} catch (Throwable $e) {}
if (!$publishedCol) {
    http_response_code(503);
    exit('Teacher lessons are not available until the database update is applied.');
}
$stmt = $conn->prepare('SELECT id, title, description, content, image, category, difficulty FROM lessons WHERE id = ? AND teacher_id = ? AND published = 1 LIMIT 1');
$lesson = null;
if ($stmt) {
    $stmt->bind_param('ii', $lessonId, $teacherId);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res) $lesson = $res->fetch_assoc();
    $stmt->close();
}
if (!$lesson) {
    http_response_code(404);
    exit('Lesson not found or not published by your teacher.');
}
$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_lesson_complete'])) {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals((string)$_SESSION['teacher_lesson_csrf'], $token)) {
        $flash = 'Invalid form token. Refresh and try again.';
    } else {
        $exists = $conn->prepare('SELECT id FROM lesson_progress WHERE user_id = ? AND lesson_id = ? LIMIT 1');
        if ($exists) {
            $exists->bind_param('ii', $userId, $lessonId);
            $exists->execute();
            $result = $exists->get_result();
            $row = $result ? $result->fetch_assoc() : null;
            $exists->close();
            if ($row) {
                $save = $conn->prepare('UPDATE lesson_progress SET completed = 1, completed_at = NOW() WHERE id = ? AND user_id = ?');
                if ($save) {
                    $progressId = (int)$row['id'];
                    $save->bind_param('ii', $progressId, $userId);
                    $save->execute();
                    $save->close();
                }
            } else {
                $save = $conn->prepare('INSERT INTO lesson_progress (user_id, lesson_id, completed, completed_at) VALUES (?, ?, 1, NOW())');
                if ($save) {
                    $save->bind_param('ii', $userId, $lessonId);
                    $save->execute();
                    $save->close();
                }
            }
            $flash = 'Lesson completion saved.';
            $_SESSION['teacher_lesson_csrf'] = bin2hex(random_bytes(32));
        }
    }
}
$completed = false;
$doneStmt = $conn->prepare('SELECT completed FROM lesson_progress WHERE user_id = ? AND lesson_id = ? ORDER BY id DESC LIMIT 1');
if ($doneStmt) {
    $doneStmt->bind_param('ii', $userId, $lessonId);
    $doneStmt->execute();
    $doneStmt->bind_result($doneValue);
    if ($doneStmt->fetch()) $completed = (int)$doneValue === 1;
    $doneStmt->close();
}
function teacherLessonEscape($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
$image = trim((string)($lesson['image'] ?? ''));
$imageAllowed = $image !== '' && (preg_match('~^https://~i', $image) || preg_match('~^[a-zA-Z0-9/_\-.]+$~', $image)) && strpos($image, '..') === false;
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= teacherLessonEscape($lesson['title']) ?> · GLAME</title>
<style>
:root{--navy:#172b4d;--purple:#6b42a5;--mint:#eaf8f2;--line:#e6e2ec;--muted:#667085}*{box-sizing:border-box}body{margin:0;background:#f6f3fa;color:var(--navy);font:16px/1.65 system-ui,-apple-system,Segoe UI,sans-serif}.wrap{max-width:920px;margin:auto;padding:20px}.top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px}.brand{font-weight:900;letter-spacing:.04em}.back{color:var(--purple);text-decoration:none;font-weight:700}.card{background:white;border:1px solid var(--line);border-radius:22px;padding:clamp(18px,4vw,34px);box-shadow:0 8px 26px rgba(23,43,77,.06)}.meta{display:flex;gap:8px;flex-wrap:wrap;margin:12px 0}.pill{border-radius:999px;background:#f0eaf8;padding:5px 11px;font-size:12px;font-weight:800}.desc{color:var(--muted);font-size:17px}.lesson-text{white-space:pre-wrap;overflow-wrap:anywhere;margin-top:24px}.lesson-image{display:block;width:100%;max-height:420px;object-fit:contain;border-radius:16px;margin:20px 0;background:#f8fafc}.notice{padding:12px;border-radius:12px;background:var(--mint);margin:16px 0}.btn{display:inline-block;background:var(--purple);color:white;border:0;border-radius:12px;padding:12px 18px;font:inherit;font-weight:800;text-decoration:none;cursor:pointer}.btn:disabled{opacity:.6}.actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:26px}@media(max-width:600px){.wrap{padding:12px}.top{align-items:flex-start}.card{padding:18px}}
</style>
</head><body><main class="wrap"><header class="top"><div class="brand">GLAME · Teacher Lesson</div><a class="back" href="lessons.php">← Back to Lessons</a></header>
<article class="card"><h1><?= teacherLessonEscape($lesson['title']) ?></h1>
<?php if (!empty($lesson['description'])): ?><p class="desc"><?= teacherLessonEscape($lesson['description']) ?></p><?php endif; ?>
<div class="meta"><?php if (!empty($lesson['category'])): ?><span class="pill"><?= teacherLessonEscape($lesson['category']) ?></span><?php endif; ?><?php if (!empty($lesson['difficulty'])): ?><span class="pill"><?= teacherLessonEscape($lesson['difficulty']) ?></span><?php endif; ?></div>
<?php if ($imageAllowed): ?><img class="lesson-image" src="<?= teacherLessonEscape($image) ?>" alt="Lesson image" loading="lazy"><?php endif; ?>
<div class="lesson-text"><?= teacherLessonEscape($lesson['content'] ?? '') ?></div>
<?php if ($flash !== ''): ?><div class="notice" role="status"><?= teacherLessonEscape($flash) ?></div><?php endif; ?>
<div class="actions"><form method="post"><input type="hidden" name="lesson_id" value="<?= $lessonId ?>"><input type="hidden" name="csrf_token" value="<?= teacherLessonEscape($_SESSION['teacher_lesson_csrf']) ?>"><button class="btn" type="submit" name="mark_lesson_complete" <?= $completed ? 'disabled' : '' ?>><?= $completed ? '✓ Completed' : 'Mark as Complete' ?></button></form></div>
</article></main></body></html>
