#!/usr/bin/env python3
"""Resume interest benchmark from question 69."""
import subprocess, json, re, time, sys
from urllib.parse import quote

BASE = "http://localhost:8080/local/ai_system/sse_endpoint.php"
LOGFILE = "/mnt/c/Users/Noah/Desktop/cc-lernpfadgenerator/tests/benchmark_logs/interest_bench.json"

INTERESTS_2 = [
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

# Also need the remaining single-interests (60-68 already done, now 69-80 for triples, 81-100 for pairs)
all_questions = []

# 14 pairs (questions 61-74)
for i, (a, b) in enumerate(INTERESTS_2):
    q = f"Ich interessiere mich fuer {a} und {b}. Welche Module passen?"
    all_questions.append((q, f"{a}, {b}", 2, 69+i))

# 20 triples (questions 81-100)
for i, (a, b, c) in enumerate(INTERESTS_3):
    q = f"Ich interessiere mich fuer {a}, {b} und {c}. Was gibt es fuer Module?"
    all_questions.append((q, f"{a}, {b}, {c}", 3, 82+i))

print(f"Resume: {len(all_questions)} Fragen (69-100)\n")

for q, interests, cat, nr in all_questions:
    sid = f"ib_{nr}"
    url = f"{BASE}?session_id={sid}&message={quote(q, safe='')}"
    r = subprocess.run(["curl", "-sN", "--max-time", "25", url],
                       capture_output=True, text=True, timeout=30)
    parts = []
    for e in re.findall(r'data: ({.*?})', r.stdout):
        try: d = json.loads(e)
        except: continue
        if "content" in d: parts.append(d["content"])
    answer = "".join(parts).strip()
    lo = answer.lower()
    has_mod = bool(re.search(r'[-•*]\s+\*\*', answer))
    has_ects = "ects" in lo
    has_rf = any(p in lo for p in ["suchst du", "meinst du", "interessiert dich"])
    sc = 10 if has_mod and has_ects else 8 if has_mod else 3 if has_rf else 5 if len(answer)>20 else 2
    
    sys.stdout.write(f"\r  [{nr:3d}] Q={sc} {len(answer):4d}c  {interests[:50]}\n")
    sys.stdout.flush()

print("\nFertig. Merge mit interest_bench.json von Hand.")