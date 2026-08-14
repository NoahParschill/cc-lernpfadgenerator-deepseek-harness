#!/usr/bin/env python3
"""Nachtest der durch Rate-Limit 429 verfaelschten Tools + Sonderfall-Checks."""
import json, os, statistics, time, urllib.request, urllib.error

BASE = "http://localhost:5000"
SECRET = os.environ.get("BACKEND_SECRET", "")

def req(name, args, timeout=60):
    t0 = time.time()
    payload = json.dumps({"function": name, "arguments": args}).encode()
    r = urllib.request.Request(BASE + "/execute", data=payload,
        headers={"Content-Type": "application/json", "X-Backend-Secret": SECRET}, method="POST")
    try:
        with urllib.request.urlopen(r, timeout=timeout) as resp:
            return resp.status, (time.time() - t0) * 1000, len(resp.read())
    except urllib.error.HTTPError as e:
        return e.code, (time.time() - t0) * 1000, len(e.read())
    except Exception as e:
        return -1, (time.time() - t0) * 1000, str(e)[:80]

TOOLS = [
    ("get_sdg_statistics", {}),
    ("get_certificate_structure", {"cert_id": 1}),
    ("generate_learning_path_diagram", {"cert_id": 1}),
    ("search_modules", {"query": "*"}),          # Sonderfall: '*' -> alle Module?
    ("search_modules", {"query": "Klima"}),      # Kontrolle
]

for name, args in TOOLS:
    runs = []
    for i in range(5):
        code, dt, ln = req(name, args)
        runs.append((code, dt, ln))
        print(f"{name:38s} {str(args)[:30]:32s} #{i+1}: {code} {dt:8.1f} ms ({ln} B)")
        time.sleep(2.0)
    dts = [r[1] for r in runs if r[0] == 200]
    errs = [r[0] for r in runs if r[0] != 200]
    if dts:
        print(f"   -> Median: {statistics.median(dts):.1f} ms | nicht-200: {errs}")
    else:
        print(f"   -> ALLE FEHLER: {errs}")
    print()
