# :material-flask: Tests & CI/CD

42 automated integration tests, executed via GitLab CI pipeline on every push.

---

## :material-test-tube: Test Architecture

| Class | Tests | Description |
|-------|:-----:|-------------|
| `TestFileSystem` | 32 | Existence of all ~50 project files, `context.md` validity, no hardcoded keys, model name check |
| `TestPHPSyntax` | 6 | PHP lint for all PHP files (requires `php` CLI) |
| `TestBackend` | 6 | `/health`, `search_modules`, `list_all_sdgs` (17 SDGs), `list_certificates`, 404 handling, direct DB connection |
| `TestMistralAPI` | 3 | API key exists, basic chat call, tool calling works |
| `TestMoodleFrontend` | 3 | `index.php` accessible, `context.md` served, SSE endpoint responds |
| `TestEndToEnd` | 2 | Backend-to-DB via tool call, certificate calculation (10 ECTS) |

---

## :material-console: Local Execution

```powershell
# File system tests only (no Docker needed)
python -m pytest tests/ -k TestFileSystem -v

# All tests (Docker + API key required)
$env:MISTRAL_API_KEY="your-key-here"
$env:BACKEND_URL="http://localhost:5000"
python -m pytest tests/ -v -k "not TestPHPSyntax and not TestMoodleFrontend"
```

!!! tip "Skipping PHP Tests"

    The `TestPHPSyntax` class requires a `php` CLI binary on the host. If you don't have PHP installed, use `-k "not TestPHPSyntax"`.

---

## :material-pipeline: GitLab CI Pipeline

Defined in `.gitlab-ci.yml`:

| Job | Stage | Trigger | Description |
|-----|-------|---------|-------------|
| `php-lint` | `lint` | push | PHP syntax check on all `.php` files |
| `file-check` | `lint` | push | pytest `TestFileSystem` |
| `mistral-api-check` | `test` | push | pytest `TestMistralAPI` (requires `$MISTRAL_API_KEY`) |
| `docker-integration` | `test` | push | Starts Docker Compose, runs Backend + E2E tests |
| `pages` | `deploy` | main | MkDocs build + GitLab Pages deployment |

### Pipeline Prerequisites

-   **GitLab Runner** with Shell executor (Windows PowerShell)
-   **CI variable:** `MISTRAL_API_KEY` (masked)
-   **Docker Desktop** installed on the runner machine

---

## :material-magnify: Error Diagnosis

```powershell
# Get pipeline logs
curl -s "https://git.rwth-aachen.de/api/v4/projects/annaginter%2Fcc-lernpfadgenerator/jobs/<JOB-ID>/trace"

# Check pipeline status
curl -s "https://git.rwth-aachen.de/api/v4/projects/annaginter%2Fcc-lernpfadgenerator/pipelines"

# List available runners
curl -s "https://git.rwth-aachen.de/api/v4/runners?per_page=100"
```

!!! warning "API Authentication"

    GitLab API calls require a [Personal Access Token](https://git.rwth-aachen.de/-/user_settings/personal_access_tokens) with `api` scope. Include it as header: `PRIVATE-TOKEN: your-token`.
