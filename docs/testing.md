# :material-flask: Tests & CI/CD

42 automated integration tests, executed via GitLab CI pipeline on every push.

---

## :material-test-tube: Test Architecture

| Class | Tests | Description |
|-------|:-----:|-------------|
| `TestFileSystem` | 32 | File existence, `context.md` validity, no hardcoded keys, model name |
| `TestPHPSyntax` | 6 | PHP lint (requires `php` CLI) |
| `TestBackend` | 6 | `/health` (with security headers check), `search_modules`, `list_all_sdgs`, `list_certificates`, 404, DB connection |
| `TestExternalAPI` | 3 | KIconnect API key check, basic chat, tool calling (skipped if placeholder key) |
| `TestMoodleFrontend` | 3 | `index.php` accessible, `context.md` blocked (403), SSE endpoint |
| `TestEndToEnd` | 2 | Backend-to-DB, certificate calculation |

---

## :material-console: Local Execution

```powershell
# File system only (no Docker)
python -m pytest tests/ -k TestFileSystem -v

# All tests (Docker + API key required)
$env:MISTRAL_API_KEY="your-username:your-password"
$env:BACKEND_URL="http://localhost:5000"
python -m pytest tests/ -v -k "not TestPHPSyntax and not TestMoodleFrontend"
```

---

## :material-pipeline: GitLab CI Pipeline

Defined in `.gitlab-ci.yml`:

| Job | Stage | Description |
|-----|-------|-------------|
| `php-lint` | `lint` | PHP syntax check on all `.php` files |
| `file-check` | `lint` | pytest `TestFileSystem` |
| `external-api-check` | `test` | pytest `TestExternalAPI` (requires `API_KEY` CI/CD variable) |
| `docker-integration` | `test` | Docker Compose → Backend + E2E + Frontend tests |
| `pages` | `deploy` | MkDocs → GitLab Pages (main branch only) |

### CI Variables Required

| Variable | Where | Required for |
|----------|-------|-------------|
| `API_KEY` | GitLab CI/CD Variables | `external-api-check` job |
| None | — | Other jobs run without secrets |
