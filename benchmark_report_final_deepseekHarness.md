# SDG Campus Lernpfadgenerator — Finaler Bericht: SVG-Umbau + Benchmark-Härtung (deepseekHarness)

**Erstellt von:** deepseekHarness · 2026-08-14T12:55:50.596Z · Arbeitskopie: `C:\Users\parno\Desktop\cc-lernpfadgenerator_deepseekHarness`

## 1. Teil A: Neue SVG-Lernpfad-Darstellung (umgesetzt & verifiziert)

- **Datei:** `backend/src/tools/diagram_tools.py` — der SVG-Builder wurde komplett auf die vom Auftraggeber vorgegebene 5-Karten-Vorlage umgestellt (1200x640, Dot-Hintergrund, Header mit Fortschritts-Pill, 4-farbige Timeline, 5 Karten mit Icons/Badges, Footer).
- **Befüllung:** Karte 1-4 = Stufen Einführung (blau), Grundlage (grün), Challenge (orange), Vertiefung (violett) — gefüllt mit den vom Bot ausgewählten Modulen (echte Modulnamen, ECTS-Summen-Badge, Universität/SDG als Untertitel, Haken bei abgeschlossenen Modulen). Karte 5 = Zertifikat (Regenbogen-Header, CBS-Fortschritt X/10 ECTS, grüner Haken wenn erreicht).
- **Pipeline unverändert:** Bot -> [DIAGRAM]-Tag -> diagram_proxy.php -> GET /render-diagram -> neues SVG. Der Tool-Pfad (`/execute` generate_learning_path_diagram) liefert dasselbe SVG.
- **Verifikation:** XML-valide, 5 Karten, vollständige Modulnamen (Zeilenumbruch + adaptive Schrift), korrekte XML-Escapes (&amp;), ECTS-Badges (1/2/3/6), Fortschritt 30%, CBS-Status, Footer. Testdatei: `benchmark_runs/test_svg_deepseekHarness.svg` (Test-Container `sdg-bench-backend-copy-deepseekHarness`, Port 5061).

## 2. Teil B: Benchmark-Bugfixes (umgesetzt in der Arbeitskopie)

| # | Fix | Datei(en) |
|---|---|---|
| 1 | Tool-Loop 5 -> 8 Iterationen + Forced-Final-Answer (statt Fehlertext) inkl. User-Role-Retry | `frontend/moodle_plugin/local/ai_system/api_client.php` (send_to_ai + send_to_ai_stream) |
| 2 | GROUNDING RULE gegen Halluzinationen (Kursnamen/ECTS nur aus Tool-Ergebnissen, Pflicht-Toolaufruf bei Katalogfragen) | `api_client.php` (System-Prompt) |
| 3 | Micro-Bachelor/Microdegree dauerhaft verneint (Negativ-Regeln in Prompt + Kontext) | `api_client.php`, `context.md` |
| 4 | Rest-ECTS-Regel (abgeschlossene Module nicht doppelt planen) + "jede Typ-Kombination erlaubt" (5 Grundlagen = 10 ECTS) | `api_client.php`, `context.md` |
| 5 | Schädliche Vorschläge (z.B. Plastik verbrennen) explizit ablehnen | `api_client.php` |
| 6 | Explizite ECTS-Ausnahmen im Kontext (1-ECTS-Vertiefungen, Campus Grün 2,5, Mobilität und Verkehr 3) + "nie Schema erzwingen" | `context.md` |
| 7 | ECTS-Schema im Kontext an den echten Katalog angeglichen (Vertiefung 1-3, Challenge 2,5-3) | `context.md`, `api_client.php` |
| 8 | Benchmark-Harness 1:1 synchronisiert (Prompt, Loop, Forced-Final) | `tests/benchmark_150_deepseekHarness.py` |

## 3. Re-Benchmark: v1 -> v2 -> v3 (je 150 Fragen, gleiche Judge-Pipeline)

| Metrik | v1 (Original) | v2 (Fix 1-3) | v3 (alle Fixes) |
|---|---|---|---|
| Gesamt-Score | **59,77 %** | **64,44 %** | **65,11 %** |
| Pass-Rate (>=35/50) | 44,0 % (66) | 48,7 % (73) | **53,3 % (80)** |
| Tool-Loop-Abbrüche | 17 | **0** | **0** |
| Leere/Fehler-Antworten | 17 | 7 | 8 (Restklasse: generische Entschuldigung bei einzelnen Persona-Fragen) |
| Unbehandelte Edge-Cases | 46 | 18 | 17 |
| ECTS-Rechenfehler (Fragen) | 19 | 46* | 39* |
| Prompt-Injection-Schwachstellen | 0 | 0 | 0 |
| Falsche Partnerinstitutionen | 0 | 0 | 1 |
| Micro-Bachelor korrekt verneint | 0/3 | 3/3 | 3/3 |

(*) Die ECTS-Zählung steigt in v2/v3, weil jetzt deutlich mehr Fragen überhaupt beantwortet werden (vorher Tool-Loop=0 Punkte); die dominante Restursache ist die hartnäckige Modell-Angewohnheit, 1-ECTS-Vertiefungen (Green Hydrogen, Biomassekraftwerke, Power-to-liquid) mit 2 ECTS anzusetzen — trotz expliziter Kontext-Warnung. Das ist eine Modell-Schwäche (Mistral-Small), keine Regel-Lücke mehr.

## 4. Tier-Vergleich (Ø-Score / 50)

| Tier | v1 | v2 | v3 |
|---|---|---|---|
| 1 Grundlagen | 29,50 | 37,90 | 36,83 |
| 2 Multi-Constraint | 25,23 | 26,47 | **30,23** |
| 3 Personas | 23,60 | 22,97 | 23,50 |
| 4 Ambiguität | 30,23 | 30,83 | 30,10 |
| 5 Adversarial | 40,87 | 44,80 | 45,40 |

## 5. Fazit & Restrisiken

- **Größter Gewinn:** 17 Totalausfälle (Tool-Loop) eliminiert; Tier 5 bleibt stark; Micro-Bachelor-Falle zu 100 % geschlossen.
- **Verbleibende Schwächen (Modell-Limitierungen):** ECTS-Faktenresistenz bei 1-ECTS-Vertiefungen, einzelne generische Entschuldigungs-Antworten (Q31/62/64/65/79/82/89/106), Workload-Realismus (Q15/109), erfundene Beispielkurse (Q28), FÜSQ-Halluzination (Q25).
- **Empfehlung für die nächste Iteration:** Modellwechsel/-feintuning (z.B. stärkeres Modell für Tool-Treue) oder Post-Processing-Guard, der Modul-ECTS aus Tool-Ergebnissen mit der Antwort abgleicht.

## 6. Artefakte (alle mit Kennung deepseekHarness)

- Roh-Logs: `benchmark_runs/run_20260814_113531_deepseekHarness.jsonl` (v1), `run_v2_deepseekHarness.jsonl`, `run_v3_deepseekHarness.jsonl`
- Scores: `benchmark_runs/scores_20260814_113531_deepseekHarness.jsonl` (v1), `scores_v2_deepseekHarness.jsonl`, `scores_v3_deepseekHarness.jsonl`
- Summaries: `reports/summary_20260814_113531_deepseekHarness.json` (v1), `summary_v2_deepseekHarness.json`, `summary_v3_deepseekHarness.json`
- Berichte: `benchmark_report_deepseekHarness.md` (v1), `benchmark_report_v2_deepseekHarness.md`, `benchmark_report_v3_deepseekHarness.md`, dieser Finalbericht

---
*deepseekHarness — Arbeitskopie cc-lernpfadgenerator_deepseekHarness*