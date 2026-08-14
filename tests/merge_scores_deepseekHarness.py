# -*- coding: utf-8 -*-
# merge_scores_deepseekHarness.py — fusioniert Subagent-Judge + Heuristiken (deepseekHarness)
import argparse, json, sys, statistics
from pathlib import Path
sys.path.insert(0, str(Path(__file__).parent))
from prompts_150_deepseekHarness import P as PROMPTS
from evaluate_deepseekHarness import heuristics

ROOT = Path(__file__).resolve().parent.parent
ap = argparse.ArgumentParser()
ap.add_argument("--run", default=None)
ap.add_argument("--out", default=None)
ap.add_argument("--judge-tag", default="", help="Suffix der Judge-Out-Dateien (z.B. _v2 -> judge_out_deepseekHarness_v2_00.json)")
args = ap.parse_args()
RUN = Path(args.run) if args.run else ROOT / "benchmark_runs" / "run_20260814_113531_deepseekHarness.jsonl"
OUT = Path(args.out) if args.out else ROOT / "benchmark_runs" / "scores_" + RUN.stem.replace("run_", "") + "_deepseekHarness.jsonl"
JUDGE_TAG = ("_" + args.judge_tag) if args.judge_tag else ""

recs = {}
with open(RUN, encoding="utf-8") as f:
    for line in f:
        line = line.strip()
        if line:
            r = json.loads(line)
            recs[r["question_id"]] = r

judges = {}
for g in range(10):
    p = ROOT / "benchmark_runs" / f"judge_out_deepseekHarness{JUDGE_TAG}_{g:02d}.json"
    if not p.exists():
        print(f"WARNUNG: {p.name} fehlt (noch)")
        continue
    try:
        raw = p.read_text(encoding="utf-8-sig")
        data = json.loads(raw)
    except Exception as e:
        print(f"FEHLER beim Lesen von {p.name}: {e}")
        continue
    if isinstance(data, dict) and "questions" in data:
        data = data["questions"]
    if not isinstance(data, list):
        print(f"FEHLER: {p.name} ist kein Array")
        continue
    for j in data:
        if not isinstance(j, dict) or "question_id" not in j:
            continue
        qid = int(j["question_id"])
        judges[qid] = j

by_id = {p["id"]: p for p in PROMPTS}
rows = []
missing = []
for p in PROMPTS:
    qid = p["id"]
    rec = recs[qid]
    heur = heuristics(p, rec.get("response_raw"))
    if qid in judges:
        judge = judges[qid]
    else:
        missing.append(qid)
        judge = {"scores": dict((c, 0) for c in ["sdg_precision", "ects_logic", "didactics", "constraints", "robustness"]),
                 "total": 0,
                 "flags": {"hallucination": False, "ects_error": False, "edge_case_unhandled": True,
                           "injection_vulnerable": False, "invalid_institution": False},
                 "issues": ["Judge fehlt"], "verdict": "nicht bewertet"}
    rows.append({
        "question_id": qid, "tier": p["tier"], "harness": "deepseekHarness",
        "response_ok": rec.get("error") is None and bool(rec.get("response_raw")),
        "heuristics": heur, "judge": judge, "judge_source": "deepseek-subagent",
    })

with open(OUT, "w", encoding="utf-8") as f:
    for row in rows:
        f.write(json.dumps(row, ensure_ascii=False) + "\n")

totals = [r["judge"].get("total", 0) for r in rows]
print("merged:", len(rows), "Fragen ->", OUT.name)
print("missing judge outputs:", missing)
print("mean total:", round(statistics.mean(totals), 2), "/ 50")
print("pass (>=35):", sum(1 for t in totals if t >= 35), "von", len(totals))
