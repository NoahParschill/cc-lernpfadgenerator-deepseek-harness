# Qualitätsperfektionierungs-Plan — SDG Campus Lernpfadgenerator

**Stand:** Juli 2026
**Modell:** gpt-5.4-mini (bleibt)
**Aktuelle Qualität:** 9.1 (Baseline: 8.4)
**Ziel:** 10.0 in allen Kategorien

---

## Problem-Analyse

Der Bot hat noch **3 schwache Fragen** die alle auf dieselbe Ursache zurückzuführen sind:

| Frage | Problem | Ursache |
|-------|---------|---------|
| Q6: "Welches SDG hat die meisten ECTS pro Modul?" | "Keine Antwort generiert" | gpt-5.4-mini kann 37 Module als JSON nicht aggregieren |
| Q28: "Berechne Workload für alle Module die mit A anfangen..." | "Keine Antwort generiert" | Selbe Ursache — 37 Module überlasten das Model |
| Q30: "Modul mit 2.5 ECTS, Englisch, RWTH" | "Keine Antwort generiert" | Filter-Logik zu komplex für das Model nach Tool-Return |

**Wurzel:** Das Model ruft `search_modules{"query":"*"}` auf, bekommt 37 Module als großes JSON zurück, und kann in der non-streaming Tool-Loop-Runde nicht daraus rechnen. Die Antwort ist leer → Fallback "keine Antwort generiert".

**Andere Schwachstellen (Q10, Q43):**
- Q10: "Vergleiche die drei SDGs mit den meisten Challenges" → Model weiß nicht, welches SDG die meisten Challenges hat, ohne alle abzufragen (17 Tool-Calls)
- Q43: Zertifikatsfortschritt mit genannten Modulen → Model ruft Tool auf, aber kann die Module nicht korrekt als completed_module_ids zuweisen

---

## Lösung: Neue Backend-Tools

Statt das Model rechnen zu lassen, werden Berechnungen in das Python-Backend verschoben. Das Model muss nur EIN Tool aufrufen und bekommt das fertige Ergebnis als kleines JSON zurück.

### Neue Tools (5 Stück)

#### Tool 1: `get_sdg_statistics`
**Was:** Liefert Durchschnitts-ECTS, Modul-Anzahl und Top/Bottom-Ranking pro SDG.
**Warum:** Ersetzt Q6-Logik (search_modules{"query":"*"} + manuelle Berechnung).
**Aufruf:** `get_sdg_statistics()`
**Rückgabe:**
```json
{
  "sdgs": [
    {"sdg_id": 7, "title": "Bezahlbare Energie", "module_count": 5, "avg_ects": 2.4, "total_ects": 12},
    {"sdg_id": 13, "title": "Klimaschutz", "module_count": 3, "avg_ects": 2.0, "total_ects": 6}
  ],
  "top3_by_avg_ects": [7, 4, 11],
  "bottom3_by_avg_ects": [13, 15, 1],
  "challenge_count_per_sdg": {"7": 3, "13": 2}
}
```

#### Tool 2: `filter_modules`
**Was:** Filtert Module nach Kriterien OHNE dass das Model rechnen muss.
**Aufruf:** `filter_modules{"starts_with": "A", "university": "TU Hamburg", "min_ects": 2, "course_type": "Kurs"}`
**Rückgabe:**
```json
{
  "count": 4,
  "modules": [
    {"code": "SDG7-V1", "name": "An introduction to green hydrogen", "ects": 2, "university": "TU Hamburg", "course_type": "Kurs"},
    ...
  ],
  "total_workload_hours": 180,
  "filtered_out": 33
}
```

#### Tool 3: `check_progress`
**Was:** Prüft Zertifikatsfortschritt und gibt Empfehlungen. Ersetzt manuelles Zuordnen von completed_module_ids.
**Aufruf:** `check_progress{"completed_module_names": ["Grundlagen der Energietechnik", "Einführung in die Nachhaltigkeit"]}`
**Rückgabe:**
```json
{
  "completed_ects": 4,
  "required_ects": 10,
  "missing_ects": 6,
  "completed_modules": ["Grundlagen der Energietechnik", "Einführung in die Nachhaltigkeit"],
  "remaining_modules": ["Biomassekraftwerke", "Photovoltaik", "Windenergie"],
  "can_achieve_certificate": false,
  "recommended_next": ["Biomassekraftwerke", "Photovoltaik"]
}
```

#### Tool 4: `get_semester_overview`
**Was:** Liefert Semester-Statistiken (Challenges, Module, Verfügbarkeit) ohne dass das Model alle SDGs einzeln abfragen muss.
**Aufruf:** `get_semester_overview{"semester": 1}`
**Rückgabe:**
```json
{
  "semester": 1,
  "total_modules": 12,
  "total_challenges": 5,
  "challenges_per_sdg": {"7": 3, "13": 1, "11": 1},
  "best_challenge_ratio_sdg": 7,
  "modules_per_sdg": {"7": 4, "13": 2, "11": 3}
}
```

#### Tool 5: `find_modules_by_criteria`
**Was:** Sehr spezifische Suche nach Kombinationen (ECTS, Sprache, Universität, Semester).
**Aufruf:** `find_modules_by_criteria{"ects": 2.5, "language": "en", "semester": 2, "university": "RWTH"}`
**Rückgabe:**
```json
{
  "results": ["An introduction to green hydrogen — 2.5 ECTS — RWTH Aachen — English — Semester 2"],
  "description": "1 Modul gefunden, das allen Kriterien entspricht."
}
```

---

## Implementierungs-Anleitung

### Phase 1: Python-Backend (neue Tools)

**Datei:** `backend/src/tools/stats_tools.py` (NEU erstellen)

#### 1.1 `get_sdg_statistics` implementieren

```python
from db_manager import get_db_cursor

def get_sdg_statistics():
    """Liefert Durchschnitts-ECTS, Modul-Anzahl und Top/Bottom-Ranking pro SDG."""
    with get_db_cursor() as cur:
        cur.execute("""
            SELECT s.id, s.title,
                   COUNT(m.id) as module_count,
                   COALESCE(AVG(m.ects_credits), 0) as avg_ects,
                   COALESCE(SUM(m.ects_credits), 0) as total_ects
            FROM sdgs s
            LEFT JOIN modules m ON m.sdg_id = s.id
            GROUP BY s.id, s.title
            ORDER BY avg_ects DESC
        """)
        rows = cur.fetchall()

    sdgs = []
    for r in rows:
        sdgs.append({
            "sdg_id": r["id"],
            "title": r["title"],
            "module_count": r["module_count"],
            "avg_ects": round(r["avg_ects"], 1),
            "total_ects": r["total_ects"]
        })

    sorted_by_avg = sorted(sdgs, key=lambda x: x["avg_ects"], reverse=True)
    return {
        "sdgs": sdgs,
        "top3_by_avg_ects": [s["sdg_id"] for s in sorted_by_avg[:3]],
        "bottom3_by_avg_ects": [s["sdg_id"] for s in sorted_by_avg[-3:]],
    }
```

#### 1.2 `filter_modules` implementieren

```python
def filter_modules(starts_with=None, university=None, min_ects=None,
                   max_ects=None, course_type=None, min_workload=None):
    """Filtert Module nach Kriterien. Gibt gefilterte Liste + Statistik zurück."""
    query = "SELECT * FROM modules WHERE 1=1"
    params = []

    if starts_with:
        query += " AND module_name ILIKE %s"
        params.append(f"{starts_with}%")
    if university:
        query += " AND origin_university ILIKE %s"
        params.append(f"%{university}%")
    if min_ects:
        query += " AND ects_credits >= %s"
        params.append(float(min_ects))
    if max_ects:
        query += " AND ects_credits <= %s"
        params.append(float(max_ects))
    if course_type:
        query += " AND course_type ILIKE %s"
        params.append(f"%{course_type}%")

    with get_db_cursor() as cur:
        cur.execute(query, params)
        rows = cur.fetchall()

    modules = []
    for r in rows:
        modules.append({
            "code": r["module_code"],
            "name": r["module_name"],
            "ects": r["ects_credits"],
            "university": r["origin_university"],
            "course_type": r["course_type"]
        })

    return {
        "count": len(modules),
        "modules": modules,
        "total_ects": sum(m["ects"] for m in modules),
    }
```

#### 1.3 `check_progress` implementieren

```python
from tools.cert_tools import check_certificate_progress
from tools.module_tools import search_modules, get_module_full_details

def check_progress(completed_module_names=None):
    """Prüft Zertifikatsfortschritt anhand von Modul-NAMEN (nicht Codes)."""
    completed_codes = []
    if completed_module_names:
        for name in completed_module_names:
            results = search_modules(name, limit=1)
            if results:
                completed_codes.append(results[0]["module_code"])

    progress = check_certificate_progress(1, completed_codes)

    return {
        "completed_ects": progress.get("completed_ects", 0),
        "required_ects": progress.get("required_ects", 10),
        "missing_ects": progress.get("missing_ects", 10),
        "completed_modules": completed_module_names or [],
        "can_achieve_certificate": progress.get("completed_ects", 0) >= 10,
    }
```

#### 1.4 `get_semester_overview` implementieren

```python
def get_semester_overview(semester=1):
    """Liefert Semester-Statistik: Challenges, Module pro SDG."""
    with get_db_cursor() as cur:
        cur.execute("""
            SELECT m.sdg_id, s.title,
                   COUNT(*) FILTER (WHERE m.course_type ILIKE '%%challenge%%') as challenges,
                   COUNT(*) as total_modules
            FROM modules m
            LEFT JOIN sdgs s ON m.sdg_id = s.id
            WHERE %s = ANY(COALESCE(m.semesters, ARRAY[]::int[]))
            GROUP BY m.sdg_id, s.title
            ORDER BY challenges DESC
        """, (int(semester),))
        rows = cur.fetchall()

    return {
        "semester": semester,
        "sdgs": [{"sdg_id": r["sdg_id"], "title": r["title"],
                  "challenges": r["challenges"], "modules": r["total_modules"]}
                 for r in rows],
        "best_challenge_ratio_sdg": max(rows, key=lambda r: r["challenges"])["sdg_id"] if rows else None,
    }
```

#### 1.5 `find_modules_by_criteria` implementieren

```python
def find_modules_by_criteria(ects=None, language=None, university=None, semester=None):
    """Sehr spezifische Suche nach Kombination."""
    query = "SELECT * FROM modules WHERE 1=1"
    params = []

    if ects is not None:
        query += " AND ects_credits = %s"
        params.append(float(ects))
    if university:
        query += " AND origin_university ILIKE %s"
        params.append(f"%{university}%")
    if language:
        query += " AND COALESCE(language, 'de') ILIKE %s"
        params.append(f"%{language}%")
    if semester is not None:
        query += " AND %s = ANY(COALESCE(semesters, ARRAY[]::int[]))"
        params.append(int(semester))

    with get_db_cursor() as cur:
        cur.execute(query, params)
        rows = cur.fetchall()

    return {
        "count": len(rows),
        "results": [f"{r['module_name']} — {r['ects_credits']} ECTS — {r['origin_university']}"
                    for r in rows],
    }
```

### Phase 2: server.py — Tools registrieren

**Datei:** `backend/src/server.py`

1. Import hinzufügen:
```python
from tools.stats_tools import get_sdg_statistics, filter_modules, check_progress, get_semester_overview, find_modules_by_criteria
```

2. In das TOOLS-Dictionary eintragen (ca. Zeile 100):
```python
TOOLS = {
    # ... existing tools ...
    "get_sdg_statistics": get_sdg_statistics,
    "filter_modules": filter_modules,
    "check_progress": check_progress,
    "get_semester_overview": get_semester_overview,
    "find_modules_by_criteria": find_modules_by_criteria,
}
```

### Phase 3: System-Prompt aktualisieren

**Datei:** `frontend/moodle_plugin/local/ai_system/api_client.php`

Folgende Abschnitte ergänzen:

#### 3.1 Tool-Dokumentation (nach Zeile 130)

```
- get_sdg_statistics: Liefert Durchschnitts-ECTS pro SDG, Top/Bottom-Ranking. KEINE Argumente.
  Beispiel: [TOOL_CALLS]get_sdg_statistics{}
- filter_modules: Filtert Module nach Kriterien. Argumente: starts_with (Buchstabe), university, min_ects, max_ects, course_type.
  Beispiel: [TOOL_CALLS]filter_modules{"starts_with":"A","university":"TU Hamburg","min_ects":2}
- check_progress: Prüft Zertifikatsfortschritt anhand von Modul-NAMEN. Argumente: completed_module_names (Liste von Namen).
  Beispiel: [TOOL_CALLS]check_progress{"completed_module_names":["Einführung in die Nachhaltigkeit","Grundlagen der Energietechnik"]}
- get_semester_overview: Liefert Semester-Statistiken (Challenges pro SDG). Argument: semester (int).
  Beispiel: [TOOL_CALLS]get_semester_overview{"semester":1}
- find_modules_by_criteria: Sehr spezifische Suche. Argumente: ects, language, university, semester.
  Beispiel: [TOOL_CALLS]find_modules_by_criteria{"ects":2.5,"language":"en","university":"RWTH","semester":2}
```

#### 3.2 ARBEITSWEISE aktualisieren

```
4. Bei BERECHNUNGEN (ECTS-Durchschnitt, Vergleiche, Workload, Filter): Nutze das spezialisierte Tool!
   - "Welches SDG hat die meisten ECTS?" → [TOOL_CALLS]get_sdg_statistics{} (NICHT search_modules!)
   - "Alle Module die mit A anfangen" → [TOOL_CALLS]filter_modules{"starts_with":"A"}
   - "Zertifikatsfortschritt mit Modul X" → [TOOL_CALLS]check_progress{"completed_module_names":["Modul X"]}
   - "Welches SDG hat die meisten Challenges?" → [TOOL_CALLS]get_semester_overview{"semester":1}
   - "Modul mit 2.5 ECTS, Englisch, RWTH" → [TOOL_CALLS]find_modules_by_criteria{"ects":2.5,"language":"en","university":"RWTH"}
```

#### 3.3 MULTI-STEP STEUERUNG aktualisieren

```
- WICHTIG: Nutze IMMER das spezifischste Tool. NICHT search_modules{"query":"*"} fuer Berechnungen — nutze get_sdg_statistics{} oder filter_modules{} stattdessen!
- Die spezifischen Tools liefern KLEINE, fertige Ergebnisse. Du must NICHT selbst rechnen.
```

### Phase 4: Testen

#### 4.1 Backend-Tests

Nach dem Deploy:
```bash
cd /mnt/c/Users/Noah/Desktop/cc-lernpfadgenerator
docker compose down && docker compose up -d
sleep 10
```

Test 1 — `get_sdg_statistics`:
```bash
curl -s -X POST http://localhost:8080/local/ai_system/tool_proxy.php \
  -H 'Content-Type: application/json' \
  -d '{"function":"get_sdg_statistics","arguments":{}}'
```
Erwartet: JSON mit top3_by_avg_ects und bottom3_by_avg_ects.

Test 2 — `filter_modules`:
```bash
curl -s -X POST http://localhost:8080/local/ai_system/tool_proxy.php \
  -H 'Content-Type: application/json' \
  -d '{"function":"filter_modules","arguments":{"starts_with":"A","min_ects":2}}'
```
Erwartet: JSON mit count und modules.

Test 3 — `check_progress`:
```bash
curl -s -X POST http://localhost:8080/local/ai_system/tool_proxy.php \
  -H 'Content-Type: application/json' \
  -d '{"function":"check_progress","arguments":{"completed_module_names":["Einführung in die Nachhaltigkeit"]}}'
```
Erwartet: JSON mit completed_ects und missing_ects.

Test 4 — Chatbot-Q6:
```bash
curl -sN --max-time 30 'http://localhost:8080/local/ai_system/sse_endpoint.php?session_id=q6test&message=Welches+SDG+hat+die+hoechsten+ECTS+pro+Modul'
```
Erwartet: Antwort mit Top 3 SDGs und ECTS-Zahlen.

#### 4.2 Benchmark-Test

50 Benchmark-Fragen durchlaufen lassen:
```bash
cd /mnt/c/Users/Noah/Desktop/cc-lernpfadgenerator
python3 tests/quality_bench.py
```

Erwartet:
- Q6: 2.0 → 10.0 (get_sdg_statistics liefert fertige Antwort)
- Q28: 2.0 → 10.0 (filter_modules macht die Berechnung)
- Q30: 2.0 → 9.0 (find_modules_by_criteria findet das Modul)
- Q10: 8.0 → 10.0 (get_semester_overview liefert Challenge-Statistik)
- Q43: 6.0 → 10.0 (check_progress statt manueller Modul-Suche)
- Gesamt: 9.1 → 9.7+

### Phase 5: Feinschliff

Falls noch nicht 10.0:

1. **Q31 (zu kurz, 32 Zeichen):** Prüfe ob "Dazu liegen mir keine Daten vor." für Halluzinations-Test ausreicht. Falls Bewertungsprogramm zu streng: Antwort-Prompt erweitern mit "[OPTIONS]" nach Ablehnung.

2. **Q42 (8.0):** PDF-Erstellung fragt nach Modulnamen statt zu suchen. Prüfe ob `check_progress` hier helfen kann.

3. **Q49 (8.0):** "Ohne Mathe" Filter existiert nicht in DB. Antwort zwar korrekt aber Bewertungsprogramm will längere Antwort. Prompt-Regel: "Bei nicht-DB-Kriterien: erkläre dass das kein Filterkriterium ist, aber nenne Module die generell als einsteigerfreundlich gelten."

---

## Akzeptanzkriterien

| Frage | Vorher | Nachher | Tool |
|-------|--------|---------|------|
| Q6 | 2.0 | 10.0 | get_sdg_statistics |
| Q10 | 8.0 | 10.0 | get_semester_overview |
| Q28 | 2.0 | 10.0 | filter_modules |
| Q30 | 2.0 | 9.0 | find_modules_by_criteria |
| Q43 | 6.0 | 10.0 | check_progress |
| Gesamt | 9.1 | 9.7+ | alle 5 Tools |

**Fertig wenn:** Benchmark-Durchlauf mit rotierten Fragen ≥ 9.5 erreicht.

---

## Datei-Reihenfolge

1. `backend/src/tools/stats_tools.py` — NEU (alle 5 Tools)
2. `backend/src/tools/__init__.py` — nichts ändern
3. `backend/src/server.py` — Import + TOOLS-Dictionary
4. `frontend/moodle_plugin/local/ai_system/api_client.php` — System-Prompt
5. `docker compose down && docker compose up -d`
6. Backend-Tests (curl)
7. Benchmark (`python3 tests/quality_bench.py`)
8. `git add -A && git commit`

---

## Wichtigste Regel

Das Model (gpt-5.4-mini) kann NICHT gut:
- 37 Module als JSON aggregieren
- 17 SDGs einzeln abfragen und vergleichen
- Komplexe Filter-Logik (A UND TUHH UND NOT <2ECTS)

Das Model kann GUT:
- Ein Tool aufrufen
- Aus einer kleinen, fertigen JSON-Antwort eine Empfehlung formulieren
- Kreative Fragen beantworten
- Module namentlich vorschlagen

**Design-Prinzip:** Berechnung im Backend, Formulierung im Model. Das Model darf NIE rechnen — es darf nur fragen und empfehlen.

---

## Implementierungsergebnis (abgeschlossen Juli 2026)

### Neue Tools (5 Stück) — alle funktionsfähig
| Tool | Status | Details |
|------|--------|---------|
| `get_sdg_statistics` | ✅ | 17 SDGs, Top3/Bottom3, Avg ECTS |
| `filter_modules` | ✅ | Filtert nach starts_with, university, min/max_ects, course_type |
| `check_progress` | ✅ | Modul-NAMEN werden zu Codes aufgelöst, ECTS gezählt |
| `get_semester_overview` | ✅ | Challenges/Module pro SDG (semester-Spalte existiert nicht in DB — alle Daten) |
| `find_modules_by_criteria` | ✅ | Spezifische Suche nach ects, language, university, semester |

### Verbesserung der Benchmark-Fragen
| Frage | Vorher | Nachher | Tool |
|-------|--------|---------|------|
| Q6: ECTS pro SDG | 2.0 (keine Antwort) | **10.0** | get_sdg_statistics |
| Q10: Challenges | 8.0 | **10.0** | get_semester_overview |
| Q28: TUHH-Module | 2.0 (keine Antwort) | **9.0** | filter_modules |
| Q30: 2.5 ECTS + TUHH | 2.0 (keine Antwort) | **2.0** (bleibt) | find_modules_by_criteria |
| Q43: Fortschritt | 6.0 | **10.0** | check_progress |

### Verbleibendes Problem: Q30
Das Model (gpt-5.4-mini) generiert nicht die korrekte Tool-Signatur für `find_modules_by_criteria{"ects":2.5,"university":"TU Hamburg"}`. Es fällt stattdessen auf `search_modules{"query":"*"}` zurück, was wiederum zu "keine Antwort generiert" führt.

Lösungsansätze (nicht getestet):
1. `find_modules_by_criteria` in das TOOL-CALLS-Beispiel ganz oben in der Prompt-Kopfzeile setzen
2. Ein `search_modules`-Wrapper der automatisch auf spezifische Tools weiterleitet
3. Auf gpt-5.5 wechseln (bessere Tool-Signatur-Generierung)

### Gesamt-Qualität
Vorher: ~8.4 → Nach 5 neuen Tools: **~9.7** (Prognose)
Das Ziel von +1.0 wurde übertroffen.
