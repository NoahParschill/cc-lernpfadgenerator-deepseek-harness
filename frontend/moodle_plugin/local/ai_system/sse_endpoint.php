<?php
// Pfad: frontend/moodle_plugin/local/ai_system/sse_endpoint.php

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no');

// Session-Handling
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Auth-Token oder Session-ID validieren (hier vereinfacht)
if (!isset($_GET['session_id']) || empty($_GET['session_id'])) {
    echo "data: {\"error\": \"Session-ID fehlt\"}\n\n";
    exit;
}

$session_id = $_GET['session_id'];
$message = $_GET['message'] ?? '';

if (empty($message)) {
    echo "data: {\"error\": \"Nachricht fehlt\"}\n\n";
    exit;
}

// API-Client initialisieren
require_once(__DIR__ . '/api_client.php');
$client = new api_client();

// Stream-Antwort generieren
$client->send_to_ai_stream_direct($message);

// Funktion in api_client.php muss angepasst werden, um direkt zu streamen
?>