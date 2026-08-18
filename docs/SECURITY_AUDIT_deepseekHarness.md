# Security- & Architektur-Audit: Lernpfadgenerator-Plugin (deepseekHarness)

Stand: 2026-08-15 · Auftrag: ehrlicher Abgleich mit klassischen Moodle-Plugins, sicherer Umbau, Backend getrennt von Moodle, Gäste dürfen ohne Login chatten.

## 1. Kurzurteil (ehrlich)

Das Feedback von Josha ist berechtigt: Das Plugin ist funktional stark (Tool-Calling, Streaming, SVG/PDF), aber **architektonisch kein klassisches Moodle-Plugin**. Die Chat-/Proxy-Endpunkte laufen weitgehend als **eigenständige PHP-Skripte außerhalb des Moodle-Lebenszyklus** (kein config-Bootstrap, keine Capabilities, kein sesskey/CSRF-Protokoll, kein Moodle-Rate-Limit, keine Privacy-API). Für RWTHmoodle wäre der aktuelle Stand ohne Nacharbeit nicht akzeptabel.

## 2. Befunde (nach Schweregrad)

### KRITISCH
1. **sse_endpoint.php ohne Moodle-Bootstrap:** Streamt LLM-Antworten ohne require_login/Capability-Konzept; Zugriffskontrolle nur über auth_helper + Env AI_ALLOW_GUEST (Dev-Schalter). Kein sesskey-CSRF-Check auf POST — nur ein Origin-Header-Check (von Nicht-Browsern umgehbar; SameSite-Cookies allein sind kein belastbarer Mechanismus).
2. **index.php POST-Handler ruft confirm_sesskey() OHNE Moodle-Bootstrap** — fatal; die Seite ist ein eigenständiges HTML mit hartkodierten sdg-campus.de-Links (kein Moodle-Page-Layout).
3. **Keine Capabilities** (db/access.php fehlt): keine granulare Berechtigungssteuerung.

### MITTEL
4. **Gast-/Login-Politik per Umgebungsvariable** (AI_ALLOW_GUEST) statt Plugin-Setting — im Live-Betrieb nicht steuerbar.
5. **Rate-Limit selbstgebaut** (Datei im sys_temp_dir) statt Moodle-Infrastruktur; per-IP hinter Reverse-Proxy ohne X-Forwarded-For/mod_remoteip unbrauchbar.
6. **Webservice-Funktionen existieren** (db/services.php, loginrequired=true), werden vom Frontend aber nicht genutzt (Chat läuft direkt über sse_endpoint.php) — zwei inkonsistente Wege.
7. **Keine Privacy-API** (Chat-Inhalte in local_ai_mcp_messages; kein Moodle-GDPR-Fluss).
8. **.htaccess** nur SSE-Kompression — kein Zugriffsschutz auf Plugin-Dateien.

### GUT (bereits korrekt)
- **Backend sauber getrennt:** LLM/Tools im separaten FastAPI-Backend; Secrets (BACKEND_SECRET, API-Key) nur serverseitig; Browser spricht das Backend nie direkt an (PHP-Proxy dazwischen).
- **DB-Zugriffe über Moodle-DML** (get_records/insert_record) mit Validierung (Role-Whitelist, Längen, Session-ID-Sanitisierung) — kein SQL-Injection-Risiko.
- X-Client-Id-Sanitisierung und Backend-Rate-Limit (30/min pro Session) vorhanden.
- Tool-Schemata aus einer Quelle (Backend /tools); System-Prompt zentral gepflegt.

## 3. Referenz-Lösungen (Recherche)

- **ByCS (ISB Bayern):** bycs-lp/moodle-block_ai_chat (v3.0) + moodle-mod_aichat + moodle-block_ai_control + local_ai_manager — klassische Moodle-Block-/Activity-Plugins mit Capabilities, Settings, Personas, Chat-History, mehreren View-Modes (u.a. Floating Button). Genau das Vorbild für unsere Überarbeitung.
- **RWTH (Ritchy / RWTH2U):** RWTH-IT-Center betreibt „Ritchy" (Azure OpenAI, RAG, Qualitäts-Framework; blog.rwth-aachen.de/itc); RWTH2U-Projekte (LLM-Assistenzsysteme, KI-Tutoring Bauingenieurwesen, Henrik Thillmann) nutzen RAG-Ansätze. **Empfehlung: Kontakt mit Hr. Thillmann aufnehmen und klären, ob deren Lösung Moodle-Sicherheitsvorkehrungen bereits integriert und ob ein RAG-Anschluss für den SDG-Campus möglich ist.**

## 4. Umbau-Plan (klassisches Moodle-Plugin + Gäste-Chat + Backend getrennt)

1. db/access.php: Capability local_ai_system:use (Chat nutzen).
2. settings.php: Settings allowguest (Default AN — Gäste sollen ohne Login chatten), ratelimit_per_minute (pro IP), optional backendurl-Override.
3. **Neue Moodle-Seite chat.php:** bootstrapt Moodle (config.php), Gast-Semantik über Setting, rendert Chat-UI (Embed- und Vollmodus), injiziert sesskey + wwwroot in chat.js.
4. sse_endpoint.php: Moodle-Bootstrap, Gast-Politik über Setting, **sesskey-CSRF-Check** (chat.js sendet sesskey), session_write_close() vor dem Stream, Rate-Limit pro IP (+ X-Client-Id fürs Backend), Parameter über optional_param.
5. index.php: wird Moodle-Seite (Bootstrap) und reicht an die Chat-Rendering-Funktion durch (kein kaputter POST-Handler, kein hartkodierter Content im Embed).
6. tool_proxy.php / tools_proxy.php / diagram_proxy.php / download_plan.php: Moodle-Bootstrap + Capability-/Gast-Check; weiterhin rein serverseitig zum Backend.
7. auth_helper.php: echtes Moodle-Auth (isloggedin/require_login); Env AI_ALLOW_GUEST nur als Dev-Override.
8. Privacy-API (classes/privacy/provider.php): Export/Löschung der Chat-Nachrichten über den Moodle-GDPR-Fluss.
9. version.php-Bump, Install-/Upgrade-Test auf 8081 (Gast OHNE Login + eingeloggt), Regression: Widget-Button, Chat, Diagramm, PDF.

## 4b. Umsetzungsstatus (2026-08-18, getestet auf 8081)

- [x] db/access.php (Capability local/ai_system:use) + settings.php (allowguest=AN, ratelimit) + lang (de/en)
- [x] moodle_bootstrap.php: MOODLE_INTERNAL + config-Bootstrap vor allen Plugin-Helpern
- [x] chat.php: Moodle-Seite (Gast/Login-Politik, embed-Modus); index.php delegiert dorthin (alter POST-Handler entfernt)
- [x] sse_endpoint.php: POST-only, confirm_sesskey-CSRF (403 ohne), Rate-Limit aus Setting, session_write_close, X-Client-Id (User-ID/gehasht)
- [x] tool_proxy.php + tools_proxy.php + diagram_proxy.php + download_plan.php: Moodle-Bootstrap + Zugriffspolitik; tool_proxy zusätzlich sesskey-CSRF
- [x] chat.js: fetch-POST-Streaming mit sesskey (statt EventSource-GET); sesskey auch im tool_proxy-Call
- [x] db/install.xml + upgrade.php: userid-Feld + Index; Privacy-API (classes/privacy/provider.php): Export/Löschung über Moodle-GDPR-Fluss
- [x] version 2026081801 (Upgrade ausgeführt)
- [x] Tests: Gast OHNE Login (chat.php 200, sse/tool_proxy 403 ohne sesskey, 200 mit sesskey, Diagramm/PDF ok, FAB auf Startseite) und eingeloggt (Admin-Login ok, Capability-Pfad grün)
- [~] Chat-Antwort (LLM) aktuell extern geblockt: kiconnect rate-limit (Provider-seitig, trifft auch den Host) — kein Bug der Sicherheitsschicht; nach Cooldown wieder funktionsfähig

## 5. Architektur-Garantien (bleiben)

- **Backend bleibt getrennt von Moodle** (separater FastAPI-Prozess/Container; Kommunikation HTTPS + X-Backend-Secret; kein API-Key im Browser).
- **Gäste können chatten**, wenn die Site Gastzugang erlaubt und das Setting allowguest aktiv ist (Default AN) — ohne Login.
- Zustandsänderungen (Nachricht senden, Verlauf löschen) laufen über Moodle-Session/sesskey; Lesepfade (Seite, SVG/PDF über Proxies) unter derselben Gast-/Capability-Politik.

---
*deepseekHarness — Arbeitskopie cc-lernpfadgenerator_deepseekHarness*
