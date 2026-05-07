import os
import sys

# Fügt das aktuelle Verzeichnis (src) zum Python-Pfad hinzu
sys.path.append(os.path.dirname(os.path.abspath(__file__)))

from fastapi import FastAPI, HTTPException
from pydantic import BaseModel
from typing import Any, Dict

# Jetzt klappen die Importe sauber
from tools.module_tools import search_modules, get_module_full_details
from tools.sdg_tools import list_all_sdgs, get_modules_by_sdg
from tools.cert_tools import list_certificates, get_certificate_structure

app = FastAPI(title="SDG-Campus Tool Server")

# Mapping der Tool-Namen auf die echten Funktionen
TOOLS = {
    "search_modules": search_modules,
    "get_module_full_details": get_module_full_details,
    "list_all_sdgs": list_all_sdgs,
    "get_modules_by_sdg": get_modules_by_sdg,
    "list_certificates": list_certificates,
    "get_certificate_structure": get_certificate_structure
}

class ToolCall(BaseModel):
    function: str
    arguments: Dict[str, Any]

@app.post("/execute")
async def execute_tool(call: ToolCall):
    if call.function not in TOOLS:
        raise HTTPException(status_code=404, detail=f"Tool {call.function} nicht gefunden")
    
    try:
        # Führt die Python-Funktion mit den von der KI gelieferten Argumenten aus
        result = TOOLS[call.function](**call.arguments)
        return {"status": "success", "data": result}
    except Exception as e:
        return {"status": "error", "message": str(e)}

if __name__ == "__main__":
    import uvicorn
    # host 0.0.0.0 ist wichtig für Docker 
    uvicorn.run(app, host="0.0.0.0", port=5000)