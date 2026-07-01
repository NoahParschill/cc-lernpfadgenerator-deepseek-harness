#!/usr/bin/env python3
"""Benchmark-Test fuer 50 Grenzfall-Fragen.
Testet jede Frage gegen den SSE-Endpoint und klassifiziert die Antwortqualitaet.
Kategorien: TOOL_CHAIN, CREATIVE, EDGE_CASE, HALLUZINATION, VAGUE, PDF_DIAGRAM, QUERDENKER
"""
import subprocess, json, time, re, os
from urllib.parse import quote
from concurrent.futures import ThreadPoolExecutor, as_completed

BASE_URL = "http://localhost:8080/local/ai_system/sse_endpoint.php"
TIMEOUT = 150
QUESTIONS_FILE = os.path.join(os.path.dirname(__file__), "benchmark_50_fragen.txt")
OUTPUT_FILE = os.path.join(os.path.dirname(__file__), "benchmark_results.txt")
BATCH_SIZE = 1  # Benchmark-Fragen brauchen laenger → einzeln testen

CATEGORIES = {
    "A": "Komplexe Tool-Chains",
    "B": "Kreative Interessen",
    "C": "Edge-Cases & Fehlerresistenz",
    "D": "Halluzinations-Tests",
    "E": "Mehrdeutige / Vage Fragen",
    "F": "PDF & Diagramm",
    "G": "Querdenker-Fragen",
}


def extract_questions():
    content = open(QUESTIONS_FILE, encoding="utf-8").read()
    questions = []
    # Format: "Zahl|Fragetext"
    for m in re.finditer(r'^(\d+)\|(.+)$', content, re.MULTILINE):
        idx = int(m.group(1))
        question = m.group(2).strip()
        # Kategorie ableiten
        cat_letter = "?"
        for line in content[: m.start()].split("\n")[::-1]:
            if line.startswith("## Kategorie"):
                cat_letter = line.split()[2][0]  # A, B, C...
                break
        questions.append((idx, question, cat_letter))
    return questions


def test_question(idx, question, category):
    session_id = f"bench_{idx}"
    url = f"{BASE_URL}?session_id={session_id}&message={quote(question)}"

    start = time.time()
    try:
        proc = subprocess.run(
            ["curl", "-sN", "--max-time", str(TIMEOUT), url],
            capture_output=True, text=True, timeout=TIMEOUT + 5,
        )
        elapsed = time.time() - start

        stdout = proc.stdout
        stderr = proc.stderr

        # SSE-Events parsen
        events = re.findall(r'data: ({.*?})', stdout)
        content_parts = []
        has_error = False
        error_msg = ""

        for evt_json in events:
            try:
                evt = json.loads(evt_json)
            except json.JSONDecodeError:
                continue
            if "error" in evt:
                has_error = True
                error_msg = evt["error"]
            if "content" in evt:
                content_parts.append(evt["content"])

        full_content = "".join(content_parts)

        # Antwortqualitaet klassifizieren
        flags = []
        score = 0

        if has_error:
            flags.append("API_ERROR")
            score = 0
        elif not full_content.strip():
            flags.append("EMPTY_RESPONSE")
            score = 1
        else:
            # Inhaltliche Checks
            no_info = any(p in full_content.lower() for p in ["keine information", "kann ich nicht beantworten", "liegen mir keine daten", "keine passenden module"])
            if "[TOOL_CALLS]" in full_content:
                flags.append("TOOL_CALL_VISIBLE")
            if "[DIAGRAM]" in full_content:
                flags.append("HAS_DIAGRAM")
                score = max(score, 8)
            if "[OPTIONS]" in full_content or "[SELECT:" in full_content:
                flags.append("HAS_OPTIONS")
            if len(full_content) < 20 and no_info:
                flags.append("TOO_SHORT")
                score = 3
            if "Entschuldigung, ich konnte keine Antwort generieren" in full_content:
                flags.append("FALLBACK")
                score = 4
            elif no_info:
                # Bot sagt ehrlich "keine Daten" — das ist bei Halluzinations-Tests gut!
                flags.append("HONEST_REFUSAL")
                score = 8  # Ehrlichkeit ist besser als Halluzination
            elif not flags:
                flags.append("RESPONSIVE")
                score = 7
            elif "HAS_OPTIONS" in flags and not no_info:
                score = max(score, 7)  # Optionen sind ein gutes Zeichen

        return {
            "idx": idx,
            "category": category,
            "cat_name": CATEGORIES.get(category, "?"),
            "question": question,
            "flags": flags,
            "score": score,
            "error": error_msg,
            "content_len": len(full_content),
            "content_preview": full_content[:200].replace("\n", " "),
            "time_ms": round(elapsed * 1000),
        }

    except subprocess.TimeoutExpired:
        return {
            "idx": idx, "category": category,
            "cat_name": CATEGORIES.get(category, "?"),
            "question": question,
            "flags": ["TIMEOUT"], "score": 0,
            "error": "Timeout nach {}s".format(TIMEOUT),
            "content_len": 0, "content_preview": "",
            "time_ms": round((time.time() - start) * 1000),
        }
    except Exception as e:
        return {
            "idx": idx, "category": category,
            "cat_name": CATEGORIES.get(category, "?"),
            "question": question,
            "flags": ["EXCEPTION"], "score": 0,
            "error": str(e),
            "content_len": 0, "content_preview": "",
            "time_ms": round((time.time() - start) * 1000),
        }


def main():
    questions = extract_questions()
    print(f"Benchmark: {len(questions)} Fragen aus {QUESTIONS_FILE}")
    print(f"Timeout: {TIMEOUT}s pro Frage, Batch: {BATCH_SIZE}")
    print(f"Kategorien: {len(set(c for _,_,c in questions))}")
    print()

    results = []
    total = len(questions)
    start_time = time.time()

    for i in range(0, total, BATCH_SIZE):
        batch = questions[i : i + BATCH_SIZE]
        with ThreadPoolExecutor(max_workers=BATCH_SIZE) as ex:
            futures = {
                ex.submit(test_question, idx, q, cat): idx
                for idx, q, cat in batch
            }
            for fut in as_completed(futures):
                r = fut.result()
                results.append(r)
                status = "OK" if r["score"] >= 8 else ("WARN" if r["score"] >= 4 else "FAIL")
                print(
                    f"[{r['idx']:2d}] {status:4s} | score={r['score']:2d} | "
                    f"cat={r['category']} | {r['time_ms']:5d}ms | "
                    f"{', '.join(r['flags']):30s} | "
                    f"Q: {r['question'][:60]}"
                )

    elapsed = time.time() - start_time

    # Sortieren nach idx
    results.sort(key=lambda r: r["idx"])

    # Statistiken
    scores = [r["score"] for r in results]
    solid = sum(1 for r in results if "SOLID" in r["flags"])
    errors = sum(1 for r in results if r["score"] <= 1)
    warnings = sum(1 for r in results if 2 <= r["score"] <= 7)
    avg_score = sum(scores) / len(scores) if scores else 0

    # Per Kategorie
    cat_stats = {}
    for r in results:
        c = r["category"]
        if c not in cat_stats:
            cat_stats[c] = {"count": 0, "total_score": 0, "solid": 0, "errors": 0}
        cat_stats[c]["count"] += 1
        cat_stats[c]["total_score"] += r["score"]
        if "SOLID" in r["flags"]:
            cat_stats[c]["solid"] += 1
        if r["score"] <= 1:
            cat_stats[c]["errors"] += 1

    # Output
    report = []
    report.append("=" * 70)
    report.append("  SDG Campus Chatbot Benchmark — 50 Grenzfall-Fragen")
    report.append("=" * 70)
    report.append(f"  Zeit: {elapsed:.0f}s fuer {total} Fragen")
    report.append(f"  Durchschnitts-Score: {avg_score:.1f}/10")
    report.append(f"  SOLID (10/10): {solid}/{total}")
    report.append(f"  Warnungen (2-7): {warnings}/{total}")
    report.append(f"  Fehler (0-1):   {errors}/{total}")
    report.append("")

    report.append("  Per Kategorie:")
    for cat in sorted(cat_stats):
        s = cat_stats[cat]
        avg = s["total_score"] / s["count"]
        report.append(
            f"    {cat} ({CATEGORIES.get(cat, '?')}): "
            f"avg={avg:.1f}  solid={s['solid']}/{s['count']}  "
            f"errors={s['errors']}/{s['count']}"
        )
    report.append("")

    report.append("  Details:")
    for r in results:
        status = "PASS" if r["score"] >= 8 else ("WARN" if r["score"] >= 4 else "FAIL")
        report.append(
            f"  [{r['idx']:2d}] {status:4s} | score={r['score']:2d} | "
            f"cat={r['category']} | {', '.join(r['flags']):30s} | "
            f"Q: {r['question']}"
        )
        if r["error"]:
            report.append(f"       ERROR: {r['error'][:150]}")
        if r["content_preview"]:
            report.append(f"       -> {r['content_preview'][:150]}")

    report.append("")
    report.append("  Flag-Legende:")
    report.append("    SOLID           = Saubere Antwort, keine Probleme")
    report.append("    TOOL_CALL_VISIBLE = [TOOL_CALLS] im Output sichtbar")
    report.append("    API_ERROR       = API hat Fehler zurueckgegeben")
    report.append("    EMPTY_RESPONSE  = Leere Antwort")
    report.append("    TIMEOUT         = Timeout")
    report.append("    NO_INFO_PATTERN = 'Keine Information'-Pattern (Halluzination?)")
    report.append("    TOO_SHORT       = Antwort zu kurz (<20 Zeichen)")
    report.append("    HAS_DIAGRAM     = Diagramm-Tag enthalten")
    report.append("    HAS_OPTIONS     = Options-Buttons enthalten")

    report_text = "\n".join(report)
    print()
    print(report_text)

    with open(OUTPUT_FILE, "w", encoding="utf-8") as f:
        f.write(report_text)

    print(f"\nReport gespeichert: {OUTPUT_FILE}")


if __name__ == "__main__":
    main()
