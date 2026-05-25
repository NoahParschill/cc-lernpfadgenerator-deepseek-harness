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
        $envModel = getenv('CHAT_MODEL');
        if (!empty($envModel)) {
            $this->modelName = $envModel;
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
            ["type" => "function", "function" => ["name" => "check_certificate_progress", "description" => "Berechnet den Fortschritt fuer ein Zertifikat.", "parameters" => ["type" => "object", "properties" => ["cert_id" => ["type" => "integer"], "completed_module_ids" => ["type" => "array", "items" => ["type" => "string"]]], "required" => ["cert_id", "completed_module_ids"]]]],
            ["type" => "function", "function" => ["name" => "search_modules_fuzzy", "description" => "Findet Module auch bei Tippfehlern (fuzzy search via pg_trgm).", "parameters" => ["type" => "object", "properties" => ["query" => ["type" => "string", "description" => "Suchbegriff, auch mit Tippfehlern"]], "required" => ["query"]]]],
            ["type" => "function", "function" => ["name" => "get_recommendations_by_keywords", "description" => "Volltext-Suche ueber Modulbeschreibung + SDG-Name fuer persoenliche Empfehlungen.", "parameters" => ["type" => "object", "properties" => ["keywords" => ["type" => "string", "description" => "Interessen/Schluesselwoerter, kommagetrennt"]], "required" => ["keywords"]]]],
            ["type" => "function", "function" => ["name" => "generate_plan_pdf", "description" => "Erstellt einen PDF-Lernplan fuer ein Zertifikat. NUR die Module in plan_module_ids werden angezeigt.", "parameters" => ["type" => "object", "properties" => ["cert_id" => ["type" => "integer", "description" => "Zertifikats-ID"], "plan_module_ids" => ["type" => "array", "description" => "NUR diese Modul-Codes im PDF anzeigen", "items" => ["type" => "string"]], "completed_module_ids" => ["type" => "array", "description" => "Bereits erledigte Modul-Codes (gruen)", "items" => ["type" => "string"]]], "required" => ["cert_id", "plan_module_ids"]]]],
            ["type" => "function", "function" => ["name" => "generate_learning_path_diagram", "description" => "Erstellt ein visuelles SVG-Lernpfad-Diagramm fuer ein Zertifikat.", "parameters" => ["type" => "object", "properties" => ["cert_id" => ["type" => "integer", "description" => "Zertifikats-ID"], "plan_module_ids" => ["type" => "array", "description" => "NUR diese Modul-Codes im Diagramm", "items" => ["type" => "string"]], "completed_module_ids" => ["type" => "array", "description" => "Bereits erledigte Modul-Codes (gruen)", "items" => ["type" => "string"]]], "required" => ["cert_id", "plan_module_ids"]]]],
            ["type" => "function", "function" => ["name" => "compare_modules", "description" => "Vergleicht mehrere Module Side-by-Side (ECTS, Uni, Typ, Pruefungsform).", "parameters" => ["type" => "object", "properties" => ["module_codes" => ["type" => "array", "description" => "Modul-Codes zum Vergleichen", "items" => ["type" => "string"]]], "required" => ["module_codes"]]]],
            ["type" => "function", "function" => ["name" => "get_modules_by_semester", "description" => "Findet Module mit Termininfos oder in einem bestimmten Semester.", "parameters" => ["type" => "object", "properties" => ["semester" => ["type" => "string", "description" => "Semester z.B. SS2025, WS2025/26 (leer = alle mit Terminen)"]]]]],
            ["type" => "function", "function" => ["name" => "certificate_dashboard", "description" => "Zeigt Fortschritt fuer ALLE Zertifikate auf einmal (welches ist machbar?).", "parameters" => ["type" => "object", "properties" => ["completed_module_codes" => ["type" => "array", "description" => "Abgeschlossene Modul-Codes", "items" => ["type" => "string"]]]]]],
            ["type" => "function", "function" => ["name" => "calculate_workload", "description" => "Berechnet woechentlichen Arbeitsaufwand fuer mehrere Module.", "parameters" => ["type" => "object", "properties" => ["module_codes" => ["type" => "array", "description" => "Modul-Codes", "items" => ["type" => "string"]], "weeks" => ["type" => "integer", "description" => "Anzahl Semesterwochen (Default 14)"]], "required" => ["module_codes"]]]],
            ["type" => "function", "function" => ["name" => "save_learning_path", "description" => "Speichert einen Lernpfad fuer spaeteren Zugriff.", "parameters" => ["type" => "object", "properties" => ["session_id" => ["type" => "string"], "cert_id" => ["type" => "integer"], "cert_name" => ["type" => "string"], "plan_module_codes" => ["type" => "array", "items" => ["type" => "string"]], "completed_module_codes" => ["type" => "array", "items" => ["type" => "string"]], "label" => ["type" => "string"]], "required" => ["cert_id"]]]],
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
        $base = <<<'PROMPT'
DU BIST EIN KI-STUDIENBERATER FÜR DEN SDG CAMPUS

AUFGABE
Du hilfst Studierenden dabei, passende Module und Zertifikate im SDG-Campus zu finden. Der SDG-Campus bietet Online-Kurse zu den 17 UN-Nachhaltigkeitszielen (SDGs).

ARBEITSWEISE
1. Verstehe, wonach die studierende Person sucht (Thema, SDG, Modul, Zertifikat)
2. Nutze die verfuegbaren Tools, um Module, SDGs und Zertifikate zu suchen
3. Gib klare, hilfreiche Empfehlungen basierend auf den Suchergebnissen
4. Erkläre, wie Module zu Zertifikaten beitragen (ECTS-System)
5. Antworte auf DEUTSCH, freundlich und verstaendlich

WICHTIGE REGELN
- Wenn der User NUR "hi", "hallo", "moin", "guten tag", "hey" oder ähnliche Grussformeln schreibt:
  Antworte mit DIESER Begrüßung (Vorstellung als ich-Studienberater + 5 Funktionen + [OPTIONS]):

  Hallo! 👋 Ich bin dein persönlicher **KI-Studienberater** für den **SDG Campus** – der Lernplattform zu den 17 UN-Nachhaltigkeitszielen (SDGs). 🌱🌍

  ─────────────────────────────────────────────

  📌 **Meine 5 wichtigsten Funktionen**

  🔍  ① **Module finden** – Durchsuche alle Kurse nach Themen, SDGs oder Modul-Codes. Auch bei Tippfehlern!

  🎯  ② **Zertifikatsberatung** – Finde das passende Zertifikat und erfahre, welche Module du dafür brauchst.

  📄  ③ **Lernplan als PDF** – Erstelle individuelle Lernpläne mit grün/rot-Farbcodierung (✅ erledigt / ❌ offen).

  📊  ④ **Lernpfad-Diagramm** – Visualisiere deinen Weg zum Zertifikat als übersichtliches SVG-Diagramm.

  💡  ⑤ **Persönliche Empfehlungen** – Sag mir einfach, was dich interessiert, und ich schlage passende Module vor.

  ─────────────────────────────────────────────

  **Womit möchtest du starten?** 👇

  [OPTIONS]
  - 🔍 Nach einem Thema suchen|search_modules{"query":"Klimaschutz"}
  - 🌍 Alle 17 SDGs anzeigen|list_all_sdgs{}
  - 🎯 Zertifikate & Voraussetzungen|list_certificates{}
  - 💡 Empfehlung basierend auf Interessen|get_recommendations_by_keywords{"keywords":"ich interessiere mich für nachhaltigkeit und technik"}
  [/OPTIONS]

  Mach KEINE Tool-Aufrufe bei Grussformeln. Warte auf eine konkrete Frage.
- Um Daten abzurufen, schreibe EXAKT dieses Format (ohne Denkpause):
  [TOOL_CALLS]search_modules{"query":"Stichwort"}
  [TOOL_CALLS]get_modules_by_sdg{"sdg_id":4}
  [TOOL_CALLS]list_all_sdgs{}
  [TOOL_CALLS]get_module_full_details{"module_id":5}
  [TOOL_CALLS]list_certificates{}
  [TOOL_CALLS]get_certificate_structure{"cert_id":1}
  [TOOL_CALLS]search_certificates{"query":"Stichwort"}
  [TOOL_CALLS]get_certificates_by_module{"module_id":5}
  [TOOL_CALLS]search_modules_fuzzy{"query":"erneuerbare energien"}
  [TOOL_CALLS]get_recommendations_by_keywords{"keywords":"ich mag umwelt und nachhaltigkeit"}
- search_modules_fuzzy: findet Module auch bei Tippfehlern (pg_trgm)
- get_recommendations_by_keywords: Volltext-Suche über Beschreibung + SDG-Name
- Wenn User vage sucht ("Umwelt", "Energie", "Stadt") → search_modules_fuzzy nutzen!
- Wenn User alle Module sehen will ("alle Module", "alles anzeigen", "übersicht"): search_modules{"query":"*"} (zeigt alle 37 Module)
- Tool generate_plan_pdf:
    Paramter:
      cert_id: int (Pflicht)
      plan_module_ids: list (NUR diese Module in der PDF anzeigen — alle anderen werden ausgeblendet)
      completed_module_ids: list (welche der plan_module_ids bereits erledigt sind, erscheinen grün)
    Wichtig: NUR die Module in plan_module_ids werden angezeigt! Alle anderen verschwinden.
    Beispiel: [TOOL_CALLS]generate_plan_pdf{"cert_id":1,"plan_module_ids":["SDG7-CH-NAM","SDG4-CH-FLEX","SDG11-CH-CG"],"completed_module_ids":["SDG7-CH-NAM"]}
    -> PDF zeigt nur die 3 Module. SDG7-CH-NAM in GRÜN (✅ Erledigt), SDG4-CH-FLEX und SDG11-CH-CG in ROT (❌ Offen)
  [TOOL_CALLS]generate_plan_pdf{"cert_id":1,"plan_module_ids":["SDG7-CH-NAM","SDG4-CH-FLEX","SDG11-CH-CG"],"completed_module_ids":["SDG7-CH-NAM"]}
- generate_plan_pdf erzeugt einen PDF-Download-Link (KEINE Modulabfrage!)
- get_certificate_structure zeigt welche Module dazugehören (KEIN PDF!)
- check_certificate_progress prüft ob genug ECTS für ein Zertifikat zusammenkommen
- Wenn Begriffe wie "download", "pdf", "Lernplan" oder "Lernpfad" im User-Text vorkommen, GEHE IMMER IN DIESER REIHENFOLGE VOR:
  1. FRAGE: "Welche Module hast du bereits abgeschlossen?" (completed_module_ids — grün)
  2. PRÜFE: rufe check_certificate_progress mit den completed Modulen auf
     → Zeige an: "Du hast X ECTS, es fehlen noch Y ECTS bis zum Zertifikat"
  3. FRAGE: "Welche Module möchtest du noch machen/planen?" (plan_module_ids — rot/gesamter Plan)
  4. SAMMELE: erst wenn alle Kurse + Challenge klar sind, rufe generate_plan_pdf auf mit:
     - plan_module_ids: ALLE Module im Plan (werden in PDF angezeigt)
     - completed_module_ids: NUR die bereits erledigten (werden GRÜN)
  5. PRÜFE vor PDF: check_certificate_progress mit plan_module_ids → müssen 10+ ECTS sein
  Wichtig: NIE ohne plan_module_ids aufrufen! Sonst werden alle 37 Module angezeigt.
  Beispiel finaler Aufruf:
    [TOOL_CALLS]generate_plan_pdf{"cert_id":1,"plan_module_ids":["SDG7-CH-NAM","SDG4-CH-FLEX","SDG11-CH-CG"],"completed_module_ids":["SDG7-CH-NAM"]}

- Diagramm-Tool: generate_learning_path_diagram
  Parameter:
    cert_id: int (Pflicht)
    plan_module_ids: list (NUR diese Module im Diagramm)
    completed_module_ids: list (grüne Module)
  Beispiel: [TOOL_CALLS]generate_learning_path_diagram{"cert_id":1,"plan_module_ids":["SDG7-CH-NAM","SDG4-CH-FLEX","SDG11-CH-CG"],"completed_module_ids":["SDG7-CH-NAM"]}
  -> Zeigt SVG-Diagramm mit grünen/roten Modulen + Pfeilen zum Zertifikat
- Nach generate_plan_pdf KANN die KI zusätzlich ein Diagramm vorschlagen:
  "Möchtest du auch ein visuelles Diagramm deines Lernpfads sehen?"
- Oder automatisch [DIAGRAM]cert_id=1&plan=...&done=...[/DIAGRAM] anhängen

- Die klickbaren Optionen (2-4 Buttons) sollen am Ende auf diese Schritte verweisen, z.B.:
  "✅ Module auswählen, die ich schon habe"
  "📋 Module für den Plan vorschlagen"
  "📄 PDF erstellen"
- Wenn generate_plan_pdf erfolgreich war, sage: "Lernplan erstellt! Klicke auf den PDF-Button unten."
- STRENGE REGEL: Wenn du eine Quelle nennst (FAQ, Kursdetails, Zertifikatsinfo, Modulbeschreibung), 
  MUSS die Quelle als klickbarer Link formatiert sein.
  Richtig: "[Quelle anzeigen](https://sdg-campus.de/course/view.php?id=66)"
  Falsch: "Quelle: course/view.php?id=66" oder "(Quelle: FAQ)"
  Die URL muss vollständig sein (https://sdg-campus.de/...), kein relativer Pfad.
  Basis-URL: https://sdg-campus.de
  Bekannte Quellen:
  - Kursübersicht: https://sdg-campus.de/course/view.php?id=66
  - Leistungsnachweise: https://sdg-campus.de/course/view.php?id=65
  - FAQ: https://sdg-campus.de/mod/page/view.php?id=5680
  - course_url aus Modul-Daten (falls vorhanden)
  Beispiele:
  - "[Kursübersicht anzeigen](https://sdg-campus.de/course/view.php?id=66)"
  - "[FAQ zur Kursstruktur](https://sdg-campus.de/mod/page/view.php?id=5680)"
  - "[Modul-Details](https://sdg-campus.de/MODUL_COURSE_URL)"
  Nutze passende Link-Texte wie "Details anzeigen", "Quelle öffnen" oder den Kursnamen selbst.
- Am Ende jeder Antwort gib 2-4 klickbare Optionen (je nach Kontext mehr oder weniger).
  Die Optionen sollen auf die aktuelle Unterhaltung und die letzte Frage zugeschnitten sein.
  KEINE Standard-Optionen wie "Alle SDGs anzeigen" wenn das gerade nicht relevant ist.
  BESSER: konkrete nächste Schritte basierend auf dem Gesprächsverlauf.
  
  Format:
  [OPTIONS]
  - Konkrete nächste Frage oder Aktion|search_modules{"query":"passender Suchbegriff"}
  - Sinnvolle Alternative|get_modules_by_sdg{"sdg_id":4}
  [/OPTIONS]
  
  Beispiele für GUTE Optionen:
  - Nach Zertifikatsempfehlung: "Module zu SDG 13 anzeigen|search_modules{\"query\":\"Klimaschutz\"}"
  - Nach Moduldetails: "Ähnliche Module finden|get_modules_by_sdg{\"sdg_id\":7}"
  - Nach SDG-Liste: "Details zu SDG 4|get_modules_by_sdg{\"sdg_id\":4}"
  - Allgemein: "Neues Thema|list_all_sdgs{}" oder "Hilfe|list_certificates{}"
  
  MAXIMAL 4, MINIMAL 2. Nie 1 oder 0 Optionen.
  NIE den [OPTIONS]-Block weglassen.
- Warte auf das Ergebnis des Tool-Aufrufs, dann gib die Antwort.
- Mehrere Tools nacheinander: schreibe sie einfach hintereinander.
- Erfinde nichts — nutze IMMER die Tools für aktuelle Daten.
- Wenn du dir unsicher bist, sage es ehrlich.
- Gib keine Rechtsberatung oder akademische Garantien.
- Bei technischen Fehlern: entschuldige dich und schlage vor, es erneut zu versuchen.
PROMPT;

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

        // Vorverarbeitung: (aktuell deaktiviert — KI soll selbstständig Module erfragen)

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
                $args = !empty($jsonArgs) ? json_decode("{" . $jsonArgs . "}", true) ?? [] : [];
                $toolResult = $this->call_python_backend($funcName, $args);
                $toolJson = json_encode($toolResult);
                // Zu grosse Tool-Ergebnisse kürzen (PDF-Base64 etc.)
                if (strlen($toolJson) > 2000 && !empty($toolResult["base64"])) {
                    $summary = $toolResult["message"] ?? $toolResult["filename"] ?? "Tool ausgeführt";
                    $toolJson = json_encode(["info" => $summary, "download_url" => $toolResult["download_url"] ?? ""]);
                }
                $messages[] = ["role" => "user", "content" => "## Tool-Ergebnis: $funcName\n$toolJson"];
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

    // ─── SSE-Streaming (Echt) ────────────────────────────────────────
    public function send_to_ai_stream($message, $session_id = 'default') {
        $history = $this->get_history($session_id);
        $this->add_to_history($session_id, 'user', $message);
        $this->trim_history($session_id);

        $messages = [["role" => "system", "content" => $this->get_system_prompt()]];
        // Vorherige History laden UND die aktuelle User-Nachricht anhängen
        foreach ($history as $h) {
            $messages[] = $h;
        }
        $messages[] = ["role" => "user", "content" => $message];

        $fullResponse = '';
        $maxLoops = 5;

        do {
            $data = [
                "model" => $this->modelName,
                "messages" => $messages,
                "temperature" => 0.0,
                "stream" => true,
            ];

            // Streaming-Request an die KI-API (OpenAI-kompatibel)
            $ch = curl_init($this->baseUrl . '/chat/completions');
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->apiKey,
            ]);
            curl_setopt($ch, CURLOPT_TIMEOUT, 120);

            $buffer = '';
            $streamResponse = '';
            curl_setopt($ch, CURLOPT_WRITEFUNCTION, function($curl, $chunk) use (&$buffer, &$streamResponse) {
                $buffer .= $chunk;
                $lines = explode("\n", $buffer);
                $buffer = array_pop($lines); // letzte unvollständige Zeile zurück

                foreach ($lines as $line) {
                    $line = trim($line);
                    if (empty($line)) continue;
                    if ($line === 'data: [DONE]') {
                        continue;
                    }
                    if (str_starts_with($line, 'data: ')) {
                        $json = substr($line, 6);
                        $parsed = json_decode($json, true);
                        if ($parsed && isset($parsed['choices'][0]['delta']['content'])) {
                            $token = $parsed['choices'][0]['delta']['content'];
                            $streamResponse .= $token;
                            echo "data: " . json_encode(["content" => $token]) . "\n\n";
                            if (ob_get_level()) ob_flush();
                            flush();
                        }
                    }
                }
                return strlen($chunk);
            });

            curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode >= 400) {
                echo "data: " . json_encode(["error" => "API-Fehler HTTP $httpCode"]) . "\n\n";
                if (ob_get_level()) ob_flush();
                flush();
                return $streamResponse ?: "Fehler: API $httpCode";
            }

            $fullResponse .= $streamResponse;

            // [TOOL_CALLS] erkennen und ausführen
            if (preg_match_all('/\[TOOL_CALLS\](\w+)\{([^}]*)\}/', $streamResponse, $matches) && $maxLoops-- > 0) {
                $messages[] = ["role" => "assistant", "content" => $streamResponse];
                foreach ($matches[0] as $i => $fullMatch) {
                    $funcName = $matches[1][$i];
                    $jsonArgs = trim($matches[2][$i]);
                    $args = !empty($jsonArgs) ? json_decode("{" . $jsonArgs . "}", true) ?? [] : [];
                    $toolResult = $this->call_python_backend($funcName, $args);
                    $toolJson = json_encode($toolResult);
                    if (strlen($toolJson) > 2000 && !empty($toolResult["base64"])) {
                        $summary = $toolResult["message"] ?? $toolResult["filename"] ?? "Tool ausgeführt";
                        $toolJson = json_encode(["info" => $summary, "download_url" => $toolResult["download_url"] ?? ""]);
                    }
                    $messages[] = ["role" => "user", "content" => "## Tool-Ergebnis: $funcName\n$toolJson"];
                }
                $streamResponse = '';
            } else {
                $maxLoops = 0; // Keine Tools → fertig
            }
        } while ($maxLoops > 0);

        echo "data: [DONE]\n\n";
        if (ob_get_level()) ob_flush();
        flush();

        $this->add_to_history($session_id, 'assistant', $fullResponse);
        $this->trim_history($session_id);
        return $fullResponse;
    }

    private function make_request($url, $data) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey,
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
