<?php
// Pfad: frontend/moodle_plugin/local/ai_system/api_client.php

class api_client {
    private $baseUrl = 'https://api.mistral.ai/v1';
    private $apiKey = 'REDACTED_DEEPSEEKHARNESS';

    /**
     * Definition der Tools inkl. der neuen Reverse-Lookup-Funktionen für Zertifikate.
     */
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

    public function send_to_ai($message) {
        $url = $this->baseUrl . '/chat/completions';

        $messages = [
            [
                "role" => "system",
                "content" => "Du bist der exklusive Studienberater des SDG Campus.
                PROZESS-REGELN:
                1. Dokumentiere JEDEN Tool-Aufruf am Anfang deiner Antwort (z.B. 'Tool list_certificates aufgerufen: [Ergebnis]').
                2. Beantworte NUR Fragen zum SDG Campus. Blocke alles andere höflich ab.
                3. Nutze für JEDE Info Tools. Wenn Tools keine Daten liefern, erfinde NIEMALS Fakten.
                4. Nutze 'get_certificates_by_module', um Studierenden zu zeigen, welche Zertifikate sie mit ihren Kursen erreichen können."
            ],
            ["role" => "user", "content" => $message]
        ];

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
                
                // Bessere Zählung für die Statusausgabe
                $has_real_data = is_array($tool_result) && !isset($tool_result['info']) && !empty($tool_result);
                $count = $has_real_data ? count($tool_result) : 0;
                $status_text = $has_real_data ? "{$count} Einträge gefunden" : "Keine Daten gefunden";
                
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
            
            // KORREKTUR: Sowohl 'tools' als auch 'tool_choice' müssen entfernt werden!
            unset($data['tools']); 
            unset($data['tool_choice']); 

            $final_res_raw = $this->make_request($url, $data);
            
            // NEU: API Fehler sauber abfangen und anzeigen
            if (is_array($final_res_raw) && isset($final_res_raw['error'])) {
                return $status_updates . "**Mistral API Fehler:** " . $final_res_raw['error'];
            }

            $final_result = json_decode($final_res_raw, true);

            $final_content = $final_result['choices'][0]['message']['content'] ?? "Fehler bei der Finalisierung.";
            return $status_updates . $final_content;
        }

        return $choice['content'] ?? "Keine Antwort.";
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
        $err = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($err) return ['error' => "cURL Fehler: $err"];
        if ($httpCode >= 400) return ['error' => "API Fehler ($httpCode): $response"];
        
        return $response;
    }

    private function call_python_backend($function, $args) {
        $url = 'http://backend:5000/execute';
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        // Verhindert den 422 Fehler bei FastAPI, indem leere Argumente als {} statt [] gesendet werden
        if (empty($args)) {
            $args = new stdClass();
        }

        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(["function" => $function, "arguments" => $args]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        $response = curl_exec($ch);
        curl_close($ch);
        $result = json_decode($response, true);
        return $result['data'] ?? ["info" => "Keine Daten gefunden."];
    }
}