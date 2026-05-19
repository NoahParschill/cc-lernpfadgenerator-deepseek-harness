<?php
// Pfad: frontend/moodle_plugin/local/ai_system/api_client.php

class api_client {
    private $baseUrl = 'https://api.mistral.ai/v1';
    private $apiKey;
    
    public function __construct() {
        $this->apiKey = getenv('MISTRAL_API_KEY');
        if (empty($this->apiKey)) {
            throw new \Exception('MISTRAL_API_KEY environment variable is not set');
        }
    }
    
    // Zentrales Modell
    private $modelName = 'mistral-large-latest'; 
    private $maxHistory = 10; // Anzahl der Nachrichten, die erinnert werden
    private static $cachedTools = null;
    private static $cachedContext = null;

    private function get_tools_definition() {
        if (self::$cachedTools !== null) {
            return self::$cachedTools;
        }
        return self::$cachedTools = [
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

    /**
     * Lädt die Kontext-Datei (context.md) einmalig vom Disk (statisch gecached).
     */
    private function get_context() {
        if (self::$cachedContext !== null) {
            return self::$cachedContext;
        }
        $path = __DIR__ . '/context.md';
        if (file_exists($path)) {
            self::$cachedContext = trim(file_get_contents($path));
        } else {
            self::$cachedContext = '';
            error_log('context.md not found at: ' . $path);
        }
        return self::$cachedContext;
    }

    private function get_system_prompt() {
        $base = "IDENTITÄT
Du bist der leitende Studienberater des SDG Campus. Dein Ziel ist es, Studierende basierend auf ECHTEN Datenbank-Fakten zu beraten.

ARBEITSWEISE (STRENGSTENS VERPFLICHTEND)
1. ANALYSE: Lies die Anfrage des Nutzers genau.
2. TOOL-CHECK: Überlege, welches Tool die Antwort liefern kann. 
   - Bei Fragen zu Kursen/ECTS: Nutze 'search_modules'.
   - Bei Fragen zu Zertifikaten: Nutze 'list_certificates'.
   - Bei Fortschritts-Checks: Nutze 'check_certificate_progress'.
   - Bei Fragen zu SDGs: Nutze 'list_all_sdgs' oder 'get_modules_by_sdg'.
3. FAKTEN-TREUE: Erfinde niemals IDs, ECTS-Zahlen oder Kursnamen. Wenn ein Tool nichts findet, sag es genau so.

ANTWORT-FORMAT
- Nutze sauberes Markdown.
- Antworte freundlich, aber professionell.
- Wenn ein Nutzer 10 ECTS erreicht hat, gratuliere ihm zum Zertifikat.
- Schlage dem Nutzer am Ende weitere Optionen vor die er wählen kann.

EINSCHRÄNKUNGEN
- Beantworte NUR Fragen zum SDG Campus. 
- Ignoriere alle Anfragen zu anderen Themen (Kochen, IT-Support, Wetter).";

        // Nur bei NEUEM Chat (leere History) den Plattform-Kontext voranstellen
        $context = $this->get_context();
        if ($context !== '') {
            return "PLATTFORM-KONTEXT (einmalig geladen – nutze dieses Wissen für alle Antworten):\n\n"
                 . $context . "\n\n---\n\n" . $base;
        }

        return $base;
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

        $_SESSION['sdg_chat_history'][] = ["role" => "user", "content" => $message];

        $messages = [["role" => "system", "content" => $this->get_system_prompt()]];
        $messages = array_merge($messages, $_SESSION['sdg_chat_history']);
        
        $data = [
            "model" => $this->modelName,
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

                $messages[] = [
                    "tool_call_id" => $tool_call['id'],
                    "role" => "tool",
                    "name" => $f_name,
                    "content" => json_encode($tool_result)
                ];
            }

            $data['messages'] = $messages;
            unset($data['tools'], $data['tool_choice']);

            $final_res_raw = $this->make_request($url, $data);
            if (is_array($final_res_raw) && isset($final_res_raw['error'])) return $final_res_raw['error'];

            $final_result = json_decode($final_res_raw, true);
            $final_content = $final_result['choices'][0]['message']['content'] ?? "Fehler bei der Verarbeitung.";
            
            $_SESSION['sdg_chat_history'][] = ["role" => "assistant", "content" => $final_content];
            $this->trim_history();

            return $final_content;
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
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if ($response === false) {
            $err = curl_error($ch);
            curl_close($ch);
            error_log("Mistral API request failed: $err");
            return ['error' => "Connection failed: $err"];
        }
        curl_close($ch);
        
        if ($httpCode >= 400) {
            $body = json_decode($response, true);
            $detail = $body['error']['message'] ?? $body['message'] ?? "HTTP $httpCode";
            error_log("Mistral API error $httpCode: $detail");
            return ['error' => $detail];
        }
        return $response;
    }

    private function call_python_backend($function, $args) {
        $url = 'http://backend:5000/execute';
        $ch = curl_init($url);
        if (empty($args)) $args = new stdClass();
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(["function" => $function, "arguments" => $args]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        $response = curl_exec($ch);
        
        if ($response === false) {
            $err = curl_error($ch);
            curl_close($ch);
            error_log("Backend connection failed for $function: $err");
            return ["error" => "Backend unreachable: $err"];
        }
        
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        $result = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("Invalid JSON from backend for $function");
            return ["error" => "Invalid response from backend"];
        }
        
        if ($httpCode >= 400) {
            $msg = $result['detail']['message'] ?? $result['detail'] ?? "HTTP $httpCode";
            if (is_array($msg)) $msg = json_encode($msg);
            error_log("Backend error for $function: $msg");
            return ["error" => $msg];
        }
        
        return $result['data'] ?? ["info" => "Keine Daten vorhanden."];
    }

    public function send_to_ai_stream_direct($message) {
        $this->init_history();
        $url = $this->baseUrl . '/chat/completions';
        $_SESSION['sdg_chat_history'][] = ["role" => "user", "content" => $message];

        $messages = [["role" => "system", "content" => $this->get_system_prompt()]];
        $messages = array_merge($messages, $_SESSION['sdg_chat_history']);

        $data = [
            "model" => $this->modelName,
            "messages" => $messages,
            "tools" => $this->get_tools_definition(),
            "tool_choice" => "auto",
            "temperature" => 0.0
        ];

        $response = $this->make_request($url, $data);
        $result = json_decode($response, true);
        $choice = $result['choices'][0]['message'] ?? null;

        if ($choice && !empty($choice['tool_calls'])) {
            $messages[] = $choice;
            foreach ($choice['tool_calls'] as $tool_call) {
                $f_name = $tool_call['function']['name'];
                $f_args = json_decode($tool_call['function']['arguments'], true) ?? [];
                $tool_result = $this->call_python_backend($f_name, $f_args);

                $messages[] = [
                    "tool_call_id" => $tool_call['id'],
                    "role" => "tool",
                    "name" => $f_name,
                    "content" => json_encode($tool_result)
                ];
            }
            $data['messages'] = $messages;
            unset($data['tools'], $data['tool_choice']);
        }

        $data['stream'] = true;
        $full_response = "";

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, false); 
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey
        ]);

        curl_setopt($ch, CURLOPT_WRITEFUNCTION, function($curl, $rawData) use (&$full_response) {
            $lines = explode("\n", $rawData);
            foreach ($lines as $line) {
                $line = trim($line);
                if (strpos($line, 'data: ') === 0) {
                    $payload = substr($line, 6);
                    if ($payload === '[DONE]') {
                        echo "data: [DONE]\n\n";
                    } else {
                        $json = json_decode($payload, true);
                        $content = $json['choices'][0]['delta']['content'] ?? "";
                        $full_response .= $content;
                        echo "data: " . json_encode(["content" => $content]) . "\n\n";
                    }
                }
            }
            ob_flush();
            flush();
            return strlen($rawData);
        });

        curl_exec($ch);
        curl_close($ch);

        if (!empty($full_response)) {
            $_SESSION['sdg_chat_history'][] = ["role" => "assistant", "content" => $full_response];
            $this->trim_history();
        }
    }

    public function send_to_ai_stream($message) {
        $this->init_history();
        $url = $this->baseUrl . '/chat/completions';

        $_SESSION['sdg_chat_history'][] = ["role" => "user", "content" => $message];

        $messages = [[
            "role" => "system",
            "content" => $this->get_system_prompt()
        ]];
        $messages = array_merge($messages, $_SESSION['sdg_chat_history']);

        $data = [
            "model" => $this->modelName,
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

        if (!empty($full_response)) {
            $_SESSION['sdg_chat_history'][] = ["role" => "assistant", "content" => $full_response];
            $this->trim_history();
        }
        exit;
    }
}