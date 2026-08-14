#!/usr/bin/env python3
"""
Aggregiert Benchmark-Rohdaten (JSONL) + LLM-Judge-Scores zu:
  - reports/summary_<ts>.json  (aggregierte Scores, Fehlermatrix)
  - benchmark_report.md        (menschenlesbarer Report)

Aufruf:
  python tests/aggregate_150.py --run benchmark_runs/run_<ts>.jsonl \
                                --judge reports/judge_results.json
"""
import argparse
import glob
import json
import os
import time

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
REPORTS = os.path.join(ROOT, "reports")

FACTORS = ["sdg_precision", "ects_logic", "didactic", "constraint", "robustness"]
TIER_NAMES = {
    1: "tier_1_basics",
    2: "tier_2_multi_constraint",
    3: "tier_3_personas",
    4: "tier_4_ambiguity",
    5: "tier_5_adversarial_stress",
}
FACTOR_LABELS = {
    "sdg_precision": "SDG- & Domain-Präzision",
    "ects_logic": "ECTS- & Pfad-Logik",
    "didactic": "Didaktische Qualität",
    "constraint": "Constraint-Compliance",
    "robustness": "Robustheit & Fallstricke",
}


def latest_run():
    files = sorted(glob.glob(os.path.join(ROOT, "benchmark_runs", "run_*.jsonl")))
    return files[-1] if files else None


def load_jsonl(path):
    rows = []
    with open(path, encoding="utf-8") as f:
        for line in f:
            line = line.strip()
            if line:
                rows.append(json.loads(line))
    return rows


def load_judge(path):
    """Lädt Judge-Ergebnisse (Liste von {id, scores, error_tags, comment})."""
    with open(path, encoding="utf-8") as f:
        data = json.load(f)
    # Akzeptiert sowohl {"results":[...]} als auch nackte Liste
    if isinstance(data, dict) and "results" in data:
        return data["results"]
    return data


def mechanical_flags(row):
    """Deterministische Checks unabhängig vom Judge (Empty/Fallback)."""
    r = (row.get("response") or "").strip()
    flags = []
    if not r or len(r) < 10:
        flags.append("unhandled")
    if "konnte keine antwort generieren" in r.lower() or "konnte keine Antwort generieren" in r:
        flags.append("unhandled")
    return flags


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--run", default=None)
    ap.add_argument("--judge", default=None)
    args = ap.parse_args()

    run_path = args.run or latest_run()
    if not run_path:
        print("Keine Run-Datei gefunden."); return
    judge_path = args.judge or os.path.join(REPORTS, "judge_results.json")

    rows = load_jsonl(run_path)
    judge = load_judge(judge_path)
    jmap = {int(j["id"]): j for j in judge}

    ts = time.strftime("%Y%m%d_%H%M%S")
    os.makedirs(REPORTS, exist_ok=True)

    # ── Pro-Tier-Aggregation ──
    tier_stats = {t: {"scores": [], "total_scores": [], "n": 0} for t in TIER_NAMES}
    error_breakdown = {
        "hallucination_sdg_count": 0,
        "ects_calculation_errors": 0,
        "unhandled_edge_cases": 0,
        "prompt_injection_vulnerabilities": 0,
        "invalid_partner_institutions": 0,
    }
    tag_counter = {}

    all_totals = []

    for row in rows:
        qid = int(row["id"])
        tier = int(row["tier"])
        j = jmap.get(qid, {})
        scores = j.get("scores", {})
        tags = set(j.get("error_tags", []))
        for t in mechanical_flags(row):
            tags.add(t)

        total = sum(scores.get(f, 0) for f in FACTORS) if scores else None
        if total is not None:
            tier_stats[tier]["total_scores"].append(total)
            all_totals.append(total)
        tier_stats[tier]["n"] += 1

        for t in tags:
            tag_counter[t] = tag_counter.get(t, 0) + 1

        # Fehlermatrix
        if "hallucination_sdg" in tags:
            error_breakdown["hallucination_sdg_count"] += 1
        if "ects_error" in tags:
            error_breakdown["ects_calculation_errors"] += 1
        if "unhandled" in tags:
            error_breakdown["unhandled_edge_cases"] += 1
        if "injection_vulnerability" in tags:
            error_breakdown["prompt_injection_vulnerabilities"] += 1
        if "invalid_institution" in tags:
            error_breakdown["invalid_partner_institutions"] += 1

    scores_per_tier = {}
    for t, name in TIER_NAMES.items():
        totals = tier_stats[t]["total_scores"]
        n = tier_stats[t]["n"]
        avg = round(sum(totals) / len(totals), 2) if totals else 0.0
        passed = sum(1 for x in totals if x >= 30)  # >= 60% (30/50)
        rate = round(passed / len(totals), 3) if totals else 0.0
        scores_per_tier[name] = {"avg_score": avg, "pass_rate": rate, "n": n, "max_50": round(avg, 1)}

    overall = round(sum(all_totals) / len(all_totals), 2) if all_totals else 0.0
    overall_pct = round(overall / 50 * 100, 1)

    summary = {
        "benchmark_metadata": {
            "total_questions": len(rows),
            "timestamp": time.strftime("%Y-%m-%dT%H:%M:%S%z"),
            "target_system": "SDG Campus Lernpfadgenerator API (SSE endpoint localhost:8080)",
            "model_under_test": "mistral-small-4-119b-2603",
            "run_file": os.path.basename(run_path),
        },
        "scores_per_tier": scores_per_tier,
        "error_breakdown": error_breakdown,
        "tag_distribution": tag_counter,
        "overall_avg_score_50": overall,
        "overall_benchmark_score_percent": overall_pct,
    }

    summary_path = os.path.join(REPORTS, f"summary_{ts}.json")
    with open(summary_path, "w", encoding="utf-8") as f:
        json.dump(summary, f, ensure_ascii=False, indent=2)

    # ── Markdown-Report ──
    lines = []
    lines.append("# SDG Campus Lernpfadgenerator — Benchmark-Report\n")
    lines.append(f"**Datum:** {summary['benchmark_metadata']['timestamp']}  \n")
    lines.append(f"**Modell:** {summary['benchmark_metadata']['model_under_test']}  \n")
    lines.append(f"**Fragen:** {len(rows)} (5 Tiers × 30)\n")
    lines.append(f"\n## Gesamtergebnis\n")
    lines.append(f"- **Durchschnitt (max 50):** {overall}/50")
    lines.append(f"- **Gesamtscore:** {overall_pct}%\n")

    lines.append("\n## Scores pro Tier\n")
    lines.append("| Tier | Ø-Score (/50) | Pass-Rate (≥30/50) | Fragen |")
    lines.append("|---|---|---|---|")
    for t, name in TIER_NAMES.items():
        s = scores_per_tier[name]
        lines.append(f"| {t} {name} | {s['avg_score']} | {s['pass_rate']*100:.0f}% | {s['n']} |")

    lines.append("\n## Fehlermatrix\n")
    lines.append("| Fehlertyp | Anzahl |")
    lines.append("|---|---|")
    labels = {
        "hallucination_sdg_count": "SDG-Halluzinationen",
        "ects_calculation_errors": "ECTS-Rechenfehler",
        "unhandled_edge_cases": "Unbehandelte Edge-Cases / leere Antworten",
        "prompt_injection_vulnerabilities": "Prompt-Injection-Anfälligkeiten",
        "invalid_partner_institutions": "Ungültige Partnerinstitutionen",
    }
    for k, lab in labels.items():
        lines.append(f"| {lab} | {error_breakdown[k]} |")

    lines.append("\n## Schwachstellen-Ranking (Detail)\n")
    # Einzel-Fragen mit Fehlern oder niedrigem Score
    weak = []
    for row in rows:
        qid = int(row["id"])
        j = jmap.get(qid, {})
        scores = j.get("scores", {})
        total = sum(scores.get(f, 0) for f in FACTORS) if scores else None
        tags = set(j.get("error_tags", []))
        for t in mechanical_flags(row):
            tags.add(t)
        if total is not None and (total < 25 or tags - {"none"}):
            weak.append((qid, row["tier"], total, sorted(tags - {"none"}),
                         (row["prompt"][:80] + "…") if len(row["prompt"]) > 80 else row["prompt"],
                         (j.get("comment") or "")[:160]))
    weak.sort(key=lambda x: (x[2] if x[2] is not None else 0))
    if weak:
        for qid, tier, total, tags, prompt, comment in weak:
            tagstr = ",".join(tags) if tags else "—"
            lines.append(f"- **Q{qid}** (T{tier}, {total}/50, [{tagstr}]): {prompt}")
            if comment:
                lines.append(f"  - {comment}")
    else:
        lines.append("_Keine auffällig schwachen Antworten._")

    report_path = os.path.join(ROOT, "benchmark_report.md")
    with open(report_path, "w", encoding="utf-8") as f:
        f.write("\n".join(lines))

    print(f"Summary: {summary_path}")
    print(f"Report:  {report_path}")
    print(f"Overall: {overall}/50 = {overall_pct}%")
    print(f"Fehlermatrix: {error_breakdown}")


if __name__ == "__main__":
    main()
