#!/usr/bin/env python3
"""Multi-Model-Benchmark: 50 Fragen, 3 Modelle, rotierend alle 10 Fragen.
Vergleicht Qualitaet und Geschwindigkeit nach jedem Batch.
"""
import subprocess, json, time, re, os, sys
from urllib.parse import quote
from datetime import datetime

BASE_URL = "http://localhost:8080/local/ai_system/sse_endpoint.php"
QUESTIONS_FILE = os.path.join(os.path.dirname(__file__), "benchmark_50_fragen.txt")
OUTPUT_DIR = os.path.join(os.path.dirname(__file__), "benchmark_logs")
TIMEOUT = 180

MODELS = [
    "mistral-small-4-119b-2603",
    "gpt-5.4-mini",
    "gpt-5.5",
]
# Existing results from first gpt-5.5_none run for comparison
BASELINE_MODEL = "gpt-5.5_none"
BASELINE_FILE = os.path.join(os.path.dirname(__file__), "benchmark_results.txt")

# How many questions before switching model
QUESTIONS_PER_MODEL = 10

os.makedirs(OUTPUT_DIR, exist_ok=True)


def extract_questions():
    content = open(QUESTIONS_FILE, encoding="utf-8").read()
    questions = []
    for m in re.finditer(r"^(\d+)\|(.+)$", content, re.MULTILINE):
        idx = int(m.group(1))
        question = m.group(2).strip()
        questions.append((idx, question))
    return questions


def test_question(idx, question, model):
    """Send one question to SSE endpoint with model override."""
    session_id = f"mmbench_{idx}_{int(time.time())}"
    safe_model = quote(model, safe="")
    safe_question = quote(question, safe="")
    url = f"{BASE_URL}?session_id={session_id}&message={safe_question}&model={safe_model}"

    start = time.time()
    result = {
        "idx": idx,
        "model": model,
        "question": question,
        "status": "OK",
        "content": "",
        "content_len": 0,
        "error": "",
        "time_ms": 0,
        "sse_events": 0,
        "has_diagram": False,
        "has_options": False,
        "has_tool_calls_visible": False,
    }

    try:
        proc = subprocess.run(
            ["curl", "-sN", "--max-time", str(TIMEOUT), url],
            capture_output=True, text=True, timeout=TIMEOUT + 10,
        )
        elapsed = time.time() - start
        result["time_ms"] = round(elapsed * 1000)

        stdout = proc.stdout

        # SSE-Events parsen
        events = re.findall(r"data: ({.*?})", stdout)
        result["sse_events"] = len(events)
        content_parts = []

        for evt_json in events:
            try:
                evt = json.loads(evt_json)
            except json.JSONDecodeError:
                continue
            if "error" in evt:
                result["status"] = "API_ERROR"
                result["error"] = evt["error"]
            if "content" in evt:
                content_parts.append(evt["content"])

        full_content = "".join(content_parts)
        result["content"] = full_content
        result["content_len"] = len(full_content)

        if not full_content.strip():
            result["status"] = "EMPTY" if result["status"] == "OK" else result["status"]

        result["has_diagram"] = "[DIAGRAM]" in full_content
        result["has_options"] = "[OPTIONS]" in full_content or "[SELECT:" in full_content
        result["has_tool_calls_visible"] = "[TOOL_CALLS]" in full_content

    except subprocess.TimeoutExpired:
        elapsed = time.time() - start
        result["time_ms"] = round(elapsed * 1000)
        result["status"] = "TIMEOUT"
        result["error"] = f"Timeout nach {TIMEOUT}s"
    except Exception as e:
        elapsed = time.time() - start
        result["time_ms"] = round(elapsed * 1000)
        result["status"] = "EXCEPTION"
        result["error"] = str(e)

    return result


def rate_quality(result):
    """Neutraler Mediator: 0-10 Punkte fuer Antwortqualitaet."""
    score = 5  # neutraler Start

    content = result.get("content", "")
    error = result.get("error", "")
    status = result.get("status", "OK")

    if status == "API_ERROR":
        if "quota" in error.lower() or "exceeded" in error.lower():
            return 0, "QUOTA_EXCEEDED"
        return 1, "API_ERROR"

    if status in ("TIMEOUT", "EXCEPTION"):
        return 1, status

    if status == "EMPTY" or len(content) < 10:
        return 2, "EMPTY_OR_TOO_SHORT"

    # Inhaltliche Qualitaets-Checks
    lower = content.lower()

    # Ehrlichkeit belohnen (keine Halluzination)
    honest_patterns = [
        "keine daten", "liegen mir keine", "nicht bekannt",
        "habe ich keine information", "kann ich nicht beantworten",
        "nicht gefunden", "kein passendes modul",
    ]
    is_honest = any(p in lower for p in honest_patterns)

    # Substanzielle Antwort
    has_substance = len(content) > 100
    has_structure = "**" in content or "- " in content
    has_ects = "ects" in lower
    has_module_names = bool(re.search(r"[A-ZÄÖÜ][a-zäöüß]+\s+(–|—|-)\s+\d", content))

    if has_substance:
        score += 1
    if has_structure:
        score += 1
    if has_ects:
        score += 1
    if has_module_names:
        score += 1
    if result["has_diagram"]:
        score += 1
    if result["has_options"]:
        score += 1

    # Abzug fuer sichtbare Tool-Calls
    if result["has_tool_calls_visible"]:
        score -= 2

    # Abzug fuer sehr kurze Antworten
    if len(content) < 50:
        score -= 2
    # Abzug fuer "keine Information"-Pattern (potentielle Ausweich-Antwort)
    if "keine information" in lower and not has_module_names:
        score -= 1

    # If honest refusal with good explanation, still decent score
    if is_honest and has_substance:
        score = max(score, 6)

    score = max(0, min(10, score))
    return score, "EVALUATED"


def rate_speed(result):
    """0-10 Punkte fuer Schnelligkeit. <3s=10, 3-5s=8, 5-10s=6, 10-20s=4, >20s=2"""
    ms = result.get("time_ms", 99999)
    seconds = ms / 1000

    if seconds < 3:
        return 10
    elif seconds < 5:
        return 8
    elif seconds < 10:
        return 6
    elif seconds < 20:
        return 4
    elif seconds < 40:
        return 2
    else:
        return 1


def compare_models(batch_results, batch_num, all_results_so_far):
    """Compare 3 models after each batch."""
    print(f"\n{'='*70}")
    print(f"  VERGLEICH nach Batch {batch_num} (Fragen {batch_num*10-9}-{batch_num*10})")
    print(f"{'='*70}")

    # Per-model stats for this batch
    batch_stats = {}
    for model in MODELS:
        batch_qs = [r for r in batch_results if r["model"] == model]
        if not batch_qs:
            batch_stats[model] = {"count": 0, "avg_quality": 0, "avg_speed": 0, "quota_hit": False}
            continue

        qualities = []
        speeds = []
        quota_hit = False
        for r in batch_qs:
            q, tag = rate_quality(r)
            if tag == "QUOTA_EXCEEDED":
                quota_hit = True
                continue
            s = rate_speed(r)
            qualities.append(q)
            speeds.append(s)

        batch_stats[model] = {
            "count": len(qualities),
            "avg_quality": round(sum(qualities) / len(qualities), 1) if qualities else 0,
            "avg_speed": round(sum(speeds) / len(speeds), 1) if speeds else 0,
            "quota_hit": quota_hit,
        }

    # Cumulative stats
    cumulative = {}
    for model in MODELS:
        qs = [r for r in all_results_so_far if r["model"] == model and r["status"] not in ("API_ERROR", "TIMEOUT")]
        if not qs:
            cumulative[model] = {"count": 0, "avg_quality": 0, "avg_speed": 0}
            continue
        qualities = []
        speeds = []
        for r in qs:
            q, tag = rate_quality(r)
            if tag == "QUOTA_EXCEEDED":
                continue
            s = rate_speed(r)
            qualities.append(q)
            speeds.append(s)
        cumulative[model] = {
            "count": len(qualities),
            "avg_quality": round(sum(qualities) / len(qualities), 1) if qualities else 0,
            "avg_speed": round(sum(speeds) / len(speeds), 1) if speeds else 0,
        }

    # Print comparison table
    print(f"\n  {'Modell':<32s} | {'Q (Batch)':>8s} | {'S (Batch)':>8s} | {'Q (Kumul)':>8s} | {'S (Kumul)':>8s}")
    print(f"  {'-'*32}-+-{'-'*9}-+-{'-'*9}-+-{'-'*9}-+-{'-'*9}")

    for model in MODELS:
        bs = batch_stats.get(model, {})
        cs = cumulative.get(model, {})
        qb = f"{bs.get('avg_quality',0):.1f}" if not bs.get('quota_hit') else "QUOTA"
        sb = f"{bs.get('avg_speed',0):.1f}" if not bs.get('quota_hit') else "QUOTA"
        qc = f"{cs.get('avg_quality',0):.1f}"
        sc = f"{cs.get('avg_speed',0):.1f}"
        print(f"  {model:<32s} | {qb:>8s} | {sb:>8s} | {qc:>8s} | {sc:>8s}")

    # Include baseline comparison if available
    if os.path.exists(BASELINE_FILE):
        print(f"\n  Vergleich mit Baseline ({BASELINE_MODEL}): Ergebnisse aus erstem Durchlauf beachten.")

    # Ranking
    ranked = sorted(cumulative.items(), key=lambda x: x[1]["avg_quality"], reverse=True)
    print(f"\n  🏆 Ranking (kumulativ nach Qualitaet):")
    for i, (model, stats) in enumerate(ranked):
        if stats["count"] == 0:
            print(f"    {i+1}. {model} — keine Daten")
        else:
            print(f"    {i+1}. {model} — Q={stats['avg_quality']}, S={stats['avg_speed']} ({stats['count']} Fragen)")

    # Save comparison
    comp_file = os.path.join(OUTPUT_DIR, f"comparison_batch_{batch_num}.txt")
    with open(comp_file, "w") as f:
        f.write(f"Model Comparison — Batch {batch_num}\n")
        f.write(f"Timestamp: {datetime.now().isoformat()}\n\n")
        for model in MODELS:
            bs = batch_stats.get(model, {})
            f.write(f"{model}: batch Q={bs.get('avg_quality',0)}, S={bs.get('avg_speed',0)}, "
                    f"cum Q={cumulative[model]['avg_quality']}, S={cumulative[model]['avg_speed']}\n")

    return batch_stats, cumulative


def main():
    questions = extract_questions()
    print(f"🚀 Multi-Model-Benchmark: {len(questions)} Fragen")
    print(f"   Modelle: {', '.join(MODELS)}")
    print(f"   Rotierend alle {QUESTIONS_PER_MODEL} Fragen")
    print(f"   Timeout: {TIMEOUT}s pro Frage\n")

    all_results = []
    quota_models = {}  # model -> timestamp when quota hit

    for batch_start in range(0, len(questions), QUESTIONS_PER_MODEL):
        for model in MODELS:
            # Check if this model hit quota earlier
            if model in quota_models:
                waited = time.time() - quota_models[model]
                if waited < 1800:  # 30 min pause
                    remaining = 1800 - waited
                    print(f"\n⏳ {model}: Quota-Pause, noch {remaining/60:.0f} min...")
                    continue
                else:
                    print(f"\n✅ {model}: Quota-Pause vorbei, versuche erneut...")
                    del quota_models[model]

            batch_end = min(batch_start + QUESTIONS_PER_MODEL, len(questions))
            batch_qs = questions[batch_start:batch_end]

            print(f"\n{'─'*60}")
            print(f"  {model} — Fragen {batch_start+1}-{batch_end}")
            print(f"{'─'*60}")

            batch_results = []
            quota_hit_this_batch = False

            for idx, question in batch_qs:
                print(f"  [{idx:2d}] {question[:70]}...", end=" ", flush=True)
                result = test_question(idx, question, model)
                batch_results.append(result)
                all_results.append(result)

                # Print brief status
                status = result["status"]
                ms = result["time_ms"]
                content_len = result["content_len"]
                err = result["error"]
                if "quota" in err.lower() or "exceeded" in err.lower():
                    print(f"⛔ QUOTA ({ms}ms)")
                    quota_hit_this_batch = True
                    quota_models[model] = time.time()
                    break  # stop this model's run
                elif status == "API_ERROR":
                    print(f"❌ {status} ({ms}ms) — {err[:80]}")
                else:
                    indicator = ""
                    if result["has_diagram"]:
                        indicator += "📊"
                    if result["has_options"]:
                        indicator += "📋"
                    print(f"✅ {status} ({ms}ms, {content_len}c) {indicator}")

            if quota_hit_this_batch:
                print(f"  ⛔ {model}: Quota-Limit erreicht — pausiere 30min")

            # Log batch
            log_file = os.path.join(OUTPUT_DIR, f"{model.replace('.','_')}_batch{batch_start+1:02d}.json")
            with open(log_file, "w", encoding="utf-8") as f:
                json.dump(batch_results, f, ensure_ascii=False, indent=2)

            # Rate and compare if we have results
            if batch_results:
                compare_models(
                    all_results[-len(batch_results):],
                    (batch_start // QUESTIONS_PER_MODEL) + 1,
                    all_results,
                )

    # Final report
    total_file = os.path.join(OUTPUT_DIR, "final_comparison.json")
    with open(total_file, "w", encoding="utf-8") as f:
        json.dump(all_results, f, ensure_ascii=False, indent=2)

    print(f"\n{'='*70}")
    print(f"  FINAL: Alle Ergebnisse gespeichert in {OUTPUT_DIR}/")
    print(f"  Total: {len(all_results)} Antworten")
    print(f"{'='*70}")


if __name__ == "__main__":
    main()
