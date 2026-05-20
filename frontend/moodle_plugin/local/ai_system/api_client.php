<?php
// Pfad: frontend/moodle_plugin/local/ai_system/api_client.php

class api_client {
    private $baseUrl = 'https://chat.kiconnect.nrw/api/v1';
    private $apiKey;

    public function __construct() {
        $this->apiKey = getenv('MISTRAL_API_KEY');
        if (empty($this->apiKey)) {
            throw new \Exception('MISTRAL_API_KEY (KIconnect) environment variable is not set');
        }
    }

    private $modelName = 'mistral-small-4-119b-2603';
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
        $context = $this->get_context();
        $base = "DU BIST EIN KI-STUDIENBERATER FÜR DEN SDG CAMPUS

AUFGABE
Du hilfst Studierenden dabei, passende Module und Zertifikate im SDG-Campus zu finden. Der SDG-Campus bietet Online-Kurse zu den 17 UN-Nachhaltigkeitszielen (SDGs).

ARBEITSWEISE
1. Verstehe, wonach die studierende Person sucht (Thema, SDG, Modul, Zertifikat)
2. Nutze die verfuegbaren Tools, um Module, SDGs und Zertifikate zu suchen
3. Gib klare, hilfreiche Empfehlungen basierend auf den Suchergebnissen
4. Erkläre, wie Module zu Zertifikaten beitragen (ECTS-System)
5. Antworte auf DEUTSCH, freundlich und verstaendlich

WICHTIGE REGELN
- Um Daten abzurufen, schreibe EXAKT dieses Format (ohne Denkpause):
  [TOOL_CALLS]search_modules{"query":"Stichwort"}
  [TOOL_CALLS]get_modules_by_sdg{"sdg_id":4}
  [TOOL_CALLS]list_all_sdgs{}
  [TOOL_CALLS]get_module_full_details{"module_id":5}
  [TOOL_CALLS]list_certificates{}
  [TOOL_CALLS]get_certificate_structure{"cert_id":1}
  [TOOL_CALLS]search_certificates{"query":"Stichwort"}
  [TOOL_CALLS]get_certificates_by_module{"module_id":5}
  [TOOL_CALLS]check_certificate_progress{"cert_id":1,"completed_module_ids":[1,2,3]}
- Warte auf das Ergebnis des Tool-Aufrufs, dann gib die Antwort.
- Mehrere Tools nacheinander: schreibe sie einfach hintereinander.
- Erfinde nichts — nutze IMMER die Tools für aktuelle Daten.
- Wenn du dir unsicher bist, sage es ehrlich.
- Gib keine Rechtsberatung oder akademische Garantien.
- Bei technischen Fehlern: entschuldige dich und schlage vor, es erneut zu versuchen.";

        if (!empty($context)) {
            $base .= "\n\nKONTEXTINFORMATIONEN ZUM SDG CAMPUS\n$context";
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
            "temperature" => 0.0
        ];

        $response = $this->make_request($this->baseUrl . '/chat/completions', $data);
        if (isset($response['error'])) return $response['error'];
        $result = json_decode($response, true);
        $content = $result['choices'][0]['message']['content'] ?? "";

        // [TOOL_CALLS]-Muster erkennen und ausführen
        $maxLoops = 5;
        while (preg_match_all('/\[TOOL_CALLS\](\w+)\{([^}]*)\}/', $content, $matches) && $maxLoops-- > 0) {
            $messages[] = ["role" => "assistant", "content" => $content];
            foreach ($matches[0] as $i => $fullMatch) {
                $funcName = $matches[1][$i];
                $jsonArgs = trim($matches[2][$i]);
                $args = !empty($jsonArgs) ? json_decode($jsonArgs, true) ?? [] : [];
                $toolResult = json_encode($this->call_python_backend($funcName, $args));
                $messages[] = ["role" => "tool", "name" => $funcName, "content" => $toolResult];
            }
            $data['messages'] = $messages;
            $raw = $this->make_request($this->baseUrl . '/chat/completions', $data);
            if (is_array($raw) && isset($raw['error'])) return $raw['error'];
            $final = json_decode($raw, true);
            $content = $final['choices'][0]['message']['content'] ?? "Fehler.";
        }

        $this->add_to_history($session_id, 'assistant', $content);
        $this->trim_history($session_id);
        return $content;
    }
        $this->add_to_history($session_id, 'assistant', $content);
        $this->trim_history($session_id);
        return $content;
    }

    // ─── SSE-Streaming (Haupt-Chat) ──────────────────────────────────

    public function send_to_ai_stream($message, $session_id = 'default') {
        $this->init_session($session_id);
        $this->add_to_history($session_id, 'user', $message);
        $history = $this->get_history($session_id);

        $messages = [["role" => "system", "content" => $this->get_system_prompt()]];
        $messages = array_merge($messages, $history);

        $data = [
            "model" => $this->modelName, "messages" => $messages,
            "temperature" => 0.0
        ];

        $response = $this->make_request($this->baseUrl . '/chat/completions', $data);
        if (isset($response['error'])) {
            echo "data: " . json_encode(["error" => $response['error']]) . "\n\n";
            echo "data: [DONE]\n\n";
            return;
        }
        $result = json_decode($response, true);
        $content = $result['choices'][0]['message']['content'] ?? "";

        // [TOOL_CALLS]-Muster erkennen und ausführen (Text-basiert)
        $maxLoops = 5;
        while (preg_match_all('/\[TOOL_CALLS\](\w+)\{([^}]*)\}/', $content, $matches) && $maxLoops-- > 0) {
            $messages[] = ["role" => "assistant", "content" => $content];
            foreach ($matches[0] as $i => $fullMatch) {
                $funcName = $matches[1][$i];
                $jsonArgs = trim($matches[2][$i]);
                $args = !empty($jsonArgs) ? json_decode($jsonArgs, true) ?? [] : [];
                $toolResult = json_encode($this->call_python_backend($funcName, $args));
                $messages[] = ["role" => "tool", "name" => $funcName, "content" => $toolResult];
            }
            $data['messages'] = $messages;
            $raw = $this->make_request($this->baseUrl . '/chat/completions', $data);
            if (is_array($raw) && isset($raw['error'])) {
                echo "data: " . json_encode(["error" => $raw['error']]) . "\n\n";
                echo "data: [DONE]\n\n";
                return;
            }
            $final = json_decode($raw, true);
            $content = $final['choices'][0]['message']['content'] ?? "Fehler.";
        }

        // Jetzt: Content per SSE streamen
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
        curl_setopt($ch, CURLOPT_WRITEFUNCTION, function($curl, $rawData) use (&$full_response, $content) {
            // Wenn bereits finaler Content aus [TOOL_CALLS]-Loop existiert, direkt ausgeben
            if (!empty($content)) {
                echo "data: " . json_encode(["content" => $content]) . "\n\n";
                echo "data: [DONE]\n\n";
                return 0; // curl nicht weiter ausführen
            }
            $lines = explode("\n", $rawData);
            foreach ($lines as $line) {
                $line = trim($line);
                if (strpos($line, 'data: ') === 0) {
                    $payload = substr($line, 6);
                    if ($payload === '[DONE]') {
                        echo "data: [DONE]\n\n";
                    } else {
                        $json = json_decode($payload, true);
                        $chunk = $json['choices'][0]['delta']['content'] ?? "";
                        $full_response .= $chunk;
                        echo "data: " . json_encode(["content" => $chunk]) . "\n\n";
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
        }
        return $full_response;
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
