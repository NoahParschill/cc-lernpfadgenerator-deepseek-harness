# Setup- & Installationsanleitung

Folge diesen Schritten, um die gesamte Entwicklungsumgebung des KI Modulpfadgenerators (inklusive Moodle-Instanz, Python-Backend und PostgreSQL-Datenbank) via Docker Compose zu starten.

---

## 📦 Voraussetzungen

Stelle sicher, dass folgende Software auf deinem System installiert ist:
* Docker (Version 20.10+)
* Docker Compose (Version 2.0+)
* Ein gültiger **Mistral-API-Key** (wird via `.env` oder Umgebungsvariable eingebunden).

---

## 🛠 Schritt-für-Schritt-Installation

### 1. Repository klonen und Struktur prüfen
Stelle sicher, dass deine Ordnerstruktur der folgenden entspricht:
```text
.
├── backend
│   ├── Dockerfile
│   ├── pyproject.toml
│   └── src (server.py, db_manager.py, tools/...)
├── database
│   └── init (01_create_schema.sql bis 06_insert_certificate_modules.sql)
├── frontend
│   └── moodle_plugin (local/ai_system/...)
├── docker-compose.yml
└── Dockerfile (Moodle)