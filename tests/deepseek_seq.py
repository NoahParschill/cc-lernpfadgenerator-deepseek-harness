#!/usr/bin/env python3
"""DeepSeek sequentiell: 50 Fragen, deepseek-v4-flash + deepseek-v4-pro"""
import subprocess, json, time, re, os
from urllib.parse import quote

BASE_URL = "http://localhost:8080/local/ai_system/sse_endpoint.php"
QUESTIONS_FILE = os.path.join(os.path.dirname(__file__), "benchmark_50_fragen.txt")
LOG_DIR = os.path.join(os.path.dirname(__file__), "benchmark_logs")
TIMEOUT = 180

# Read key from parallel_benchmark.py
import re as _re
with open(os.path.join(os.path.dirname(__file__), "parallel_benchmark.py")) as f:
    _m = _re.search(r'"api_key":\s*"(sk-[^"]+)"', f.read())
    DEEPSEEK_KEY = _m.group(1) if _m else "MISSING"

DEEPSEEK_BASE = "https://api.deepseek.com/v1"
MODELS = ["deepseek-v4-flash", "deepseek-v4-pro"]


def load_questions():
    return [(int(m.group(1)), m.group(2).strip())
            for m in re.finditer(r"^(\d+)\|(.+)$", open(QUESTIONS_FILE, encoding="utf-8").read(), re.MULTILINE)]


def test(idx, question, model):
    sid = f"dsseq_{idx}_{int(time.time())}"
    url = (f"{BASE_URL}?session_id={sid}"
           f"&message={quote(question, safe='')}"
           f"&model={quote(model, safe='')}"
           f"&provider=deepseek"
           f"&api_key={quote(DEEPSEEK_KEY, safe='')}"
           f"&base_url={quote(DEEPSEEK_BASE, safe='')}")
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
    return r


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


qs = load_questions()
all_r = []
t0 = time.time()

for model in MODELS:
    print(f"\n{'='*60}\n  {model} — 50 Fragen\n{'='*60}")
    mr = []
    m0 = time.time()
    for idx, q in qs:
        r = test(idx, q, model)
        mr.append(r); all_r.append(r)
        s,qs_ = rate(r)
        print(f"  [{idx:2d}] {'OK' if qs_>=5 else 'XX'} Q={qs_} S={s} {r['time_ms']}ms {r['content_len']}c", flush=True)
    ql = [rate(r)[1] for r in mr]; sl = [rate(r)[0] for r in mr]; ml = [r["time_ms"] for r in mr]
    print(f"  → {model}: Q={sum(ql)/len(ql):.1f} S={sum(sl)/len(sl):.1f} avg={sum(ml)/len(ml):.0f}ms Zeit={time.time()-m0:.0f}s")
    with open(f"{LOG_DIR}/{model.replace('.','_')}_deepseek_seq.json","w",encoding="utf-8") as f:
        json.dump(mr, f, ensure_ascii=False, indent=2)

# Vergleich mit vorherigen Ergebnissen
print(f"\n{'='*70}")
print(f"  FINALER VERGLEICH")
print(f"{'='*70}")
print(f"  {'Modell':<32s} | {'Q':>5s} | {'S':>5s} | {'Avg':>7s} | {'OK':>4s}")
print(f"  {'-'*32}-+-{'-'*5}-+-{'-'*5}-+-{'-'*7}-+-{'-'*4}")

# DeepSeek aktuell
for model in MODELS:
    entries = [r for r in all_r if r["model"]==model]
    ql=[rate(r)[1] for r in entries]; sl=[rate(r)[0] for r in entries]
    ml=[r["time_ms"] for r in entries]; ok=sum(1 for r in entries if rate(r)[1]>=5)
    print(f"  {model:<32s} | {sum(ql)/len(ql):5.1f} | {sum(sl)/len(sl):5.1f} | {sum(ml)/len(ml):7.0f} | {ok:4d}")

# Fruehere (aus logfiles, nur Frage 1-31)
for fname in ["gpt-5_4-mini_batch01.json","gpt-5_4-mini_batch11.json","gpt-5_4-mini_batch21.json",
              "gpt-5_5_batch01.json","gpt-5_5_batch11.json","gpt-5_5_batch21.json",
              "mistral-small-4-119b-2603_batch01.json","mistral-small-4-119b-2603_batch11.json","mistral-small-4-119b-2603_batch21.json"]:
    path = f"{LOG_DIR}/{fname}"
    if os.path.exists(path):
        data = json.load(open(path, encoding="utf-8"))
        model = data[0]["model"]
        entries = [r for r in data if r["idx"]<=31]
        ql=[rate(r)[1] for r in entries]; sl=[rate(r)[0] for r in entries]
        ml=[r["time_ms"] for r in entries]; ok=sum(1 for r in entries if rate(r)[1]>=5)
        print(f"  {model:<32s} | {sum(ql)/len(ql):5.1f} | {sum(sl)/len(sl):5.1f} | {sum(ml)/len(ml):7.0f} | {ok:4d}")

print(f"\n  Gesamtzeit: {time.time()-t0:.0f}s")
