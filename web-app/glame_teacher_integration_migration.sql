-- GLAME teacher/student integration migration
-- Run this once in the existing MeasureMate database. Does not drop or reset records.

CREATE TABLE IF NOT EXISTS teacher_classroom_codes (
    teacher_id INT UNSIGNED NOT NULL PRIMARY KEY,
    code VARCHAR(24) NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS glame_teacher_game_weeks (
    teacher_id INT UNSIGNED NOT NULL,
    week_number TINYINT UNSIGNED NOT NULL,
    is_open TINYINT(1) NOT NULL DEFAULT 0,
    updated_by INT UNSIGNED DEFAULT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (teacher_id, week_number),
    KEY idx_teacher_game_week (teacher_id, week_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS glame_teacher_investigations (
    teacher_id INT UNSIGNED NOT NULL,
    investigation_key VARCHAR(40) NOT NULL,
    is_enabled TINYINT(1) NOT NULL DEFAULT 1,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (teacher_id, investigation_key),
    KEY idx_teacher_investigation (teacher_id, investigation_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS glame_investigation_submissions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT UNSIGNED NOT NULL DEFAULT 0,
    user_id INT UNSIGNED NOT NULL,
    investigation_key VARCHAR(40) NOT NULL,
    activity_name VARCHAR(180) NOT NULL,
    answers_json LONGTEXT DEFAULT NULL,
    score INT NOT NULL DEFAULT 0,
    total_questions INT NOT NULL DEFAULT 0,
    percentage DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_teacher_submissions (teacher_id, submitted_at),
    KEY idx_user_submissions (user_id, submitted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add lesson publishing state only if it is not already present.
DELIMITER $$
DROP PROCEDURE IF EXISTS glame_add_lesson_published_column_if_missing$$
CREATE PROCEDURE glame_add_lesson_published_column_if_missing()
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'lessons'
          AND COLUMN_NAME = 'published'
    ) THEN
        ALTER TABLE lessons ADD COLUMN published TINYINT(1) NOT NULL DEFAULT 0;
    END IF;
END$$
DELIMITER ;
CALL glame_add_lesson_published_column_if_missing();
DROP PROCEDURE glame_add_lesson_published_column_if_missing;

-- Shared lessons remain visible by default; teacher-owned lessons are unpublished until reviewed.
UPDATE lessons SET published = 1 WHERE teacher_id IS NULL;
UPDATE lessons SET published = 0 WHERE teacher_id IS NOT NULL AND published IS NULL;

-- Seed controls for each teacher. Existing rows and teacher settings are preserved.
INSERT IGNORE INTO glame_teacher_game_weeks (teacher_id, week_number, is_open)
SELECT id, 1, 1 FROM users WHERE role = 'teacher';
INSERT IGNORE INTO glame_teacher_game_weeks (teacher_id, week_number, is_open)
SELECT id, 2, 0 FROM users WHERE role = 'teacher';
INSERT IGNORE INTO glame_teacher_game_weeks (teacher_id, week_number, is_open)
SELECT id, 3, 0 FROM users WHERE role = 'teacher';
INSERT IGNORE INTO glame_teacher_game_weeks (teacher_id, week_number, is_open)
SELECT id, 4, 0 FROM users WHERE role = 'teacher';
INSERT IGNORE INTO glame_teacher_game_weeks (teacher_id, week_number, is_open)
SELECT id, 5, 0 FROM users WHERE role = 'teacher';
INSERT IGNORE INTO glame_teacher_game_weeks (teacher_id, week_number, is_open)
SELECT id, 6, 0 FROM users WHERE role = 'teacher';
INSERT IGNORE INTO glame_teacher_game_weeks (teacher_id, week_number, is_open)
SELECT id, 7, 0 FROM users WHERE role = 'teacher';
INSERT IGNORE INTO glame_teacher_game_weeks (teacher_id, week_number, is_open)
SELECT id, 8, 0 FROM users WHERE role = 'teacher';
INSERT IGNORE INTO glame_teacher_investigations (teacher_id, investigation_key, is_enabled)
SELECT id, 'classroom', 1 FROM users WHERE role = 'teacher';
INSERT IGNORE INTO glame_teacher_investigations (teacher_id, investigation_key, is_enabled)
SELECT id, 'plant', 1 FROM users WHERE role = 'teacher';

-- Central teacher-controlled GLAME session access.
-- Each session controls Games, Lessons, Activities, Measure, and Investigate together.
-- New and existing sessions are LOCKED by default; teachers unlock them from teacher.php.
CREATE TABLE IF NOT EXISTS glame_teacher_sessions (
    teacher_id INT UNSIGNED NOT NULL,
    session_number TINYINT UNSIGNED NOT NULL,
    is_unlocked TINYINT(1) NOT NULL DEFAULT 0,
    updated_by INT UNSIGNED DEFAULT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (teacher_id, session_number),
    KEY idx_glame_session_status (teacher_id, is_unlocked)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO glame_teacher_sessions (teacher_id, session_number, is_unlocked)
SELECT u.id, n.session_number, 0
FROM users u
CROSS JOIN (
    SELECT 1 AS session_number UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
    UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8
) n
WHERE LOWER(COALESCE(u.role,'')) = 'teacher';
