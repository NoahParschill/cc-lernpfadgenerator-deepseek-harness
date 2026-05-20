---
hide:
  - toc
---

# KI Modulpfadgenerator

Welcome to the official documentation of the **AI-powered Learning Path Generator** for the [SDG Campus](https://sdg-campus.de) — a Moodle-based learning platform for the 17 UN Sustainable Development Goals.

<div class="grid cards" markdown>

-   :student:{ .lg .middle } __For Students__

    ---

    Learn how to use the AI study counselor to find courses, track ECTS, and plan your certificate path.

    [:octicons-arrow-right-24: Student Guide](student_guide.md)

-   :tools:{ .lg .middle } __For Administrators__

    ---

    Install, configure, and maintain the Moodle plugin, database, and Docker environment.

    [:octicons-arrow-right-24: Admin Guide](admin_guide.md)

-   :material-sitemap:{ .lg .middle } __Architecture__

    ---

    Understand the system components, data flow, and the AI Agent / Tool-Server approach.

    [:octicons-arrow-right-24: Architecture Overview](architecture.md)

-   :material-api:{ .lg .middle } __API Reference__

    ---

    Full specification of the 9 registered Python database tools powering the AI.

    [:octicons-arrow-right-24: API Docs](api.md)

-   :fontawesome-solid-rocket:{ .lg .middle } __Setup & Deployment__

    ---

    Step-by-step guide to run the project locally with Docker.

    [:octicons-arrow-right-24: Setup Guide](setup.md)

-   :material-flask:{ .lg .middle } __Testing & CI/CD__

    ---

    42 automated connection tests and GitLab CI pipeline configuration.

    [:octicons-arrow-right-24: Test Suite](testing.md)

</div>

---

## :material-star: Key Features

<div class="grid cards" markdown>

-   :material-chat-processing: **Real-Time AI Counseling**

    Interactive chatbot powered by **Mistral Small 4 (119B)** via **KI:connect.nrw** (RWTH Aachen). Answers based on real database facts.

-   :material-brain: **Tool Calling**

    The AI controls 9 local Python database functions via structured JSON tool calls. Every answer is grounded in actual data.

-   :material-lightning-bolt: **Live SSE Streaming**

    Responses stream via Server-Sent Events — rendered with `marked.js` and sanitized with `DOMPurify`.

-   :material-magnify: **Trigram Fuzzy Search**

    PostgreSQL `pg_trgm` GIN index finds modules even with typos.

-   :material-certificate: **Certificate Tracking**

    Automatic ECTS progress calculation toward the Certificate of Basic Studies.

-   :robot: **Animated Bender-Style FAB**

    SVG robot face with wobbling antenna, blinking LED eyes, talking mouth animation. Orange "Hey, klick mich!" pointer on first visit.

-   :material-responsive: **Fully Responsive**

    Desktop: slide-in from right. Mobile portrait: slide-up from bottom. Adapts to all screen sizes.

-   :material-security: **Security Hardened**

    CORS, rate-limiting, security headers, CSRF protection, `.htaccess` access control, credential isolation.

</div>

---

## :material-docker: Quick Start

```bash
git clone https://git.rwth-aachen.de/annaginter/cc-lernpfadgenerator.git
cd cc-lernpfadgenerator
cp .env.example .env
# Edit .env → set MISTRAL_API_KEY (KIconnect format: username:password)
docker compose up -d --build
curl http://localhost:5000/health
# => {"status":"healthy","database":"connected"}
```

[:octicons-arrow-right-24: Full setup instructions](setup.md){ .md-button .md-button--primary }

---

## :material-sitemap: Architecture at a Glance

```mermaid
flowchart LR
    A["🧑‍🎓 Moodle UI"] -->|SSE| B["🐘 PHP Frontend"]
    B -->|Prompt + Tools| C["🤖 KIconnect API"]
    C -->|Tool Call| B
    B -->|POST /execute| D["🐍 FastAPI Backend"]
    D -->|SQL| E[("🗄️ PostgreSQL")]
    E -->|Data| D
    D -->|JSON| B
    B -->|Stream| A
```

!!! info "Project Context"

    - **Developer:** Anna Ginter
    - **Funding:** Stiftung Innovation in der Hochschullehre
    - **Tech Stack:** PHP 8.1, Python 3.11, FastAPI, PostgreSQL 15, KIconnect / Mistral Small 4
    - **Deployment:** Docker Compose, GitLab CI/CD, GitLab Pages (docs only)
