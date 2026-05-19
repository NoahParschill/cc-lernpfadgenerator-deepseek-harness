# Setup- & Installationsanleitung

---

## 📦 Voraussetzungen

- Docker (Version 20.10+)
- Docker Compose (Version 2.0+)
- Mistral-API-Key (via `.env`)

---

## 🛠 Schritt-für-Schritt

### 1. Repository klonen
```bash
git clone https://git.rwth-aachen.de/annaginter/cc-lernpfadgenerator.git
cd cc-lernpfadgenerator
```

### 2. `.env`-Datei erstellen
```bash
cp .env.example .env
# MISTRAL_API_KEY in .env eintragen
```

**Wichtig:** `.env` ist in `.gitignore` – wird nicht committed.

### 3. Container bauen & starten
```bash
docker-compose up -d --build
```

### 4. Erreichbarkeit

| Dienst | URL | Port |
|--------|-----|:----:|
| Moodle Frontend | http://localhost:8080 | 8080 |
| Chatbot UI | http://localhost:8080/local/ai_system/index.php | 8080 |
| FastAPI Backend | http://localhost:5000/health | 5000 |
| PostgreSQL | `localhost:5432` | 5432 |

### 5. Systemtest
```bash
curl http://localhost:5000/health
# => {"status":"healthy","database":"connected"}

curl -X POST http://localhost:5000/execute \
  -H "Content-Type: application/json" \
  -d '{"function":"search_modules","arguments":{"query":"Wasser"}}'
# => {"status":"success","data":[...]}
```

---

## 🐳 Docker-Struktur

```
docker-compose.yml
├── db (postgres:15-alpine) – SDG-Datenbank
├── backend (FastAPI) – Tool-Server
├── mariadb (mariadb:10.6) – Moodle-Datenbank
└── moodle (php:8.1-apache) – Moodle + Chat-Plugin
```

Das Plugin liegt unter `./frontend/moodle_plugin/local/ai_system/` und wird per Volume ins Moodle-Verzeichnis gemountet.

---

## 🔧 Entwicklung

### Dateien live bearbeiten
PHP-Dateien im Volume sind sofort aktiv. Bei Docker-Neustart (`docker-compose restart moodle`) wird der Cache geleert.

### Tests ausführen
```bash
pip install -r tests/requirements.txt
$env:MISTRAL_API_KEY="..."
$env:BACKEND_URL="http://localhost:5000"
python -m pytest tests/ -v
```
