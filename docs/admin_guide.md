# 📘 Admin Guide
Moodle-Plugin & DB-Verwaltung

Als Administrator verwaltest du das Zusammenspiel des KI-Plugins im Moodle-Ökosystem und überwachst die Integrität der Moduldatenbank.

---

## 🔌 Moodle-Plugin Administration

### 🚀 Erste Installation & Aktivierung
Da der Pfad `./frontend/moodle_plugin/local/ai_system` via `docker-compose.yml` direkt in das Moodle-Verzeichnis gemountet wird, erkennt Moodle das Plugin beim ersten Aufruf automatisch.

1. Melde dich in Moodle als **Administrator** an (`http://localhost:8080`).
2. Moodle meldet direkt: *"Neue Plugins erfordern Ihre Aufmerksamkeit"*.
3. Führe das **Datenbank-Upgrade** von Moodle durch. Dadurch wird die Tabelle `local_ai_mcp_messages` in der MariaDB angelegt.
4. Nach erfolgreicher Installation ist der Menüpunkt **"KI Modulpfadgenerator"** dank `lib.php` sofort in der globalen Navigation (Boost Sidebar) für alle Nutzer sichtbar.

### 🧹 Caches leeren (Bei UI- oder Template-Änderungen)
Wenn du Anpassungen an den Mustache-Templates (`chat_message.mustache`, `chatbot_widget.mustache`) oder an der `style.css` vornimmst, musst du den Moodle-Cache purgen:

* 📂 **Navigiere zu:** `Website-Administration` > `Entwicklung` > `Caches löschen`

---

## 🗃 Datenbank-Wartung (PostgreSQL)

Da die PostgreSQL-Datenbank in einem separaten Container läuft, kannst du administrative SQL-Befehle direkt über Docker ausführen.

### 1. Live-Backup der SDG-Campus-Datenbank erstellen
```bash
docker exec -t sdg_database pg_dump -U sdg_user -d sdg_campus > backup_sdg_campus.sql
```

### 2. Backup wieder einspielen
```bash
docker exec -i sdg_database psql -U sdg_user -d sdg_campus < backup_sdg_campus.sql
```

### 3. Neue Module manuell hinzufügen
Falls ein neues Modul auf dem SDG Campus veröffentlicht wird, muss es zwingend in `modules` und `module_details` eingetragen werden, damit die KI es finden kann:

```sql
INSERT INTO modules (module_code, module_name, sdg_id, course_type, delivery_format, ects_credits, origin_university) 
VALUES ('SDG13-V-NEU', 'Klimawandel Vertiefung', 13, 'Vertiefung', 'Online', 2.0, 'TH Köln');
```

---

## 🐛 Troubleshooting & Log-Analyse

> ❌ **Problem:** KI antwortet, lädt aber keine Kursdaten
>
> * **Ursache:** Das FastAPI-Backend ist nicht erreichbar oder die Funktionsnamen in PHP und Python sind asynchron.
> * **Prüfung:** Kontrolliere die Docker-Logs des Backends:
>   ```bash
>   docker logs mcp_backend
>   ```
> * **Aktion:** Überprüfe in `server.py`, ob das Tool im `TOOLS`-Dictionary registriert ist.

---

> ❌ **Problem:** Fehlermeldung bezüglich "max_input_vars" in Moodle
>
> * **Lösung:** Das Dockerfile erhöht diesen Wert bereits automatisch via `moodle.ini` auf 5000, um komplexe Einstellungsseiten zu unterstützen. Überprüfe bei manuellen Installationen die `php.ini`.

> ❌ **Problem:** KI antwortet mit "Service tier capacity exceeded" (HTTP 429)
>
> * **Ursache:** Der Mistral-API-Key hat sein Free-Tier-Kontingent für `mistral-small-latest` aufgebraucht.
> * **Prüfung:** `docker logs moodle_app 2>&1 | grep "429"`
> * **Lösung:** In `api_client.php` auf `mistral-large-latest` umstellen oder in der `.env`-Datei einen neuen API-Key hinterlegen und Container neustarten.

## 🧪 Automatisierte Tests & CI/CD

Das Projekt enthält eine Test-Suite (`tests/`) mit 42 automatisierten Verbindungstests. Ausführung lokal:

```bash
# Dateisystem-Tests (kein Docker nötig)
python -m pytest tests/ -k TestFileSystem -v

# Alle Tests (benötigt laufende Umgebung)
$env:BACKEND_URL="http://localhost:5000"
$env:MISTRAL_API_KEY="dein-key"
python -m pytest tests/ -v
```

In GitLab wird bei jedem Push automatisch die Pipeline ausgeführt.

> ❌ **Problem:** GitLab CI schlägt mit "MISTRAL_API_KEY ist nicht gesetzt" fehl
>
> * **Lösung:** In GitLab unter Settings → CI/CD → Variables den Key `MISTRAL_API_KEY` als Masked Variable anlegen.