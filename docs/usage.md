# :material-compass: Usage Guide — Workflows

---

## :student: For Students

### Starting a New Chat

<div class="grid cards" markdown>

1.  :material-web: Open the landing page → click the **floating robot button** (bottom right)
2.  :material-view-list: Optional: open sidebar (:material-menu:) → click **"Neuer Chat"**
3.  :material-keyboard: Type your question → press ++enter++

</div>

### Switching Between Chats

-   Open the sidebar (:material-menu:)
-   Click any chat in the list to load its history
-   Each chat preserves its own 10-message context window

### Deleting a Chat

-   Open the sidebar
-   Hover over a chat — a trash icon appears
-   Click to delete

### Understanding Responses

Bot responses are **Markdown-formatted**:

-   :material-format-bold: **Bold** and *italic* for emphasis
-   :material-table: Tables for SDG lists and module comparisons
-   :material-code-tags: Code blocks (dark theme) for technical details
-   :material-format-quote-open: Blockquotes for citations
-   :material-arrow-down-bold-box: Auto-scroll keeps you at the latest message

---

## :tools: For Administrators

### System Health Checks

```bash
# Backend health
curl http://localhost:5000/health

# Logs
docker compose logs mcp_backend --tail 20
docker compose logs moodle_app 2>&1 | grep "Mistral API"

# Container status
docker compose ps --format "table {{.Names}}\t{{.Status}}"
```

### Troubleshooting

| Symptom | Likely Cause | Fix |
|---------|-------------|-----|
| Bot not responding | Env var missing | Check `.env`, restart: `docker compose restart moodle` |
| 429 Rate Limit | API quota exceeded | Switch model in `api_client.php` or upgrade Mistral plan |
| CI pipeline failure | Missing CI variable | Set `MISTRAL_API_KEY` as GitLab CI/CD masked variable |
| Container crash | Port conflict | Check ports: `netstat -ano \| findstr :<PORT>` |
| Black sidebar visible | Browser cache | ++ctrl+f5++ hard refresh |
| Black bar on right edge | Old CSS version | Run `git pull` to get the transform-based fix |
