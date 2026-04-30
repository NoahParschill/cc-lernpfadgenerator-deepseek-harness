<?php
namespace local_ai_system\external;

defined('MOODLE_INTERNAL') || die();

class api_client {
    // Die URL Ihres lokalen Python-Backends (Docker-Netzwerk oder localhost)
    private $python_url = 'http://host.docker.internal:8001/chat'; 

    public function send_to_python($session_id, $message) {
        global $USER;
        $userid = isset($USER->id) ? $USER->id : 0;

        $payload = json_encode([
            'session_id' => $session_id,
            'user_id'    => $userid,
            'message'    => $message
        ]);

        $ch = curl_init($this->python_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($payload)
        ]);

        $result = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpcode !== 200 || !$result) {
            return [
                'message' => "Entschuldigung, das KI-Backend ist derzeit nicht erreichbar. Bitte überprüfe, ob der Python-Server läuft.",
                'session_id' => $session_id
            ];
        }

        $decoded = json_decode($result, true);
        return [
            'message' => $decoded['message'] ?? 'Fehler beim Lesen der KI-Antwort.',
            'session_id' => $decoded['session_id'] ?? $session_id
        ];
    }
}