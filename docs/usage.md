# Leitfaden zur Systemnutzung

Dieser Leitfaden beschreibt die konkreten Workflows für Studierende und Administratoren innerhalb der Benutzeroberfläche des KI Modulpfadgenerators.

---

## 🎓 Workflows für Studierende

### 1. Neuen Chat starten & Verlauf einsehen
* Auf der linken Seite des Modulpfads findest du die **Sidebar** mit deiner persönlichen Chat-Historie.
* Über den Button **"+ Neuer Chat"** kannst du jederzeit eine frische Konversation beginnen.
* Vergangene Unterhaltungen werden persistent in der Moodle-Datenbank gespeichert und sind auch nach einem Logout sofort wieder einsatzbereit.

### 2. Live-Streaming-Antworten nutzen
* Die Textgenerierung erfolgt block- und abschnittsweise in Echtzeit (Server-Sent Events).
* Du musst nicht warten, bis die KI die komplette Antwort fertiggestellt hat, sondern kannst bereits während des Schreibprozesses mitlesen.
* Am Ende jeder Beratung schlägt dir die KI automatisch sinnvolle Folge-Optionen vor (z. B. tiefergehende Kursdetails oder passende Zertifikats-Strukturen).

---

## 🛠 Workflows für Administratoren

### Statusüberwachung des Gesamtsystems
Wenn Studierende Performance-Probleme melden oder der Chatbot nicht wie gewohnt reagiert, gehe folgende Kontrollkette durch:

1.  **Verbindungstest Moodle -> Backend:**
    Prüfe in den Moodle-Plugin-Logs, ob die cURL-Anfragen an `http://backend:5000/execute` fehlerfrei durchgehen.
2.  **Verlauf zurücksetzen:**
    Falls sich eine KI-Session aufgrund unvorhergesehener Eingaben in einer Schleife verfangen hat, kann der Nutzer im Browser einen neuen Chat starten. Dadurch wird das in `api_client.php` definierte Array `$_SESSION['sdg_chat_history']` geleert und zurückgesetzt.
3.  **Fuzzy-Suche überprüfen:**
    Sollten Suchbegriffe überhaupt keine Ergebnisse liefern, vergewissere dich im PostgreSQL-Container, ob die Erweiterung `pg_trgm` aktiv ist (`CREATE EXTENSION IF NOT EXISTS pg_trgm;` auf der Datenbank `sdg_campus`).