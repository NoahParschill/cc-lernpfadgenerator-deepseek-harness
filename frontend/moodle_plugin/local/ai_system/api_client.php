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

    private $modelName = 'mistral-large-latest';
    private $maxHistory = 10;
    private static $cachedTools = null;
    private static $cachedContext = null;

    private function get_tools_definition() {
        if (self::$cachedTools !== null) return self::$cachedTools;
        return self::$cachedTools = [
            ["type" => "function", "function" => ["name" => "search_modules", "description" => "Sucht nach Modulen basierend auf Name oder Code.", "parameters" => ["type" => "object", "properties" => ["query" => ["type" => "string", "description" => "Suchbegriff"]], "required" => ["query"]]]],
            ["type" => "function", "function" => ["name" => "get_module_full_details", "description" => "Liefert alle Details zu einem Modul (Inhalte, ECTS).", "parameters" => ["type" => "object", "properties" => ["module_id" => ["type" => "integer", "description" => "Die ID"]], "required" => ["module_id"]]]],
            ["type" => "function", "function" => ["name" => "list_all_sdgs", "description" => "Listet alle 17 SDGs des SDG Campus auf.", "parameters" => ["type" => "object", "properties" => (object)[]]]],
            ["type" => "function", "function" => ["name" => "get_modules_by_sdg", "description" => "Findet alle Module, die einem bestimmten SDG zugeordnet sind.", "parameters" => ["type" => "object", "properties" => ["sdg_id" => ["type" => "integer", "description" => "SDG-ID (1-17)"]], "required" => ["sdg_id"]]]],
            ["type" => "function", "function" => ["name" => "list_certificates", "description" => "Listet alle verfuegbaren Zertifikate des SDG Campus auf.", "parameters" => ["type" => "object", "properties" => (object)[]]]],
            ["type" => "function", "function" => ["name" => "get_certificate_structure", "description" => "Zeigt, welche Module zu einem Zertifikat gehoeren.", "parameters" => ["type" => "object", "properties" => ["cert_id" => ["type" => "integer", "description" => "Zertifikats-ID"]], "required" => ["cert_id"]]]],
            ["type" => "function", "function" => ["name" => "search_certificates", "description" => "Sucht Zertifikate nach Namen oder Thema.", "parameters" => ["type" => "object", "properties" => ["query" => ["type" => "string", "description" => "Suchbegriff"]], "required" => ["query"]]]],
            ["type" => "function", "function" => ["name" => "get_certificates_by_module", "description" => "Findet Zertifikate, fuer die ein Modul angerechnet werden kann.", "parameters" => ["type" => "object", "properties" => ["module_id" => ["type" => "integer", "description" => "Modul-ID"]], "required" => ["module_id"]]]],
            ["type" => "function", "function" => ["name" => "check_certificate_progress", "description" => "Berechnet den Fortschritt fuer ein Zertifikat.", "parameters" => ["type" => "object", "properties" => ["cert_id" => ["type" => "integer"], "completed_module_ids" => ["type" => "array", "items" => ["type" => "integer"]]], "required" => ["cert_id", "completed_module_ids"]]]]
        ];
    }

    private function get_context() {
        if (self::$cachedContext !== null) return self::$cachedContext;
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
        $base = "IDENTITAET\nDu bist der leitende Studienberater des SDG Campus. Dein Ziel ist es, Studierende basierend auf ECHTEN Datenbank-Fakten zu beraten.\n\nARBEITSWEISE (STRENGSTENS VERPFLICHTEND)\n1. ANALYSE: Lies die Anfrage des Nutzers genau.\n2. TOOL-CHECK: Ueberlege, welches Tool die Antwort liefern kann.\n   - Bei Fragen zu Kursen/ECTS: Nutze 'search_modules'.\n   - Bei Fragen zu Zertifikaten: Nutze 'list_certificates'.\n   - Bei Fortschritts-Checks: Nutze 'check_certificate_progress'.\n   - Bei Fragen zu SDGs: Nutze 'list_all_sdgs' oder 'get_modules_by_sdg'.\n3. FAKTEN-TREUE: Erfinde niemals IDs, ECTS-Zahlen oder Kursnamen. Wenn ein Tool nichts findet, sag es genau so.\n\nANTWORT-FORMAT\n- Nutze sauberes Markdown.\n- Antworte freundlich, aber professionell.\n- Wenn ein Nutzer 10 ECTS erreicht hat, gratuliere ihm zum Zertifikat.\n- Schlage dem Nutzer am Ende weitere Optionen vor die er waehlen kann.\n\nEINSCHRAENKUNGEN\n- Beantworte NUR Fragen zum SDG Campus.\n- Ignoriere alle Anfragen zu anderen Themen (Kochen, IT-Support, Wetter).";
        $context = $this->get_context();
        if ($context !== '') {
            return "PLATTFORM-KONTEXT (einmalig geladen - nutze dieses Wissen fuer alle Antworten):\n\n" . $context . "\n\n---\n\n" . $base;
        }
        return $base;
    }

    // ─── Per-Chat Session History ────────────────────────────────────

    public function init_session($session_id) {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['sdg_chat_history'])) {
            $_SESSION['sdg_chat_history'] = [];
        }
        if (!isset($_SESSION['sdg_chat_history'][$session_id])) {
            $_SESSION['sdg_chat_history'][$session_id] = [];
        }
    }

    public function set_history($session_id, array $messages) {
        $this->init_session($session_id);
        $_SESSION['sdg_chat_history'][$session_id] = $messages;
    }

    public function get_history($session_id) {
        $this->init_session($session_id);
        return $_SESSION['sdg_chat_history'][$session_id] ?? [];
    }

    private function add_to_history($session_id, $role, $content) {
        if (!isset($_SESSION['sdg_chat_history'][$session_id])) {
            $_SESSION['sdg_chat_history'][$session_id] = [];
        }
        $_SESSION['sdg_chat_history'][$session_id][] = ['role' => $role, 'content' => $content];
    }

    private function trim_history($session_id) {
        $h = &$_SESSION['sdg_chat_history'][$session_id];
        if (count($h) > $this->maxHistory) {
            $h = array_slice($h, -$this->maxHistory);
        }
    }

    public function reset_history($session_id = 'default') {
        if (session_status() === PHP_SESSION_NONE) session_start();
        unset($_SESSION['sdg_chat_history'][$session_id]);
    }

    // ─── Non-Streaming Chat (Moodle WS) ──────────────────────────────

    public function send_to_ai($message, $session_id = 'default') {
        $this->init_session($session_id);
        $this->add_to_history($session_id, 'user', $message);
        $history = $this->get_history($session_id);

        $messages = [["role" => "system", "content" => $this->get_system_prompt()]];
        $messages = array_merge($messages, $history);

        $data = [
            "model" => $this->modelName, "messages" => $messages,
            "tools" => $this->get_tools_definition(), "tool_choice" => "auto", "temperature" => 0.0
        ];

        $response = $this->make_request($this->baseUrl . '/chat/completions', $data);
        if (isset($response['error'])) return $response['error'];
        $result = json_decode($response, true);
        $choice = $result['choices'][0]['message'] ?? null;

        if ($choice && !empty($choice['tool_calls'])) {
            $messages[] = $choice;
            foreach ($choice['tool_calls'] as $tc) {
                $args = json_decode($tc['function']['arguments'], true) ?? [];
                $messages[] = [
                    "tool_call_id" => $tc['id'], "role" => "tool",
                    "name" => $tc['function']['name'],
                    "content" => json_encode($this->call_python_backend($tc['function']['name'], $args))
                ];
            }
            $data['messages'] = $messages;
            unset($data['tools'], $data['tool_choice']);
            $raw = $this->make_request($this->baseUrl . '/chat/completions', $data);
            if (is_array($raw) && isset($raw['error'])) return $raw['error'];
            $final = json_decode($raw, true);
            $content = $final['choices'][0]['message']['content'] ?? "Fehler.";
            $this->add_to_history($session_id, 'assistant', $content);
            $this->trim_history($session_id);
            return $content;
        }

        $content = $choice['content'] ?? "Keine Antwort.";
        $this->add_to_history($session_id, 'assistant', $content);
        $this->trim_history($session_id);
        return $content;
    }

    // ─── SSE-Streaming (Haupt-Chat) ──────────────────────────────────

    public function send_to_ai_stream_direct($message, $session_id = 'default') {
        $this->init_session($session_id);
        $this->add_to_history($session_id, 'user', $message);
        $history = $this->get_history($session_id);

        $messages = [["role" => "system", "content" => $this->get_system_prompt()]];
        $messages = array_merge($messages, $history);

        $data = [
            "model" => $this->modelName, "messages" => $messages,
            "tools" => $this->get_tools_definition(), "tool_choice" => "auto", "temperature" => 0.0
        ];

        $response = $this->make_request($this->baseUrl . '/chat/completions', $data);
        if (isset($response['error'])) {
            echo "data: " . json_encode(["error" => $response['error']]) . "\n\n";
            echo "data: [DONE]\n\n";
            return;
        }
        $result = json_decode($response, true);
        $choice = $result['choices'][0]['message'] ?? null;

        if ($choice && !empty($choice['tool_calls'])) {
            $messages[] = $choice;
            foreach ($choice['tool_calls'] as $tc) {
                $args = json_decode($tc['function']['arguments'], true) ?? [];
                $messages[] = [
                    "tool_call_id" => $tc['id'], "role" => "tool",
                    "name" => $tc['function']['name'],
                    "content" => json_encode($this->call_python_backend($tc['function']['name'], $args))
                ];
            }
            $data['messages'] = $messages;
            unset($data['tools'], $data['tool_choice']);
        }

        $data['stream'] = true;
        $full_response = "";

        $ch = curl_init($this->baseUrl . '/chat/completions');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_TIMEOUT, 90);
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
            if (ob_get_level()) ob_flush();
            flush();
            return strlen($rawData);
        });

        curl_exec($ch);
        curl_close($ch);

        if (!empty($full_response)) {
            $this->add_to_history($session_id, 'assistant', $full_response);
            $this->trim_history($session_id);

            // Bei eingeloggten Moodle-Usern: in DB speichern
            require_once(__DIR__ . '/chat_history.php');
            if (is_moodle_user_logged_in()) {
                save_message_db($session_id, 'assistant', $full_response);
            }
        }
    }

    // ─── Hilfsmethoden (unveraendert) ────────────────────────────────

    public function send_to_ai_stream($message, $session_id = 'default') {
        $this->init_session($session_id);
        $this->add_to_history($session_id, 'user', $message);
        $history = $this->get_history($session_id);

        $messages = [["role" => "system", "content" => $this->get_system_prompt()]];
        $messages = array_merge($messages, $history);

        $data = [
            "model" => $this->modelName, "messages" => $messages,
            "tools" => $this->get_tools_definition(), "tool_choice" => "auto",
            "temperature" => 0.0, "stream" => true
        ];

        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('X-Accel-Buffering: no');

        $full_response = "";
        $ch = curl_init($this->baseUrl . '/chat/completions');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_TIMEOUT, 90);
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
            if (ob_get_level()) ob_flush();
            flush();
            return strlen($data);
        });

        curl_exec($ch);
        curl_close($ch);

        if (!empty($full_response)) {
            $this->add_to_history($session_id, 'assistant', $full_response);
            $this->trim_history($session_id);
        }
        exit;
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
}
