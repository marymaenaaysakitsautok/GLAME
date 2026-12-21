<?php
/* GLAME online English-to-Tagalog translation proxy (MyMemory). */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Please sign in again to use Tagalog translation.']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}
$payload = json_decode(file_get_contents('php://input'), true);
$text = trim((string)($payload['text'] ?? ''));
if ($text === '' || (function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text)) > 1800) {
    http_response_code(400);
    echo json_encode(['error' => 'Translation text is empty or too long.']);
    exit;
}
$url = 'https://api.mymemory.translated.net/get?q=' . rawurlencode($text) . '&langpair=en|tl';
$body = false;
if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 18,
        CURLOPT_USERAGENT => 'GLAME-Learning-App/1.0',
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2
    ]);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($status < 200 || $status >= 300) $body = false;
} else {
    $context = stream_context_create(['http' => ['timeout' => 18, 'header' => "User-Agent: GLAME-Learning-App/1.0\r\n"]]);
    $body = @file_get_contents($url, false, $context);
}
$data = is_string($body) ? json_decode($body, true) : null;
$translated = trim((string)($data['responseData']['translatedText'] ?? ''));
// Keep the Grade 7 Science words consistent with the TPIC lesson content.
$glossary = [
    '/\bphysical quantity\b/i' => 'pisikal na dami na maaaring sukatin',
    '/\bstandard units?\b/i' => 'pamantayang yunit',
    '/\bmeasuring instrument(s)?\b/i' => 'kasangkapan sa pagsukat',
    '/\bmeasurement(s)?\b/i' => 'pagsukat',
    '/\bmass\b/i' => 'masa',
    '/\bvolume\b/i' => 'bolyum',
    '/\btemperature\b/i' => 'temperatura',
    '/\baccuracy\b/i' => 'katumpakan',
    '/\bprecision\b/i' => 'pagkakapare-pareho ng sukat',
    '/\bindependent variable\b/i' => 'salik na binabago',
    '/\bdependent variable\b/i' => 'salik na sinusukat',
    '/\bcontrolled variable\b/i' => 'salik na pinananatiling pareho',
    '/\bdata table\b/i' => 'talahanayan ng datos',
    '/\bline graph\b/i' => 'line graph',
    '/\bbar graph\b/i' => 'bar graph',
    '/\bgraduated cylinder\b/i' => 'sisidlang panukat na may marka',
    '/\bstopwatch\b/i' => 'orasan na pangsukat ng oras',
    '/\bthermometer\b/i' => 'termometro',
    '/\bruler\b/i' => 'ruler',
    '/\bmeterstick\b/i' => 'meterstick'
];
foreach ($glossary as $pattern => $replacement) {
    $translated = preg_replace($pattern, $replacement, $translated);
}
if (!$translated || (isset($data['responseStatus']) && (int)$data['responseStatus'] !== 200)) {
    http_response_code(502);
    echo json_encode(['error' => 'The Tagalog translation service is busy or unavailable. Please try again later.']);
    exit;
}
echo json_encode(['translatedText' => html_entity_decode($translated, ENT_QUOTES | ENT_HTML5, 'UTF-8')], JSON_UNESCAPED_UNICODE);
