# 🏗️ Architektur

Der KI Modulpfadgenerator setzt auf eine entkoppelte, hochperformante Multi-Tier-Architektur mit einem **AI Agent / Tool-Server Ansatz** via Mistral Tool Calling.

---

## 🔧 Systemkomponenten & Datenfluss

```mermaid
flowchart TD
    A[Moodle UI / Browser] -->|1. EventSource / SSE| B[Moodle PHP Frontend]
    B -->|2. Prompt + Verlauf + Tools| C[Mistral AI API]
    C -->|3. Tool-Call Entscheidung JSON| B
    B -->|4. POST /execute| D[FastAPI Backend]
    D -->|5. Connection Pool / SQL| E[(PostgreSQL DB)]
    E -->|6. Rohdaten| D
    D -->|7. JSON Result| B
    B -->|8. Finaler Kontext-Stream| C
    C -->|9. Text-Delta Chunks| B
    B -->|10. Live Markdown Chunks| A
```

---

### 1. Frontend – Die Chat-Oberfläche

| Komponente | Beschreibung |
|-----------|-------------|
| **`index.php`** | SDG-Campus Landingpage + Floating AI Button + Chat-Overlay. Enthält komplette Startseite (Hero, SDG-Kurskarten, Partner-Unis, Challenges) und das Chat-Interface als Overlay. |
| **`api_client.php`** | Chat-Orchestrator. Verwaltet Konversationen mit `mistral-large-latest`, definiert System-Prompts, lädt `context.md` und stellt die 9 Tools bereit. Speichert Chat-History per `session_id`. |
| **`sse_endpoint.php`** | SSE-Streaming-Endpoint. Nimmt `session_id`, `message` und optional `history` (JSON) entgegen. Lädt Kontext aus URL-Parameter, ruft Mistral auf, streamt Antwort. |
| **`context.md`** | Plattform-Kontext. Kompaktes SDG-Campus-Wissen (Kursarten, Zertifikate, FAQ, KI-Regeln). Wird einmalig pro Session in den System-Prompt injiziert. |
| **`chatbot_api.php`** | Moodle Web Service. Definiert WS-Funktionen: `send_message`, `load_chat_list`, `load_chat_history`, `save_message`, `delete_chat`. |
| **`chat_history.php`** | Moodle-DB-Helfer. Liest/schreibt `local_ai_mcp_messages` für eingeloggte Nutzer. |
| **`style.css`** | Chat-Widget-Styling. |
| **`lib.php`** | Moodle-Navigation. Fügt Menüpunkt "KI Modulpfadgenerator" hinzu. |

**Chat-Features im Detail:**
- **Floating AI Button:** Fixierter Button rechts unten (`position: fixed`), öffnet Chat-Overlay.
- **Animated Pointer:** Wackelnder Pfeil mit "Hey! Klick mich!" – verschwindet nach Klick.
- **Chat-Overlay:** Slide-in von rechts via CSS `transform: translateX()`. 60vw breit, max 900px.
- **Chat-Sidebar:** Rechts im Overlay über ☰-Button. Zeigt alle Chats aus `localStorage`. Wechseln, löschen, neu anlegen.
- **Per-Chat-Kontext:** Beim Senden werden die letzten 10 Nachrichten als `history`-Parameter mitgesendet. Der Bot kann Folgefragen beantworten.
- **Markdown-Rendering:** Bot-Antworten werden mit `marked.js` gerendert und mit `DOMPurify` gesäubert. Tabellen, Code-Blöcke, Blockquotes, Überschriften – alles formatiert.
- **Autoscroll:** Chat-Body scrollt automatisch bei neuen Nachrichten nach unten (`chatBox.scrollTop = chatBox.scrollHeight`).
- **Weißes Theme:** Header weiß mit schwarzem Text, schwarze UI-Elemente, rote Pfeil-Akzente.
- **Responsive:** Breite passt sich an (60vw Desktop, 100% mobil). Sidebar klappt ein.

### 2. Backend (FastAPI Tool-Server)

| Komponente | Beschreibung |
|-----------|-------------|
| **`server.py`** | FastAPI-Server auf Port 5000. Einziger Endpoint: `POST /execute`. 9 registrierte Python-Tools. |
| **`db_manager.py`** | PostgreSQL-Connection-Pool (`psycopg` v3). Retry-Logic mit Backoff. Env-konfigurierbar. |
| **`tools/module_tools.py`** | `search_modules`, `get_module_full_details` – Fuzzy-Suche und Detailabfrage. |
| **`tools/sdg_tools.py`** | `list_all_sdgs`, `get_modules_by_sdg` – SDG-Listen und -Zuordnung. |
| **`tools/cert_tools.py`** | `list_certificates`, `get_certificate_structure`, `search_certificates`, `get_certificates_by_module`, `check_certificate_progress` – Zertifikats-Management. |

### 3. Datenbank (PostgreSQL)

- **5 Kerntabellen:** `modules` (37 Kurse), `sdgs` (17 SDGs), `module_details` (pädagogische Vertiefungen), `certificates` (1 Zertifikat), `certificate_modules` (n:m-Verknüpfung).
- **Fuzzy-Suche:** `pg_trgm`-Extension mit GIN-Index für fehlertolerante Modulsuche.

---

## 🔐 API-Key-Sicherheit

1. Key in `.env`-Datei (nicht im Repository – `.gitignore` blockt `.env`)
2. `docker-compose.yml` liest `${MISTRAL_API_KEY}` aus `.env`
3. `api_client.php` holt Key via `getenv('MISTRAL_API_KEY')`
4. In Docker-Container injiziert

---

## 🧪 Test-Suite (`tests/`)

42 Tests in 6 Klassen:

| Test | Was wird geprüft |
|------|-----------------|
| `TestFileSystem` | Alle Projektdateien existieren, kein Hardcoded-Key, Modellname |
| `TestPHPSyntax` | PHP-Lint für alle PHP-Dateien |
| `TestBackend` | FastAPI-Health, Tool-Calls (SDGs, Module, Zertifikate), 404-Handling |
| `TestMistralAPI` | API-Key gültig, Chat-Call, Tool-Calling |
| `TestMoodleFrontend` | index.php erreichbar, context.md ausgeliefert |
| `TestEndToEnd` | Backend-zu-DB, Zertifikatsberechnung |

Automatisch via `.gitlab-ci.yml` in der GitLab Pipeline bei jedem Push.
