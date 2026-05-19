# Contribution Guidelines

---

## 🛠 Standards

### Python (Backend)
- PEP 8 Konformität
- Typisierte Funktionsargumente (`module_id: int`)
- Nur `with get_db_cursor() as cur:` für DB-Zugriffe

### PHP & Moodle (Frontend)
- `defined('MOODLE_INTERNAL') || die();` am Anfang jeder Moodle-Datei
- API-Keys NIE hardcoded – nur via `getenv('MISTRAL_API_KEY')`
- Chat-History per `session_id` organisieren, nicht flach

### JavaScript & UI
- `marked.js` + `DOMPurify` für sicheres Markdown-Rendering
- Chat-Nachrichten in `localStorage` via `JSON.stringify`
- SSE-Verbindung via `EventSource` für Live-Streaming
- Neues Feature → Doku aktualisieren

---

## 🔄 Git Workflow

```bash
git checkout -b feature/mein-feature
# ... Änderungen ...
git add .
git commit -m "kurze beschreibung der änderungen"
git push origin feature/mein-feature
```

### Commit-Nachrichten (ohne Prefix)
```
feat: neues feature
fix: bug fix
chore: cleanup / tooling
docs: documentation update
```

### Autocommit-Skill
Der Skill `gitlab-autocommit` (in `SKILL.md`) führt bei Aufforderung aus:
1. `/docs` auf Aktualität prüfen
2. Tests ausführen
3. Bei Erfolg: commit + push

---

## 🔐 Secrets

- `.env` in `.gitignore` – nie committed
- `docker-compose.yml` nutzt `${MISTRAL_API_KEY}` als Referenz
- `api_client.php` liest via `getenv()`
- CI-Variable `MISTRAL_API_KEY` in GitLab Settings setzen (masked)
