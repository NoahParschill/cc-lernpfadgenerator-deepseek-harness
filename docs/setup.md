# Setup & Installation

---

## Voraussetzungen

| Requirement | Version | Notes |
|-------------|---------|-------|
| Docker | 20.10+ | [Get Docker](https://docs.docker.com/get-docker/) |
| Docker Compose | 2.0+ | In Docker Desktop enthalten |
| KIconnect API Key | — | [KIconnect](https://chat.kiconnect.nrw) → API Keys |

---

## Schritt für Schritt

### 1. Repository klonen

```bash
git clone https://git.rwth-aachen.de/annaginter/cc-lernpfadgenerator.git
cd cc-lernpfadgenerator
```

### 2. Umgebungsvariablen konfigurieren

```bash
cp .env.example .env
```

`.env` editieren:

```ini
API_KEY=ihr_api_key
CHAT_MODEL=gpt-5.4-mini
BACKEND_SECRET=generieren_mit_openssl_rand_-hex_32
POSTGRES_PASSWORD=sicheres_passwort
MARIADB_PASSWORD=sicheres_passwort
MARIADB_ROOT_PASSWORD=sicheres_passwort
```

!!! warning "BACKEND_SECRET Pflicht"
    `BACKEND_SECRET` ist Pflicht und darf **nicht** leer bleiben — der
    Docker-Start bricht sonst ab (Fail-Closed). Generieren:
    `openssl rand -hex 32` (bzw. unter Windows:
    `python -c "import secrets; print(secrets.token_hex(32))"`).
    Das Secret schützt alle Backend-Endpoints (X-Backend-Secret-Header).

!!! warning "Sicherheit"
    `.env` ist in `.gitignore` — wird **niemals** versioniert.

!!! warning "Docker Compose `=`-Bug"
    Docker Compose verschluckt das letzte `=` in `.env`-Werten. **Workaround:** `export API_KEY="..."` vor `docker compose up` im Terminal setzen.

### 3. Container bauen & starten

```bash
docker compose -p cc-lernpfadgenerator-e2e up -d --build
```

4 Services werden gestartet:

```mermaid
flowchart LR
    A["Moodle<br/>php:8.1-apache :8080"] --> B["MariaDB<br/>mariadb:10.6"]
    C["FastAPI Backend<br/>Python 3.11 :5000"] --> D["PostgreSQL<br/>postgres:15-alpine"]
```

### 4. Verifikation

```bash
# Container-Status
docker compose -p cc-lernpfadgenerator-e2e ps

# Backend Health Check
curl http://localhost:5000/health
# => {"status":"healthy","database":"connected"}

# Tool-Call testen
curl -X POST http://localhost:5000/execute \
  -H "Content-Type: application/json" \
  -d '{"function":"search_modules","arguments":{"query":"Klima"}}'
```

---

## Services

| Service | URL | Port |
|---------|-----|:----:|
| Moodle | http://localhost:8080 | 8080 |
| Chat UI | http://localhost:8080/local/ai_system/ | 8080 |
| Backend Health | http://localhost:5000/health | 5000 |
| PostgreSQL | localhost:5432 | 5432 |
| MariaDB | localhost:3306 | 3306 |

---

## Docker-Struktur

```
docker-compose.yml
├── db           (postgres:15-alpine)  — SDG-Datenbank, auto-initialisiert
├── backend      (FastAPI Python)      — Tool-Server, Code als Volume gemountet
├── mariadb      (mariadb:10.6)        — Moodle-Datenbank
└── moodle       (php:8.1-apache)      — Moodle + Chat-Plugin (Volume-Mount)
```

!!! tip "Live Code Editing"
    Das Plugin unter `frontend/moodle_plugin/local/ai_system/` ist als Volume eingehängt. PHP-Änderungen sind sofort aktiv (opcache ggf. mit `docker restart` leeren).

---

## Tests ausführen

```bash
pip install -r tests/requirements.txt

# Umgebungsvariablen setzen
export API_KEY="ihr_key"
export BACKEND_URL="http://localhost:5000"

# Alle Tests (außer PHP-Lint und Moodle-Frontend)
python -m pytest tests/ -v
```

---

## Troubleshooting

| Problem | Lösung |
|---------|--------|
| Container starten nicht | `docker compose logs` — Port-Konflikt? `.env` fehlt? |
| Backend unhealthy | `docker compose logs backend` — DB-Verbindung? |
| Chatbot antwortet nicht | Key in `.env` hat `=` am Ende? → Shell-Export nutzen |
| `config.php` Permission | `chmod 644 /var/www/html/config.php` (wird von docker-compose automatisch gefixt) |
| CI Pipeline fehlgeschlagen | `API_KEY` als GitLab CI/CD Variable setzen |

---

## TLS / Live-Deployment

Das Backend läuft lokal ohne TLS (HTTP im Docker-Netz). Für den
Live-Betrieb (HTTPS, TLS 1.2+, HSTS) gibt es zwei Optionen — Details in
[docs/tls.md](tls.md):

1. **Empfohlen:** nginx-Reverse-Proxy (TLS-Terminierung) via
   `docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build`
2. **Direkt im Backend:** Env-Vars `TLS_CERT_FILE`/`TLS_KEY_FILE` setzen —
   uvicorn startet dann mit HTTPS.

Dev-Zertifikate für lokale TLS-Tests: `deploy/gen_dev_certs.sh` (bzw.
`.bat` unter Windows). Das Moodle-Plugin verifiziert Zertifikate
standardmäßig strikt (`AI_CURL_SSL_VERIFY=0` nur für lokale Tests).
