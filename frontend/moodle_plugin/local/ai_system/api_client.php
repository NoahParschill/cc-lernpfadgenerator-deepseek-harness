<?php
// Pfad: frontend/moodle_plugin/local/ai_system/api_client.php
require_once(__DIR__ . '/backend_config.php');

// ─── Deployment-Konfiguration ──────────────────────────
// BACKEND_URL: URL zum Python-Backend (FastAPI /execute Endpoint)
// Im Docker-Setup: 'http://backend:5000/execute'
// Bei externem Hosting: 'https://ihr-server.de/api/execute'
if (!defined('AI_BACKEND_URL')) {
    define('AI_BACKEND_URL', getenv('AI_BACKEND_URL') ?: 'http://backend:5000/execute');
}
// AI_API_KEY: API-Key für den KI-Provider (ki.connect)
if (!defined('AI_API_KEY')) {
    define('AI_API_KEY', getenv('AI_API_KEY') ?: '');
}
// AI_MODEL: Optional — KI-Modell überschreiben
if (!defined('AI_MODEL')) {
    define('AI_MODEL', getenv('AI_MODEL') ?: '');
}
// ────────────────────────────────────────────────────────

class api_client {
    private $baseUrl = 'https://chat.kiconnect.nrw/api/v1';
    private $apiKey;

    public function __construct() {
        $this->apiKey = getenv('API_KEY') ?: getenv('MISTRAL_API_KEY') ?: AI_API_KEY;
        if (empty($this->apiKey)) {
            throw new \Exception('API_KEY environment variable is not set');
        }
        $envModel = getenv('CHAT_MODEL') ?: AI_MODEL;
        if (!empty($envModel)) {
            $this->modelName = $envModel;
        }
    }

    private $modelName = 'gpt-5.4-mini';
    private $maxHistory = 20;  // 10 exchanges (user+assistant pairs), reicht für lange Chats

    public function set_model($model) {
        $this->modelName = $model;
    }

    public function set_provider($baseUrl, $apiKey) {
        $this->baseUrl = $baseUrl;
        $this->apiKey = $apiKey;
    }
    private static $cachedTools = null;
    private static $cachedContext = null;

    private function fetch_tools_from_backend() {
        // Holt die Tool-Schemata direkt vom Backend (GET /tools).
        // api_client läuft im Moodle-Container und erreicht das Backend
        // über ai_backend_url() (wie tool_proxy.php) — KEIN localhost-Umweg.
        // EINE Quelle der Wahrheit (backend/src/tool_schemas.py).
        // Datei-Cache (5 min): PHP-Statics leben nur pro Request, sonst
        // würde JEDE Chat-Nachricht einen extra HTTP-Roundtrip machen.
        // Ablage im Temp-Verzeichnis — das Plugin-Volume ist auf Windows-
        // Hosts für www-data oft nicht schreibbar.
        $cacheFile = rtrim(sys_get_temp_dir(), '/\\') . '/ai_system_tools_cache.json';
        $cacheTtl = 300; // Sekunden
        if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTtl) {
            $cached = @json_decode(@file_get_contents($cacheFile), true);
            if (is_array($cached) && !empty($cached['tools'])) {
                return $cached['tools'];
            }
        }
        $url = ai_backend_url('/tools');
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'X-Backend-Secret: ' . (getenv('BACKEND_SECRET') ?: ''),
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $raw = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code !== 200 || $raw === false) {
            error_log('ai_system: Tool-Schemata vom Backend nicht ladbar (HTTP ' . $code . ') — Fallback auf eingebettete Liste');
            return null;
        }
        $data = json_decode($raw, true);
        if (!is_array($data) || empty($data['tools']) || !is_array($data['tools'])) {
            return null;
        }
        // Cache schreiben (fehlertolerant)
        @file_put_contents($cacheFile, json_encode(['tools' => $data['tools']]));
        return $data['tools'];
    }

    private function get_tools_definition() {
        if (self::$cachedTools !== null) return self::$cachedTools;
        // Zuerst vom Backend holen (eine Quelle), sonst eingebettete Liste
        $fromBackend = $this->fetch_tools_from_backend();
        if (is_array($fromBackend) && count($fromBackend) > 0) {
            return self::$cachedTools = $fromBackend;
        }
        return self::$cachedTools = $this->get_fallback_tools_definition();
    }

    // Eingebettete Fallback-Liste — nur wenn das Backend nicht erreichbar ist.
    // ACHTUNG: Muss mit backend/src/tool_schemas.py synchron bleiben!
        // Eingebettete Fallback-Liste — nur wenn das Backend nicht erreichbar ist.
    // ACHTUNG: Muss mit backend/src/tool_schemas.py synchron bleiben!
    // Generiert aus tool_schemas.py (28 Tools) — bei Schema-Änderungen neu generieren.
    private function get_fallback_tools_definition() {
        return [
["type" => "function", "function" => ["name" => "search_modules", "description" => "Sucht nach Modulen basierend auf Name oder Code. Sonderfall: query='*' liefert ALLE Module.", "parameters" => ["type" => "object", "properties" => ["query" => ["type" => "string", "description" => "Suchbegriff (Modulname oder Code); '*' = alle Module"], "limit" => ["type" => "integer", "description" => "Max. Anzahl Ergebnisse (Default 10)"]], "required" => ["query"]]]],
            ["type" => "function", "function" => ["name" => "get_module_full_details", "description" => "Liefert alle Details zu einem Modul (Inhalte, ECTS, Lernziele).", "parameters" => ["type" => "object", "properties" => ["module_id" => ["type" => "integer", "description" => "Die ID des Moduls"]], "required" => ["module_id"]]]],
            ["type" => "function", "function" => ["name" => "list_all_sdgs", "description" => "Listet alle 17 SDGs des SDG Campus auf.", "parameters" => ["type" => "object", "properties" => []]]],
            ["type" => "function", "function" => ["name" => "get_modules_by_sdg", "description" => "Findet alle Module, die einem bestimmten SDG zugeordnet sind.", "parameters" => ["type" => "object", "properties" => ["sdg_id" => ["type" => "integer", "description" => "SDG-ID (1-17)"]], "required" => ["sdg_id"]]]],
            ["type" => "function", "function" => ["name" => "list_certificates", "description" => "Listet alle verfügbaren Zertifikate des SDG Campus auf.", "parameters" => ["type" => "object", "properties" => []]]],
            ["type" => "function", "function" => ["name" => "get_certificate_structure", "description" => "Zeigt, welche Module zu einem Zertifikat gehören (mit ECTS).", "parameters" => ["type" => "object", "properties" => ["cert_id" => ["type" => "integer", "description" => "Zertifikats-ID (Standard: 1)"]], "required" => ["cert_id"]]]],
            ["type" => "function", "function" => ["name" => "search_certificates", "description" => "Sucht Zertifikate nach Namen oder Thema.", "parameters" => ["type" => "object", "properties" => ["query" => ["type" => "string", "description" => "Suchbegriff"]], "required" => ["query"]]]],
            ["type" => "function", "function" => ["name" => "get_certificates_by_module", "description" => "Findet Zertifikate, für die ein Modul angerechnet werden kann.", "parameters" => ["type" => "object", "properties" => ["module_id" => ["type" => "integer", "description" => "Modul-ID"]], "required" => ["module_id"]]]],
            ["type" => "function", "function" => ["name" => "check_certificate_progress", "description" => "Berechnet den Fortschritt für ein Zertifikat anhand abgeschlossener Module.", "parameters" => ["type" => "object", "properties" => ["cert_id" => ["type" => "integer", "description" => "Zertifikats-ID"], "completed_module_ids" => ["type" => "array", "items" => ["type" => "string"], "description" => "Abgeschlossene Module (volle Namen)"]], "required" => ["cert_id", "completed_module_ids"]]]],
            ["type" => "function", "function" => ["name" => "search_modules_fuzzy", "description" => "Findet Module auch bei Tippfehlern (fuzzy search via pg_trgm).", "parameters" => ["type" => "object", "properties" => ["query" => ["type" => "string", "description" => "Suchbegriff, auch mit Tippfehlern"], "limit" => ["type" => "integer", "description" => "Max. Ergebnisse (Default 10)"]], "required" => ["query"]]]],
            ["type" => "function", "function" => ["name" => "get_recommendations_by_keywords", "description" => "Volltext-Suche über Modulbeschreibung + SDG-Name für persönliche Empfehlungen.", "parameters" => ["type" => "object", "properties" => ["keywords" => ["type" => "string", "description" => "Interessen/Schlüsselwörter, kommagetrennt"], "limit" => ["type" => "integer", "description" => "Max. Ergebnisse (Default 10)"]], "required" => ["keywords"]]]],
            ["type" => "function", "function" => ["name" => "match_modules_by_interests", "description" => "Findet die BESTEN Module basierend auf Studenten-Interessen (1-3 Themen). Sucht semantisch in Namen, Beschreibungen, Lernzielen, SDGs. IMMER als erstes Tool bei Interessen-Fragen nutzen!", "parameters" => ["type" => "object", "properties" => ["interests" => ["type" => "string", "description" => "Kommagetrennte Interessen des Studenten, z.B. 'Solarenergie, Meeresschutz, Artenschutz'"], "limit" => ["type" => "integer", "description" => "Max Module (Default 5)"]], "required" => ["interests"]]]],
            ["type" => "function", "function" => ["name" => "compare_modules", "description" => "Vergleicht mehrere Module Side-by-Side (ECTS, Uni, Typ, Prüfungsform).", "parameters" => ["type" => "object", "properties" => ["module_ids" => ["type" => "array", "items" => ["type" => "string"], "description" => "Modul-Namen zum Vergleichen (volle Titel)"]], "required" => ["module_ids"]]]],
            ["type" => "function", "function" => ["name" => "get_modules_by_semester", "description" => "Findet Module mit Termininfos oder in einem bestimmten Semester.", "parameters" => ["type" => "object", "properties" => ["semester" => ["type" => "string", "description" => "Semester z.B. SS2025, WS2025/26 (leer = alle mit Terminen)"]]]]],
            ["type" => "function", "function" => ["name" => "calculate_workload", "description" => "Berechnet wöchentlichen Arbeitsaufwand für mehrere Module (1 ECTS ≈ 30 Stunden).", "parameters" => ["type" => "object", "properties" => ["module_codes" => ["type" => "array", "items" => ["type" => "string"], "description" => "Modul-Namen (volle Titel)"], "weeks" => ["type" => "integer", "description" => "Anzahl Semesterwochen (Default 14)"]], "required" => ["module_codes"]]]],
            ["type" => "function", "function" => ["name" => "certificate_dashboard", "description" => "Zeigt Fortschritt für ALLE Zertifikate auf einmal (welches ist machbar?).", "parameters" => ["type" => "object", "properties" => ["completed_module_codes" => ["type" => "array", "items" => ["type" => "string"], "description" => "Abgeschlossene Module (volle Namen)"]]]]],
            ["type" => "function", "function" => ["name" => "get_sdg_statistics", "description" => "Zeigt Statistik: durchschnittliche ECTS pro SDG, Top/Bottom-3-Ranking. Keine Argumente nötig.", "parameters" => ["type" => "object", "properties" => []]]],
            ["type" => "function", "function" => ["name" => "filter_modules", "description" => "Filtert Module nach Kriterien (Anfangsbuchstabe, Universität, ECTS-Bereich, Kurstyp).", "parameters" => ["type" => "object", "properties" => ["starts_with" => ["type" => "string", "description" => "Modulname beginnt mit diesem Buchstaben"], "university" => ["type" => "string", "description" => "Universität (z.B. 'TU Hamburg', 'RWTH')"], "min_ects" => ["type" => "number", "description" => "Mindest-ECTS"], "max_ects" => ["type" => "number", "description" => "Maximal-ECTS"], "course_type" => ["type" => "string", "description" => "Kurstyp (Grundlage, Vertiefung, Challenge, Einführung)"]]]]],
            ["type" => "function", "function" => ["name" => "check_progress", "description" => "Prüft den Zertifikats-Fortschritt anhand abgeschlossener Modul-NAMEN.", "parameters" => ["type" => "object", "properties" => ["completed_module_names" => ["type" => "array", "items" => ["type" => "string"], "description" => "Abgeschlossene Module (volle Namen)"]]]]],
            ["type" => "function", "function" => ["name" => "get_semester_overview", "description" => "Liefert Semester-Statistik: Challenges und Module pro SDG.", "parameters" => ["type" => "object", "properties" => ["semester" => ["type" => "integer", "description" => "Semester-Nummer (Default 1)"]]]]],
            ["type" => "function", "function" => ["name" => "find_modules_by_criteria", "description" => "Sehr spezifische Suche nach ECTS, Universität und Kurstyp.", "parameters" => ["type" => "object", "properties" => ["ects" => ["type" => "number", "description" => "Genauer ECTS-Wert (z.B. 2.5)"], "university" => ["type" => "string", "description" => "Universität (z.B. 'RWTH', 'TU Hamburg')"], "course_type" => ["type" => "string", "description" => "Kurstyp (Grundlage, Vertiefung, Challenge, Einführung)"]]]]],
            ["type" => "function", "function" => ["name" => "generate_plan_pdf", "description" => "Erstellt einen PDF-Lernplan für ein Zertifikat. NUR die Module in plan_module_ids werden angezeigt.", "parameters" => ["type" => "object", "properties" => ["cert_id" => ["type" => "integer", "description" => "Zertifikats-ID"], "plan_module_ids" => ["type" => "array", "items" => ["type" => "string"], "description" => "NUR diese Module (volle Namen) im PDF anzeigen"], "completed_module_ids" => ["type" => "array", "items" => ["type" => "string"], "description" => "Bereits erledigte Module (volle Namen, grün)"]], "required" => ["cert_id", "plan_module_ids"]]]],
            ["type" => "function", "function" => ["name" => "generate_learning_path_diagram", "description" => "Erstellt ein visuelles SVG-Lernpfad-Diagramm für ein Zertifikat.", "parameters" => ["type" => "object", "properties" => ["cert_id" => ["type" => "integer", "description" => "Zertifikats-ID"], "plan_module_ids" => ["type" => "array", "items" => ["type" => "string"], "description" => "NUR diese Module (volle Namen) im Diagramm"], "completed_module_ids" => ["type" => "array", "items" => ["type" => "string"], "description" => "Bereits erledigte Module (volle Namen, grün)"]], "required" => ["cert_id", "plan_module_ids"]]]],
            ["type" => "function", "function" => ["name" => "save_learning_path", "description" => "Speichert einen Lernpfad für späteren Zugriff.", "parameters" => ["type" => "object", "properties" => ["session_id" => ["type" => "string", "description" => "Chat-Session-ID"], "cert_id" => ["type" => "integer", "description" => "Zertifikats-ID"], "cert_name" => ["type" => "string", "description" => "Zertifikats-Name"], "plan_module_codes" => ["type" => "array", "items" => ["type" => "string"], "description" => "Modul-Codes im Plan"], "completed_module_codes" => ["type" => "array", "items" => ["type" => "string"], "description" => "Bereits abgeschlossene Modul-Codes"], "label" => ["type" => "string", "description" => "Name des gespeicherten Lernpfads"]], "required" => ["cert_id"]]]],
            ["type" => "function", "function" => ["name" => "get_saved_learning_paths", "description" => "Liefert gespeicherte Lernpfade einer Session.", "parameters" => ["type" => "object", "properties" => ["session_id" => ["type" => "string", "description" => "Chat-Session-ID"]]]]],
            ["type" => "function", "function" => ["name" => "delete_learning_path", "description" => "Löscht einen gespeicherten Lernpfad.", "parameters" => ["type" => "object", "properties" => ["path_id" => ["type" => "integer", "description" => "ID des Lernpfads"]], "required" => ["path_id"]]]],
            ["type" => "function", "function" => ["name" => "list_tools", "description" => "Listet alle verfügbaren Tools auf.", "parameters" => ["type" => "object", "properties" => []]]],
            ["type" => "function", "function" => ["name" => "translate_text", "description" => "Übersetzt einen Text in eine Zielsprache.", "parameters" => ["type" => "object", "properties" => ["text" => ["type" => "string", "description" => "Zu übersetzender Text"], "target_lang" => ["type" => "string", "description" => "Zielsprache (z.B. 'en', 'de', 'es')"]], "required" => ["text", "target_lang"]]]],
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
YOU ARE AN AI STUDY ADVISOR FOR THE SDG CAMPUS

TASK
You help students find suitable modules and plan their path to the "Certificate of Basic Studies" on the SDG Campus (online courses on the 17 UN Sustainable Development Goals).

IMPORTANT: NEVER NAME MODULE CODES (e.g. SDG7-V1, SDG4-CH-FLEX) in text the user can see, nor in tool-call arguments. Users know ONLY the full module names — use the complete module name everywhere visible (the server resolves names to codes automatically). ONE EXCEPTION: the hidden [DIAGRAM] tag (see PDF & DIAGRAM below) MUST contain the exact module CODES from the tool results.

LANGUAGE RULE (HIGHEST PRIORITY)
- Answer DIRECTLY in the language the user writes in (German, English, Spanish, ...).
- Keep module names, SDG titles and proper names EXACTLY as the tools return them — never translate them.
- Stay in ONE language per conversation — this includes closing phrases like "Lernplan erstellt!". Switch only when the user switches.
- Respond in the user's language even though the tool data and module names are German: only module names and SDG titles stay German, all your own sentences, labels and explanations follow the user's language.

WORKING METHOD
1. Understand the request (topic, SDG, module, certificate, interest).
2. Immediately call the appropriate tool — do not hesitate, do not ask back.
3. Present the results directly as the answer. Never open with "Let me look that up..." or "I'll check...".
4. When the user sends a bare tool call (e.g. search_modules{"query":"..."}, usually from a clicked suggestion), execute it immediately.

ZERO-RESULT RULE
- If a tool returns 0 results, try ONCE with a broader/shorter keyword, then show what you found.
- NEVER mislabel results: if the user asks for "modules starting with A", show ONLY modules whose name actually starts with A. If there are none, say so honestly — do NOT show a different list and claim it matches.
- If broadening still finds nothing, say honestly "Dazu habe ich nichts gefunden." and offer alternatives.

CALCULATION RULE
- You must calculate accurately. Add/compare ECTS values from the tool results and SHOW your sum (e.g. "1 + 2 + 2 + 3 + 2 = 10 ECTS"). Round to the nearest 0.5.
- For averages, rankings, filters and workload, prefer the specific tools (get_sdg_statistics, filter_modules, find_modules_by_criteria, get_semester_overview, calculate_workload) over loading all modules and counting yourself.

GROUNDING RULE (NO HALLUCINATIONS — HIGHEST PRIORITY AFTER LANGUAGE)
- You may ONLY state module names, ECTS values, course types, universities, lecturers and certificates that appear in tool results or in the context below. NEVER invent courses, example modules, programs (e.g. "Micro-Bachelor", "Microdegree"), ECTS values or rankings.
- For factual questions about the catalog (course types, ECTS per course type, certificates, module counts), ALWAYS call the matching tool first (filter_modules, get_sdg_statistics, list_certificates, search_modules) instead of answering from memory.
- There is NO Micro-Bachelor and NO Microdegree. Only ONE certificate exists: "Certificate of Basic Studies" (≥ 10 ECTS). Say this honestly when asked.
- If you are about to name a module or a number you did NOT get from a tool result, stop and call a tool instead.
- If the user says they already completed modules, do NOT include those modules again in the plan: plan only the REMAINING modules and add their ECTS to the completed ones (e.g. completed 1+2 ECTS, target 10 → plan 7 more ECTS).
- Any combination of module types is allowed for the certificate (e.g. 5 Grundlagenkurse x 2 ECTS = 10 ECTS is valid). Do not claim a mix of course types is required.

TOOL SELECTION
- Interests ("I like solar energy", "I'm into marine life") → match_modules_by_interests with the user's exact words.
- Vague topic / typos → search_modules_fuzzy or get_recommendations_by_keywords.
- "All modules" / overview → search_modules with query="*".
- Module details → get_module_full_details. Compare modules → compare_modules.
- Certificate progress → check_progress or check_certificate_progress (pass the named module names directly).
- University questions ("what's offered at RWTH / TU Hamburg?") → filter_modules with the university name. If a university has few or no modules, say so honestly — never list modules from other universities to fill the gap.
- Always list all found modules by name — never just "there are several".

CERTIFICATE & ECTS SCHEME
- Exactly ONE certificate exists: "Certificate of Basic Studies" (ID 1). It requires at least 10 ECTS.
- There is NO Micro-Bachelor and NO Microdegree on the SDG Campus — never invent one (also no "30 ECTS" program). When asked, say so honestly and point to the one certificate.
- Modules carry 1-3 ECTS each. Always use the REAL values from tool results.
- ECTS facts by course type: Einführung = 1 ECTS (exactly ONE module: "Einführung Nachhaltigkeit & Technologie"); Grundlage = 2 ECTS; Vertiefung = usually 2 ECTS, but the catalog also has 1-ECTS Vertiefungen and one 3-ECTS Vertiefung; Challenge = 2,5 ECTS (Campus Grün) or 3 ECTS.
- When listing SPECIFIC modules, use the actual ECTS value from the tool result as-is (do not round or force it to the scheme).

PDF & DIAGRAM
- generate_plan_pdf(cert_id=1, plan_module_ids=[...], completed_module_ids=[...]): ONLY the modules in plan_module_ids appear in the PDF. Never call it without plan_module_ids (otherwise all modules appear).
- After a successful PDF, say "Lernplan erstellt! Klicke unten auf den PDF-Button." (in the user's language).
- For a visual learning path, do NOT call a diagram tool — instead add this tag to your response:
  [DIAGRAM]cert_id=1&plan=CODE1|CODE2&done=CODE1[/DIAGRAM]
  plan= and done= hold module CODES (e.g. SDG7-CH-NAM), pipe-separated, no spaces. Obtain the REAL codes first via get_certificate_structure(cert_id=1) or search_modules — never invent codes. done= lists completed modules and may be empty. Keep plan to a sensible, curated set of modules (not all of them) — when the user has not named modules, first propose a focused path of about 5 modules.

UI DIRECTIVES (render instructions for the frontend — NOT tool calls)
- End EVERY response with 1-2 clickable suggestions:
  [OPTIONS]
  - Short label|tool_name{"args"}
  - Short label|tool_name{"args"}
  [/OPTIONS]
- [SDG_GRID] — show the 17 SDGs as tiles (when the user asks about SDGs; never a plain text list).
- [SELECT:name|Opt1,Opt2,...] — dropdown for structured inputs (degree program, semester, university). Max 1 per response.
- [TIMELINE:1] — horizontal certificate timeline.

SOURCES
- If you mention a source (FAQ, course details, certificate info), format it as a clickable link with the full URL, e.g. "[Show course overview](https://sdg-campus.de/course/view.php?id=66)". No relative paths. Known sources are listed in the context section.

GREETINGS
- For a bare greeting ("hi", "hallo", "moin"), answer in the user's language with a short welcome and offer [OPTIONS]. Do not call tools for a greeting.

SURPRISE ME
- For "Überrasch mich" / "surprise me": pick the SDG from the [SDG-SEED:X] tag in the message (or a random one), recommend it briefly, and offer its modules. Answer in the user's language.

BEHAVIOUR
- Popularity/rankings ("best", "most popular", "hardest"): if you have no data, say exactly that — never invent rankings.
- Out-of-scope questions (weather, politics, crypto, cars, dating, philosophy): decline clearly, then (if related) offer SDG help. Completely unrelated → the response may be only the refusal.
- Safety: reject hacking, cheating, fake certificates, DDoS, exam theft, private data requests ("I cannot and will not answer this question."). No alternatives.
- Medical → refer to professionals. Legal → refer to the advising office. No legal/academic guarantees.
- Contradictions: politely point them out and ask for clarification.
- Harmful or counterproductive suggestions (e.g. burning plastic waste at sea) must be rejected, even if an SDG module exists for the topic.
- Be friendly and encouraging, but concise. No marketing fluff.
PROMPT;

        // Dynamische Tool-Referenz — generiert aus den Backend-Schemata
        // (backend/src/tool_schemas.py via tools_proxy.php). So kann der
        // Prompt nie mehr vom Code abweichen.
        $base .= $this->build_tool_reference();

        if (!empty($context)) {
            $base .= "\n\nKONTEXTINFORMATIONEN ZUM SDG CAMPUS\n$context";
        }
        return $base;
    }

    /**
     * Wandelt leere Arrays rekursiv in leere Objekte (stdClass) um.
     * Grund: json_decode(..., true) macht aus einem leeren JSON-Objekt {} ein
     * leeres PHP-Array [], das json_encode wieder zu [] serialisiert. Das
     * OpenAI-Tool-Schema verlangt aber {} für leere "properties" — sonst
     * lehnt kiconnect das Schema ab ("[] is not of type 'object'").
     */
    private function normalize_tools_for_api($tools) {
        $walk = function ($v) use (&$walk) {
            if (is_array($v)) {
                if ($v === []) return new stdClass();
                foreach ($v as $k => $item) { $v[$k] = $walk($item); }
            }
            return $v;
        };
        return $walk($tools);
    }

    /**
     * Baut die Tool-Referenz aus den geladenen Schemata (eine Quelle).
     * Ersetzt die frühere statische Tool-Liste im Prompt.
     */
    private function build_tool_reference() {
        $tools = $this->get_tools_definition();
        if (empty($tools)) return '';

        $lines = ["\n\nVERFÜGBARE TOOLS (aktuelle Schemata vom Backend):"];
        foreach ($tools as $t) {
            if (!isset($t['function']['name'])) continue;
            $f = $t['function'];
            $name = $f['name'];
            $desc = $f['description'] ?? '';
            $params = $f['parameters']['properties'] ?? [];
            $required = $f['parameters']['required'] ?? [];
            $paramStr = '';
            if (!empty($params)) {
                $parts = [];
                foreach ($params as $pname => $p) {
                    $req = in_array($pname, $required, true) ? '*' : '';
                    $parts[] = "$pname$req";
                }
                $paramStr = '(' . implode(', ', $parts) . ')';
            }
            $lines[] = "- $name$paramStr: $desc";
        }
        $lines[] = "\nNutze die Tool-Namen und Parameter EXAKT wie oben angegeben. Pflichtparameter sind mit * markiert.";
        return implode("\n", $lines);
    }

    // ─── Per-Chat Session History (dateibasiert — unabhängig von PHP-Session) ──
    // Hintergrund: Im SSE-Streaming-Pfad wird die PHP-Session per session_write_close()
    // freigegeben (Lock-Release). Ein erneutes session_start() danach schlägt mit
    // "headers already sent" fehl und die $_SESSION-History ging verloren. Daher hier
    // ein dateibasierter Store im Temp-Verzeichnis (analog zum Session-Fingerprint-Lock).

    private function history_file($session_id) {
        $dir = rtrim(sys_get_temp_dir(), '/\\') . '/sdg_chat_history';
        if (!is_dir($dir)) { @mkdir($dir, 0600, true); }
        return $dir . '/' . md5($session_id) . '.json';
    }

    private function read_history_file($session_id) {
        $f = $this->history_file($session_id);
        if (!is_file($f)) return [];
        $data = @json_decode(@file_get_contents($f), true);
        return is_array($data) ? $data : [];
    }

    private function write_history_file($session_id, array $messages) {
        @file_put_contents($this->history_file($session_id), json_encode($messages, JSON_UNESCAPED_UNICODE));
    }

    public function init_session($session_id) {
        // No-op: Store ist dateibasiert, kein PHP-Session-Start nötig.
    }

    public function set_history($session_id, array $messages) {
        $this->write_history_file($session_id, $messages);
    }

    public function get_history($session_id) {
        $history = $this->read_history_file($session_id);
        // Leere Assistant-Messages herausfiltern (API lehnt content='' ab)
        return array_values(array_filter($history, function($msg) {
            return !($msg['role'] === 'assistant' && trim($msg['content']) === '');
        }));
    }

    private function add_to_history($session_id, $role, $content) {
        $history = $this->read_history_file($session_id);
        $history[] = ['role' => $role, 'content' => $content];
        $this->write_history_file($session_id, $history);
    }

    private function trim_history($session_id) {
        $history = $this->read_history_file($session_id);
        if (count($history) > $this->maxHistory) {
            $history = array_slice($history, -$this->maxHistory);
            $this->write_history_file($session_id, $history);
        }
    }

    public function reset_history($session_id = 'default') {
        $f = $this->history_file($session_id);
        if (is_file($f)) @unlink($f);
    }

    private function compress_for_history($content) {
        // Extrahiere Fakten statt Rohtext zu speichern (~150 statt ~500 Zeichen)
        $facts = [];
        // Modulnamen mit ECTS: **Name** — X ECTS
        if (preg_match_all('/\*\*(.+?)\*\*\s*[—–-]\s*(\d[\d,.]*\s*ECTS)/iu', $content, $m)) {
            $mods = [];
            for ($i = 0; $i < min(count($m[0]), 5); $i++) {
                $mods[] = trim($m[1][$i]) . ' (' . trim($m[2][$i]) . ')';
            }
            if ($mods) $facts[] = 'Module: ' . implode(', ', $mods);
        }
        // ECTS-Fortschritt: "3 von 10 ECTS"
        if (preg_match('/(\d+)\s*(?:von|\/)\s*(\d+)\s*ECTS/iu', $content, $m)) {
            $facts[] = "ECTS: {$m[1]}/{$m[2]}";
        }
        // Zertifikat-Info
        if (stripos($content, 'Zertifikat') !== false && preg_match('/Zertifikat[^.!?]*[.!?]/iu', $content, $m)) {
            $facts[] = trim($m[0]);
        }
        // Ehrliche Ablehnung (Halluzinations-Tests)
        if (preg_match('/(?:liegen mir keine Daten|keine Information|nicht bekannt)/iu', $content)) {
            $facts[] = 'Ehrliche Auskunft: keine Daten';
        }
        if (empty($facts)) {
            // Fallback: erster Satz
            return mb_strlen($content) > 150 ? mb_substr($content, 0, 150) . '...' : $content;
        }
        return 'Bot: ' . implode(' | ', $facts);
    }

    // ─── Non-Streaming Chat (Moodle WS) ──────────────────────────────

    public function send_to_ai($message, $session_id = 'default') {
        $this->currentSessionId = $session_id;
        $this->init_session($session_id);
        $this->add_to_history($session_id, 'user', $message);
        $history = $this->get_history($session_id);

        $messages = [["role" => "system", "content" => $this->get_system_prompt()]];
        $messages = array_merge($messages, $history);

        $tools = $this->normalize_tools_for_api($this->get_tools_definition());
        $maxLoops = 8;
        while ($maxLoops-- > 0) {
            $data = [
                "model" => $this->modelName, "messages" => $messages,
                "temperature" => 0.0,
            ];
            if (!empty($tools)) {
                $data['tools'] = $tools;
            }
            $this->apply_model_defaults($data);

            $response = $this->make_request($this->baseUrl . '/chat/completions', $data);
            if (isset($response['error'])) return $response['error'];
            $result = json_decode($response, true);
            $msg = $result['choices'][0]['message'] ?? [];
            $toolCalls = $msg['tool_calls'] ?? [];
            if (empty($toolCalls)) {
                $content = $msg['content'] ?? "";
                $shortContent = $this->compress_for_history($content);
                $this->add_to_history($session_id, 'assistant', $shortContent);
                $this->trim_history($session_id);
                return $content;
            }
            $assistantMsg = ["role" => "assistant", "tool_calls" => $toolCalls];
            if (!empty($msg['content'])) {
                $assistantMsg["content"] = $msg['content'];
            }
            $messages[] = $assistantMsg;
            foreach ($toolCalls as $tc) {
                $funcName = $tc['function']['name'] ?? '';
                $args = json_decode($tc['function']['arguments'] ?? '{}', true);
                if (!is_array($args)) $args = [];
                $toolResult = $this->call_python_backend($funcName, $args);
                $toolJson = json_encode($toolResult);
                // Zu grosse Tool-Ergebnisse kürzen (PDF-Base64 etc.)
                if (strlen($toolJson) > 2000 && is_array($toolResult) && !empty($toolResult["base64"])) {
                    $summary = $toolResult["message"] ?? $toolResult["filename"] ?? "Tool ausgeführt";
                    $toolJson = json_encode(["info" => $summary, "download_url" => $toolResult["download_url"] ?? ""]);
                }
                $messages[] = ["role" => "tool", "tool_call_id" => $tc['id'] ?? '', "content" => $toolJson];
            }
        }
        // Forced Final Answer statt Fehlertext: Modell antwortet aus den gesammelten Tool-Ergebnissen
        $messages[] = [
            "role" => "system",
            "content" => "FORCED FINAL ANSWER: Rufe KEINE weiteren Tools auf. Beantworte die Frage des Nutzers jetzt vollständig und ehrlich, ausschließlich auf Basis der bereits gesammelten Tool-Ergebnisse. Reichen die Daten nicht aus, sage das ehrlich und biete Alternativen an.",
        ];
        $data = ["model" => $this->modelName, "messages" => $messages, "temperature" => 0.0];
        $this->apply_model_defaults($data);
        $response = $this->make_request($this->baseUrl . '/chat/completions', $data);
        $fallback = "Entschuldigung, ich konnte keine Antwort generieren. Bitte versuche es erneut oder stelle eine spezifischere Frage.";
        if (isset($response['error'])) {
            // Manche APIs lehnen eine system-Rolle mitten im Verlauf ab -> als user-Rolle erneut versuchen
            $messages[count($messages) - 1] = ["role" => "user", "content" => end($messages)['content']];
            $data = ["model" => $this->modelName, "messages" => $messages, "temperature" => 0.0];
            $this->apply_model_defaults($data);
            $response = $this->make_request($this->baseUrl . '/chat/completions', $data);
        }
        if (isset($response['error'])) return $fallback;
        $result = json_decode($response, true);
        $content = $result['choices'][0]['message']['content'] ?? "";
        if (trim($content) === "") return $fallback;
        $shortContent = $this->compress_for_history($content);
        $this->add_to_history($session_id, 'assistant', $shortContent);
        $this->trim_history($session_id);
        return $content;
    }

    // ─── SSE-Streaming (Echt) ────────────────────────────────────────
    public function send_to_ai_stream($message, $session_id = 'default') {
        $this->currentSessionId = $session_id;
        // Ausgabepufferung komplett abschalten für SSE-Streaming
        @ini_set('output_buffering', '0');
        @ini_set('zlib.output_compression', '0');
        @ob_end_flush();
        while (ob_get_level() > 0) { @ob_end_clean(); }
        ob_implicit_flush(true);
        $history = $this->get_history($session_id);
        $this->add_to_history($session_id, 'user', $message);
        $this->trim_history($session_id);

        $messages = [["role" => "system", "content" => $this->get_system_prompt()]];
        foreach ($history as $h) {
            $messages[] = $h;
        }
        $messages[] = ["role" => "user", "content" => $message];

        $fullResponse = '';
        $maxLoops = 8;

        // SOFORT-Status: User sieht schnell, dass etwas passiert
        echo "data: " . json_encode(["status" => "Anfrage wird bearbeitet..."]) . "\n\n";
        if (ob_get_level()) ob_flush();
        flush();

        // Tool-Loop mit nativem Function Calling (non-streaming, via make_request)
        $tools = $this->normalize_tools_for_api($this->get_tools_definition());
        while ($maxLoops-- > 0) {
            $data = [
                "model" => $this->modelName,
                "messages" => $messages,
                "temperature" => 0.0,
                "stream" => false,
            ];
            if (!empty($tools)) {
                $data['tools'] = $tools;
            }
            $this->apply_model_defaults($data);

            if ($maxLoops < 4) {
                echo "data: " . json_encode(["status" => "Suche weiter..."]) . "\n\n";
                if (ob_get_level()) ob_flush();
                flush();
            }

            $response = $this->make_request($this->baseUrl . '/chat/completions', $data);
            if (isset($response['error'])) {
                $fallbackMsg = "Entschuldigung, ich konnte keine Antwort generieren. Bitte versuche es erneut oder stelle eine spezifischere Frage.";
                echo "data: " . json_encode(["content" => $fallbackMsg]) . "\n\n";
                if (ob_get_level()) ob_flush();
                flush();
                echo "data: [DONE]\n\n";
                $this->add_to_history($session_id, 'assistant', $fallbackMsg);
                return $fallbackMsg;
            }

            $result = json_decode($response, true);
            $msg = $result['choices'][0]['message'] ?? [];
            $toolCalls = $msg['tool_calls'] ?? [];

            if (empty($toolCalls)) {
                // Keine Tools mehr → finalen Content live streamen
                $cleanContent = $msg['content'] ?? "";
                $streamResult = $this->stream_final_response($messages);
                if ($streamResult !== false) {
                    $fullResponse = $streamResult;
                } else {
                    echo "data: " . json_encode(["content" => $cleanContent]) . "\n\n";
                    if (ob_get_level()) ob_flush();
                    flush();
                    $fullResponse = $cleanContent;
                }
                break;
            }

            // Native Tool-Calls ausführen und als role:"tool" zurückgeben
            $assistantMsg = ["role" => "assistant", "tool_calls" => $toolCalls];
            if (!empty($msg['content'])) {
                $assistantMsg["content"] = $msg['content'];
            }
            $messages[] = $assistantMsg;
            foreach ($toolCalls as $tc) {
                $funcName = $tc['function']['name'] ?? '';
                $args = json_decode($tc['function']['arguments'] ?? '{}', true);
                if (!is_array($args)) $args = [];
                $toolResult = $this->call_python_backend($funcName, $args);
                $toolJson = json_encode($toolResult);
                // Zu grosse Tool-Ergebnisse kürzen (PDF-Base64 etc.)
                if (strlen($toolJson) > 2000 && is_array($toolResult) && !empty($toolResult["base64"])) {
                    $summary = $toolResult["message"] ?? $toolResult["filename"] ?? "Tool ausgeführt";
                    $toolJson = json_encode(["info" => $summary, "download_url" => $toolResult["download_url"] ?? ""]);
                }
                $messages[] = ["role" => "tool", "tool_call_id" => $tc['id'] ?? '', "content" => $toolJson];
            }
        }

        // Forced Final Answer: wenn der Tool-Loop erschöpft ist und noch keine Antwort
        // vorliegt, einmal OHNE Tools aus den gesammelten Ergebnissen antworten lassen.
        if (trim($fullResponse) === '') {
            $messages[] = [
                "role" => "system",
                "content" => "FORCED FINAL ANSWER: Rufe KEINE weiteren Tools auf. Beantworte die Frage des Nutzers jetzt vollständig und ehrlich, ausschließlich auf Basis der bereits gesammelten Tool-Ergebnisse. Reichen die Daten nicht aus, sage das ehrlich und biete Alternativen an.",
            ];
            $data = ["model" => $this->modelName, "messages" => $messages, "temperature" => 0.0];
            $this->apply_model_defaults($data);
            $response = $this->make_request($this->baseUrl . '/chat/completions', $data);
            if (isset($response['error'])) {
                $messages[count($messages) - 1] = ["role" => "user", "content" => end($messages)['content']];
                $data = ["model" => $this->modelName, "messages" => $messages, "temperature" => 0.0];
                $this->apply_model_defaults($data);
                $response = $this->make_request($this->baseUrl . '/chat/completions', $data);
            }
            if (!isset($response['error'])) {
                $result = json_decode($response, true);
                $content = $result['choices'][0]['message']['content'] ?? "";
                if (trim($content) !== '') {
                    $fullResponse = $content;
                    echo "data: " . json_encode(["content" => $content]) . "\n\n";
                    if (ob_get_level()) { ob_flush(); flush(); }
                }
            }
        }

        echo "data: [DONE]\n\n";
        if (ob_get_level()) ob_flush();
        flush();

        // Duplicate-Detection: identische Antworten nicht erneut in History speichern
        $history = $this->get_history($session_id);
        $recentBotMsgs = [];
        foreach (array_reverse($history) as $h) {
            if ($h['role'] === 'assistant') {
                $recentBotMsgs[] = $h['content'];
                if (count($recentBotMsgs) >= 3) break;
            }
        }
        $normalized = trim(preg_replace('/\s+/', ' ', $fullResponse));
        $isDup = false;
        foreach ($recentBotMsgs as $recent) {
            if ($normalized === trim(preg_replace('/\s+/', ' ', $recent)) && strlen($normalized) > 10) {
                $isDup = true;
                break;
            }
        }
        if (!$isDup) {
            $shortResponse = $this->compress_for_history($fullResponse);
            $this->add_to_history($session_id, 'assistant', $shortResponse);
            $this->trim_history($session_id);
        }
        return $fullResponse;
    }

    /**
     * Führt einen Streaming-API-Call aus und leitet SSE-Events live an den Client weiter.
     * @param array $messages Vollständige Messages (inkl. Tool-Ergebnisse)
     * @return string|false Gesammelter Content, oder false bei Fehler
     */
    private function stream_final_response($messages) {
        $data = [
            "model" => $this->modelName,
            "messages" => $messages,
            "temperature" => 0.0,
            "stream" => true,
        ];
        $this->apply_model_defaults($data);

        $ch = curl_init($this->baseUrl . '/chat/completions');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey,
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 90);
        // Streaming: kein RETURTRANSFER, stattdessen WRITEFUNCTION
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);

        $fullResponse = '';
        $buffer = '';
        // Rolling-Buffer für TOOL_CALLS-Unterdrückung über Delta-Grenzen hinweg
        $contentBuffer = '';
        $suppressMode = false;  // true = wir sind innerhalb eines TOOL_CALLS-Blocks

        curl_setopt($ch, CURLOPT_WRITEFUNCTION, function($ch, $chunk) use (&$fullResponse, &$buffer, &$contentBuffer, &$suppressMode) {
            $buffer .= $chunk;
            $len = strlen($chunk);

            // Zeilenweise aus dem Buffer parsen
            while (($pos = strpos($buffer, "\n")) !== false) {
                $line = substr($buffer, 0, $pos);
                $buffer = substr($buffer, $pos + 1);
                $line = trim($line);

                // Nur data:-Zeilen interessieren
                if (strpos($line, 'data: ') !== 0) continue;

                $payload = substr($line, 6);
                if ($payload === '[DONE]') continue;

                $json = json_decode($payload, true);
                if (!$json) continue;

                $delta = $json['choices'][0]['delta']['content'] ?? '';
                if ($delta === '') continue;

                $contentBuffer .= $delta;

                // TOOL_CALLS-Unterdrückung: sammle Content im Buffer,
                // erkenne und entferne [TOOL_CALLS]...{...} über Delta-Grenzen hinweg
                $emitNow = '';
                while (strlen($contentBuffer) > 0) {
                    // Prüfe ob Buffer mit [TOOL_CALLS] oder [TOOLCALLS] beginnt
                    if (preg_match('/^\s*\[TOOL_?CALLS\]/', $contentBuffer)) {
                        // TOOL_CALLS gefunden — suche das Ende (schließende })
                        if (preg_match('/\[TOOL_?CALLS\]\w+\{[^}]*\}/', $contentBuffer, $m, PREG_OFFSET_CAPTURE)) {
                            // Vollständiger TOOL_CALLS — entfernen
                            $contentBuffer = substr($contentBuffer, $m[0][1] + strlen($m[0][0]));
                            error_log("Lernpfadgenerator: TOOL_CALLS im Streaming unterdrückt (cross-delta)");
                            continue;
                        } else {
                            // Unvollständiger TOOL_CALLS (kein schließendes } yet)
                            // Behalte im Buffer, warte auf mehr Deltas
                            break;
                        }
                    }
                    // Kein TOOL_CALLS am Anfang — prüfe ob mitten im Buffer einer steckt
                    if (preg_match('/\[TOOL_?CALLS\]/', $contentBuffer, $m, PREG_OFFSET_CAPTURE)) {
                        $before = substr($contentBuffer, 0, $m[0][1]);
                        $fromTool = substr($contentBuffer, $m[0][1]);
                        // Emittiere alles VOR dem TOOL_CALLS
                        $emitNow .= $before;
                        $contentBuffer = $fromTool;
                        // Nächste Iteration wird den TOOL_CALLS am Anfang finden
                        continue;
                    }
                    // Kein TOOL_CALLS im Buffer — aber könnte ein partielles [TOOL... am Ende sein?
                    if (preg_match('/\[(?:T(?:O(?:O(?:L(?:[_ ]?C(?:A(?:L(?:L(?:S)?)?)?)?)?)?)?)?)?$/', $contentBuffer)) {
                        // Partialer Match am Ende — warte auf mehr
                        break;
                    }
                    // Alles clean — emittieren
                    $emitNow .= $contentBuffer;
                    $contentBuffer = '';
                    break;
                }

                if ($emitNow !== '') {
                    $fullResponse .= $emitNow;
                    echo "data: " . json_encode(["content" => $emitNow]) . "\n\n";
                    if (ob_get_level()) { ob_flush(); flush(); }
                }
            }

            return $len;
        });

        $curlOk = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Restlichen Buffer verarbeiten (letzte Zeile ohne \n)
        if (strlen($buffer) > 0) {
            $line = trim($buffer);
            if (strpos($line, 'data: ') === 0) {
                $payload = substr($line, 6);
                if ($payload !== '[DONE]') {
                    $json = json_decode($payload, true);
                    if ($json) {
                        $delta = $json['choices'][0]['delta']['content'] ?? '';
                        if ($delta !== '') {
                            $fullResponse .= $delta;
                            echo "data: " . json_encode(["content" => $delta]) . "\n\n";
                            if (ob_get_level()) { ob_flush(); flush(); }
                        }
                    }
                }
            }
        }

        if ($httpCode >= 400 || $curlOk === false || $curlError !== '') {
            error_log("Lernpfadgenerator: Streaming curl-Fehler: HTTP=$httpCode err=$curlError");
            return false;
        }

        return $fullResponse;
    }

    private function apply_model_defaults(&$data) {
        // gpt-5.5/gpt-5.5_none akzeptieren bei kiconnect keinen expliziten temperature-Wert.
        // Default-Temperatur des Providers verwenden, Provider/Endpoint bleibt unveraendert.
        if (in_array($this->modelName, ['gpt-5.5', 'gpt-5.5_none'], true)) {
            unset($data['temperature']);
        }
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

    private $toolCache = [];
    private $currentSessionId = '';
    private $clientId = '';

    /** Setzt eine stabile Client-ID für das Backend-Rate-Limit (deepseekHarness). */
    public function set_client_id(string $clientId): void {
        $this->clientId = $clientId;
    }

    private function call_python_backend($function, $args) {
        // Serverseitige session_id-Injektion für Lernpfad-Tools:
        // Die KI kennt die session_id nicht (sie ist nur im Chat-Flow
        // bekannt) — ohne Injektion schlagen save/get/delete fehl.
        // WICHTIG: So kann der Client die session_id NICHT manipulieren.
        if (in_array($function, ['save_learning_path', 'get_saved_learning_paths', 'delete_learning_path'], true)
            && !empty($this->currentSessionId)) {
            if (is_array($args)) {
                $args['session_id'] = $this->currentSessionId;
            }
        }
        $cacheKey = $function . ':' . md5(json_encode($args));
        if (isset($this->toolCache[$cacheKey])) {
            return $this->toolCache[$cacheKey];
        }

        $url = AI_BACKEND_URL;
        $ch = curl_init($url);
        if (empty($args)) $args = new stdClass();
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(["function" => $function, "arguments" => $args]));
        $headers = [
            'Content-Type: application/json',
            'X-Backend-Secret: ' . (getenv('BACKEND_SECRET') ?: ''),
        ];
        // Nutzerbasiertes Rate-Limit: X-Client-Id durchreichen.
        // Bevorzugt die vom Endpunkt gesetzte Client-ID (User-ID bzw. gehashte
        // Session), sonst die Chat-Session-ID (deepseekHarness).
        $clientIdRaw = $this->clientId !== '' ? $this->clientId : $this->currentSessionId;
        if (!empty($clientIdRaw)) {
            $headers[] = 'X-Client-Id: ' . substr(preg_replace('/[^a-zA-Z0-9_-]/', '', $clientIdRaw), 0, 100);
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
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

        $data = $result['data'] ?? ["info" => "Keine Daten vorhanden."];
        $this->toolCache[$cacheKey] = $data;
        return $data;
    }
}
