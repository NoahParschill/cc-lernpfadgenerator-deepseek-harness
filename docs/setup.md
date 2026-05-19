# Setup- & Installationsanleitung

Folge diesen Schritten, um die gesamte Entwicklungsumgebung des KI Modulpfadgenerators (inklusive Moodle-Instanz, Python-Backend und PostgreSQL-Datenbank) via Docker Compose zu starten.

---

## 📦 Voraussetzungen

Stelle sicher, dass folgende Software auf deinem System installiert ist:
* Docker (Version 20.10+)
* Docker Compose (Version 2.0+)
* Ein gültiger **Mistral-API-Key** (als Umgebungsvariable `MISTRAL_API_KEY` zu setzen).

---

## 🛠 Schritt-für-Schritt-Installation

### 1. Repository klonen und Struktur prüfen
Stelle sicher, dass deine Ordnerstruktur der folgenden entspricht:
```text
.
├── backend
│   ├── Dockerfile
│   ├── pyproject.toml
│   └── src (server.py, db_manager.py, tools/...)
├── database
│   └── init (01_create_schema.sql bis 06_insert_certificate_modules.sql)
├── frontend
│   └── moodle_plugin (local/ai_system/...)
├── docker-compose.yml
└── Dockerfile (Moodle)
2. API-Key konfigurierenSetze die Umgebungsvariable MISTRAL_API_KEY oder erstelle eine .env-Datei mit MISTRAL_API_KEY=dein-schluessel. Der Wert wird vom Moodle-Container via docker-compose geladen.  3. Container bauen und startenFühre im Hauptverzeichnis (in dem sich die docker-compose.yml befindet) folgenden Befehl aus:Bashdocker-compose up --build -d
Hinweis: Das Moodle-Dockerfile basiert auf php:8.1-apache , installiert alle notwendigen Erweiterungen (gd, intl, mysqli, soap, zip) , lädt Moodle 4.03 herunter und setzt die Apache-Rechte automatisch.  4. Automatische Datenbank-InitialisierungBeim ersten Start des Containers sdg_database werden alle SQL-Skripte aus ./database/init in alphabetischer Reihenfolge ausgeführt:01_create_schema.sql (Tabellenstrukturen & GIN-Trigramm-Indizes)02_insert_sdg.sql (Die 17 SDGs)03_insert_modules.sql (37 reale SDG Campus Module)04_insert_details.sql (Abstracts, Learnings & Kompetenzen)05_insert_certificates.sql (Zertifikatsdefinition)06_insert_certificate_modules.sql (n:m-Zuordnung der 37 Module)🌐 Erreichbarkeit der DiensteNachdem alle Container gestartet sind, sind folgende Endpoints verfügbar:Moodle Frontend: http://localhost:8080Plugin-Pfad im Container: /var/www/html/local/ai_systemFastAPI Tool-Server: http://localhost:5000Interner Service-Name im Docker-Netzwerk: backend (wichtig für den Aufruf aus PHP)PostgreSQL-Datenbank: localhost:5432DB-Name: sdg_campus | User: sdg_user | Passwort: sdg_password🧪 Systemtest durchführenUm zu prüfen, ob das Python-Backend fehlerfrei läuft und die Verbindung zur PostgreSQL-Datenbank steht, kannst du den Endpoint via curl testen:Bashcurl -X POST http://localhost:5000/execute \
     -H "Content-Type: application/json" \
     -d '{"function": "search_modules", "arguments": {"query": "Wasserstoff"}}'
Erwartete Antwort (Auszug):JSON{
  "status": "success",
  "data": [
    {
      "id": 1,
      "module_code": "SDG7-CH-NAM",
      "module_name": "Namibia and Germany: The Case of Green Hydrogen...",
      "origin_university": "Universität Stuttgart",
      "ects_credits": 3.0
    }
  ]
}