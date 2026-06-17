---
hide:
  - toc
---

# KI Studienberater — SDG Campus

Dokumentation des **KI-gestützten Lernpfadgenerators** für den [SDG Campus](https://sdg-campus.de) — eine Moodle-basierte Lernplattform zu den 17 UN-Nachhaltigkeitszielen.

<div class="grid cards" markdown>

-   **Für Studierende**

    ---

    Chat nutzen, Module finden, Zertifikate planen, ECTS tracken.

    [:octicons-arrow-right-24: Student Guide](student_guide.md)

-   **Für Administratoren**

    ---

    Installation, Konfiguration, Docker-Deployment, Wartung.

    [:octicons-arrow-right-24: Admin Guide](admin_guide.md)

-   **Architektur**

    ---

    Systemkomponenten, Datenfluss, AI-Agent-Tool-Server-Prinzip.

    [:octicons-arrow-right-24: Architektur](architecture.md)

-   **API-Referenz**

    ---

    Spezifikation aller 21 registrierten Backend-Tools.

    [:octicons-arrow-right-24: API Docs](api.md)

-   **Setup & Deployment**

    ---

    Schritt-für-Schritt: Docker, Umgebungsvariablen, Verifikation.

    [:octicons-arrow-right-24: Setup Guide](setup.md)

-   **Test Suite & CI/CD**

    ---

    Automatisierte Tests und GitLab CI Pipeline.

    [:octicons-arrow-right-24: Test Suite](testing.md)

</div>

---

## Kernfunktionen

<div class="grid cards" markdown>

-   **Echtzeit-KI-Beratung**

    Interaktiver Chatbot via **KI:connect.nrw** (RWTH Aachen). Antworten basieren auf echten Datenbank-Fakten — keine Halluzinationen.

-   **21 Backend-Tools**

    Die KI steuert 21 registrierte Python-Datenbankfunktionen via strukturierte Tool-Calls. Modulsuche, Zertifikats-Tracking, PDF-Generierung, Workload-Rechner, Lernpfad-Diagramme.

-   **Live SSE-Streaming**

    Token-für-Token-Streaming via Server-Sent Events. Gerendert mit `marked.js`, gesichert mit `DOMPurify`.

-   **Persistenter Chat**

    Chat-Verlauf, Option-Buttons und Starter-Chips überleben Seiten-Reload via localStorage. Der zuletzt aktive Chat wird automatisch wiederhergestellt.

-   **Dark Mode**

    Automatische System-Erkennung + manueller Toggle. Schwarz/Weiß/Grün-Design — akademisch, clean, barrierefrei.

-   **Zertifikats-Tracking**

    Automatische ECTS-Fortschrittsberechnung für das Certificate of Basic Studies (10 ECTS). Inkl. Metro-Map-Diagramm als Lernpfad-Visualisierung.

-   **Sicherheit**

    CORS, Rate-Limiting, Security-Header, CSRF-Schutz, `.htaccess`-Zugriffskontrolle, keine Secrets im Code.

-   **Responsive**

    Desktop: Slide-in von rechts. Mobile: Slide-up von unten. Adaptiert an alle Bildschirmgrößen.

</div>

---

## Quick Start

```bash
git clone https://git.rwth-aachen.de/annaginter/cc-lernpfadgenerator.git
cd cc-lernpfadgenerator
cp .env.example .env
# .env editieren → MISTRAL_API_KEY setzen
docker compose -p cc-lernpfadgenerator-e2e up -d --build
curl http://localhost:5000/health
# => {"status":"healthy","database":"connected"}
```

[:octicons-arrow-right-24: Vollständige Setup-Anleitung](setup.md){ .md-button .md-button--primary }

---

## Architektur (Überblick)

```mermaid
flowchart LR
    A["Moodle UI"] -->|SSE| B["PHP Frontend"]
    B -->|Prompt + Tools| C["KIconnect API"]
    C -->|Tool Call| B
    B -->|POST /execute| D["FastAPI Backend"]
    D -->|SQL| E[("PostgreSQL")]
    E -->|Data| D
    D -->|JSON| B
    B -->|Stream| A
```

!!! info "Projekt-Kontext"

    - **Tech Stack:** PHP 8.1, Python 3.11, FastAPI, PostgreSQL 15, KIconnect
    - **Deployment:** Docker Compose, GitLab CI/CD, GitLab Pages
    - **Finanzierung:** Stiftung Innovation in der Hochschullehre
