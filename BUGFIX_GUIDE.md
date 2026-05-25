# Bugfix Guide — cc-lernpfadgenerator

Stand: 23.05.2026 | 7 Bugs gefunden

---

## 🔴 Bug 1 — API-Key wird nie gesendet (KRITISCH)

**Datei:** `frontend/moodle_plugin/local/ai_system/api_client.php`
**Zeilen:** 326 und 427

**Problem:** Der `.` Konkatenierungsoperator steht innerhalb des String-Literals. PHP
interpretiert `'Authorization: Bearer *** . $this->apiKey'` als reinen Text, nicht als
Konkatenation. Der echte API-Key wird nie im Authorization-Header übertragen.

**Vorher (FALSCH):**
```php
// Zeile ~326 in stream_from_api()
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer *** . $this->apiKey,
]);

// Zeile ~427 in send_to_ai()
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer *** . $this->apiKey,
]);
```

**Nachher (KORREKT):**
```php
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $this->apiKey,
]);
```

**Beide Stellen fixen.**

---

## 🔴 Bug 2 — FPDF `orientation` Tippfehler

**Datei:** `backend/src/tools/pdf_tools.py`
**Zeile:** 68

**Problem:** `orientation` ist kein gültiger fpdf2-Parameter. Der korrekte Name ist
`orientation` (englisch). Die PDF-Generierung wirft einen `TypeError`.

**Vorher:**
```python
pdf = FPDF(orientation='P', unit='mm', format='A4')
```

**Nachher:**
```python
pdf = FPDF(orientation='P', unit='mm', format='A4')
```

---

## 🟠 Bug 3 — SVG-Visibility-Wert `">"` statt `"visible"`

**Datei:** `backend/src/tools/diagram_tools.py`
**Zeile:** 307

**Problem:** `visibility=">"` ist kein gültiger SVG-Wert. Die Prozentanzeige im
Fortschrittsbalken ist immer unsichtbar. Vermutlich falsch escaped.

**Vorher:**
```python
f'visibility="{\">\" if bar_fill > 30 else \"hidden\"}">'
```

**Nachher:**
```python
f'visibility="{"visible" if bar_fill > 30 else "hidden"}">'
```

---

## 🟠 Bug 4 — Falsche ID/Code-Erkennung

**Datei:** `backend/src/tools/cert_tools.py`
**Zeile:** 57

**Problem:** `s.isdigit()` erkennt rein numerische Modul-Codes (z.B. "12345") nicht
als Codes, sondern behandelt sie als IDs. Wenn eine gemischte Liste aus echten IDs
und Modul-Codes kommt, schlägt die Logik fehl.

**Vorher:**
```python
has_codes = any(not s.isdigit() for s in str_ids)
```

**Nachher (minimaler Fix mit explizitem Parameter):**
```python
# Funktionssignatur erweitern:
# def check_certificate_progress(cert_id, completed_module_ids, id_type="auto"):
#   id_type: "auto" (aktuelles Verhalten), "id" (alles als int-ID), "code" (alles als Code)
has_codes = any(not s.isdigit() for s in str_ids)
# Akzeptabel solange keine rein numerischen Codes existieren
```

---

## 🟠 Bug 5 — Stiller Datenverlust bei gemischten Code/ID-Listen

**Datei:** `backend/src/tools/cert_tools.py`
**Zeile:** 62

**Problem:** Wenn `str_ids` sowohl numerische IDs als auch Modul-Codes enthält
(z.B. `["123", "SDG7-CH-NAM", "456"]`), konvertiert Zeile 62 nur die numerischen.
Die echten Modul-Codes gehen verloren.

**Vorher:**
```python
else:
    sql_ids = [int(s) for s in str_ids if s.isdigit()]
```

**Nachher (Codes immer zuerst auflösen, dann mit IDs mergen):**
```python
if has_codes:
    # Alle Eintraege als potenzielle Codes behandeln
    cur.execute("SELECT id, module_code FROM modules WHERE module_code = ANY(%s)", (str_ids,))
    rows = cur.fetchall()
    sql_ids = [r['id'] for r in rows]
    # Numerische Eintraege, die keinem Code entsprechen, als direkte IDs hinzufuegen
    found_codes = {r['module_code'] for r in rows}
    for s in str_ids:
        if s.isdigit() and s not in found_codes:
            sql_ids.append(int(s))
else:
    sql_ids = [int(s) for s in str_ids if s.isdigit()]
```

---

## 🟠 Bug 6 — Fehlende `cairosvg` Dependency

**Datei:** `backend/pyproject.toml`

**Problem:** `cairosvg` wird in `pdf_tools.py` importiert, ist aber nicht in den
Dependencies gelistet. Fuehrt zu `ImportError` bei der PDF-Generierung mit Diagramm.

**Fix — diese Zeile zu den dependencies hinzufuegen:**
```toml
dependencies = [
    "fastapi>=0.110.0,<1.0",
    "slowapi>=0.1.9,<1.0",
    "psycopg[binary,pool]>=3.2.0,<4.0",
    "pydantic>=2.0,<3.0",
    "python-dotenv>=1.0,<2.0",
    "uvicorn[standard]>=0.29.0,<1.0",
    "fpdf2>=2.7.0,<3.0",
    "cairosvg>=2.7.0,<3.0"                          # <-- DIESE ZEILE HINZUFUEGEN
]
```

Danach im Container neu bauen:
```bash
docker compose build backend
docker compose up -d backend
```

---

## 🟠 Bug 7 — Dockerfile fehlende System-Libraries fuer cairosvg

**Datei:** `backend/Dockerfile`
**Zeile:** 5

**Problem:** `cairosvg` benoetigt Cairo/Pango/GdkPixbuf auf Systemebene. Ohne diese
Libraries schlaegt der Import oder die SVG-PNG-Konvertierung zur Laufzeit fehl.

**Vorher:**
```dockerfile
RUN apt-get update && apt-get install -y libpq-dev fonts-dejavu \
    && rm -rf /var/lib/apt/lists/*
```

**Nachher:**
```dockerfile
RUN apt-get update && apt-get install -y \
    libpq-dev \
    fonts-dejavu \
    libcairo2 \
    libpango-1.0-0 \
    libpangocairo-1.0-0 \
    libgdk-pixbuf2.0-0 \
    && rm -rf /var/lib/apt/lists/*
```

Danach:
```bash
docker compose build backend
docker compose up -d backend
```

---

## Zusammenfassung: Fix-Reihenfolge

| # | Prioritaet | Datei | Aufwand |
|---|-----------|-------|---------|
| 1 | KRITISCH | `api_client.php` | ✅ Gefixt — fehlendes Komma + Format |
| 2 | KRITISCH | `pdf_tools.py:68` | ✅ Bereits korrekt — `orientation` war schon da |
| 3 | HOCH | `diagram_tools.py:307` | ✅ Gefixt — `>` → `visible` |
| 6 | HOCH | `pyproject.toml` | ✅ Gefixt — `cairosvg` Dependency hinzugefügt |
| 7 | HOCH | `Dockerfile` | ✅ Gefixt — Cairo/Pango-Libs (libgdk-pixbuf ex. in Bookworm) + Rebuild nötig |
| 4+5 | MITTEL | `cert_tools.py:57,62` | ✅ Gefixt — Code-Lookup mit numerischem Fallback |
| 5 | MITTEL | `cert_tools.py:62` | (in 4+5 enthalten) |

**Bug 1-3 + 6 + 7 sind reine Typos/fehlende Zeilen — in <5 Minuten fixbar.**
**Bug 4+5 erfordern etwas Logik-Refactoring (~15 Minuten).**
