<?php
// frontend/moodle_plugin/local/ai_system/sse_endpoint.php
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no');

define('MAX_MESSAGE_LENGTH', 4000);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$session_id = $_GET['session_id'] ?? '';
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

$message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

require_once(__DIR__ . '/api_client.php');
require_once(__DIR__ . '/chat_history.php');

// ─── Moodle-User: History aus DB laden + User-Nachricht speichern ───
$isLoggedIn = is_moodle_user_logged_in();

if ($isLoggedIn && $session_id !== '') {
    // User-Nachricht sofort in DB speichern (anonym, nur session_id)
    save_message_db($session_id, 'user', $message);

    // Vorhandene History aus DB laden und in PHP-Session injecten
    $dbHistory = load_chat_history($session_id);
    if ($dbHistory !== null && !empty($dbHistory)) {
        $client = new api_client();
        $client->set_history($session_id, $dbHistory);
        unset($client);
    }
}

// Session lock released BEFORE streaming
session_write_close();

$client = new api_client();
$client->send_to_ai_stream_direct($message, $session_id);
