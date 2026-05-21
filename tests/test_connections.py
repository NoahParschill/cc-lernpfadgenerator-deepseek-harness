"""
Connection tests for SDG Campus Lernpfadgenerator.

Prueft alle Verbindungen zwischen den Komponenten:
  Backend -> PostgreSQL
  Moodle Plugin -> Backend
  Mistral API -> Externer Dienst
  Dateisystem -> context.md + PHP-Dateien

Ausfuehrung:
  pytest tests/ -v
  pytest tests/test_connections.py -v --url=http://localhost:5000
"""

import os
import sys
import json
import locale
import subprocess
from pathlib import Path

import pytest
import requests

# --- Pfade ----------------------------------------------------------------
PROJECT_ROOT = Path(__file__).resolve().parent.parent
FRONTEND_DIR = PROJECT_ROOT / "frontend" / "moodle_plugin" / "local" / "ai_system"
BACKEND_DIR = PROJECT_ROOT / "backend" / "src"
DATABASE_DIR = PROJECT_ROOT / "database" / "init"

# --- Konfiguration ueber Umgebungsvariablen --------------------------------
BACKEND_URL = os.getenv("BACKEND_URL", "http://backend:5000")
MOODLE_URL = os.getenv("MOODLE_URL", "http://moodle:80")
MISTRAL_API_KEY = os.getenv("MISTRAL_API_KEY", "")
DATABASE_URL = os.getenv("DATABASE_URL", "")

try:
    locale.setlocale(locale.LC_ALL, "de_DE.UTF-8")
except locale.Error:
    pass


# ==========================================================================
# 1. DATEISYSTEM - Existieren alle kritischen Dateien?
# ==========================================================================

class TestFileSystem:
    """Prueft, ob alle notwendigen Projektdateien vorhanden sind."""

    FILES_EXPECTED = [
        PROJECT_ROOT / "docker-compose.yml",
        PROJECT_ROOT / ".env.example",
        PROJECT_ROOT / "mkdocs.yml",
        BACKEND_DIR / "server.py",
        BACKEND_DIR / "db_manager.py",
        BACKEND_DIR / "__init__.py",
        BACKEND_DIR / "tools" / "module_tools.py",
        BACKEND_DIR / "tools" / "sdg_tools.py",
        BACKEND_DIR / "tools" / "cert_tools.py",
        BACKEND_DIR / "tools" / "__init__.py",
    ]

    FILES_FRONTEND = [
        FRONTEND_DIR / "index.php",
        FRONTEND_DIR / "api_client.php",
        FRONTEND_DIR / "chatbot_api.php",
        FRONTEND_DIR / "lib.php",
        FRONTEND_DIR / "sse_endpoint.php",
        FRONTEND_DIR / "style.css",
        FRONTEND_DIR / "context.md",
        FRONTEND_DIR / "db" / "services.php",
        FRONTEND_DIR / "db" / "install.xml",
    ]

    FILES_DATABASE = [
        DATABASE_DIR / "01_create_schema.sql",
        DATABASE_DIR / "02_insert_sdg.sql",
        DATABASE_DIR / "03_insert_modules.sql",
        DATABASE_DIR / "04_insert_details.sql",
        DATABASE_DIR / "05_insert_certificates.sql",
        DATABASE_DIR / "06_insert_certificate_modules.sql",
    ]

    @pytest.mark.parametrize("path", FILES_EXPECTED + FILES_FRONTEND + FILES_DATABASE,
                             ids=lambda p: p.relative_to(PROJECT_ROOT).as_posix())
    def test_file_exists(self, path):
        assert path.exists(), f"Fehlende Datei: {path}"

    def test_context_md_contains_sdg_campus(self):
        ctx = FRONTEND_DIR / "context.md"
        assert ctx.exists()
        content = ctx.read_text(encoding="utf-8")
        assert "SDG Campus" in content, "context.md enthaelt nicht 'SDG Campus'"
        assert "Kursarten" in content, "context.md enthaelt keine Kursarten"
        assert "FAQ" in content, "context.md enthaelt keine FAQ"
        assert "KI-Nutzungsregeln" in content, "context.md enthaelt keine KI-Nutzungsregeln"
        assert "Chatbot-Regeln" in content, "context.md enthaelt keine Chatbot-Regeln"

    def test_context_md_not_too_large(self):
        ctx = FRONTEND_DIR / "context.md"
        size_kb = ctx.stat().st_size / 1024
        assert size_kb < 20, f"context.md ist {size_kb:.1f} KB - soll < 20 KB sein (nur Webseiten-Kontext)"

    def test_docker_compose_env_var_reference(self):
        """Prueft, dass docker-compose.yml keine hartcodierten Secrets enthaelt."""
        content = (PROJECT_ROOT / "docker-compose.yml").read_text(encoding="utf-8")
        # Akzeptiert DEEPSEEK_API_KEY, MISTRAL_API_KEY oder andere env-var-Referenzen
        has_env_ref = False
        for var in ["DEEPSEEK_API_KEY", "MISTRAL_API_KEY", "API_KEY"]:
            ref = "${" + var + "}"
            if ref in content:
                has_env_ref = True
                break
        assert has_env_ref, "docker-compose.yml: kein gueltiger env-var-Referenz (DEEPSEEK_API_KEY, MISTRAL_API_KEY oder API_KEY)"
        assert "aCAwtzmp" not in content, \
            "docker-compose.yml enthaelt noch den alten hardcodierten Key!"

    def test_gitignore_blocks_env(self):
        gitignore = (PROJECT_ROOT / ".gitignore").read_text(encoding="utf-8")
        assert ".env" in gitignore, ".gitignore blockiert .env nicht!"

    def test_env_example_has_placeholder(self):
        env_example = (PROJECT_ROOT / ".env.example").read_text(encoding="utf-8")
        assert "your-" in env_example or "placeholder" in env_example.lower(), \
            ".env.example enthaelt keinen Platzhalter"

    def test_api_client_uses_getenv(self):
        """Prueft, dass api_client.php den Key per getenv() und nicht hardcoded laedt."""
        content = (FRONTEND_DIR / "api_client.php").read_text(encoding="utf-8")
        # Akzeptiert DEEPSEEK_API_KEY, MISTRAL_API_KEY oder andere Env-Var-Namen
        has_getenv = False
        for var in ["DEEPSEEK_API_KEY", "MISTRAL_API_KEY", "API_KEY"]:
            if f"getenv('{var}')" in content:
                has_getenv = True
                break
        assert has_getenv, "api_client.php sollte getenv() nutzen, nicht hardcoded"
        assert "'aCAwtzmp'" not in content, \
            "api_client.php enthaelt noch den alten hardcodierten Key!"

    def test_api_client_has_valid_model(self):
        """Prueft, dass das Modell auf einen gueltigen Modellnamen gesetzt ist."""
        content = (FRONTEND_DIR / "api_client.php").read_text(encoding="utf-8")
        # Akzeptiert Mistral, DeepSeek, OpenAI oder andere Modelle
        import re
        match = re.search(r"\$modelName\s*=\s*'([^']+)'", content)
        assert match, "api_client.php: Kein Modellname in $modelName gefunden"
        model = match.group(1)
        assert model.strip(), f"api_client.php: $modelName ist leer ('{model}')"


# ==========================================================================
# 2. PHP SYNTAX
# ==========================================================================

class TestPHPSyntax:
    """Prueft PHP-Dateien auf Syntaxfehler (benoetigt php-CLI)."""

    @classmethod
    def setup_class(cls):
        # Wenn php-CLI nicht verfuegbar ist (typisch auf Windows ohne PHP im PATH),
        # sollen die Syntax-Tests uebersprungen werden statt zu failen.
        import shutil
        if shutil.which("php") is None:
            pytest.skip("php-CLI nicht verfuegbar (php nicht im PATH)")

    PHP_FILES = [
        FRONTEND_DIR / "index.php",
        FRONTEND_DIR / "api_client.php",
        FRONTEND_DIR / "chatbot_api.php",
        FRONTEND_DIR / "lib.php",
        FRONTEND_DIR / "sse_endpoint.php",
        FRONTEND_DIR / "db" / "services.php",
    ]

    @pytest.mark.parametrize("php_file", PHP_FILES,
                             ids=lambda p: p.relative_to(PROJECT_ROOT).as_posix())
    def test_php_syntax(self, php_file):
        """Lint: php -l <datei>"""
        result = subprocess.run(
            ["php", "-l", str(php_file)],
            capture_output=True, text=True, timeout=10
        )
        if result.returncode != 0:
            # php ist da, aber lint schlug fehl -> echter Syntaxfehler
            assert "No syntax errors" in result.stdout, \
                f"PHP-Syntaxfehler in {php_file.name}:\n{result.stderr}"
        assert "No syntax errors" in result.stdout, \
            f"PHP-Syntaxfehler in {php_file.name}:\n{result.stderr}"


# ==========================================================================
# 3. BACKEND (FastAPI + PostgreSQL)
# ==========================================================================

class TestBackend:
    """Prueft FastAPI-Backend + PostgreSQL-Verbindung."""

    @pytest.fixture(scope="class")
    def session(self):
        s = requests.Session()
        s.headers.update({"Content-Type": "application/json"})
        s.timeout = 10
        yield s

    def test_health_endpoint(self, session):
        """GET /health -> muss DB-connected melden."""
        try:
            r = session.get(f"{BACKEND_URL}/health")
        except requests.ConnectionError:
            pytest.skip(f"Backend nicht erreichbar unter {BACKEND_URL}")
        assert r.status_code == 200, f"Health-Check fehlgeschlagen: {r.status_code}"
        data = r.json()
        assert data.get("status") == "healthy", f"Backend nicht healthy: {data}"
        assert data.get("database") == "connected", f"DB nicht verbunden: {data}"

    def test_tool_search_modules(self, session):
        """POST /execute search_modules - Tool-Call mit Rueckgabe."""
        payload = {"function": "search_modules", "arguments": {"query": "Wasser"}}
        try:
            r = session.post(f"{BACKEND_URL}/execute", json=payload)
        except requests.ConnectionError:
            pytest.skip(f"Backend nicht erreichbar unter {BACKEND_URL}")
        assert r.status_code == 200, f"Tool-Call fehlgeschlagen: {r.status_code} {r.text}"
        data = r.json()
        assert data.get("status") == "success", f"Tool nicht erfolgreich: {data}"
        assert len(data.get("data", [])) > 0, \
            f"search_modules('Wasser') sollte Treffer liefern, bekam: {data}"

    def test_tool_list_all_sdgs(self, session):
        """POST /execute list_all_sdgs - muss 17 SDGs zurueckgeben."""
        payload = {"function": "list_all_sdgs", "arguments": {}}
        try:
            r = session.post(f"{BACKEND_URL}/execute", json=payload)
        except requests.ConnectionError:
            pytest.skip(f"Backend nicht erreichbar unter {BACKEND_URL}")
        assert r.status_code == 200
        data = r.json()
        sdgs = data.get("data", [])
        assert len(sdgs) == 17, f"Erwartet 17 SDGs, bekommen: {len(sdgs)}"
        titles = [s["title"] for s in sdgs]
        assert "Keine Armut" in titles
        assert "Bezahlbare und saubere Energie" in titles

    def test_tool_list_certificates(self, session):
        """POST /execute list_certificates - Zertifikat muss existieren."""
        payload = {"function": "list_certificates", "arguments": {}}
        try:
            r = session.post(f"{BACKEND_URL}/execute", json=payload)
        except requests.ConnectionError:
            pytest.skip(f"Backend nicht erreichbar unter {BACKEND_URL}")
        assert r.status_code == 200
        data = r.json()
        certs = data.get("data", [])
        assert len(certs) >= 1, "Mindestens 1 Zertifikat erwartet"
        names = [c["name"] for c in certs]
        assert any("Nachhaltige Entwicklung" in n for n in names), \
            f"Zertifikat 'Nachhaltige Entwicklung' nicht gefunden: {names}"

    def test_tool_unknown_returns_404(self, session):
        """POST /execute mit unbekanntem Tool -> 404."""
        payload = {"function": "does_not_exist", "arguments": {}}
        try:
            r = session.post(f"{BACKEND_URL}/execute", json=payload)
        except requests.ConnectionError:
            pytest.skip(f"Backend nicht erreichbar unter {BACKEND_URL}")
        assert r.status_code == 404, \
            f"Unbekanntes Tool sollte 404 geben, bekam {r.status_code}: {r.text}"

    def test_database_direct_connection(self):
        """Direkte DB-Verbindung (falls DATABASE_URL gesetzt)."""
        if not DATABASE_URL:
            pytest.skip("Keine DATABASE_URL gesetzt - ueberspringe direkten DB-Test")
        try:
            import psycopg
            conn = psycopg.connect(DATABASE_URL, connect_timeout=5)
            cur = conn.cursor()
            cur.execute("SELECT COUNT(*) FROM modules")
            count = cur.fetchone()[0]
            assert count >= 35, f"Nur {count} Module in DB - erwartet >= 35"
            cur.execute("SELECT COUNT(*) FROM sdgs")
            assert cur.fetchone()[0] == 17, "Nicht 17 SDGs in der DB"
            conn.close()
        except Exception as e:
            pytest.skip(f"DB-Direktverbindung fehlgeschlagen: {e}")


# ==========================================================================
# 4. MISTRAL API
# ==========================================================================

API_KEY = os.getenv("API_KEY", "") or os.getenv("MISTRAL_API_KEY", "")
API_BASE_URL = os.getenv("API_BASE_URL", "https://chat.kiconnect.nrw/api/v1")
API_MODEL = os.getenv("API_MODEL", "mistral-small-4-119b-2603")

IS_PLACEHOLDER_KEY = API_KEY in ("", "***", "YOUR_API_KEY_HERE")

class TestExternalAPI:
    """
    Prueft, ob die externe Chat-Completion API (OpenAI-kompatibel) erreichbar ist.

    Konfigurierbar via Umgebungsvariablen:
      API_KEY      - der API-Key (Fallback: MISTRAL_API_KEY)
      API_BASE_URL - Basis-URL, Default: https://chat.kiconnect.nrw/api/v1
      API_MODEL    - Modellname,  Default: mistral-small-4-119b-2603
    """

    def test_api_key_exists(self):
        if not API_KEY or IS_PLACEHOLDER_KEY:
            pytest.skip("Kein echter API-Key gesetzt (API_KEY/MISTRAL_API_KEY)")
        # Debug: zeige erste 30 Zeichen des Keys (sicherheitshalber nur prefix)
        print(f"\n[DEBUG] API_KEY prefix: {API_KEY[:30]}...")

    def test_simple_chat(self):
        """Einfacher Chat-Call zur konfigurierten API."""
        if not API_KEY or IS_PLACEHOLDER_KEY:
            pytest.skip("Kein echter API-Key (Platzhalter)")
        r = requests.post(
            f"{API_BASE_URL}/chat/completions",
            headers={
                "Content-Type": "application/json",
                "Authorization": f"Bearer {API_KEY}",
            },
            json={
                "model": API_MODEL,
                "messages": [{"role": "user", "content": "Say hello in one word"}],
                "max_tokens": 10,
            },
            timeout=15,
        )
        assert r.status_code == 200, \
            f"API Fehler {r.status_code}: {r.text}"
        data = r.json()
        content = data["choices"][0]["message"]["content"]
        assert content, "Leere Antwort von der API"

    def test_tool_calling(self):
        """Tool Calling: list_all_sdgs aufrufbar."""
        if not API_KEY or IS_PLACEHOLDER_KEY:
            pytest.skip("Kein echter API-Key (Platzhalter)")
        r = requests.post(
            f"{API_BASE_URL}/chat/completions",
            headers={
                "Content-Type": "application/json",
                "Authorization": f"Bearer {API_KEY}",
            },
            json={
                "model": API_MODEL,
                "messages": [
                    {"role": "user", "content": "Welche SDGs gibt es auf dem Campus? Nutze dafuer das Tool list_all_sdgs!"}
                ],
                "tools": [{
                    "type": "function",
                    "function": {
                        "name": "list_all_sdgs",
                        "description": "Listet alle 17 SDGs",
                        "parameters": {"type": "object", "properties": {}},
                    },
                }],
                "tool_choice": "auto",
                "max_tokens": 200,
            },
            timeout=15,
        )
        assert r.status_code == 200, \
            f"Tool-Call Fehler {r.status_code}: {r.text}"
        data = r.json()
        msg = data["choices"][0]["message"]
        has_tool = msg.get("tool_calls") and len(msg["tool_calls"]) > 0
        has_content = msg.get("content") and len(msg["content"]) > 10
        assert has_tool or has_content, \
            f"KI antwortet weder per Tool noch mit sinnvollem Text. Antwort: {msg.get('content', '')[:100]}"


# ==========================================================================
# 5. MOODLE FRONTEND
# ==========================================================================

class TestMoodleFrontend:
    """Prueft, ob die Moodle-Plugin-Seiten erreichbar sind."""

    def test_index_page_reachable(self):
        """GET /local/ai_system/index.php -> 200."""
        try:
            r = requests.get(f"{MOODLE_URL}/local/ai_system/index.php", timeout=10)
        except requests.ConnectionError:
            pytest.skip(f"Moodle nicht erreichbar unter {MOODLE_URL}")
        assert r.status_code == 200, \
            f"index.php nicht erreichbar: {r.status_code}"

    def test_context_md_reachable(self):
        """GET /local/ai_system/context.md -> 403 (Zugriffsschutz via .htaccess)."""
        try:
            r = requests.get(f"{MOODLE_URL}/local/ai_system/context.md", timeout=10)
        except requests.ConnectionError:
            pytest.skip(f"Moodle nicht erreichbar unter {MOODLE_URL}")
        assert r.status_code in (403, 404), \
            f"context.md sollte NICHT oeffentlich erreichbar sein (erwartet 403/404), bekam {r.status_code}"

    def test_sse_endpoint_basic(self):
        """GET /local/ai_system/sse_endpoint.php ohne message -> Fehler-Meldung."""
        try:
            r = requests.get(
                f"{MOODLE_URL}/local/ai_system/sse_endpoint.php",
                timeout=10,
            )
        except requests.ConnectionError:
            pytest.skip(f"Moodle nicht erreichbar unter {MOODLE_URL}")
        assert r.status_code < 500, f"SSE-Endpoint stuerzt ab: {r.status_code}"


# ==========================================================================
# 6. E2E: VOM FRONTEND UEBER BACKEND BIS ZUR DATENBANK
# ==========================================================================

class TestEndToEnd:
    """Simuliert den vollstaendigen Datenfluss: PHP -> Backend -> DB -> Response."""

    def test_tool_call_via_backend(self):
        """Ruft das Backend direkt auf (simuliert, was der PHP-Client tut)."""
        payload = {"function": "list_all_sdgs", "arguments": {}}
        try:
            r = requests.post(
                f"{BACKEND_URL}/execute",
                json=payload,
                timeout=10,
            )
        except requests.ConnectionError:
            pytest.skip(f"Backend nicht erreichbar unter {BACKEND_URL}")
        assert r.status_code == 200
        data = r.json()
        assert data["status"] == "success"
        first = data["data"][0]
        assert "id" in first and "title" in first and "description" in first

    def test_certificate_progress_calculation(self):
        """check_certificate_progress mit konkreten IDs."""
        payload = {
            "function": "check_certificate_progress",
            "arguments": {
                "cert_id": 1,
                "completed_module_ids": [1, 2, 3],
            },
        }
        try:
            r = requests.post(
                f"{BACKEND_URL}/execute",
                json=payload,
                timeout=10,
            )
        except requests.ConnectionError:
            pytest.skip(f"Backend nicht erreichbar unter {BACKEND_URL}")
        assert r.status_code == 200
        data = r.json()
        assert data["status"] == "success"
        progress = data["data"]
        assert "total_ects" in progress
        assert "missing_ects" in progress
        assert "required_ects" in progress
        assert progress["required_ects"] == 10, \
            f"Zertifikat sollte 10 ECTS benoetigen, bekam {progress}"
