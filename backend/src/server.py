from mcp.server.fastmcp import FastMCP
# Importiere deine Tools
from .tools.module_tools import search_modules, get_module_full_details
from .tools.sdg_tools import list_all_sdgs, get_modules_by_sdg
from .tools.cert_tools import list_certificates, get_certificate_structure

# Erstelle den Server-Instance
mcp = FastMCP("SDG-Campus-Explorer")

# Registrierung der Funktionen als Tools
mcp.tool()(search_modules)
mcp.tool()(get_module_full_details)
mcp.tool()(list_all_sdgs)
mcp.tool()(get_modules_by_sdg)
mcp.tool()(list_certificates)
mcp.tool()(get_certificate_structure)

if __name__ == "__main__":
    mcp.run()