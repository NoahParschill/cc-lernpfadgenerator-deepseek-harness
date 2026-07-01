#!/usr/bin/env python3
"""DeepSeek parallel: 5 Worker, 10 Fragen je, beide Modelle gleichzeitig"""
import subprocess, json, time, re, os
from urllib.parse import quote
from concurrent.futures import ThreadPoolExecutor, as_completed

BASE_URL = "http://localhost:8080/local/ai_system/sse_endpoint.php"
QUESTIONS_FILE = os.path.join(os.path.dirname(__file__), "benchmark_50_fragen.txt")
LOG_DIR = os.path.join(os.path.dirname(__file__), "benchmark_logs")
TIMEOUT = 180
WORKERS = 5

import re as _re
with open(os.path.join(os.path.dirname(__file__), "parallel_benchmark.py")) as f:
    _m = _re.search(r'"api_key":\s*"(sk-[^"]+)"', f.read())
    DS_KEY = _m.group(1)
DS_BASE = "https://api.deepseek.com/v1"

MODELS = [("deepseek-v4-flash","deepseek",DS_KEY,DS_BASE),
          ("deepseek-v4-pro","deepseek",DS_KEY,DS_BASE)]

def load_qs():
    return [(int(m.group(1)), m.group(2).strip())
            for m in re.finditer(r"^(\d+)\|(.+)$", open(QUESTIONS_FILE, encoding="utf-8").read(), re.MULTILINE)]

def test_batch(model, provider, key, base, questions):
    results = []
    for idx, question in questions:
        sid = f"dsp_{model}_{idx}_{int(time.time())}"
        url = (f"{BASE_URL}?session_id={sid}"
               f"&message={quote(question, safe='')}"
               f"&model={quote(model, safe='')}"
               f"&provider={provider}"
               f"&api_key={quote(key, safe='')}"
               f"&base_url={quote(base, safe='')}")
        t0 = time.time()
        r = {"idx": idx, "model": model, "question": question,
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
        s = r["status"]; ms = r["time_ms"]; cl = len(r.get("content",""))
        print(f"  [{r['idx']:2d}] {s:8s} {ms:5d}ms {cl:4d}c", flush=True)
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

qs = load_qs()
all_r = []
t0 = time.time()

for model, prov, key, base in MODELS:
    print(f"\n{'='*50}\n  {model} — 50 Fragen, {WORKERS} parallel\n{'='*50}")
    batches = [qs[i::WORKERS] for i in range(WORKERS)]
    m0 = time.time()
    mr = []
    with ThreadPoolExecutor(max_workers=WORKERS) as ex:
        futures = {ex.submit(test_batch, model, prov, key, base, b): i for i, b in enumerate(batches)}
        for fut in as_completed(futures):
            mr.extend(fut.result())
    mr.sort(key=lambda r: r["idx"])
    all_r.extend(mr)
    ql=[rate(r)[1] for r in mr]; sl=[rate(r)[0] for r in mr]; ml=[r["time_ms"] for r in mr]
    ok=sum(1 for r in mr if rate(r)[1]>=5)
    print(f"  → {model}: Q={sum(ql)/len(ql):.1f} S={sum(sl)/len(sl):.1f} "
          f"avg={sum(ml)/len(ml):.0f}ms OK={ok}/{len(mr)} Zeit={time.time()-m0:.0f}s")
    with open(f"{LOG_DIR}/{model.replace('.','_')}_deepseek_par.json","w",encoding="utf-8") as f:
        json.dump(mr, f, ensure_ascii=False, indent=2)

print(f"\nGesamtzeit: {time.time()-t0:.0f}s")
