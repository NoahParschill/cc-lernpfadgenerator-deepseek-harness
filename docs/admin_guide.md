# :tools: Admin Guide

Moodle Plugin Administration, Database Management & Troubleshooting.

---

## :electric_plug: Moodle Plugin Administration

### Installation & Activation

1.  Access Moodle as administrator (`http://localhost:8080`)
2.  The plugin is auto-detected via Docker volume mount
3.  Run the database upgrade → table `local_ai_mcp_messages` is created
4.  The menu item **"KI Modulpfadgenerator"** appears in the Boost sidebar

### Cache Management

| Situation | Action |
|-----------|--------|
| UI changes not visible | Moodle: Website Administration → Development → Purge all caches |
| PHP file changes | `docker compose restart moodle` |

---

## :material-key: API Configuration

### KIconnect Endpoint

The chatbot uses **KIconnect** (RWTH Aachen) as its AI provider:

| Setting | Value |
|---------|-------|
| Endpoint | `https://chat.kiconnect.nrw/api/v1` |
| Model | `mistral-small-4-119b-2603` |
| Header | `Authorization: Bearer <api-key>` |
| Key Format | `username:password` (from KIconnect Portal) |

Configured in `api_client.php`:

```php
private $baseUrl = 'https://chat.kiconnect.nrw/api/v1';
private $modelName = 'mistral-small-4-119b-2603';
```

The key is loaded from the environment variable `MISTRAL_API_KEY` via `getenv()`.

### CI/CD Variable

For GitLab CI pipelines, set the variable `API_KEY` in:
**Settings → CI/CD → Variables**

The variable is **not** masked (due to `:` character), so use a dedicated key with limited permissions.

---

## :material-database: Database Management (PostgreSQL)

### Backup & Restore

```bash
# Backup
docker exec -t sdg_database pg_dump -U sdg_user -d sdg_campus > backup.sql

# Restore
docker exec -i sdg_database psql -U sdg_user -d sdg_campus < backup.sql
```

### Adding a New Module

```bash
docker exec -i sdg_database psql -U sdg_user -d sdg_campus -c "
INSERT INTO modules (module_code, module_name, sdg_id, course_type, ects_credits, origin_university)
VALUES ('SDG13-V-NEU', 'Klimawandel Vertiefung', 13, 'Vertiefung', 2.0, 'TH Köln');
"
```

### Direct Database Access

```bash
docker exec -it sdg_database psql -U sdg_user -d sdg_campus
```

Useful queries:

```sql
-- Count modules per SDG
SELECT sdg_id, COUNT(*) FROM modules GROUP BY sdg_id ORDER BY sdg_id;

-- Find modules with no details
SELECT m.id, m.module_code FROM modules m
LEFT JOIN module_details d ON m.id = d.module_id
WHERE d.id IS NULL;

-- Check certificate progress logic
SELECT c.required_ects, SUM(m.ects_credits) as current_ects
FROM certificates c
JOIN certificate_modules cm ON c.id = cm.certificate_id
JOIN modules m ON cm.module_id = m.id
WHERE c.id = 1 AND m.id = ANY(ARRAY[1,2,3])
GROUP BY c.required_ects;
```

---

## :material-bug: Troubleshooting

### Chatbot Not Responding

```bash
# Check API errors
docker compose logs moodle_app | grep -i error

# Check backend
docker compose logs mcp_backend
```

**Common causes:**

-   **API key missing** — verify `MISTRAL_API_KEY` in `.env` or Windows env vars
-   **Backend down** — `docker compose up -d --build mcp_backend`
-   **KIconnect unreachable** — check network / firewall
-   **Windows env var override** — Docker reads Process env before `.env`. Remove stale `MISTRAL_API_KEY` from system vars

### Chat UI Issues

```bash
# Hard refresh browser
# Ctrl+F5 on Windows, Cmd+Shift+R on Mac
```

### CI/CD Pipeline Failures

| Issue | Solution |
|-------|----------|
| `API_KEY` missing | Set as GitLab CI/CD variable |
| No available runner | Check Settings → CI/CD → Runners in GitLab |
| Shell executor errors | Ensure PowerShell syntax on Windows runner |
| External API test fails | Verify `API_KEY` variable contains valid KIconnect key |
