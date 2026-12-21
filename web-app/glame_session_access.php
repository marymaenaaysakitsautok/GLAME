<?php
/**
 * Central teacher-controlled access for the eight GLAME learning sessions.
 * A session unlock applies to Games, Lessons, Activities, Measure and Investigate.
 */
if (!function_exists('glameEnsureSessionAccessTable')) {
    function glameEnsureSessionAccessTable(mysqli $db): bool {
        $sql = "CREATE TABLE IF NOT EXISTS glame_teacher_sessions (
            teacher_id INT UNSIGNED NOT NULL,
            session_number TINYINT UNSIGNED NOT NULL,
            is_unlocked TINYINT(1) NOT NULL DEFAULT 0,
            updated_by INT UNSIGNED DEFAULT NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (teacher_id, session_number),
            KEY idx_glame_session_status (teacher_id, is_unlocked)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        return (bool)@$db->query($sql);
    }

    function glameGetAssignedTeacherId(mysqli $db, int $studentId): int {
        if ($studentId <= 0) return 0;
        $stmt = @$db->prepare("SELECT teacher_id FROM users WHERE id = ? AND LOWER(COALESCE(role,'student')) = 'student' LIMIT 1");
        if (!$stmt) return 0;
        $stmt->bind_param('i', $studentId);
        $stmt->execute();
        $stmt->bind_result($teacherId);
        $found = $stmt->fetch();
        $stmt->close();
        return $found ? (int)$teacherId : 0;
    }

    function glameGetSessionAccess(mysqli $db, int $teacherId): array {
        $status = array_fill(1, 8, false);
        if ($teacherId <= 0 || !glameEnsureSessionAccessTable($db)) return $status;
        $seed = @$db->prepare("INSERT IGNORE INTO glame_teacher_sessions (teacher_id, session_number, is_unlocked) VALUES (?, ?, 0)");
        if ($seed) {
            for ($n = 1; $n <= 8; $n++) { $seed->bind_param('ii', $teacherId, $n); $seed->execute(); }
            $seed->close();
        }
        $stmt = @$db->prepare("SELECT session_number, is_unlocked FROM glame_teacher_sessions WHERE teacher_id = ?");
        if ($stmt) {
            $stmt->bind_param('i', $teacherId);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($res && ($row = $res->fetch_assoc())) {
                $n = (int)$row['session_number'];
                if ($n >= 1 && $n <= 8) $status[$n] = ((int)$row['is_unlocked'] === 1);
            }
            $stmt->close();
        }
        return $status;
    }

    function glameSessionIsUnlocked(mysqli $db, int $studentId, int $sessionNumber): bool {
        if ($sessionNumber < 1 || $sessionNumber > 8 || $studentId <= 0) return false;

        // A teacher can explicitly unlock any session, including a later one.
        $teacherId = glameGetAssignedTeacherId($db, $studentId);
        $access = glameGetSessionAccess($db, $teacherId);
        if (!empty($access[$sessionNumber])) return true;

        // Otherwise, the next session opens only after all five stages of
        // the previous session have been completed by this particular learner.
        if ($sessionNumber > 1) {
            $previousSession = $sessionNumber - 1;
            $stmt = @$db->prepare(
                "SELECT COUNT(DISTINCT step_code) AS completed_steps
                 FROM glame_step_progress
                 WHERE user_id = ? AND session_id = ?
                   AND step_code IN ('G','L','A','M','E') AND status = 'done'"
            );
            if ($stmt) {
                $stmt->bind_param('ii', $studentId, $previousSession);
                if ($stmt->execute()) {
                    $stmt->bind_result($completedSteps);
                    $stmt->fetch();
                    $stmt->close();
                    return (int)$completedSteps >= 5;
                }
                $stmt->close();
            }
        }
        return false;
    }

    function glameMarkStepProgress(mysqli $db, int $studentId, int $sessionNumber, string $stepCode, ?float $score = null): bool {
        $stepCode = strtoupper(trim($stepCode));
        if ($studentId <= 0 || $sessionNumber < 1 || $sessionNumber > 8
            || !in_array($stepCode, array('G','L','A','M','E'), true)) {
            return false;
        }
        $stmt = @$db->prepare(
            "INSERT INTO glame_step_progress
                (user_id, session_id, step_code, status, best_score, last_score, attempts, completed_at)
             VALUES (?, ?, ?, 'done', ?, ?, 1, NOW())
             ON DUPLICATE KEY UPDATE
                status = 'done',
                best_score = CASE
                    WHEN VALUES(best_score) IS NULL THEN best_score
                    WHEN best_score IS NULL THEN VALUES(best_score)
                    ELSE GREATEST(best_score, VALUES(best_score))
                END,
                last_score = VALUES(last_score),
                attempts = attempts + 1,
                completed_at = NOW()"
        );
        if (!$stmt) return false;
        $stmt->bind_param('iisdd', $studentId, $sessionNumber, $stepCode, $score, $score);
        $ok = (bool)$stmt->execute();
        $stmt->close();
        return $ok;
    }

    function glameRequireSessionAccess(mysqli $db, int $studentId, int $sessionNumber, string $component = 'learning content'): void {
        if ($sessionNumber < 1 || $sessionNumber > 8 || !glameSessionIsUnlocked($db, $studentId, $sessionNumber)) {
            http_response_code(403);
            $message = 'Session ' . max(1, min(8, $sessionNumber)) . ' is locked. Please wait for your teacher to unlock this session.';
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => $message, 'locked' => true]);
            } else {
                echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Session Locked</title><body style="margin:0;background:#f3f6fa;font-family:Arial,sans-serif;color:#17283f;display:grid;min-height:100vh;place-items:center"><main style="max-width:480px;margin:24px;padding:32px;background:#fff;border:1px solid #dce5ee;border-radius:18px;text-align:center;box-shadow:0 10px 28px #17283f12"><div style="font-size:42px">🔒</div><h1>Session Locked</h1><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p><a style="display:inline-block;margin-top:12px;padding:12px 20px;border-radius:10px;background:#1c304b;color:#fff;text-decoration:none" href="index.php">Back to Home</a></main></body></html>';
            }
            exit;
        }
    }
}
