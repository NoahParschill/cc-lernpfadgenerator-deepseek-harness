# 🧪 Tests & CI/CD

42 automatisierte Verbindungstests, ausgeführt via GitLab CI Pipeline bei jedem Push.

---

## Test-Architektur

| Klasse | Tests | Beschreibung |
|--------|:-----:|------------|
| `TestFileSystem` | 32 | Existenz aller ~50 Projektdateien, `context.md` valide, kein Hardcoded-Key, Modellname `mistral-large-latest` |
| `TestPHPSyntax` | 6 | PHP-Lint für alle PHP-Dateien (benötigt `php`-CLI) |
| `TestBackend` | 6 | `/health`, `search_modules`, `list_all_sdgs` (17 SDGs), `list_certificates`, 404 bei unbekanntem Tool, DB-Direktverbindung |
| `TestMistralAPI` | 3 | API-Key existiert, einfacher Chat-Call, Tool-Calling funktioniert |
| `TestMoodleFrontend` | 3 | `index.php` erreichbar, `context.md` ausgeliefert, SSE-Endpoint antwortet |
| `TestEndToEnd` | 2 | Backend-zu-DB via Tool-Call, Zertifikatsberechnung (10 ECTS) |

---

## Lokale Ausführung

```powershell
# Dateisystem-Tests (kein Docker nötig)
python -m pytest tests/ -k TestFileSystem -v

# Alle Tests (Docker + API-Key nötig)
$env:MISTRAL_API_KEY="dein-key"
$env:BACKEND_URL="http://localhost:5000"
python -m pytest tests/ -v -k "not TestPHPSyntax and not TestMoodleFrontend"
```

---

## GitLab CI Pipeline (`.gitlab-ci.yml`)

| Job | Stage | Läuft bei | Beschreibung |
|-----|-------|-----------|-------------|
| `php-lint` | lint | push | PHP-Syntax-Check aller `.php`-Dateien |
| `file-check` | lint | push | pytest TestFileSystem |
| `mistral-api-check` | test | push | pytest TestMistralAPI (braucht `$MISTRAL_API_KEY`) |
| `docker-integration` | test | push | Startet Docker Compose, pytest Backend + E2E |
| `pages` | deploy | main | MkDocs-Build + GitLab Pages Deploy |

### Pipeline-Voraussetzungen
- **GitLab Runner** mit Shell-Executor (Windows PowerShell)
- **CI-Variable:** `MISTRAL_API_KEY` (masked)
- **Docker Desktop** auf dem Runner-Rechner

---

## Fehlerdiagnose

```powershell
# Pipeline-Logs abrufen
curl -s "https://git.rwth-aachen.de/api/v4/projects/annaginter%2Fcc-lernpfadgenerator/jobs/<JOB-ID>/trace"

# Pipeline-Status prüfen
curl -s "https://git.rwth-aachen.de/api/v4/projects/annaginter%2Fcc-lernpfadgenerator/pipelines"
```
