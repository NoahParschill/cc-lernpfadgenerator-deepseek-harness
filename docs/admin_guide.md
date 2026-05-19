# 📘 Admin Guide

Moodle-Plugin, DB-Verwaltung & Troubleshooting.

---

## 🔌 Moodle-Plugin Administration

### Installation & Aktivierung
1. Moodle als Administrator aufrufen (`http://localhost:8080`)
2. Plugin wird automatisch erkannt (via Docker-Volume-Mount)
3. Datenbank-Upgrade durchführen → Tabelle `local_ai_mcp_messages` wird angelegt
4. Menüpunkt **"KI Modulpfadgenerator"** erscheint in der Boost Sidebar

### Caches leeren (bei UI-Änderungen)
- Moodle: Website-Administration → Entwicklung → Caches löschen
- Oder Docker: `docker-compose restart moodle` (bei PHP-Datei-Änderungen)

---

## 🗃 Datenbank-Wartung (PostgreSQL)

```bash
# Backup
docker exec -t sdg_database pg_dump -U sdg_user -d sdg_campus > backup.sql

# Restore
docker exec -i sdg_database psql -U sdg_user -d sdg_campus < backup.sql

# Neues Modul hinzufügen
docker exec -i sdg_database psql -U sdg_user -d sdg_campus -c "
INSERT INTO modules (module_code, module_name, sdg_id, course_type, ects_credits, origin_university)
VALUES ('SDG13-V-NEU', 'Klimawandel Vertiefung', 13, 'Vertiefung', 2.0, 'TH Köln');"
```

---

## 🐛 Troubleshooting

### Chatbot antwortet nicht
```
docker logs moodle_app | grep "Mistral API"
```
→ **429 Rate Limit:** Modell in `api_client.php` wechseln oder neuen API-Key in `.env` hinterlegen
→ **Backend down:** `docker logs mcp_backend` prüfen

### Schwarzer Balken (Sidebar) sichtbar
- `Strg+F5` (Hard Refresh) → Browser-Cache leeren
- Container neustarten: `docker-compose restart moodle`

### Schwarze Leiste am rechten Rand
- Alte CSS-Version mit `right: -520px` → Fix mit `transform: translateX()` und `visibility: hidden`
- Commit `9d072fc` oder neuer sichergestellt

### Pipeline schlägt fehl
- `MISTRAL_API_KEY` muss in GitLab CI/CD Variables gesetzt sein (masked)
- Docker-Runner muss online sein (Settings → CI/CD → Runners)
- Bei Shell-Executor: PowerShell-Syntax statt Bash

---

## 🧪 Test-Suite ausführen

```bash
# Lokal (Dateisystem + Backend + Mistral)
$env:MISTRAL_API_KEY="dein-key"
$env:BACKEND_URL="http://localhost:5000"
python -m pytest tests/ -v -k "not TestPHP"

# Nur Dateisystem
python -m pytest tests/ -k TestFileSystem -v
```
