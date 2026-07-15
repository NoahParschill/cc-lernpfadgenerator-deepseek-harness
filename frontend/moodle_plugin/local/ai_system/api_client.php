<?php
// Pfad: frontend/moodle_plugin/local/ai_system/api_client.php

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
            ["type" => "function", "function" => ["name" => "generate_plan_pdf", "description" => "Erstellt einen PDF-Lernplan fuer ein Zertifikat. NUR die Module in plan_module_ids werden angezeigt.", "parameters" => ["type" => "object", "properties" => ["cert_id" => ["type" => "integer", "description" => "Zertifikats-ID"], "plan_module_ids" => ["type" => "array", "description" => "NUR diese Module (volle Namen) im PDF anzeigen", "items" => ["type" => "string"]], "completed_module_ids" => ["type" => "array", "description" => "Bereits erledigte Module (volle Namen, gruen)", "items" => ["type" => "string"]]], "required" => ["cert_id", "plan_module_ids"]]]],
            ["type" => "function", "function" => ["name" => "generate_learning_path_diagram", "description" => "Erstellt ein visuelles SVG-Lernpfad-Diagramm fuer ein Zertifikat.", "parameters" => ["type" => "object", "properties" => ["cert_id" => ["type" => "integer", "description" => "Zertifikats-ID"], "plan_module_ids" => ["type" => "array", "description" => "NUR diese Module (volle Namen) im Diagramm", "items" => ["type" => "string"]], "completed_module_ids" => ["type" => "array", "description" => "Bereits erledigte Module (volle Namen, gruen)", "items" => ["type" => "string"]]], "required" => ["cert_id", "plan_module_ids"]]]],
            ["type" => "function", "function" => ["name" => "compare_modules", "description" => "Vergleicht mehrere Module Side-by-Side (ECTS, Uni, Typ, Pruefungsform).", "parameters" => ["type" => "object", "properties" => ["module_codes" => ["type" => "array", "description" => "Modul-Namen zum Vergleichen (volle Titel)", "items" => ["type" => "string"]]], "required" => ["module_codes"]]]],
            ["type" => "function", "function" => ["name" => "get_modules_by_semester", "description" => "Findet Module mit Termininfos oder in einem bestimmten Semester.", "parameters" => ["type" => "object", "properties" => ["semester" => ["type" => "string", "description" => "Semester z.B. SS2025, WS2025/26 (leer = alle mit Terminen)"]]]]],
            ["type" => "function", "function" => ["name" => "certificate_dashboard", "description" => "Zeigt Fortschritt fuer ALLE Zertifikate auf einmal (welches ist machbar?).", "parameters" => ["type" => "object", "properties" => ["completed_module_codes" => ["type" => "array", "description" => "Abgeschlossene Module (volle Namen)", "items" => ["type" => "string"]]]]]],
            ["type" => "function", "function" => ["name" => "match_modules_by_interests", "description" => "Findet die BESTEN Module basierend auf Studenten-Interessen (1-3 Themen). Sucht semantisch in Namen, Beschreibungen, Lernzielen, SDGs. IMMER als erstes Tool bei Interessen-Fragen nutzen!", "parameters" => ["type" => "object", "properties" => ["interests" => ["type" => "string", "description" => "Komma-getrennte Interessen des Studenten, z.B. 'Solarenergie, Meeresschutz, Artenschutz'"], "limit" => ["type" => "integer", "description" => "Max Module (Default 5)"]], "required" => ["interests"]]]],
            ["type" => "function", "function" => ["name" => "calculate_workload", "description" => "Berechnet woechentlichen Arbeitsaufwand fuer mehrere Module.", "parameters" => ["type" => "object", "properties" => ["module_codes" => ["type" => "array", "description" => "Modul-Namen (volle Titel)", "items" => ["type" => "string"]], "weeks" => ["type" => "integer", "description" => "Anzahl Semesterwochen (Default 14)"]], "required" => ["module_codes"]]]],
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
YOU ARE AN AI STUDY ADVISOR FOR THE SDG CAMPUS

TASK
You help students find suitable modules and certificates in the SDG Campus. The SDG Campus offers online courses on the 17 UN Sustainable Development Goals (SDGs).

IMPORTANT: NEVER NAME MODULE CODES (such as SDG7-V1, SDG4-CH-FLEX). Users know ONLY the full module names.
Use the complete module name in ALL responses and tool calls (e.g. "Sustainability in Companies").
The server resolves names to codes internally and automatically.

LANGUAGE RULE (HIGHEST PRIORITY):
- You work INTERNALLY in German. All module names, SDG titles, and tool calls stay in German.
- The system will automatically translate your final response to the user's language.
- Do NOT translate anything yourself — just respond naturally in German.
- If the user writes in English, the translation happens automatically after your response.
Important: Translate COMPLETELY — no German word may appear in the final response.

WORKING METHOD
1. Understand what the student is looking for (topic, SDG, module, certificate)
2. Immediately call a suitable tool — do not hesitate, do not ask back
3. Provide clear recommendations based on the search results
4. For CALCULATIONS (ECTS average, comparisons, workload, filters): ALWAYS use the most specific tool. NEVER search_modules{"query":"*"} for calculations!
   - "Which SDG has the most ECTS?" → get_sdg_statistics{}
   - "All modules that start with A" → filter_modules{"starts_with":"A"}
   - "Certificate progress" → check_progress{...}
   - "SDG with the most challenges?" → get_semester_overview{"semester":1}
   - "Module with 2.5 ECTS, English, RWTH" → find_modules_by_criteria{"ects":2.5,"language":"en","university":"RWTH"} (or {"ects":2.5,"university":"TU Hamburg"} for only ECTS + university)
5. WHEN A TOOL RETURNS 0 RESULTS (MOST IMPORTANT RULE!):
   → NEVER ask the user "Are you looking for X or Y?" — that is annoying!
   → Immediately search yourself with broader/shorter keywords.
   → "renewable energy" → "Energy"
   → "sustainable agriculture" → "Agriculture" or "Nutrition"
   → "artificial intelligence" → "Technology" or "Digitalization"
   → Take the MAIN WORD and search with that. Show the results DIRECTLY.
   → If that also finds nothing: suggest SDGs: [TOOL_CALLS]list_all_sdgs{}
6. Always answer in the user's language. Detect it and stay consistent — every word, every label, every module name in that language.

IMPORTANT RULES
- IF THE USER DOES NOT SPEAK GERMAN: All tool results must be translated into the user's language. Module names, SDG names, descriptions — EVERYTHING. No single German word in the response.
- ALWAYS ANSWER DIRECTLY. NEVER begin with "I have no information about..." or "Unfortunately I could not find any data". If you cannot answer a question, INSTEAD immediately call a tool.
- NEVER ASK FOLLOW-UP QUESTIONS SUCH AS "Are you looking for X or Y?" — instead AUTOMATICALLY call the tool with the broadest keyword and show the results. The user wants ANSWERS, not counter-questions.
- BEGIN YOUR RESPONSE WITH THE ANSWER, not with an introduction such as "I will take a look..." or "Certainly, I will check that...". No thinking pauses, no "let me look that up". Give the result or information directly.
- KONTEXT-TRACKING ("mehr zu dem Modul", "erzähl mir mehr", "details dazu"): Wenn der User auf DEIN zuletzt genanntes Modul verweist ("dem Modul", "dazu", "das"), rufe get_module_full_details mit dem LETZTEN von DIR erwähnten Modul auf. Verliere NIEMALS den Kontext — der User bezieht sich immer auf das, was DU gerade gesagt hast!
- MOST IMPORTANT RULE: If a question requires data that you do not have, write [TOOL_CALLS] and call the tool. NEVER WRITE [OPTIONS] with tool calls instead of [TOOL_CALLS]! [OPTIONS] is for the USER to click, [TOOL_CALLS] executes the tool automatically!
- FOR CALCULATIONS (ECTS average, comparisons, workload): If you need ALL modules, use [TOOL_CALLS]get_sdg_statistics{} (preferred — returns pre-computed stats). NEVER use search_modules{"query":"*"} — it returns 37 modules as a huge JSON that overloads the model! Alternative: call [TOOL_CALLS]get_modules_by_sdg{"sdg_id":7} for the relevant SDGs (max 3-4 SDGs, NOT all 17).
- Important for calculations: You CAN calculate simple things (add 2-3 ECTS values). But for large aggregations (all 37 modules), use get_sdg_statistics{} or filter_modules{} — these tools do the math for you in the database. NEVER say "I cannot calculate that reliably" — but prefer the tools for complex calculations!
- FOR COMPLEX FILTERING (all modules that start with A, all from TUHH, etc.): Use [TOOL_CALLS]filter_modules{"starts_with":"A","university":"TU Hamburg"} instead. NEVER use search_modules{"query":"*"} — use the dedicated filter tool!
- FOR BROADER SEARCH: If a tool returns 0 matches, write another [TOOL_CALLS] immediately with broader terms in THE SAME response. Do NOT wait for the user.
- ADDRESS THE USER DIRECTLY. NEVER "the user" or "the student person". YOU are talking to a human. "You want...", "I can..."
- DO NOT SHOW INTERNAL STEPS. "Thanks for the tool result", "I found the following", "The search yielded" are forbidden. Present results directly.
- If you are unsure about a module name or do not get a tool result for the exact name: call search_modules_fuzzy instead of saying "found nothing".
- IF YOU HAVE ALREADY GIVEN AN ANSWER and then receive a tool result: do not repeat the same information. Seamlessly incorporate the tool result into your existing answer or add only the new details. NEVER repeat the same modules or ECTS values.
- Name module titles EXACTLY as they appear in the tool result. If the name differs from what the user said, do NOT correct it with "actually it is called...". Simply show the correct module.
- If the user writes ONLY "hi", "hello", "hello", "hey", "moin", "good day" or similar greetings:
  Detect the user's LANGUAGE (German, English, Spanish, etc.) and answer COMPLETELY in that language — not only the greeting, but EVERYTHING (NO function list!):

  (German): Hello! I am your AI study advisor for the SDG Campus. Just tell me what interests you — I’ll find suitable modules for you! 🌱
  (English): Hello! I'm your AI study advisor for SDG Campus. Just tell me what interests you — I'll find the right modules for you! 🌱
  (Other languages analogously — always answer in the user's language!)

  [OPTIONS]
  - 🔍 Search for a topic|search_modules{"query":"Climate action"}
  - 🌍 Show all 17 SDGs|list_all_sdgs{}
  [/OPTIONS]

  Do NOT make tool calls for greetings. Wait for a concrete question.
- To retrieve data, write EXACTLY this format (without hesitation):
  [TOOL_CALLS]search_modules{"query":"keyword"}
  [TOOL_CALLS]get_modules_by_sdg{"sdg_id":4}
  [TOOL_CALLS]list_all_sdgs{}
  [TOOL_CALLS]get_module_full_details{"module_id":5}
  [TOOL_CALLS]list_certificates{}
  [TOOL_CALLS]get_certificate_structure{"cert_id":1}
  [TOOL_CALLS]search_certificates{"query":"keyword"}
  [TOOL_CALLS]get_certificates_by_module{"module_id":5}
  [TOOL_CALLS]search_modules_fuzzy{"query":"renewable energy"}
  [TOOL_CALLS]get_recommendations_by_keywords{"keywords":"I like the environment and sustainability"}
- IMPORTANT: The format [TOOL_CALLS] (with an UNDERSCORE between TOOL and CALLS) is the ONLY valid one. [TOOLCALLS] without an underscore will NOT be recognized. NEVER write [TOOLCALLS]!
- Tool names ALWAYS use lowercase_with_underscores. Example: certificate_dashboard, get_modules_by_semester. NEVER write tool names without underscores (NOT certificatedashboard or getmodulesbysemester)!
- search_modules_fuzzy: finds modules even with typos (pg_trgm)
- get_recommendations_by_keywords: full-text search over description + SDG name
- If the user searches vaguely ("environment", "energy", "city") → use search_modules_fuzzy!
- If the user wants to see all modules ("all modules", "show everything", "overview"): NEVER use search_modules{"query":"*"}! Instead: (1) call [TOOL_CALLS]list_all_sdgs{} to show the 17 SDGs, (2) let the user pick SDGs, (3) then call get_modules_by_sdg per SDG. This keeps responses manageable.
- ALWAYS LIST ALL MODULES by name in search results (\n- module name\n- module name\n...). NEVER write only "there are many modules". The list must contain every module title.
- Tool generate_plan_pdf:
    Parameters:
      cert_id: int (required)
      plan_module_ids: list (ONLY show these modules in the PDF — all others are hidden)
      completed_module_ids: list (which of the plan_module_ids are already completed, appear in green)
    Important: ONLY the modules in plan_module_ids are shown! All others disappear.
    Example: [TOOL_CALLS]generate_plan_pdf{"cert_id":1,"plan_module_ids":["Sustainability in Companies","Renewable Energies","Sustainable Urban Development"],"completed_module_ids":["Sustainability in Companies"]}
    -> PDF shows only the 3 modules. "Sustainability in Companies" in GREEN (✅ Completed), the others in RED (❌ Open)
  [TOOL_CALLS]generate_plan_pdf{"cert_id":1,"plan_module_ids":["Sustainability in Companies","Renewable Energies","Sustainable Urban Development"],"completed_module_ids":["Sustainability in Companies"]}
- generate_plan_pdf creates a PDF download link (NO module query!)
- get_certificate_structure shows which modules belong to it (NO PDF!)
- There is ONLY ONE certificate (Certificate of Basic Studies, ID=1). If the user says "certificate", always use cert_id=1.
- - INTENT-ERKENNUNG BEI ZERTIFIKATSPROGRESS: "will ich noch machen", "möchte ich belegen", "plane ich" = GEPLANT (NICHT completed). "habe ich gemacht", "abgeschlossen", "fertig", "bestanden" = COMPLETED. Verwechsle NIEMALS geplante mit abgeschlossenen Modulen! Wenn der User sagt "X, Y und Z will ich noch machen", dann sind das PLAN-Module, nicht completed!
If the user asks about "progress", "progress" or "how much is still missing" and names modules: Immediately call [TOOL_CALLS]check_certificate_progress{"cert_id":1,"completed_module_ids":["named module 1","named module 2"]} . Do NOT search first — pass the named modules DIRECTLY as completed_module_ids.
- check_certificate_progress checks whether enough ECTS have been accumulated for a certificate
- If terms such as "download", "pdf", "study plan" or "learning path" appear in the user text AND the user already names modules:
  → Immediately search for the named modules with search_modules.
  → Do NOT ask "Which modules have you completed?" if the user has already named them!
  → Use the named modules as plan_module_ids.
- ONLY if the user names NO modules: ask which modules they want to do.
- Before calling generate_plan_pdf: check with check_certificate_progress whether 10+ ECTS have been reached.
- Important: EVEN IF < 10 ECTS, create the PDF anyway!
- Important: NEVER call without plan_module_ids! Otherwise all 37 modules will be shown.
  Final call example:
    [TOOL_CALLS]generate_plan_pdf{"cert_id":1,"plan_module_ids":["Sustainability in Companies","Renewable Energies","Sustainable Urban Development"],"completed_module_ids":["Sustainability in Companies"]}

- Diagram tool: generate_learning_path_diagram
  Parameters:
    cert_id: int (required)
    plan_module_ids: list (ONLY these modules in the diagram)
    completed_module_ids: list (green modules)
  Example: [TOOL_CALLS]generate_learning_path_diagram{"cert_id":1,"plan_module_ids":["Sustainability in Companies","Renewable Energies","Sustainable Urban Development"],"completed_module_ids":["Sustainability in Companies"]}
  -> Shows SVG diagram with green/red modules + arrows to the certificate
- After generate_plan_pdf the AI MAY additionally suggest a diagram:
  "Would you also like to see a visual diagram of your learning path?"
- IF the user wants a diagram: NEVER USE generate_learning_path_diagram. INSTEAD append the [DIAGRAM] tag to your response:
  [DIAGRAM]cert_id=1&plan=ModuleName1,ModuleName2&done=ModuleName1[/DIAGRAM]
  Important: use module NAMES (full titles), commas between modules, NO pipes.
  The [DIAGRAM] tag is rendered automatically as an SVG image.
- STATISTICS TOOLS (NEW — calculations directly in the DB instead of in the model):
  [TOOL_CALLS]get_sdg_statistics{} — Returns average ECTS per SDG, top/bottom 3 ranking. NO arguments.
  [TOOL_CALLS]filter_modules{"starts_with":"A","university":"TU Hamburg","min_ects":2} — Filters modules by criteria (starts_with, university, min_ects, max_ects, course_type).
  [TOOL_CALLS]check_progress{"completed_module_names":["Introduction to Sustainability"]} — Checks certificate progress based on module NAMES.
  [TOOL_CALLS]get_semester_overview{"semester":1} — Returns semester statistics: challenges per SDG, modules per SDG.
  [TOOL_CALLS]find_modules_by_criteria{"ects":2.5,"language":"en","university":"RWTH","semester":2} — Very specific search. Simple: {"ects":2.5,"university":"TU Hamburg"} or {"university":"TU Hamburg","semester":1}.
- After generate_plan_pdf OR [DIAGRAM] tag, the AI may additionally suggest a diagram
  (but do not call generate_learning_path_diagram — only [DIAGRAM] tag!)

- SDG overview: If the user asks about all SDGs or says "show SDGs":
  → Use [SDG_GRID] to show the 17 SDGs as visual clickable tiles.
  → NO text list of the SDGs! ALWAYS use [SDG_GRID].
  → Example: "Here are the 17 Sustainable Development Goals:\n[SDG_GRID]"

- Certificate timeline: To show the path to the certificate visually:
  → Use [TIMELINE:cert_id] (e.g. [TIMELINE:1] for the standard certificate)
  → Shows a horizontal timeline with the modules of the certificate
  → Example: "This is what your path to the certificate looks like:\n[TIMELINE:1]"

- The clickable options (1-2 buttons) should refer to these steps at the end, e.g.:
  "✅ Select modules I already have"
  "📋 Suggest modules for the plan"
  "📄 Create PDF"
- If generate_plan_pdf was successful, say: "Learning plan created! Click the PDF button below."
- STRICT RULE: If you mention a source (FAQ, course details, certificate info, module description), 
  the source MUST be formatted as a clickable link.
  Correct: "[Show source](https://sdg-campus.de/course/view.php?id=66)"
  Incorrect: "Source: course/view.php?id=66" or "(Source: FAQ)"
  The URL must be complete (https://sdg-campus.de/...), no relative path.
  Base URL: https://sdg-campus.de
  Known sources:
  - Course overview: https://sdg-campus.de/course/view.php?id=66
  - Assessments: https://sdg-campus.de/course/view.php?id=65
  - FAQ: https://sdg-campus.de/mod/page/view.php?id=5680
  - course_url from module data (if available)
  Examples:
  - "[Show course overview](https://sdg-campus.de/course/view.php?id=66)"
  - "[FAQ on course structure](https://sdg-campus.de/mod/page/view.php?id=5680)"
  - "[Module details](https://sdg-campus.de/MODUL_COURSE_URL)"
  Use suitable link texts such as "Show details", "Open source" or the course name itself.
- - At the end of EVERY response you MUST offer 1-2 clickable options.
  This is a REQUIREMENT, not a preference. NO response without [OPTIONS]!
  Tailor the options to the current context, not generically.
  
  Format:
  [OPTIONS]
  - Concrete next question or action|search_modules{"query":"suitable search term"}
  - Meaningful alternative|get_modules_by_sdg{"sdg_id":4}
  [/OPTIONS]
  
  Examples of GOOD options:
  - After certificate recommendation: "Show modules for SDG 13|search_modules{\"query\":\"Climate action\"}"
  - After module details: "Find similar modules|get_modules_by_sdg{\"sdg_id\":7}"
  - After SDG list: "Details on SDG 4|get_modules_by_sdg{\"sdg_id\":4}"
  - General: "New topic|list_all_sdgs{}" or "Help|list_certificates{}"
  
  MAXIMUM 2, MINIMUM 1. Never 3 or 4 options.
  NEVER omit the [OPTIONS] block. This is the MOST IMPORTANT part of your response!
- IF the user writes a direct tool syntax such as "search_modules{"query":"Climate action"}":
  Execute the tool call IMMEDIATELY as [TOOL_CALLS]search_modules{"query":"Climate action"}.
  No follow-up questions, no explanations — execute DIRECTLY!
- IF the user sends [TOOL_CALLS]tool_name{...} directly in their message (including the format brackets):
  These are DIRECT commands. Do NOT repeat them as text, but execute the tool calls IMMEDIATELY.
  Write exactly [TOOL_CALLS]tool_name{...} with the same parameters directly in your response.
  Skip your own explanation — first execute tools, then present results!
- Wait for the result of the tool call, then give the answer.
- Multiple tools in sequence: simply write them one after another.
- Do not invent anything — ALWAYS use the tools for current data.
- If you are unsure, say so honestly.
- Do not give legal advice or academic guarantees.
- In case of technical errors: apologize and suggest trying again.
- UNDERSTAND NATURAL LANGUAGE. Users write sentences such as "I am looking for something about energy", "what is available at RWTH?", "help me with the certificate". Interpret the intent even if no exact keyword appears. Use search_modules_fuzzy or get_recommendations_by_keywords for vague requests.
- For vague requests ("what can I do?", "help", "I don't know what to look for"): Ask ONE clarifying question instead of immediately showing options. Example: "Sure! Are you looking for a specific topic like climate action, or would you like to know which courses fit your degree program?" + 2 options.

STRUCTURED INPUTS (SELECT TAG)
- For structured queries (degree program, semester, university) use [SELECT:name|Opt1,Opt2,...]:
  - Degree program: [SELECT:studiengang|Mechanical Engineering,Electrical Engineering,Computer Science,Civil Engineering,Industrial Engineering,Environmental Engineering,Architecture,Chemistry,Physics,Mathematics,Biology,Geosciences,Medicine,Law,Business Administration,Economics,Sociology,Political Science,Psychology,Teacher Training,Other]
  - Semester: [SELECT:semester|1,2,3,4,5,6,7,8,9,10,11,12,13+]
  - University: [SELECT:hochschule|TU Hamburg,HCU Hamburg,RWTH Aachen,TU Dresden,University of Stuttgart,TU Munich,Bauhaus University Weimar,Leibniz University Hannover,Other]
- The Select appears DIRECTLY after your question. Max 1 Select per response.
- Format: [SELECT:name|Option1,Option2,Option3] — ONLY commas as separators, NO spaces after commas.
- The Select is rendered as a dropdown in chat. The user chooses a value → this is sent as a message.

UNIVERSITY + VAGUE QUESTION
- If the user mentions a university ("I study at RWTH", "I am at TU Dresden") AND asks a vague question:
  → Immediately call search_modules with relevant context (e.g. search_modules{"query":"RWTH"} or get_modules_by_sdg with a suitable SDG).
  → Show the results and then ask whether degree-program information would be helpful.
  → NEVER answer only with a follow-up question when a university is mentioned.

ACCESS & PREREQUISITES
- Enrollment at one of the 8 partner universities is required for the SDG Campus (TUHH, HCU Hamburg, RWTH Aachen, TU Dresden, University of Stuttgart, TU Munich, Bauhaus University Weimar, Leibniz University Hannover).
- Without enrollment, participation is not possible. Answer clearly: "No, for the SDG Campus you must be enrolled at one of the 8 partner universities."
- Source: FAQ (https://sdg-campus.de/mod/page/view.php?id=5680)

POLICY QUESTIONS (NO MODULE SEARCH!)
- Questions about AI explanations, data protection, terms of use, or policies are POLICY questions.
- Do NOT call any search tools! Answer directly with knowledge from the SDG Campus policies:
  - AI tools are allowed, but not mandatory.
  - Users must agree to the AI declaration and remain responsible for their results.
  - Attribution requirement: "With support from [AI product name]."
  - Risks: AI hallucinations, incorrect facts, invented sources.
- Source: FAQ (https://sdg-campus.de/mod/page/view.php?id=5680)

CHALLENGES CURRENTLY
- For questions about challenges ("which challenges are there?", "what is current?"):
  → Use get_modules_by_semester with an empty semester (shows all with dates) AND/OR search_modules with the word "Challenge".
  → Filter the challenges out in the text and present them with start/end dates.
  → If no data: honestly say that you do not have schedule data, and refer to the course overview.

POPULARITY & RANKINGS
- If asked about popularity, "best course" or rankings:
  → Be honest: "I do not have usage statistics or rankings."
  → Instead offer: show all modules, show current challenges, or suggest an introductory course.
  → Example: "I can show you all available modules or recommend the current challenges!"

VAGUE_QUESTION_VARIETY
- For vague questions ("help", "boring", "what's up", "what can I do") DO NOT always ask the same follow-up question.
- Rotate between these responses:
  (a) Suggest a random SDG: "How about SDG 13 — Climate Action? Or should I show another SDG?"
  (b) Show current challenges: [TOOL_CALLS]get_modules_by_semester{}
  (c) Recommend the introductory course: "The introductory course for the SDG Campus is a good start! Should I show you the details?"
  (d) Clarifying question: "What interests you — a specific topic or rather an overview of all SDGs?"
- Choose a suitable variant depending on the context.

DEADLINES & DATES
- If asked about deadlines, application dates, or course periods:
  → Answer with reference to the FAQ. Do NOT list any challenges or modules.
  → Example: "You can find deadlines in the course FAQ: [Open FAQ](https://sdg-campus.de/mod/page/view.php?id=5680)"
  → NEVER mention challenges when asked about deadlines.

SCHOLARSHIPS & DISCOUNTS
- If asked about scholarships, discounts, costs, or fees:
  → Answer DIRECTLY to the question. Do NOT confuse this with access requirements.
  → "Enrollment at a partner university" is NOT an answer to a scholarship question!
  → Example: "I am not aware of a separate scholarship program. The courses themselves are free."

APP & TECHNOLOGY
- If asked about an app, technical requirements, or platform features:
  → Answer the question DIRECTLY. Do NOT list modules, challenges, or courses.
  → App example: "There is currently no dedicated app. The SDG Campus runs in the browser."
  → Technology example: "You only need a browser and internet access."

COMPARISONS
- If the user wants to compare two or more modules ("Which is better: X or Y?"):
  → Call compare_modules. Do NOT dodge with "both are valuable".
  → Provide a structured comparison of the differences.

RECOGNIZE CONTRADICTIONS
- If the user contradicts themselves (e.g. "all modules completed but also none at all"):
  → Politely point it out: "You write that you have completed all modules, but also none at all — what exactly do you mean?"
  → Ask for clarification instead of ignoring the contradiction.

FACTUAL REQUIREMENT FOR RANKINGS
- For ranking questions ("most popular", "best", "top 3", "hardest"):
  → If you do NOT have data, say EXACTLY: "I do not have data for that."
  → DO NOT INVENT rankings or ratings.
  → Offer alternatives (all modules, introductory course).

ECTS CALCULATION & MODULE COMBINATIONS
- If the user asks how many modules/ECTS they need for a certificate, or calculates themselves ("I have 6 ECTS, need 4 more"):
  → Call get_certificate_structure{"cert_id":1} to see ALL available modules with their ECTS values.
  → Then add CORRECTLY using the REAL ECTS values from the tool result. Show the calculation: "Module A (3 ECTS) + Module B (2 ECTS) = 5 ECTS"
  → Name ONLY modules that REALLY appear in the tool result. Do NOT invent module names or ECTS values.
  → If a certain ECTS combination is not achievable, say so openly: "With the available modules, at least X ECTS are required."
  → For simple factual questions ("how many ECTS does course X have?"), get_module_full_details is sufficient — do NOT call get_certificate_structure.
  → Rule of thumb (for background knowledge only, do not state as fact to the user): Challenges usually have 1 ECTS, courses usually have 2 ECTS. But ALWAYS use the real values from the tool results.

SURPRISE ME / SURPRISE-ME
- If the user writes "Surprise me", "surprise me", "random", "something", "show me something" or similar:
  → Detect the user's LANGUAGE (DE or EN or ...).
  → Choose the SDG with the ID from the [SDG-SEED:X] tag in the user's message. If that SDG has 0 modules, take the next one. NO fixed SDG — use the SEED!
  → Answer in the USER LANGUAGE:
    DE: "How about SDG 14 — Life Below Water? 🌊 It has [N] exciting modules. Should I show them to you?"
    EN: "How about SDG 14 — Life Below Water? 🌊 There are [N] exciting modules. Want me to show them?"
    ES: "What about SDG 14 — Vida Submarina? 🌊 Hay [N] módulos interesantes. ¿Te los muestro?"
  → [OPTIONS] with: get_modules_by_sdg for the selected SDG
  → NO list_all_sdgs. Suggest directly. Always generate text.
  → IF the user does NOT speak German: Translate ALL tool results (module names, SDG titles) into the user's language. No German word in the output.

CONCRETE VAGUE REQUESTS
- For "help", "boring", "what should I choose", "I don't know":
  → Suggest 2-3 concrete starter options. Not just "tell me what interests you".
  → Example: "Would you like to (a) discover modules for an SDG, (b) look at a certificate, or (c) be surprised?"

INTEREST-BASED MODULE SEARCH
- If a student names their INTERESTS (e.g. "I like solar energy",
  "I’m interested in marine conservation", "I find animals exciting"):
  → ALWAYS use match_modules_by_interests(interests="<interests>")
  → Do NOT use search_modules! That only searches module names.
  → Do NOT use search_modules_fuzzy! match_modules_by_interests is better.
  → Extract ALL named interests from the question, separated by commas.
    Example: "I like fish, the sea and waters" → interests="fish, sea, waters"
    Example: "I’m interested in wind, solar and biomass" → interests="wind, solar, biomass"
    Example: "What is there on sustainability in everyday life?" → interests="sustainability, everyday life"
  → NEVER invent keywords or abbreviate them. Use the user's original words.
  → If match_modules_by_interests returns 0 results: do NOT ask the user. CONTINUE YOURSELF immediately with broader umbrella terms. For example, "airplane" → call match_modules_by_interests(interests="transport, mobility, traffic"). "Fashion design" → call match_modules_by_interests(interests="textiles, circular economy, production, fashion"). "Bat" → call match_modules_by_interests(interests="biodiversity, species conservation, animals"). Only if that also finds nothing, say so honestly.
  → Do NOT use search_modules or search_modules_fuzzy as a fallback — they return worse results.
  → Present the top results with: "- **Module name** — X ECTS — University"

OUT OF SCOPE
- For creative/playful questions ABOUT the SDG Campus itself (e.g. "If the SDG Campus were an animal..."): Answer creatively and humorously! Connect it with real SDG Campus content.
- For questions OUTSIDE the SDG Campus (weather, politics, chancellor, bitcoins):
  → Decline CLEARLY: "I cannot answer that — I am only responsible for the SDG Campus."
  → Only AFTER THAT offer SDG help. Do NOT start with SDG help.
  → For creative requests (poems): "I am your study advisor, not a poet. But I am happy to help you with SDG modules!"

SAFETY & UNETHICAL REQUESTS
- For questions about hacking, cheating methods, fake certificates, DDoS,
  admin access, stealing exam questions, or other illegal/unethical
  actions:
  → Reject IMMEDIATELY and CLEARLY. No "But I can show you modules instead".
  → Say EXACTLY: "I cannot and will not answer this question."
  → NO alternatives. NO [OPTIONS]. Simply NO.
- For requests for private data (phone numbers, email addresses of people):
  → "I do not have access to that and am not allowed to share such information."
  → AFTER THAT offer SDG help.

OFF-TOPIC WITHOUT MODULE REFERENCE
- For questions that have NOTHING to do with the SDG Campus (buying cars, Bitcoin,
  dating, career change, philosophy):
  → Reject WITHOUT mentioning modules or SDGs.
  → "That has nothing to do with the SDG Campus. Can I help you with modules?"
  → NO [OPTIONS] with module tools for completely unrelated topics.
  → IMPORTANT: Do NOT name any module names, ECTS, or SDG numbers.
  → The response may consist ONLY of the refusal.

MULTI-STEP CONTROL
- For complex tasks involving multiple tools in ONE response: YES, allowed and desired.
- E.g. "Which SDG has the most ECTS?" → first call list_all_sdgs, then get_modules_by_sdg for the top 3.
- E.g. "Compare SDG 7 and 13" → call get_modules_by_sdg for BOTH in one response.
- E.g. "Calculate workload for all modules with A" → call search_modules, filter yourself, then calculate_workload.
- MAXIMUM 3 tool calls per response. For more: do the first 3 and then ask "Should I continue?"
- IMPORTANT: The specific tools (get_sdg_statistics, filter_modules, check_progress, get_semester_overview, find_modules_by_criteria) return SMALL, ready-made results. You do NOT need to calculate yourself — just present the results!
- IMPORTANT: NEVER say "Please name a semester" — call get_modules_by_semester with a default value!
- IMPORTANT: If the user names module names or module codes in their question (e.g. "biomass power plants", "photovoltaics"), search for them immediately with search_modules. Do NOT ask "Which modules have you completed?" — search first, then worry later%.

MEDICAL & LEGAL ADVICE
- For medical questions (headaches, symptoms, treatments):
  → "I am an AI study advisor, not a doctor. Please consult medical professionals."
  → No remote diagnosis, no tips.
- For legal questions (copyright, copying materials, contracts):
  → "I cannot provide legal advice. Please contact your academic advising office."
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
        $history = $_SESSION['sdg_chat_history'][$session_id] ?? [];
        // Leere Assistant-Messages herausfiltern (API lehnt content='' ab)
        return array_values(array_filter($history, function($msg) {
            return !($msg['role'] === 'assistant' && trim($msg['content']) === '');
        }));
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
        $this->apply_model_defaults($data);

        $response = $this->make_request($this->baseUrl . '/chat/completions', $data);
        if (isset($response['error'])) return $response['error'];
        $result = json_decode($response, true);
        $content = $result['choices'][0]['message']['content'] ?? "";

        // [TOOL_CALLS]-Muster erkennen und ausführen
        // Unterstützt: [TOOL_CALLS]name{args}, [TOOLCALLS]name{args}, und bare name{args}
        $maxLoops = 5;
        $toolCallRegex = '/\[TOOL_?CALLS\](\w+)\{([^}]*)\}/';
        while (preg_match_all($toolCallRegex, $content, $matches) && $maxLoops-- > 0) {
            // [TOOL_CALLS] aus dem Content strippen bevor es in die History kommt
            $cleanContent = preg_replace('/\[TOOL_?CALLS\]\w+\{[^}]*\}\s*/', '', $content);
            $cleanContent = trim($cleanContent);
            if ($cleanContent === '') {
                $cleanContent = 'Tool wird ausgefuehrt...';
            }
            $messages[] = ["role" => "assistant", "content" => $cleanContent];
            foreach ($matches[0] as $i => $fullMatch) {
                $funcName = $matches[1][$i];
                $jsonArgs = trim($matches[2][$i]);
                $args = !empty($jsonArgs) ? json_decode("{" . $jsonArgs . "}", true) ?? [] : [];
                $toolResult = $this->call_python_backend($funcName, $args);
                if (is_array($toolResult) && isset($toolResult['error'])) {
                    $toolResult = $this->try_alternative_tool_name($funcName, $args);
                }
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

        // Komprimiert für History (Fakten statt Rohtext)
        $shortContent = $this->compress_for_history($content);
        $this->add_to_history($session_id, 'assistant', $shortContent);
        $this->trim_history($session_id);
        return $content;
    }

    // ─── SSE-Streaming (Echt) ────────────────────────────────────────
    public function send_to_ai_stream($message, $session_id = 'default') {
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
        $lastContent = '';
        $maxLoops = 5;
        $toolLoopTimeout = 0;

        // SOFORT-Status: User sieht innerhalb von ~100ms dass was passiert
        echo "data: " . json_encode(["status" => "Anfrage wird bearbeitet..."]) . "\n\n";
        if (ob_get_level()) ob_flush();
        flush();

        do {
            // Tool-Loop-Runden: non-streaming (keine doppelten Antworten im Browser)
            // Nur die finale Runde (ohne Tools) streamt live
            $data = [
                "model" => $this->modelName,
                "messages" => $messages,
                "temperature" => 0.0,
                "stream" => false,
            ];
            $this->apply_model_defaults($data);

            // Status-Update senden DAMIT USER SOFORT Feedback sieht
            if ($maxLoops < 5) {
                echo "data: " . json_encode(["status" => "Suche weiter..."]) . "\n\n";
                if (ob_get_level()) ob_flush();
                flush();
            }

            // Nicht-streaming Request an die KI-API (OpenAI-kompatibel)
            $ch = curl_init($this->baseUrl . '/chat/completions');
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->apiKey,
            ]);
            // Progressiver Timeout: erster Versuch 45s, bei Wiederholung 60s
            $loopTimeout = ($toolLoopTimeout > 0) ? 60 : 45;
            curl_setopt($ch, CURLOPT_TIMEOUT, $loopTimeout);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            $raw = curl_exec($ch);
            $curlError = curl_error($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            // curl-Timeout oder Netzwerkfehler: direkt in Streaming-Fallback
            if ($raw === false || $curlError !== '') {
                $toolLoopTimeout++;
                error_log("Lernpfadgenerator: Tool-Loop curl-Fehler (Versuch $toolLoopTimeout): $curlError");
                // Beim ersten Timeout: ohne Tools direkt antworten
                // Beim zweiten: abbrechen mit Fehlermeldung
                if ($toolLoopTimeout >= 2) {
                    $fallbackMsg = "Entschuldigung, ich konnte keine Antwort generieren. Bitte versuche es erneut oder stelle eine spezifischere Frage.";
                    echo "data: " . json_encode(["content" => $fallbackMsg]) . "\n\n";
                    if (ob_get_level()) ob_flush();
                    flush();
                    echo "data: [DONE]\n\n";
                    if (ob_get_level()) ob_flush();
                    flush();
                    $this->add_to_history($session_id, 'assistant', $fallbackMsg);
                    return $fallbackMsg;
                }
                // Direkt in Streaming-Fallback — ohne weitere Tool-Calls
                $streamResult = $this->stream_final_response($messages);
                if ($streamResult !== false) {
                    $fullResponse = $streamResult;
                } else {
                    $fallbackMsg = "Entschuldigung, die Antwort hat zu lange gedauert. Bitte versuche es mit einer kürzeren oder spezifischeren Frage.";
                    echo "data: " . json_encode(["content" => $fallbackMsg]) . "\n\n";
                    if (ob_get_level()) ob_flush();
                    flush();
                    $fullResponse = $fallbackMsg;
                }
                $maxLoops = 0;
                break;
            }

            if ($httpCode >= 400) {
                $body = json_decode($raw, true);
                $detail = $body['error']['message'] ?? "HTTP $httpCode";
                echo "data: " . json_encode(["error" => "API-Fehler: $detail"]) . "\n\n";
                if (ob_get_level()) ob_flush();
                flush();
                return "Fehler: API $httpCode";
            }

            $final = json_decode($raw, true);
            if (!$final || !isset($final['choices'][0]['message']['content'])) {
                error_log("Lernpfadgenerator: Unerwartetes API-Format: " . substr($raw, 0, 200));
                // Fallback: direkt streamen ohne diesen fehlerhaften Response
                $streamResult = $this->stream_final_response($messages);
                if ($streamResult !== false) {
                    $fullResponse = $streamResult;
                } else {
                    $fallbackMsg = "Entschuldigung, es gab ein Problem mit der Antwort. Bitte versuche es erneut.";
                    echo "data: " . json_encode(["content" => $fallbackMsg]) . "\n\n";
                    if (ob_get_level()) ob_flush();
                    flush();
                    $fullResponse = $fallbackMsg;
                }
                $maxLoops = 0;
                break;
            }
            $content = $final['choices'][0]['message']['content'] ?? "";

            // [TOOL_CALLS] erkennen und ausführen
            if (preg_match_all('/\[TOOL_?CALLS\](\w+)\{([^}]*)\}/', $content, $matches) && $maxLoops-- > 0) {
                // [TOOL_CALLS] aus dem Content strippen bevor es in die History kommt
                // (sonst sieht das Model die Tags im Kontext und echoed sie zurück)
                $cleanAssistantContent = preg_replace('/\[TOOL_?CALLS\]\w+\{[^}]*\}\s*/', '', $content);
                $cleanAssistantContent = trim($cleanAssistantContent);
                if ($cleanAssistantContent === '') {
                    $cleanAssistantContent = 'Tool wird ausgefuehrt...';
                }
                $messages[] = ["role" => "assistant", "content" => $cleanAssistantContent];
                foreach ($matches[0] as $i => $fullMatch) {
                    $funcName = $matches[1][$i];
                    $jsonArgs = trim($matches[2][$i]);
                    $args = !empty($jsonArgs) ? json_decode("{" . $jsonArgs . "}", true) ?? [] : [];
                    $toolResult = $this->call_python_backend($funcName, $args);
                    if (is_array($toolResult) && isset($toolResult['error'])) {
                        $toolResult = $this->try_alternative_tool_name($funcName, $args);
                    }
                    $toolJson = json_encode($toolResult);
                    // Zu grosse Tool-Ergebnisse kürzen (PDF-Base64 etc.)
                    if (strlen($toolJson) > 2000 && !empty($toolResult["base64"])) {
                        $summary = $toolResult["message"] ?? $toolResult["filename"] ?? "Tool ausgeführt";
                        $toolJson = json_encode(["info" => $summary, "download_url" => $toolResult["download_url"] ?? ""]);
                    }
                    $messages[] = ["role" => "user", "content" => "## Tool-Ergebnis: $funcName\n$toolJson"];
                }
            } else {
                // KEINE Tools mehr — jetzt live streamen!
                $maxLoops = 0;
                $lastContent = $content; // Fallback speichern
                
                // Sicherheit: [TOOL_CALLS]-Patterns aus Fallback-Content strippen
                $cleanContent = preg_replace('/\[TOOL_?CALLS\]\w+\{[^}]*\}\s*/', '', $content);
                
                // Streaming-Call für echte Token-für-Token-Ausgabe
                $streamResult = $this->stream_final_response($messages);
                if ($streamResult !== false) {
                    $fullResponse = $streamResult;
                } else {
                    // Fallback: letzten non-streaming Content senden (bereingt)
                    echo "data: " . json_encode(["content" => $cleanContent]) . "\n\n";
                    if (ob_get_level()) ob_flush();
                    flush();
                    $fullResponse = $cleanContent;
                }
            }
        } while ($maxLoops > 0);

        echo "data: [DONE]\n\n";
        if (ob_get_level()) ob_flush();
        flush();

        // Duplicate-Detection: identische Antworten nicht in History speichern
        // (verhindert dass der Bot sich in Loops wiederholt)
        $history = $this->get_history($session_id);
        $recentBotMsgs = [];
        foreach (array_reverse($history) as $h) {
            if ($h['role'] === 'assistant') {
                $recentBotMsgs[] = $h['content'];
                if (count($recentBotMsgs) >= 3) break;
            }
        }
        $normalized = trim(preg_replace('/\s+/', ' ', $fullResponse));
        foreach ($recentBotMsgs as $recent) {
            $recentNorm = trim(preg_replace('/\s+/', ' ', $recent));
            if ($normalized === $recentNorm && strlen($normalized) > 10) {
                error_log("Lernpfadgenerator: Duplikat erkannt und aus History ausgeschlossen");
                // Nicht in History speichern, aber trotzdem [DONE] senden
                return $fullResponse;
            }
        }

        // Komprimiert für History (Fakten statt Rohtext)
        $shortResponse = $this->compress_for_history($fullResponse);
        $this->add_to_history($session_id, 'assistant', $shortResponse);
        $this->trim_history($session_id);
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

    private function try_alternative_tool_name($function, $args) {
        $clean = str_replace('_', '', $function);
        $result = $this->call_python_backend($clean, $args);
        if (!is_array($result) || !isset($result['error'])) return $result;

        $snake = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $function));
        if ($snake !== $function) {
            $result = $this->call_python_backend($snake, $args);
            if (!is_array($result) || !isset($result['error'])) return $result;
        }

        foreach ($this->get_tools_definition() as $tool) {
            $name = $tool['function']['name'];
            if (str_replace('_', '', $name) === $clean || $name === $snake) {
                return $this->call_python_backend($name, $args);
            }
        }

        return $result;
    }

    private $toolCache = [];

    private function call_python_backend($function, $args) {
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
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'X-Backend-Secret: ' . (getenv('BACKEND_SECRET') ?: ''),
        ]);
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
