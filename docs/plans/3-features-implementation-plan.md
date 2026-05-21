# Lernpfadgenerator — Feature-Implementierungsplan (Update)

**Stand:** 21.05.2026  
**Projekt:** `C:\Users\Noah\Desktop\cc-lernpfadgenerator`  
**Git:** RWTH GitLab (annaginter), Windows PowerShell Runner  
**Docker:** Läuft lokal (db + backend + mariadb + moodle auf :5000 / :8080)

> **Für Hermes:** Nach Freigabe mit `subagent-driven-development` ausführen.
> Jeder Task = 2-5 Min Arbeit. TDD. Frequente Commits.

---

## Integration von Feature 3 (PDF) in Feature 1 (Diagramm)

Feature 3 (`generate_plan_pdf`) ist bereits implementiert. Folgende Patterns werden in Feature 1 **wiederverwendet**:

| Feature-3-Pattern | Nutzung in Feature 1 |
|---|---|
| `get_certificate_structure(cert_id)` → modules | Gleiche Datenquelle für Diagramm |
| `plan_module_ids` + `completed_module_ids` (grün/rot) | Diagramm zeigt grüne/rote Knoten |
| `generate_plan_pdf` als registriertes Tool | `generate_learning_path_diagram` als zweites Tool |
| `download_plan.php` Proxy | `diagram.php` Proxy (analog) |
| Button-Rendering in Chat-Bubble | Diagramm-Button + Vorschau in Bubble |
| `[TOOL_CALLS]`-Parser + `clickOption` | Gleicher Parser für `[DIAGRAM]`-Tags |
| System-Prompt-Struktur | Prompt erweitert um Diagramm-Befehle |

---

## Feature 1: 🗺️ Visueller Lernpfad

**Ziel:** Nach einer Chat-Empfehlung ein SVG-Diagramm (Module → Zertifikat, grün/rot) anzeigen + in PDF einbetten.

**Ansatz:** Statt Excalidraw (JS-Lib nötig) ein einfaches SVG-Diagramm, das:
- Direkt im Chat als `<img>` mit data:URI angezeigt wird
- Als zweite Seite an die bestehende PDF angehängt wird
- Keine zusätzlichen JS-Abhängigkeiten braucht

### Tasks

---

### Task 1: Backend-Endpunkt `GET /learning-path?cert_id=X`

**Datei:** `backend/src/server.py` (neu: Route vor `download_plan`)

**Endpunkt:**
```python
@app.get("/learning-path")
async def learning_path(cert_id: int, plan: str = "", done: str = ""):
    """Liefert Modul-Struktur als JSON fürs Diagramm."""
    result = generate_plan_pdf(cert_id, 
        completed_module_ids=done.split("|") if done else [],
        plan_module_ids=plan.split("|") if plan else None)
    # Extrahiere module_rows aus dem PDF-Ergebnis
    return {"cert_name": result["cert_name"], "ects": result["completed_ects"],
            "required_ects": result["required_ects"],
            "modules": result.get("module_rows", [])}
```

**Test:**
```bash
curl "http://localhost:5000/learning-path?cert_id=1&plan=SDG7-CH-NAM|SDG4-CH-FLEX&done=SDG7-CH-NAM"
```
Erwartet: JSON mit 2 Modulen, SDG7-CH-NAM als completed=true

**Commit:**
```bash
git add backend/src/server.py
git commit -m "feat: add /learning-path endpoint for diagram data"
```

---

### Task 2: Diagramm-Generator `generate_learning_path_diagram`

**Datei:** Neu: `backend/src/tools/diagram_tools.py`

**Funktion:** `generate_learning_path_diagram(cert_id, plan_module_ids, completed_module_ids)`

**Logik:**
1. Gleiche Daten wie `generate_plan_pdf` laden (get_certificate_structure, etc.)
2. Module nach grün/rot filtern (gleiche Logik)
3. SVG-String bauen mit:
   - **Kopf:** Zertifikats-Name + ECTS-Balken
   - **Grüne Module** (links, ✅): grüner Rahmen + Haken
   - **Rote Module** (rechts, ❌): roter Rahmen + Kreuz
   - **Pfeil** von Modulen zum Zertifikat
   - **Legende** unten

**SVG-Layout (grobes Schema):**
```
┌─────────────────────────────────────────┐
│  SDG Campus — Lernpfad                  │
│  Zertifikat: Nachhaltige Entwicklung    │
│  Fortschritt: ████░░░░ 3.0/10.5 ECTS   │
│                                         │
│  ✅ Bereits erledigt   ❌ Noch offen    │
│  ┌──────────────────┐ ┌──────────────┐  │
│  │ SDG7-CH-NAM  3.0 │ │ SDG4-CH-FLEX│  │
│  │ Namibia...       │ │ Flexibili... │  │
│  └────────┬─────────┘ └──────┬───────┘  │
│           │                  │          │
│           └──────┬───────────┘          │
│                  ▼                      │
│        ┌────────────────────┐           │
│        │  ZERTIFIKAT 🎓     │           │
│        │  10.5/10 ECTS ✅   │           │
│        └────────────────────┘           │
└─────────────────────────────────────────┘
```

**Implementierung:**
```python
def generate_learning_path_diagram(cert_id: int, plan_module_ids: list = None,
                                    completed_module_ids: list = None) -> dict:
    # Gleiche Datenlogik wie generate_plan_pdf (siehe pdf_tools.py)
    # Aber statt FPDF → SVG-String
    svg = _build_svg(modules, completed_ects, required_ects, cert_name)
    return {"svg": svg, "width": 600, "height": 400 + len(module_rows) * 40}
```

**Rückgabe:** `{"svg": "<svg>...</svg>", "width": 600, "height": 500, "completed_ects": 3.0, ...}`

**Test:**
```bash
curl -s -X POST http://localhost:5000/execute \
  -H "Content-Type: application/json" \
  -d '{"function": "generate_learning_path_diagram", "arguments": {"cert_id": 1, "plan_module_ids": ["SDG7-CH-NAM","SDG4-CH-FLEX"], "completed_module_ids": ["SDG7-CH-NAM"]}}' \
  | python3 -c "import json,sys; d=json.load(sys.stdin)['data']; print(len(d['svg']), 'bytes SVG')"
```
Erwartet: `> 1000 bytes SVG`

**Commit:**
```bash
git add backend/src/tools/diagram_tools.py
git commit -m "feat: add generate_learning_path_diagram SVG generator"
```

---

### Task 3: Tool-Registrierung + Server-Route

**Datei:** `backend/src/server.py`

**Änderungen:**
1. `from tools.diagram_tools import generate_learning_path_diagram` importieren
2. `"generate_learning_path_diagram": generate_learning_path_diagram` in TOOLS-Dict aufnehmen
3. Route `GET /render-diagram` analog zu `download-plan`:

```python
@app.get("/render-diagram")
async def render_diagram(cert_id: int, plan: str = "", done: str = ""):
    """SVG-Diagramm als HTML-Seite (für iframe/embed)."""
    result = generate_learning_path_diagram(cert_id,
        plan_module_ids=plan.split("|") if plan else None,
        completed_module_ids=done.split("|") if done else [])
    svg = result["svg"]
    html = f"""<!DOCTYPE html><html><body style="margin:0">{svg}</body></html>"""
    return HTMLResponse(content=html)
```

**Verifikation:**
```bash
curl -s "http://localhost:5000/render-diagram?cert_id=1&plan=SDG7-CH-NAM&done=SDG7-CH-NAM" | head -3
```
Erwartet: `<svg ...>` als erste Zeile

**Commit:**
```bash
git add backend/src/server.py
git commit -m "feat: register diagram tool + /render-diagram endpoint"
```

---

### Task 4: PDF um Diagramm-Seite erweitern

**Datei:** `backend/src/tools/pdf_tools.py`

**Änderung:** Nach der Modul-Tabelle eine zweite Seite mit dem SVG-Diagramm einfügen.

```python
# Nach Modul-Tabelle (nach Zeile: pdf.ln(8))
# Zweite Seite: Diagramm
if plan_module_ids is not None:
    from tools.diagram_tools import generate_learning_path_diagram
    diagram = generate_learning_path_diagram(cert_id, plan_module_ids, completed_module_ids)
    if "svg" in diagram:
        pdf.add_page()
        # SVG als Bild einbetten (fpdf2 unterstützt SVG nativ)
        pdf.image_svg(diagram["svg"], x=10, y=10, w=190)
```

**Hinweis:** `fpdf2` unterstützt SVG via `pdf.image_svg()` ab Version 2.5.0. Prüfen mit `pip show fpdf2 | grep Version`.

**Test:**
```bash
curl -s -X POST http://localhost:5000/execute \
  -H "Content-Type: application/json" \
  -d '{"function": "generate_plan_pdf", "arguments": {"cert_id": 1, "plan_module_ids": ["SDG7-CH-NAM","SDG4-CH-FLEX"], "completed_module_ids": ["SDG7-CH-NAM"]}}' \
  | python3 -c "import json,sys,base64; d=json.load(sys.stdin)['data']; print(len(base64.b64decode(d['base64'])), 'bytes')"
```
Erwartet: Deutlich grösser als vorher (durch zweite Seite)

**Commit:**
```bash
git add backend/src/tools/pdf_tools.py
git commit -m "feat: add diagram page to PDF when plan_module_ids provided"
```

---

### Task 5: Diagramm-Vorschau im Chat-Frontend

**Datei:** `frontend/moodle_plugin/local/ai_system/index.php`

**Änderungen:**

1. **`[DIAGRAM]`-Tag parsen** in `addBotMsg` (analog zu `[OPTIONS]`):
```javascript
// Diagramm-Tag parsen
var diagMatch = text.match(/\[DIAGRAM\]cert_id=(\d+)(?:&plan=([^\]]+))?(?:&done=([^\]]+))?\[\/DIAGRAM\]/i);
if (diagMatch) {
  var certId = diagMatch[1];
  var plan = diagMatch[2] || '';
  var done = diagMatch[3] || '';
  renderDiagramInChat(lastBot, certId, plan, done);
}
```

2. **`renderDiagramInChat(botDiv, certId, plan, done)`**:
```javascript
function renderDiagramInChat(parentEl, certId, plan, done) {
  var bubble = parentEl.querySelector('.bubble');
  if (!bubble || bubble.querySelector('.diagram-preview')) return;
  var url = '/local/ai_system/diagram_proxy.php?cert_id=' + certId 
            + '&plan=' + encodeURIComponent(plan) 
            + '&done=' + encodeURIComponent(done);
  var img = document.createElement('img');
  img.className = 'diagram-preview';
  img.src = url;
  img.style.maxWidth = '100%';
  img.style.borderRadius = '8px';
  img.style.marginTop = '8px';
  img.alt = 'Lernpfad-Diagramm';
  bubble.appendChild(img);
}
```

3. **KI-Prompt erweitern** in `api_client.php`:
```
[DIAGRAM]cert_id=1&plan=SDG7-CH-NAM|SDG4-CH-FLEX&done=SDG7-CH-NAM[/DIAGRAM]
→ Zeigt ein SVG-Diagramm im Chat an
```

**Commit:**
```bash
git add frontend/moodle_plugin/local/ai_system/index.php frontend/moodle_plugin/local/ai_system/api_client.php
git commit -m "feat: add [DIAGRAM] tag parsing + chat preview"
```

---

### Task 6: Diagramm-Proxy (`diagram_proxy.php`)

**Datei:** Neu: `frontend/moodle_plugin/local/ai_system/diagram_proxy.php`

Analog zu `download_plan.php`:
```php
<?php
$cert_id = intval($_GET['cert_id'] ?? 0);
$plan = $_GET['plan'] ?? '';
$done = $_GET['done'] ?? '';

$url = "http://backend:5000/render-diagram?cert_id=$cert_id"
     . "&plan=" . urlencode($plan)
     . "&done=" . urlencode($done);

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$svg = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    header('Content-Type: image/svg+xml');
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="50"><text x="10" y="30">Fehler</text></svg>';
    exit;
}

header('Content-Type: image/svg+xml');
echo $svg;
```

**Commit:**
```bash
git add frontend/moodle_plugin/local/ai_system/diagram_proxy.php
git commit -m "feat: add diagram_proxy.php for SVG rendering in chat"
```

---

### Task 7: PDF-Download-Button auch für Diagramm

**Datei:** `frontend/moodle_plugin/local/ai_system/index.php`

**Änderung:** Der bestehende PDF-Button bekommt einen zweiten Button "📊 Lernpfad-Diagramm" daneben:

```javascript
function renderPdfButtonInChat(parentEl, certId) {
  // Bestehenden PDF-Button belassen
  // ... (unchanged)
  
  // Zusätzlich: Diagramm-Button
  if (currentCompletedIds.length > 0) {
    var hasStringCodes = currentCompletedIds.some(function(id) { 
      return typeof id === 'string' || id.toString().match(/[A-Z]/); 
    });
    if (hasStringCodes) {
      var codes = currentCompletedIds.join('|');
      var btn2 = document.createElement('div');
      btn2.className = 'chat-option pdf-dl';
      btn2.innerHTML = '<div class="opt-box" style="background:#2E86AB;border-color:#2E86AB;">📊</div><span>Lernpfad-Diagramm anzeigen</span>';
      btn2.onclick = function() { renderDiagramInChat(parentEl, currentCertId, codes, ''); };
      wrap.appendChild(btn2);
    }
  }
}
```

**Commit:**
```bash
git add frontend/moodle_plugin/local/ai_system/index.php
git commit -m "feat: add diagram preview button next to PDF button"
```

---

## Feature 2: 🔍 Fuzzysuche mit pg_trgm

**Ziel:** Module finden auch bei Tippfehlern oder semantisch ähnlichen Begriffen — ohne neue Abhängigkeiten (PostgreSQL `pg_trgm` ist bereits installiert).

**Integration mit Feature 3:** Die neue Fuzzy-Suche wird als Tool registriert (wie `generate_plan_pdf`) und per `[TOOL_CALLS]` von der KI nutzbar gemacht.

### Tasks

---

### Task 8: pg_trgm Extension prüfen + ggf. aktivieren

**Datei:** Keine (SQL direkt in DB)

```bash
docker exec sdg_database psql -U postgres -d sdg_campus -c "CREATE EXTENSION IF NOT EXISTS pg_trgm;"
```

**Prüfen:**
```bash
docker exec sdg_database psql -U postgres -d sdg_campus -c "SELECT * FROM pg_extension WHERE extname='pg_trgm';"
```
Erwartet: Eine Zeile mit `pg_trgm`

**Ggf. Index auf `module_name` anlegen (falls nicht vorhanden):**
```sql
CREATE INDEX IF NOT EXISTS idx_modules_name_trgm ON modules USING gin (module_name gin_trgm_ops);
```

**Commit:**
```bash
git commit -m "chore: enable pg_trgm extension for fuzzy search"
```

---

### Task 9: Tool `search_modules_fuzzy(query)` im Backend

**Datei:** `backend/src/tools/module_tools.py`

**Neue Funktion:**
```python
def search_modules_fuzzy(query: str, limit: int = 10, threshold: float = 0.2):
    """Trigram-Ähnlichkeitssuche über Modulnamen und -codes.
    
    Findet Module auch bei Tippfehlern oder ähnlichen Begriffen.
    """
    with get_db_cursor() as cur:
        sql = """
            SELECT m.*, 
                   GREATEST(
                       similarity(m.module_name, %s),
                       similarity(m.module_code, %s) * 0.7,
                       COALESCE(similarity(d.abstract, %s), 0) * 0.5
                   ) AS sim
            FROM modules m
            LEFT JOIN module_details d ON d.module_id = m.id
            WHERE similarity(m.module_name, %s) > %s
               OR similarity(m.module_code, %s) > %s
               OR (d.abstract IS NOT NULL AND similarity(d.abstract, %s) > %s)
            ORDER BY sim DESC
            LIMIT %s
        """
        cur.execute(sql, (query, query, query, query, threshold, 
                          query, threshold * 1.5, query, threshold * 1.5, limit))
        results = cur.fetchall()
        
        # Fallback: wenn nichts gefunden → ILIKE-Suche
        if not results:
            from tools.module_tools import search_modules
            return search_modules(query, limit)
        
        return results
```

**Wichtig:** `module_details`-Tabelle existiert? Prüfen:
```bash
docker exec sdg_database psql -U postgres -d sdg_campus -c "\dt" | grep module_details
```
Falls nicht: `abstract` weglassen.

**Test:**
```bash
curl -s -X POST http://localhost:5000/execute \
  -H "Content-Type: application/json" \
  -d '{"function": "search_modules_fuzzy", "arguments": {"query": "Umweltschutz"}}' \
  | python3 -c "import json,sys; [print(r['module_code'],r.get('sim',0)) for r in json.load(sys.stdin)['data']]"
```
Erwartet: Module zu SDG 13/14/15 mit similarity > 0.2

**Commit:**
```bash
git add backend/src/tools/module_tools.py
git commit -m "feat: add search_modules_fuzzy with pg_trgm similarity"
```

---

### Task 10: Tool `get_recommendations_by_keywords(keywords)`

**Datei:** `backend/src/tools/module_tools.py` (am Ende)

**Neue Funktion:** Volltext-Suche über Modulname + Beschreibung.

```python
def get_recommendations_by_keywords(keywords: str, limit: int = 10):
    """Volltext-Suche über Modulnamen und Beschreibungen.
    
    Zerlegt den Suchtext in Wörter und sucht per PostgreSQL tsvector.
    """
    with get_db_cursor() as cur:
        sql = """
            SELECT DISTINCT m.id, m.module_code, m.module_name, m.ects_credits,
                   ts_rank(to_tsvector('german', 
                       m.module_name || ' ' || COALESCE(d.abstract, '')), 
                       plainto_tsquery('german', %s)) AS rank,
                   COALESCE(s.primary_name, '') AS sdg_name
            FROM modules m
            LEFT JOIN module_details d ON d.module_id = m.id
            LEFT JOIN sdgs s ON m.sdg_id = s.id
            WHERE to_tsvector('german', 
                  m.module_name || ' ' || COALESCE(d.abstract, '')) @@ 
                  plainto_tsquery('german', %s)
            ORDER BY rank DESC
            LIMIT %s
        """
        cur.execute(sql, (keywords, keywords, limit))
        results = cur.fetchall()
        
        # Fallback: Fuzzy-Suche
        if not results:
            return search_modules_fuzzy(keywords, limit, threshold=0.15)
        
        return results
```

**Test:**
```bash
curl -s -X POST http://localhost:5000/execute \
  -H "Content-Type: application/json" \
  -d '{"function": "get_recommendations_by_keywords", "arguments": {"keywords": "nachhaltige Stadt"}}' \
  | python3 -c "import json,sys; [print(r['module_code'],r.get('rank',0)) for r in json.load(sys.stdin)['data']]"
```
Erwartet: SDG-11 Module (Nachhaltige Städte und Gemeinden)

**Commit:**
```bash
git add backend/src/tools/module_tools.py
git commit -m "feat: add get_recommendations_by_keywords with fulltext search"
```

---

### Task 11: Tool-Registrierung + __init__.py

**Datei:** `backend/src/tools/__init__.py`

```python
from .module_tools import search_modules, search_modules_fuzzy, get_recommendations_by_keywords

__all__ = [
    # ... bestehende exports
    "search_modules_fuzzy",
    "get_recommendations_by_keywords",
]
```

**Datei:** `backend/src/server.py`

```python
TOOLS = {
    # ... bestehende
    "search_modules_fuzzy": search_modules_fuzzy,
    "get_recommendations_by_keywords": get_recommendations_by_keywords,
}
```

**Docker neubauen:**
```bash
docker compose build --no-cache backend && docker compose up --force-recreate -d backend
```

**Commit:**
```bash
git add backend/src/tools/__init__.py backend/src/server.py
git commit -m "feat: register fuzzy search + recommendation tools"
```

---

### Task 12: System-Prompt erweitern

**Datei:** `frontend/moodle_plugin/local/ai_system/api_client.php`

**Neue Tool-Beispiele im Prompt:**
```
- Beispiele für Fuzzy-Suche:
  [TOOL_CALLS]search_modules_fuzzy{"query":"erneuerbare energien"}
  [TOOL_CALLS]get_recommendations_by_keywords{"keywords":"ich mag umwelt und nachhaltigkeit"}
- search_modules_fuzzy: findet Module auch bei Tippfehlern (pg_trgm)
- get_recommendations_by_keywords: Volltext-Suche über Modulname + Beschreibung
```

**Anleitung für KI:** "Wenn ein User vage beschreibt was er sucht ('Umwelt', 'Energie', 'Stadt'), nutze `search_modules_fuzzy` statt `search_modules`."

**Commit:**
```bash
git add frontend/moodle_plugin/local/ai_system/api_client.php
git commit -m "feat: add fuzzy search + recommendation examples to system prompt"
```

---

### Task 13: Integrationstest

**Datei:** `tests/test_search.py` (neu, falls Test-Verzeichnis existiert)

```python
def test_fuzzy_search_finds_similar():
    data = search_modules_fuzzy("Umweltschutz")
    assert len(data) > 0
    codes = [r["module_code"] for r in data]
    assert any("SDG13" in c or "SDG14" in c or "SDG15" in c for c in codes)

def test_recommendations_by_keywords():
    data = get_recommendations_by_keywords("nachhaltige Stadt")
    assert len(data) > 0
    codes = [r["module_code"] for r in data]
    assert any("SDG11" in c for c in codes)

def test_fuzzy_typo_tolerance():
    data = search_modules_fuzzy("Erneuerbahr")  # Tippfehler!
    assert len(data) > 0
    codes = [r["module_code"] for r in data]
    assert any("SDG7" in c for c in codes)
```

**Commit:**
```bash
git add tests/test_search.py
git commit -m "test: add fuzzy search + recommendation tests"
```

---

## Zeitlicher Fahrplan (aktualisiert)

| Phase | Tasks | Geschätzter Aufwand |
|-------|-------|-------------------|
| **1. Visueller Lernpfad** | 1–7 (SVG-Diagramm + Chat + PDF) | ~3-4h |
| **2. Fuzzysuche** | 8–12 (pg_trgm + Tools + Prompt) | ~2h |
| **3. Tests + Feinschliff** | 13 + Docker-Neubau | ~1h |
| | **Gesamt** | **~6-7h** |

---

## Anhängigkeiten

| Feature | Neue Pakete | Bestehende Skills |
|---------|-------------|-------------------|
| 1. Diagramm | Keine (reines SVG) | `architecture-diagram` (für Inspiration) |
| 1. PDF-Diagramm | `fpdf2 >= 2.5.0` (prüfen) | — |
| 2. Fuzzysuche | Keine (PostgreSQL `pg_trgm`) | — |

## Risiken

1. **SVG-in-PDF**: `fpdf2.image_svg()` unterstützt nur einfaches SVG. Falls das Diagramm zu komplex ist, muss es als PNG konvertiert werden (Pillow ist installiert).
2. **module_details Tabelle**: Existiert möglicherweise nicht. Falls nicht, `get_recommendations_by_keywords` ohne `abstract`-Spalte arbeiten lassen.
3. **Chat-Diagramm-Größe**: Sehr breite SVGs können den Chat sprengen. Max-Breite 100% per CSS begrenzen.
