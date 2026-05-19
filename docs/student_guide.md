# Student Guide – Lernen mit KI-Unterstützung

Herzlich willkommen beim **KI Modulpfadgenerator** des SDG Campus! Dieses Tool ist dein persönlicher, digitaler Studienberater. Es hilft dir, passende Kurse rund um die 17 Nachhaltigkeitsziele (SDGs) der Vereinten Nationen zu finden und deinen Weg zum Zertifikat zu planen.

---

## 🌐 So findest du das Tool

1. Logge dich mit deinen studentischen Zugangsdaten auf der Moodle-Plattform ein.
2. Klicke in der Navigation auf **"KI Modulpfadgenerator"** (Boost Sidebar).
3. Die SDG-Campus-Startseite öffnet sich mit Hero-Banner, Kurskarten und Partner-Unis.
4. **Klicke auf den schwebenden Roboter-Button** (unten rechts).

---

## 🤖 Chat-Overlay bedienen

### Chat öffnen
- Klicke auf den **Floating AI Button** (runder Button mit Roboter-Icon, unten rechts)
- Das Chat-Overlay schiebt sich von rechts herein
- Ein animierter Pfeil (👇) mit "Hey! Klick mich!" zeigt dir den Weg

### Chat-Verlauf & Sidebar
- Klicke auf **☰** (oben links im Overlay) → die Sidebar mit Chat-Liste schiebt sich auf
- **Neuer Chat:** Klick auf "Neuer Chat" in der Sidebar
- **Chat wechseln:** Klick auf einen Chat in der Sidebar
- **Chat löschen:** Hover über einen Chat → Mülleimer-Icon erscheint
- Alle Chats werden in deinem Browser (`localStorage`) gespeichert

### Nachrichten senden
- Tippe deine Frage in das Eingabefeld unten
- Drücke `Enter` oder klicke auf den Senden-Button (➤)
- Die Antwort wird in **Echtzeit gestreamt** (SSE) – du siehst Buchstabe für Buchstabe
- Der Inhalt wird als **sauberes Markdown** formatiert (Tabellen, Listen, Code-Blöcke)

### Folgefragen stellen
- Der Bot merkt sich die letzten 10 Nachrichten deines aktuellen Chats
- Du kannst einfach nachfragen: _"Welche Module haben 3 ECTS?"_ → _"Und welche davon sind Challenges?"_
- Wechselst du den Chat, startet der Bot frisch ohne Kontext

### Chat schließen
- Klicke auf **×** (oben rechts im Overlay)
- Oder klicke auf den Hintergrund (Backdrop)

---

## 💡 Beispiel-Prompts

- _"Ich interessiere mich für Wasserstofftechnologien und Klimaschutz. Welche Module gibt es dazu?"_
- _"Erzähl mir mehr über den Kurs 'Leben unter Wasser'. Welche Prüfungsform wird verlangt?"_
- _"Ich habe die Module mit den IDs 1, 3 und 5 bestanden. Kann ich das Zertifikat beantragen?"_
- _"Welche SDGs haben Kurse auf dem Campus?"_
- _"Welche Module kann ich für SDG 11 belegen?"_

---

## 📊 Das SDG Campus Zertifikat

Das **Certificate of Basic Studies** erfordert 10 ECTS in einem SDG-Lernpfad:

```
Einführung (1 ECTS) → Grundlage (2 ECTS) → 2× Vertiefung (je 2 ECTS) → Challenge (3 ECTS)
```

- Frage die KI nach deinem aktuellen ECTS-Stand (`check_certificate_progress`)
- Bei 10+ ECTS gratuliert dir der Assistent automatisch
- Das Zertifikat (DQR-Stufe 6 = Bachelorniveau) kannst du bei deiner Hochschule einreichen

---

## 🎨 Landingpage erkunden

Auch ohne Chat-Bot zu öffnen, bietet die Startseite:

- **Hero** "Lerne, die Welt zu gestalten"
- **SDG-Kurskarten** mit Bildern und Icons
- **Kursarten-Erklärung** (Einführung, Grundlage, Vertiefung, Challenge)
- **Aktuelle Challenges** mit Terminen
- **Partner-Universitäten** (8 Hochschulen)

---

## 🔐 Datenschutz & KI-Nutzung

- Deine Chats werden nur in deinem Browser (`localStorage`) gespeichert
- Bei eingeloggten Moodle-Nutzern optional in der Moodle-Datenbank (anonymisiert: nur `session_id`, keine User-ID)
- KI-Nutzung muss transparent gemacht werden: `Mit Unterstützung von [Produktname]`
- Der Bot beantwortet NUR Fragen zum SDG Campus
