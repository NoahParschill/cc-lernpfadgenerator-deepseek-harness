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

// Session lock to prevent concurrent writes to chat history
session_write_close();

$client = new api_client();
$client->send_to_ai_stream_direct($message);
?>