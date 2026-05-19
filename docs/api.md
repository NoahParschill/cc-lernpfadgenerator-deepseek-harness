# 🖥️ Backend API-Spezifikation 
(Tool-Server)

Das Python-Backend agiert als MCP-ähnlicher Tool-Server. Es verfügt über einen einzigen, universellen REST-Endpoint, der vom Moodle-Plugin via POST-Request angesteuert wird.

---

## 🔌 Zentraler Endpoint: `POST /execute`

Nimmt den Namen einer registrierten Python-Funktion sowie deren Argumente als JSON entgegen, führt diese auf der PostgreSQL-Datenbank aus und liefert das Ergebnis zurück.

* **URL:** `http://backend:5000/execute`
* **Headers:** `Content-Type: application/json`

### Allgemeines Request-Format
```json
{
  "function": "Name_der_registrierten_Funktion",
  "arguments": {
    "parameter_name": "wert"
  }
}
```

---

## 🛠️ Liste der 9 registrierten Tools

Die folgenden Funktionen sind in `server.py` im `TOOLS`-Dictionary hinterlegt und für die Mistral-KI aufrufbar:

### 1. `search_modules`
Sucht Module anhand des Namens oder des Modul-Codes mittels ILIKE-Fuzzy-Suche.
* **Argumente:** `query` (string)
* **Rückgabe:** Array aus Modul-Objekten (`id`, `module_code`, `module_name`, `origin_university`, `ects_credits`).

### 2. `get_module_full_details`
Liefert alle tiefen pädagogischen Inhalte und Zusatzinfos zu einer konkreten Modul-ID (mittels `LEFT JOIN` über `module_details`).
* **Argumente:** `module_id` (integer)
* **Rückgabe:** Vollständiges Zeilen-Objekt inklusive `abstract`, `learning_outcomes`, `competencies` (Array), `content_structure`, `exam_type` und `literature`.

### 3. `list_all_sdgs`
Gibt eine sortierte Liste aller 17 Sustainable Development Goals zurück.
* **Argumente:** Keine (`{}`)
* **Rückgabe:** Array aus SDGs (`id`, `title`, `description`).

### 4. `get_modules_by_sdg`
Findet alle Kurse, die primär einem spezifischen SDG zugeordnet sind.
* **Argumente:** `sdg_id` (integer, Bereich 1-17)
* **Rückgabe:** Array aus Kursen (`module_code`, `module_name`, `course_type`, `origin_university`).

### 5. `list_certificates`
Listet alle auf dem SDG Campus erwerbbaren Zertifikate auf.
* **Argumente:** Keine (`{}`)
* **Rückgabe:** Array aus Zertifikaten (`id`, `name`, `required_ects`, `description`).

### 6. `get_certificate_structure`
Zeigt an, welche Module fest für ein bestimmtes Zertifikat angerechnet werden können.
* **Argumente:** `cert_id` (integer)
* **Rückgabe:** Liste verknüpfter Module (`cert_name`, `module_code`, `module_name`, `ects_credits`).

### 7. `search_certificates`
Sucht nach Zertifikaten basierend auf einem Freitext-Suchbegriff in Name oder Beschreibung.
* **Argumente:** `query` (string)
* **Rückgabe:** Passende Zertifikats-Objekte (`id`, `name`, `required_ects`, `description`).

### 8. `get_certificates_by_module`
Inverses Tool: Findet heraus, für welche Zertifikate ein ganz bestimmtes Modul zählt.
* **Argumente:** `module_id` (integer)
* **Rückgabe:** Array aus Zertifikaten (`id`, `name`, `required_ects`).

### 9. `check_certificate_progress`
Berechnet die Summe der bereits gesammelten ECTS-Credits für ein Zertifikat anhand einer Liste erfolgreich abgeschlossener Modul-IDs.
* **Argumente:** `cert_id` (integer), `completed_module_ids` (array of integers)

#### Beispiel-Request:
```json
{
  "function": "check_certificate_progress",
  "arguments": {
    "cert_id": 1,
    "completed_module_ids": [1, 2, 4]
  }
}
```

#### Rückgabe-Struktur:
```json
{
  "status": "success",
  "data": {
    "total_ects": 8.0,
    "missing_ects": 2.0,
    "required_ects": 10.0
  }
}
```