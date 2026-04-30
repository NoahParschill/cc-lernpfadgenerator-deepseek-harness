from ..db_manager import get_db_cursor

def list_certificates():
    """Listet alle verfügbaren Zertifikate und deren benötigte ECTS auf."""
    with get_db_cursor() as cur:
        cur.execute("SELECT id, name, required_ects, description FROM certificates")[cite: 1]
        return cur.fetchall()

def get_certificate_structure(cert_id: int):
    """
    Zeigt Details zu einem Zertifikat und listet alle anrechenbaren Module auf.
    """
    with get_db_cursor() as cur:
        # Join über certificates, certificate_modules und modules[cite: 1]
        sql = """
            SELECT c.name as cert_name, m.module_code, m.module_name, m.ects_credits
            FROM certificates c
            JOIN certificate_modules cm ON c.id = cm.certificate_id
            JOIN modules m ON cm.module_id = m.id
            WHERE c.id = %s
        """
        cur.execute(sql, (cert_id,))
        return cur.fetchall()