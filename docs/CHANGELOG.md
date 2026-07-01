# Changelog — cc-lernpfadgenerator Chatbot Fixes

## 2026-07-01 — Regression-Fixes (Tasks 1-10)

### Task 1: Timeout-Handling & progressiver Fallback
- Tool-Loop curl-Timeout: 120s → 45s (erster Versuch) / 60s (Retry)
- Streaming-Timeout: 120s → 90s
- Bei curl-Fehler/Timeout: automatischer Fallback zu direktem Streaming-Call ohne Tools
- Bei zweitem aufeinanderfolgenden Timeout: freundliche Fehlermeldung statt Empty Response
- JSON-Parse-Robustness: invalides API-Format wird abgefangen, Fallback-Nachricht gesendet
- Buffer-Flush am Ende des SSE-Streams (letzte Zeile ohne \n)
- curl-Fehler-Logging via error_log()

### Task 4: Halluzinations-Schutz (ECTS-RECHNUNG)
- Neue Prompt-Regel "ECTS-RECHNUNG & MODUL-KOMBINATIONEN":
  - Bei ECTS-Summen-Fragen: get_certificate_structure aufrufen
  - Korrekt addieren mit echten ECTS-Werten, keine erfundenen Module
  - Offene Aussage wenn Kombination nicht erreichbar
  - Kein Overuse: nur bei spezifischen Planungsfragen, nicht bei Faktenfragen
  - Faustregel als Hintergrundwissen (Challenges=1 ECTS, Kurse=2 ECTS), nie als Fakt ausgeben

### Task 5: Frontend-Safety-Net
- Bereits vorhanden: chat.js strippt [TOOL_CALLS], [OPTIONS], [SDG_GRID], [TIMELINE], [SELECT], [DIAGRAM]
- Abdeckung in addBotMsg() (Zeilen 143-160) und Live-Streaming (Zeilen 305-325)
- Keine Änderungen nötig

### Task 6: Empty-Response-Fallback
- sse_endpoint.php: wenn $full_response leer/whitespace, wird Fallback-Nachricht via SSE gesendet
- "Entschuldigung, ich konnte keine Antwort generieren..."
- Danach [DONE]-Signal und DB-Speicherung der Fallback-Nachricht

### Task 7: Duplicate-Detection
- Prüft letzte 3 Assistant-Nachrichten in History auf Duplikate
- Normalisiert Whitespace, ignoriert kurze Nachrichten (<10 Zeichen)
- Bei Duplikat: Antwort wird nicht in History gespeichert (verhindert Wiederholungs-Loops)
- Logging via error_log()

### Task 8: Regression-Test-Suite
- tests/chatbot_regression_test.py: paralleler Test aller 50 Fragen
- Extrahiert Fragen aus sdg_fehlerhafte_antworten.txt
- SSE-Parsing, Fehlererkennung (EMPTY, TOOL_CALL_VISIBLE, API_ERROR, TIMEOUT)
- ThreadPoolExecutor mit 5 parallelen Workern
- Detaillierter Report in test_results.txt

### Task 9: 50-Fragen-Durchlauf
- Siehe test_results.txt für aktuelle Ergebnisse

### Task 10: Dokumentation
- docs/CHANGELOG.md erstellt

## Vorherige Fixes (16.-17.06.2026)

### 16.06. — Bugfixes & Prompt-Regeln
- config.php-Permissions-Fix (640→644, docker-compose command:)
- API-Key =-Stripping-Fix (Shell-Env statt .env)
- Datenleichen entfernt (Discord-Webseite, totes AMD-Modul, __pycache__)
- 50 Testfragen analysiert, Fehlerkategorien klassifiziert
- 8 Edge-Case-Prompt-Regeln (DEADLINES, STIPENDIEN, APP, VERGLEICHE, etc.)
- TOOL_CALLS-Leak-Fix in Fallback-Pfad
- displayLabel-Persistenz über Reload

### 17.06. — Prompt-Erweiterungen & Chat-Persistenz
- 4 neue Prompt-Regeln (SICHERHEIT, MEDIZIN, MULTI-STEP, OFF-TOPIC)
- match_modules_by_interests Tool (semantische Interessen-Suche)
- Chat-History-Overflow-Fix (maxHistory 10→20, Truncation 500 Zeichen)
- Welcome-as-Message Pattern (überlebt Reload)
- localStorage-Defense (JSON-Parse try/catch)
- [OPTIONS]-Stripping ohne [/OPTIONS] (defensives Fallback)
- GitLab CI Pipeline gefixt (Linux-Commands, Shell Executor)
