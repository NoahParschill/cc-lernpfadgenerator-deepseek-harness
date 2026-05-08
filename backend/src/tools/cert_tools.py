from db_manager import get_db_cursor

def list_certificates():
    """Listet alle verfügbaren Zertifikate auf."""
    with get_db_cursor() as cur:
        cur.execute("SELECT id, name, required_ects, description FROM certificates")
        return cur.fetchall()

def get_certificate_structure(cert_id: int):
    """
    Zeigt Details zu einem Zertifikat und listet alle anrechenbaren Module auf.
    """
    with get_db_cursor() as cur:
        sql = """
            SELECT c.name as cert_name, m.module_code, m.module_name, m.ects_credits
            FROM certificates AS c
            JOIN certificate_modules AS cm ON c.id = cm.certificate_id
            JOIN modules AS m ON cm.module_id = m.id
            WHERE c.id = %s
        """
        cur.execute(sql, (cert_id,))
        return cur.fetchall()

def search_certificates(query: str):
    """Sucht nach Zertifikaten basierend auf dem Namen oder der Beschreibung."""
    with get_db_cursor() as cur:
        sql = """
            SELECT id, name, required_ects, description
            FROM certificates
            WHERE name ILIKE %s OR description ILIKE %s
        """
        search_term = f"%{query}%"
        cur.execute(sql, (search_term, search_term))
        return cur.fetchall()

def get_certificates_by_module(module_id: int):
    """Findet alle Zertifikate, für die ein bestimmtes Modul angerechnet werden kann."""
    with get_db_cursor() as cur:
        sql = """
            SELECT c.id, c.name, c.required_ects
            FROM certificates c
            JOIN certificate_modules cm ON c.id = cm.certificate_id
            WHERE cm.module_id = %s
        """
        cur.execute(sql, (module_id,))
        return cur.fetchall()

def check_certificate_progress(cert_id: int, completed_module_ids: list):
    """Berechnet die bereits gesammelten ECTS für ein Zertifikat."""
    if not completed_module_ids:
        return {"total_ects": 0, "missing_ects": 10} # Default aus Tabelle 05

    with get_db_cursor() as cur:
        sql = """
            SELECT SUM(m.ects_credits) as current_ects
            FROM modules m
            JOIN certificate_modules cm ON m.id = cm.module_id
            WHERE cm.certificate_id = %s AND m.id = ANY(%s)
        """
        cur.execute(sql, (cert_id, completed_module_ids))
        result = cur.fetchone()
        current_ects = result['current_ects'] if result and result['current_ects'] else 0

        # Hole die benötigten ECTS für das Zertifikat
        cur.execute("SELECT required_ects FROM certificates WHERE id = %s", (cert_id,))
        cert_info = cur.fetchone()
        required_ects = cert_info['required_ects'] if cert_info else 10

        return {
            "total_ects": current_ects,
            "missing_ects": max(0, required_ects - current_ects),
            "required_ects": required_ects
        }
