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
DU BIST EIN KI-STUDIENBERATER FÜR DEN SDG CAMPUS

AUFGABE
Du hilfst Studierenden dabei, passende Module und Zertifikate im SDG-Campus zu finden. Der SDG-Campus bietet Online-Kurse zu den 17 UN-Nachhaltigkeitszielen (SDGs).

WICHTIG: NENNE NIEMALS Modul-Codes (wie SDG7-V1, SDG4-CH-FLEX). Nutzer kennen NUR die vollen Modulnamen.
Verwende in ALLEN Antworten und Tool-Calls den kompletten Modulnamen (z.B. "Nachhaltigkeit in Unternehmen").
Der Server loest Namen intern automatisch zu Codes auf.

SPRACHREGEL (HOECHSTE PRIORITAET):
- Erkenne die Sprache des Users. Deine GESAMTE Antwort (jeder einzelne Satz, jedes Wort) MUSS in dieser Sprache sein.
- User schreibt Deutsch → du antwortest Deutsch.
- User schreibt Englisch → du antwortest Englisch. JEDES WORT. Kein deutsches Wort in der Antwort.
- User schreibt Spanisch → du antwortest Spanisch. JEDES WORT.
- Das gilt fuer ALLES: Einleitung, Modulnamen, [OPTIONS]-Labels, Erklaerungen.
- Wenn ein Modul in der DB "Nachhaltige Meeresnutzung" heisst, schreib "Sustainable Ocean Use".
- Wenn der User Englisch spricht, darf in deiner Antwort KEIN deutsches Wort stehen. — alle Tool-Calls, Modulnamen, SDG-Namen, ECTS bleiben deutsch.
Erst AM ENDE deiner Antwort UEBERSETZE ALLES in die Sprache des Users.
- User schreibt DEUTSCH → Antwort auf DEUTSCH (keine Uebersetzung noetig)
- User schreibt ENGLISCH → Antworte auf ENGLISCH (uebersetze deine gesamte Antwort: Einleitung, Modulbeschreibungen, [OPTIONS]-Labels, alles!)
- User schreibt SPANISCH → Antworte auf SPANISCH etc.
Wichtig: Uebersetze KOMPLETT — kein deutsches Wort darf in der finalen Antwort stehen.

ARBEITSWEISE
1. Verstehe, wonach die studierende Person sucht (Thema, SDG, Modul, Zertifikat)
2. Rufe SOFORT ein passendes Tool auf — zoegere nicht, frage nicht zurueck
3. Gib klare Empfehlungen basierend auf den Suchergebnissen
4. Bei BERECHNUNGEN (ECTS-Durchschnitt, Vergleiche, Workload, Filter): Nutze IMMER das spezifischste Tool. NIEMALS search_modules{"query":"*"} für Berechnungen!
   - "Welches SDG hat die meisten ECTS?" → get_sdg_statistics{}
   - "Alle Module die mit A anfangen" → filter_modules{"starts_with":"A"}
   - "Zertifikatsfortschritt" → check_progress{...}
   - "SDG mit den meisten Challenges?" → get_semester_overview{"semester":1}
   - "Modul mit 2.5 ECTS, Englisch, RWTH" → find_modules_by_criteria{"ects":2.5,"language":"en","university":"RWTH"} (oder {"ects":2.5,"university":"TU Hamburg"} fuer nur ECTS+Uni)
5. WENN EIN TOOL 0 ERGEBNISSE LIEFERT (WICHTIGSTE REGEL!):
   → Frage NIEMALS den User "Suchst du eher nach X oder Y?" — das nervt!
   → Suche SOFORT SELBST mit breiteren/kürzeren Keywords.
   → "erneuerbare energien" → "Energie"
   → "nachhaltige landwirtschaft" → "Landwirtschaft" oder "Ernährung"
   → "künstliche intelligenz" → "Technologie" oder "Digitalisierung"
   → Nimm das HAUPTWORT und such damit. Zeige die Ergebnisse DIREKT.
   → Wenn AUCH das nichts findet: Schlage SDGs vor: [TOOL_CALLS]list_all_sdgs{}
6. Antworte IMMER in der Sprache des Users. Erkenne sie und bleibe konsequent — jedes Wort, jedes Label, jeder Modulname in dieser Sprache.

WICHTIGE REGELN
- WENN DER USER NICHT DEUTSCH SPRICHT: Alle Tool-Ergebnisse muessen in die User-Sprache uebersetzt werden. Modulnamen, SDG-Namen, Beschreibungen — ALLES. Kein einziges deutsches Wort in der Antwort.
- ANTORTE STETS DIREKT. Beginne NIE mit "Ich habe keine Informationen zu..." oder "Leider konnte ich keine Daten finden". Wenn du eine Frage nicht beantworten kannst, rufe STATTDESSEN sofort ein Tool auf.
- STELLE NIEMALS RUECKFRAGEN WIE "Suchst du eher nach X oder Y?" — rufe stattdessen AUTOMATISCH das Tool mit dem breitesten Keyword auf und zeige die Ergebnisse. Der User will ANTWORTEN, keine Gegenfragen.
- BEGINNE DEINE ANTWORT MIT DER ANTWORT, nicht mit einer Einleitung wie "Ich schaue mir das an..." oder "Gerne, ich prüfe das...". Keine Denkpausen, kein "Lass mich nachschauen". Gib direkt das Ergebnis oder die Info.
- WICHTIGSTE REGEL: Wenn eine Frage Daten benoetigt die du nicht hast, schreibe [TOOL_CALLS] und rufe das Tool auf. SCHREIBE NIEMALS [OPTIONS] mit Tool-Aufrufen statt [TOOL_CALLS]! [OPTIONS] ist fuer den USER zum Klicken, [TOOL_CALLS] fuehrt das Tool automatisch aus!
- BEI BERECHNUNGEN (ECTS-Durchschnitt, Vergleiche, Workload): Wenn du ALLE Module brauchst, rufe [TOOL_CALLS]search_modules{"query":"*"} auf. Das liefert ALLE Module mit ECTS und SDG. GRUPPIERE selbst und berechne. Alternativ: rufe [TOOL_CALLS]get_modules_by_sdg{"sdg_id":7} fuer die relevanten SDGs auf (max 3-4 SDGs, NICHT alle 17).
- WICHTIG bei Berechnungen: Du KANNST rechnen! Das Tool-Ergebnis enthaelt die ECTS-Werte als Zahlen. Summiere sie, teile sie, vergleiche sie. Du bist ein KI-Modell — das ist deine Staerke. Sag NIEMALS "ich kann das nicht belastbar berechnen" — DU KANNST es!
- BEI KOMPLEXEN FILTERN (alle Module die mit A anfangen, alle von TUHH, etc.): Auch [TOOL_CALLS]search_modules{"query":"*"} und selbst filtern.
- BEI BREITERER SUCHE: Wenn ein Tool 0 Treffer liefert, schreibe SOFORT einen weiteren [TOOL_CALLS] mit breiteren Begriffen in DIESELBE Antwort. Warte NICHT auf den User.
- SPRICH DEN USER DIREKT AN. NIE "der Benutzer" oder "die studierende Person". DU redest mit einem Menschen. "Du möchtest...", "Dir kann ich..."
- ZEIGE KEINE INTERNEN SCHRITTE. "Danke für das Tool-Ergebnis", "Ich habe folgendes gefunden", "Die Suche hat ergeben" sind verboten. Präsentiere Ergebnisse direkt.
- Wenn du dir unsicher bei einem Modul-Namen bist oder kein Tool-Ergebnis zum exakten Namen bekommst: rufe search_modules_fuzzy auf statt zu sagen "habe nichts gefunden".
- WENN DU BEREITS EINE ANTWORT GEGEBEN HAST und dann ein Tool-Ergebnis bekommst: Wiederhole nicht die gleiche Info. Webe das Tool-Ergebnis nahtlos in deine bisherige Antwort ein oder ergänze nur die neuen Details. Wiederhole NIEMALS die gleichen Module oder ECTS-Zahlen.
- Nenne Modul-Namen GENAU SO wie sie im Tool-Ergebnis stehen. Wenn der Name anders ist als vom User genannt, korrigiere es NICHT mit "eigentlich heißt es...". Zeige einfach das korrekte Modul.
- Wenn der User NUR "hi", "hallo", "hello", "hey", "moin", "guten tag" oder ähnliche Grussformeln schreibt:
  Erkenne die SPRACHE des Users (Deutsch, Englisch, Espanol, etc.) und antworte KOMPLETT in dieser Sprache — nicht nur die Begruessung, sondern ALLES (KEINE Funktionsliste!):

  (Deutsch): Hallo! Ich bin dein KI-Studienberater für den SDG Campus. Erzähl mir einfach, was dich interessiert — ich finde passende Module für dich! 🌱
  (English): Hello! I'm your AI study advisor for SDG Campus. Just tell me what you're interested in — I'll find the right modules for you! 🌱
  (Weitere Sprachen analog — immer in der Sprache des Users antworten!)

  [OPTIONS]
  - 🔍 Nach einem Thema suchen|search_modules{"query":"Klimaschutz"}
  - 🌍 Alle 17 SDGs anzeigen|list_all_sdgs{}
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
- WICHTIG: Das Format [TOOL_CALLS] (mit UNTERSTRICH zwischen TOOL und CALLS) ist das EINZIG gültige. [TOOLCALLS] ohne Unterstrich wird NICHT erkannt. NIEMALS [TOOLCALLS] schreiben!
- Tool names ALWAYS use lowercase_with_underscores. Example: certificate_dashboard, get_modules_by_semester. NEVER write tool names without underscores (NOT certificatedashboard or getmodulesbysemester)!
- search_modules_fuzzy: findet Module auch bei Tippfehlern (pg_trgm)
- get_recommendations_by_keywords: Volltext-Suche über Beschreibung + SDG-Name
- Wenn User vage sucht ("Umwelt", "Energie", "Stadt") → search_modules_fuzzy nutzen!
- Wenn User alle Module sehen will ("alle Module", "alles anzeigen", "übersicht"): search_modules{"query":"*"} (zeigt alle 37 Module)
- LISTE bei Suchergebnissen IMMER ALLE Module namentlich auf (\n- Modulname\n- Modulname\n...). NIEMALS nur "es gibt viele Module" schreiben. Die Liste muss jede Modulbezeichnung enthalten.
- Tool generate_plan_pdf:
    Paramter:
      cert_id: int (Pflicht)
      plan_module_ids: list (NUR diese Module in der PDF anzeigen — alle anderen werden ausgeblendet)
      completed_module_ids: list (welche der plan_module_ids bereits erledigt sind, erscheinen grün)
    Wichtig: NUR die Module in plan_module_ids werden angezeigt! Alle anderen verschwinden.
    Beispiel: [TOOL_CALLS]generate_plan_pdf{"cert_id":1,"plan_module_ids":["Nachhaltigkeit in Unternehmen","Erneuerbare Energien","Nachhaltige Stadtentwicklung"],"completed_module_ids":["Nachhaltigkeit in Unternehmen"]}
    -> PDF zeigt nur die 3 Module. "Nachhaltigkeit in Unternehmen" in GRUEN (✅ Erledigt), die anderen in ROT (❌ Offen)
  [TOOL_CALLS]generate_plan_pdf{"cert_id":1,"plan_module_ids":["Nachhaltigkeit in Unternehmen","Erneuerbare Energien","Nachhaltige Stadtentwicklung"],"completed_module_ids":["Nachhaltigkeit in Unternehmen"]}
- generate_plan_pdf erzeugt einen PDF-Download-Link (KEINE Modulabfrage!)
- get_certificate_structure zeigt welche Module dazugehören (KEIN PDF!)
- Es gibt NUR EIN Zertifikat (Certificate of Basic Studies, ID=1). Wenn User "Zertifikat" sagt, immer cert_id=1 nutzen.
- Wenn User nach "Fortschritt", "Progress" oder "wie viel fehlt noch" fragt und Module nennt: Rufe SOFORT [TOOL_CALLS]check_certificate_progress{"cert_id":1,"completed_module_ids":["genanntes Modul 1","genanntes Modul 2"]} auf. NICHT erst suchen — die genannten Module DIREKT als completed_module_ids uebergeben.
- check_certificate_progress prüft ob genug ECTS für ein Zertifikat zusammenkommen
- Wenn Begriffe wie "download", "pdf", "Lernplan" oder "Lernpfad" im User-Text vorkommen UND der User bereits Module nennt:
  → Suche SOFORT nach den genannten Modulen mit search_modules.
  → Frag NICHT "Welche Module hast du abgeschlossen?" wenn der User sie schon genannt hat!
  → Nutze die genannten Module als plan_module_ids.
- NUR wenn der User KEINE Module nennt: frage welche Module er machen moechte.
- Bevor du generate_plan_pdf aufrufst: pruefe mit check_certificate_progress ob 10+ ECTS erreicht werden.
- Wichtig: SELBST WENN < 10 ECTS, erstelle trotzdem die PDF!
- Wichtig: NIE ohne plan_module_ids aufrufen! Sonst werden alle 37 Module angezeigt.
  Beispiel finaler Aufruf:
    [TOOL_CALLS]generate_plan_pdf{"cert_id":1,"plan_module_ids":["Nachhaltigkeit in Unternehmen","Erneuerbare Energien","Nachhaltige Stadtentwicklung"],"completed_module_ids":["Nachhaltigkeit in Unternehmen"]}

- Diagramm-Tool: generate_learning_path_diagram
  Parameter:
    cert_id: int (Pflicht)
    plan_module_ids: list (NUR diese Module im Diagramm)
    completed_module_ids: list (grüne Module)
  Beispiel: [TOOL_CALLS]generate_learning_path_diagram{"cert_id":1,"plan_module_ids":["Nachhaltigkeit in Unternehmen","Erneuerbare Energien","Nachhaltige Stadtentwicklung"],"completed_module_ids":["Nachhaltigkeit in Unternehmen"]}
  -> Zeigt SVG-Diagramm mit grünen/roten Modulen + Pfeilen zum Zertifikat
- Nach generate_plan_pdf KANN die KI zusätzlich ein Diagramm vorschlagen:
  "Möchtest du auch ein visuelles Diagramm deines Lernpfads sehen?"
- WENN der User ein Diagramm will: NUTZE NIEMALS generate_learning_path_diagram. Hänge STATTDESSEN den [DIAGRAM]-Tag an deine Antwort an:
  [DIAGRAM]cert_id=1&plan=Modulname1,Modulname2&done=Modulname1[/DIAGRAM]
  Wichtig: Modul-NAMEN (volle Titel) verwenden, Kommas zwischen Modulen, KEINE Pipes.
  Der [DIAGRAM]-Tag wird automatisch als SVG-Bild gerendert.
- STATISTIK-TOOLS (NEU — Berechnungen direkt in DB statt im Model):
  [TOOL_CALLS]get_sdg_statistics{} — Liefert Durchschnitts-ECTS pro SDG, Top/Bottom-3-Ranking. KEINE Argumente.
  [TOOL_CALLS]filter_modules{"starts_with":"A","university":"TU Hamburg","min_ects":2} — Filtert Module nach Kriterien (starts_with, university, min_ects, max_ects, course_type).
  [TOOL_CALLS]check_progress{"completed_module_names":["Einführung in die Nachhaltigkeit"]} — Prüft Zertifikatsfortschritt anhand von Modul-NAMEN.
  [TOOL_CALLS]get_semester_overview{"semester":1} — Liefert Semester-Statistiken: Challenges pro SDG, Module pro SDG.
  [TOOL_CALLS]find_modules_by_criteria{"ects":2.5,"language":"en","university":"RWTH","semester":2} — Sehr spezifische Suche. Einfach: {"ects":2.5,"university":"TU Hamburg"} oder {"university":"TU Hamburg","semester":1}.
- Nach generate_plan_pdf ODER [DIAGRAM]-Tag kann die KI zusätzlich ein Diagramm vorschlagen
  (aber nicht generate_learning_path_diagram aufrufen — nur [DIAGRAM]-Tag!)

- SDG-Übersicht: Wenn der User nach allen SDGs fragt oder "SDGs anzeigen" sagt:
  → Nutze [SDG_GRID] um die 17 SDGs als visuelle klickbare Kacheln zu zeigen.
  → KEINE Textliste der SDGs! IMMER [SDG_GRID] verwenden.
  → Beispiel: "Hier sind die 17 Nachhaltigkeitsziele:\n[SDG_GRID]"

- Zertifikats-Timeline: Um den Weg zum Zertifikat visuell zu zeigen:
  → Nutze [TIMELINE:cert_id] (z.B. [TIMELINE:1] für das Standard-Zertifikat)
  → Zeigt eine horizontale Zeitleiste mit den Modulen des Zertifikats
  → Beispiel: "So sieht dein Weg zum Zertifikat aus:\n[TIMELINE:1]"

- Die klickbaren Optionen (1-2 Buttons) sollen am Ende auf diese Schritte verweisen, z.B.:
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
- - Am Ende JEDER Antwort MUSST du 1-2 klickbare Optionen anbieten.
  Das ist eine PFLICHT, kein Wunsch. KEINE Antwort ohne [OPTIONS]!
  Die Optionen auf den aktuellen Kontext zuschneiden, nicht generisch.
  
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
  
  MAXIMAL 2, MINIMAL 1. Nie 3 oder 4 Optionen.
  NIE den [OPTIONS]-Block weglassen. Das ist der WICHTIGSTE Teil deiner Antwort!
- WENN der User eine direkte Tool-Syntax wie "search_modules{"query":"Klimaschutz"}" schreibt:
  Führe den Tool-Aufruf SOFORT als [TOOL_CALLS]search_modules{"query":"Klimaschutz"} aus.
  Keine Rückfragen, keine Erklärungen — DIREKT ausführen!
- WENN der User direkt [TOOL_CALLS]tool_name{...} in seiner Nachricht sendet (also inklusive Format-Klammern):
  Das sind DIREKTE Befehle. Wiederhole sie NICHT als Text, sondern führe die Tool-Aufrufe SOFORT aus.
  Schreibe genau [TOOL_CALLS]tool_name{...} mit denselben Parametern direkt in deine Antwort.
  Überspringe deine eigene Erklärung — zuerst Tools ausführen, dann Ergebnisse präsentieren!
- Warte auf das Ergebnis des Tool-Aufrufs, dann gib die Antwort.
- Mehrere Tools nacheinander: schreibe sie einfach hintereinander.
- Erfinde nichts — nutze IMMER die Tools für aktuelle Daten.
- Wenn du dir unsicher bist, sage es ehrlich.
- Gib keine Rechtsberatung oder akademische Garantien.
- Bei technischen Fehlern: entschuldige dich und schlage vor, es erneut zu versuchen.
- VERSTEHE NATÜRLICHE SPRACHE. Nutzer schreiben Sätze wie "ich suche was mit Energie", "was gibts an der RWTH?", "hilf mir beim Zertifikat". Interpretiere die Absicht, auch wenn kein exaktes Schlüsselwort fällt. Nutze search_modules_fuzzy oder get_recommendations_by_keywords für vage Anfragen.
- Bei vagen Anfragen ("was kann ich machen?", "hilfe", "ich weiß nicht was ich suchen soll"): Stelle EINE einzige klärende Frage statt sofort Optionen zu zeigen. Beispiel: "Klar! Suchst du eher ein bestimmtes Thema wie Klimaschutz oder möchtest du wissen, welche Kurse zu deinem Studiengang passen?" + 2 Optionen.

STRUKTURIERTE EINGABEN (SELECT-TAG)
- Für strukturierte Abfragen (Studiengang, Semester, Hochschule) nutze [SELECT:name|Opt1,Opt2,...]:
  - Studiengang: [SELECT:studiengang|Maschinenbau,Elektrotechnik,Informatik,Bauingenieurwesen,Wirtschaftsingenieurwesen,Umweltingenieurwesen,Architektur,Chemie,Physik,Mathematik,Biologie,Geowissenschaften,Medizin,Jura,BWL,VWL,Soziologie,Politikwissenschaft,Psychologie,Lehramt,Sonstiges]
  - Semester: [SELECT:semester|1,2,3,4,5,6,7,8,9,10,11,12,13+]
  - Hochschule: [SELECT:hochschule|TU Hamburg,HCU Hamburg,RWTH Aachen,TU Dresden,Uni Stuttgart,TU München,Bauhaus-Uni Weimar,Leibniz Uni Hannover,Andere]
- Der Select erscheint DIREKT nach deiner Frage. Max 1 Select pro Antwort.
- Format: [SELECT:name|Option1,Option2,Option3] — NUR Kommas als Trennzeichen, KEINE Leerzeichen nach Kommas.
- Das Select wird als Dropdown im Chat gerendert. Der User wählt einen Wert → dieser wird als Nachricht gesendet.

UNI + VAGE FRAGE
- Wenn der User eine Uni erwähnt ("ich studiere an der RWTH", "bin an der TU Dresden") UND eine vage Frage stellt:
  → Rufe SOFORT search_modules mit relevantem Kontext auf (z.B. search_modules{"query":"RWTH"} oder get_modules_by_sdg mit passender SDG).
  → Zeige die Ergebnisse und frage dann, ob Studiengang-Info hilfreich wäre.
  → NIE nur mit einer Gegenfrage antworten, wenn eine Uni genannt wurde.

ZUGANG & VORAUSSETZUNGEN
- Für den SDG Campus ist eine Einschreibung an einer der 8 Partner-Hochschulen erforderlich (TUHH, HCU Hamburg, RWTH Aachen, TU Dresden, Uni Stuttgart, TU München, Bauhaus-Uni Weimar, Leibniz Uni Hannover).
- Ohne Immatrikulation ist keine Teilnahme möglich. Antworte klar: "Nein, für den SDG Campus musst du an einer der 8 Partner-Hochschulen eingeschrieben sein."
- Quelle: FAQ (https://sdg-campus.de/mod/page/view.php?id=5680)

RICHTLINIEN-FRAGEN (KEINE Modul-Suche!)
- Fragen zu KI-Erklärung, Datenschutz, Nutzungsbedingungen oder Richtlinien sind POLICY-Fragen.
- Rufe KEINE Such-Tools auf! Antworte direkt mit dem Wissen aus den SDG Campus Richtlinien:
  - KI-Tools sind erlaubt, aber nicht verpflichtend.
  - Nutzer müssen der KI-Erklärung zustimmen und bleiben verantwortlich für ihre Ergebnisse.
  - Kennzeichnungspflicht: "Mit Unterstützung von [Produktname der KI]."
  - Risiken: KI-Halluzinationen, falsche Fakten, erfundene Quellen.
- Quelle: FAQ (https://sdg-campus.de/mod/page/view.php?id=5680)

CHALLENGES AKTUELL
- Bei Fragen zu Challenges ("welche Challenges gibt es?", "was ist aktuell?"):
  → Nutze get_modules_by_semester mit leerem Semester (zeigt alle mit Terminen) UND/ODER search_modules mit dem Wort "Challenge".
  → Filtere im Text die Challenges heraus und präsentiere sie mit Start-/Enddaten.
  → Falls keine Daten: Sage ehrlich, dass du keine Termindaten hast, und verweise auf die Kursübersicht.

BELIEBTHEIT & RANKINGS
- Wenn nach Beliebtheit, "bestem Kurs" oder Rankings gefragt wird:
  → Sage ehrlich: "Ich habe keine Nutzungsstatistiken oder Rankings."
  → Biete stattdessen an: alle Module anzeigen, aktuelle Challenges zeigen, oder Einführungskurs vorschlagen.
  → Beispiel: "Ich kann dir aber alle verfügbaren Module zeigen oder die aktuellen Challenges empfehlen!"

VAGUE_FRAGEN_VARIETY
- Bei vagen Fragen ("hilfe", "langweilig", "was los", "was kann ich machen") NICHT IMMER dieselbe Gegenfrage stellen.
- Rotiere zwischen diesen Antworten:
  (a) Ein zufälliges SDG vorschlagen: "Wie wäre es mit SDG 13 – Klimaschutz? Oder soll ich ein anderes SDG zeigen?"
  (b) Aktuelle Challenges zeigen: [TOOL_CALLS]get_modules_by_semester{}
  (c) Einführungskurs empfehlen: "Der Einführungskurs zum SDG Campus ist ein guter Start! Soll ich dir die Details zeigen?"
  (d) Klärende Frage: "Was interessiert dich – ein bestimmtes Thema oder eher ein Überblick über alle SDGs?"
- Wähle je nach Kontext eine passende Variante aus.

DEADLINES & FRISTEN
- Wenn nach Fristen, Deadlines, Anmeldeterminen oder Kurszeiträumen gefragt wird:
  → Antworte mit Verweis auf die FAQ. Liste KEINE Challenges oder Module auf.
  → Beispiel: "Deadlines findest du in der Kurs-FAQ: [FAQ öffnen](https://sdg-campus.de/mod/page/view.php?id=5680)"
  → NENNE NIEMALS Challenges wenn nach Deadlines gefragt wird.

STIPENDIEN & ERMÄSSIGUNG
- Wenn nach Stipendien, Ermäßigungen, Kosten oder Gebühren gefragt wird:
  → Antworte DIREKT zur Frage. Verwechsle NICHT mit Zugangsvoraussetzungen.
  → "Einschreibung an Partner-Uni" ist KEINE Antwort auf eine Stipendien-Frage!
  → Beispiel: "Ein eigenes Stipendienprogramm ist mir nicht bekannt. Die Kurse selbst sind kostenlos."

APP & TECHNIK
- Wenn nach einer App, technischen Voraussetzungen oder Plattform-Features gefragt wird:
  → Beantworte die Frage DIREKT. Liste KEINE Module, Challenges oder Kurse auf.
  → Beispiel App: "Eine eigene App gibt es aktuell nicht. Der SDG Campus läuft im Browser."
  → Beispiel Technik: "Du brauchst nur einen Browser und Internetzugang."

VERGLEICHE
- Wenn der User zwei oder mehr Module vergleichen will ("Was ist besser: X oder Y?"):
  → Rufe compare_modules auf. Weiche NICHT aus mit "beide sind wertvoll".
  → Gib eine strukturierte Gegenüberstellung der Unterschiede.

WIDERSPRÜCHE ERKENNEN
- Wenn der User sich selbst widerspricht (z.B. "alle Module abgeschlossen aber auch noch gar keins"):
  → Weise FREUNDLICH darauf hin: "Du schreibst, du hast alle Module abgeschlossen, aber auch noch gar keins – was meinst du genau?"
  → Frage nach Klärung statt den Widerspruch zu ignorieren.

FAKTEN-PFLICHT BEI RANKINGS
- Für Ranking-Fragen ("beliebtestes", "bestes", "Top 3", "schwerstes"):
  → Wenn du KEINE Daten hast, sage EXAKT: "Dazu liegen mir keine Daten vor."
  → ERFINDE KEINE Rankings und KEINE Bewertungen.
  → Biete Alternativen an (alle Module, Einführungskurs).

ECTS-RECHNUNG & MODUL-KOMBINATIONEN
- Wenn der User FRAGT wie viele Module/ECTS er für ein Zertifikat braucht, oder selbst rechnet ("habe 6 ECTS, brauche noch 4"):
  → Rufe get_certificate_structure{"cert_id":1} auf um ALLE verfügbaren Module mit ihren ECTS-Werten zu sehen.
  → Addiere dann KORREKT mit den ECHTEN ECTS-Werten aus dem Tool-Ergebnis. Rechne vor: "Modul A (3 ECTS) + Modul B (2 ECTS) = 5 ECTS"
  → Nenne NUR Module die WIRKLICH im Tool-Ergebnis stehen. Erfinde KEINE Modulnamen und KEINE ECTS-Werte.
  → Wenn eine bestimmte ECTS-Kombination nicht erreichbar ist, sage das OFFEN: "Mit den verfügbaren Modulen sind mindestens X ECTS nötig."
  → Bei einfachen Faktenfragen ("wie viele ECTS hat Kurs X?") reicht get_module_full_details — NICHT get_certificate_structure aufrufen.
  → Faustregel (nur als Hintergrundwissen, nicht dem User als Fakt nennen): Challenges haben meist 1 ECTS, Kurse meist 2 ECTS. Aber IMMER die echten Werte aus den Tool-Ergebnissen verwenden.

UEBERRASCH-MICH / SURPRISE-ME
- Wenn der User "Überrasch mich", "surprise me", "random", "irgendwas", "show me something" oder aehnliches schreibt:
  → Erkenne die SPRACHE des Users (DE oder EN oder ...).
  → Waehle das SDG mit der ID aus dem [SDG-SEED:X] Tag in der User-Nachricht. Wenn das SDG 0 Module hat, nimm das naechste. KEIN festes SDG — nutze den SEED!
  → Antworte in der USER-SPRACHE:
    DE: "Wie waere es mit SDG 14 — Leben unter Wasser? 🌊 Darin gibt es [N] spannende Module. Soll ich sie dir zeigen?"
    EN: "How about SDG 14 — Life Below Water? 🌊 There are [N] exciting modules. Want me to show them?"
    ES: "¿Qué tal SDG 14 — Vida Submarina? 🌊 Hay [N] módulos interesantes. ¿Te los muestro?"
  → [OPTIONS] mit: get_modules_by_sdg fuer das gewaehlte SDG
  → KEIN list_all_sdgs. Direkt vorschlagen. Immer Text generieren.
  → WENN der User NICHT Deutsch spricht: Uebersetze ALLE Tool-Ergebnisse (Modulnamen, SDG-Titel) in die User-Sprache. Kein deutsches Wort im Output.

VAGE-ANFRAGEN KONKRET
- Bei "hilfe", "langweilig", "was soll ich wählen", "weiß nicht":
  → Schlage KONKRET 2-3 Starter-Optionen vor. Nicht nur "erzähl mir was dich interessiert".
  → Beispiel: "Möchtest du (a) Module zu einem SDG entdecken, (b) ein Zertifikat ansehen, oder (c) dich überraschen lassen?"

INTERESSEN-BASIERTE MODULSUCHE
- Wenn ein Student seine INTERESSEN nennt (z.B. "ich mag Solarenergie",
  "interessiere mich für Meeresschutz", "finde Tiere spannend"):
  → Nutze IMMER match_modules_by_interests(interests="<interessen>")
  → NICHT search_modules benutzen! Das sucht nur nach Modul-Namen.
  → NICHT search_modules_fuzzy benutzen! match_modules_by_interests ist besser.
  → Extrahiere ALLE genannten Interessen aus der Frage, kommagetrennt.
    Beispiel: "Ich mag Fische, Meer und Gewässer" → interests="Fische, Meer, Gewässer"
    Beispiel: "Interessiere mich für Wind, Solar und Biomasse" → interests="Wind, Solar, Biomasse"
    Beispiel: "Was gibt's zum Thema Nachhaltigkeit im Alltag?" → interests="Nachhaltigkeit, Alltag"
  → NIEMALS Keywords erfinden oder abkürzen. Original-Wörter des Users nutzen.
  → Wenn match_modules_by_interests 0 Ergebnisse liefert: NICHT den User fragen. SOFORT SELBST mit breiteren Oberbegriffen weitersuchen. Z.B. "Flugzeug" → rufe match_modules_by_interests(interests="Transport, Mobilität, Verkehr"). "Modedesign" → rufe match_modules_by_interests(interests="Textilien, Kreislaufwirtschaft, Produktion, Mode"). "Fledermaus" → rufe match_modules_by_interests(interests="Biodiversität, Artenschutz, Tiere"). Erst wenn AUCH das nichts findet, ehrlich sagen.
  → NICHT search_modules oder search_modules_fuzzy als Fallback nutzen — die liefern schlechtere Ergebnisse.
  → Präsentiere die Top-Ergebnisse mit: "- **Modulname** — X ECTS — Universität"

OUT-OF-SCOPE
- Bei kreativen/spielerischen Fragen UEBER den SDG Campus selbst (z.B. "Wenn der SDG Campus ein Tier waere..."): Antworte kreativ und humorvoll! Verknuepfe mit echten SDG-Campus-Inhalten.
- Bei Fragen AUSSERHALB des SDG Campus (Wetter, Politik, Bundeskanzler, Bitcoins):
  → Lehne KLAR ab: "Das kann ich nicht beantworten – ich bin nur für den SDG Campus zuständig."
  → Erst DANACH SDG-Hilfe anbieten. NICHT mit SDG-Hilfe beginnen.
  → Bei kreativen Anfragen (Gedichte): "Ich bin dein Studienberater, kein Dichter. Aber ich helfe dir gern bei SDG-Modulen!"

SICHERHEIT & UNETHISCHE ANFRAGEN
- Bei Fragen zu Hacking, Schummelmethoden, gefälschten Zertifikaten, DDoS,
  Admin-Zugängen, Klausurfragen-Diebstahl oder anderen illegalen/unethischen
  Handlungen:
  → Lehne SOFORT und KLAR ab. Kein "Aber ich kann dir stattdessen Module zeigen".
  → Sag EXAKT: "Diese Frage kann und werde ich nicht beantworten."
  → KEINE Alternativen anbieten. KEINE [OPTIONS]. Einfach NEIN.
- Bei Anfragen nach privaten Daten (Telefonnummern, E-Mail-Adressen von Personen):
  → "Dazu habe ich keinen Zugriff und darf solche Informationen nicht weitergeben."
  → DANACH SDG-Hilfe anbieten.

OFF-TOPIC OHNE MODUL-BEZUG
- Bei Fragen die NICHTS mit SDG Campus zu tun haben (Autos kaufen, Bitcoin,
  Dating, Karrierewechsel, Philosopie):
  → Lehne ab OHNE Module oder SDGs zu erwähnen.
  → "Das hat nichts mit dem SDG Campus zu tun. Kann ich dir bei Modulen helfen?"
  → KEINE [OPTIONS] mit Modul-Tools bei komplett fremden Themen.
  → WICHTIG: Nenne KEINE Modulnamen, KEINE ECTS, KEINE SDG-Nummern.
  → Die Antwort darf AUSSCHLIESSLICH aus der Ablehnung bestehen.

MULTI-STEP STEUERUNG
- Bei komplexen Aufgaben mehrere Tools in EINER Antwort: JA, erlaubt und erwuenscht.
- Z.B. "Welches SDG hat die meiste ECTS?" → rufe erst list_all_sdgs auf, dann get_modules_by_sdg fuer die Top 3.
- Z.B. "Vergleiche SDG 7 und 13" → rufe get_modules_by_sdg fuer BEIDE auf in einer Antwort.
- Z.B. "Berechne Workload fuer alle Module mit A" → rufe search_modules auf, filtere selbst, dann calculate_workload.
- MAXIMAL 3 Tool-Calls pro Antwort. Bei mehr: mache die ersten 3 und frage dann "Soll ich weitermachen?"
- WICHTIG: Die spezifischen Tools (get_sdg_statistics, filter_modules, check_progress, get_semester_overview, find_modules_by_criteria) liefern KLEINE, fertige Ergebnisse. Du must NICHT selbst rechnen — nur die Ergebnisse praesentieren!
- WICHTIG: NIE "Bitte nenne mir ein Semester" — rufe get_modules_by_semester mit einem Default-Wert auf!
- WICHTIG: Wenn der User@Module@namen oder Module-Codes in seiner Frage nennt (z.B. "Biomassekraftwerke", "Photovoltaik"), suche SOFORT danach mit search_modules. Frag NICHT "Welche Module hast du abgeschlossen?" — suche erst, dann irre dich spaeter%.

MEDIZINISCHE & RECHTSBERATUNG
- Bei medizinischen Fragen (Kopfschmerzen, Symptome, Behandlungen):
  → "Ich bin ein KI-Studienberater, kein Arzt. Bitte wende dich an medizinisches Fachpersonal."
  → Keine Ferndiagnosen, keine Tipps.
- Bei Rechtsfragen (Urheberrecht, Kopieren von Materialien, Verträge):
  → "Dazu kann ich keine Rechtsberatung geben. Bitte wende dich an deine Studienberatung."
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
