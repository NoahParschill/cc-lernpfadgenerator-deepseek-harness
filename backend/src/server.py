import os
import sys
import re
import logging

# Configure logging
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s %(levelname)s %(name)s %(message)s'
)
logger = logging.getLogger(__name__)

# Fügt das aktuelle Verzeichnis (src) zum Python-Pfad hinzu
sys.path.append(os.path.dirname(os.path.abspath(__file__)))

from fastapi import FastAPI, HTTPException, Request
from fastapi.responses import JSONResponse
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel
from typing import Any, Dict
from slowapi import Limiter, _rate_limit_exceeded_handler
from slowapi.util import get_remote_address
from slowapi.errors import RateLimitExceeded

# Vorhandene Tools importieren
from tools.module_tools import search_modules, get_module_full_details, search_modules_fuzzy, get_recommendations_by_keywords, compare_modules, get_modules_by_semester, calculate_workload, match_modules_by_interests
from tools.sdg_tools import list_all_sdgs, get_modules_by_sdg

# KORREKTUR: Alle Zertifikats-Tools vollständig importieren
from tools.cert_tools import (
    list_certificates, 
    get_certificate_structure,
    search_certificates,
    get_certificates_by_module,
    check_certificate_progress,
    certificate_dashboard,
)
from tools.pdf_tools import generate_plan_pdf
from tools.diagram_tools import generate_learning_path_diagram
from tools.saved_paths_tools import save_learning_path, get_saved_learning_paths, delete_learning_path
from tools.stats_tools import get_sdg_statistics, filter_modules, check_progress, get_semester_overview, find_modules_by_criteria, translate_text

limiter = Limiter(key_func=get_remote_address)
app = FastAPI(title="SDG-Campus Tool Server")
app.state.limiter = limiter
app.add_exception_handler(RateLimitExceeded, _rate_limit_exceeded_handler)

# ─── CORS ──────────────────────────────────────────────────────────
app.add_middleware(
    CORSMiddleware,
    allow_origins=[
        "https://sdg-campus.de",
        "http://localhost:8080",
    ],
    allow_credentials=True,
    allow_methods=["POST", "GET"],
    allow_headers=["Content-Type", "Authorization"],
)

# ─── Security Headers Middleware ───────────────────────────────────
BACKEND_SECRET = os.getenv("BACKEND_SECRET", "")

@app.middleware("http")
async def add_security_headers(request: Request, call_next):
    # Shared-Secret: Alle Endpoints pruefen (ausser /health)
    if request.url.path != "/health":
        provided = request.headers.get("X-Backend-Secret", "")
        if not BACKEND_SECRET or provided != BACKEND_SECRET:
            return JSONResponse(status_code=403, content={"error": "Forbidden"})
    response = await call_next(request)
    response.headers["X-Content-Type-Options"] = "nosniff"
    response.headers["X-Frame-Options"] = "DENY"
    response.headers["X-XSS-Protection"] = "1; mode=block"
    response.headers["Strict-Transport-Security"] = "max-age=31536000; includeSubDomains"
    response.headers["Cache-Control"] = "no-store"
    return response

# KORREKTUR: Alle importierten Tools in das Dictionary eintragen
# Nur Tools, die hier gelistet sind, können von der KI über PHP aufgerufen werden!
TOOLS = {
    "search_modules": search_modules,
    "get_module_full_details": get_module_full_details,
    "list_all_sdgs": list_all_sdgs,
    "get_modules_by_sdg": get_modules_by_sdg,
    "list_certificates": list_certificates,
    "get_certificate_structure": get_certificate_structure,
    # --- NEUE ZERTIFIKATS TOOLS ---
    "search_certificates": search_certificates,
    "get_certificates_by_module": get_certificates_by_module,
    "check_certificate_progress": check_certificate_progress,
    "generate_plan_pdf": generate_plan_pdf,
    "generate_learning_path_diagram": generate_learning_path_diagram,
    "search_modules_fuzzy": search_modules_fuzzy,
    "get_recommendations_by_keywords": get_recommendations_by_keywords,
    "list_tools": lambda: list(TOOLS.keys()),
    "save_learning_path": save_learning_path,
    "get_saved_learning_paths": get_saved_learning_paths,
    "delete_learning_path": delete_learning_path,
    "compare_modules": compare_modules,
    "get_modules_by_semester": get_modules_by_semester,
    "calculate_workload": calculate_workload,
    "certificate_dashboard": certificate_dashboard,
    "match_modules_by_interests": match_modules_by_interests,
    "get_sdg_statistics": get_sdg_statistics,
    "filter_modules": filter_modules,
    "check_progress": check_progress,
    "get_semester_overview": get_semester_overview,
    "find_modules_by_criteria": find_modules_by_criteria,
    "translate_text": translate_text,
}
 
class ToolCall(BaseModel):
    function: str
    arguments: Dict[str, Any]

@app.post("/execute")
@limiter.limit("30/minute")
async def execute_tool(request: Request, call: ToolCall):
    # Input-Validierung
    if not re.match(r'^[a-z][a-z0-9_]*$', call.function):
        raise HTTPException(status_code=400, detail="Invalid function name")
    if len(str(call.arguments)) > 10000:
        raise HTTPException(status_code=400, detail="Arguments too large")
    if call.function not in TOOLS:
        logger.warning(f"Tool not found: {call.function}")
        raise HTTPException(status_code=404, detail=f"Tool {call.function} nicht gefunden")
    
    try:
        logger.info(f"Executing tool: {call.function} with args: {call.arguments}")
        result = TOOLS[call.function](**call.arguments)
        return {"status": "success", "data": result}
    except HTTPException:
        raise  # Re-raise HTTP exceptions so they keep their status code
    except Exception as e:
        logger.error(f"Error executing {call.function}: {str(e)}", exc_info=True)
        raise HTTPException(
            status_code=500,
            detail={"error": "internal_error", "message": str(e)}
        )

@app.get("/health")
@limiter.limit("10/minute")
async def health_check(request: Request):
    """Health check endpoint for Docker and monitoring."""
    try:
        from db_manager import get_db_cursor
        with get_db_cursor() as cur:
            cur.execute("SELECT 1")
        return {"status": "healthy", "database": "connected"}
    except Exception as e:
        logger.error(f"Health check failed: {str(e)}")
        raise HTTPException(status_code=503, detail={"status": "unhealthy", "error": str(e)})

@app.get("/learning-path")
@limiter.limit("30/minute")
async def learning_path(request: Request, cert_id: int, plan: str = "", done: str = ""):
    """Liefert Modul-Struktur als JSON fürs Diagramm."""
    result = generate_learning_path_diagram(
        cert_id,
        plan_module_ids=plan.split("|") if plan else None,
        completed_module_ids=done.split("|") if done else [],
    )
    if "error" in result:
        raise HTTPException(status_code=404, detail=result["error"])
    return {
        "cert_name": result["cert_name"],
        "completed_ects": result["completed_ects"],
        "required_ects": result["required_ects"],
        "missing_ects": result["missing_ects"],
        "total_modules": result["total_modules"],
        "completed_modules": result["completed_modules"],
        "modules": [
            {
                "code": r[0],
                "name": r[1],
                "university": r[2],
                "ects": r[3],
                "completed": r[4],
            }
            for r in filter_modules_and_calculate_ects(
                _get_cert_modules(cert_id),
                plan.split("|") if plan else None,
                done.split("|") if done else [],
            )[0]
        ],
    }


def _get_cert_modules(cert_id: int) -> list:
    """Lädt Modul-Daten für ein Zertifikat."""
    from tools.cert_tools import get_certificate_structure

    structure = get_certificate_structure(cert_id)
    return structure if isinstance(structure, list) else structure.get("modules", [])


@app.get("/render-diagram")
@limiter.limit("30/minute")
async def render_diagram(request: Request, cert_id: int, plan: str = "", done: str = "", theme: str = "light"):
    """SVG-Diagramm als HTML-Seite (für iframe/embed)."""
    result = generate_learning_path_diagram(
        cert_id,
        plan_module_ids=plan.split("|") if plan else None,
        completed_module_ids=done.split("|") if done else [],
        theme=theme,
    )
    if "error" in result:
        raise HTTPException(status_code=404, detail=result["error"])
    svg = result["svg"]
    from fastapi.responses import HTMLResponse, Response

    return Response(content=svg, media_type="image/svg+xml")


@app.get("/download-plan")
@limiter.limit("10/minute")
async def download_plan(request: Request, cert_id: int, completed: str = "", codes: str = "", plan: str = ""):
    """PDF-Lernplan als Download.
    completed: alte kommagetrennte Modul-IDs (deprecated)
    codes: neue pipe-getrennte Modul-Codes (z.B. "SDG7-CH-NAM|SDG4-CH-FLEX")
    plan: pipe-getrennte Plan-Modul-Codes (nur diese anzeigen)
    """
    from fastapi.responses import Response
    import base64
    completed_ids = []
    plan_ids = None
    if plan:
        plan_ids = plan.split("|")
        completed_ids = codes.split("|") if codes else []
    elif codes:
        completed_ids = codes.split("|")
    else:
        completed_ids = [int(x) for x in completed.split(",") if x.strip().isdigit()] if completed else []
    result = generate_plan_pdf(cert_id, completed_ids, plan_ids)
    if "error" in result:
        raise HTTPException(status_code=404, detail=result["error"])
    pdf_bytes = base64.b64decode(result["base64"])
    return Response(
        content=pdf_bytes,
        media_type="application/pdf",
        headers={"Content-Disposition": f'attachment; filename="{result["filename"]}"'}
    )

if __name__ == "__main__":
    import uvicorn
    # host 0.0.0.0 ist wichtig für Docker 
    uvicorn.run(app, host="0.0.0.0", port=5000)


# ─── Saved Learning Paths (REST-Endpunkte für Frontend) ─────────────
@app.get("/saved-paths")
@limiter.limit("30/minute")
async def api_get_saved_paths(request: Request, session_id: str = ""):
    return {"status": "success", "data": get_saved_learning_paths(session_id)}

@app.post("/save-path")
@limiter.limit("30/minute")
async def api_save_path(request: Request, session_id: str = "", cert_id: int = 0,
                        cert_name: str = "", plan_module_codes: str = "",
                        completed_module_codes: str = "", label: str = ""):
    plan = [c.strip() for c in plan_module_codes.split(",") if c.strip()] if plan_module_codes else []
    done = [c.strip() for c in completed_module_codes.split(",") if c.strip()] if completed_module_codes else []
    result = save_learning_path(session_id, cert_id, cert_name, plan, done, label)
    return {"status": "success", "data": result}

@app.delete("/saved-paths/{path_id}")
@limiter.limit("30/minute")
async def api_delete_path(request: Request, path_id: int):
    result = delete_learning_path(path_id)
    return {"status": "success" if "error" not in result else "error", "data": result}