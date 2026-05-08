<?php
// Pfad: frontend/moodle_plugin/local/ai_system/chatbot_api.php
namespace local_ai_system\external;

defined('MOODLE_INTERNAL') || die();

use external_api;
use external_function_parameters;
use external_value;
use external_single_structure;

require_once(__DIR__ . '/api_client.php');

class chatbot_api extends external_api {

    public static function send_message_parameters() {
        return new external_function_parameters([
            'session_id' => new external_value(PARAM_RAW, 'Die eindeutige Session ID'),
            'message'    => new external_value(PARAM_RAW, 'Die Nachricht des Nutzers')
        ]);
    }

    public static function send_message($session_id, $message) {
        $params = self::validate_parameters(self::send_message_parameters(), [
            'session_id' => $session_id,
            'message'    => $message
        ]);

        // Aufruf des KI-Clients, der mit LM Studio spricht
        $client = new \api_client();
        $response_text = $client->send_to_ai($params['message']);

        return [
            'message'    => $response_text,
            'session_id' => $params['session_id']
        ];
    }

    public static function send_message_stream_parameters() {
        return new external_function_parameters([
            'session_id' => new external_value(PARAM_RAW, 'Die eindeutige Session ID'),
            'message'    => new external_value(PARAM_RAW, 'Die Nachricht des Nutzers')
        ]);
    }

    public static function send_message_stream($session_id, $message) {
        $params = self::validate_parameters(self::send_message_stream_parameters(), [
            'session_id' => $session_id,
            'message'    => $message
        ]);

        // Setze die richtigen Header für Server-Sent Events
        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');

        // Aufruf des KI-Clients mit Streaming
        $client = new \api_client();
        $client->send_to_ai_stream($params['message']);

        // Beende die Verbindung
        exit;
    }

    public static function send_message_stream_returns() {
        return new external_single_structure([
            // Streaming gibt keine direkte Struktur zurück, da es ein kontinuierlicher Datenstrom ist
        ]);
    }

    public static function send_message_returns() {
        return new external_single_structure([
            'message'    => new external_value(PARAM_RAW, 'Antwort der KI'),
            'session_id' => new external_value(PARAM_RAW, 'Session ID')
        ]);
    }
}