import os
import sys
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
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel
from typing import Any, Dict
from slowapi import Limiter, _rate_limit_exceeded_handler
from slowapi.util import get_remote_address

# Vorhandene Tools importieren
from tools.module_tools import search_modules, get_module_full_details
from tools.sdg_tools import list_all_sdgs, get_modules_by_sdg

# KORREKTUR: Alle Zertifikats-Tools vollständig importieren
from tools.cert_tools import (
    list_certificates, 
    get_certificate_structure,
    search_certificates,
    get_certificates_by_module,
    check_certificate_progress
)

app = FastAPI(title="SDG-Campus Tool Server")

# === CORS: Nur erlaubte Origins ===
app.add_middleware(
    CORSMiddleware,
    allow_origins=["http://moodle:80", "http://localhost:8080", "https://sdg-campus.de"],
    allow_credentials=True,
    allow_methods=["POST", "GET"],
    allow_headers=["Content-Type"],
)

# === Rate-Limiting: 20 req/min pro IP ===
limiter = Limiter(key_func=get_remote_address)
app.state.limiter = limiter
app.add_exception_handler(429, _rate_limit_exceeded_handler)

# === Security-Header Middleware ===
@app.middleware("http")
async def add_security_headers(request: Request, call_next):
    response = await call_next(request)
    response.headers["X-Content-Type-Options"] = "nosniff"
    response.headers["X-Frame-Options"] = "DENY"
    response.headers["Referrer-Policy"] = "strict-origin-when-cross-origin"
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
    "check_certificate_progress": check_certificate_progress
}

class ToolCall(BaseModel):
    function: str
    arguments: Dict[str, Any]

@app.post("/execute")
@limiter.limit("20/minute")
async def execute_tool(request: Request, call: ToolCall):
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
async def health_check():
    """Health check endpoint for Docker and monitoring."""
    try:
        from db_manager import get_db_cursor
        with get_db_cursor() as cur:
            cur.execute("SELECT 1")
        return {"status": "healthy", "database": "connected"}
    except Exception as e:
        logger.error(f"Health check failed: {str(e)}")
        raise HTTPException(status_code=503, detail={"status": "unhealthy", "error": str(e)})

if __name__ == "__main__":
    import uvicorn
    # host 0.0.0.0 ist wichtig für Docker 
    uvicorn.run(app, host="0.0.0.0", port=5000)