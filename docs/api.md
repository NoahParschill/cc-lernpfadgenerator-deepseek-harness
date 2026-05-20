# :material-api: Backend API Specification

The Python backend acts as a **Tool Server** — exposing 9 registered database functions consumed by the Moodle plugin.

---

## :material-call-received: Central Endpoint: `POST /execute`

| Attribute | Value |
|-----------|-------|
| **URL** | `http://backend:5000/execute` |
| **Method** | `POST` |
| **Content-Type** | `application/json` |
| **Rate Limit** | 30 requests/minute |
| **CORS** | `sdg-campus.de`, `localhost:8080` |

### Security Headers

All responses include:
- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: DENY`
- `X-XSS-Protection: 1; mode=block`
- `Strict-Transport-Security: max-age=31536000`
- `Cache-Control: no-store`

### Request Format

```json
{
  "function": "name_of_registered_function",
  "arguments": {
    "parameter_name": "value"
  }
}
```

---

## :material-wrench: Registered Tools (9)

### 1. `search_modules`

Search for modules by name or code using ILIKE fuzzy search.

| Parameter | Type | Description |
|-----------|------|-------------|
| `query` | `string` | Search term |

**Returns:** Array of module objects

### 2. `get_module_full_details`

Retrieve full pedagogical content for a specific module.

| Parameter | Type | Description |
|-----------|------|-------------|
| `module_id` | `integer` | Module ID |

**Returns:** Full module with abstract, outcomes, competencies, content, exam, literature

### 3. `list_all_sdgs`

Return a sorted list of all 17 Sustainable Development Goals.

| Parameter | Type | Description |
|-----------|------|-------------|
| *(none)* | — | — |

### 4. `get_modules_by_sdg`

Find all courses assigned to a specific SDG.

| Parameter | Type | Description |
|-----------|------|-------------|
| `sdg_id` | `integer` | SDG ID (1–17) |

### 5. `list_certificates`

List all available certificates on SDG Campus.

| Parameter | Type | Description |
|-----------|------|-------------|
| *(none)* | — | — |

### 6. `get_certificate_structure`

Show which modules count toward a specific certificate.

| Parameter | Type | Description |
|-----------|------|-------------|
| `cert_id` | `integer` | Certificate ID |

### 7. `search_certificates`

Search certificates by name or description.

| Parameter | Type | Description |
|-----------|------|-------------|
| `query` | `string` | Search term |

### 8. `get_certificates_by_module`

Inverse lookup: find which certificates accept a specific module.

| Parameter | Type | Description |
|-----------|------|-------------|
| `module_id` | `integer` | Module ID |

### 9. `check_certificate_progress`

Calculate accumulated ECTS for a certificate.

| Parameter | Type | Description |
|-----------|------|-------------|
| `cert_id` | `integer` | Certificate ID |
| `completed_module_ids` | `array` of `integer` | Completed module IDs |

**Example Response:**

```json
{
  "data": {
    "total_ects": 8.0,
    "missing_ects": 2.0,
    "required_ects": 10.0
  }
}
```
