# :material-sitemap: Architecture

The AI Learning Path Generator uses a decoupled **multi-tier architecture** with an **AI Agent / Tool-Server approach** powered by Mistral (via KIconnect) tool calling.

---

## :material-cable-data: System Components & Data Flow

```mermaid
flowchart TD
    A["🧑‍🎓 Moodle UI / Browser"] -->|1. EventSource / SSE| B["🐘 Moodle PHP Frontend"]
    B -->|2. Prompt + History + Tools| C["🤖 KIconnect API"]
    C -->|3. Tool-Call Decision JSON| B
    B -->|4. POST /execute| D["🐍 FastAPI Backend"]
    D -->|5. Connection Pool / SQL| E["🗄️ PostgreSQL DB"]
    E -->|6. Raw Data| D
    D -->|7. JSON Result| B
    B -->|8. Final Context Stream| C
    C -->|9. Text-Delta Chunks| B
    B -->|10. Live Markdown Chunks| A
```

---

## :material-monitor-dashboard: 1. Frontend — The Chat Interface

### Component Map

| Component | Description |
|-----------|-------------|
| **`index.php`** | SDG Campus landing page + floating AI button + slide-in chat overlay. Complete homepage (hero, SDG cards, courses, partners, challenges) + integrated chat. |
| **`api_client.php`** | Chat orchestrator. Manages conversations with `mistral-small-4-119b-2603` via KIconnect, defines system prompts, exposes 9 tools, stores chat history per `session_id`. |
| **`sse_endpoint.php`** | SSE streaming endpoint. Accepts `session_id` + `message`, streams AI responses in real-time. |
| **`context.md`** | Platform context. Protected by `.htaccess` (403 on direct access). |
| **`chatbot_api.php`** | Moodle Web Services definitions. |
| **`chat_history.php`** | Moodle DB helper for `local_ai_mcp_messages`. |

### Chat Features

<div class="grid cards" markdown>

-   :fontawesome-solid-circle: **Bender AI Button**

    Fixed 100px circular button (bottom-right) with animated SVG robot face. Antenna wobbles, LED eyes blink, mouth animates when streaming. Orange "Hey, klick mich!" pointer fades on first click.

-   :material-window-maximize: **Chat Overlay**

    Slides in from the right (desktop) or bottom (mobile portrait). 80vw max 1100px. Responsive: full-width on narrow screens, bottom-sheet on portrait.

-   :material-view-list: **Chat Sidebar**

    White sidebar with chat history. Toggle via hamburger menu. New chat, delete, switch — all via `localStorage`.

-   :material-message-text: **Per-Chat Context**

    History stored server-side in PHP session, not as GET parameter (avoids 414 URI too long errors).

-   :material-markdown: **Markdown Rendering**

    Rendered with `marked.js`, sanitized with `DOMPurify`. Tables, code, blockquotes, headings.

-   :material-palette: **White Theme**

    Clean white + dark accents. SDG-inspired accent colors (orange `#FF643C`, green tones).

-   :material-cellphone: **Mobile Optimized**

    Chat slides from bottom in portrait mode. FAB shrinks to 80px. Sidebar collapses.

</div>

---

## :material-server: 2. Backend — FastAPI Tool Server

| Component | Description |
|-----------|-------------|
| **`server.py`** | FastAPI on port 5000. `POST /execute` + `GET /health`. Rate-limited (30/min), CORS-restricted, security headers. |
| **`db_manager.py`** | PostgreSQL connection pool with exponential backoff retry. |
| **`tools/module_tools.py`** | `search_modules`, `get_module_full_details` |
| **`tools/sdg_tools.py`** | `list_all_sdgs`, `get_modules_by_sdg` |
| **`tools/cert_tools.py`** | `list_certificates`, `get_certificate_structure`, `search_certificates`, `get_certificates_by_module`, `check_certificate_progress` |

---

## :material-database: 3. Database — PostgreSQL

| Table | Records | Purpose |
|-------|:-------:|---------|
| `modules` | 37 | Core course data |
| `sdgs` | 17 | The 17 SDGs |
| `module_details` | 37 | Pedagogical content |
| `certificates` | 1 | Certificate definitions |
| `certificate_modules` | n:m | Module-certificate assignments |

Performance: `pg_trgm` GIN index, indexed `sdg_id`/`course_type` lookups.

---

## :material-shield-key: 4. API Key Security

```
.env (gitignored) → docker-compose.yml → enviroment variable → getenv()
```

-   Key stored in `.env` — never in git
-   `api_client.php` uses `getenv('MISTRAL_API_KEY')` — throws exception if missing
-   Windows system variables can override `.env` — remove stale entries if needed

---

## :material-test-tube: 5. Test Suite

42 tests across 6 classes, run via GitLab CI on every push.

| Test Class | Tests | What it verifies |
|------------|:-----:|-----------------|
| `TestFileSystem` | 32 | File existence, no hardcoded keys, model name |
| `TestPHPSyntax` | 6 | PHP lint |
| `TestBackend` | 6 | Health, tool calls, DB connection |
| `TestExternalAPI` | 3 | KIconnect reachable, chat, tool calling |
| `TestMoodleFrontend` | 3 | index.php, context.md (403), SSE endpoint |
| `TestEndToEnd` | 2 | Backend-to-DB, certificate calculation |
