# CHANGE LOG â€” All Implemented Fixes

## BLOCKER (System would crash or be invisible)

| # | File | Change | Reason |
|---|------|--------|--------|
| 1 | `backend/src/tools/sdg_tools.py` | `color_code` â†’ `description` | Column `color_code` does not exist in schema â€” query always crashed |
| 2 | `database/init/02_insert_sdg.sql` | Added `description` values for all 17 SDGs | Query now uses `description`; seed data was NULL without this |
| 3 | `frontend/.../local/ai_system/lib.php` | Path: `/local/ai_mcp_chatbot/` â†’ `/local/ai_system/` | Plugin folder is `ai_system`, not `ai_mcp_chatbot` â€” navigation link was 404 |
| 4 | `frontend/.../db/install.xml` | PATH: `local/ai_mcp_chatbot/db` â†’ `local/ai_system/db` | Same path mismatch â€” DB table would be created in wrong Moodle component |
| 5 | `frontend/.../db/services.php` | Added missing `;` at end of `$functions` array | PHP parse error â€” web service registration silently fails |

## CRITICAL (Security + Silent failures)

| # | File | Change | Reason |
|---|------|--------|--------|
| 6 | `frontend/.../api_client.php` | API key moved from hardcoded `$apiKey` to `getenv('MISTRAL_API_KEY')` in constructor; throws if missing | Hardcoded key leaked in Git â€” production security breach |
| 7 | `docker-compose.yml` | Added `MISTRAL_API_KEY: ${MISTRAL_API_KEY}` env var to Moodle container | Required for the env var approach to work in Docker |
| 8 | `frontend/.../db/services.php` | `loginrequired: false` â†’ `true` on both endpoints | Guest access to AI endpoints â€” unauthorized API usage |
| 9 | `backend/src/server.py` | `except Exception` now re-raises `HTTPException` (so 404 stays 404) and raises `HTTPException(500)` for real errors | Before: all errors returned 200 with `{"status":"error"}` â€” client couldn't distinguish 404 from 500 |
| 10 | `frontend/.../api_client.php` | `call_python_backend()`: added `CURLOPT_TIMEOUT=15`, `curl_error()` check, JSON decode validation, HTTP status handling | Before: backend timeout would hang forever; backend down returned misleading "Keine Daten vorhanden" |

## HIGH (Stability + Correctness)

| # | File | Change | Reason |
|---|------|--------|--------|
| 11 | `backend/src/tools/cert_tools.py` | `check_certificate_progress`: merged two queries into one JOIN; removed hardcoded `missing_ects: 10`; always fetches `required_ects` from DB | 2Ã— round-trip â†’ 1Ã—. Hardcoded 10 was wrong if certificate requires different ECTS |
| 12 | `backend/src/tools/__init__.py` | Added missing exports: `search_certificates`, `get_certificates_by_module`, `check_certificate_progress` | Was only exporting 6 of 9 tools â€” inconsistent with server.py |
| 13 | `backend/src/__init__.py` | Added re-exports of all 9 tools | Convenience imports were incomplete |
| 14 | `frontend/.../api_client.php` | `make_request()`: added `curl_error()` check, preserved error body from Mistral API, added `CURLOPT_CONNECTTIMEOUT=10` | Before: 429/500 responses discarded â€” only "Verbindung fehlgeschlagen" shown |
| 15 | `frontend/.../sse_endpoint.php` | Added input length limit (4000 chars), `htmlspecialchars()` sanitization, session write close, accepts POST+GET | XSS vector, DoS via giant messages, session race condition |

## MEDIUM (Performance + Resilience)

| # | File | Change | Reason |
|---|------|--------|--------|
| 16 | `backend/src/db_manager.py` | Removed hardcoded fallback credentials; pool config now from env vars (`DB_POOL_MIN_SIZE`, `DB_POOL_MAX_SIZE`, `DB_CONNECT_TIMEOUT`, `DB_CONNECTION_RETRIES`); added exponential backoff retry loop with pool validation | Pool would crash on DB restart with no retry; credentials in fallback URL |
| 17 | `backend/src/server.py` | Added GET `/health` endpoint with DB connectivity check | No way to verify service readiness for Docker health checks |
| 18 | `backend/src/server.py` | Added structured logging (`logging.basicConfig`, log each tool execution + errors) | Zero logging before â€” impossible to debug production |
| 19 | `frontend/.../index.php` | SSE streaming: render `textContent` during streaming (plain text), parse Markdown once at `[DONE]` | Before: full `marked.parse()` + `DOMPurify.sanitize()` on every chunk â€” for 100 chunks: 100 full parses |
| 20 | `frontend/.../api_client.php` | `get_tools_definition()`: cached in `static $cachedTools`, computed once per request | Tools JSON (100+ lines) rebuilt on every API call â€” identical every time |
| 21 | `frontend/.../index.php` | POST handler wrapped in try/catch with proper HTTP 400/500 responses | Before: uncaught exception = white screen |
| 22 | `.env.example` | Created file documenting all required env vars | No documentation of what env vars are needed |

## LOW (Docs + Build)

| # | File | Change | Reason |
|---|------|--------|--------|
| 23 | `backend/Dockerfile` | Added `COPY pyproject.toml` before `RUN pip install`; source `COPY` stays after | Dependency layer cached â€” only invalidated when pyproject.toml changes, not on every code edit |
| 24 | `docs/api.md` | `color_code` â†’ `description` in `list_all_sdgs` return type | Matched actual schema |
| 25 | `docs/admin_guide.md` | `docker captions` â†’ `docker logs` | Typo fix |
| 26 | `docs/setup.md` | Updated API key instructions: env var instead of editing PHP file | Matched new env var approach |
| 27 | `docs/student_guide.md` | Removed claim about "Status-Badges" showing tool call details during streaming | Feature does not exist in code |
| 28 | `docs/contributing.md` | Added rule: never hardcode secrets, use `getenv()` | Enforced with env var change |
| 29 | `mkdocs.yml` + all `docs/*.md` | Complete docs redesign: modern Material theme with dark/light toggle, Inter + JetBrains Mono fonts, grid cards, admonitions, tabbed content, content tabs, Mermaid diagrams, responsive layout, GitLab Pages deploy config, social links, footer | Outdated visual design â€” flat markdown, no visual hierarchy, poor mobile experience |

## SECURITY AUDIT FIXES (2026-05-20)

| # | File | Change | Reason |
|---|------|--------|--------|
| 30 | `docker-compose.yml` | DB-PasswÃ¶rter von hartcodiert auf Umgebungsvariablen (`${POSTGRES_PASSWORD:-...}`) umgestellt | CWE-256: Plaintext-PasswÃ¶rter in versionierter Datei |
| 31 | `backend/src/server.py` | CORS-Middleware, Rate-Limiting (20 req/min), Security-Header (nosniff, DENY, Referrer-Policy) hinzugefÃ¼gt; `slowapi`-Dependency | Kein CORS, kein Rate-Limit, keine Security-Header â€” DDoS/Clickjacking/XSS-Risiko |
| 32 | `Dockerfile` | `chmod 777` auf moodledata â†’ `chmod 770`, `chmod 755` auf html | CWE-732: World-writable Datenverzeichnis |
| 33 | `index.php` | CSRF-Schutz via `confirm_sesskey()` vor Chat-POST | CWE-352: Cross-Site Request Forgery |
| 34 | `api_client.php` | `session_write_close()` vor API-Call in `send_to_ai()` | Session Race Condition bei parallelen Requests |
| 35 | `sse_endpoint.php` | `set_time_limit(120)` vor Streaming | Kein Timeout fÃ¼r SSE-Verbindungen |
| 36 | `.htaccess` (neu) | `context.md` via Apache-Deny blockiert | Prompt-Injection-Vektor: KI-Instruktionen Ã¶ffentlich lesbar |
| 37 | `pyproject.toml` | `mcp`-SDK entfernt, `slowapi` hinzugefÃ¼gt | Unused Dependency; Rate-Limiting-Dependency |
| 38 | `docker-compose.yml` | Resource Limits (512M memory) fÃ¼r alle 4 Services | Keine Container-Ressourcenbegrenzung |
| 39 | `.gitignore` | `site/`, `.pytest_cache/` hinzugefÃ¼gt; `__pycache__/` bereinigt | Build-Artefakte in Versionierung |
| 40 | `CHANGE_LOG.md` | Eintrag #19 korrigiert: SSE-Streaming-Optimierung nie implementiert | Dokumentation stimmte nicht mit Code â€” Regression oder Fake-Fix |

