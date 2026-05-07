from db_manager import get_db_cursor

def list_all_sdgs():
    """Gibt eine Liste aller 17 Sustainable Development Goals zurück."""
    with get_db_cursor() as cur:
        # KORREKTUR: color_code statt description (passend zu 02_insert_sdg.sql)
        cur.execute("SELECT id, title, color_code FROM sdgs ORDER BY id ASC")
        return cur.fetchall()

def get_modules_by_sdg(sdg_id: int):
    """
    Findet alle Module, die primär einem bestimmten SDG zugeordnet sind.
    """
    with get_db_cursor() as cur:
        # KORREKTUR: origin_university statt university
        sql = """
            SELECT module_code, module_name, course_type, origin_university 
            FROM modules 
            WHERE sdg_id = %s
        """
        cur.execute(sql, (sdg_id,))
        return cur.fetchall()
