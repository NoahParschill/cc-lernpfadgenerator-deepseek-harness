#!/usr/bin/env python3
"""DeepSeek Benchmark: 50 Fragen mit deepseek-v4-flash + deepseek-v4-pro.
Vergleich mit allen bisherigen Modellen am Ende.
"""
import subprocess, json, time, re, os
from urllib.parse import quote
from datetime import datetime

BASE_URL = "http://localhost:8080/local/ai_system/sse_endpoint.php"
QUESTIONS_FILE = os.path.join(os.path.dirname(__file__), "benchmark_50_fragen.txt")
LOG_DIR = os.path.join(os.path.dirname(__file__), "benchmark_logs")
TIMEOUT = 180

DEEPSEEK_CONFIG = {
    "api_key": "REDACTED_DEEPSEEKHARNESS",
    "base_url": "https://api.deepseek.com/v1",
}

MODELS = ["deepseek-v4-flash", "deepseek-v4-pro"]


def extract_questions():
    content = open(QUESTIONS_FILE, encoding="utf-8").read()
    return [(int(m.group(1)), m.group(2).strip())
            for m in re.finditer(r"^(\d+)\|(.+)$", content, re.MULTILINE)]


def test_question(idx, question, model):
    session_id = f"ds_{idx}_{int(time.time())}"
    # URL-encode params with provider switch
    params = (
        f"session_id={session_id}"
        f"&message={quote(question, safe='')}"
        f"&model={quote(model, safe='')}"
        f"&provider=deepseek"
        f"&api_key={quote(DEEPSEEK_CONFIG['api_key'], safe='')}"
        f"&base_url={quote(DEEPSEEK_CONFIG['base_url'], safe='')}"
    )
    url = f"{BASE_URL}?{params}"

    start = time.time()
    result = {
        "idx": idx, "model": model, "question": question,
        "status": "OK", "content": "", "content_len": 0,
        "error": "", "time_ms": 0, "sse_events": 0,
        "has_diagram": False, "has_options": False,
    }

    try:
        proc = subprocess.run(
            ["curl", "-sN", "--max-time", str(TIMEOUT), url],
            capture_output=True, text=True, timeout=TIMEOUT + 10,
        )
        result["time_ms"] = round((time.time() - start) * 1000)
        events = re.findall(r"data: ({.*?})", proc.stdout)
        result["sse_events"] = len(events)
        content_parts = []
        for evt in events:
            try:
                evt = json.loads(evt)
            except json.JSONDecodeError:
                continue
            if "error" in evt:
                result["status"] = "API_ERROR"
                result["error"] = evt["error"]
            if "content" in evt:
                content_parts.append(evt["content"])
        full = "".join(content_parts)
        result["content"] = full
        result["content_len"] = len(full)
        result["has_diagram"] = "[DIAGRAM]" in full
        result["has_options"] = "[OPTIONS]" in full or "[SELECT:" in full
        if not full.strip():
            result["status"] = "EMPTY"
    except subprocess.TimeoutExpired:
        result["time_ms"] = round((time.time() - start) * 1000)
        result["status"] = "TIMEOUT"
    except Exception as e:
        result["time_ms"] = round((time.time() - start) * 1000)
        result["status"] = "EXCEPTION"
        result["error"] = str(e)

    return result


def rate(result):
    """Quality 0-10, Speed 0-10"""
    content = result.get("content", "")
    error = result.get("error", "")
    status = result.get("status", "OK")
    ms = result.get("time_ms", 99999)
    s = ms / 1000

    # Speed
    if s < 3: spd = 10
    elif s < 5: spd = 8
    elif s < 10: spd = 6
    elif s < 20: spd = 4
    elif s < 30: spd = 2
    else: spd = 1

    # Quality
    if status == "API_ERROR":
        return (spd, 0 if "quota" in error.lower() else 1), "API_ERROR"
    if status in ("TIMEOUT", "EXCEPTION"):
        return (spd, 1), status
    if status == "EMPTY" or len(content) < 10:
        return (spd, 2), "EMPTY"

    q = 5
    lower = content.lower()
    if len(content) > 100: q += 1
    if "**" in content or "- " in content: q += 1
    if "ects" in lower: q += 1
    if "[DIAGRAM]" in content: q += 1
    if "[OPTIONS]" in content: q += 1
    if "[TOOL_CALLS]" in content: q -= 2
    if "entschuldigung, ich konnte keine" in lower: q = min(q, 3)
    honest = any(p in lower for p in ["keine daten","liegen mir keine","nicht bekannt",
                  "habe ich keine information","nicht gefunden","kein passendes modul"])
    if honest and len(content) > 80: q = max(q, 7)
    q = max(0, min(10, q))
    return (spd, q), "EVALUATED"


def print_comparison(all_results):
    """Compare with all previous models from benchmark_logs."""
    # Load previous results
    prev = {}
    for fname in sorted(os.listdir(LOG_DIR)):
        if fname.endswith(".json") and "deepseek" not in fname and fname != "final_comparison.json":
            with open(os.path.join(LOG_DIR, fname), encoding="utf-8") as f:
                for r in json.load(f):
                    m = r.get("model", "?")
                    idx = r["idx"]
                    if m not in prev: prev[m] = {}
                    prev[m][idx] = r

    # Add current deepseek results
    for r in all_results:
        m = r["model"]
        if m not in prev: prev[m] = {}
        prev[m][r["idx"]] = r

    # Baseline
    baseline_text = ""
    baseline_path = os.path.join(os.path.dirname(__file__), "benchmark_results.txt")
    if os.path.exists(baseline_path):
        baseline_text = open(baseline_path, encoding="utf-8").read()

    # Compute averages
    print(f"\n{'='*85}")
    print(f"  GESAMTVERGLEICH — Alle Modelle, 50 Benchmark-Fragen")
    print(f"{'='*85}")
    print(f"  {'Modell':<32s} | {'Qualitaet':>8s} | {'Speed':>8s} | {'Fragen':>6s} | {'Notizen':>20s}")
    print(f"  {'-'*32}-+-{'-'*9}-+-{'-'*9}-+-{'-'*7}-+-{'-'*20}")

    all_models = list(prev.keys()) + ["gpt-5.5_none (Baseline)"]
    stats = {}

    for model in all_models:
        if "Baseline" in model:
            # Parse baseline from text
            baseline_qs = []
            for m in re.finditer(r'\[(\d+)\].*?->\s+(.+?)(?:\n|$)', baseline_text):
                idx = int(m.group(1))
                if idx <= 31:
                    preview = m.group(1)
                    q = 5
                    if len(preview) > 100: q += 1
                    if "**" in preview: q += 1
                    if "ects" in preview.lower(): q += 1
                    baseline_qs.append(q)
            avg_q = sum(baseline_qs) / len(baseline_qs) if baseline_qs else 0
            stats[model] = {"q": round(avg_q, 1), "s": 0, "n": len(baseline_qs)}
            note = "nur 31 Fragen"
        elif model in prev:
            entries = prev[model]
            qs = []; ss = []
            for idx, r in entries.items():
                (spd, q), _ = rate(r)
                qs.append(q); ss.append(spd)
            n = len(qs)
            stats[model] = {
                "q": round(sum(qs) / n, 1) if n else 0,
                "s": round(sum(ss) / n, 1) if n else 0,
                "n": n,
                "ms_avg": round(sum(r.get("time_ms", 0) for r in entries.values()) / n) if n else 0,
            }
            note = f"avg {stats[model].get('ms_avg',0)}ms"
        else:
            stats[model] = {"q": 0, "s": 0, "n": 0}
            note = ""

        print(f"  {model:<32s} | {stats[model]['q']:>8.1f} | {stats[model]['s']:>8.1f} | {stats[model]['n']:>6d} | {note:<20s}")

    # Ranking
    ranked = sorted(
        [(m, s) for m, s in stats.items() if s["n"] >= 10],
        key=lambda x: x[1]["q"], reverse=True
    )
    print(f"\n  🏆 FINAL-RANKING (nach Qualitaet):")
    for i, (model, s) in enumerate(ranked):
        print(f"    {i+1}. {model:<32s} Q={s['q']}  S={s['s']}  ({s['n']} Fragen)")


def main():
    questions = extract_questions()
    print(f"🚀 DeepSeek Benchmark: {len(questions)} Fragen")
    print(f"   Modelle: {', '.join(MODELS)}")
    print(f"   Timeout: {TIMEOUT}s pro Frage\n")

    all_results = []

    for model in MODELS:
        print(f"{'─'*60}")
        print(f"  {model} — 50 Fragen")
        print(f"{'─'*60}")

        model_results = []
        for idx, question in questions:
            print(f"  [{idx:2d}] {question[:70]}...", end=" ", flush=True)
            r = test_question(idx, question, model)
            model_results.append(r)
            all_results.append(r)
            (spd, q), tag = rate(r)
            print(f"{'✅' if q >= 5 else '❌'} Q={q} S={spd} ({r['time_ms']}ms, {r['content_len']}c)")

        # Save per-model
        fname = model.replace(".", "_") + "_deepseek.json"
        with open(os.path.join(LOG_DIR, fname), "w", encoding="utf-8") as f:
            json.dump(model_results, f, ensure_ascii=False, indent=2)

        # Intermediate stats
        qs = []; ss = []
        for r in model_results:
            (s, q), _ = rate(r)
            qs.append(q); ss.append(s)
        avg_q = sum(qs) / len(qs)
        avg_s = sum(ss) / len(ss)
        avg_ms = sum(r["time_ms"] for r in model_results) / len(model_results)
        print(f"\n  → {model}: Q={avg_q:.1f}  S={avg_s:.1f}  avg={avg_ms:.0f}ms")

    # Save all
    with open(os.path.join(LOG_DIR, "deepseek_all.json"), "w", encoding="utf-8") as f:
        json.dump(all_results, f, ensure_ascii=False, indent=2)

    # Final comparison
    print_comparison(all_results)


if __name__ == "__main__":
    main()
