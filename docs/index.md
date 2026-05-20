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

    Interactive chatbot as your personal digital study advisor — answers based on **real database facts**, not hallucinations.

-   :material-brain: **Mistral Large Tool Calling**

    The AI controls local Python database functions via structured JSON payloads. Every answer is grounded in actual data.

-   :material-lightning-bolt: **Live SSE Streaming**

    Responses stream via Server-Sent Events in real-time — rendered with `marked.js` and sanitized with `DOMPurify`.

-   :material-magnify: **Trigram Fuzzy Search**

    PostgreSQL `pg_trgm` extension finds modules even with typos and partial matches.

-   :material-certificate: **Certificate Tracking**

    Automatic calculation of accumulated and missing ECTS toward the Certificate of Basic Studies.

-   :material-security: **API Key Security**

    Keys loaded from `.env` via `getenv()` — never hardcoded, never in version control.

-   :material-view-carousel: **Rich Chat UI**

    Floating AI button, slide-in overlay, chat history sidebar, animated pointer, auto-scroll, Markdown rendering.

-   :material-responsive: **Fully Responsive**

    Adapts from 60vw desktop to full-width mobile — works on any screen size.

</div>

---

## :material-docker: Quick Start

```bash
# 1. Clone the repository
git clone https://git.rwth-aachen.de/annaginter/cc-lernpfadgenerator.git
cd cc-lernpfadgenerator

# 2. Create .env with your Mistral API key
cp .env.example .env

# 3. Build and start
docker compose up -d --build

# 4. Verify
curl http://localhost:5000/health
# => {"status":"healthy","database":"connected"}
```

[:octicons-arrow-right-24: Full setup instructions](setup.md){ .md-button .md-button--primary }

---

## :material-sitemap: Architecture at a Glance

```mermaid
flowchart LR
    A["🧑‍🎓 Moodle UI"] -->|SSE| B["🐘 PHP Frontend"]
    B -->|Prompt + Tools| C["🤖 Mistral AI"]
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
    - **Tech Stack:** PHP 8.1, Python 3.11, FastAPI, PostgreSQL 15, Mistral Large
    - **Deployment:** Docker Compose, GitLab CI/CD, GitLab Pages (docs only)
