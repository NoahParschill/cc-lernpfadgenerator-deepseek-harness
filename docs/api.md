# Backend API — Tool-Referenz

Das Python-Backend ist ein **Tool-Server** mit 21 registrierten Datenbankfunktionen. Alle werden über einen zentralen Endpoint aufgerufen.

---

## Endpoint: `POST /execute`

| Attribut | Wert |
|-----------|-------|
| **URL** | `http://backend:5000/execute` |
| **Methode** | `POST` |
| **Content-Type** | `application/json` |
| **Rate Limit** | 30/Minute |
| **CORS** | `sdg-campus.de`, `localhost:8080` |

### Request-Format

```json
{
  "function": "tool_name",
  "arguments": { "param": "value" }
}
```

### Security-Header

`X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `HSTS`, `Cache-Control: no-store`

---

## Tools (21)

### Modulsuche

| # | Tool | Parameter | Beschreibung |
|---|------|-----------|-------------|
| 1 | `search_modules` | `query: string` | ILIKE-Suche nach Modulname/Code |
| 2 | `search_modules_fuzzy` | `query: string` | pg_trgm-Fuzzy-Suche (tolerant gegen Tippfehler) |
| 3 | `get_recommendations_by_keywords` | `keywords: string` | Volltext-Suche über Beschreibung + SDG |
| 4 | `get_module_full_details` | `module_id: int` | Alle Details inkl. Lernziele, Literatur, Prüfung |
| 5 | `compare_modules` | `module_ids: [int]` | Side-by-Side-Vergleich mehrerer Module |
| 6 | `get_modules_by_semester` | `semester: string` | Module nach Semester filtern |
| 7 | `calculate_workload` | `module_codes: [string]` | Workload-Berechnung (Stunden + ECTS) |
| 8 | `resolve_module_identifiers` | `names: [string]` | Modulnamen → Codes auflösen |

### SDGs

| # | Tool | Parameter | Beschreibung |
|---|------|-----------|-------------|
| 9 | `list_all_sdgs` | — | Alle 17 SDGs mit Titeln und Beschreibungen |
| 10 | `get_modules_by_sdg` | `sdg_id: int` | Alle Module zu einem SDG |

### Zertifikate

| # | Tool | Parameter | Beschreibung |
|---|------|-----------|-------------|
| 11 | `list_certificates` | — | Alle verfügbaren Zertifikate |
| 12 | `get_certificate_structure` | `cert_id: int` | Modul-Struktur eines Zertifikats |
| 13 | `search_certificates` | `query: string` | Zertifikate durchsuchen |
| 14 | `get_certificates_by_module` | `module_id: int` | Welche Zertifikate akzeptieren dieses Modul? |
| 15 | `check_certificate_progress` | `cert_id, completed_module_ids` | ECTS-Fortschritt berechnen |
| 16 | `certificate_dashboard` | — | Übersicht aller Zertifikate + Fortschritt |

### Lernpfad & PDF

| # | Tool | Parameter | Beschreibung |
|---|------|-----------|-------------|
| 17 | `generate_plan_pdf` | `cert_id, plan_module_ids, completed_module_ids` | PDF-Lernplan (Base64) |
| 18 | `generate_learning_path_diagram` | `cert_id, plan_module_ids, completed_module_ids` | Metro-Map-SVG-Diagramm |
| 19 | `save_learning_path` | `name, module_ids` | Lernpfad speichern |
| 20 | `get_saved_learning_paths` | — | Gespeicherte Lernpfade abrufen |
| 21 | `delete_learning_path` | `path_id: int` | Lernpfad löschen |

---

## Beispiel: `check_certificate_progress`

**Request:**
```json
{
  "function": "check_certificate_progress",
  "arguments": {
    "cert_id": 1,
    "completed_module_ids": ["Solarkraftwerke", "Windkraftwerke"]
  }
}
```

**Response:**
```json
{
  "status": "success",
  "data": {
    "total_ects": 4.0,
    "missing_ects": 6.0,
    "required_ects": 10.0
  }
}
```
