# :fontawesome-solid-rocket: Setup & Installation

---

## :material-check-all: Prerequisites

| Requirement | Version | Notes |
|-------------|---------|-------|
| Docker | 20.10+ | [Get Docker](https://docs.docker.com/get-docker/) |
| Docker Compose | 2.0+ | Included with Docker Desktop |
| KIconnect API Key | — | [KIconnect Portal](https://chat.kiconnect.nrw/app) → API Key Management |

---

## :material-shoe-print: Step by Step

### 1. Clone the Repository

```bash
git clone https://git.rwth-aachen.de/annaginter/cc-lernpfadgenerator.git
cd cc-lernpfadgenerator
```

### 2. Configure Environment Variables

```bash
cp .env.example .env
```

Edit `.env` and add your KIconnect API key:

```ini
MISTRAL_API_KEY=your_username:your_password
```

!!! warning "Security"

    `.env` is in `.gitignore` — it will **never** be committed to version control.

!!! info "KIconnect Key Format"

    KIconnect API keys use a `username:password` format. Both parts are sent via `Authorization: Bearer <username>:<password>`.

### 3. Build & Start Containers

```bash
docker compose up -d --build
```

This starts 4 services:

```mermaid
flowchart LR
    A["🐘 Moodle<br/><small>php:8.1-apache</small>"] --> B["🗄️ MariaDB<br/><small>mariadb:10.6</small>"]
    C["🐍 FastAPI Backend<br/><small>Python 3.11</small>"] --> D["🗄️ PostgreSQL<br/><small>postgres:15-alpine</small>"]
```

### 4. Verify Everything Runs

```bash
# Check container status
docker compose ps

# Backend health check
curl http://localhost:5000/health
# => {"status":"healthy","database":"connected"}

# Test a tool call
curl -X POST http://localhost:5000/execute \
  -H "Content-Type: application/json" \
  -d '{"function":"search_modules","arguments":{"query":"Wasser"}}'

# Test KIconnect API directly
curl -X POST https://chat.kiconnect.nrw/api/v1/chat/completions \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $MISTRAL_API_KEY" \
  -d '{"model":"mistral-small-4-119b-2603","messages":[{"role":"user","content":"Hallo"}]}'
```

---

## :material-web: Service Accessibility

| Service | URL | Port | Description |
|---------|-----|:----:|-------------|
| Moodle Frontend | [http://localhost:8080](http://localhost:8080) | 8080 | Full Moodle LMS |
| Chatbot UI | [http://localhost:8080/local/ai_system/index.php](http://localhost:8080/local/ai_system/index.php) | 8080 | AI chat interface |
| FastAPI Backend | [http://localhost:5000/health](http://localhost:5000/health) | 5000 | Tool server API |
| PostgreSQL | `localhost:5432` | 5432 | SDG database |
| MariaDB | `localhost:3306` | 3306 | Moodle database |

---

## :material-docker: Docker Structure

```
docker-compose.yml
├── db           (postgres:15-alpine)  — SDG database, auto-initialized
├── backend      (FastAPI Python)      — Tool server, code mounted as volume
├── mariadb      (mariadb:10.6)        — Moodle database
└── moodle       (php:8.1-apache)      — Moodle + Chat plugin mounted as volume
```

!!! tip "Live Code Editing"

    The plugin lives at `./frontend/moodle_plugin/local/ai_system/` and is mounted as a Docker volume into Moodle. PHP changes take effect immediately — no rebuild needed.

---

## :material-test-tube: Running Tests

```bash
pip install -r tests/requirements.txt
$env:MISTRAL_API_KEY="your-username:your-password"
$env:BACKEND_URL="http://localhost:5000"

# Run all tests
python -m pytest tests/ -v -k "not TestPHPSyntax and not TestMoodleFrontend"
```

---

## :material-alert: Troubleshooting

| Problem | Check |
|---------|-------|
| Container won't start | `docker compose logs` — port conflict? Missing `.env`? |
| Backend unhealthy | `docker compose logs mcp_backend` — DB connection issues? |
| Chatbot not responding | `docker compose logs moodle_app \| grep -i error` |
| CI pipeline fails | Make sure `API_KEY` is set as GitLab CI/CD variable |
