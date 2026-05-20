:material-handshake: Contribution Guidelines
===

---

## :material-code-tags: Code Standards

### Python (Backend)

-   PEP 8 compliance
-   Typed function arguments
-   Database access via `with get_db_cursor() as cur:`
-   Use `contextlib.contextmanager` for resource management

### PHP & Moodle (Frontend)

-   `defined('MOODLE_INTERNAL') || die();` at the top of every Moodle PHP file
-   API keys via `getenv('MISTRAL_API_KEY')` — never hardcoded
-   External API calls through `api_client.php` only
-   `context.md` must remain protected via `.htaccess`

### JavaScript & UI

-   Markdown rendering via `marked.js` + `DOMPurify`
-   SSE streaming via `EventSource`
-   Chat stored in `localStorage`

---

## :material-source-branch: Git Workflow

```bash
git checkout -b feature/your-feature-name
# ... make changes ...
git add .
git commit -m "feat: short description"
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
| `security:` | Security fixes |

!!! important "Documentation Rule"

    **Any code change must be reflected in the documentation.** Before pushing:

    1.  Update `CHANGE_LOG.md`
    2.  Run the test suite
    3.  Commit code + docs + changelog together

---

## :material-key: Secrets Management

```
.env (gitignored) → docker-compose.yml → getenv() → api_client.php
```

-   `.env` is in `.gitignore`
-   `docker-compose.yml` references `${MISTRAL_API_KEY}` — never the actual value
-   CI: set `API_KEY` as GitLab CI/CD variable
