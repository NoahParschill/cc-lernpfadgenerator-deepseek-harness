# Chatbot-Fix: 50 fehlerhafte Antworten beheben

> **Für Hermes:** Direkt implementieren, kein Subagent. Fix → Test → Nächster Fix.

**Ziel:** Alle 50 Testfragen aus `sdg_fehlerhafte_antworten.txt` korrekt beantworten.
**Architektur:** System-Prompt-Tuning in `api_client.php` + Timeout-Erhöhung + Regex-Fix.
**Tech Stack:** PHP 8.1, curl, chat.kiconnect.nrw API

---

## Fehleranalyse (aus sdg_fehlerhafte_antworten.txt)

| # | Kategorie | Ursache | Fix-Ansatz |
|---|-----------|---------|------------|
| 1-19 | EMPTY_RESPONSE | curl timeout 35s zu knapp | `CURLOPT_TIMEOUT` von 120s prüfen, ggf. `max_execution_time` erhöhen |
| 20 | TOOL_CALL_VISIBLE | `[TOOL_CALLS]` im finalen Output | Tool-Loop verwirft Pre-Tool-Text nicht korrekt → Regex prüfen |
| 21-35 | KEIN_BEZUG | Prompt hat keine Regeln für Edge-Cases | System-Prompt um 8 neue Regeln erweitern |
| 36-37 | WIDERSPRUCH | Prompt formuliert widersprüchlich | Prompt-Formulierungen präzisieren |
| 38-39 | HALLUZINATION | Bot rät statt Tools zu nutzen | Tool-Pflicht für Fakten-Aussagen verschärfen |
| 40-50 | Diverse | Prompt-Lücken | Siehe Einzelregeln unten |

---

## Task 1: Timeout beheben (EMPTY_RESPONSE × 20)

**Datei:** `api_client.php`
**Problem:** 19/50 Fragen bekommen gar keine Antwort. curl-Timeout oder PHP-Timeout zu knapp.

**Fix:**
- `CURLOPT_TIMEOUT` in `send_to_ai_stream()` prüfen (aktuell 120s — sollte reichen)
- `set_time_limit(120)` in `sse_endpoint.php` prüfen
- Test: Frage "Welche Uni bietet die meisten Module an?" muss Antwort liefern

**Verifikation:** `curl -sN "http://localhost:8080/local/ai_system/sse_endpoint.php?session_id=t1&message=Welche+Uni+bietet+die+meisten+Module+an"` → kein Timeout

---

## Task 2: [TOOL_CALLS]-Leak fixen

**Datei:** `api_client.php` Zeile ~454-476
**Problem:** In Frage "Welche Sprache ist in den Kursen?" erscheint `[TOOL_CALLS]search_modules_fuzzy{...}` im Output.

**Ursache:** Der Tool-Loop in `send_to_ai_stream()` macht:
1. Non-streaming Request → erhält Content inkl. `[TOOL_CALLS]...`
2. Führt Tool aus
3. Nächster Request — aber wenn `maxLoops` erschöpft ist, wird `$lastContent` als Fallback verwendet
4. `$lastContent` enthält noch das `[TOOL_CALLS]` vom letzten Loop!

**Fix:** `$lastContent` vor Verwendung von `[TOOL_CALLS]`-Patterns bereinigen:
```php
$lastContent = preg_replace('/\[TOOL_?CALLS\]\w+\{[^}]*\}/', '', $lastContent);
```

**Verifikation:** Frage "Welche Sprache ist in den Kursen?" → kein `[TOOL_CALLS]` im Output

---

## Task 3: System-Prompt um 8 Edge-Case-Regeln erweitern

**Datei:** `api_client.php` → `get_system_prompt()`
**Problem:** 15 Fragen mit KEIN_BEZUG, 2 WIDERSPRUCH, 2 HALLUZINATION

**Neue Prompt-Regeln:**

```
REGEL DEADLINES: Wenn nach Fristen/Deadlines/Anmeldeterminen gefragt wird,
  antworte mit Verweis auf die Kurs-FAQ. Liste KEINE Challenges oder Module auf.

REGEL STIPENDIEN/ERMÄSSIGUNG: Wenn nach Stipendien, Ermäßigungen oder Kosten
  gefragt wird, antworte direkt zur Frage. Verwechsle NICHT mit
  Zugangsvoraussetzungen (Einschreibung an Partner-Uni).

REGEL APP/TECHNIK: Wenn nach einer App oder technischen Voraussetzungen gefragt
  wird, beantworte die Frage DIREKT. Liste keine Module oder Challenges auf.

REGEL VERGLEICHE: Wenn zwei Module verglichen werden sollen, rufe
  compare_modules{} auf. Weiche NICHT aus mit "beide sind wertvoll".

REGEL WIDERSPRÜCHE ERKENNEN: Wenn der User sich widerspricht (z.B. "alle
  abgeschlossen aber auch noch gar keins"), weise FREUNDLICH darauf hin und
  frage nach Klärung.

REGEL FAKTEN-PFLICHT: Für Ranking-Fragen ("beliebtestes", "bestes", "Top 3")
  oder Statistiken ("wie viele Studenten"): Wenn du KEINE Daten hast, sage
  EXAKT: "Dazu liegen mir keine Daten vor." Erfinde KEINE Rankings.

REGEL VAGE-ANFRAGEN: Bei "hilfe", "langweilig", "was soll ich wählen":
  Schlage KONKRET 2-3 Starter-Optionen vor (z.B. "Möchtest du Module zu
  einem SDG entdecken, ein Zertifikat ansehen oder dich überraschen lassen?").

REGEL OUT-OF-SCOPE: Bei Fragen ausserhalb des SDG Campus (Wetter, Politik):
  Lehne KLAR ab mit "Das kann ich nicht beantworten." Biete DANACH
  SDG-Campus-Hilfe an. Beginne NICHT mit der SDG-Campus-Hilfe.
```

**Verifikation:** Jede der 15 KEIN_BEZUG-Fragen muss sinnvolle Antwort liefern

---

## Task 4: Halluzinations-Schutz

**Datei:** `api_client.php` → System-Prompt
**Problem:** Bot erfindet Modul-ECTS-Kombinationen ("10 ECTS mit 3 Modulen à 1 ECTS")

**Ergänzung zu REGEL FAKTEN-PFLICHT:**
```
REGEL ECTS-RECHNUNG: Wenn der User eine bestimmte ECTS-Summe erreichen will,
  rufe ZUERST get_certificate_structure{} auf um ALLE verfügbaren Module zu
  sehen. Addiere dann KORREKT. Nenne NUR Module die WIRKLICH existieren.
  Wenn 10 ECTS mit 1-ECTS-Modulen nicht erreichbar sind, sage das offen.
```

---

## Task 5: Alle Fixes testen (50-Fragen-Durchlauf)

1. Docker-Container neustarten: `docker restart moodle_app`
2. 5-Batch-Test wie zuvor durchführen
3. Fehler zählen — Ziel: 0 EMPTY_RESPONSE, 0 TOOL_CALL_VISIBLE, <5 KEIN_BEZUG
4. Bei Restfehlern: Prompt iterativ nachschärfen
