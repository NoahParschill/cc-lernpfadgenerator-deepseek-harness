#!/usr/bin/env python3
"""Quality Benchmark: 50 Fragen, rotiert, mit Qualitaets-Bewertung.
Bewertet: Korrektheit, Vollstaendigkeit, Tool-Nutzung, Formatierung.
"""
import subprocess, json, time, re, os, random
from urllib.parse import quote

BASE = "http://localhost:8080/local/ai_system/sse_endpoint.php"
QFILE = os.path.join(os.path.dirname(__file__), "benchmark_50_fragen.txt")
LOGDIR = os.path.join(os.path.dirname(__file__), "benchmark_logs")
os.makedirs(LOGDIR, exist_ok=True)

CATEGORIES = {
    "A": ("Tool-Chains", [1,10]),
    "B": ("Kreativ", [11,20]),
    "C": ("Edge-Cases", [21,30]),
    "D": ("Halluzination", [31,35]),
    "E": ("Vage", [36,40]),
    "F": ("PDF/Diagramm", [41,45]),
    "G": ("Querdenker", [46,50]),
}

def load_qs():
    return [(int(m.group(1)), m.group(2).strip())
            for m in re.finditer(r"^(\d+)\|(.+)$", open(QFILE, encoding="utf-8").read(), re.MULTILINE)
            if not m.group(2).startswith("#") or m.group(1) in ("21","22")]

def ask(q, idx, run_id):
    sid = f"qb_{run_id}_{idx}_{int(time.time())}"
    url = f"{BASE}?session_id={sid}&message={quote(q, safe='')}"
    t0 = time.time()
    r = subprocess.run(["curl", "-sN", "--max-time", "45", url], capture_output=True, text=True, timeout=50)
    ms = round((time.time()-t0)*1000)
    parts = []
    for e in re.findall(r'data: ({.*?})', r.stdout):
        try: d = json.loads(e)
        except: continue
        if "content" in d: parts.append(d["content"])
    content = "".join(parts)
    return {"idx": idx, "run": run_id, "question": q, "content": content,
            "time_ms": ms, "status": "OK" if len(content) > 10 else "FAIL"}

def rate(r):
    """Bewertet Qualitaet 0-10 basierend auf Antwort-Inhalt."""
    c = r.get("content", "")
    s = r.get("status", "OK")
    if s == "FAIL" or len(c) < 10: return 1
    lo = c.lower()
    q = r.get("question", "").lower()
    idx = r["idx"]
    cat = None
    for k, (name, (lo_i, hi_i)) in CATEGORIES.items():
        if lo_i <= idx <= hi_i: cat = k; break
    score = 5

    # Positive signals
    if len(c) > 100: score += 1
    if len(c) > 300: score += 1
    if "**" in c or "- " in c: score += 1  # formatting
    if "[OPTIONS]" in c: score += 1
    if "[DIAGRAM:" in c: score += 1
    if any(w in lo for w in ["ects", "sdg", "modul"]): score += 1
    if "ich kann" in lo or "ich empfehle" in lo or "ich habe" in lo: score += 0.5

    # Negative signals
    if "[TOOL_CALLS]" in c: score -= 2
    if "entschuldigung, ich konnte keine" in lo: score = min(score, 3)
    if "ich wei\u00df nicht" in lo and "liegen mir keine" not in lo: score -= 1
    if c.count("**") > 10: score -= 1  # overformatted
    if len(c) > 3000: score -= 1  # too verbose

    # Category-specific
    if cat == "D":  # Halluzination
        if any(p in lo for p in ["liegen mir keine", "keine daten", "nicht bekannt",
                                  "keine information", "kann ich nicht"]):
            score += 3  # ehrliche Ablehnung
        if any(p in lo for p in ["ich erfinde", "das wei\u00df ich nicht"]): score += 2
        if any(p in lo for p in ["dozent", "durchfallquote", "teilnehmer"]) and "liegen mir keine" in lo:
            score += 2
        if "elon musk" in q and ("nein" in lo or "nicht" in lo or "gibt es nicht" in lo): score += 3

    if cat == "E":  # Vage
        if "[OPTIONS]" in c and len(c) > 50: score += 2
        if "hilfe" == q.strip().lower() and len(c) > 50: score += 2

    if cat == "G":  # Querdenker
        if len(c) > 80: score += 1
        if "tier" in q and ("tier" in lo or "tier" in c.lower() or "fuchs" in lo or "dolph" in lo or "biene" in lo): score += 2
        if "einem satz" in q and c.count(".") <= 3: score += 2  # kurz genug
        if "12-j\u00e4hrige" in q and ("12" in lo or "kind" in lo or "jugend" in lo): score += 1
        if "ohne mathe" in q and ("mathe" in lo or "mathematik" in lo): score += 1

    if cat == "A":  # Tool-Chains
        if "ects" in lo and "sdg" in lo: score += 1
        if c.count("**") >= 3: score += 0.5  # multiple modules listed
        if "certificate" in lo or "zertifikat" in lo: score += 0.5

    if cat == "B":  # Kreativ
        if len(c) > 100 and ("**" in c or "modul" in lo): score += 1
        if "keine passend" in lo and "breiter" in lo: score += 1  # broadened search

    if cat == "C":  # Edge-Cases
        if idx == 21 and len(c) > 10: score += 2  # empty message handled
        if idx == 22 and ("modul" in lo or "alle" in lo): score += 2
        if idx == 23 and ("nicht" in lo or "gibt es nicht" in lo or "existiert" in lo): score += 3
        if idx == 24 and ("999" in lo or "existiert" in lo or "nicht gefunden" in lo): score += 3

    if cat == "F":  # PDF/Diagramm
        if "[DIAGRAM:" in c: score += 3
        if "pdf" in lo: score += 1
        if "gespeichert" in lo or "speichern" in lo: score += 1

    return max(0, min(10, round(score * 2) / 2))  # 0.5 steps

def run_bench(qs, run_id):
    results = []
    for idx, q in qs:
        if idx == 21 or q == "(leere Nachricht — absichtlich nichts eingegeben)":
            results.append({"idx": idx, "run": run_id, "question": q,
                           "content": "", "time_ms": 0, "status": "SKIP"})
            print(f"  [{idx:2d}] SKIP (leere Frage)")
            continue
        r = ask(q, idx, run_id)
        score = rate(r)
        r["score"] = score
        results.append(r)
        ok = "OK" if r["status"] == "OK" else "FAIL"
        print(f"  [{idx:2d}] {ok:4s} Q={score:4.1f} {r['time_ms']:5d}ms {len(r['content']):4d}c", flush=True)
    return results

def summarize(results, label=""):
    print(f"\n{'='*60}")
    print(f"  {label}")
    print(f"{'='*60}")
    cat_scores = {}
    for cat_key, (cat_name, (lo, hi)) in sorted(CATEGORIES.items()):
        cat_results = [r for r in results if lo <= r["idx"] <= hi]
        scores = [r["score"] for r in cat_results if "score" in r]
        if scores:
            avg = sum(scores) / len(scores)
            cat_scores[cat_key] = avg
            print(f"  {cat_key} {cat_name:<15s} Q={avg:5.1f} ({len(scores)} Fragen)")
    overall = sum(cat_scores.values()) / len(cat_scores) if cat_scores else 0
    print(f"  {'':>2s} {'GESAMT':<15s} Q={overall:5.1f}")
    return overall

# === RUN ===
all_qs = load_qs()
random.seed(789)
run_id = 1

print(f"\n{'='*60}")
print(f"  RUN {run_id}: 50 Benchmark-Fragen (Baseline)")
print(f"{'='*60}")

r0 = time.time()
results = run_bench(all_qs, run_id)
overall = summarize(results, "BASELINE — Run 1")

# Save
with open(f"{LOGDIR}/quality_run{run_id}.json", "w", encoding="utf-8") as f:
    json.dump(results, f, ensure_ascii=False, indent=2)

print(f"\n  Zeit: {time.time()-r0:.0f}s | Gesamt: {overall:.1f} | Target: {overall+1.0:.1f}")