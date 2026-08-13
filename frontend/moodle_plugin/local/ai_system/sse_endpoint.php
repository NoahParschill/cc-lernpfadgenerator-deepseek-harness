<?php
// frontend/moodle_plugin/local/ai_system/sse_endpoint.php
require_once(__DIR__ . '/backend_config.php');
require_once(__DIR__ . '/auth_helper.php');

// Session MUSS vor jedem Header-Output gestartet werden — wird weiter unten
// für den Session-Fingerprint (session_id()) benötigt.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_moodle_auth();  // Live: nur eingeloggte Moodle-User (LLM-Kosten-Schutz)

// PHP-seitiges Rate-Limit (LLM-Kosten-Schutz): max X Requests/min pro IP.
// Zusätzlich zum Backend-Limit — das Backend sieht nur die Container-IP,
// hier zählen wir die echte Client-IP.
$rlFile = rtrim(sys_get_temp_dir(), '/\\') . '/ai_system_rl_' . md5($_SERVER['REMOTE_ADDR'] ?? 'unknown') . '.json';
$rlLimit = (int)(getenv('AI_RATE_LIMIT_PER_MINUTE') ?: 15);
$rlWindow = 60;
$rlNow = time();
$rlData = ['count' => 0, 'window_start' => $rlNow];
if (is_file($rlFile)) {
    $cached = @json_decode(@file_get_contents($rlFile), true);
    if (is_array($cached)) {
        $rlData = $cached;
        if (($rlNow - $rlData['window_start']) >= $rlWindow) {
            $rlData = ['count' => 0, 'window_start' => $rlNow];
        }
    }
}
$rlData['count']++;
if ($rlData['count'] > $rlLimit) {
    http_response_code(429);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Zu viele Anfragen. Bitte kurz warten und erneut versuchen.']);
    exit;
}
@file_put_contents($rlFile, json_encode($rlData));

@add_auth_header_if_available();

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no');
header('Content-Encoding: identity');
// Apache mod_deflate für SSE deaktivieren (sonst buffert er)
@apache_setenv('no-gzip', '1');
@ini_set('zlib.output_compression', '0');
// Jegliche Ausgabepufferung ausschalten
@ini_set('output_buffering', '0');
@ini_set('zlib.output_compression', '0');
@ob_end_flush();
while (ob_get_level() > 0) { @ob_end_clean(); }
ob_implicit_flush(true);
// Ersten Flush, damit Header sofort gesendet werden
if (ob_get_level()) ob_flush();
flush();

define('MAX_MESSAGE_LENGTH', 4000);


// translate_response: NICHT MEHR GENUTZT — die KI antwortet direkt in der
// Sprache des Nutzers (Post-Translation abgeschafft). Funktion bleibt als
// Fallback-Utility erhalten (wird nirgends aufgerufen).
function translate_response($text, $target_lang) {
    $url = ai_backend_url('/execute');
    $payload = json_encode([
        'function' => 'translate_text',
        'arguments' => ['text' => $text, 'target_lang' => $target_lang]
    ]);
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'X-Backend-Secret: ' . (getenv('BACKEND_SECRET') ?: '')
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    $data = json_decode($response, true);
    if (isset($data['data']['translated'])) {
        return $data['data']['translated'];
    }
    return null;
}

// CSRF-Schutz: Nur Requests vom selben Origin erlauben
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$referer = $_SERVER['HTTP_REFERER'] ?? '';
$host = $_SERVER['HTTP_HOST'] ?? '';
if ($origin !== '' && !str_contains($origin, $host) && !str_contains($origin, 'localhost') && !str_contains($origin, 'sdg-campus.de')) {
    echo "data: " . json_encode(["error" => "CSRF-Schutz: Origin nicht erlaubt"]) . "\n\n";
    exit;
}

$session_id = $_GET['session_id'] ?? '';

// Session-Hijacking-Schutz: Verbesserter Fingerprint
// Kombiniert IP+UA (schwach allein) mit einem Server-seitigen Random Token
$lockDir = sys_get_temp_dir() . '/sdg_sessions';
@mkdir($lockDir, 0600, true);
$lockFile = $lockDir . '/' . md5($session_id) . '.lock';
$fingerprint = hash('sha256', $_SERVER['REMOTE_ADDR'] . ($_SERVER['HTTP_USER_AGENT'] ?? '') . session_id());
if (file_exists($lockFile)) {
    $stored = @file_get_contents($lockFile);
    if ($stored !== $fingerprint) {
        echo "data: " . json_encode(["error" => "Session gehoert einem anderen Nutzer"]) . "\n\n";
        exit;
    }
} else {
    @file_put_contents($lockFile, $fingerprint);
}

$message = $_POST['message'] ?? $_GET['message'] ?? '';
$message = trim($message);

if (empty($message)) {
    echo "data: " . json_encode(["error" => "Nachricht fehlt"]) . "\n\n";
    exit;
}

if (mb_strlen($message) > MAX_MESSAGE_LENGTH) {
    echo "data: " . json_encode(["error" => "Nachricht zu lang (max. " . MAX_MESSAGE_LENGTH . " Zeichen)"]) . "\n\n";
    exit;
}

// KEIN htmlspecialchars hier! Die Nachricht geht an die KI (muss unverändert
// sein) und wird später im Frontend per DOMPurify beim Rendern escaped.
$message = trim($message);

require_once(__DIR__ . '/api_client.php');

// Chat-History aus URL-Parameter laden (vom Frontend gesendet)
$historyParam = $_GET['history'] ?? '';
if ($historyParam !== '' && $session_id !== '') {
    $decoded = json_decode(urldecode($historyParam), true);
    if (is_array($decoded) && count($decoded) > 0) {
        // SECURITY: Filter role:system aus history — nur user/assistant erlaubt
        $safeHistory = [];
        foreach ($decoded as $msg) {
            if (isset($msg['role']) && in_array($msg['role'], ['user', 'assistant'], true)) {
                $safeHistory[] = $msg;
            }
        }
        if (count($safeHistory) > 0) {
            $client = new api_client();
            $client->set_history($session_id, $safeHistory);
            unset($client);
        }
    }
}

// Moodle-DB-Speicherung (optional, fehlertolerant)
if ($session_id !== '') {
    @include_once(__DIR__ . '/chat_history.php');
    if (function_exists('is_moodle_user_logged_in') && @is_moodle_user_logged_in()) {
        @save_message_db($session_id, 'user', $message);
        $dbHistory = @load_chat_history($session_id);
        if ($dbHistory !== null && !empty($dbHistory)) {
            $client = new api_client();
            $client->set_history($session_id, $dbHistory);
            unset($client);
        }
    }
}

// Session lock released BEFORE streaming
set_time_limit(120);  // Max 2 min für Streaming
session_write_close();

$client = new api_client();
$model_override = $_GET['model'] ?? '';
$allowed_models = ['gpt-5.4-mini', 'gpt-5.5', 'gpt-5.5_none', 'mistral-small-4-119b-2603'];
if ($model_override !== '' && in_array($model_override, $allowed_models, true)) {
    $client->set_model($model_override);
}
// "Überrasch mich" / "surprise me" — zufaelligen SDG-Seed einfuegen
if (preg_match('/überrasch|surprise|random|irgendwas|show me something/i', $message)) {
    $message .= ' [SDG-SEED:' . rand(1, 17) . ']';
}

// Sprach-Erkennung ist NICHT mehr nötig für Post-Translation:
// Die KI antwortet direkt in der Sprache des Nutzers (siehe System-Prompt).
$full_response = $client->send_to_ai_stream($message, $session_id);

// Fallback: wenn keine Antwort generiert wurde (leer oder nur Whitespace)
if (empty(trim($full_response ?? ''))) {
    $fallbackMsg = "Entschuldigung, ich konnte keine Antwort generieren. "
        . "Bitte versuche es erneut oder stelle eine spezifischere Frage.";
    echo "data: " . json_encode(["content" => $fallbackMsg]) . "\n\n";
    echo "data: [DONE]\n\n";
    if (ob_get_level()) ob_flush();
    flush();
    $full_response = $fallbackMsg;
}

// Assistant-Antwort in DB speichern (wenn eingeloggt)
if ($session_id !== '' && !empty($full_response)) {
    if (function_exists('is_moodle_user_logged_in') && @is_moodle_user_logged_in()) {
        @save_message_db($session_id, 'assistant', $full_response);
    }
}
