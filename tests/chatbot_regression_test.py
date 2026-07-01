#!/usr/bin/env python3
"""Regression-Test-Suite für den SDG Campus Chatbot.
Testet alle 50 Fragen aus sdg_fehlerhafte_antworten.txt gegen den lokalen SSE-Endpoint.
"""
import subprocess, json, sys, time, re, os
from urllib.parse import quote
from concurrent.futures import ThreadPoolExecutor, as_completed

BASE_URL = "http://localhost:8080/local/ai_system/sse_endpoint.php"
TIMEOUT = 120  # max seconds per question
QUESTIONS_FILE = os.path.join(os.path.dirname(os.path.dirname(__file__)), "sdg_fehlerhafte_antworten.txt")
OUTPUT_FILE = os.path.join(os.path.dirname(os.path.dirname(__file__)), "test_results.txt")
BATCH_SIZE = 2  # parallel questions (höher = kiconnect rate-limit)

def extract_questions():
    content = open(QUESTIONS_FILE, encoding="utf-8").read()
    return re.findall(r'--- Frage \d+: (.+?) ---', content)

def test_question(idx, question):
    """Send one question to SSE endpoint and parse response."""
    session_id = f"regtest_{idx}"
    url = f"{BASE_URL}?session_id={session_id}&message={quote(question)}"
    
    result = {
        "idx": idx, "question": question,
        "status": "OK", "error_type": None,
        "content": "", "has_tool_calls": False,
        "has_options": False, "is_empty": False,
        "time_ms": 0
    }
    
    try:
        start = time.time()
        proc = subprocess.run(
            ["curl", "-sN", "--max-time", str(TIMEOUT), url],
            capture_output=True, text=True, timeout=TIMEOUT + 10
        )
        result["time_ms"] = int((time.time() - start) * 1000)
        raw = proc.stdout
        
        if not raw.strip():
            result["status"] = "EMPTY"
            result["error_type"] = "EMPTY_RESPONSE"
            result["is_empty"] = True
            return result
        
        # Parse SSE data: lines
        content_parts = []
        for line in raw.split("\n"):
            line = line.strip()
            if line.startswith("data: "):
                payload = line[6:]
                if payload == "[DONE]":
                    continue
                try:
                    data = json.loads(payload)
                    if "error" in data:
                        result["status"] = "ERROR"
                        result["error_type"] = f"API_ERROR: {data['error']}"
                    if "content" in data:
                        content_parts.append(data["content"])
                except json.JSONDecodeError:
                    pass
        
        result["content"] = "".join(content_parts)
        
        # Check for issues
        content_str = result["content"]
        if "[TOOL_CALLS]" in content_str or "[TOOLCALLS]" in content_str:
            result["error_type"] = "TOOL_CALL_VISIBLE"
            result["status"] = "LEAK"
            result["has_tool_calls"] = True
        
        if "[OPTIONS]" in content_str:
            result["has_options"] = True
        
        if not content_str.strip():
            result["status"] = "EMPTY"
            result["error_type"] = "EMPTY_RESPONSE"
            result["is_empty"] = True
        elif len(content_str) < 20 and any(w in content_str.lower() for w in ["entschuldigung", "fehler", "keine antwort"]):
            result["status"] = "FALLBACK"
            result["error_type"] = "FALLBACK_ONLY"
        
    except subprocess.TimeoutExpired:
        result["status"] = "TIMEOUT"
        result["error_type"] = "CLIENT_TIMEOUT"
        result["time_ms"] = TIMEOUT * 1000
    except Exception as e:
        result["status"] = "ERROR"
        result["error_type"] = f"EXCEPTION: {str(e)[:80]}"
    
    return result

def main():
    questions = extract_questions()
    print(f"Testing {len(questions)} questions (batch size: {BATCH_SIZE})")
    print(f"Timeout per question: {TIMEOUT}s")
    print(f"Results will be saved to: {OUTPUT_FILE}")
    print("-" * 60)
    
    results = []
    errors = {"EMPTY_RESPONSE": 0, "TOOL_CALL_VISIBLE": 0, "API_ERROR": 0, 
              "CLIENT_TIMEOUT": 0, "FALLBACK_ONLY": 0, "EXCEPTION": 0, "OTHER": 0}
    ok_count = 0
    
    with ThreadPoolExecutor(max_workers=BATCH_SIZE) as executor:
        futures = {executor.submit(test_question, i, q): i for i, q in enumerate(questions, 1)}
        for future in as_completed(futures):
            r = future.result()
            results.append(r)
            
            # Progress output
            status_icon = "OK" if r["status"] == "OK" else f"!!{r['status']}"
            print(f"  [{r['idx']:2d}] {status_icon:12s} {r['time_ms']/1000:5.1f}s  {r['question'][:60]}")
            if r["status"] != "OK":
                print(f"       -> {r['error_type']}: {r['content'][:100]}")
            
            if r["status"] == "OK":
                ok_count += 1
            elif r["error_type"] and r["error_type"] in errors:
                errors[r["error_type"]] += 1
            else:
                errors["OTHER"] += 1
    
    # Sort by idx
    results.sort(key=lambda x: x["idx"])
    
    # Write summary
    total = len(results)
    with open(OUTPUT_FILE, "w", encoding="utf-8") as f:
        f.write(f"SDG Campus Chatbot Regression Test\n")
        f.write(f"==================================\n")
        f.write(f"Datum: {time.strftime('%Y-%m-%d %H:%M')}\n")
        f.write(f"Fragen: {total}\n")
        f.write(f"OK: {ok_count}/{total} ({ok_count*100//total}%)\n\n")
        f.write(f"Fehlerverteilung:\n")
        for etype, count in sorted(errors.items()):
            if count > 0:
                f.write(f"  {etype}: {count}\n")
        f.write(f"\nDetailergebnisse:\n")
        f.write("-" * 80 + "\n")
        for r in results:
            icon = "✓" if r["status"] == "OK" else "✗"
            f.write(f"{icon} [{r['idx']:2d}] {r['status']:12s} {r['time_ms']/1000:5.1f}s  {r['question']}\n")
            if r["status"] != "OK":
                f.write(f"     Error: {r['error_type']}\n")
                f.write(f"     Content: {r['content'][:200]}\n")
    
    print(f"\n{'='*60}")
    print(f"Results: {ok_count}/{total} OK ({ok_count*100//total}%)")
    print(f"Errors: EMPTY={errors['EMPTY_RESPONSE']} LEAK={errors['TOOL_CALL_VISIBLE']} "
          f"API={errors['API_ERROR']} TIMEOUT={errors['CLIENT_TIMEOUT']} "
          f"FALLBACK={errors['FALLBACK_ONLY']}")
    print(f"Full report: {OUTPUT_FILE}")
    
    return 0 if ok_count == total else 1

if __name__ == "__main__":
    sys.exit(main())
