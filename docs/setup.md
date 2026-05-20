# :fontawesome-solid-rocket: Setup & Installation

---

## :material-check-all: Prerequisites

| Requirement | Version | Notes |
|-------------|---------|-------|
| Docker | 20.10+ | [Get Docker](https://docs.docker.com/get-docker/) |
| Docker Compose | 2.0+ | Included with Docker Desktop |
| Mistral API Key | — | [Get one here](https://console.mistral.ai/) |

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

Edit `.env` and add your Mistral API key:

```ini
MISTRAL_API_KEY=your_key_here
```

!!! warning "Security"

    `.env` is in `.gitignore` — it will **never** be committed to version control.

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
# => {"status":"success","data":[...]}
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

    The plugin lives at `./frontend/moodle_plugin/local/ai_system/` and is mounted as a Docker volume into Moodle. PHP changes take effect immediately — no rebuild needed. For a fresh Moodle cache, run:

    ```bash
    docker compose restart moodle
    ```

---

## :material-test-tube: Running Tests

```bash
# Install test dependencies
pip install -r tests/requirements.txt

# Set environment variables
$env:MISTRAL_API_KEY="your-key-here"
$env:BACKEND_URL="http://localhost:5000"

# Run all tests (skipping PHP lint without PHP CLI)
python -m pytest tests/ -v -k "not TestPHPSyntax and not TestMoodleFrontend"

# Run file system tests only (no Docker needed)
python -m pytest tests/ -k TestFileSystem -v
```

---

## :material-alert: Troubleshooting

| Problem | Check |
|---------|-------|
| Container won't start | `docker compose logs` — port conflict? Missing `.env`? |
| Backend unhealthy | `docker compose logs mcp_backend` — DB connection issues? |
| Chatbot not responding | `docker compose logs moodle_app \| grep "Mistral API"` |
| 429 Rate Limit | Check your Mistral API plan or switch models in `api_client.php` |
| CI pipeline fails | Make sure `MISTRAL_API_KEY` is set as a GitLab CI/CD masked variable |
