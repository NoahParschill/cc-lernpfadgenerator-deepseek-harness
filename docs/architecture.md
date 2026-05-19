# 🏗️ Architektur

Der KI Modulpfadgenerator setzt auf eine entkoppelte, hochperformante Multi-Tier-Architektur. Statt klassischen, statischen REST-Schnittstellen für jede Entität nutzt das System einen **AI Agent / Tool-Server Ansatz** via Mistral Tool Calling.

---

## 🔧 Systemkomponenten & Datenfluss

Der Datenfluss ist vollständig asynchron und unterstützt Live-Streaming (SSE) vom Sprachmodell bis in den Browser des Studierenden:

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

### 1. Frontend (Moodle Plugin)

* **Schnittstelle:** Integriert sich nativ via `lib.php` in die globale Navigation von Moodle.
* **Chat-Orchestrator (`api_client.php`):** Verwaltet die Konversationen mit dem Modell `mistral-large-latest`. Er definiert die System-Prompts, lädt die Plattform-Kontextdatei `context.md` einmalig pro Chat-Session und stellt der KI die JSON-Schemas der verfügbaren Datenbank-Tools bereit.
* **Kontext-System (`context.md`):** Markdown-Datei mit kompaktem SDG-Campus-Plattformwissen (Kursarten, Zertifikate, FAQ, KI-Regeln). Wird statisch gecached und bei jeder Session-Initialisierung einmalig in den System-Prompt injiziert.
* **API-Key-Sicherheit:** Der Mistral-API-Key wird ausschließlich über die `.env`-Datei bereitgestellt (via `docker-compose.yml` → `getenv()`). Keine hartcodierten Secrets im Code.
* **Streaming-Endpoint (`sse_endpoint.php` & `chatbot.js`):** Implementiert eine native Server-Sent-Events (SSE) Verbindung. Das JavaScript-Modul rendert eingehende Fragmente live als HTML (mithilfe von `marked.js` und `DOMPurify`).
* **Test-Suite (`tests/`):** 42 automatisierte Verbindungstests (Dateisystem, PHP-Syntax, Backend, Mistral API, Moodle, E2E). Werden via `.gitlab-ci.yml` automatisch bei jedem Push ausgeführt.

### 2. Backend (FastAPI Tool-Server)

* **Framework:** FastAPI, lauscht intern auf Port 5000.
* **Zentraler Endpoint (`/execute`):** Nimmt ein ToolCall-Modell (Funktionsname und Argument-Dictionary) entgegen und ruft die entsprechende Python-Logik dynamisch auf.
* **Datenbank-Treiber (`db_manager.py`):** Nutzt den modernen `psycopg` (v3) Treiber mit einem integrierten `ConnectionPool` (`min_size=1`, `max_size=10`), um Latenzen bei Datenbankanfragen zu minimieren.

### 3. Datenbank (PostgreSQL)

* **Speicherort:** Speichert alle Entitäten des SDG Campus (Module, Details, SDGs, Zertifikate).
* **Fuzzy-Textsuche:** Nutzt die PostgreSQL-Erweiterung `pg_trgm` (Trigramme) über einen GIN-Index (`idx_modules_name_trgm`) auf der Tabelle `modules`, um fehlertolerante Suchen zu ermöglichen.

---

## 🗃️ Relationales Datenbankschema

Das relationale PostgreSQL-Schema ist in fünf Kerntabellen strukturiert:

* **`modules`:** Enthält Metadaten zu den Kursen (`module_code`, `module_name`, `ects_credits`, `origin_university`, `course_type`, `delivery_format`).
* **`sdgs`:** Listet die 17 Sustainable Development Goals mit ID, Titel und Beschreibungen.
* **`module_details`:** Hält pädagogische Vertiefungen bereit (`abstract`, `learning_outcomes`, Kompetenz-Arrays, `exam_type`). Über einen Fremdschlüssel mit `ON DELETE CASCADE` an `modules` gekoppelt.
* **`certificates`:** Definiert Zertifikate (z. B. das Zertifikat Nachhaltige Entwicklung, benötigte ECTS: 10).
* **`certificate_modules`:** Eine n:m-Verknüpfungstabelle, die festlegt, welche Module für welche Zertifikate anrechenbar sind.

---

## 💾 Moodle-Seitige Speicherung (`install.xml`)

Zusätzlich legt das Moodle-Plugin bei der Installation eine performante Tabelle namens `local_ai_mcp_messages` in der Moodle-Datenbank (MariaDB) an. 

Sie speichert den persistenten Verlauf (`session_id`, `role`, `content`, `timecreated`) mit einem dedizierten Index (`session_idx`) für sekundenschnelles Laden vergangener Chats.