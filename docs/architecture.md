# :material-sitemap: Architecture

The AI Learning Path Generator uses a decoupled, high-performance **multi-tier architecture** with an **AI Agent / Tool-Server approach** powered by Mistral's tool calling.

---

## :material-cable-data: System Components & Data Flow

```mermaid
flowchart TD
    A["🧑‍🎓 Moodle UI / Browser"] -->|1. EventSource / SSE| B["🐘 Moodle PHP Frontend"]
    B -->|2. Prompt + History + Tools| C["🤖 Mistral AI API"]
    C -->|3. Tool-Call Decision JSON| B
    B -->|4. POST /execute| D["🐍 FastAPI Backend"]
    D -->|5. Connection Pool / SQL| E["🗄️ PostgreSQL DB"]
    E -->|6. Raw Data| D
    D -->|7. JSON Result| B
    B -->|8. Final Context Stream| C
    C -->|9. Text-Delta Chunks| B
    B -->|10. Live Markdown Chunks| A
```

!!! info "Data Flow Explanation"

    1.  User sends a message in the chat UI
    2.  PHP sends prompt + tool definitions to Mistral
    3.  Mistral decides which tool to call (or answers directly)
    4.  PHP forwards the tool call to the Python backend
    5.  Backend queries PostgreSQL via connection pool
    6.  Raw data flows back to the backend
    7.  Backend returns structured JSON
    8.  PHP sends tool results back to Mistral
    9.  Mistral generates streaming text-delta chunks
    10.  PHP relays them as SSE to the browser

---

## :material-monitor-dashboard: 1. Frontend — The Chat Interface

### Component Map

| Component | Description |
|-----------|-------------|
| **`index.php`** | SDG Campus landing page + floating AI button + chat overlay. Complete homepage (hero, SDG course cards, partner universities, challenges) + integrated chat. |
| **`api_client.php`** | Chat orchestrator. Manages conversations with `mistral-large-latest`, defines system prompts, loads `context.md`, exposes 9 tools, stores chat history per `session_id`. **The core AI integration layer.** |
| **`sse_endpoint.php`** | SSE streaming endpoint. Accepts `session_id`, `message`, and optional `history` JSON. Streams AI responses in real-time. |
| **`context.md`** | Platform context. Compact SDG Campus knowledge (course types, certificates, FAQ, AI rules). Injected into the system prompt once per session. |
| **`chatbot_api.php`** | Moodle Web Services. Defines WS functions: `send_message`, `load_chat_list`, `load_chat_history`, `save_message`, `delete_chat`. |
| **`chat_history.php`** | Moodle DB helper. Reads/writes `local_ai_mcp_messages` for logged-in users. Falls back gracefully if Moodle is unavailable. |
| **`style.css`** | Chat widget styles. |
| **`lib.php`** | Moodle navigation. Adds the "KI Modulpfadgenerator" menu item to the Boost sidebar. |

### Chat Features in Detail

<div class="grid cards" markdown>

-   :fontawesome-solid-circle: **Floating AI Button**

    Fixed-position button (bottom-right), opens the chat overlay. An animated arrow points to it on first visit.

-   :material-window-maximize: **Chat Overlay**

    Slides in from the right via CSS `transform: translateX()`. 60vw wide, max 900px, min 380px.

-   :material-view-list: **Chat Sidebar**

    Toggle via :material-menu: button. Shows all chats from `localStorage`. Create, switch, and delete chats.

-   :material-message-text: **Per-Chat Context**

    Last 10 messages sent as `history` parameter. Follow-up questions work naturally.

-   :material-markdown: **Markdown Rendering**

    Rendered with `marked.js`, sanitized with `DOMPurify`. Tables, code blocks, blockquotes, headings — all formatted.

-   :material-arrow-down-bold-box: **Auto-Scroll**

    Chat body scrolls down automatically with each new message.

-   :material-palette: **Light Theme**

    Clean white header, dark text, black UI elements, red pointer accents.

-   :material-cellphone: **Responsive**

    60vw on desktop, full width on mobile. Sidebar collapses on narrow screens.

</div>

---

## :material-server: 2. Backend — FastAPI Tool Server

| Component | Description |
|-----------|-------------|
| **`server.py`** | FastAPI server on port 5000. Single endpoint: `POST /execute`. 9 registered Python tools. Also exposes `GET /health` for Docker health checks. |
| **`db_manager.py`** | PostgreSQL connection pool (`psycopg` v3). Retry logic with exponential backoff. All settings configurable via environment variables. |
| **`tools/module_tools.py`** | `search_modules`, `get_module_full_details` — fuzzy search and detail queries. |
| **`tools/sdg_tools.py`** | `list_all_sdgs`, `get_modules_by_sdg` — SDG listings and module assignment. |
| **`tools/cert_tools.py`** | `list_certificates`, `get_certificate_structure`, `search_certificates`, `get_certificates_by_module`, `check_certificate_progress` — full certificate management. |

### Resilience Features

-   **Connection retry with exponential backoff** — gracefully handles Docker startup ordering
-   **Structured logging** — every tool execution and error is logged
-   **Health check endpoint** — verifies database connectivity
-   **Proper HTTP status codes** — 404 for unknown tools, 500 for internal errors, no blanket 200

---

## :material-database: 3. Database — PostgreSQL

### Schema Overview

| Table | Records | Purpose |
|-------|:-------:|---------|
| `modules` | 37 | Core course data (code, name, SDG, type, ECTS, university) |
| `sdgs` | 17 | The 17 Sustainable Development Goals |
| `module_details` | 37 | Pedagogical depth (abstract, outcomes, competencies, content, exam) |
| `certificates` | 1 | Certificate definitions (name, required ECTS) |
| `certificate_modules` | n:m | Which modules count for which certificates |

### Performance Features

-   **Trigram fuzzy search** — `pg_trgm` GIN index on `module_name` for typo-tolerant search
-   **Indexed lookups** — on `sdg_id`, `course_type`, `origin_university`
-   **Joined queries** — `check_certificate_progress` uses a single optimized JOIN instead of two round-trips

---

## :material-shield-key: 4. API Key Security

```mermaid
flowchart LR
    A[".env file<br/><small>ignored by git</small>"] -->|"${MISTRAL_API_KEY}"| B["docker-compose.yml"]
    B -->|environment variable| C["Moodle Container"]
    C -->|getenv()| D["api_client.php"]
    D -->|Bearer Auth| E["🤖 Mistral API"]
```

1.  Key stored in `.env` (in `.gitignore` — never committed)
2.  `docker-compose.yml` references it via `${MISTRAL_API_KEY}`
3.  `api_client.php` loads it via `getenv('MISTRAL_API_KEY')`
4.  Throws an exception if the key is missing — no silent fallback

---

## :material-test-tube: 5. Test Suite

Located in `tests/` — 42 tests across 6 classes, run automatically via GitLab CI on every push.

| Test Class | Tests | What it verifies |
|------------|:-----:|-----------------|
| `TestFileSystem` | 32 | All ~50 project files exist, no hardcoded keys, model name |
| `TestPHPSyntax` | 6 | PHP lint for all PHP files |
| `TestBackend` | 6 | Health check, tool calls, 404 handling |
| `TestMistralAPI` | 3 | API key validity, chat call, tool calling |
| `TestMoodleFrontend` | 3 | index.php accessible, context.md served, SSE endpoint |
| `TestEndToEnd` | 2 | Backend-to-DB, certificate calculation |

[:octicons-arrow-right-24: Full test documentation](testing.md)
