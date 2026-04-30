from ..db_manager import get_db_cursor

def list_all_sdgs():
    """Gibt eine Liste aller 17 Sustainable Development Goals zurück."""
    with get_db_cursor() as cur:
        cur.execute("SELECT id, title, description FROM sdgs ORDER BY id ASC")[cite: 1]
        return cur.fetchall()

def get_modules_by_sdg(sdg_id: int):
    """
    Findet alle Module, die primär einem bestimmten SDG zugeordnet sind.
    """
    with get_db_cursor() as cur:
        # Filtert die modules Tabelle nach der sdg_id
        sql = """
            SELECT module_code, module_name, course_type, university 
            FROM modules 
            WHERE sdg_id = %s
        """
        cur.execute(sql, (sdg_id,))
        return cur.fetchall()