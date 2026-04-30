<?php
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

        // Hier rufen wir den Client auf, der mit Python spricht
        $client = new api_client();
        $response = $client->send_to_python($params['session_id'], $params['message']);

        return [
            'message' => $response['message'],
            'session_id' => $response['session_id']
        ];
    }

    public static function send_message_returns() {
        return new external_single_structure([
            'message'    => new external_value(PARAM_RAW, 'Antwort der KI'),
            'session_id' => new external_value(PARAM_RAW, 'Session ID')
        ]);
    }
}