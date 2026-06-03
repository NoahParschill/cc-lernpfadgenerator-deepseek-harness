from db_manager import get_db_cursor
from tools.module_tools import resolve_module_identifiers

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
            SELECT c.name as cert_name, m.module_code, m.module_name, m.ects_credits, m.origin_university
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
    """Berechnet die bereits gesammelten ECTS für ein Zertifikat.
    completed_module_ids kann Modul-IDs (int), Modul-Codes (str wie "SDG7-CH-NAM") oder Modulnamen enthalten."""
    completed_module_ids = resolve_module_identifiers(completed_module_ids or [])
    with get_db_cursor() as cur:
        # Konvertiere Modul-Codes zu IDs falls nötig
        str_ids = [str(x) for x in (completed_module_ids or [])]
        sql_ids = []
        if str_ids:
            # Prüfe ob es Codes (Strings mit Buchstaben) oder IDs (nur Ziffern) sind
            has_codes = any(not s.isdigit() for s in str_ids)
            if has_codes:
                cur.execute("SELECT id, module_code FROM modules WHERE module_code = ANY(%s)", (str_ids,))
                rows = cur.fetchall()
                sql_ids = [r['id'] for r in rows]
                # Numerische Einträge, die keinem Modul-Code entsprechen, als direkte IDs hinzufügen
                found_codes = {r['module_code'] for r in rows}
                for s in str_ids:
                    if s.isdigit() and s not in found_codes:
                        sql_ids.append(int(s))
            else:
                sql_ids = [int(s) for s in str_ids if s.isdigit()]
        cur.execute("""
            SELECT 
                c.required_ects,
                COALESCE(SUM(m.ects_credits) FILTER (WHERE m.id = ANY(%s)), 0) as current_ects
            FROM certificates c
            LEFT JOIN certificate_modules cm ON c.id = cm.certificate_id
            LEFT JOIN modules m ON cm.module_id = m.id
            WHERE c.id = %s
            GROUP BY c.required_ects
        """, (sql_ids if sql_ids else [], cert_id))
        
        row = cur.fetchone()
        if not row:
            return {"total_ects": 0, "missing_ects": 0, "required_ects": 0, "error": "Certificate not found"}
        
        current_ects = float(row['current_ects'] or 0)
        required_ects = row['required_ects']
        
        return {
            "total_ects": current_ects,
            "missing_ects": max(0, required_ects - current_ects),
            "required_ects": required_ects
        }


def certificate_dashboard(completed_module_codes: list = None) -> list:
    """Zeigt Fortschritt für ALLE Zertifikate auf einmal."""
    codes = resolve_module_identifiers(completed_module_codes or [])
    with get_db_cursor() as cur:
        cur.execute("""
            SELECT c.id, c.name, c.required_ects, c.description,
                   COUNT(cm.module_id) AS total_modules,
                   COALESCE(SUM(m.ects_credits), 0) AS total_possible_ects
            FROM certificates c
            LEFT JOIN certificate_modules cm ON c.id = cm.certificate_id
            LEFT JOIN modules m ON cm.module_id = m.id
            GROUP BY c.id, c.name, c.required_ects, c.description
            ORDER BY c.name
        """)
        certificates = cur.fetchall()

        if not codes:
            return [
                {
                    "id": c["id"], "name": c["name"],
                    "required_ects": c["required_ects"],
                    "description": c["description"],
                    "total_modules": c["total_modules"],
                    "total_possible_ects": float(c["total_possible_ects"]),
                    "completed_ects": 0,
                    "missing_ects": c["required_ects"],
                    "progress_percent": 0,
                    "completed_module_codes": [],
                }
                for c in certificates
            ]

        # Alle anrechenbaren Module für ALLE Zertifikate auf einmal laden
        cert_ids = [c["id"] for c in certificates]
        cur.execute("""
            SELECT cm.certificate_id, m.module_code, m.ects_credits
            FROM certificate_modules cm
            JOIN modules m ON cm.module_id = m.id
            WHERE cm.certificate_id = ANY(%s)
              AND m.module_code = ANY(%s)
        """, (cert_ids, codes))
        completed_rows = cur.fetchall()

        # Gruppiere nach cert_id
        from collections import defaultdict
        by_cert = defaultdict(list)
        for r in completed_rows:
            by_cert[r["certificate_id"]].append(r)

        result = []
        for c in certificates:
            done = by_cert.get(c["id"], [])
            completed_ects = sum(float(m["ects_credits"] or 0) for m in done)
            completed_codes = [m["module_code"] for m in done]
            required = c["required_ects"]
            progress = min(100, round(completed_ects / required * 100)) if required > 0 else 0
            result.append({
                "id": c["id"], "name": c["name"],
                "required_ects": required, "description": c["description"],
                "total_modules": c["total_modules"],
                "total_possible_ects": float(c["total_possible_ects"]),
                "completed_ects": completed_ects,
                "missing_ects": max(0, required - completed_ects),
                "progress_percent": progress,
                "completed_module_codes": completed_codes,
            })
        return result
