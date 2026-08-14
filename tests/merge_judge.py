#!/usr/bin/env python3
"""
Merge-Helper: extrahiert JSON aus allen heute erzeugten Subagent-Judge-Summaries
und führt sie zu reports/judge_results.json zusammen (dedupe nach id).
Nach jedem fertigen Delegations-Batch erneut aufrufen.
"""
import json
import glob
import os
import re
import sys
import time

CACHE = os.path.join(os.path.expanduser("~"), "AppData", "Local", "hermes", "cache", "delegation")
ROOT = r"C:\Users\parno\Desktop\cc-lernpfadgenerator"
OUT = os.path.join(ROOT, "reports", "judge_results.json")
TODAY = time.strftime("%Y%m%d")


def extract(path):
    try:
        txt = open(path, encoding="utf-8").read()
    except Exception:
        return None
    m = re.search(r'\{"results":\s*\[.*?\]\s*\}', txt, re.DOTALL)
    if not m:
        return None
    try:
        return json.loads(m.group(0))["results"]
    except Exception:
        return None


def main():
    os.makedirs(os.path.dirname(OUT), exist_ok=True)

    # Bestehende Ergebnisse laden
    merged = {}
    if os.path.exists(OUT):
        try:
            existing = json.load(open(OUT, encoding="utf-8"))
            for r in existing:
                merged[int(r["id"])] = r
        except Exception:
            pass

    files = sorted(glob.glob(os.path.join(CACHE, f"subagent-summary-*{TODAY}*.txt")),
                   key=os.path.getmtime)
    found_new = 0
    for f in files:
        results = extract(f)
        if not results:
            continue
        for r in results:
            merged[int(r["id"])] = r
        found_new += 1

    order = sorted(merged.values(), key=lambda r: int(r["id"]))
    with open(OUT, "w", encoding="utf-8") as f:
        json.dump(order, f, ensure_ascii=False, indent=2)

    print(f"Summaries gescannt: {len(files)} (mit JSON: {found_new})")
    print(f"Eindeutige IDs in judge_results.json: {len(order)}/150")
    missing = [i for i in range(1, 151) if i not in merged]
    if missing:
        print("Fehlende IDs:", missing)
    else:
        print("VOLLSTÄNDIG — alle 150 Fragen bewertet.")


if __name__ == "__main__":
    main()
