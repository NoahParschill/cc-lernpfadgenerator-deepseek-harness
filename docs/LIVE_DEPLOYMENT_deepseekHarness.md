# Live-Deployment-Checkliste: SDG Campus Chatbot-Plugin (deepseekHarness)

Stand: 2026-08-14T16:23:23.453Z · Ziel: Plugin auf https://sdg-campus.de/, Backend an der RWTH Aachen, Kommunikation HTTPS/TLS.

## 1. Was das Plugin jetzt kann (Stand dieser Kopie)

- **Seitenweiter Button:** `local_ai_system_before_footer()` (lib.php) injiziert auf JEDER Moodle-Seite einen schwebenden Chat-Button (FAB, unten rechts) + Overlay. Klick öffnet den Chatbot als iframe (`index.php?embed=1`). Im Live-Betrieb verifiziert auf Port 8081.
- **Chat:** SSE-Streaming (`sse_endpoint.php`), History (PHP-Session + Moodle-DB), Sprachregel, Tool-Calling gegen das Backend, Forced-Final-Answer statt Tool-Loop-Fehler, Grounding-Rules gegen Halluzinationen, Micro-Bachelor/Microdegree dauerhaft verneint.
- **Lernpfad-SVG:** Backend rendert die 5-Karten-Vorlage (`diagram_tools.py`), eingebunden über `[DIAGRAM]`-Tag -> `diagram_proxy.php` -> `GET /render-diagram`.
- **Plugin-Struktur:** version.php 2026081400 (Moodle 4.1+), db/services.php (Webservice-Funktionen), db/install.xml (Chat-Tabellen), lib.php (Navigation + FAB-Hook).

## 2. Voraussetzungen auf dem Live-Moodle (sdg-campus.de)

1. Plugin-Ordner `local/ai_system` (komplett, diese Kopie) nach `<moodledata>/local/ai_system` bzw. `<moodle>/local/ai_system` installieren.
2. `php admin/cli/upgrade.php --non-interactive` ausführen (registriert das Plugin + legt Chat-Tabellen an). Danach Caches purgen.
3. Konfiguration (eine der beiden Varianten):
   - **Empfohlen:** in Moodles config.php:
     `define('AI_BACKEND_URL', 'https://<rwth-backend-host>/execute');`
     und Umgebungsvariablen des Webservers: `MISTRAL_API_KEY`, `CHAT_MODEL=mistral-small-4-119b-2603`, `BACKEND_SECRET` (identisch mit Backend!), `AI_ALLOW_GUEST=1` (wenn auch Gäste chatten dürfen).
   - **Alternativ:** alles als Webserver-Umgebungsvariablen (php-fpm/Apache env).
4. `AI_CURL_SSL_VERIFY` NICHT setzen (TLS-Verifikation aktiv lassen).

## 3. Backend an der RWTH

1. Backend-Code = `backend/` aus DIESER Kopie (wichtig: neues `tools/diagram_tools.py` für die 5-Karten-SVG).
2. TLS: entweder direkt in uvicorn via `TLS_CERT_FILE`/`TLS_KEY_FILE` (entrypoint.sh unterstützt das) oder hinter nginx (`deploy/nginx.conf` als Vorlage) mit Proxy auf `/execute`, `/tools`, `/render-diagram`, `/health`, `/download-plan`.
3. Env: `DATABASE_URL` (PostgreSQL mit dem Modulkatalog), `BACKEND_SECRET` (= Wert aus Schritt 2.3), `PORT`, `HOST`, optional `API_KEY` (für translate_text).
4. Erreichbarkeit von Moodle aus: `https://<rwth-backend-host>/execute` muss vom Live-Webserver aus antworten (Header `X-Backend-Secret`).
5. CORS im Backend (server.py) erlaubt bereits `https://sdg-campus.de` — für die Server-zu-Server-Kommunikation (PHP -> Backend) irrelevant, aber für direkte Browser-Calls vorbereitet.

## 4. Betriebs-Hinweise (aus dem Benchmark gelernt)

- **Rate-Limits:** PHP-seitig 15 Anfragen/min pro Client-IP (`sse_endpoint.php`). Hinter einem Reverse-Proxy zählt sonst die Proxy-IP für ALLE Besucher -> `mod_remoteip`/`X-Forwarded-For` korrekt konfigurieren (nginx: `proxy_set_header X-Forwarded-For` + Apache mod_remoteip). Backend: 30/min pro `X-Client-Id` (Chat-Session).
- **Kosten:** kiconnect (Mistral) — API-Key nur serverseitig, nie im Frontend.
- **Gast-Zugang:** `AI_ALLOW_GUEST=1` erlaubt öffentliches Chatten (gewollt laut .env-Kommentar); sonst weglassen -> nur eingeloggte Nutzer.
- **CSRF/Origin:** `sse_endpoint.php` akzeptiert Origin `sdg-campus.de` bereits.
- **Datenbank:** Chat-History läuft in die Moodle-DB (`local_ai_mcp_messages`); Löschung via Chat-UI (delete_chat).

## 5. Restarbeiten vor Übergabe (Empfehlung)

- Entscheidung: Gäste-Chat ja/nein (AI_ALLOW_GUEST).
- Echte TLS-Zertifikate für das RWTH-Backend (nicht die Dev-Certs aus deploy/certs).
- `index.php` enthält hartkodierte sdg-campus.de-Bilder/Links (Landing-Inhalte) — im Embed-Modus ausgeblendet, für die Vollbild-Variante prüfen.
- Optional: Modell-Test nach Deployment (Chat + Diagramm) auf der Live-Seite.

---
*deepseekHarness — Arbeitskopie cc-lernpfadgenerator_deepseekHarness*