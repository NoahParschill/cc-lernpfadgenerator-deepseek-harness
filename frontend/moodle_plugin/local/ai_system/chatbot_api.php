<?php
// Pfad: frontend/moodle_plugin/local/ai_system/chatbot_api.php
namespace local_ai_system\external;

defined('MOODLE_INTERNAL') || die();

use external_api;
use external_function_parameters;
use external_value;
use external_single_structure;
use external_multiple_structure;

require_once(__DIR__ . '/api_client.php');
require_once(__DIR__ . '/chat_history.php');

class chatbot_api extends external_api {

    // ─── Bestehend: Message senden ───────────────────────────────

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
        $client = new \api_client();
        $response_text = $client->send_to_ai($params['message'], $params['session_id']);
        return [
            'message'    => $response_text,
            'session_id' => $params['session_id']
        ];
    }

    public static function send_message_returns() {
        return new external_single_structure([
            'message'    => new external_value(PARAM_RAW, 'Antwort der KI'),
            'session_id' => new external_value(PARAM_RAW, 'Session ID')
        ]);
    }

    // ─── Chat-Liste laden (alle Sessions + Titel) ─────────────────

    public static function load_chat_list_parameters() {
        return new external_function_parameters([]);
    }

    public static function load_chat_list() {
        global $DB;
        $sql = "SELECT session_id, MIN(timecreated) as created,
                       (SELECT content FROM {local_ai_mcp_messages} t2
                        WHERE t2.session_id = t1.session_id AND t2.role = 'user'
                        ORDER BY timecreated ASC LIMIT 1) as title
                FROM {local_ai_mcp_messages} t1
                GROUP BY session_id
                ORDER BY created DESC";
        $rows = $DB->get_records_sql($sql);
        $chats = [];
        foreach ($rows as $row) {
            $chats[] = [
                'id'    => $row->session_id,
                'title' => $row->title ? mb_substr($row->title, 0, 30) : 'Neuer Chat',
                'created' => (int)$row->created,
            ];
        }
        return ['chats' => $chats];
    }

    public static function load_chat_list_returns() {
        return new external_single_structure([
            'chats' => new external_multiple_structure(
                new external_single_structure([
                    'id'      => new external_value(PARAM_RAW, 'Session ID'),
                    'title'   => new external_value(PARAM_RAW, 'Chat-Titel'),
                    'created' => new external_value(PARAM_INT, 'Erstellzeitpunkt'),
                ])
            ),
        ]);
    }

    // ─── Chat-Verlauf laden ───────────────────────────────────────

    public static function load_chat_history_parameters() {
        return new external_function_parameters([
            'session_id' => new external_value(PARAM_RAW, 'Session ID'),
        ]);
    }

    public static function load_chat_history($session_id) {
        $params = self::validate_parameters(self::load_chat_history_parameters(), [
            'session_id' => $session_id,
        ]);
        $messages = load_chat_history($params['session_id']);
        if ($messages === null) $messages = [];
        return ['messages' => $messages];
    }

    public static function load_chat_history_returns() {
        return new external_single_structure([
            'messages' => new external_multiple_structure(
                new external_single_structure([
                    'role'    => new external_value(PARAM_RAW, 'user oder assistant'),
                    'content' => new external_value(PARAM_RAW, 'Nachrichtentext'),
                ])
            ),
        ]);
    }

    // ─── Chat speichern (eine Nachricht) ──────────────────────────

    public static function save_message_parameters() {
        return new external_function_parameters([
            'session_id' => new external_value(PARAM_RAW, 'Session ID'),
            'role'       => new external_value(PARAM_RAW, 'user oder assistant'),
            'content'    => new external_value(PARAM_RAW, 'Nachricht'),
        ]);
    }

    public static function save_message($session_id, $role, $content) {
        $params = self::validate_parameters(self::save_message_parameters(), [
            'session_id' => $session_id,
            'role'       => $role,
            'content'    => $content,
        ]);
        save_message_db($params['session_id'], $params['role'], $params['content']);
        return ['status' => 'ok'];
    }

    public static function save_message_returns() {
        return new external_single_structure([
            'status' => new external_value(PARAM_RAW, 'Status'),
        ]);
    }

    // ─── Chat löschen ─────────────────────────────────────────────

    public static function delete_chat_parameters() {
        return new external_function_parameters([
            'session_id' => new external_value(PARAM_RAW, 'Session ID'),
        ]);
    }

    public static function delete_chat($session_id) {
        $params = self::validate_parameters(self::delete_chat_parameters(), [
            'session_id' => $session_id,
        ]);
        delete_chat_history_db($params['session_id']);
        return ['status' => 'ok'];
    }

    public static function delete_chat_returns() {
        return new external_single_structure([
            'status' => new external_value(PARAM_RAW, 'Status'),
        ]);
    }

    // ─── Streaming (bestehend, unveraendert) ──────────────────────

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
        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        $client = new \api_client();
        $client->send_to_ai_stream($params['message'], $params['session_id']);
        exit;
    }

    public static function send_message_stream_returns() {
        return new external_single_structure([]);
    }
}
