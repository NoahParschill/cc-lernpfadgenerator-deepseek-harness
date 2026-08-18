<?php
// tool_proxy.php — Proxy für Backend-Tool-Aufrufe vom Client (deepseekHarness)
// Moodle-konform: Zugriffspolitik (eingeloggt oder Gast per Setting) + sesskey-CSRF.
require_once(__DIR__ . '/moodle_bootstrap.php');
require_once(__DIR__ . '/backend_config.php');
require_once(__DIR__ . '/auth_helper.php');
ai_system_require_access(false);

$data = json_decode(file_get_contents('php://input'), true);
if (!$data || empty($data['function'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing function']);
    exit;
}

// CSRF: sesskey aus dem JSON-Body (chat.js sendet ihn mit).
$sesskey = isset($data['sesskey']) ? (string)$data['sesskey'] : '';
unset($data['sesskey']);
if ($sesskey === '' || !function_exists('confirm_sesskey') || !confirm_sesskey($sesskey)) {
    http_response_code(403);
    echo json_encode(['error' => 'Ungültige Session. Bitte Seite neu laden.']);
    exit;
}

// Stell sicher dass arguments ein Objekt ist (nicht leeres Array)
if (!isset($data['arguments']) || !is_array($data['arguments']) || empty($data['arguments'])) {
    $data['arguments'] = new stdClass();
}

$url = ai_backend_url('/execute');
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
// TLS-Verify: Standard ist strikt (Produktion). Nur für lokale Tests mit
// selbstsignierten Dev-Zertifikaten per AI_CURL_SSL_VERIFY=0 abschaltbar.
$curlVerify = getenv('AI_CURL_SSL_VERIFY');
if ($curlVerify === '0' || $curlVerify === 'false') {
    // Nur für lokale Entwicklung mit selbstsignierten Zertifikaten!
    error_log('WARNUNG: TLS-Zertifikatspruefung via AI_CURL_SSL_VERIFY deaktiviert (nur fuer Dev-Tests)');
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
}
$headers = [
    'Content-Type: application/json',
    'X-Backend-Secret: ' . (getenv('BACKEND_SECRET') ?: ''),
];
// X-Client-Id für nutzerbasiertes Rate-Limit im Backend (falls session_id dabei)
$argsArr = is_array($data['arguments']) ? $data['arguments'] : (array)$data['arguments'];
if (!empty($argsArr['session_id'])) {
    $headers[] = 'X-Client-Id: ' . substr(preg_replace('/[^a-zA-Z0-9_-]/', '', $argsArr['session_id']), 0, 100);
}
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$response = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

http_response_code($code);
header('Content-Type: application/json');
echo $response;
