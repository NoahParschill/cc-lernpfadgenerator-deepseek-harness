:material-handshake: Contribution Guidelines
===

---

## :material-code-tags: Code Standards

### Python (Backend)

-   PEP 8 compliance
-   Typed function arguments (`module_id: int`)
-   Database access via `with get_db_cursor() as cur:` only
-   Use `contextlib.contextmanager` for resource management

### PHP & Moodle (Frontend)

-   `defined('MOODLE_INTERNAL') || die();` at the top of every Moodle PHP file
-   API keys must **never** be hardcoded — use `getenv('MISTRAL_API_KEY')`
-   Chat history organized by `session_id`, never flat
-   External API calls through `api_client.php` only

### JavaScript & UI

-   Markdown rendering via `marked.js` + `DOMPurify` for XSS protection
-   Chat messages stored in `localStorage` via `JSON.stringify`
-   SSE streaming via `EventSource` for real-time updates

---

## :material-source-branch: Git Workflow

```bash
# Create a feature branch
git checkout -b feature/your-feature-name

# Make your changes...

# Stage and commit
git add .
git commit -m "feat: short description of the change"

# Push
git push origin feature/your-feature-name
```

### Commit Message Convention

| Prefix | Usage |
|--------|-------|
| `feat:` | New feature |
| `fix:` | Bug fix |
| `chore:` | Cleanup / tooling |
| `docs:` | Documentation only |
| `refactor:` | Code restructuring |
| `test:` | Adding or fixing tests |

!!! important "Documentation Rule"

    **Any code change must be reflected in the documentation.** Before pushing:

    1.  Check if your change affects anything documented in `docs/`
    2.  Update `CHANGE_LOG.md` with severity (#, type, file, reason)
    3.  Run the test suite
    4.  Commit code + docs + changelog together

---

## :material-key: Secrets Management

```mermaid
flowchart LR
    A[".env<br/><small>.gitignore</small>"] -->|referenced by| B["docker-compose.yml"]
    B -->|injected as env var| C["Moodle Container"]
    C -->|reads via getenv()| D["api_client.php"]
```

-   `.env` is in `.gitignore` — **never** commit it
-   `docker-compose.yml` references `${MISTRAL_API_KEY}` — never the actual value
-   `api_client.php` reads via `getenv()` — never hardcoded string
-   CI: set `MISTRAL_API_KEY` as GitLab CI/CD masked variable

---

## :material-test-tube: Before Submitting

-   [ ] Code follows the standards above
-   [ ] API keys are **never** hardcoded
-   [ ] Tests pass: `python -m pytest tests/ -v -k "not TestPHPSyntax"`
-   [ ] Documentation updated in `docs/`
-   [ ] `CHANGE_LOG.md` updated with the change
-   [ ] Commit message follows the convention
