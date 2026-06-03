import re
from db_manager import get_db_cursor


def resolve_module_identifier(identifier: str) -> str:
    """Akzeptiert Modul-Name ODER Code, gibt den Code zurueck."""
    if not identifier:
        return identifier
    if re.match(r"^SDG\d+-[A-Z]", str(identifier).upper()):
        return str(identifier).upper()
    with get_db_cursor() as cur:
        cur.execute(
            "SELECT module_code FROM modules WHERE module_name ILIKE %s LIMIT 1",
            (f"%{identifier}%",),
        )
        row = cur.fetchone()
        if row:
            return row["module_code"]
    return str(identifier)


def resolve_module_identifiers(identifiers: list) -> list:
    if not identifiers:
        return identifiers
    return [resolve_module_identifier(i) for i in identifiers]


def search_modules(query: str, limit: int = 10):
    """
    Sucht nach Modulen basierend auf dem Namen oder dem Modul-Code.
    Bei * oder leerem Query: gibt alle Module zurück.
    """
    with get_db_cursor() as cur:
        # Wildcard/leere Query = alle Module (limit auf 50 erhöhen)
        query = query.strip() if query else ""
        if not query or query == "*":
            sql = """
                SELECT id, module_code, module_name, origin_university, ects_credits 
                FROM modules 
                ORDER BY module_code ASC
                LIMIT 50
            """
            cur.execute(sql)
            return cur.fetchall()

        sql = """
            SELECT id, module_code, module_name, origin_university, ects_credits 
            FROM modules 
            WHERE module_name ILIKE %s OR module_code ILIKE %s
            LIMIT %s
        """
        search_term = f"%{query}%"
        cur.execute(sql, (search_term, search_term, limit))
        return cur.fetchall()


def search_modules_fuzzy(query: str, limit: int = 10, threshold: float = 0.2):
    """
    Tippfehler-tolerante Suche mit pg_trgm similarity.
    Sucht über module_name (weight 1.0), module_code (weight 0.7)
    und ggf. module_details.abstract (weight 0.5).
    """
    with get_db_cursor() as cur:
        # Gewichtete Similarity-Suche
        sql = """
            SELECT DISTINCT ON (m.id)
                m.id,
                m.module_code,
                m.module_name,
                m.origin_university,
                m.ects_credits,
                GREATEST(
                    COALESCE(similarity(m.module_name, %s), 0) * 1.0,
                    COALESCE(similarity(m.module_code, %s), 0) * 0.7
                ) AS sim
            FROM modules m
            WHERE
                similarity(m.module_name, %s) >= %s
                OR similarity(m.module_code, %s) >= %s
            ORDER BY m.id, sim DESC
            LIMIT %s
        """
        cur.execute(sql, (
            query, query,          # für GREATEST-Berechnung
            query, threshold,      # module_name filter
            query, threshold,      # module_code filter
            limit,
        ))
        results = cur.fetchall()

        # Falls nix gefunden -> Fallback auf ILIKE-Suche
        if not results:
            return search_modules(query, limit)

        return results


def compare_modules(module_codes: list) -> list:
    """Vergleicht mehrere Module Side-by-Side anhand ihrer Codes oder Namen."""
    if not module_codes:
        return []
    module_codes = resolve_module_identifiers(module_codes)
    with get_db_cursor() as cur:
        placeholders = ",".join(["%s"] * len(module_codes))
        cur.execute(f"""
            SELECT m.module_code, m.module_name, m.course_type, m.ects_credits,
                   m.origin_university, m.workload_total_hours, d.exam_type,
                   s.title AS sdg_name, d.abstract, m.course_url, d.learning_outcomes,
                   d.competencies, d.content_structure
            FROM modules m
            JOIN sdgs s ON m.sdg_id = s.id
            LEFT JOIN module_details d ON m.id = d.module_id
            WHERE m.module_code IN ({placeholders})
            ORDER BY m.module_code
        """, module_codes)
        return cur.fetchall()


def get_modules_by_semester(semester: str = "", limit: int = 30) -> list:
    """Findet Module, die in einem bestimmten Semester starten oder aktiv sind."""
    with get_db_cursor() as cur:
        if semester:
            cur.execute("""
                SELECT m.id, m.module_code, m.module_name, m.course_type,
                       m.ects_credits, m.origin_university, m.workload_total_hours,
                       d.content_structure, d.abstract
                FROM modules m
                LEFT JOIN module_details d ON m.id = d.module_id
                WHERE d.content_structure ILIKE %s
                   OR d.abstract ILIKE %s
                   OR m.module_name ILIKE %s
                LIMIT %s
            """, (f"%{semester}%", f"%{semester}%", f"%{semester}%", limit))
        else:
            cur.execute("""
                SELECT m.id, m.module_code, m.module_name, m.course_type,
                       m.ects_credits, m.origin_university, m.workload_total_hours,
                       d.content_structure, d.abstract
                FROM modules m
                LEFT JOIN module_details d ON m.id = d.module_id
                WHERE (d.content_structure IS NOT NULL AND d.content_structure != '')
                   OR m.course_type = 'Challenge'
                ORDER BY m.course_type = 'Challenge' DESC, m.module_name
                LIMIT %s
            """, (limit,))
        return cur.fetchall()


def calculate_workload(module_codes: list, weeks: int = 14) -> dict:
    """Berechnet den geschätzten wöchentlichen Arbeitsaufwand für mehrere Module."""
    if not module_codes or weeks <= 0:
        return {"error": "Bitte gültige Modul-Codes und Wochenzahl angeben"}
    module_codes = resolve_module_identifiers(module_codes)

    with get_db_cursor() as cur:
        placeholders = ",".join(["%s"] * len(module_codes))
        cur.execute(f"""
            SELECT module_code, module_name, ects_credits, workload_total_hours, course_type
            FROM modules
            WHERE module_code IN ({placeholders})
        """, module_codes)
        modules = cur.fetchall()

    if not modules:
        return {"error": "Keine Module gefunden"}

    total_ects = 0
    total_hours = 0
    details = []
    for m in modules:
        ects = float(m["ects_credits"]) if m["ects_credits"] else 0
        workload_raw = m["workload_total_hours"]
        if workload_raw:
            try:
                if "-" in str(workload_raw):
                    parts = str(workload_raw).replace("h", "").replace("H", "").split("-")
                    hours = (float(parts[0].strip()) + float(parts[1].strip())) / 2
                else:
                    hours = float(str(workload_raw).replace("h", "").replace("H", "").strip())
            except (ValueError, IndexError):
                hours = ects * 27.5 if ects > 0 else 0
        else:
            hours = ects * 27.5 if ects > 0 else 0

        total_ects += ects
        total_hours += hours
        details.append({
            "module_code": m["module_code"],
            "module_name": m["module_name"],
            "course_type": m["course_type"],
            "ects_credits": ects,
            "workload_hours": round(hours, 1),
            "weekly_hours": round(hours / weeks, 1),
        })

    return {
        "total_modules": len(modules),
        "total_ects": round(total_ects, 1),
        "total_workload_hours": round(total_hours, 1),
        "weeks": weeks,
        "weekly_hours_avg": round(total_hours / weeks, 1),
        "details": details,
    }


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


def get_recommendations_by_keywords(keywords: str, limit: int = 10):
    """
    PostgreSQL Volltext-Suche (tsvector/tsquery, 'german' Konfiguration)
    über module_name + abstract. Ranked by ts_rank, mit SDG-Name.
    """
    with get_db_cursor() as cur:
        sql = """
            SELECT
                m.module_code,
                m.module_name,
                m.ects_credits,
                s.title AS sdg_name,
                ts_rank(
                    to_tsvector('german', m.module_name || ' ' || COALESCE(d.abstract, '')),
                    plainto_tsquery('german', %s)
                ) AS rank
            FROM modules m
            JOIN sdgs s ON m.sdg_id = s.id
            LEFT JOIN module_details d ON m.id = d.module_id
            WHERE
                to_tsvector('german', m.module_name || ' ' || COALESCE(d.abstract, ''))
                @@ plainto_tsquery('german', %s)
            ORDER BY rank DESC
            LIMIT %s
        """
        cur.execute(sql, (keywords, keywords, limit))
        results = cur.fetchall()

        # Falls nix gefunden -> Fallback auf Fuzzy-Suche
        if not results:
            fuzzy_results = search_modules_fuzzy(keywords, limit, 0.15)
            # Format umbauen: module_code, module_name, ects_credits, sdg_name, rank
            formatted = []
            for r in fuzzy_results:
                formatted.append({
                    "module_code": r["module_code"],
                    "module_name": r["module_name"],
                    "ects_credits": r["ects_credits"],
                    "sdg_name": None,
                    "rank": r.get("sim", 0.0),
                })
            return formatted

        return results
