#!/usr/bin/env python3
"""Interest Benchmark: 100 Fragen, Logging, Qualitaets-Auswertung."""
import subprocess, json, re, time, sys
from urllib.parse import quote

BASE = "http://localhost:8080/local/ai_system/sse_endpoint.php"
LOGFILE = "/mnt/c/Users/Noah/Desktop/cc-lernpfadgenerator/tests/benchmark_logs/interest_bench.json"

# ── Generated interests (real SDG Campus topics, mix German/English) ──
INTERESTS_1 = [  # 60 single interests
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
    "Hochwasser", "Dueerre", "Waldbraende", "Erdbeben", "Vulkan",
]

INTERESTS_2 = [  # 20 pairs
    ("Wasserstoff", "Klimaschutz"),
    ("Solarenergie", "Nachhaltigkeit"),
    ("Windkraft", "Energieeffizienz"),
    ("Meeresschutz", "Biodiversitaet"),
    ("Stadtplanung", "Mobilitaet"),
    ("Landwirtschaft", "Ernaehrung"),
    ("Digitalisierung", "Bildung"),
    ("Gesundheit", "Ungleichheit"),
    ("Kreislaufwirtschaft", "Abfall"),
    ("Batterien", "Innovation"),
    ("Tierschutz", "Regenwald"),
    ("Fluechtlinge", "Menschenrechte"),
    ("Gruene Staedte", "Infrastruktur"),
    ("Fahrrad", "Tourismus"),
    ("Konsum", "Produktion"),
    ("Gender", "Inklusion"),
    ("Trinkwasser", "Sanitaer"),
    ("Elektromobilitaet", "Technologie"),
    ("Umwelt", "Gerechtigkeit"),
    ("Permakultur", "Handel"),
]

INTERESTS_3 = [  # 20 triples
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

def ask_ai(msg, idx):
    sid = f"ib_{idx}_{int(time.time())}"
    url = f"{BASE}?session_id={sid}&message={quote(msg, safe='')}"
    r = subprocess.run(["curl", "-sN", "--max-time", "35", url],
                       capture_output=True, text=True, timeout=40)
    parts = []
    for e in re.findall(r'data: ({.*?})', r.stdout):
        try: d = json.loads(e)
        except: continue
        if "content" in d: parts.append(d["content"])
    return "".join(parts).strip()

def rate_quality(q, answer, idx):
    """Bewerte ob die Antwort zum Interesse Module gefunden hat."""
    if len(answer) < 10:
        return 0, "Keine Antwort"
    lo = answer.lower()
    has_modules = bool(re.search(r'[-•*]\s+\*\*', answer))
    has_ECTS = "ects" in lo or "ects" in answer
    has_rueckfrage = any(p in lo for p in ["suchst du", "meinst du", "interessiert dich", "soll ich"])
    has_broadened = any(p in lo for p in ["breiter", "allgemeiner", "ähnliche", "related"])

    # Grundwertung
    if has_rueckfrage:
        return 3, "Rückfrage statt Ergebnisse"
    if has_modules and not has_rueckfrage:
        if has_ECTS:
            return 10, "Module mit ECTS gefunden"
        return 8, "Module gefunden (ohne ECTS)"
    if has_broadened and has_modules:
        return 7, "Verbreitert, Module gefunden"
    if "keine module" in lo or "nichts gefunden" in lo or "keine passenden" in lo:
        return 2, "Nichts gefunden"
    if "[OPTIONS]" in answer and not has_modules:
        return 4, "Nur OPTIONS, keine Module"
    if len(answer) > 50:
        return 6, "Textuelle Antwort (keine klaren Module)"
    return 5, "Unklar"

# ── RUN BENCHMARK ──
all_questions = []
for i, interest in enumerate(INTERESTS_1):
    q = f"Ich interessiere mich fuer {interest}. Welche Module gibt es dazu?"
    all_questions.append((q, interest, 1, i+1))

for i, (a, b) in enumerate(INTERESTS_2):
    q = f"Ich interessiere mich fuer {a} und {b}. Welche Module passen?"
    all_questions.append((q, f"{a}, {b}", 2, 60+i+1))

for i, (a, b, c) in enumerate(INTERESTS_3):
    q = f"Ich interessiere mich fuer {a}, {b} und {c}. Was gibt es fuer Module?"
    all_questions.append((q, f"{a}, {b}, {c}", 3, 80+i+1))

print(f"Starte Benchmark mit {len(all_questions)} Fragen...\n")
results = []
t0 = time.time()

for idx, (q, interests, cat, nr) in enumerate(all_questions):
    answer = ask_ai(q, nr)
    score, reason = rate_quality(q, answer, nr)
    results.append({
        "nr": nr, "interests": interests, "cat": cat,
        "question": q, "answer": answer[:500],
        "score": score, "reason": reason, "ans_len": len(answer)
    })
    elapsed = time.time() - t0
    eta = (elapsed / (idx+1)) * (len(all_questions) - idx - 1) if idx > 0 else 0
    sys.stdout.write(f"\r  [{nr:3d}/100] Q={score:2d} ({reason:30s})  ETA:{eta:4.0f}s  ")
    sys.stdout.flush()

print(f"\n\nZeit: {time.time()-t0:.0f}s")

# ── STATISTICS ──
by_cat = {1: [], 2: [], 3: []}
for r in results:
    by_cat[r["cat"]].append(r["score"])

print("\n=== ERGEBNIS ===")
for cat, label in [(1, "1 Interesse"), (2, "2 Interessen"), (3, "3 Interessen")]:
    scores = by_cat[cat]
    avg = sum(scores)/len(scores) if scores else 0
    print(f"  {label:15s}: {avg:5.1f} ({len(scores)} Fragen)")

overall = sum(r["score"] for r in results) / len(results)
print(f"  {'GESAMT':15s}: {overall:5.1f} (100 Fragen)")

# Save
json.dump(results, open(LOGFILE, "w", encoding="utf-8"), ensure_ascii=False, indent=2)
print(f"\nGespeichert: {LOGFILE}")
