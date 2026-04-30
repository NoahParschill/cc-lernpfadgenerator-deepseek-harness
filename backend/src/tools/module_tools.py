from ..db_manager import get_db_cursor

def search_modules(query: str):
    """
    Sucht nach Modulen basierend auf dem Namen oder dem Modul-Code.
    Nutzt den trgm-Index für eine effiziente Suche.
    """
    with get_db_cursor() as cur:
        # Suche in module_name und module_code
        sql = """
            SELECT id, module_code, module_name, university, ects_credits 
            FROM modules 
            WHERE module_name ILIKE %s OR module_code ILIKE %s
            LIMIT 10
        """
        search_term = f"%{query}%"
        cur.execute(sql, (search_term, search_term))
        return cur.fetchall()

def get_module_full_details(module_id: int):
    """
    Liefert alle Informationen zu einem Modul, inklusive Lernzielen, 
    Inhaltsstruktur und Literatur aus der Detail-Tabelle.
    """
    with get_db_cursor() as cur:
        # Join zwischen modules und module_details
        sql = """
            SELECT m.*, d.abstract, d.learning_outcomes, d.competencies, 
                   d.content_structure, d.exam_type, d.literature
            FROM modules m
            LEFT JOIN module_details d ON m.id = d.module_id
            WHERE m.id = %s
        """
        cur.execute(sql, (module_id,))
        return cur.fetchone()