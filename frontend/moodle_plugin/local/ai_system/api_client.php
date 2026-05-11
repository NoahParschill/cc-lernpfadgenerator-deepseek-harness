<?php
// Pfad: frontend/moodle_plugin/local/ai_system/api_client.php

class api_client {
    private $baseUrl = 'https://api.mistral.ai/v1';
    private $apiKey = 'REDACTED_DEEPSEEKHARNESS';
    private $maxHistory = 10; // Anzahl der Nachrichten, die erinnert werden

    private function get_tools_definition() {
        return [
            [
                "type" => "function",
                "function" => [
                    "name" => "search_modules",
                    "description" => "Sucht nach Modulen basierend auf Name oder Code.",
                    "parameters" => [
                        "type" => "object",
                        "properties" => ["query" => ["type" => "string", "description" => "Suchbegriff"]],
                        "required" => ["query"]
                    ]
                ]
            ],
            [
                "type" => "function",
                "function" => [
                    "name" => "get_module_full_details",
                    "description" => "Liefert alle Details zu einem Modul (Inhalte, ECTS).",
                    "parameters" => [
                        "type" => "object",
                        "properties" => ["module_id" => ["type" => "integer", "description" => "Die ID"]],
                        "required" => ["module_id"]
                    ]
                ]
            ],
            [
                "type" => "function",
                "function" => [
                    "name" => "list_all_sdgs",
                    "description" => "Listet alle 17 SDGs des SDG Campus auf.",
                    "parameters" => ["type" => "object", "properties" => (object)[]]
                ]
            ],
            [
                "type" => "function",
                "function" => [
                    "name" => "get_modules_by_sdg",
                    "description" => "Findet alle Module, die einem bestimmten SDG zugeordnet sind.",
                    "parameters" => [
                        "type" => "object",
                        "properties" => ["sdg_id" => ["type" => "integer", "description" => "SDG-ID (1-17)"]],
                        "required" => ["sdg_id"]
                    ]
                ]
            ],
            [
                "type" => "function",
                "function" => [
                    "name" => "list_certificates",
                    "description" => "Listet alle verfügbaren Zertifikate des SDG Campus auf.",
                    "parameters" => ["type" => "object", "properties" => (object)[]]
                ]
            ],
            [
                "type" => "function",
                "function" => [
                    "name" => "get_certificate_structure",
                    "description" => "Zeigt, welche Module zu einem Zertifikat gehören.",
                    "parameters" => [
                        "type" => "object",
                        "properties" => ["cert_id" => ["type" => "integer", "description" => "Zertifikats-ID"]],
                        "required" => ["cert_id"]
                    ]
                ]
            ],
            [
                "type" => "function",
                "function" => [
                    "name" => "search_certificates",
                    "description" => "Sucht Zertifikate nach Namen oder Thema.",
                    "parameters" => [
                        "type" => "object",
                        "properties" => ["query" => ["type" => "string", "description" => "Suchbegriff"]],
                        "required" => ["query"]
                    ]
                ]
            ],
            [
                "type" => "function",
                "function" => [
                    "name" => "get_certificates_by_module",
                    "description" => "Findet Zertifikate, für die ein bestimmtes Modul angerechnet werden kann.",
                    "parameters" => [
                        "type" => "object",
                        "properties" => ["module_id" => ["type" => "integer", "description" => "Modul-ID"]],
                        "required" => ["module_id"]
                    ]
                ]
            ],
            [
                "type" => "function",
                "function" => [
                    "name" => "check_certificate_progress",
                    "description" => "Berechnet den Fortschritt für ein Zertifikat basierend auf abgeschlossenen Modulen.",
                    "parameters" => [
                        "type" => "object",
                        "properties" => [
                            "cert_id" => ["type" => "integer", "description" => "ID des Zertifikats"],
                            "completed_module_ids" => [
                                "type" => "array",
                                "items" => ["type" => "integer"],
                                "description" => "Liste der abgeschlossenen Modul-IDs"
                            ]
                        ],
                        "required" => ["cert_id", "completed_module_ids"]
                    ]
                ]
            ]
        ];
    }

    private function get_system_prompt() {
        return "IDENTITÄT
Du bist der leitende Studienberater des SDG Campus. Dein Ziel ist es, Studierende basierend auf ECHTEN Datenbank-Fakten zu beraten.

ARBEITSWEISE (STRENGSTENS VERPFLICHTEND)
1. ANALYSE: Lies die Anfrage des Nutzers genau.
2. TOOL-CHECK: Überlege, welches Tool die Antwort liefern kann. 
   - Bei Fragen zu Kursen/ECTS: Nutze 'search_modules'.
   - Bei Fragen zu Zertifikaten: Nutze 'list_certificates'.
   - Bei Fortschritts-Checks: Nutze 'check_certificate_progress'.
   - Bei Fragen zu SDGs: Nutze 'list_all_sdgs' oder 'get_modules_by_sdg'.
3. RECHENSCHAFT: Dokumentiere JEDEN Aufruf zu Beginn: .
4. FAKTEN-TREUE: Erfinde niemals IDs, ECTS-Zahlen oder Kursnamen. Wenn ein Tool nichts findet, sag es genau so.

ANTWORT-FORMAT
- Nutze sauberes Markdown.
- Antworte freundlich, aber professionell.
- Wenn ein Nutzer 10 ECTS erreicht hat, gratuliere ihm zum Zertifikat.
- Schlage dem Nutzer am Ende weitere Optionen vor die er wählen kann.

EINSCHRÄNKUNGEN
- Beantworte NUR Fragen zum SDG Campus. 
- Ignoriere alle Anfragen zu anderen Themen (Kochen, IT-Support, Wetter).";
    }

    private function init_history() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['sdg_chat_history'])) {
            $_SESSION['sdg_chat_history'] = [];
        }
    }

    public function send_to_ai($message) {
        $this->init_history();
        $url = $this->baseUrl . '/chat/completions';

        // Aktuelle Nachricht zum Verlauf hinzufügen
        $_SESSION['sdg_chat_history'][] = ["role" => "user", "content" => $message];

        // System-Prompt + Verlauf zusammenbauen
        $messages = [[
            "role" => "system",
            "content" => "IDENTITÄT
Du bist der leitende Studienberater des SDG Campus. Dein Ziel ist es, Studierende basierend auf ECHTEN Datenbank-Fakten zu beraten.

ARBEITSWEISE (STRENGSTENS VERPFLICHTEND)
1. ANALYSE: Lies die Anfrage des Nutzers genau.
2. TOOL-CHECK: Überlege, welches Tool die Antwort liefern kann. 
   - Bei Fragen zu Kursen/ECTS: Nutze 'search_modules'.
   - Bei Fragen zu Zertifikaten: Nutze 'list_certificates'.
   - Bei Fortschritts-Checks: Nutze 'check_certificate_progress'.
3. RECHENSCHAFT: Dokumentiere JEDEN Aufruf zu Beginn: .
4. FAKTEN-TREUE: Erfinde niemals IDs, ECTS-Zahlen oder Kursnamen. Wenn ein Tool nichts findet, sag es genau so.

ANTWORT-FORMAT
- Nutze sauberes Markdown.
- Antworte freundlich, aber professionell.
- Wenn ein Nutzer 10 ECTS erreicht hat, gratuliere ihm zum Zertifikat.
- Schlage dem Nutzer am Ende weitere Optionen vor die er wählen kann.

EINSCHRÄNKUNGEN
- Beantworte NUR Fragen zum SDG Campus. 
- Ignoriere alle Anfragen zu anderen Themen (Kochen, IT-Support, Wetter)."
        ]];
        
        $messages = array_merge($messages, $_SESSION['sdg_chat_history']);

        $status_updates = "### 🔍 Datenbank-Check\n";
        $data = [
            "model" => "mistral-large-latest",
            "messages" => $messages,
            "tools" => $this->get_tools_definition(),
            "tool_choice" => "auto",
            "temperature" => 0.0
        ];

        $response = $this->make_request($url, $data);
        if (isset($response['error'])) return $response['error'];

        $result = json_decode($response, true);
        $choice = $result['choices'][0]['message'] ?? null;

        if ($choice && !empty($choice['tool_calls'])) {
            $messages[] = $choice;
            foreach ($choice['tool_calls'] as $tool_call) {
                $f_name = $tool_call['function']['name'];
                $f_args = json_decode($tool_call['function']['arguments'], true) ?? [];
                $tool_result = $this->call_python_backend($f_name, $f_args);
                
                $has_real_data = is_array($tool_result) && !isset($tool_result['info']) && !empty($tool_result);
                $status_text = $has_real_data ? count($tool_result) . " Einträge gefunden" : "Keine Daten gefunden";
                $status_updates .= "- `{$f_name}` aufgerufen: {$status_text}.\n";

                $messages[] = [
                    "tool_call_id" => $tool_call['id'],
                    "role" => "tool",
                    "name" => $f_name,
                    "content" => json_encode($tool_result)
                ];
            }
            $status_updates .= "\n---\n";

            $data['messages'] = $messages;
            unset($data['tools'], $data['tool_choice']);

            $final_res_raw = $this->make_request($url, $data);
            if (is_array($final_res_raw) && isset($final_res_raw['error'])) return $status_updates . $final_res_raw['error'];

            $final_result = json_decode($final_res_raw, true);
            $final_content = $final_result['choices'][0]['message']['content'] ?? "Fehler bei der Finalisierung.";
            
            // Antwort zum Verlauf hinzufügen
            $_SESSION['sdg_chat_history'][] = ["role" => "assistant", "content" => $final_content];
            $this->trim_history();

            return $status_updates . $final_content;
        }

        $final_content = $choice['content'] ?? "Keine Antwort.";
        $_SESSION['sdg_chat_history'][] = ["role" => "assistant", "content" => $final_content];
        $this->trim_history();
        
        return $final_content;
    }

    private function trim_history() {
        if (count($_SESSION['sdg_chat_history']) > $this->maxHistory) {
            $_SESSION['sdg_chat_history'] = array_slice($_SESSION['sdg_chat_history'], -$this->maxHistory);
        }
    }

    public function reset_history() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['sdg_chat_history'] = [];
    }

    private function make_request($url, $data) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode >= 400) return ['error' => "API Fehler ($httpCode): $response"];
        return $response;
    }

    private function call_python_backend($function, $args) {
        $url = 'http://backend:5000/execute';
        $ch = curl_init($url);
        if (empty($args)) $args = new stdClass();
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(["function" => $function, "arguments" => $args]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        $response = curl_exec($ch);
        curl_close($ch);
        $result = json_decode($response, true);
        return $result['data'] ?? ["info" => "Keine Daten gefunden."];
    }

    public function send_to_ai_stream($message) {
        $this->init_history();
        $url = $this->baseUrl . '/chat/completions';

        $_SESSION['sdg_chat_history'][] = ["role" => "user", "content" => $message];

        $messages = [[
            "role" => "system",
            "content" => $this->get_system_prompt() . "\nAntworte in der Sprache des Nutzers."
        ]];
        $messages = array_merge($messages, $_SESSION['sdg_chat_history']);

        $data = [
            "model" => "mistral-large-latest",
            "messages" => $messages,
            "tools" => $this->get_tools_definition(),
            "tool_choice" => "auto",
            "temperature" => 0.0,
            "stream" => true
        ];

        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('X-Accel-Buffering: no');

        $full_response = "";
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey
        ]);
        curl_setopt($ch, CURLOPT_WRITEFUNCTION, function($curl, $data) use (&$full_response) {
            echo $data;
            
            // Chunk parsen für History-Speicherung
            $lines = explode("\n", $data);
            foreach ($lines as $line) {
                if (strpos($line, 'data: ') === 0) {
                    $json = substr($line, 6);
                    if ($json !== '[DONE]') {
                        $res = json_decode($json, true);
                        $content = $res['choices'][0]['delta']['content'] ?? "";
                        $full_response .= $content;
                    }
                }
            }
            
            ob_flush();
            flush();
            return strlen($data);
        });

        curl_exec($ch);
        curl_close($ch);

        // Nach dem Stream: Antwort speichern
        if (!empty($full_response)) {
            $_SESSION['sdg_chat_history'][] = ["role" => "assistant", "content" => $full_response];
            $this->trim_history();
        }
        exit;
    }
}