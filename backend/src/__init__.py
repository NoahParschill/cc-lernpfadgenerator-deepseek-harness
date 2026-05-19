# Optional: Direkter Zugriff auf den db_manager
from .db_manager import get_db_connection, get_db_cursor

# Re-export all tools for convenience
from .tools.module_tools import search_modules, get_module_full_details
from .tools.sdg_tools import list_all_sdgs, get_modules_by_sdg
from .tools.cert_tools import (
    list_certificates,
    get_certificate_structure,
    search_certificates,
    get_certificates_by_module,
    check_certificate_progress,
)