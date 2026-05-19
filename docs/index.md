# 📑 KI Modulpfadgenerator Dokumentation

Willkommen in der offiziellen Dokumentation des **KI Modulpfadgenerators** für den SDG Campus!

Dieses System unterstützt Studierende dabei, maßgeschneiderte, KI-gestützte Modulpfade basierend auf den 17 Sustainable Development Goals (SDGs) der UN zu generieren, passende Kurse zu finden und den Fortschritt bezüglich des SDG-Campus-Zertifikats live zu tracken.

---

## 🚀 Schnellstart

### 🎓 Für Studierende
- 📄 **[Student Guide](./student_guide.md)** – So nutzt du den KI-Studienberater im Moodle-Dashboard.

### 🛠️ Für Administratoren & Entwickler
- ⚙️ **[Setup & Installation](./setup.md)** – Schritt-für-Schritt-Anleitung zur lokalen Entwicklung und zum Docker-Deployment.
- 💼 **[Admin Guide](./admin_guide.md)** – Verwaltung des Moodle-Plugins, Datenbank-Wartung, Troubleshooting.
- 🏗️ **[Architektur-Übersicht](./architecture.md)** – Komponenten, Datenfluss und Tool-Server.
- 🔌 **[API-Spezifikation](./api.md)** – Die 9 registrierten Python-Datenbanktools.
- 📖 **[Usage Guide](./usage.md)** – Workflows für Studierende und Administratoren.
- 🤝 **[Contributing](./contributing.md)** – Entwickler-Richtlinien.
- 🧪 **[Tests & CI/CD](./testing.md)** – 42 automatisierte Verbindungstests, GitLab CI Pipeline.

---

## 📌 Kernfeatures

- 💬 **Echtzeit-Studienberatung:** Interaktiver Chatbot als digitaler Studienberater, basierend auf ECHTEN Datenbank-Fakten.
- 🤖 **Mistral Large Tool Calling:** KI steuert über JSON-Payloads lokale Python-Datenbankfunktionen an – keine Halluzination.
- ⚡ **Live-Streaming (SSE):** Antworten werden via Server-Sent Events in Echtzeit gestreamt (marked.js + DOMPurify).
- 🔍 **Trigramm-Fuzzy-Suche:** PostgreSQL `pg_trgm` findet Module auch bei Tippfehlern.
- 📊 **Zertifikatstracking:** Automatische Berechnung gesammelter/fehlender ECTS.
- 🎨 **SDG-Campus Landingpage:** Vollständige Startseite mit Hero, Kurskarten, Partner-Unis, Challenges.
- 🤖 **Floating AI Button:** Schwebender Button rechts unten öffnet Chat-Overlay.
- 📋 **Chat-Verlauf (Sidebar):** Alle Chats in localStorage, wechseln/löschen/neu via Sidebar.
- 🔄 **Per-Chat-Kontext:** Bot kennt die letzten 10 Nachrichten für Folgefragen.
- 🧹 **Weißes Theme:** Sauberes, helles Design mit schwarzen Akzenten.
- 🎯 **Animated Pointer:** Wackelnder Pfeil "Hey! Klick mich!" auf dem FAB.
- 📱 **Responsive:** Passt sich an alle Bildschirmgrößen an (60vw, max 900px, min 380px).
- 🔐 **API-Key-Sicherheit:** Key via `.env` + `getenv()`, nie hardcoded.
