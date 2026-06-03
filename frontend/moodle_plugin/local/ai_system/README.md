# SDG Campus — KI Studienberater (Moodle Plugin)

Moodle-Plugin für den KI-gestützten Lernpfadgenerator des SDG Campus.

## Installation

1. Dieses Verzeichnis (`ai_system`) nach `/local/ai_system/` im Moodle-Root kopieren
2. In Moodle als Admin einloggen → Plugin-Installation wird automatisch erkannt
3. Folgende Umgebungsvariablen setzen (z.B. in `.env` oder Webserver-Konfig):

```bash
AI_BACKEND_URL=http://ihr-server:5000/execute   # URL zum Python-Backend
AI_API_KEY=ihr_api_key                          # KI-Provider API-Key
AI_MODEL=gpt-5.4-mini                           # Optional: KI-Modell
```

4. Alternativ in `config.php` definieren:
```php
define('AI_BACKEND_URL', 'http://ihr-server:5000/execute');
define('AI_API_KEY', 'ihr_api_key');
```

## Voraussetzungen

- Moodle 4.1+
- PHP 8.1+
- Python-Backend (separates Repository) auf Port 5000
- PostgreSQL-Datenbank für das Backend
- KI-Provider (ki.connect oder OpenAI-kompatibel)

## Dateien

| Datei | Zweck |
|-------|-------|
| `index.php` | Chat-Frontend (wird in Moodle-Seite eingebettet) |
| `api_client.php` | KI-Client (Tool-Calls, SSE-Streaming) |
| `chat.js` / `styles.css` | Chat-UI (JavaScript + CSS) |
| `sse_endpoint.php` | Server-Sent Events Endpoint |
| `diagram_proxy.php` | Lernpfad-Diagramm Proxy |
| `download_plan.php` | PDF-Download |
| `version.php` | Moodle Plugin-Metadaten |
| `lib.php` | Moodle Hook-Registrierung |

## Entwicklung

Lokale Entwicklung mit Docker:
```bash
docker compose up -d                    # PostgreSQL + Backend + Moodle
xdg-open http://localhost:8080          # Moodle mit Plugin
```
