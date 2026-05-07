<?php
// Pfad: frontend/moodle_plugin/local/ai_system/api_client.php[cite: 1]

class api_client {
    private $baseUrl = 'http://host.docker.internal:1234/v1'; 

    public function send_to_ai($message) {
        $url = $this->baseUrl . '/chat/completions';
        $ch = curl_init($url);
        
    $data = [
    "model" => "gemma",
    "messages" => [
        [
            "role" => "system", 
            "content" => "Du bist ein Studienberater. Du MUSST für Informationen über Kurse, 
                          ECTS oder SDGs die verfügbaren Tools nutzen. Antworte niemals 
                          ohne vorherige Suche in der Datenbank."
        ],
        ["role" => "user", "content" => $message]
    ],
    "temperature" => 0.0 // Wichtig: 0.0 verhindert, dass die KI 'kreativ' rät 
    ];

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        
        // WICHTIG: Erhöhte Timeouts für Netzwerk-Tunnel
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30); // 30 Sek für den Verbindungsaufbau
        curl_setopt($ch, CURLOPT_TIMEOUT, 180000000);        // 180 Sek (3 Min) für die gesamte Antwort

        $response = curl_exec($ch);
        
        if (curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            return "Fehler nach Wartezeit: " . $error;
        }

        $result = json_decode($response, true);
        curl_close($ch);

        if (isset($result['choices'][0]['message']['content'])) {
            return $result['choices'][0]['message']['content'];
        } else {
            return "KI hat den Prozess gestartet (Token sichtbar), aber die Antwort war leer.";
        }
    }
}