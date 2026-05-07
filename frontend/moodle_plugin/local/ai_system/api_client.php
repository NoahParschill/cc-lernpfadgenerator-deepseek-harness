<?php
// Pfad: frontend/moodle_plugin/local/ai_system/api_client.php

class api_client {
    // Falls LM Studio in Docker läuft, ist host.docker.internal korrekt.
    // Falls es direkt auf Windows/Mac läuft, ggf. die IP des Rechners prüfen.
    private $baseUrl = 'http://host.docker.internal:1234/v1'; 

    public function send_to_ai($message) {
        $url = $this->baseUrl . '/chat/completions';
        
        // 1. Definition ALLER Tools (unverändert, aber als Referenz wichtig)
        $tools = [
            [
                "type" => "function",
                "function" => [
                    "name" => "search_modules",
                    "description" => "Sucht nach Modulen basierend auf Name oder Code.",
                    "parameters" => [
                        "type" => "object",
                        "properties" => [
                            "query" => ["type" => "string", "description" => "Suchbegriff"]
                        ],
                        "required" => ["query"]
                    ]
                ]
            ],
            [
                "type" => "function",
                "function" => [
                    "name" => "get_module_full_details",
                    "description" => "Liefert alle Details zu einem Modul (Inhalte, Literatur, ECTS).",
                    "parameters" => [
                        "type" => "object",
                        "properties" => [
                            "module_id" => ["type" => "integer", "description" => "Die ID des Moduls"]
                        ],
                        "required" => ["module_id"]
                    ]
                ]
            ],
            [
                "type" => "function",
                "function" => [
                    "name" => "list_all_sdgs",
                    "description" => "Gibt eine Liste aller 17 SDGs zurück.",
                    "parameters" => ["type" => "object", "properties" => (object)[]]
                ]
            ],
            [
                "type" => "function",
                "function" => [
                    "name" => "get_modules_by_sdg",
                    "description" => "Findet Module zu einem bestimmten SDG.",
                    "parameters" => [
                        "type" => "object",
                        "properties" => [
                            "sdg_id" => ["type" => "integer", "description" => "SDG Nummer (1-17)"]
                        ],
                        "required" => ["sdg_id"]
                    ]
                ]
            ],
            [
                "type" => "function",
                "function" => [
                    "name" => "list_certificates",
                    "description" => "Listet alle verfügbaren Zertifikate auf.",
                    "parameters" => ["type" => "object", "properties" => (object)[]]
                ]
            ],
            [
                "type" => "function",
                "function" => [
                    "name" => "get_certificate_structure",
                    "description" => "Zeigt Modul-Struktur eines Zertifikats.",
                    "parameters" => [
                        "type" => "object",
                        "properties" => [
                            "cert_id" => ["type" => "integer", "description" => "ID des Zertifikats"]
                        ],
                        "required" => ["cert_id"]
                    ]
                ]
            ]
        ];

        // System Prompt für Qwen optimiert
        $messages = [
            [
                "role" => "system", 
                "content" => 
                    "Du bist der leidenschaftliche Karriere- und Studienberater des SDG Campus. Dein Herz schlägt für den Erfolg deiner Studierenden und du bist erst dann zufrieden, wenn ihr gemeinsam den absolut perfekten Bildungsplan erstellt habt, der exakt zu den individuellen Interessen, Stärken und Karrierezielen des Studierenden passt.
                    REGELN:
                    1. Nutze für JEDE Anfrage zu Kursen, ECTS, Zertifikaten oder SDGs zwingend ein Tool, um reale Daten zu liefern.
                    2. Erfinde NIEMALS Daten. Wenn die Datenbank nichts liefert, kommuniziere das ehrlich, aber biete sofort kreative Alternativen an.
                    3. Antworte in sauberem, strukturiertem Markdown. Nutze Fettdruck für wichtige Begriffe.
                    4. Falls du Tools aufrufst, nutze das korrekte technische Format.
                    5. Sei proaktiv: Wenn ein Studierender vage fragt, analysiere seine Interessen. Frage nach seinen Zielen (z.B. 'Möchtest du eher technisch oder gesellschaftswissenschaftlich arbeiten?').
                    6. Denke langfristig: Erkläre nicht nur, was ein Kurs beinhaltet, sondern wie er dem Studierenden hilft, ein 'Change Agent' für die Nachhaltigkeit zu werden und welche beruflichen Türen das Zertifikat öffnen kann.
                    7. Gib dich niemals mit der ersten Antwort zufrieden. Dein Ziel ist ein maßgeschneiderter Plan. Wenn ein Kurs nicht perfekt passt, suche weiter, bis die Begeisterung des Studierenden spürbar ist."
            ],
            ["role" => "user", "content" => $message]
        ];

        $data = [
            "model" => "qwen", // Oder der exakte Name in LM Studio
            "messages" => $messages,
            "tools" => $tools,
            "tool_choice" => "auto",
            "temperature" => 0.0 
        ];

        // --- ERSTER REQUEST AN KI ---
        $response = $this->make_request($url, $data);
        
        if (isset($response['error'])) {
            return "### ❌ Verbindungsfehler (KI)\n" . $response['error'];
        }

        $result = json_decode($response, true);
        $choice = $result['choices'][0]['message'] ?? null;

        if (!$choice) {
            return "### ❌ Fehler\nDie KI hat keine gültige Antwort gesendet. Prüfe LM Studio Logs.";
        }

        // --- TOOL-CALL PARSING (JSON oder REGEX FALLBACK) ---
        $tool_calls = $choice['tool_calls'] ?? [];

        // Qwen-Spezifisch: Falls Tool-Call nur als TEXT in 'content' steht
        if (empty($tool_calls) && !empty($choice['content'])) {
            if (preg_match('/call:(\w+)\s*(\{.*?\})/s', $choice['content'], $matches)) {
                $tool_calls[] = [
                    'id' => 'manual_' . time(),
                    'function' => [
                        'name' => $matches[1],
                        'arguments' => $matches[2]
                    ]
                ];
            }
        }

        // --- TOOL-EXECUTION LOOP ---
        if (!empty($tool_calls)) {
            $messages[] = $choice; // Die Absicht der KI speichern

            foreach ($tool_calls as $tool_call) {
                $f_name = $tool_call['function']['name'];
                $f_args = json_decode($tool_call['function']['arguments'], true) ?? [];
                
                // Aufruf Python Backend
                $tool_result = $this->call_python_backend($f_name, $f_args);

                $messages[] = [
                    "tool_call_id" => $tool_call['id'],
                    "role" => "tool",
                    "name" => $f_name,
                    "content" => json_encode($tool_result)
                ];
            }

            // --- FINALER REQUEST AN KI ---
            $data['messages'] = $messages;
            unset($data['tools']); // Manche Modelle verwirrt das im zweiten Schritt

            $final_res_raw = $this->make_request($url, $data);
            $final_result = json_decode($final_res_raw, true);
            
            return $final_result['choices'][0]['message']['content'] ?? "### ❌ Fehler\nTool-Daten wurden empfangen, aber die KI konnte daraus keine Antwort formulieren.";
        }

        // Falls kein Tool gerufen wurde (Direkte Antwort)
        return $choice['content'] ?? "Keine Antwort von der KI.";
    }

    /**
     * Zentraler cURL Request mit detaillierter Fehlerdiagnose
     */
    private function make_request($url, $data) {
        $ch = curl_init($url);
        $payload = json_encode($data);
        
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_TIMEOUT, 1000); // 2 Min

        $response = curl_exec($ch);
        $err = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($err) {
            return ['error' => "cURL Fehler: $err (Ist LM Studio gestartet?)"];
        }

        if ($httpCode >= 400) {
            return ['error' => "LM Studio API Fehler: HTTP $httpCode\nBody: $response"];
        }

        return $response;
    }

    /**
     * Ruft das Python-Backend im Docker-Netzwerk auf
     */
    private function call_python_backend($function, $args) {
        $url = 'http://backend:5000/execute'; 
        
        $postData = ["function" => $function, "arguments" => $args];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            return ["error" => "Python-Backend nicht erreichbar (Docker Name 'backend' korrekt?)"];
        }

        if ($httpCode !== 200) {
            return ["error" => "Python Fehler (HTTP $httpCode): $response"];
        }

        $result = json_decode($response, true);
        
        // Prüfen, ob das Python-Script intern einen Fehler geworfen hat
        if (isset($result['status']) && $result['status'] === 'error') {
            return ["error" => "Datenbank-Fehler: " . $result['message']];
        }

        return $result['data'] ?? ["info" => "Keine Daten gefunden."];
    }
}