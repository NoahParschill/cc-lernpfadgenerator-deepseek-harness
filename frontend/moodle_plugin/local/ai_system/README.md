# SDG Campus — KI Studienberater (Moodle Plugin)

Moodle-Plugin für den KI-gestützten Lernpfadgenerator des SDG Campus.

## Installation

1. Verzeichnis `ai_system` nach `/local/ai_system/` im Moodle-Root kopieren
2. In Moodle als Admin einloggen → Plugin wird automatisch erkannt
3. Umgebungsvariablen setzen (in `.env` oder Webserver-Konfig):

```bash
AI_BACKEND_URL=http://ihr-server:5000/execute
API_KEY=ihr_api_key
CHAT_MODEL=gpt-5.4-mini
```

4. Alternativ in `config.php`:
```php
define('AI_BACKEND_URL', 'http://ihr-server:5000/execute');
define('AI_API_KEY', 'ihr_api_key');
```

## Voraussetzungen

- Moodle 4.1+
- PHP 8.1+
- Python-Backend auf Port 5000 (FastAPI)
- PostgreSQL 15+ für das Backend
- KI-Provider (ki.connect.nrw oder OpenAI-kompatibel)

## Features

| Feature | Beschreibung |
|---------|-------------|
| **Echtzeit-Streaming** | SSE-basiert, Token-für-Token im Chat |
| **21 Backend-Tools** | Modulsuche, Zertifikate, SDGs, PDF, Diagramme, Workload |
| **Dark Mode** | Automatisch + manueller Toggle, Schwarz/Weiß-Design |
| **Starter-Chips** | 📚 Module finden, 🎓 Zertifikat, 📅 Kurse, 🎲 Überraschung |
| **Chat-Persistenz** | localStorage — Chat-Verlauf + Optionen überleben Reload |
| **Responsive** | Desktop: Slide-in rechts, Mobile: Slide-up unten |

## Dateien

| Datei | Zweck |
|-------|-------|
| `index.php` | Chat-Frontend (in Moodle-Seite eingebettet) |
| `api_client.php` | KI-Client (21 Tools, SSE-Streaming, Prompt-Management) |
| `chat.js` | Chat-UI (Streaming, Dark Mode, Chips, History) |
| `styles.css` | Styling (Dark Mode, Welcome Card, SDG-Grid, Chips) |
| `sse_endpoint.php` | SSE-Endpoint mit Buffer-Management |
| `diagram_proxy.php` | Lernpfad-Diagramm (Metro-Map SVG) |
| `download_plan.php` | PDF-Download |
| `version.php` | Moodle Plugin-Metadaten |

## Entwicklung

```bash
docker compose -p cc-lernpfadgenerator-e2e up -d --build
# Moodle: http://localhost:8080/local/ai_system/
# Backend: http://localhost:5000/health
```

## TLS / Live-Betrieb

- Backend-URL im Live-Betrieb auf HTTPS umstellen:
  `AI_BACKEND_URL=https://<ihre-domain>/execute`
- Das Plugin verifiziert TLS-Zertifikate standardmäßig strikt.
  Nur für lokale Tests mit selbstsignierten Zertifikaten:
  `AI_CURL_SSL_VERIFY=0` (wird im Log gemeldet, niemals in Produktion).
- Details: siehe `docs/tls.md` im Repository-Root.

## CI/CD

GitLab CI mit 3 Stages: Lint (PHP + File-Check) → Test (API + Docker + E2E) → Deploy (GitLab Pages)
