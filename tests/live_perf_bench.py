#!/usr/bin/env python3
"""Live-Performance-Benchmark gegen das laufende Backend (im Container ausfuehren).
Misst Endpoint-Latenzen (Median) fuer /health und /execute-Tools.
Rate-Limit 30/min auf /execute wird durch 2.2s Pacing eingehalten.
"""
import json
import os
import statistics
import time
import urllib.request
import urllib.error

BASE = "http://localhost:5000"
SECRET = os.environ.get("BACKEND_SECRET", "")

def req(path, payload=None, timeout=60):
    t0 = time.time()
    data = None
    headers = {"X-Backend-Secret": SECRET}
    if payload is not None:
        data = json.dumps(payload).encode("utf-8")
        headers["Content-Type"] = "application/json"
    r = urllib.request.Request(BASE + path, data=data, headers=headers, method="GET" if payload is None else "POST")
    try:
        with urllib.request.urlopen(r, timeout=timeout) as resp:
            body = resp.read()
            code = resp.status
            dt = (time.time() - t0) * 1000
            return code, dt, len(body)
    except urllib.error.HTTPError as e:
        body = e.read()
        dt = (time.time() - t0) * 1000
        return e.code, dt, len(body)
    except Exception as e:
        dt = (time.time() - t0) * 1000
        return -1, dt, str(e)[:100]

TOOLS = [
    ("list_tools", {}),
    ("search_modules", {"query": "Energie"}),
    ("list_all_sdgs", {}),
    ("get_sdg_statistics", {}),
    ("get_certificate_structure", {"cert_id": 1}),
    ("generate_learning_path_diagram", {"cert_id": 1}),
    ("generate_plan_pdf", {"cert_id": 1, "plan_module_ids": ["Biomassekraftwerke", "Solarkraftwerke", "Green Hydrogen for Clean Energy"]}),
    # Zusatz-Checks (Bug-Verifikation + Fuzzy):
    ("get_recommendations_by_keywords", {"keywords": "Energie, Klima"}),
    ("search_modules_fuzzy", {"query": "energie"}),
    ("match_modules_by_interests", {"interests": "Solarenergie, Meeresschutz"}),
    ("get_module_full_details", {"module_id": 1}),
    ("check_certificate_progress", {"cert_id": 1, "completed_module_ids": ["Biomassekraftwerke"]}),
]

N = 5  # Iterationen pro Tool
results = {}

print(f"Backend: {BASE}  Secret gesetzt: {bool(SECRET)}")
print(f"Start: {time.strftime('%H:%M:%S')}\n")

# Health zuerst (eigenes Limit 10/min)
health = []
for i in range(N):
    code, dt, ln = req("/health")
    health.append((code, dt, ln))
    print(f"health            #{i+1}: {code} {dt:8.1f} ms ({ln} B)")
    time.sleep(0.5)

for name, args in TOOLS:
    runs = []
    for i in range(N):
        code, dt, ln = req("/execute", {"function": name, "arguments": args})
        runs.append((code, dt, ln))
        print(f"{name:35s} #{i+1}: {code} {dt:8.1f} ms ({ln} B)")
        time.sleep(2.2)
    results[name] = runs
    print()

# Zusammenfassung
print("=" * 78)
print(f"{'Tool':35s} {'Median':>9s} {'Min':>8s} {'Max':>8s} {'Fehler':>6s}")
print("-" * 78)

def summarize(name, runs):
    codes = [r[0] for r in runs]
    dts = [r[1] for r in runs if r[0] == 200]
    errs = sum(1 for r in runs if r[0] != 200)
    med = statistics.median(dts) if dts else float("nan")
    mn = min(dts) if dts else float("nan")
    mx = max(dts) if dts else float("nan")
    status = "OK" if errs == 0 else f"{errs}x nicht-200 (Codes: {sorted(set(codes))})"
    print(f"{name:35s} {med:9.1f} {mn:8.1f} {mx:8.1f} {status}")
    return med

summarize("GET /health", health)
for name, runs in results.items():
    summarize(name, runs)

print("=" * 78)
print(f"Ende: {time.strftime('%H:%M:%S')}")
