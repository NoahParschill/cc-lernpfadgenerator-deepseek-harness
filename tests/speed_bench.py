#!/usr/bin/env python3
"""Speed-Optimierungs-Benchmark: 3 Runs mit je 15 rotierten Fragen.
Vergleicht Vorher/Nachher-Zeiten bei gleicher Qualitaet.
"""
import subprocess, json, time, re, os, random
from urllib.parse import quote

BASE_URL = "http://localhost:8080/local/ai_system/sse_endpoint.php"
QFILE = os.path.join(os.path.dirname(__file__), "benchmark_50_fragen.txt")
LOG = os.path.join(os.path.dirname(__file__), "benchmark_logs", "speed_test.json")
TIMEOUT = 120
RUNS = 3
QS_PER_RUN = 15

def load_qs():
    return [(int(m.group(1)), m.group(2).strip())
            for m in re.finditer(r"^(\d+)\|(.+)$", open(QFILE, encoding="utf-8").read(), re.MULTILINE)]

def test_batch(qs, run_id):
    """Paralleler Test eines Batches."""
    results = []
    for idx, question in qs:
        sid = f"speed_{run_id}_{idx}_{int(time.time())}"
        url = f"{BASE_URL}?session_id={sid}&message={quote(question, safe='')}"
        t0 = time.time()
        r = {"idx": idx, "run": run_id, "question": question,
             "status": "OK", "content": "", "error": "", "time_ms": 0}
        try:
            p = subprocess.run(["curl", "-sN", "--max-time", str(TIMEOUT), url],
                             capture_output=True, text=True, timeout=TIMEOUT+10)
            r["time_ms"] = round((time.time()-t0)*1000)
            parts = []
            for evt in re.findall(r"data: ({.*?})", p.stdout):
                try: d = json.loads(evt)
                except: continue
                if "error" in d: r["status"] = "API_ERROR"; r["error"] = d["error"]
                if "content" in d: parts.append(d["content"])
            r["content"] = "".join(parts)
            if not r["content"].strip(): r["status"] = "EMPTY"
        except subprocess.TimeoutExpired:
            r["time_ms"] = round((time.time()-t0)*1000); r["status"] = "TIMEOUT"
        except Exception as e:
            r["time_ms"] = round((time.time()-t0)*1000); r["status"] = "EXC"; r["error"] = str(e)
        results.append(r)
        print(f"  [{r['idx']:2d}] {r['status']:8s} {r['time_ms']:5d}ms {len(r.get('content','')):4d}c", flush=True)
    return results

def rate(r):
    c, e, s, ms = r.get("content",""), r.get("error",""), r.get("status","OK"), r.get("time_ms",99999)
    sec = ms/1000
    spd = 10 if sec<3 else 8 if sec<5 else 6 if sec<10 else 4 if sec<20 else 2 if sec<30 else 1
    if "quota" in e.lower(): return spd,0
    if s in ("API_ERROR","TIMEOUT","EXC"): return spd,1
    if s=="EMPTY" or len(c)<10: return spd,2
    q,lo=5,c.lower()
    if len(c)>100: q+=1
    if "**" in c or "- " in c: q+=1
    if "ects" in lo: q+=1
    if "[OPTIONS]" in c: q+=1
    if "[TOOL_CALLS]" in c: q-=2
    if "entschuldigung, ich konnte keine" in lo: q=min(q,3)
    if any(p in lo for p in ["keine daten","liegen mir keine","nicht bekannt","keine information","nicht gefunden"]):
        if len(c)>80: q=max(q,7)
    return spd,max(0,min(10,q))

all_qs = load_qs()
random.seed(42)
all_results = []
total_start = time.time()

for run in range(1, RUNS+1):
    # Rotiere: andere Startposition pro Run
    offset = (run-1) * 5
    sample = (all_qs[offset:] + all_qs[:offset])[:QS_PER_RUN]
    random.shuffle(sample)
    
    print(f"\n{'='*50}")
    print(f"  Run {run}/{RUNS}: {QS_PER_RUN} Fragen (Start-Offset={offset})")
    print(f"{'='*50}")
    
    r0 = time.time()
    mr = test_batch(sample, run)
    all_results.extend(mr)
    
    ql=[rate(r)[1] for r in mr]; sl=[rate(r)[0] for r in mr]
    ml=[r["time_ms"] for r in mr]; ok=sum(1 for r in mr if rate(r)[1]>=5)
    print(f"  → Run {run}: Q={sum(ql)/len(ql):.1f} S={sum(sl)/len(sl):.1f} "
          f"avg={sum(ml)/len(ml):.0f}ms OK={ok}/{len(mr)} Zeit={time.time()-r0:.0f}s")

# Vergleich: alte Benchmark-Daten (gpt-5.4-mini vor Optimierung)
old_data = []
for fname in sorted(os.listdir(os.path.join(os.path.dirname(__file__), "benchmark_logs"))):
    if "gpt-5_4-mini_batch" in fname:
        old_data.extend(json.load(open(os.path.join(os.path.dirname(__file__), "benchmark_logs", fname), encoding="utf-8")))

# Nur Fragen die in den neuen Runs vorkamen
tested_idxs = set(r["idx"] for r in all_results)
old_matching = [r for r in old_data if r["idx"] in tested_idxs]

old_ml = [r["time_ms"] for r in old_matching]
old_ql = [rate(r)[1] for r in old_matching]
old_sl = [rate(r)[0] for r in old_matching]

new_ml = [r["time_ms"] for r in all_results]
new_ql = [rate(r)[1] for r in all_results]
new_sl = [rate(r)[0] for r in all_results]

old_avg = sum(old_ml)/len(old_ml) if old_ml else 0
new_avg = sum(new_ml)/len(new_ml) if new_ml else 0
improvement = (1 - new_avg/old_avg)*100 if old_avg else 0

print(f"\n{'='*60}")
print(f"  VORHER vs NACHHER (gpt-5.4-mini)")
print(f"{'='*60}")
print(f"  {'Metrik':<20s} | {'Vorher':>10s} | {'Nachher':>10s} | {'Delta':>10s}")
print(f"  {'-'*20}-+-{'-'*10}-+-{'-'*10}-+-{'-'*10}")
print(f"  {'Avg Zeit':<20s} | {old_avg:10.0f}ms | {new_avg:10.0f}ms | {improvement:+9.1f}%")
print(f"  {'Qualitaet':<20s} | {sum(old_ql)/len(old_ql):10.1f} | {sum(new_ql)/len(new_ql):10.1f} | {sum(new_ql)/len(new_ql)-sum(old_ql)/len(old_ql):+9.1f}")
print(f"  {'Fragen':<20s} | {len(old_matching):10d} | {len(all_results):10d} |")
print(f"  {'OK-Rate':<20s} | {sum(1 for r in old_matching if rate(r)[1]>=5)/len(old_matching)*100:9.0f}% | {sum(1 for r in all_results if rate(r)[1]>=5)/len(all_results)*100:9.0f}% |")

if improvement >= 35:
    print(f"\n  ✅ ZIEL ERREICHT: {improvement:.0f}% schneller!")
elif improvement >= 20:
    print(f"\n  ⚠️ Teil-Erfolg: {improvement:.0f}%, Ziel 35%")
else:
    print(f"\n  ❌ Ziel verfehlt: {improvement:.0f}% (Ziel: 35%)")

with open(LOG, "w", encoding="utf-8") as f:
    json.dump({"vorher": old_matching, "nachher": all_results, "improvement_pct": improvement}, f, ensure_ascii=False, indent=2)
