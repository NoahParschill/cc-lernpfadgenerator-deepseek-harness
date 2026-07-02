#!/usr/bin/env python3
"""Resume from question 68."""
import subprocess, json, re, sys
from urllib.parse import quote

BASE = "http://localhost:8080/local/ai_system/sse_endpoint.php"
OUTFILE = "/mnt/c/Users/Noah/Desktop/cc-lernpfadgenerator/tests/benchmark_logs/interest_full.json"

# Load existing
with open(OUTFILE, encoding="utf-8") as f:
    results = json.load(f)

REMAINING = [
    # Dual (68-80)
    (68, 2, "Gesundheit, Ungleichheit", "Ich interessiere mich fuer Gesundheit und Ungleichheit. Welche Module passen?"),
    (69, 2, "Kreislaufwirtschaft, Abfall", "Ich interessiere mich fuer Kreislaufwirtschaft und Abfall. Welche Module passen?"),
    (70, 2, "Batterien, Innovation", "Ich interessiere mich fuer Batterien und Innovation. Welche Module passen?"),
    (71, 2, "Tierschutz, Regenwald", "Ich interessiere mich fuer Tierschutz und Regenwald. Welche Module passen?"),
    (72, 2, "Fluechtlinge, Menschenrechte", "Ich interessiere mich fuer Fluechtlinge und Menschenrechte. Welche Module passen?"),
    (73, 2, "Gruene Staedte, Infrastruktur", "Ich interessiere mich fuer Gruene Staedte und Infrastruktur. Welche Module passen?"),
    (74, 2, "Fahrrad, Tourismus", "Ich interessiere mich fuer Fahrrad und Tourismus. Welche Module passen?"),
    (75, 2, "Konsum, Produktion", "Ich interessiere mich fuer Konsum und Produktion. Welche Module passen?"),
    (76, 2, "Gender, Inklusion", "Ich interessiere mich fuer Gender und Inklusion. Welche Module passen?"),
    (77, 2, "Trinkwasser, Sanitaer", "Ich interessiere mich fuer Trinkwasser und Sanitaer. Welche Module passen?"),
    (78, 2, "Elektromobilitaet, Technologie", "Ich interessiere mich fuer Elektromobilitaet und Technologie. Welche Module passen?"),
    (79, 2, "Umwelt, Gerechtigkeit", "Ich interessiere mich fuer Umwelt und Gerechtigkeit. Welche Module passen?"),
    (80, 2, "Permakultur, Handel", "Ich interessiere mich fuer Permakultur und Handel. Welche Module passen?"),
    # Triple (81-100)
    (81, 3, "Wasserstoff, Solarenergie, Windkraft", "Ich interessiere mich fuer Wasserstoff, Solarenergie und Windkraft. Was gibt es fuer Module?"),
    (82, 3, "Meeresschutz, Ozeane, Korallen", "Ich interessiere mich fuer Meeresschutz, Ozeane und Korallen. Was gibt es fuer Module?"),
    (83, 3, "Stadtplanung, Mobilitaet, Gruene Staedte", "Ich interessiere mich fuer Stadtplanung, Mobilitaet und Gruene Staedte. Was gibt es fuer Module?"),
    (84, 3, "Landwirtschaft, Ernaehrung, Permakultur", "Ich interessiere mich fuer Landwirtschaft, Ernaehrung und Permakultur. Was gibt es fuer Module?"),
    (85, 3, "Gesundheit, Bildung, Inklusion", "Ich interessiere mich fuer Gesundheit, Bildung und Inklusion. Was gibt es fuer Module?"),
    (86, 3, "Digitalisierung, Technologie, Innovation", "Ich interessiere mich fuer Digitalisierung, Technologie und Innovation. Was gibt es fuer Module?"),
    (87, 3, "Klimaschutz, Biodiversitaet, Umwelt", "Ich interessiere mich fuer Klimaschutz, Biodiversitaet und Umwelt. Was gibt es fuer Module?"),
    (88, 3, "Armut, Ungleichheit, Gerechtigkeit", "Ich interessiere mich fuer Armut, Ungleichheit und Gerechtigkeit. Was gibt es fuer Module?"),
    (89, 3, "Kreislaufwirtschaft, Konsum, Produktion", "Ich interessiere mich fuer Kreislaufwirtschaft, Konsum und Produktion. Was gibt es fuer Module?"),
    (90, 3, "Wasser, Trinkwasser, Sanitaer", "Ich interessiere mich fuer Wasser, Trinkwasser und Sanitaer. Was gibt es fuer Module?"),
    (91, 3, "Batterien, Elektromobilitaet, Infrastruktur", "Ich interessiere mich fuer Batterien, Elektromobilitaet und Infrastruktur. Was gibt es fuer Module?"),
    (92, 3, "Tiere, Tierschutz, Artenschutz", "Ich interessiere mich fuer Tiere, Tierschutz und Artenschutz. Was gibt es fuer Module?"),
    (93, 3, "Frieden, Menschenrechte, Gender", "Ich interessiere mich fuer Frieden, Menschenrechte und Gender. Was gibt es fuer Module?"),
    (94, 3, "Fluechtlinge, Ungleichheit, Inklusion", "Ich interessiere mich fuer Fluechtlinge, Ungleichheit und Inklusion. Was gibt es fuer Module?"),
    (95, 3, "Fahrrad, Mobilitaet, Tourismus", "Ich interessiere mich fuer Fahrrad, Mobilitaet und Tourismus. Was gibt es fuer Module?"),
    (96, 3, "Nachhaltigkeit, Energieeffizienz, Klimaschutz", "Ich interessiere mich fuer Nachhaltigkeit, Energieeffizienz und Klimaschutz. Was gibt es fuer Module?"),
    (97, 3, "Hochwasser, Duerre, Waldbraende", "Ich interessiere mich fuer Hochwasser, Duerre und Waldbraende. Was gibt es fuer Module?"),
    (98, 3, "Wirtschaft, Handel, Innovation", "Ich interessiere mich fuer Wirtschaft, Handel und Innovation. Was gibt es fuer Module?"),
    (99, 3, "Bildung, Digitalisierung, Technologie", "Ich interessiere mich fuer Bildung, Digitalisierung und Technologie. Was gibt es fuer Module?"),
    (100, 3, "Plastik, Abfall, Meeresschutz", "Ich interessiere mich fuer Plastik, Abfall und Meeresschutz. Was gibt es fuer Module?"),
]

for nr, cat, interest, q in REMAINING:
    sid = f"full_{nr}"
    url = f"{BASE}?session_id={sid}&message={quote(q, safe='')}"
    r = subprocess.run(["curl", "-sN", "--max-time", "30", url],
                       capture_output=True, text=True, timeout=35)
    parts = []
    for e in re.findall(r'data: ({.*?})', r.stdout):
        try: d = json.loads(e)
        except: continue
        if "content" in d: parts.append(d["content"])
    answer = "".join(parts).strip()
    mods = re.findall(r'\*\*(.+?)\*\*', answer)
    mods = [m for m in mods if len(m) > 3][:10]
    results.append({"nr": nr, "cat": cat, "interest": interest, "modules": mods, "ans_len": len(answer)})
    print(f"  [{nr:3d}] {interest[:50]:50s} → {', '.join(mods[:3]) or '—'}")

# Sort by nr
results.sort(key=lambda x: x["nr"])

# Save
json.dump(results, open(OUTFILE, "w", encoding="utf-8"), ensure_ascii=False, indent=2)

# Print full list
print(f"\n=== VOLLSTÄNDIGE LISTE ({len(results)} Einträge) ===\n")
print(f"{'Nr':>3s} {'Kat':<3s} {'Interesse(n)':<45s} {'Vorgeschlagene Module'}")
print("-" * 100)
for r in results:
    mods = ", ".join(r["modules"][:3]) if r["modules"] else "—keine—"
    print(f"{r['nr']:3d} {r['cat']:<3d} {r['interest'][:45]:<45s} {mods}")
print(f"\nGespeichert: {OUTFILE}")