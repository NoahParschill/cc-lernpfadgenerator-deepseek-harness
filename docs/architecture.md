# Architektur

Die Anwendung folgt einer **Mehrschicht-Architektur** mit einem **KI-Agenten / Tool-Server-Ansatz** — die KI steuert 21 registrierte Python-Datenbankfunktionen via strukturierte Tool-Calls.

---

## Datenfluss

```mermaid
flowchart TD
    A["Moodle Browser"] -->|1. SSE Stream| B["PHP Frontend"]
    B -->|2. Prompt + History + Tools| C["KIconnect API"]
    C -->|3. Tool-Call [TOOL_CALLS]| B
    B -->|4. POST /execute| D["FastAPI Backend"]
    D -->|5. SQL Query| E["PostgreSQL"]
    E -->|6. Rohdaten| D
    D -->|7. JSON Result| B
    B -->|8. Tool-Ergebnis + Prompt| C
    C -->|9. Finale Antwort (Stream)| B
    B -->|10. Token-Chunks| A
```

---

## 1. Frontend — Chat Interface

| Komponente | Beschreibung |
|-----------|-------------|
| **`index.php`** | Moodle-Seite mit eingebettetem Chat-Overlay |
| **`api_client.php`** | Chat-Orchestrator: System-Prompt, 21 Tool-Definitionen, SSE-Streaming, Tool-Loop, History-Management |
| **`chat.js`** | Client-Logik: SSE-Streaming, Dark Mode, Starter-Chips, Option-Buttons, localStorage-Persistenz |
| **`styles.css`** | Styling: Dark Mode, Welcome Card, SDG-Grid, Ergebnis-Chips, FAB-Animation |
| **`sse_endpoint.php`** | SSE-Endpoint: Session-Management, Output-Buffer-Management, Chat-History-Integration |
| **`diagram_proxy.php`** | Metro-Map-SVG-Proxy (Cache: no-cache) |
| **`download_plan.php`** | PDF-Download-Proxy |

### Chat-Features

<div class="grid cards" markdown>

-   **FAB (Floating Action Button)**

    85px weißer Kreis mit minimalistischem Roboter-SVG. Windrad-Animation (grün, gestrichelt, 10s Rotation). Clean/akademisch — kein Cartoon-Look.

-   **Chat-Overlay**

    Slide-in von rechts (Desktop) oder unten (Mobile). Chat-Fenster 420px breit.

-   **Dark Mode**

    Automatisch (`prefers-color-scheme`) + manueller Toggle. Schwarz/Grau/Weiß mit grünen Akzenten (#2E7D32).

-   **Persistenter Chat**

    Chat-Verlauf in localStorage. Option-Buttons, Starter-Chips und Willkommens-Nachricht überleben Reload. Der zuletzt aktive Chat wird wiederhergestellt.

-   **Starter-Chips**

    4 klickbare Kacheln: Module finden, Zertifikat erklärt, Aktuelle Kurse, Überrasch mich.

-   **Ergebnis-Chips**

    Modul-Auflistungen als farbige Container (grün/teal abwechselnd). Kein Fließtext.

-   **SDG-Grid**

    17 klickbare SDG-Kacheln mit offiziellen UN-Farben. Wird aus `[SDG_GRID]`-Tag gerendert.

-   **Sicherheit**

    Markdown über `marked.js` + `DOMPurify`. Keine Inline-Script-Ausführung.

</div>

---

## 2. Backend — FastAPI Tool-Server

| Komponente | Beschreibung |
|-----------|-------------|
| **`server.py`** | FastAPI auf Port 5000. `POST /execute`, `GET /health`, `GET /saved-paths`. Rate-Limited (30/min), CORS, Security-Header |
| **`db_manager.py`** | PostgreSQL Connection-Pool mit exponentiellen Backoff-Retries |
| **`tools/module_tools.py`** | 8 Tools: Suche, Fuzzy-Suche, Volltext, Details, Vergleich, Semester, Workload |
| **`tools/cert_tools.py`** | 6 Tools: Zertifikate, Struktur, Fortschritt, Dashboard |
| **`tools/sdg_tools.py`** | 2 Tools: SDG-Liste, SDG-Modul-Zuordnung |
| **`tools/diagram_tools.py`** | Metro-Map-SVG-Generator (U-Bahn-Stil, gruppierte Linien) |
| **`tools/pdf_tools.py`** | PDF-Lernplan-Generator (fpdf2 + cairosvg) |
| **`tools/saved_paths_tools.py`** | Lernpfad-Persistenz (CRUD) |
| **`tools/utils.py`** | Shared Helpers: Name→Code-Resolution, ECTS-Berechnung |

Gesamt: **21 registrierte Tools** im `TOOLS`-Dictionary.

---

## 3. Datenbank — PostgreSQL

| Tabelle | Einträge |
|---------|:------:|
| `modules` | 37 |
| `sdgs` | 17 |
| `module_details` | 37 |
| `certificates` | 1 |
| `certificate_modules` | 37 |
| `saved_learning_paths` | dynamisch |

Performance: `pg_trgm` GIN-Index für Fuzzy-Suche.

---

## 4. Sicherheit

- API-Key über `getenv()` — nie hartcodiert
- `.env` in `.gitignore`
- CORS auf `sdg-campus.de` + `localhost:8080` beschränkt
- Rate-Limiting: 30 Requests/Minute
- Security-Header: `X-Content-Type-Options`, `X-Frame-Options`, `HSTS`, `no-store`
- `.htaccess`: SSE-No-Gzip, Zugriffsschutz

---

## 5. CI/CD

GitLab CI Pipeline mit 3 Stages:
- **Lint:** PHP-Syntax-Check + Datei-Existenz-Test
- **Test:** Externe API, Docker-Integration, Backend, E2E
- **Deploy:** GitLab Pages (Dokumentation)
