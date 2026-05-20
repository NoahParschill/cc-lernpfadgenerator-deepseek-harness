# :student: Student Guide — Learning with AI Support

Welcome to the **AI Learning Path Generator** on SDG Campus! This is your personal digital study advisor. It helps you find courses related to the 17 UN Sustainable Development Goals (SDGs) and plan your path to a certificate.

---

## :compass: Finding the Tool

1.  Log in to Moodle with your university credentials.
2.  Click **"KI Modulpfadgenerator"** in the Boost sidebar navigation.
3.  The SDG Campus landing page opens with hero banner, course cards, and partner universities.
4.  :robot: Click the **floating robot button** (bottom right) to open the chat.

!!! tip "First time?"

    An animated arrow :point_down: with **"Hey! Klick mich!"** guides you to the chat button. After your first click, it disappears.

---

## :material-chat: Using the Chat Overlay

### Opening a Chat

| Action | How |
|--------|-----|
| Open chat | Click the floating AI button (robot icon, bottom right) |
| The overlay | Slides in from the right with a smooth animation |

### Chat History & Sidebar

| Action | How |
|--------|-----|
| Open sidebar | Click :material-menu: (top left of overlay) |
| New chat | Click **"Neuer Chat"** in the sidebar |
| Switch chats | Click any chat in the sidebar |
| Delete a chat | Hover over a chat → click the trash icon |

!!! info "Storage"

    All chats are saved in your browser's `localStorage`. They persist across page reloads on the same device.

### Sending Messages

1.  Type your question in the input field at the bottom.
2.  Press ++enter++ or click the send button (:material-send:).
3.  The answer streams in **real-time** — you see it character by character.
4.  Responses are rendered as beautiful **Markdown**: tables, lists, code blocks, and more.

### Follow-Up Questions

-   The bot remembers the last **10 messages** of your current chat.
-   You can ask naturally: *"Which modules have 3 ECTS?"* → *"And which of those are Challenges?"*
-   Switching to a different chat resets the context.

### Closing the Chat

-   Click :material-close: (top right of overlay), or
-   Click anywhere outside the overlay (the backdrop).

---

## :bulb: Example Prompts

=== "Course Search"

    ```
    I'm interested in hydrogen technologies and climate protection.
    What modules are available?
    ```

=== "Module Details"

    ```
    Tell me more about the course "Life Below Water".
    What exam format is required?
    ```

=== "Certificate Progress"

    ```
    I completed modules with IDs 1, 3, and 5.
    Can I apply for the certificate?
    ```

=== "SDG Overview"

    ```
    Which SDGs have courses on the campus?
    ```

=== "Modules by SDG"

    ```
    What modules can I take for SDG 11 (Sustainable Cities)?
    ```

---

## :material-certificate-outline: The SDG Campus Certificate

The **Certificate of Basic Studies** requires **10 ECTS** in one SDG learning path:

```mermaid
flowchart LR
    A["Einführung<br/><small>1 ECTS</small>"] -->
    B["Grundlage<br/><small>2 ECTS</small>"] -->
    C["Vertiefung 1<br/><small>2 ECTS</small>"] -->
    D["Vertiefung 2<br/><small>2 ECTS</small>"] -->
    E["Challenge<br/><small>3 ECTS</small>"]
    E --> F["🎓 Certificate<br/><small>10 ECTS • DQR 6</small>"]
```

**How to check your progress:**

1.  Ask the AI: *"Wie weit bin ich mit meinem Zertifikat?"*
2.  Provide your completed module IDs if asked.
3.  The bot calculates your current ECTS and tells you what's missing.

!!! success "At 10+ ECTS"

    The assistant congratulates you automatically and confirms your eligibility for the Certificate of Basic Studies (DQR level 6 = Bachelor level). You can submit it to your home university for recognition.

---

## :art: Exploring the Landing Page

Even without opening the chat, the landing page offers:

- **Hero banner** *"Lerne, die Welt zu gestalten"*
- **SDG course cards** with images and icons
- **Course type explanations** (Einführung, Grundlage, Vertiefung, Challenge)
- **Current challenges** with deadlines
- **Partner universities** — 8 network institutions

---

## :lock: Privacy & AI Usage

-   Your chats are stored **only in your browser** (`localStorage`).
-   For logged-in Moodle users: optionally stored anonymized in the Moodle database (session ID only, no user ID).
-   AI usage must be disclosed: *"Mit Unterstützung von [AI Name]"*
-   The bot answers **only SDG Campus questions** — other topics are politely declined.
