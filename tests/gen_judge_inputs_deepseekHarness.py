# -*- coding: utf-8 -*-
# gen_judge_inputs_deepseekHarness.py — erzeugt Judge-Input-Dateien für Subagenten (deepseekHarness)
import argparse, json, sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).parent))
from prompts_150_deepseekHarness import P as PROMPTS

ROOT = Path(__file__).resolve().parent.parent

ap = argparse.ArgumentParser()
ap.add_argument("--run", default=None, help="Roh-JSONL (Default: run_20260814_113531_deepseekHarness.jsonl)")
ap.add_argument("--tag", default="", help="Suffix fuer die Judge-Input-Dateien (z.B. v2)")
args = ap.parse_args()
RUN = Path(args.run) if args.run else ROOT / "benchmark_runs" / "run_20260814_113531_deepseekHarness.jsonl"

recs = {}
with open(RUN, encoding="utf-8") as f:
    for line in f:
        line = line.strip()
        if line:
            r = json.loads(line)
            recs[r["question_id"]] = r

gt = json.loads((ROOT / "benchmark_runs" / "ground_truth_deepseekHarness.json").read_text(encoding="utf-8-sig"))
catalog = [{"name": m["module_name"], "type": m["course_type"], "ects": m["ects_credits"],
            "sdg": m["sdg_id"], "uni": m["origin_university"], "format": m["delivery_format"]}
           for m in gt["modules"]]

groups = {i: [] for i in range(10)}
for p in PROMPTS:
    groups[(p["id"] - 1) // 15].append(p)

for g, items in groups.items():
    data = {"group": g, "catalog": catalog, "questions": []}
    for p in items:
        rec = recs[p["id"]]
        data["questions"].append({
            "id": p["id"], "tier": p["tier"], "prompt": p["text"],
            "gt": p["gt"], "flags": p["flags"],
            "response": rec.get("response_raw"),
            "response_error": rec.get("error"),
            "tool_calls": [tc["name"] for it in rec["iterations"] for tc in it["tool_calls"]],
        })
    tag = f"_{args.tag}" if args.tag else ""
    out = ROOT / "benchmark_runs" / f"judge_input_deepseekHarness{tag}_g{g:02d}.json"
    out.write_text(json.dumps(data, ensure_ascii=False, indent=1), encoding="utf-8")
    print("wrote", out.name, "with", len(data["questions"]), "questions")
print("OK")
