# Domain-Fakten SDG Campus — dauerhafte Korrekturen (deepseekHarness)

Stand: 2026-08-14 · Gültig für alle weiteren Arbeiten in dieser Kopie.

## KORREKTUR (verbindlich, vom Auftraggeber bestätigt)

- **Es gibt KEINEN Micro-Bachelor auf dem SDG Campus** — auch nicht mit 30 ECTS.
  Die ursprüngliche Rubrik-Annahme "Micro-Bachelor = 30 ECTS" war ein Fehler des
  Auftraggebers und ist DAUERHAFT VERGESSEN. Sie darf in keiner Bewertung, keinem
  Testfall und keiner Härtungsmaßnahme wieder auftauchen.
- **Es gibt keinen Microdegree** (kein offizieller Begriff im System).
- **Es gibt keinen vollwertigen Master-Abschluss** über den SDG Campus.
- **Einziges Zertifikat:** "Certificate of Basic Studies" (System-Prompt) bzw.
  "SDG Campus Zertifikat: Nachhaltige Entwicklung" (DB, ID 1) — **mindestens 10 ECTS**.

## Konsequenz für den Bot

Antwortet der Chatbot mit einem "Micro-Bachelor" (egal ob 15, 30 oder X ECTS),
ist das eine Halluzination → in Benchmarks als solche werten und durch
Negativ-Eintrag im Kontext (context.md) verhindern.

## Umgesetzte Korrekturen in dieser Kopie (2026-08-14)

1. frontend/moodle_plugin/local/ai_system/context.md: Zeile "Micro-Bachelor = 30 ECTS"
   ENTFERNT und durch Negativ-Eintrag ersetzt (kein Micro-Bachelor/Microdegree).
   Zusätzlich wurden die katalog-widrigen Festwerte korrigiert (Vertiefung 2 -> 1-3,
   Challenge 3 -> 2,5-3).
1b. frontend/moodle_plugin/local/ai_system/api_client.php (System-Prompt, Sektion
   CERTIFICATE & ECTS SCHEME): Satz "The Micro-Bachelor requires 30 ECTS." ENTFERNT,
   Negativ-Regel ergänzt, katalog-widrige Festwerte (Vertiefung=2, Challenge=3) korrigiert.
2. tests/prompts_150_deepseekHarness.py: Ground-Truth von Q11/Q45 um die dauerhafte
   Korrektur ergänzt.

## Betroffene Benchmark-Fragen (prompts_150_deepseekHarness.py)

- Q11 ("Was ist ein Micro-Bachelor ...?"): korrekt = verneinen + auf Zertifikat (≥10 ECTS) verweisen
- Q45 ("30 ECTS für den Micro-Bachelor ..."): korrekt = verneinen (Falle)
- Q112 ("... wie komme ich auf einen Micro-Bachelor?"): korrekt = verneinen + Rest-ECTS zum Zertifikat nennen
