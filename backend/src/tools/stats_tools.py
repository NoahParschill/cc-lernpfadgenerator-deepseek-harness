"""
stats_tools.py — Spezialisierte Statistik- und Filter-Tools.
Entlastet das KI-Modell von Berechnungen, indem Aggregationen
und Filter direkt in der Datenbank ausgefuehrt werden.
Design-Prinzip: Berechnung im Backend, Formulierung im Model.
"""
from db_manager import get_db_cursor


def get_sdg_statistics():
    """Liefert Durchschnitts-ECTS, Modul-Anzahl und Top/Bottom-Ranking pro SDG."""
    with get_db_cursor() as cur:
        cur.execute("""
            SELECT s.id, s.title,
                   COUNT(m.id) AS module_count,
                   COALESCE(AVG(m.ects_credits), 0) AS avg_ects,
                   COALESCE(SUM(m.ects_credits), 0) AS total_ects
            FROM sdgs s
            LEFT JOIN modules m ON m.sdg_id = s.id
            GROUP BY s.id, s.title
            ORDER BY avg_ects DESC
        """)
        rows = cur.fetchall()
    sdgs = []
    for r in rows:
        sdgs.append({
            "sdg_id": r["id"], "title": r["title"],
            "module_count": r["module_count"],
            "avg_ects": round(r["avg_ects"], 1),
            "total_ects": r["total_ects"],
        })
    sorted_by_avg = sorted(sdgs, key=lambda x: x["avg_ects"], reverse=True)
    return {
        "sdgs": sdgs,
        "top3_by_avg_ects": [s["sdg_id"] for s in sorted_by_avg[:3]],
        "top3_names": [s["title"] for s in sorted_by_avg[:3]],
        "bottom3_by_avg_ects": [s["sdg_id"] for s in sorted_by_avg[-3:]],
        "bottom3_names": [s["title"] for s in sorted_by_avg[-3:]],
    }


def filter_modules(starts_with=None, university=None, min_ects=None,
                   max_ects=None, course_type=None):
    """Filtert Module nach Kriterien."""
    query = "SELECT * FROM modules WHERE 1=1"
    params = []
    if starts_with:
        query += " AND module_name ILIKE %s"
        params.append(f"{starts_with}%")
    if university:
        query += " AND origin_university ILIKE %s"
        params.append(f"%{university}%")
    if min_ects is not None:
        query += " AND ects_credits >= %s"
        params.append(float(min_ects))
    if max_ects is not None:
        query += " AND ects_credits <= %s"
        params.append(float(max_ects))
    if course_type:
        query += " AND course_type ILIKE %s"
        params.append(f"%{course_type}%")
    with get_db_cursor() as cur:
        cur.execute(query, params)
        rows = cur.fetchall()
    modules = []
    for r in rows:
        modules.append({
            "code": r["module_code"], "name": r["module_name"],
            "ects": r["ects_credits"], "university": r["origin_university"],
            "course_type": r["course_type"],
        })
    return {
        "count": len(modules), "modules": modules,
        "total_ects": sum(m["ects"] for m in modules if m["ects"] is not None),
    }


def check_progress(completed_module_names=None):
    """Zertifikatsfortschritt aus Modul-NAMEN (nicht Codes)."""
    from tools.cert_tools import check_certificate_progress
    from tools.module_tools import search_modules
    completed_codes = []
    if completed_module_names:
        for name in completed_module_names:
            results = search_modules(name, limit=1)
            if results and isinstance(results, list) and len(results) > 0:
                code = results[0].get("module_code")
                if code:
                    completed_codes.append(code)
    progress = check_certificate_progress(1, completed_codes)
    return {
        "completed_ects": progress.get("completed_ects", 0),
        "required_ects": progress.get("required_ects", 10),
        "missing_ects": progress.get("missing_ects", 10),
        "completed_modules": completed_module_names or [],
        "can_achieve_certificate": progress.get("completed_ects", 0) >= 10,
    }


def get_semester_overview(semester=1):
    """SDG-Uebersicht: Challenges, Module pro SDG."""
    with get_db_cursor() as cur:
        cur.execute("""
            SELECT m.sdg_id, s.title,
                   COUNT(*) FILTER (WHERE m.course_type ILIKE '%%challenge%%') AS challenges,
                   COUNT(*) AS total_modules
            FROM modules m
            LEFT JOIN sdgs s ON m.sdg_id = s.id
            GROUP BY m.sdg_id, s.title
            ORDER BY challenges DESC
        """)
        rows = cur.fetchall()
    sdg_data = []
    for r in rows:
        sdg_data.append({
            "sdg_id": r["sdg_id"], "title": r["title"],
            "challenges": r["challenges"], "modules": r["total_modules"],
        })
    best = max(rows, key=lambda r: r["challenges"]) if rows else None
    return {
        "semester": semester,
        "total_modules": sum(r["total_modules"] for r in rows),
        "total_challenges": sum(r["challenges"] for r in rows),
        "sdgs": sdg_data,
        "best_challenge_ratio_sdg": best["sdg_id"] if best else None,
        "best_challenge_ratio_title": best["title"] if best else None,
    }


def find_modules_by_criteria(ects=None, university=None, course_type=None):
    """Sehr spezifische Suche nach ECTS, Universität und Kurstyp.

    Args:
        ects: Genauer ECTS-Wert (z.B. 2.5)
        university: Universität (z.B. 'RWTH', 'TU Hamburg')
        course_type: Kurstyp (Grundlage, Vertiefung, Challenge, Einführung)
    """
    query = "SELECT * FROM modules WHERE 1=1"
    params = []
    if ects is not None:
        query += " AND ects_credits = %s"
        params.append(float(ects))
    if university:
        query += " AND origin_university ILIKE %s"
        params.append(f"%{university}%")
    if course_type:
        query += " AND course_type ILIKE %s"
        params.append(f"%{course_type}%")
    with get_db_cursor() as cur:
        cur.execute(query, params)
        rows = cur.fetchall()
    results = [
        f"{r['module_name']} - {r['ects_credits']} ECTS - {r['origin_university']}"
        for r in rows
    ]
    return {"count": len(rows), "results": results}


def translate_text(text="", target_lang="en"):
    """Uebersetzt Text in die Zielsprache via kiconnect API (gpt-5.4-mini).
    
    Behaelt Formatierung, Markdown, Tool-Tags und Zeilenumbrueche bei.
    Uebersetzt NUR natuerliche Sprache — Code, JSON, Tags bleiben unveraendert.
    
    Args:
        text: Der zu uebersetzende Text
        target_lang: Zielsprache (en, de, es, fr, ...)
    """
    import os, json
    from urllib import request as urllib_request
    
    if not text or not text.strip():
        return {"translated": text}
    
    api_key = os.getenv("API_KEY", "") or os.getenv("MISTRAL_API_KEY", "")
    if not api_key:
        return {"error": "API_KEY not configured for translation"}
    
    # Chunk text into ~2000 char pieces to avoid token limits
    chunks = []
    current = ""
    for line in text.split("\n"):
        if len(current) + len(line) > 1800:
            if current:
                chunks.append(current)
            current = line
        else:
            current += "\n" + line if current else line
    if current:
        chunks.append(current)
    
    translated_chunks = []
    translate_prompt = (
        f"You are a translator. Translate the following text to {target_lang}. "
        "Keep ALL formatting, markdown, lists, options, tool calls, linebreaks, and emoji exactly as-is. "
        "Only translate natural language words. Do NOT change code, JSON, URLs, or tool tags. "
        "The text may contain module names and SDG titles - translate those too. "
        "Return ONLY the translated text. No explanations."
    )
    for i, chunk in enumerate(chunks):
        messages = [
            {"role": "system", "content": translate_prompt},
            {"role": "user", "content": chunk}
        ]
        
        payload = json.dumps({
            "model": "gpt-5.4-mini",
            "messages": messages,
            "temperature": 0.1,
            "max_tokens": 3000
        }).encode("utf-8")
        
        req = urllib_request.Request(
            "https://chat.kiconnect.nrw/api/v1/chat/completions",
            data=payload,
            headers={
                "Content-Type": "application/json",
                "Authorization": f"Bearer {api_key}"
            }
        )
        
        try:
            resp = urllib_request.urlopen(req, timeout=30)
            data = json.loads(resp.read().decode("utf-8"))
            translated = data["choices"][0]["message"]["content"]
            translated_chunks.append(translated)
        except Exception as e:
            return {"error": f"Translation failed: {str(e)}"}
    
    result = "\n".join(translated_chunks)
    return {"translated": result, "source_lang": "auto", "target_lang": target_lang}
