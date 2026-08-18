<?php
// sse_endpoint.php — Chat-Streaming-Endpunkt (deepseekHarness, Moodle-konform)
//
// Klassisches Moodle-Muster:
//  - Moodle-Bootstrap (config.php via auth_helper)
//  - Zugriffspolitik: eingeloggt oder Gast (Setting local_ai_system/allowguest)
//  - CSRF: confirm_sesskey() (Moodle) — POST-only
//  - Rate-Limit pro IP aus Plugin-Setting (Kostenschutz)
//  - Backend bleibt getrennt: Keys/Secret nur serverseitig, X-Client-Id pro Session

require_once(__DIR__ . '/moodle_bootstrap.php');
require_once(__DIR__ . '/auth_helper.php');
require_once(__DIR__ . '/backend_config.php');

// ─── Moodle-Bootstrap + Zugriffspolitik (Gäste erlaubt per Setting) ───
ai_system_require_access(false);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// ─── CSRF-Schutz über Moodle-sesskey ───
$sesskey = optional_param('sesskey', '', PARAM_ALPHANUM);
if ($sesskey === '' || !function_exists('confirm_sesskey') || !confirm_sesskey($sesskey)) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Ungültige Session. Bitte Seite neu laden.']);
    exit;
}

// ─── PHP-seitiges Rate-Limit (Kostenschutz) pro Client-IP ───
$rlLimit = 15;
if (function_exists('get_config')) {
    $rlLimit = (int)(get_config('local_ai_system', 'ratelimit_per_minute') ?: 15);
}
if ($rlLimit > 0) {
    $rlFile = rtrim(sys_get_temp_dir(), '/\\') . '/ai_system_rl_' . md5($_SERVER['REMOTE_ADDR'] ?? 'unknown') . '.json';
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
}

// ─── Session fürs Streaming freigeben (Moodle-Session) ───
if (function_exists('session_write_close')) {
    session_write_close();
}

$session_id = optional_param('session_id', '', PARAM_RAW);
$message = trim((string)($_POST['message'] ?? ''));
if ($message === '') {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Nachricht fehlt']);
    exit;
}
if (mb_strlen($message) > 4000) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Nachricht zu lang (max. 4000 Zeichen).']);
    exit;
}

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no');
header('Content-Encoding: identity');
@apache_setenv('no-gzip', '1');
@ini_set('zlib.output_compression', '0');
@ini_set('output_buffering', '0');
while (ob_get_level() > 0) { @ob_end_clean(); }
ob_implicit_flush(true);
if (ob_get_level()) ob_flush();
flush();

// Session-Hijacking-Schutz: Fingerprint (IP+UA+Session)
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

require_once(__DIR__ . '/api_client.php');

// Chat-History: eingeloggte Nutzer aus Moodle-DB, sonst PHP-Session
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

$client = new api_client();
$model_override = $_GET['model'] ?? '';
$allowed_models = ['gpt-5.4-mini', 'gpt-5.5', 'gpt-5.5_none', 'mistral-small-4-119b-2603'];
if ($model_override !== '' && in_array($model_override, $allowed_models, true)) {
    $client->set_model($model_override);
}
// X-Client-Id fürs Backend-Rate-Limit (User-ID oder gehashte Session)
$client->set_client_id(ai_system_client_id());

// "Überrasch mich"-SDG-Seed
if (preg_match('/überrasch|surprise|random|irgendwas|show me something/i', $message)) {
    $message .= ' [SDG-SEED:' . rand(1, 17) . ']';
}

$full_response = $client->send_to_ai_stream($message, $session_id);

if (empty(trim($full_response ?? ''))) {
    $fallbackMsg = "Entschuldigung, ich konnte keine Antwort generieren. "
        . "Bitte versuche es erneut oder stelle eine spezifischere Frage.";
    echo "data: " . json_encode(["content" => $fallbackMsg]) . "\n\n";
    echo "data: [DONE]\n\n";
    if (ob_get_level()) ob_flush();
    flush();
    $full_response = $fallbackMsg;
}

// Assistant-Antwort in Moodle-DB speichern (nur eingeloggte Nutzer)
if ($session_id !== '' && !empty($full_response)) {
    if (function_exists('is_moodle_user_logged_in') && @is_moodle_user_logged_in()) {
        @save_message_db($session_id, 'assistant', $full_response);
    }
}
