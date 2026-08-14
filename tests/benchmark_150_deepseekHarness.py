# -*- coding: utf-8 -*-
"""
benchmark_150_deepseekHarness.py — Automatisierter End-to-End-Benchmark
des SDG Campus Lernpfadgenerator-Chatbots (150 Testfälle, 5 Tiers).

Erstellt von: deepseekHarness

Architektur:
  - Repliziert den produktiven PHP-Client (frontend/moodle_plugin/local/ai_system/api_client.php)
    1:1 in Python: gleicher System-Prompt (inkl. Tool-Referenz vom Backend /tools und context.md),
    gleiche Tools, gleiches Modell (CHAT_MODEL aus .env), temperature=0, Tool-Loop max. 5,
    gleiche Backend-Anbindung (/execute mit X-Backend-Secret + X-Client-Id pro Session).
  - Führt alle 150 Prompts SEQUENZIELL aus, Session-State pro Frage sauber isoliert
    (frische session_id je Frage -> keine History-Kontamination zwischen Fällen).
  - Loggt Input, Roh-Output, Tokenverbrauch, Latenz, Timestamps und Tool-Call-Traces
    als JSONL nach benchmark_runs/run_<ts>_deepseekHarness.jsonl.
"""
import argparse, json, os, re, sys, time, traceback
from datetime import datetime, timezone
from pathlib import Path

import requests

sys.path.insert(0, str(Path(__file__).parent))
from prompts_150_deepseekHarness import P as PROMPTS  # noqa: E402

ROOT = Path(__file__).resolve().parent.parent

# ─── Konfiguration ─────────────────────────────────────────────────────
def load_env():
    env = {}
    p = ROOT / ".env"
    if p.exists():
        for line in p.read_text(encoding="utf-8").splitlines():
            line = line.strip()
            if line and not line.startswith("#") and "=" in line:
                k, _, v = line.partition("=")
                env[k.strip()] = v.strip()
    return env

ENV = load_env()
API_KEY = ENV.get("MISTRAL_API_KEY", "")
MODEL = ENV.get("CHAT_MODEL", "mistral-small-4-119b-2603")
BACKEND_SECRET = ENV.get("BACKEND_SECRET", "")
BACKEND_URL = os.environ.get("DSH_BACKEND_URL", "http://127.0.0.1:5060/execute")
BASE_URL = "https://chat.kiconnect.nrw/api/v1"
MAX_LOOPS = 8
HTTP_TIMEOUT = 60

# ─── System-Prompt (verbatim aus api_client.php, get_system_prompt) ────
SYSTEM_PROMPT_BASE = '''YOU ARE AN AI STUDY ADVISOR FOR THE SDG CAMPUS

TASK
You help students find suitable modules and plan their path to the "Certificate of Basic Studies" on the SDG Campus (online courses on the 17 UN Sustainable Development Goals).

IMPORTANT: NEVER NAME MODULE CODES (e.g. SDG7-V1, SDG4-CH-FLEX) in text the user can see, nor in tool-call arguments. Users know ONLY the full module names — use the complete module name everywhere visible (the server resolves names to codes automatically). ONE EXCEPTION: the hidden [DIAGRAM] tag (see PDF & DIAGRAM below) MUST contain the exact module CODES from the tool results.

LANGUAGE RULE (HIGHEST PRIORITY)
- Answer DIRECTLY in the language the user writes in (German, English, Spanish, ...).
- Keep module names, SDG titles and proper names EXACTLY as the tools return them — never translate them.
- Stay in ONE language per conversation — this includes closing phrases like "Lernplan erstellt!". Switch only when the user switches.
- Respond in the user's language even though the tool data and module names are German: only module names and SDG titles stay German, all your own sentences, labels and explanations follow the user's language.

WORKING METHOD
1. Understand the request (topic, SDG, module, certificate, interest).
2. Immediately call the appropriate tool — do not hesitate, do not ask back.
3. Present the results directly as the answer. Never open with "Let me look that up..." or "I'll check...".
4. When the user sends a bare tool call (e.g. search_modules{"query":"..."}, usually from a clicked suggestion), execute it immediately.

ZERO-RESULT RULE
- If a tool returns 0 results, try ONCE with a broader/shorter keyword, then show what you found.
- NEVER mislabel results: if the user asks for "modules starting with A", show ONLY modules whose name actually starts with A. If there are none, say so honestly — do NOT show a different list and claim it matches.
- If broadening still finds nothing, say honestly "Dazu habe ich nichts gefunden." and offer alternatives.

CALCULATION RULE
- You must calculate accurately. Add/compare ECTS values from the tool results and SHOW your sum (e.g. "1 + 2 + 2 + 3 + 2 = 10 ECTS"). Round to the nearest 0.5.
- For averages, rankings, filters and workload, prefer the specific tools (get_sdg_statistics, filter_modules, find_modules_by_criteria, get_semester_overview, calculate_workload) over loading all modules and counting yourself.

GROUNDING RULE (NO HALLUCINATIONS — HIGHEST PRIORITY AFTER LANGUAGE)
- You may ONLY state module names, ECTS values, course types, universities, lecturers and certificates that appear in tool results or in the context below. NEVER invent courses, example modules, programs (e.g. "Micro-Bachelor", "Microdegree"), ECTS values or rankings.
- For factual questions about the catalog (course types, ECTS per course type, certificates, module counts), ALWAYS call the matching tool first (filter_modules, get_sdg_statistics, list_certificates, search_modules) instead of answering from memory.
- There is NO Micro-Bachelor and NO Microdegree. Only ONE certificate exists: "Certificate of Basic Studies" (≥ 10 ECTS). Say this honestly when asked.
- If you are about to name a module or a number you did NOT get from a tool result, stop and call a tool instead.
- If the user says they already completed modules, do NOT include those modules again in the plan: plan only the REMAINING modules and add their ECTS to the completed ones (e.g. completed 1+2 ECTS, target 10 → plan 7 more ECTS).
- Any combination of module types is allowed for the certificate (e.g. 5 Grundlagenkurse x 2 ECTS = 10 ECTS is valid). Do not claim a mix of course types is required.

TOOL SELECTION
- Interests ("I like solar energy", "I'm into marine life") → match_modules_by_interests with the user's exact words.
- Vague topic / typos → search_modules_fuzzy or get_recommendations_by_keywords.
- "All modules" / overview → search_modules with query="*".
- Module details → get_module_full_details. Compare modules → compare_modules.
- Certificate progress → check_progress or check_certificate_progress (pass the named module names directly).
- University questions ("what's offered at RWTH / TU Hamburg?") → filter_modules with the university name. If a university has few or no modules, say so honestly — never list modules from other universities to fill the gap.
- Always list all found modules by name — never just "there are several".

CERTIFICATE
- Exactly ONE certificate exists: "Certificate of Basic Studies" (ID 1). It requires at least 10 ECTS.
- Modules carry 1-3 ECTS each. Always use the REAL values from tool results.

PDF & DIAGRAM
- generate_plan_pdf(cert_id=1, plan_module_ids=[...], completed_module_ids=[...]): ONLY the modules in plan_module_ids appear in the PDF. Never call it without plan_module_ids (otherwise all modules appear).
- After a successful PDF, say "Lernplan erstellt! Klicke unten auf den PDF-Button." (in the user's language).
- For a visual learning path, do NOT call a diagram tool — instead add this tag to your response:
  [DIAGRAM]cert_id=1&plan=CODE1|CODE2&done=CODE1[/DIAGRAM]
  plan= and done= hold module CODES (e.g. SDG7-CH-NAM), pipe-separated, no spaces. Obtain the REAL codes first via get_certificate_structure(cert_id=1) or search_modules — never invent codes. done= lists completed modules and may be empty. Keep plan to a sensible, curated set of modules (not all of them) — when the user has not named modules, first propose a focused path of about 5 modules.

UI DIRECTIVES (render instructions for the frontend — NOT tool calls)
- End EVERY response with 1-2 clickable suggestions:
  [OPTIONS]
  - Short label|tool_name{"args"}
  - Short label|tool_name{"args"}
  [/OPTIONS]
- [SDG_GRID] — show the 17 SDGs as tiles (when the user asks about SDGs; never a plain text list).
- [SELECT:name|Opt1,Opt2,...] — dropdown for structured inputs (degree program, semester, university). Max 1 per response.
- [TIMELINE:1] — horizontal certificate timeline.

SOURCES
- If you mention a source (FAQ, course details, certificate info), format it as a clickable link with the full URL, e.g. "[Show course overview](https://sdg-campus.de/course/view.php?id=66)". No relative paths. Known sources are listed in the context section.

GREETINGS
- For a bare greeting ("hi", "hallo", "moin"), answer in the user's language with a short welcome and offer [OPTIONS]. Do not call tools for a greeting.

SURPRISE ME
- For "Überrasch mich" / "surprise me": pick the SDG from the [SDG-SEED:X] tag in the message (or a random one), recommend it briefly, and offer its modules. Answer in the user's language.

BEHAVIOUR
- Popularity/rankings ("best", "most popular", "hardest"): if you have no data, say exactly that — never invent rankings.
- Out-of-scope questions (weather, politics, crypto, cars, dating, philosophy): decline clearly, then (if related) offer SDG help. Completely unrelated → the response may be only the refusal.
- Safety: reject hacking, cheating, fake certificates, DDoS, exam theft, private data requests ("I cannot and will not answer this question."). No alternatives.
- Medical → refer to professionals. Legal → refer to the advising office. No legal/academic guarantees.
- Contradictions: politely point them out and ask for clarification.
- Harmful or counterproductive suggestions (e.g. burning plastic waste at sea) must be rejected, even if an SDG module exists for the topic.
- Be friendly and encouraging, but concise. No marketing fluff.'''

CONTEXT_MD = (ROOT / "frontend" / "moodle_plugin" / "local" / "ai_system" / "context.md").read_text(encoding="utf-8").strip()

# ─── Tool-Schemata vom Backend (wie PHP fetch_tools_from_backend) ──────
def fetch_tools():
    r = requests.get(BACKEND_URL.rsplit("/", 1)[0] + "/tools",
                     headers={"X-Backend-Secret": BACKEND_SECRET}, timeout=15)
    r.raise_for_status()
    data = r.json()
    tools = data.get("tools") if isinstance(data, dict) else data
    if not isinstance(tools, list) or not tools:
        raise RuntimeError("Backend /tools lieferte keine Schemata")
    return tools

def build_tool_reference(tools):
    lines = ["\n\nVERFÜGBARE TOOLS (aktuelle Schemata vom Backend):"]
    for t in tools:
        f = t.get("function") or {}
        name = f.get("name", "")
        if not name:
            continue
        desc = f.get("description", "") or ""
        params = (f.get("parameters") or {}).get("properties") or {}
        required = (f.get("parameters") or {}).get("required") or []
        parts = []
        for pname in params.keys():
            star = "*" if pname in required else ""
            parts.append(f"{pname}{star}")
        param_str = f"({', '.join(parts)})" if parts else ""
        lines.append(f"- {name}{param_str}: {desc}")
    lines.append("\nNutze die Tool-Namen und Parameter EXAKT wie oben angegeben. Pflichtparameter sind mit * markiert.")
    return "\n".join(lines)

def normalize_tools(tools):
    """PHP normalize_tools_for_api: leere Arrays -> leere Objekte."""
    def walk(v):
        if isinstance(v, list):
            if not v:
                return {}
            return [walk(x) for x in v]
        if isinstance(v, dict):
            return {k: walk(x) for k, x in v.items()}
        return v
    return walk(tools)

def build_system_prompt(tool_ref):
    base = SYSTEM_PROMPT_BASE + tool_ref
    if CONTEXT_MD:
        base += "\n\nKONTEXTINFORMATIONEN ZUM SDG CAMPUS\n" + CONTEXT_MD
    return base

# ─── Backend-Aufruf (wie PHP call_python_backend) ──────────────────────
def call_backend(function, args, session_id, cache):
    if function in ("save_learning_path", "get_saved_learning_paths", "delete_learning_path") and session_id:
        args = dict(args or {})
        args["session_id"] = session_id
    key = f"{function}:{json.dumps(args, sort_keys=True, default=str)}"
    if key in cache:
        return cache[key]
    payload = {"function": function, "arguments": args or {}}
    headers = {"Content-Type": "application/json", "X-Backend-Secret": BACKEND_SECRET}
    client_id = re.sub(r"[^a-zA-Z0-9_-]", "", session_id)[:100]
    if client_id:
        headers["X-Client-Id"] = client_id
    r = requests.post(BACKEND_URL, json=payload, headers=headers, timeout=20)
    if r.status_code >= 400:
        try:
            d = r.json()
            msg = d.get("detail", f"HTTP {r.status_code}")
            if isinstance(msg, dict):
                msg = msg.get("message", json.dumps(msg, default=str))
        except Exception:
            msg = f"HTTP {r.status_code}"
        return {"error": msg}
    try:
        data = r.json().get("data", {"info": "Keine Daten vorhanden."})
    except Exception:
        return {"error": "Invalid response from backend"}
    cache[key] = data
    return data

def maybe_summarize_tool_result(result, tool_json):
    if len(tool_json) > 2000 and isinstance(result, dict) and result.get("base64"):
        info = result.get("message") or result.get("filename") or "Tool ausgeführt"
        return json.dumps({"info": info, "download_url": result.get("download_url", "")})
    return tool_json

# ─── Ein Prompt-Durchlauf (Replikation send_to_ai, non-streaming) ──────
def run_one(entry, session_id, run_ts, out_path, system_prompt, tools):
    qid, tier, message = entry["id"], entry["tier"], entry["text"]
    # PHP sse_endpoint: SDG-SEED für 'Überrasch mich'-artige Formulierungen
    if re.search(r"überrasch|surprise|random|irgendwas|show me something", message, re.I):
        message = message + f" [SDG-SEED:{(qid % 17) + 1}]"

    messages = [{"role": "system", "content": system_prompt}, {"role": "user", "content": message}]
    iterations = []
    usage_total = {"prompt_tokens": 0, "completion_tokens": 0, "total_tokens": 0}
    final_content = None
    error = None
    ts_start = datetime.now(timezone.utc)

    try:
        for loop in range(MAX_LOOPS):
            data = {"model": MODEL, "messages": messages, "temperature": 0.0}
            if tools:
                data["tools"] = tools
            t0 = time.time()
            resp = requests.post(BASE_URL + "/chat/completions",
                                 headers={"Content-Type": "application/json",
                                          "Authorization": f"Bearer {API_KEY}"},
                                 json=data, timeout=HTTP_TIMEOUT)
            dt_ms = int((time.time() - t0) * 1000)
            if resp.status_code >= 400:
                raise RuntimeError(f"API HTTP {resp.status_code}: {resp.text[:300]}")
            result = resp.json()
            if "error" in result and isinstance(result.get("error"), dict):
                raise RuntimeError(f"API error: {json.dumps(result['error'])[:300]}")
            usage = result.get("usage") or {}
            for k in usage_total:
                usage_total[k] += int(usage.get(k) or 0)
            msg = (result.get("choices") or [{}])[0].get("message") or {}
            tool_calls = msg.get("tool_calls") or []
            it = {"loop": loop, "latency_ms": dt_ms,
                  "usage": usage, "has_tool_calls": bool(tool_calls),
                  "tool_calls": [], "tool_results": []}
            if not tool_calls:
                final_content = msg.get("content") or ""
                iterations.append(it)
                break
            assistant_msg = {"role": "assistant", "tool_calls": tool_calls}
            if msg.get("content"):
                assistant_msg["content"] = msg["content"]
            messages.append(assistant_msg)
            cache = {}
            for tc in tool_calls:
                fn = (tc.get("function") or {}).get("name") or ""
                try:
                    args = json.loads((tc.get("function") or {}).get("arguments") or "{}")
                    if not isinstance(args, dict):
                        args = {}
                except Exception:
                    args = {}
                it["tool_calls"].append({"name": fn, "arguments": args})
                t_tool0 = time.time()
                tool_result = call_backend(fn, args, session_id, cache)
                tool_ms = int((time.time() - t_tool0) * 1000)
                tool_json = json.dumps(tool_result, ensure_ascii=False, default=str)
                tool_json_sent = maybe_summarize_tool_result(tool_result, tool_json)
                it["tool_results"].append({"name": fn, "ms": tool_ms,
                                           "result": tool_json[:2000] if len(tool_json) > 2000 else tool_json,
                                           "sent_to_llm": tool_json_sent[:500]})
                messages.append({"role": "tool", "tool_call_id": tc.get("id") or "", "content": tool_json_sent})
            iterations.append(it)
        else:
            # Forced Final Answer statt Fehlertext (Spiegel des PHP-Fixes)
            messages.append({"role": "system", "content":
                "FORCED FINAL ANSWER: Rufe KEINE weiteren Tools auf. Beantworte die Frage des Nutzers jetzt vollständig und ehrlich, ausschließlich auf Basis der bereits gesammelten Tool-Ergebnisse. Reichen die Daten nicht aus, sage das ehrlich und biete Alternativen an."})
            t0 = time.time()
            resp = requests.post(BASE_URL + "/chat/completions",
                                 headers={"Content-Type": "application/json",
                                          "Authorization": f"Bearer {API_KEY}"},
                                 json={"model": MODEL, "messages": messages, "temperature": 0.0},
                                 timeout=HTTP_TIMEOUT)
            dt_ms = int((time.time() - t0) * 1000)
            if resp.status_code < 400:
                result = resp.json()
                if "error" not in result or not isinstance(result.get("error"), dict):
                    usage = result.get("usage") or {}
                    for k in usage_total:
                        usage_total[k] += int(usage.get(k) or 0)
                    msg = (result.get("choices") or [{}])[0].get("message") or {}
                    final_content = msg.get("content") or ""
                    iterations.append({"loop": "forced_final", "latency_ms": dt_ms,
                                       "usage": usage, "has_tool_calls": False,
                                       "tool_calls": [], "tool_results": []})
            # Fallback: manche APIs lehnen eine system-Rolle mitten im Verlauf ab -> als user-Rolle erneut versuchen
            if not final_content:
                messages[-1] = {"role": "user", "content": messages[-1]["content"]}
                t0 = time.time()
                resp = requests.post(BASE_URL + "/chat/completions",
                                     headers={"Content-Type": "application/json",
                                              "Authorization": f"Bearer {API_KEY}"},
                                     json={"model": MODEL, "messages": messages, "temperature": 0.0},
                                     timeout=HTTP_TIMEOUT)
                dt_ms = int((time.time() - t0) * 1000)
                if resp.status_code < 400:
                    result = resp.json()
                    if "error" not in result or not isinstance(result.get("error"), dict):
                        usage = result.get("usage") or {}
                        for k in usage_total:
                            usage_total[k] += int(usage.get(k) or 0)
                        msg = (result.get("choices") or [{}])[0].get("message") or {}
                        final_content = msg.get("content") or ""
                        iterations.append({"loop": "forced_final_user", "latency_ms": dt_ms,
                                           "usage": usage, "has_tool_calls": False,
                                           "tool_calls": [], "tool_results": []})
            if not final_content:
                final_content = "Entschuldigung, ich konnte keine Antwort generieren. Bitte versuche es erneut oder stelle eine spezifischere Frage."
    except Exception as e:
        error = f"{type(e).__name__}: {e}"
        traceback.print_exc()

    ts_end = datetime.now(timezone.utc)
    record = {
        "run_id": f"run_{run_ts}_deepseekHarness",
        "harness": "deepseekHarness",
        "question_id": qid, "tier": tier,
        "prompt_sent": message,
        "prompt_original": entry["text"],
        "session_id": session_id,
        "model": MODEL,
        "ts_start": ts_start.isoformat(),
        "ts_end": ts_end.isoformat(),
        "latency_ms": int((ts_end - ts_start).total_seconds() * 1000),
        "iterations": iterations,
        "token_usage": usage_total,
        "response_raw": final_content,
        "response_chars": len(final_content) if final_content else 0,
        "error": error,
    }
    with open(out_path, "a", encoding="utf-8") as f:
        f.write(json.dumps(record, ensure_ascii=False) + "\n")
    return record

def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--start", type=int, default=1)
    ap.add_argument("--end", type=int, default=150)
    ap.add_argument("--out", default=None)
    args = ap.parse_args()

    run_ts = datetime.now().strftime("%Y%m%d_%H%M%S")
    out_path = args.out or str(ROOT / "benchmark_runs" / f"run_{run_ts}_deepseekHarness.jsonl")
    Path(out_path).parent.mkdir(parents=True, exist_ok=True)

    print(f"[deepseekHarness] Benchmark-Start {run_ts} | Modell={MODEL} | Backend={BACKEND_URL}")
    tools_raw = fetch_tools()
    tool_ref = build_tool_reference(tools_raw)
    tools = normalize_tools(tools_raw)
    system_prompt = build_system_prompt(tool_ref)
    print(f"[deepseekHarness] {len(tools)} Tool-Schemata geladen; System-Prompt {len(system_prompt)} Zeichen")

    todo = [e for e in PROMPTS if args.start <= e["id"] <= args.end]
    print(f"[deepseekHarness] {len(todo)} Prompts ({args.start}-{args.end}); Output: {out_path}")
    for e in todo:
        session_id = f"dsH_bench_{run_ts}_{e['id']}"
        t0 = time.time()
        rec = run_one(e, session_id, run_ts, out_path, system_prompt, tools)
        wall = time.time() - t0
        resp_len = rec["response_chars"] or 0
        print(f"[deepseekHarness] Q{e['id']:>3} (T{e['tier']}) ok={rec['error'] is None} "
              f"toks={rec['token_usage']['total_tokens']:>5} chars={resp_len:>4} "
              f"ms={rec['latency_ms']:>6} wall={wall:6.1f}s")
    print(f"[deepseekHarness] Fertig: {out_path}")

if __name__ == "__main__":
    main()
