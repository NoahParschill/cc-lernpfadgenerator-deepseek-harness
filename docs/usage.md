# Usage Guide – Workflows

---

## 🎓 Studierende

### Neuen Chat starten
1. Seite öffnen → **Floating Button** (Roboter-Icon, unten rechts) klicken
2. Sidebar über **☰** öffnen → **"Neuer Chat"** klicken
3. Frage eingeben → `Enter` drücken

### Chat wechseln
- Sidebar öffnen (☰) → auf einen bestehenden Chat klicken
- Der Bot hat den Kontext der letzten 10 Nachrichten

### Chat löschen
- Sidebar öffnen → Hover über Chat → Mülleimer-Icon klicken

### Antworten verstehen
- Bot-Antworten sind **Markdown-formatiert**:
  - **Fett** und *kursiv* für Hervorhebungen
  - Tabellen für SDG-Listen und Module
  - Code-Blöcke (`dark theme`) für technische Details
  - Blockquotes für Zitate
- **Autoscroll:** Neue Nachrichten scrollen automatisch ans Ende

---

## 🛠 Administratoren

### System prüfen
```bash
# Backend-Health
curl http://localhost:5000/health

# Logs
docker logs mcp_backend --tail 20
docker logs moodle_app 2>&1 | grep "Mistral API"

# Container-Status
docker ps --format "table {{.Names}}\t{{.Status}}"
```

### Bei Problemen
1. **Bot antwortet nicht:** `.env` prüfen, `docker-compose restart moodle`
2. **429 Rate Limit:** Modell in `api_client.php` wechseln, API-Key prüfen
3. **Pipeline fehlschlag:** Runner-Status in GitLab prüfen, `MISTRAL_API_KEY` als CI-Variable setzen
4. **Docker-Container tot:** `docker-compose up -d --build`

### Git-Operationen per Skill
Das `gitlab-autocommit`-Skill (siehe `SKILL.md`) führt automatisch aus:
1. Doku prüfen → Code-Änderungen in `/docs` spiegeln
2. Tests laufen lassen → bei Fehlschlag Abbruch
3. Commit + Push mit User `noah.parschill`
