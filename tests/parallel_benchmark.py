#!/usr/bin/env python3
"""Paralleler Benchmark-Runner: Teilt 50 Fragen auf 5 Worker auf (je 10 Fragen).
Jeder Worker testet EIN Modell auf 10 Fragen. Alle parallel.
"""
import subprocess, json, time, re, os, sys
from urllib.parse import quote
from concurrent.futures import ThreadPoolExecutor, as_completed

BASE_URL = "http://localhost:8080/local/ai_system/sse_endpoint.php"
QUESTIONS_FILE = os.path.join(os.path.dirname(__file__), "benchmark_50_fragen.txt")
LOG_DIR = os.path.join(os.path.dirname(__file__), "benchmark_logs")
TIMEOUT = 180

DEEPSEEK = {
    "api_key": "REDACTED_DEEPSEEKHARNESS",
    "base_url": "https://api.deepseek.com/v1",
}

# Alle zu testenden Modelle
MODELS = [
    # DeepSeek
    ("deepseek-v4-flash", "deepseek", DEEPSEEK["api_key"], DEEPSEEK["base_url"]),
    ("deepseek-v4-pro", "deepseek", DEEPSEEK["api_key"], DEEPSEEK["base_url"]),
    # kiconnect (falls quota noch da)
    ("gpt-5.4-mini", "kiconnect", "", ""),
    ("gpt-5.5", "kiconnect", "", ""),
    ("mistral-small-4-119b-2603", "kiconnect", "", ""),
]

WORKERS = 5  # parallele Worker


def load_questions():
    content = open(QUESTIONS_FILE, encoding="utf-8").read()
    return [(int(m.group(1)), m.group(2).strip())
            for m in re.finditer(r"^(\d+)\|(.+)$", content, re.MULTILINE)]


def test_batch(model, provider, api_key, base_url, questions):
    """Test a batch of questions with one model. Returns list of results."""
    results = []
    provider_str = f"&provider={provider}" if provider else ""
    api_key_str = f"&api_key={quote(api_key, safe='')}" if api_key else ""
    base_url_str = f"&base_url={quote(base_url, safe='')}" if base_url else ""

    for idx, question in questions:
        session_id = f"p_{model.replace('.','_')}_{idx}_{int(time.time())}"
        url = (f"{BASE_URL}?session_id={session_id}"
               f"&message={quote(question, safe='')}"
               f"&model={quote(model, safe='')}"
               f"{provider_str}{api_key_str}{base_url_str}")

        start = time.time()
        result = {"idx": idx, "model": model, "question": question,
                  "status": "OK", "content": "", "error": "", "time_ms": 0}
        try:
            r = subprocess.run(["curl", "-sN", "--max-time", str(TIMEOUT), url],
                             capture_output=True, text=True, timeout=TIMEOUT + 10)
            result["time_ms"] = round((time.time() - start) * 1000)
            parts = []
            for evt in re.findall(r"data: ({.*?})", r.stdout):
                try:
                    d = json.loads(evt)
                except:
                    continue
                if "error" in d:
                    result["status"] = "API_ERROR"
                    result["error"] = d["error"]
                if "content" in d:
                    parts.append(d["content"])
            result["content"] = "".join(parts)
            result["content_len"] = len(result["content"])
            if not result["content"].strip():
                result["status"] = "EMPTY"
        except subprocess.TimeoutExpired:
            result["time_ms"] = round((time.time() - start) * 1000)
            result["status"] = "TIMEOUT"
        except Exception as e:
            result["time_ms"] = round((time.time() - start) * 1000)
            result["status"] = "EXCEPTION"
            result["error"] = str(e)

        results.append(result)
        print(f"  [{idx:2d}] {'OK' if result['status']=='OK' else result['status']} "
              f"({result['time_ms']}ms, {result['content_len']}c)", flush=True)

    return results


def rate(result):
    c = result.get("content", "")
    e = result.get("error", "")
    s = result.get("status", "OK")
    ms = result.get("time_ms", 99999)
    sec = ms / 1000
    spd = 10 if sec < 3 else 8 if sec < 5 else 6 if sec < 10 else 4 if sec < 20 else 2 if sec < 30 else 1
    if s == "API_ERROR":
        return spd, 0 if "quota" in e.lower() else 1
    if s in ("TIMEOUT", "EXCEPTION"):
        return spd, 1
    if s == "EMPTY" or len(c) < 10:
        return spd, 2
    q = 5
    lo = c.lower()
    if len(c) > 100: q += 1
    if "**" in c or "- " in c: q += 1
    if "ects" in lo: q += 1
    if "[OPTIONS]" in c: q += 1
    if "[TOOL_CALLS]" in c: q -= 2
    if "entschuldigung, ich konnte keine" in lo: q = min(q, 3)
    honest = any(p in lo for p in ["keine daten", "liegen mir keine", "nicht bekannt",
                  "habe ich keine information", "nicht gefunden", "kein passendes modul"])
    if honest and len(c) > 80: q = max(q, 7)
    return spd, max(0, min(10, q))


def main():
    all_qs = load_questions()
    print(f"⚡ Parallel-Benchmark: {len(all_qs)} Fragen, {WORKERS} Worker")
    print(f"   Modelle: {len(MODELS)} ({', '.join(m[0] for m in MODELS)})")
    total_start = time.time()

    all_results = []

    for model, provider, api_key, base_url in MODELS:
        print(f"\n{'='*60}")
        print(f"  {model} ({provider}) — 50 Fragen, {WORKERS} parallel")
        print(f"{'='*60}")

        batches = []
        for i in range(0, len(all_qs), len(all_qs) // WORKERS):
            batch = all_qs[i:i + len(all_qs) // WORKERS]
            if batch:
                batches.append(batch)

        model_start = time.time()
        model_results = []
        with ThreadPoolExecutor(max_workers=WORKERS) as ex:
            futures = {ex.submit(test_batch, model, provider, api_key, base_url, b): i
                      for i, b in enumerate(batches)}
            for fut in as_completed(futures):
                model_results.extend(fut.result())

        model_results.sort(key=lambda r: r["idx"])
        all_results.extend(model_results)

        qs = []; ss = []
        for r in model_results:
            s, q = rate(r)
            ss.append(s); qs.append(q)
        avg_q = sum(qs) / len(qs) if qs else 0
        avg_s = sum(ss) / len(ss) if ss else 0
        elapsed = time.time() - model_start
        print(f"  → {model}: Q={avg_q:.1f}  S={avg_s:.1f}  Zeit={elapsed:.0f}s")

        # Save per model
        fname = model.replace(".", "_") + "_parallel.json"
        with open(os.path.join(LOG_DIR, fname), "w", encoding="utf-8") as f:
            json.dump(model_results, f, ensure_ascii=False, indent=2)

    total_elapsed = time.time() - total_start
    print(f"\n{'='*60}")
    print(f"  ALLE MODELLE DURCH — Gesamtzeit: {total_elapsed:.0f}s")
    print(f"  Ergebnisse: {LOG_DIR}/")
    print(f"{'='*60}")

    # Final comparison
    print(f"\n{'Model':<32s} | {'Q':>5s} | {'S':>5s} | {'Avg ms':>7s} | Fragen")
    print("-" * 60)
    for model, _, _, _ in MODELS:
        fname = model.replace(".", "_") + "_parallel.json"
        path = os.path.join(LOG_DIR, fname)
        if os.path.exists(path):
            data = json.load(open(path, encoding="utf-8"))
            qs = []; ss = []; mss = []
            for r in data:
                s, q = rate(r)
                ss.append(s); qs.append(q); mss.append(r["time_ms"])
            print(f"{model:<32s} | {sum(qs)/len(qs):5.1f} | {sum(ss)/len(ss):5.1f} | {sum(mss)/len(mss):7.0f} | {len(data)}")
        else:
            print(f"{model:<32s} | {'--':>5s} | {'--':>5s} | {'--':>7s} | 0")


if __name__ == "__main__":
    main()
