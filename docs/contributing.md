# Contribution Guidelines (Entwickler-Richtlinien)

Vielen Dank, dass du an der Weiterentwicklung des **KI Modulpfadgenerators** für den SDG Campus mitwirkst! Um eine hohe Codequalität und Wartbarkeit zu garantieren, halten wir uns strikt an folgende Standards.

---

## 🛠 Code- und Designstandards

### 1. Python (Backend)
* **PEP 8 Konformität:** Der gesamte Python-Code in `./backend/src` muss den offiziellen PEP 8 Guidelines entsprechen.
* **Typisierung:** Nutze konsequent Pydantic-Modelle für API-Payloads und deklariere alle Funktionsargumente mit statischen Typen (z. B. `module_id: int`).
* **Pool-Management:** Schließe niemals Verbindungen manuell. Nutze ausschließlich die in `db_manager.py` definierten Kontextmanager `with get_db_cursor() as cur:`, da diese die Verbindungen sicher in den `ConnectionPool` zurückführen.

### 2. PHP & Moodle (Frontend)
* **Moodle-Konformität:** Alle PHP-Klassen müssen den Moodle-Sicherheitsstandards entsprechen (z. B. Prüfung auf `defined('MOODLE_INTERNAL') || die();`).
* **Session-Handhabung:** Der Chatverlauf wird in `sdg_chat_history` innerhalb der PHP-Session verwaltet. Der Verlauf wird über die Methode `trim_history()` automatisch auf maximal 10 Nachrichten begrenzt.
* **Secrets:** API-Keys und Passwörter niemals im Code ablegen. Ausschließlich über Umgebungsvariablen beziehen (`getenv()`).

### 3. JavaScript & UI
* **Asynchrones AMD-Modul:** Das Frontend-Skript `chatbot.js` ist als Moodle-AMD-Modul gekapselt. Nutze kein pures, globales JavaScript.
* **Sicherheit:** Alle über Server-Sent Events (`EventSource`) empfangenen Textdaten des Typs `data.content` müssen vor dem Einfügen in das DOM zwingend mittels `DOMPurify.sanitize(marked.parse(text))` bereinigt werden, um Cross-Site-Scripting (XSS) effektiv zu verhindern.

---

## 🔄 Git Workflow & Merge Requests

1.  **Branch erstellen:** Erstelle für jedes Feature oder Bugfix einen eigenen Branch basierend auf dem aktuellen `main`-Branch:
    ```bash
    git checkout -b feature/neues-datenbank-tool
    ```
2.  **Verantwortungsvoll Committen:** Schreibe aussagekräftige, deutsche Commit-Nachrichten.
3.  **Merge Request (MR):** Reiche einen MR im GitLab-Repository ein. Beschreibe exakt, was geändert wurde und teste das Zusammenspiel mit Docker Compose lokal vor der Abgabe.