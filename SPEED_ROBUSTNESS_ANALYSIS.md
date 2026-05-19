# Speed & Robustness Analysis — cc-lernpfadgenerator

## 1. CRITICAL — DOCUMENTATION vs. CODE MISMATCHES

### 1.1 Plugin Path Inconsistency (BROKEN LINK)
- **Code path:** `frontend/moodle_plugin/local/ai_system/`
- **lib.php hardcodes:** `/local/ai_mcp_chatbot/index.php` → points to nonexistent path
- **install.xml PATH:** `local/ai_mcp_chatbot/db` → conflicts with actual plugin folder
- **Impact:** Plugin will not register in Moodle navigation. Install DB upgrade may fail or create table in wrong location.

### 1.2 Model Name Mismatch
- **api_client.php uses:** `mistral-small-latest`
- **Architecture docs state:** `mistral-large-latest`
- **Impact:** Confusion during debugging. Expected capabilities differ.

### 1.3 Nonexistent Column: `color_code`
- **`sdg_tools.py` queries:** `SELECT id, title, color_code FROM sdgs`
- **Schema (`01_create_schema.sql`):** Table `sdgs` has columns `id`, `title`, `description` — no `color_code`
- **Seed (`02_insert_sdg.sql`):** Inserts only `id` and `title`, no `color_code`
- **Impact:** `list_all_sdgs()` always fails with column-not-found error. Fundamental tool call breaks.

### 1.4 API Doc Claims Non-Existent Feature
- **Docs (usage.md) claim:** "Status-Badges" like `🔍 Datenbank-Check: search_modules aufgerufen: 3 Einträge gefunden` appear during streaming.
- **Code:** No such status-badge logic exists anywhere. Streaming only shows raw text chunks.
- **Impact:** Users expect transparency feedback that never materializes.

### 1.5 History Persistence Claim vs. Reality
- **Docs:** "Vergangene Unterhaltungen werden persistent in der Moodle-Datenbank gespeichert"
- **Code:** History stored in `$_SESSION['sdg_chat_history']` (PHP file-based session). Not persistent across browser restarts if session expires. install.xml table `local_ai_mcp_messages` exists but **no PHP code writes to it**.

### 1.6 Admin Guide Typo
- **admin_guide.md:** `docker captions mcp_backend` — should be `docker logs mcp_backend`

### 1.7 `lib.php` Points to Wrong Location
- Uses `new moodle_url('/local/ai_mcp_chatbot/index.php')` — should be `/local/ai_system/index.php`. Navigation link will 404.

---

## 2. SECURITY ISSUES (IMMEDIATE)

### 2.1 Hardcoded Mistral API Key
- **File:** `api_client.php`, line: `private $apiKey = 'REDACTED_DEEPSEEKHARNESS'`
- **Risk:** Leaked in Git, visible to anyone with filesystem/code access. No `.env` or secret injection.
- **Fix:** Load from environment variable, never hardcode.

### 2.2 Guest Access Enabled (`loginrequired => false`)
- **File:** `services.php`, lines 17 & 26
- **Risk:** Unauthenticated users can call the AI chat API endpoints.
- **Fix:** Set `loginrequired => true`.

### 2.3 No Input Sanitization on SSE Endpoint
- **File:** `sse_endpoint.php` — `$message = $_GET['message']`
- **Risk:** Unsanitized GET parameter. No length limit, no strip_tags. Potential XSS vector when content is echoed back or stored.
- **Fix:** Validate length, sanitize input, use POST instead of GET.

### 2.4 No CSRF Protection on index.php POST
- **File:** `index.php` — accepts `$_POST['message']` with no session token verification.
- **Risk:** CSRF attacks can force user browsers to send unwanted AI queries.

### 2.5 Database URL Fallback Has Hardcoded Credentials
- **File:** `db_manager.py` — `os.getenv("DATABASE_URL", "postgresql://sdg_user:sdg_password@localhost:5432/sdg_campus")`
- **Risk:** In production without env set, credentials leak in logs/error messages.

---

## 3. SPEED ISSUES

### 3.1 Redundant Second API Call in Streaming Mode
- **Active code path (send_to_ai_stream_direct):** First non-streaming call with tools → gets tool_calls → fetches data from Python backend → second streaming call WITHOUT tools.
- **Problem:** Two sequential LLM round-trips = 2× latency for tool-using queries.
- **Note:** `send_to_ai_stream()` makes only one call (stream=true + tools together) but does NOT handle tool_calls at all — it just echoes raw Mistral chunks. If the model decides to call a tool, the stream contains unparseable tool_call deltas. This method is broken for tool-using queries.
- **Better:** Handle tool_calls from a single streaming call (parse tool_call deltas from streaming response) to avoid the second round trip.

### 3.2 Duplicate Streaming Implementations
- `send_to_ai_stream()` and `send_to_ai_stream_direct()` are nearly identical.
- Both re-parse `fullResponse` via Markdown on every SSE chunk instead of incremental DOM updates.
- `send_to_ai_stream_direct` does NOT call `exit` — but the caller `sse_endpoint.php` also doesn't call `exit`. The script may leak memory.
- `send_to_ai_stream` calls `exit` at the end, which prevents proper cleanup.

### 3.3 Full Tools Definition Sent Every Request
- `get_tools_definition()` returns a 100+ line static JSON array every single API call.
- **Fix:** Cache in class static variable or generate once per request.

### 3.4 No Connection Pooling in PHP
- Each `call_python_backend()` creates a new cURL handle.
- Each `make_request()` to Mistral creates a new cURL handle.
- **Fix:** Reuse cURL handles via persistent handles (`CURLOPT_FRESH_CONNECT`).

### 3.5 Two DB Queries Where One Suffices
- **File:** `cert_tools.py`, `check_certificate_progress()`:
  1. Query A: `SELECT SUM(...) WHERE cert_id = %s AND module_id = ANY(%s)`
  2. Query B: `SELECT required_ects FROM certificates WHERE id = %s`
- **Fix:** Use a single JOIN query.

### 3.6 Early Return in `check_certificate_progress` Ignores DB Data
- When `completed_module_ids` is empty, returns `{"total_ects": 0, "missing_ects": 10}` — but 10 might not be the actual required value. This skips fetching `required_ects` from the DB.

### 3.7 Full Message History Sent to Mistral Each Turn
- Every user message resends the ENTIRE chat history (system prompt + all user/assistant messages).
- No token budget management. Over long conversations, token count grows unbounded and latency/cost balloon.

### 3.8 No Dependency Layer Caching in Dockerfile
- `RUN pip install` blends all dependencies into one layer.
- `COPY src/ /app/src/` comes after — changing any source invalidates the pip cache.
- **Fix:** Split into `COPY requirements.txt` + `RUN pip install` + `COPY src/`.

### 3.9 Markdown Re-Parsed on Every SSE Chunk
- `contentDiv.innerHTML = DOMPurify.sanitize(marked.parse(fullResponse))` — re-parses the entire accumulated response on each tiny chunk.
- For a 3000-word response with 100 chunks, this runs 100 full markdown parses.
- **Fix:** Only parse incremental delta, or use `marked.lexer` incrementally.

---

## 4. ROBUSTNESS ISSUES

### 4.1 Generic `except Exception` in FastAPI Handler
- **File:** `server.py`, `execute_tool()`:
  ```python
  except Exception as e:
      return {"status": "error", "message": str(e)}
  ```
- **Problem:** Catches `HTTPException` too, returning a 200 with error status instead of actual HTTP 404/422. Client cannot distinguish tool-not-found from runtime error.
- **Fix:** Re-raise HTTP exceptions, catch specific exceptions separately.

### 4.2 Backend `call_python_backend` Silently Swallows Errors
- **File:** `api_client.php`:
  ```php
  curl_close($ch);
  $result = json_decode($response, true);
  return $result['data'] ?? ["info" => "Keine Daten vorhanden."];
  ```
- **No curl_error() check, no HTTP status check, no JSON decode validation.** If backend is down, returns misleading "Keine Daten vorhanden" instead of error.

### 4.3 Misleading Error Message on HTTP 400+
- **File:** `api_client.php`:
  ```php
  if ($httpCode >= 400) return ['error' => "Verbindung fehlgeschlagen ($httpCode)."];
  ```
- Response body discarded when HTTP >= 400. If Mistral returns 429 (rate limit) or 500, valuable error JSON is lost.
- Downstream code checks `isset($response['error'])` which catches the array-wrapped error string — works by accident.

### 4.4 No cURL Timeout on `call_python_backend`
- **File:** `api_client.php` — `make_request` has 60s timeout but `call_python_backend` has **none**. FastAPI backend could hang indefinitely.

### 4.5 PHP Syntax Error in `services.php`
- **File:** `services.php` — missing `;` at end of `$functions` array assignment.
- **Impact:** PHP parse error on include. Moodle web services registration fails silently.

### 4.6 No JSON Decode Validation
- Multiple places: `json_decode($response, true)` without checking `json_last_error()`.
- If Mistral returns malformed JSON (e.g., during partial outage), code continues with null/false and produces cryptic errors.

### 4.7 No Session Locking
- PHP sessions (`$_SESSION['sdg_chat_history']`) are not locked during AI calls (which take seconds).
- Concurrent requests from the same user can race — history corruption or data loss.

### 4.8 Fixed `maxHistory = 10` Hardcoded
- If AI response + tool calls generate >10 messages combined, valid history is silently truncated before it's even stored.

### 4.9 SSE Endpoint Uses GET (Not POST)
- **File:** `sse_endpoint.php` — `$_GET['message']`.
- GET requests should be idempotent. Message sending has side effects (AI call, history modification). Also URL length limits may truncate long messages.

### 4.10 No Health Check Endpoint in FastAPI
- `server.py` has no `/health` endpoint. Docker health checks cannot verify backend readiness. Dependencies (db) may not be up when backend starts.

### 4.11 Connection Pool Has No Health Checks
- `psycopg_pool.ConnectionPool` with `min_size=1, max_size=10` but no connection validation.
- Stale connections after DB restart will fail. No retry logic.
- Pool config not env-configurable.

### 4.12 `search_modules` ILIKE Query Not Sanitized
- User input goes directly into `f"%{query}%"` and then into parameterized query — parameterization prevents SQL injection, but excessively long queries or special LIKE patterns (`%_%`) can cause slow queries or excessive results.

### 4.13 `send_to_ai_stream_direct` Sends Headers After sse_endpoint.php Already Did
- `sse_endpoint.php` sets SSE headers, then calls `send_to_ai_stream_direct()`.
- `send_to_ai_stream_direct()` also calls `make_request()` which returns the full response, then does streaming from the second call — but the function itself does not call `exit()`, and neither does sse_endpoint.php after it.
- **Result:** Script may continue executing, leaking memory or sending extra output.

### 4.14 No Logging
- Zero logging in any component (backend, PHP, JS).
- Debugging production issues requires adding logging retroactively. No audit trail.

### 4.15 No Graceful Shutdown / SIGTERM Handler
- FastAPI server starts via `uvicorn.run()` with no graceful shutdown logic.
- Active DB connections in the pool are dropped on SIGKILL.

---

## 5. ARCHITECTURAL / DESIGN ISSUES

### 5.1 MCP vs. Custom API Confusion
- `pyproject.toml` lists `mcp` as dependency.
- `server.py` builds a plain FastAPI `/execute` endpoint — **not** using FastMCP or MCP protocol.
- The official MCP SDK is imported but never used. Dead weight.

### 5.2 Tool Registration Duplication
- Tools defined in three places:
  1. `server.py` `TOOLS` dict
  2. `tools/__init__.py` (subset only, missing new cert tools)
  3. `api_client.php` tools definition (JSON schemas)
- Adding a new tool requires changes in 3 files. Easy to miss one.

### 5.3 `tools/__init__.py` Doesn't Export All Tools
- Exports only: `search_modules, get_module_full_details, list_all_sdgs, get_modules_by_sdg, list_certificates, get_certificate_structure`
- Missing: `search_certificates, get_certificates_by_module, check_certificate_progress`
- Inconsistent with `server.py`.

---

## 6. SUMMARY — PRIORITY ORDER

| Priority | Issue | Impact |
|----------|-------|--------|
| **BLOCKER** | `color_code` column doesn't exist — `list_all_sdgs()` always crashes | Tool unusable |
| **CRITICAL** | `lib.php` points to wrong plugin path | Plugin invisible in navigation |
| **CRITICAL** | `services.php` missing semicolon — parse error | Web service registration fails |
| **CRITICAL** | Hardcoded API key in source code | Security breach risk |
| **HIGH** | Two sequential Mistral API calls per streaming request | 2× latency |
| **HIGH** | Generic `except Exception` swallows HTTP errors | Client gets 200 with error, not proper HTTP status |
| **HIGH** | Backend call silently swallows errors | Users/tools never know backend is down |
| **HIGH** | Guest access enabled on all AI endpoints | Unauthenticated API usage |
| **MEDIUM** | Full tools definition + full history sent every request | Wasted tokens, higher latency |
| **MEDIUM** | No logging anywhere | Debugging impossible in production |
| **MEDIUM** | No input validation on SSE endpoint | XSS/length attack surface |
| **MEDIUM** | Markdown re-parsed on every SSE chunk | Slower streaming rendering |
| **MEDIUM** | Docs claim features that don't exist | Wrong user/developer expectations |
| **LOW** | Docker build layers not ordered for cache efficiency | Slower rebuilds |
| **LOW** | Duplicate streaming methods | Code maintenance burden |
| **LOW** | No health check endpoint | Can't verify service readiness |
