#!/usr/bin/env python3
"""Re-run 100 interest questions with full answer logging."""
import subprocess, json, re, time, sys
from urllib.parse import quote

BASE = "http://localhost:8080/local/ai_system/sse_endpoint.php"
OUTFILE = "/mnt/c/Users/Noah/Desktop/cc-lernpfadgenerator/tests/benchmark_logs/interest_full.json"

# All 100 interests
INTERESTS_1 = [
    "Wasserstoff", "Solarenergie", "Windkraft", "Biomasse", "Klimaschutz",
    "Nachhaltigkeit", "Biodiversitaet", "Artenschutz", "Meeresschutz", "Ozeane",
    "Fledermaeuse", "Regenwald", "Korallen", "Treibhausgase", "Kreislaufwirtschaft",
    "Fahrrad", "Mobilitaet", "Stadtplanung", "Gruene Staedte", "Abfall",
    "Plastik", "Trinkwasser", "Sanitaer", "Hunger", "Landwirtschaft",
    "Ernaehrung", "Gesundheit", "Bildung", "Gleichstellung", "Menschenrechte",
    "Frieden", "Gerechtigkeit", "Armut", "Ungleichheit", "Wirtschaft",
    "Innovation", "Infrastruktur", "Digitalisierung", "Kuenstliche Intelligenz", "Technologie",
    "Elektromobilitaet", "Batterien", "Wasser", "Energieeffizienz", "Permakultur",
    "Tierschutz", "Umwelt", "Konsum", "Produktion", "Handel",
    "Tourismus", "Fluechtlinge", "Inklusion", "Behinderung", "Gender",
    "Hochwasser", "Duerre", "Waldbraende", "Erdbeben", "Vulkan",
]

INTERESTS_2 = [
    ("Wasserstoff", "Klimaschutz"), ("Solarenergie", "Nachhaltigkeit"),
    ("Windkraft", "Energieeffizienz"), ("Meeresschutz", "Biodiversitaet"),
    ("Stadtplanung", "Mobilitaet"), ("Landwirtschaft", "Ernaehrung"),
    ("Digitalisierung", "Bildung"), ("Gesundheit", "Ungleichheit"),
    ("Kreislaufwirtschaft", "Abfall"), ("Batterien", "Innovation"),
    ("Tierschutz", "Regenwald"), ("Fluechtlinge", "Menschenrechte"),
    ("Gruene Staedte", "Infrastruktur"), ("Fahrrad", "Tourismus"),
    ("Konsum", "Produktion"), ("Gender", "Inklusion"),
    ("Trinkwasser", "Sanitaer"), ("Elektromobilitaet", "Technologie"),
    ("Umwelt", "Gerechtigkeit"), ("Permakultur", "Handel"),
]

INTERESTS_3 = [
    ("Wasserstoff", "Solarenergie", "Windkraft"),
    ("Meeresschutz", "Ozeane", "Korallen"),
    ("Stadtplanung", "Mobilitaet", "Gruene Staedte"),
    ("Landwirtschaft", "Ernaehrung", "Permakultur"),
    ("Gesundheit", "Bildung", "Inklusion"),
    ("Digitalisierung", "Technologie", "Innovation"),
    ("Klimaschutz", "Biodiversitaet", "Umwelt"),
    ("Armut", "Ungleichheit", "Gerechtigkeit"),
    ("Kreislaufwirtschaft", "Konsum", "Produktion"),
    ("Wasser", "Trinkwasser", "Sanitaer"),
    ("Batterien", "Elektromobilitaet", "Infrastruktur"),
    ("Tiere", "Tierschutz", "Artenschutz"),
    ("Frieden", "Menschenrechte", "Gender"),
    ("Fluechtlinge", "Ungleichheit", "Inklusion"),
    ("Fahrrad", "Mobilitaet", "Tourismus"),
    ("Nachhaltigkeit", "Energieeffizienz", "Klimaschutz"),
    ("Hochwasser", "Dueerre", "Waldbraende"),
    ("Wirtschaft", "Handel", "Innovation"),
    ("Bildung", "Digitalisierung", "Technologie"),
    ("Plastik", "Abfall", "Meeresschutz"),
]

def ask(msg, nr):
    sid = f"full_{nr}"
    url = f"{BASE}?session_id={sid}&message={quote(msg, safe='')}"
    r = subprocess.run(["curl", "-sN", "--max-time", "30", url],
                       capture_output=True, text=True, timeout=35)
    parts = []
    for e in re.findall(r'data: ({.*?})', r.stdout):
        try: d = json.loads(e)
        except: continue
        if "content" in d: parts.append(d["content"])
    return "".join(parts).strip()

def extract_modules(answer):
    """Extrahiere Modulnamen aus der Antwort."""
    mods = re.findall(r'\*\*(.+?)\*\*', answer)
    mods = [m for m in mods if len(m) > 5 and not m.startswith("http")]
    return mods[:10]

results = []
t0 = time.time()

# Single interests
for i, interest in enumerate(INTERESTS_1):
    q = f"Ich interessiere mich fuer {interest}. Welche Module gibt es dazu?"
    answer = ask(q, i+1)
    mods = extract_modules(answer)
    results.append({"nr": i+1, "cat": 1, "interest": interest, "modules": mods, "ans_len": len(answer)})
    sys.stdout.write(f"\r  [{i+1:3d}] {interest:25s} → {', '.join(mods[:3]) or '—':60s}")
    sys.stdout.flush()

# Dual interests
for i, (a, b) in enumerate(INTERESTS_2):
    q = f"Ich interessiere mich fuer {a} und {b}. Welche Module passen?"
    nr = 61 + i
    answer = ask(q, nr)
    mods = extract_modules(answer)
    results.append({"nr": nr, "cat": 2, "interest": f"{a}, {b}", "modules": mods, "ans_len": len(answer)})
    sys.stdout.write(f"\r  [{nr:3d}] {a}+{b:35s} → {', '.join(mods[:3]) or '—':60s}")
    sys.stdout.flush()

# Triple interests
for i, (a, b, c) in enumerate(INTERESTS_3):
    q = f"Ich interessiere mich fuer {a}, {b} und {c}. Was gibt es fuer Module?"
    nr = 81 + i
    answer = ask(q, nr)
    mods = extract_modules(answer)
    results.append({"nr": nr, "cat": 3, "interest": f"{a}, {b}, {c}", "modules": mods, "ans_len": len(answer)})
    sys.stdout.write(f"\r  [{nr:3d}] {a}+{b}+{c:50s} → {', '.join(mods[:3]) or '—':60s}")
    sys.stdout.flush()

# Save
json.dump(results, open(OUTFILE, "w", encoding="utf-8"), ensure_ascii=False, indent=2)

# Summary
print(f"\n\n=== VOLLSTÄNDIGE LISTE ===")
print(f"{'Nr':>3s} {'Kat':<3s} {'Interesse(n)':<40s} {'Vorgeschlagene Module'}")
print("-" * 100)
for r in results:
    mods = ", ".join(r["modules"][:3]) if r["modules"] else "—keine—"
    print(f"{r['nr']:3d} {r['cat']:<3d} {r['interest'][:40]:<40s} {mods}")

elapsed = time.time() - t0
print(f"\nZeit: {elapsed:.0f}s | Gespeichert: {OUTFILE}")