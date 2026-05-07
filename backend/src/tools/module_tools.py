from db_manager import get_db_cursor

def search_modules(query: str):
    """
    Sucht nach Modulen basierend auf dem Namen oder dem Modul-Code.
    """
    with get_db_cursor() as cur:
        # KORREKTUR: origin_university statt university
        sql = """
            SELECT id, module_code, module_name, origin_university, ects_credits 
            FROM modules 
            WHERE module_name ILIKE %s OR module_code ILIKE %s
            LIMIT 10
        """
        search_term = f"%{query}%"
        cur.execute(sql, (search_term, search_term))
        return cur.fetchall()

def get_module_full_details(module_id: int):
    """
    Liefert alle Informationen zu einem Modul.
    """
    with get_db_cursor() as cur:
        sql = """
            SELECT m.*, d.abstract, d.learning_outcomes, d.competencies, 
                   d.content_structure, d.exam_type, d.literature
            FROM modules AS m
            LEFT JOIN module_details AS d ON m.id = d.module_id
            WHERE m.id = %s
        """
        cur.execute(sql, (module_id,))
        return cur.fetchone()
