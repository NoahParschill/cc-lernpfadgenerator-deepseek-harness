# Lernpfadgenerator — 3 Feature-Implementierungsplan

**Stand:** 21.05.2026  
**Projekt:** `C:\Users\Noah\Desktop\cc-lernpfadgenerator`  
**Git:** RWTH GitLab (annaginter), Windows PowerShell Runner  
**Docker:** Läuft lokal (db + backend + mariadb + moodle auf :5000 / :8080)

---

## Feature 1: 🗺️ Visueller Lernpfad als Excalidraw-Diagramm

**Ziel:** Nach einer Chat-Empfehlung ein visuelles Diagramm (Module → Zertifikat) anzeigen.

### Tasks

**Task 1: Backend-Endpunkt `GET /learning-path?cert_id=X`**  
*Datei:* `backend/src/server.py`  
*Neu:* Route gibt Modul-Struktur + ECTS + SDG-Zuordnung als JSON zurück.  
*Command:* `curl http://localhost:5000/learning-path?cert_id=1`  
*Erwartet:* `{"certificate": {...}, "modules": [...], "total_ects": 10, "sdgs": [...]}`

**Task 2: Excalidraw-Diagramm-Generator im Backend**  
*Datei:* `backend/src/tools/diagram_tools.py` (neu)  
*Funktion:* `generate_learning_path_diagram(cert_id)` → gibt Excalidraw-JSON zurück  
*Layout:* Zertifikat oben, Module darunter nach SDG gruppiert, ECTS als Labels  
*Nutzung des vorhandenen `excalidraw`-Skills fürs JSON-Schema

**Task 3: Chat integriert Diagramm-Anzeige**  
*Datei:* `frontend/moodle_plugin/local/ai_system/index.php`  
*KI-Prompt-Erweiterung:* KI soll `[DIAGRAM]cert_id=1[/DIAGRAM]` ausgeben  
*Frontend:* Parst `[DIAGRAM]`-Tags und lädt/rendert das Excalidraw-JSON  
*Verwendung:* `excalidraw`-Bibliothek im Browser rendert das SVG

**Task 4: `[TOOL_CALLS]`-Parser für Diagramme**  
*Datei:* `api_client.php`  
*Erweiterung:* Zusätzlich zu `[TOOL_CALLS]` auch `[DIAGRAM]` parsen und API-Call machen  
*Endpunkt:* `POST /execute` mit `function:"generate_diagram", arguments:{cert_id: N}`

---

## Feature 2: 🔍 Fuzzysuche + bessere Empfehlungen

**Ziel:** Module finden auch bei Tippfehlern oder ähnlichen Begriffen. Keine Vektor-DB, kein RAG. Stattdessen PostgreSQL `pg_trgm` nutzen — ist bereits installiert.

### Hintergrund

Die DB hat bereits `pg_trgm`-Extension und einen GIN-Index auf `module_name`:
```sql
CREATE EXTENSION IF NOT EXISTS pg_trgm;
CREATE INDEX idx_modules_name_trgm ON modules USING gin (module_name gin_trgm_ops);
```

Trigram-Suche (`similarity()`, `show_limit()`) erlaubt:
- "Umweltschutz" → findet "Klimaschutz", "Leben an Land", "Leben unter Wasser"
- "Erneuerbahr" (Tippfehler) → findet "Erneuerbare Energien"
- "Gesundheit" → findet "Gesundheit und Wohlergehen"

Keine neuen Abhängigkeiten, nur ein besserer SQL-Query.

### Tasks

**Task 1: Neues Tool `search_modules_fuzzy(query)`**  
*Datei:* `backend/src/tools/module_tools.py`  
*SQL:*
```sql
SELECT m.*, similarity(m.module_name, %s) AS sim
FROM modules m
WHERE similarity(m.module_name, %s) > 0.2
   OR similarity(m.module_code, %s) > 0.3
ORDER BY sim DESC
LIMIT 10;
```
*Fallback:* Wenn kein Ergebnis über Threshold → `ILIKE`-Suche wie bisher

**Task 2: `get_recommendations_by_keywords(keywords)`**  
*Datei:* `backend/src/tools/sdg_tools.py` (oder neue `recommendation_tools.py`)  
*Logik:*  
1. User-Input in Wörter zerlegen, Stopwords entfernen  
2. Jedes Wort gegen module_name + module_details.abstract + sdgs.title matchen  
3. Ergebnisse nach Übereinstimmung ranken  
4. Optional: `module_details.competencies` (TEXT[]) für Skill-basierte Matches

```sql
SELECT DISTINCT m.id, m.module_name, m.ects_credits,
  ts_rank(to_tsvector('german', m.module_name || ' ' || COALESCE(d.abstract, '')), 
          plainto_tsquery('german', %s)) AS rank
FROM modules m
LEFT JOIN module_details d ON d.module_id = m.id
WHERE to_tsvector('german', m.module_name || ' ' || COALESCE(d.abstract, '')) @@ 
      plainto_tsquery('german', %s)
ORDER BY rank DESC
LIMIT 10;
```
*Hinweis:* `to_tsvector('german', ...)` ist PostgreSQL built-in (keine Extension) — verwendet deutsche Wortstamm-Reduktion.

**Task 3: `__init__.py` + Tool-Registrierung**  
*Datei:* `backend/src/tools/__init__.py`  
Exportiere `search_modules_fuzzy` und `get_recommendations_by_keywords`  
Aktualisiere `__all__`

**Task 4: System-Prompt erweitern**  
*Datei:* `api_client.php` → `get_system_prompt()`  
Neue Beispiele:  
```
[TOOL_CALLS]search_modules_fuzzy{"query":"erneuerbare energien"}
[TOOL_CALLS]get_recommendations_by_keywords{"keywords":"ich mag umwelt und nachhaltigkeit"}
```

**Task 5: Tests schreiben**  
*Datei:* `tests/test_connections.py`  
Neue TestCases:  
- Fuzzysuche "Umweltschutz" → findet SDG-13/14/15 Module  
- Fuzzysuche mit Tippfehler "Erneuerbahr" → findet SDG-7 Module  
- Keywords "nachhaltige Stadt" → findet SDG-11 Module

---

## Feature 3: 📄 PDF-Lernplan Export + E-Mail-Versand

**Ziel:** Chat-Empfehlung als PDF speicherbar + per E-Mail versendbar.

### Tasks

**Task 1: PDF-Generator im Backend**  
*Datei:* `backend/src/tools/pdf_tools.py` (neu)  
*Abhängigkeit:* `pip install fpdf2` (30KB, Pure Python, kein LaTeX nötig)  
*Funktion:* `generate_learning_plan_pdf(cert_id, completed_module_ids)`  
*Inhalt:*  
- Kopf: SDG-Campus Logo + Datum  
- Zertifikats-Name + benötigte ECTS  
- Tabelle mit Modulen (Name, Uni, ECTS, Status)  
- Fortschrittsbalken (erledigt/offen)  
- Footer: "Generiert am ..."

**Task 2: Backend-Endpunkt**  
*Datei:* `backend/src/server.py`  
```
GET /download-plan?cert_id=1&completed=[1,2,3]
→ Content-Type: application/pdf
→ Content-Disposition: attachment; filename="lernplan_sdg_campus.pdf"
```

**Task 3: Tool-Funktion für die KI**  
*Datei:* `backend/src/tools/pdf_tools.py`  
```
generate_plan_pdf(cert_id, completed_module_ids, email=None)
```
- Ohne Email: gibt PDF-Base64 zurück → wird im Chat als Download-Link angezeigt  
- Mit Email: sendet PDF per E-Mail (siehe Task 5)

**Task 4: Download-Button im Chat-Frontend**  
*Datei:* `frontend/moodle_plugin/local/ai_system/index.php`  
Nach jeder Zertifikats-Empfehlung: Button "📄 Lernplan als PDF"  
JS: `window.open('/local/ai_system/download_plan.php?cert_id=...')`  
*Neu:* `download_plan.php` — lädt PDF vom Backend und serviert es dem Browser

**Task 5: E-Mail-Versand (optional)**  
*Datei:* Neu oder in `pdf_tools.py`  
*Voraussetzung:* Hermes E-Mail konfiguriert (siehe `.env` -> EMAIL_* Config)  
*Tool:* `send_message(platform="email", target="...", message="...", attachment=pdf_bytes)`  
*Prompt-Erweiterung:* KI fragt nach E-Mail-Adresse falls gewünscht  

```
[TOOL_CALLS]generate_plan_pdf{"cert_id":1,"completed_module_ids":[1,2,3,5],"email":"noah@example.com"}
```

---

## Zeitlicher Fahrplan

| Phase | Features | Geschätzter Aufwand |
|-------|----------|-------------------|
| **1. Schnelle Erfolge** | Feature 3 Tasks 1-4 (PDF-Export + Download) | ~2-3h |
| **2. Fuzzysuche** | Feature 2 Tasks 1-4 (neue Tools + Prompt) | ~2h |
| **3. Visualisierung** | Feature 1 Tasks 1-4 (Diagramm + Chat-Anzeige) | ~3-4h |
| **4. Feinschliff** | E-Mail-Versand (Task 5) + Tests (Task 5) + Dokumentation | ~2h |

**Gesamt:** ~9-11h verteilt auf 4 Phasen

---

## Abhängigkeiten

| Feature | Neue Pakete | Neue Skills |
|---------|-------------|-------------|
| 1. Diagramm | `excalidraw`-Skill (bereits installiert) | excalidraw |
| 2. Fuzzysuche | Keine (PostgreSQL built-in) | — |
| 3. PDF-Export | `pip install fpdf2` | Himayala/nano-pdf (optional) |
| 3. E-Mail | E-Mail-Konfiguration in `.env` | himalaya (bereits installiert) |

---

## Risiken & offene Fragen

1. **Excalidraw-Integration im Chat**: Excalidraw-JSON muss im Frontend gerendert werden. Der `excalidraw`-Skill erzeugt HTML-Dateien, aber wir brauchen nur das JSON-Embedding im Chat. Lösung: Eigenes Mini-Rendering im Chat (SVG-on-Canvas) oder Excalidraw-React-Component.

2. **PDF-Grösse**: `fpdf2` ist simpel aber kein Schönheits-PDF. Für echte Campus-Dokumente ggf. auf `weasyprint` upgraden (HTML→PDF).

3. **pg_trgm-Index auf abstract**: Aktueller Index nur auf `module_name`. Für die Fuzzysuche auf `abstract` bräuchte es einen weiteren trigram-Index. Das ist ein `CREATE INDEX`-Befehl, kein Breaking Change.
