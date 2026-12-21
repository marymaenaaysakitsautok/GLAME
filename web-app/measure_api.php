<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/check_login.php';
require_once __DIR__ . '/glame_session_access.php';

header('Content-Type: application/json; charset=utf-8');
$userId = (int)($_SESSION['user_id'] ?? 0);
$userRole = strtolower((string)($_SESSION['user_role'] ?? ''));
if ($userId <= 0 || $userRole !== 'student') {
    http_response_code(403);
    echo json_encode(array('success' => false, 'message' => 'Student access is required.'));
    exit;
}

function glame_measure_json($success, $message, $extra = array()) {
    echo json_encode(array_merge(array('success' => $success, 'message' => $message), $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && (string)($_GET['action'] ?? '') === 'load') {
    $stmt = @$conn->prepare(
        "SELECT id, session_id, tool_name, object_name, reading_value, unit, trial_number, is_simulated, measured_at
         FROM glame_measurement_logs WHERE user_id = ? ORDER BY measured_at ASC, id ASC"
    );
    if (!$stmt) glame_measure_json(false, 'Measurement storage is not available. Please apply the GLAME database update.');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $logs = array();
    while ($result && ($row = $result->fetch_assoc())) $logs[] = $row;
    $stmt->close();
    $completedSessions = array();
    $progressStmt = @$conn->prepare(
        "SELECT session_id FROM glame_step_progress
         WHERE user_id = ? AND step_code = 'M' AND status = 'done'"
    );
    if ($progressStmt) {
        $progressStmt->bind_param('i', $userId);
        if ($progressStmt->execute()) {
            $progressResult = $progressStmt->get_result();
            while ($progressResult && ($progressRow = $progressResult->fetch_assoc())) {
                $completedSessions[] = (int)$progressRow['session_id'];
            }
        }
        $progressStmt->close();
    }
    glame_measure_json(true, 'Saved measurements loaded.', array(
        'logs' => $logs,
        'completed_sessions' => $completedSessions
    ));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    glame_measure_json(false, 'Unsupported request method.');
}
$token = (string)($_POST['csrf_token'] ?? '');
if (empty($_SESSION['measure_csrf']) || $token === '' || !hash_equals((string)$_SESSION['measure_csrf'], $token)) {
    http_response_code(403);
    glame_measure_json(false, 'Your session expired. Refresh the Measure page and try again.');
}

$action = (string)($_POST['action'] ?? '');
if ($action === 'save_data_table') {
    $session = 7;
    if (!glameSessionIsUnlocked($conn, $userId, $session)) {
        http_response_code(403);
        glame_measure_json(false, 'Session 7 is locked by your teacher.');
    }
    $rawTable = (string)($_POST['data_table'] ?? '');
    if (strlen($rawTable) > 30000) {
        http_response_code(413);
        glame_measure_json(false, 'The data table is too large.');
    }
    $table = json_decode($rawTable, true);
    if (!is_array($table)) {
        http_response_code(400);
        glame_measure_json(false, 'The data table could not be read.');
    }
    $title = substr(trim((string)($table['title'] ?? '')), 0, 180);
    $column1 = substr(trim((string)($table['column1'] ?? '')), 0, 120);
    $column2 = substr(trim((string)($table['column2'] ?? '')), 0, 120);
    $unit = substr(trim((string)($table['unit'] ?? '')), 0, 20);
    $rows = $table['rows'] ?? array();
    if ($title === '' || $column1 === '' || $column2 === '' || $unit === ''
        || strpos($column2, $unit) === false
        || !is_array($rows) || count($rows) < 1 || count($rows) > 80) {
        http_response_code(422);
        glame_measure_json(false, 'Enter a table title, both headings, one unit, and at least one reading.');
    }
    $cleanRows = array();
    $sourceSessions = array();
    $sum = 0.0;
    foreach ($rows as $row) {
        if (!is_array($row) || !isset($row['reading']) || !is_numeric($row['reading'])) continue;
        $rowUnit = trim((string)($row['unit'] ?? ''));
        $sourceSession = (int)($row['session'] ?? 0);
        if ($rowUnit !== $unit || $sourceSession < 2 || $sourceSession > 6) continue;
        $reading = (float)$row['reading'];
        $cleanRows[] = array(
            'label' => substr(trim((string)($row['label'] ?? 'Measurement')), 0, 180),
            'reading' => $reading,
            'unit' => $unit,
            'session' => $sourceSession,
            'tool' => substr(trim((string)($row['tool'] ?? '')), 0, 120),
            'simulated' => !empty($row['simulated'])
        );
        $sourceSessions[$sourceSession] = $sourceSession;
        $sum += $reading;
    }
    if (!$cleanRows || count($cleanRows) !== count($rows)) {
        http_response_code(422);
        glame_measure_json(false, 'Every selected row must contain a numeric reading in one matching unit from Sessions 2–6.');
    }
    $average = $sum / count($cleanRows);
    $rowsJson = json_encode($cleanRows, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    $sourceSessionsJson = json_encode(array_values($sourceSessions));
    if ($rowsJson === false || $sourceSessionsJson === false) {
        glame_measure_json(false, 'The data table could not be prepared for saving.');
    }
    $saveTable = @$conn->prepare(
        "INSERT INTO glame_student_data_tables
            (user_id, session_id, table_title, column1_heading, column2_heading,
             unit, rows_json, average_value, source_sessions_json, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
    );
    if (!$saveTable) {
        glame_measure_json(false, 'Student data-table storage is unavailable. Please apply the final database migration.');
    }
    $saveTable->bind_param('iisssssds', $userId, $session, $title, $column1, $column2, $unit, $rowsJson, $average, $sourceSessionsJson);
    $saved = $saveTable->execute();
    $tableId = $saved ? (int)$saveTable->insert_id : 0;
    $saveTable->close();
    if (!$saved) glame_measure_json(false, 'Your data table could not be saved. Please try again.');
    glame_measure_json(true, 'Your data table was saved to your GLAME account.', array(
        'table_id' => $tableId,
        'average' => round($average, 2),
        'row_count' => count($cleanRows)
    ));
}

if ($action === 'complete_measure') {
    $session = (int)($_POST['session'] ?? 0);
    if (!glameSessionIsUnlocked($conn, $userId, $session)) {
        http_response_code(403);
        glame_measure_json(false, 'This session is locked by your teacher.');
    }
    $saved = glameMarkStepProgress($conn, $userId, $session, 'M', 100.0);
    if (!$saved) glame_measure_json(false, 'The measurement was completed, but progress could not be synchronized.');
    glame_measure_json(true, 'Measure progress saved.');
}

if ($action === 'save_readings') {
    $raw = (string)($_POST['readings'] ?? '');
    if (strlen($raw) > 20000) {
        http_response_code(413);
        glame_measure_json(false, 'The measurement submission is too large.');
    }
    $readings = json_decode($raw, true);
    if (!is_array($readings) || count($readings) < 1 || count($readings) > 40) {
        http_response_code(400);
        glame_measure_json(false, 'No valid measurement readings were supplied.');
    }

    $allowedUnits = array('m','cm','mm','km','kg','g','mg','s','min','°C','°F','K','L','mL','cm³','handspans');
    $insert = @$conn->prepare(
        "INSERT INTO glame_measurement_logs
         (user_id, session_id, tool_name, object_name, reading_value, unit, trial_number, is_simulated, measured_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())"
    );
    if (!$insert) glame_measure_json(false, 'Measurement storage is unavailable. Please apply the supplied database update.');

    $savedCount = 0;
    foreach ($readings as $item) {
        if (!is_array($item)) continue;
        $session = (int)($item['session'] ?? 0);
        $reading = $item['reading'] ?? null;
        $tool = trim((string)($item['tool'] ?? 'Measurement'));
        $object = trim((string)($item['object'] ?? $tool));
        $unit = trim((string)($item['unit'] ?? ''));
        $trial = max(1, min(65535, (int)($item['trial'] ?? 1)));
        $simulated = !empty($item['simulated']) ? 1 : 0;

        if ($session < 1 || $session > 8 || !glameSessionIsUnlocked($conn, $userId, $session)
            || !is_numeric($reading) || !is_finite((float)$reading)
            || $tool === '' || !in_array($unit, $allowedUnits, true)) {
            continue;
        }
        $readingValue = (float)$reading;
        $tool = substr($tool, 0, 120);
        $object = substr($object, 0, 180);
        $insert->bind_param('iissdsii', $userId, $session, $tool, $object, $readingValue, $unit, $trial, $simulated);
        if ($insert->execute()) $savedCount++;
    }
    $insert->close();
    if ($savedCount < 1) glame_measure_json(false, 'No valid readings could be saved. Check the session, values, and units.');
    glame_measure_json(true, 'Measurement readings saved to your GLAME account.', array('saved' => $savedCount));
}

http_response_code(400);
glame_measure_json(false, 'Unknown Measure action.');
