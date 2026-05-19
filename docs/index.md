# 📑 KI Modulpfadgenerator Dokumentation

Willkommen in der offiziellen Dokumentation des **KI Modulpfadgenerators** für den SDG Campus! 

Dieses System unterstützt Studierende dabei, maßgeschneiderte, KI-gestützte Modulpfade basierend auf den 17 Sustainable Development Goals (SDGs) der UN zu generieren, passende Kurse zu finden und den Fortschritt bezüglich des SDG-Campus-Zertifikats live zu tracken.

---

## 🚀 Schnellstart

### 🎓 Für Studierende
* 📄 **[Student Guide](./student_guide.md)** – So nutzt du den KI-Studienberater im Moodle-Dashboard, um passende Kurse zu finden und deine Lernziele zu erreichen.

### 🛠️ Für Administratoren & Entwickler
* ⚙️ **[Setup & Installation](./setup.md)** – Schritt-für-Schritt-Anleitung zur lokalen Entwicklung und zum Docker-Deployment (Backend & Frontend).
* 💼 **[Admin Guide](./admin_guide.md)** – Verwaltung des Moodle-Plugins, Wartung der PostgreSQL-Datenbank und Fehlerbehebung.

### 🧠 Technische Dokumentation
* 🏗️ **[Architektur-Übersicht](./architecture.md)** – Detaillierter Einblick in das Zusammenspiel zwischen Moodle, Mistral Large (Tool Calling) und dem FastAPI-Tool-Server.
* 🔌 **[API-Spezifikation](./api.md)** – Dokumentation des zentralen `/execute`-Endpoints und der 9 registrierten Python-Datenbanktools.
* 🧪 **[Tests & CI/CD](../tests/test_connections.py)** – 42 automatisierte Verbindungstests, ausgeführt via GitLab CI Pipeline bei jedem Push.

---

## 📌 Kernfeatures

* 💬 **Echtzeit-Studienberatung:** Ein interaktiver Chatbot, der als digitaler Studienberater agiert und dank strenger System-Prompts ausschließlich auf verifizierten Datenbank-Fakten basiert.
* 🤖 **Mistral Large Tool Calling:** Die KI generiert keine Antworten ausgedacht aus dem Gedächtnis (Halluzination), sondern steuert über standardisierte JSON-Payloads lokale Python-Datenbankfunktionen an.
* ⚡ **Live-Streaming (SSE):** Antworten werden über Server-Sent Events direkt an die Moodle-Benutzeroberfläche gestreamt – inklusive transparenter Status-Updates zu aktuell durchgeführten Datenbank-Checks.
* 🔍 **Trigramm-Fuzzy-Suche:** Dank der PostgreSQL-Erweiterung `pg_trgm` werden Module auch bei Tippfehlern oder unvollständigen Suchbegriffen präzise gefunden.
* 📊 **Zertifikatstracking:** Automatische Berechnung gesammelter und fehlender ECTS-Punkte für das *Zertifikat Nachhaltige Entwicklung*.