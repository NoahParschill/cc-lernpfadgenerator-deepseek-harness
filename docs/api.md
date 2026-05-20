# :material-api: Backend API Specification

The Python backend acts as a **Tool Server** in the MCP (Model Context Protocol) style. It exposes a single universal REST endpoint consumed by the Moodle plugin via POST requests.

---

## :material-call-received: Central Endpoint: `POST /execute`

Accepts a registered Python function name with its arguments as JSON, executes the corresponding database query, and returns the result.

| Attribute | Value |
|-----------|-------|
| **URL** | `http://backend:5000/execute` |
| **Method** | `POST` |
| **Content-Type** | `application/json` |
| **Timeout** | 15 seconds |

### Request Format

```json
{
  "function": "name_of_registered_function",
  "arguments": {
    "parameter_name": "value"
  }
}
```

### Response Format

=== "Success"

    ```json
    {
      "status": "success",
      "data": { ... }
    }
    ```

=== "Error"

    ```json
    {
      "status": "error",
      "message": "Tool search_modules nicht gefunden"
    }
    ```

---

## :material-wrench: Registered Tools (9)

All functions are registered in `server.py` under the `TOOLS` dictionary and callable by the Mistral AI.

### 1. `search_modules`

Search for modules by name or code using ILIKE fuzzy search.

| Parameter | Type | Description |
|-----------|------|-------------|
| `query` | `string` | Search term |

**Returns:** Array of module objects

```json
[
  {
    "id": 1,
    "module_code": "SDG7-V1",
    "module_name": "Water and Climate Change",
    "origin_university": "TU Hamburg",
    "ects_credits": 2.0
  }
]
```

---

### 2. `get_module_full_details`

Retrieve full pedagogical content and metadata for a specific module.

| Parameter | Type | Description |
|-----------|------|-------------|
| `module_id` | `integer` | Module ID |

**Returns:** Full module object with `abstract`, `learning_outcomes`, `competencies` (array), `content_structure`, `exam_type`, `literature`

---

### 3. `list_all_sdgs`

Return a sorted list of all 17 Sustainable Development Goals.

| Parameter | Type | Description |
|-----------|------|-------------|
| *(none)* | — | — |

**Returns:** Array of SDG objects

```json
[
  {
    "id": 1,
    "title": "No Poverty",
    "description": "End poverty in all its forms everywhere"
  }
]
```

---

### 4. `get_modules_by_sdg`

Find all courses assigned to a specific SDG.

| Parameter | Type | Description |
|-----------|------|-------------|
| `sdg_id` | `integer` | SDG ID (1–17) |

**Returns:** Array of course objects

```json
[
  {
    "module_code": "SDG7-V1",
    "module_name": "Water and Climate Change",
    "course_type": "Vertiefung",
    "origin_university": "TU Hamburg"
  }
]
```

---

### 5. `list_certificates`

List all available certificates on SDG Campus.

| Parameter | Type | Description |
|-----------|------|-------------|
| *(none)* | — | — |

**Returns:** Array of certificate objects

```json
[
  {
    "id": 1,
    "name": "Certificate of Basic Studies",
    "required_ects": 10,
    "description": "Hochschulzertifikat, DQR-Stufe 6"
  }
]
```

---

### 6. `get_certificate_structure`

Show which modules count toward a specific certificate.

| Parameter | Type | Description |
|-----------|------|-------------|
| `cert_id` | `integer` | Certificate ID |

**Returns:** List of linked modules

```json
[
  {
    "cert_name": "Certificate of Basic Studies",
    "module_code": "SDG7-V1",
    "module_name": "Water and Climate Change",
    "ects_credits": 2.0
  }
]
```

---

### 7. `search_certificates`

Search certificates by name or description text.

| Parameter | Type | Description |
|-----------|------|-------------|
| `query` | `string` | Search term |

**Returns:** Matching certificate objects

---

### 8. `get_certificates_by_module`

Inverse lookup: find which certificates accept a specific module.

| Parameter | Type | Description |
|-----------|------|-------------|
| `module_id` | `integer` | Module ID |

**Returns:** Array of certificate objects

---

### 9. `check_certificate_progress`

Calculate accumulated ECTS for a certificate based on completed module IDs.

| Parameter | Type | Description |
|-----------|------|-------------|
| `cert_id` | `integer` | Certificate ID |
| `completed_module_ids` | `array` of `integer` | Completed module IDs |

**Example Request:**

```json
{
  "function": "check_certificate_progress",
  "arguments": {
    "cert_id": 1,
    "completed_module_ids": [1, 2, 4]
  }
}
```

**Example Response:**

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

!!! tip "The `required_ects` is always fetched from the database"

    The tool does **not** hardcode the required ECTS — it queries the `certificates` table, so the value stays correct even if certificate requirements change.
