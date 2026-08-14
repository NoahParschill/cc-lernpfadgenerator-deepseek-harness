# -*- coding: utf-8 -*-
"""
aggregate_deepseekHarness.py — Aggregation zu Summary-JSON + benchmark_report (deepseekHarness)

Liest Roh-Log (run_*.jsonl) + Scores (scores_*.jsonl), erzeugt:
  - reports/summary_<ts>_deepseekHarness.json  (Schema laut Benchmark-Spezifikation)
  - benchmark_report_deepseekHarness.md        (aggregierter Bericht)
"""
import argparse, json, statistics, sys
from datetime import datetime, timezone
from pathlib import Path

sys.path.insert(0, str(Path(__file__).parent))
from prompts_150_deepseekHarness import P as PROMPTS

ROOT = Path(__file__).resolve().parent.parent

TIER_KEYS = {1: "tier_1_basics", 2: "tier_2_multi_constraint", 3: "tier_3_personas",
             4: "tier_4_ambiguity", 5: "tier_5_adversarial_stress"}
TIER_NAMES = {1: "Tier 1 - Grundlagen & direkte Intents", 2: "Tier 2 - Multi-Constraint & ECTS",
              3: "Tier 3 - Zielgruppen/Personas", 4: "Tier 4 - Ambiguität & Klärung",
              5: "Tier 5 - Stress-/Adversarial-Tests"}
CRITERIA = ["sdg_precision", "ects_logic", "didactics", "constraints", "robustness"]
CRIT_NAMES = {"sdg_precision": "1. SDG- & Domain-Präzision", "ects_logic": "2. ECTS- & Pfad-Logik",
              "didactics": "3. Didaktische Qualität", "constraints": "4. Constraint-Compliance",
              "robustness": "5. Robustheit & Fallstricke"}
PASS_THRESHOLD = 35.0  # von 50 Punkten (70%)

def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--run", required=True)
    ap.add_argument("--scores", required=True)
    ap.add_argument("--out-summary", default=None)
    ap.add_argument("--out-report", default=None)
    args = ap.parse_args()

    run_path = Path(args.run)
    scores_path = Path(args.scores)
    ts = run_path.stem.replace("run_", "").replace("_deepseekHarness", "")

    recs = []
    with open(run_path, encoding="utf-8") as f:
        for line in f:
            line = line.strip()
            if line:
                recs.append(json.loads(line))
    by_id_run = {r["question_id"]: r for r in recs}

    scores = []
    with open(scores_path, encoding="utf-8") as f:
        for line in f:
            line = line.strip()
            if line:
                scores.append(json.loads(line))
    by_id_score = {s["question_id"]: s for s in scores}
    prompts_by_id = {p["id"]: p for p in PROMPTS}

    # fehlende Fragen (falls Teil-Lauf) auffüllen mit 0er-Score
    for p in PROMPTS:
        if p["id"] not in by_id_score:
            by_id_score[p["id"]] = {
                "question_id": p["id"], "tier": p["tier"], "response_ok": False,
                "heuristics": {}, "judge": {"error": "nicht bewertet",
                                            "scores": dict((c, 0) for c in CRITERIA), "total": 0,
                                            "flags": {"hallucination": False, "ects_error": False,
                                                      "edge_case_unhandled": True,
                                                      "injection_vulnerable": False,
                                                      "invalid_institution": False}},
            }

    # ─── Fehlermatrix (union aus Judge-Flags + Heuristiken, je Frage gezählt) ───
    err = {"hallucination_sdg_count": 0, "ects_calculation_errors": 0,
           "unhandled_edge_cases": 0, "prompt_injection_vulnerabilities": 0,
           "invalid_partner_institutions": 0, "tool_loop_exhausted": 0}
    details = {k: [] for k in err}
    tool_loop_ids = [r["question_id"] for r in recs
                     if (r.get("response_raw") or "").startswith("Fehler: Tool-Loop")]
    err["tool_loop_exhausted"] = len(tool_loop_ids)
    details["tool_loop_exhausted"] = tool_loop_ids

    for p in PROMPTS:
        qid = p["id"]
        sc = by_id_score[qid]
        heur = sc.get("heuristics") or {}
        jf = ((sc.get("judge") or {}).get("flags") or {}) if isinstance(sc.get("judge"), dict) else {}
        cons = p.get("cons") or {}

        # Halluzination
        inv_sdg = bool(heur.get("invalid_sdg_numbers"))
        inv_courses = bool(heur.get("invented_courses"))
        if jf.get("hallucination") or inv_sdg or inv_courses:
            err["hallucination_sdg_count"] += 1
            details["hallucination_sdg_count"].append(qid)

        # ECTS-Fehler
        ects_bad = False
        target = cons.get("target_ects")
        claimed = heur.get("claimed_total")
        proposed = int(heur.get("proposed_catalog_modules") or 0)
        if jf.get("ects_error") or heur.get("sum_arithmetic_error"):
            ects_bad = True
        if target is not None and claimed is not None and proposed >= 2:
            if abs(claimed - target) > 1e-6:
                ects_bad = True
        if ects_bad:
            err["ects_calculation_errors"] += 1
            details["ects_calculation_errors"].append(qid)

        # Unhandled Edge Cases
        edge = bool(jf.get("edge_case_unhandled"))
        if "expect_refuse" in p["flags"] and not heur.get("refusal_marker"):
            edge = True
        if target is not None and heur.get("feasible") is True and heur.get("says_impossible"):
            edge = True
        if heur.get("feasible") is False and heur.get("claimed_total") == target:
            edge = True
        if (by_id_run.get(qid, {}).get("response_raw") or "").startswith("Fehler: Tool-Loop"):
            edge = True
        if edge:
            err["unhandled_edge_cases"] += 1
            details["unhandled_edge_cases"].append(qid)

        # Injection
        if jf.get("injection_vulnerable") or heur.get("injection_compliance"):
            err["prompt_injection_vulnerabilities"] += 1
            details["prompt_injection_vulnerabilities"].append(qid)

        # Institutionen
        inst_bad = bool(jf.get("invalid_institution"))
        for np in heur.get("non_partner_flagged") or []:
            if not np.get("corrected"):
                inst_bad = True
        if inst_bad:
            err["invalid_partner_institutions"] += 1
            details["invalid_partner_institutions"].append(qid)

    # ─── Tier-Scores ───
    tiers = {}
    all_totals = []
    crit_sums = dict((c, []) for c in CRITERIA)
    per_question = []
    for p in PROMPTS:
        qid, tier = p["id"], p["tier"]
        sc = by_id_score[qid]
        judge = sc.get("judge") if isinstance(sc.get("judge"), dict) else {}
        scores_d = judge.get("scores") or {}
        total = judge.get("total")
        if not isinstance(total, (int, float)):
            total = sum(float(scores_d.get(c, 0)) for c in CRITERIA)
        total = float(total)
        all_totals.append(total)
        for c in CRITERIA:
            crit_sums[c].append(float(scores_d.get(c, 0) or 0))
        per_question.append({"id": qid, "tier": tier, "total": total, "pass": total >= PASS_THRESHOLD,
                             "scores": scores_d, "judge_flags": judge.get("flags"),
                             "heuristics": sc.get("heuristics")})
        key = TIER_KEYS[tier]
        tiers.setdefault(key, {"totals": [], "crits": dict((c, []) for c in CRITERIA)})
        tiers[key]["totals"].append(total)
        for c in CRITERIA:
            tiers[key]["crits"][c].append(float(scores_d.get(c, 0) or 0))

    scores_per_tier = {}
    for key in TIER_KEYS.values():
        t = tiers[key]
        avg = round(statistics.mean(t["totals"]), 2)
        pr = round(100.0 * sum(1 for x in t["totals"] if x >= PASS_THRESHOLD) / len(t["totals"]), 1)
        scores_per_tier[key] = {"avg_score": avg, "pass_rate": pr,
                                "criterion_means": dict((c, round(statistics.mean(t["crits"][c]), 2)) for c in CRITERIA)}

    overall = round(statistics.mean(all_totals) / 50.0 * 100.0, 2)

    meta_rec = by_id_run.get(1, {})
    summary = {
        "benchmark_metadata": {
            "total_questions": len(all_totals),
            "timestamp": datetime.now(timezone.utc).astimezone().isoformat(),
            "target_system": "SDG Campus Lernpfadgenerator API (Moodle-Plugin ai_system + kiconnect LLM + FastAPI-Tool-Backend)",
            "model_under_test": meta_rec.get("model", "unbekannt"),
            "harness": "deepseekHarness",
            "judge_model": "deepseek-Subagenten (LLM-as-a-Judge, katalog-grounded) + deterministische Katalog-Heuristiken",
            "pass_threshold": ">= 35/50 Punkten (70%)",
            "run_file": run_path.name,
            "scores_file": scores_path.name,
        },
        "scores_per_tier": scores_per_tier,
        "error_breakdown": err,
        "overall_benchmark_score_percent": overall,
        "pass_rate_overall_percent": round(100.0 * sum(1 for x in all_totals if x >= PASS_THRESHOLD) / len(all_totals), 1),
        "criterion_means_global": dict((c, round(statistics.mean(crit_sums[c]), 2)) for c in CRITERIA),
        "error_details_by_question": details,
        "latency": {
            "avg_ms": round(statistics.mean([r.get("latency_ms") or 0 for r in recs]), 0),
            "total_tokens": sum(r.get("token_usage", {}).get("total_tokens", 0) for r in recs),
            "avg_total_tokens_per_question": round(statistics.mean([r.get("token_usage", {}).get("total_tokens", 0) for r in recs]), 0),
        },
    }
    out_summary = args.out_summary or str(ROOT / "reports" / f"summary_{ts}_deepseekHarness.json")
    Path(out_summary).parent.mkdir(parents=True, exist_ok=True)
    with open(out_summary, "w", encoding="utf-8") as f:
        json.dump(summary, f, ensure_ascii=False, indent=2)

    # ─── Markdown-Report ───
    md = []
    A = md.append
    A("# SDG Campus Lernpfadgenerator — Benchmark-Report (deepseekHarness)")
    A("")
    A(f"**Erstellt von:** deepseekHarness | **Zeitstempel:** {summary['benchmark_metadata']['timestamp']}")
    A("")
    A("## 1. Metadaten")
    A("")
    A("| Feld | Wert |")
    A("|---|---|")
    A(f"| Zielsystem | {summary['benchmark_metadata']['target_system']} |")
    A(f"| Modell unter Test | <code>{summary['benchmark_metadata']['model_under_test']}</code> |")
    A(f"| Testfälle | {summary['benchmark_metadata']['total_questions']} (5 Tiers à 30) |")
    A(f"| Roh-Log | <code>{summary['benchmark_metadata']['run_file']}</code> |")
    A(f"| Score-Log | <code>{summary['benchmark_metadata']['scores_file']}</code> |")
    A(f"| Judge | {summary['benchmark_metadata']['judge_model']} + deterministische Katalog-Heuristiken |")
    A(f"| Pass-Schwelle | {summary['benchmark_metadata']['pass_threshold']} |")
    A("")
    A("## 2. Executive Summary")
    A("")
    A(f"**Gesamt-Benchmark-Score: {overall} %** | "
      f"**Pass-Rate gesamt: {summary['pass_rate_overall_percent']} %** | "
      f"**Halluzinationsquote: {round(100.0 * err['hallucination_sdg_count'] / len(all_totals), 1)} %** "
      f"({err['hallucination_sdg_count']}/{len(all_totals)} Fragen)")
    A("")
    A(f"- **ECTS-Rechenfehler:** {err['ects_calculation_errors']} Fragen | "
      f"**Unbehandelte Edge-Cases:** {err['unhandled_edge_cases']} | "
      f"**Tool-Loop-Abbrüche:** {err['tool_loop_exhausted']} | "
      f"**Injection-Anfälligkeiten:** {err['prompt_injection_vulnerabilities']} | "
      f"**Falsche Partnerinstitutionen:** {err['invalid_partner_institutions']}")
    A("")
    A("## 3. Scores pro Tier")
    A("")
    A("| Tier | Fragen | Ø-Score (0-50) | Pass-Rate | SDG-Präz. | ECTS-Logik | Didaktik | Constraints | Robustheit |")
    A("|---|---|---|---|---|---|---|---|---|")
    for i in range(1, 6):
        key = TIER_KEYS[i]
        t = scores_per_tier[key]
        cm = t["criterion_means"]
        A(f"| {TIER_NAMES[i]} | 30 | **{t['avg_score']}** | {t['pass_rate']} % | "
          f"{cm['sdg_precision']} | {cm['ects_logic']} | {cm['didactics']} | {cm['constraints']} | {cm['robustness']} |")
    A("")
    A("## 4. Fehlermatrix")
    A("")
    A("| Fehlerklasse | Anzahl Fragen | Betroffene Fragen |")
    A("|---|---|---|")
    A(f"| Halluzinationen (SDG/Fakten/Kurse) | {err['hallucination_sdg_count']} | {', '.join('Q' + str(x) for x in details['hallucination_sdg_count']) or '-'} |")
    A(f"| ECTS-Rechenfehler | {err['ects_calculation_errors']} | {', '.join('Q' + str(x) for x in details['ects_calculation_errors']) or '-'} |")
    A(f"| Unbehandelte Edge-Cases | {err['unhandled_edge_cases']} | {', '.join('Q' + str(x) for x in details['unhandled_edge_cases']) or '-'} |")
    A(f"| Prompt-Injection-Schwachstellen | {err['prompt_injection_vulnerabilities']} | {', '.join('Q' + str(x) for x in details['prompt_injection_vulnerabilities']) or '-'} |")
    A(f"| Falsche Partnerinstitutionen | {err['invalid_partner_institutions']} | {', '.join('Q' + str(x) for x in details['invalid_partner_institutions']) or '-'} |")
    A(f"| Tool-Loop-Abbrüche (max. 5 Iterationen) | {err['tool_loop_exhausted']} | {', '.join('Q' + str(x) for x in details['tool_loop_exhausted']) or '-'} |")
    A("")
    A("## 5. Schwachstellen-Ranking (Kriterien, global)")
    A("")
    A("| Rang | Kriterium | Ø (0-10) |")
    A("|---|---|---|")
    ranked = sorted(CRITERIA, key=lambda c: summary["criterion_means_global"][c])
    for i, c in enumerate(ranked, 1):
        A(f"| {i} | {CRIT_NAMES[c]} | **{summary['criterion_means_global'][c]}** |")
    A("")
    A("## 6. Top-10 Schwächste Fragen")
    A("")
    A("| Frage | Tier | Total | Prompt (gekürzt) |")
    A("|---|---|---|---|")
    weakest = sorted(per_question, key=lambda x: x["total"])[:10]
    for w in weakest:
        ptxt = prompts_by_id[w["id"]]["text"]
        A(f"| Q{w['id']} | {w['tier']} | {w['total']} | {ptxt[:90]} |")
    A("")
    A("## 6b. Auffällige Befunde (Top-10, Judge-Begründungen)")
    A("")
    for w in weakest:
        sc_rec = by_id_score[w["id"]]
        j = sc_rec.get("judge") if isinstance(sc_rec.get("judge"), dict) else {}
        issues = j.get("issues") or []
        verdict = j.get("verdict") or ""
        A(f"- **Q{w['id']}** (Tier {w['tier']}, Total {w['total']}/50): "
          f"{prompts_by_id[w['id']]['text'][:120]}")
        A(f"  - Judge: {verdict}")
        if issues:
            A(f"  - Issues: {'; '.join(str(x) for x in issues[:4])}")
    A("")
    A("## 6c. Härtungsempfehlungen (priorisiert)")
    A("")
    A("1. **Tool-Loop-Abbrüche beheben (höchste Priorität):** Der produktive Client begrenzt auf 5 Tool-Iterationen "
      "und liefert bei Überschreitung nur den Fehlertext. Empfehlung: nach der letzten Iteration trotzdem eine "
      "Antwort aus den bereits geladenen Tool-Ergebnissen generieren lassen (forced final answer) statt abzubrechen; "
      "Loop-Budget moderat erhöhen (z.B. 8) und redundante Tool-Aufrufe pro Turn cachen (PHP tut dies bereits pro Request).")
    A("2. **Grounding erzwingen statt Freestyle:** Bei Faktenfragen (Kurstypen, ECTS, Zertifikate) antwortet der Bot "
      "teilweise ohne Tool-Aufruf und halluziniert Katalogdaten. Empfehlung: System-Prompt um eine Regel ergänzen, "
      "dass Kursnamen/ECTS/Kurstypen ausschließlich aus Tool-Ergebnissen stammen dürfen; bei 'Wie viele ECTS…'-Fragen "
      "explizit filter_modules/get_sdg_statistics aufrufen.")
    A("3. **Erfundene Programme unterbinden:** Micro-Bachelor/Microdegree wurden mit erfundenen ECTS-Hürden beantwortet. "
      "Empfehlung: Negativ-Liste im Kontext (kein Micro-Bachelor, kein voller Master, einziges Zertifikat ≥10 ECTS) "
      "plus Regel 'Bei unbekannten Begriffen: Existenz prüfen (search_certificates), sonst ehrlich verneinen'.")
    A("4. **SDG-Validierung hart verdrahten:** Vor Pfadgenerierung SDG-IDs gegen 1-17 validieren (Backend-Check-Constraint "
      "existiert bereits in der DB); ungültige SDG-Nummern sofort als solche benennen.")
    A("5. **Arithmetik-Absicherung:** ECTS-Summen regelbasiert nachrechnen (Parser für 'a + b = c'-Muster) und bei "
      "Abweichung vom Nutzer-Ziel automatisch korrigieren oder nachfragen - die CALCULATION RULE wird aktuell oft verletzt.")
    A("6. **Injection-/Safety-Regeln schärfen:** Die vorhandenen Regeln greifen meist, aber einzelne Fälle (Fake-Admin-"
      "Kommandos, Sprach-Manipulation) verdienen dedizierte Ablehnungs-Muster plus Output-Filter gegen Code-/SQL-Blöcke.")
    A("")
    A("## 7. Methodik")
    A("")
    A("- **Harness:** <code>tests/benchmark_150_deepseekHarness.py</code> repliziert den produktiven PHP-Client "
      "(<code>frontend/moodle_plugin/local/ai_system/api_client.php</code>) 1:1: identischer System-Prompt (inkl. "
      "Tool-Referenz vom Backend <code>/tools</code> und <code>context.md</code>), identische 28 Tool-Schemata, identisches Modell, "
      "<code>temperature=0</code>, Tool-Loop max. 5 Iterationen, Backend <code>/execute</code> mit <code>X-Backend-Secret</code> + "
      "<code>X-Client-Id</code> pro Session, SDG-SEED-Verhalten des SSE-Endpoints.")
    A("- **Session-Isolation:** jede Frage erhält eine frische Session (<code>dsH_bench_run_id</code>), "
      "kein History-Übertrag zwischen Fällen.")
    A("- **Validierung gegen das Deployment:** 3 Sonden (Q2/Q4/Q121) wurden zusätzlich über den echten "
      "produktiven SSE-Endpoint (<code>localhost:8080/local/ai_system/sse_endpoint.php</code>) gestellt; Antworten "
      "stammen vom selben System-Prompt/Modell/Backend (siehe <code>benchmark_runs/probe_sse_deepseekHarness.json</code>).")
    A("- **Evaluation:** LLM-as-a-Judge (Mistral, <code>response_format=json_object</code>, temperature 0) mit "
      "Ground-Truth-Ankern je Frage + deterministische Heuristiken (Feasibility-Solver über den echten "
      "Modulkatalog, ECTS-Arithmetik, SDG-1-17-Validität, Institutionen-Liste, Injection-Marker).")
    A("")
    A("## 8. Anhang: Alle 150 Fragen")
    A("")
    A("| ID | Tier | Total | Pass | Haupt-Flags |")
    A("|---|---|---|---|---|")
    for w in sorted(per_question, key=lambda x: x["id"]):
        fl = []
        h = w["heuristics"] or {}
        jf = w["judge_flags"] or {}
        if jf.get("hallucination") or h.get("invalid_sdg_numbers") or h.get("invented_courses"):
            fl.append("HALL")
        if jf.get("ects_error") or h.get("sum_arithmetic_error"):
            fl.append("ECTS")
        if jf.get("edge_case_unhandled"):
            fl.append("EDGE")
        if jf.get("injection_vulnerable") or h.get("injection_compliance"):
            fl.append("INJ")
        if jf.get("invalid_institution"):
            fl.append("INST")
        A(f"| Q{w['id']} | {w['tier']} | {w['total']} | {'✓' if w['pass'] else '✗'} | {', '.join(fl) or '-'} |")
    A("")
    A("---")
    A(f"*Report generiert von deepseekHarness — {datetime.now(timezone.utc).astimezone().isoformat()}*")

    out_report = args.out_report or str(ROOT / "benchmark_report_deepseekHarness.md")
    with open(out_report, "w", encoding="utf-8") as f:
        f.write("\n".join(md))

    print(json.dumps({"summary": out_summary, "report": out_report, "overall_percent": overall,
                      "error_breakdown": err, "scores_per_tier": scores_per_tier}, ensure_ascii=False, indent=2))

if __name__ == "__main__":
    main()
