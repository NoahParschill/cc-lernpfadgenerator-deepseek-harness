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

    Args:
        query: Suchbegriff
        limit: Maximale Anzahl Ergebnisse (Standard: 10)

    Returns:
        Liste gefundener Module
    """
    with get_db_cursor() as cur:
        cur.execute(
            """
            SELECT m.module_code, m.module_name, m.ects_credits,
                   m.sdg_id, s.title AS sdg_name
            FROM modules m
            LEFT JOIN sdgs s ON m.sdg_id = s.id
            WHERE m.module_name ILIKE %s
               OR m.module_code ILIKE %s
            ORDER BY m.module_name
            LIMIT %s
            """,
            (f"%{query}%", f"%{query}%", limit),
        )
        return cur.fetchall()


def search_modules_fuzzy(query: str, limit: int = 10, threshold: float = 0.25):
    """pg_trgm-Fuzzy-Suche (tolerant gegen Tippfehler)."""
    with get_db_cursor() as cur:
        cur.execute(
            """
            SELECT m.module_code, m.module_name, m.ects_credits,
                   similarity(m.module_name, %s) AS sim
            FROM modules m
            WHERE similarity(m.module_name, %s) > %s
            ORDER BY sim DESC
            LIMIT %s
            """,
            (query, query, threshold, limit),
        )
        return cur.fetchall()


def get_module_full_details(module_id: int):
    """Alle Details inkl. Lernziele, Literatur, Prüfung."""
    with get_db_cursor() as cur:
        cur.execute(
            """
            SELECT m.*, md.*, s.title AS sdg_name
            FROM modules m
            LEFT JOIN module_details md ON m.id = md.module_id
            LEFT JOIN sdgs s ON m.sdg_id = s.id
            WHERE m.id = %s
            """,
            (module_id,),
        )
        row = cur.fetchone()
        if not row:
            return {"error": f"Modul mit ID {module_id} nicht gefunden."}
        return row


def compare_modules(module_ids: list):
    """Side-by-Side-Vergleich mehrerer Module."""
    if not module_ids:
        return {"error": "Keine Modul-IDs angegeben."}
    resolved = resolve_module_identifiers(module_ids)
    with get_db_cursor() as cur:
        cur.execute(
            """
            SELECT m.module_code, m.module_name, m.ects_credits,
                   m.origin_university, m.course_type, m.semester,
                   s.title AS sdg_name
            FROM modules m
            LEFT JOIN sdgs s ON m.sdg_id = s.id
            WHERE m.module_code = ANY(%s)
            ORDER BY m.module_name
            """,
            (resolved,),
        )
        return cur.fetchall()


def get_modules_by_semester(semester: str):
    """Module nach Semester filtern."""
    with get_db_cursor() as cur:
        cur.execute(
            """
            SELECT m.module_code, m.module_name, m.ects_credits,
                   m.origin_university, m.semester, s.title AS sdg_name
            FROM modules m
            LEFT JOIN sdgs s ON m.sdg_id = s.id
            WHERE m.semester ILIKE %s
            ORDER BY m.module_name
            """,
            (f"%{semester}%",),
        )
        return cur.fetchall()


def calculate_workload(module_codes: list):
    """Workload-Berechnung (Stunden + ECTS)."""
    if not module_codes:
        return {"error": "Keine Modul-Codes angegeben."}
    with get_db_cursor() as cur:
        cur.execute(
            """
            SELECT module_code, module_name, ects_credits,
                   (ects_credits * 30) AS estimated_hours
            FROM modules
            WHERE module_code = ANY(%s)
            ORDER BY module_name
            """,
            (module_codes,),
        )
        modules = cur.fetchall()
        total_ects = sum(m["ects_credits"] or 0 for m in modules)
        total_hours = total_ects * 30
        return {
            "modules": modules,
            "total_ects": total_ects,
            "total_estimated_hours": total_hours,
            "note": "1 ECTS ≈ 30 Stunden Workload (gemäß ECTS-Standard)",
        }


def get_recommendations_by_keywords(keywords: str, limit: int = 10):
    """Volltext-Suche über Beschreibung + SDG mit Ranking."""
    with get_db_cursor() as cur:
        kw_list = [k.strip() for k in keywords.split(",") if k.strip()]
        if not kw_list:
            kw_list = [keywords.strip()]

        max_keywords = 5
        where_clauses = []
        params = []
        for kw in kw_list[:max_keywords]:
            clause = """(
                m.module_name ILIKE %s OR
                COALESCE(md.abstract, '') ILIKE %s OR
                COALESCE(md.competencies, '') ILIKE %s OR
                COALESCE(md.content, '') ILIKE %s OR
                COALESCE(s.title, '') ILIKE %s OR
                COALESCE(s.description, '') ILIKE %s
            )"""
            where_clauses.append(clause)
            p = f"%{kw}%"
            params.extend([p, p, p, p, p, p])

        where = " OR ".join(where_clauses)
        cur.execute(
            """
            SELECT DISTINCT m.module_code, m.module_name, m.ects_credits,
                   s.title AS sdg_name,
                   (CASE WHEN m.module_name ILIKE %s THEN 3
                         WHEN COALESCE(md.abstract,'') ILIKE %s THEN 2
                         ELSE 1 END) AS rank
            FROM modules m
            LEFT JOIN module_details md ON m.id = md.module_id
            LEFT JOIN sdgs s ON m.sdg_id = s.id
            WHERE """ + where + """
            ORDER BY rank DESC, m.module_name
            LIMIT %s
            """,
            (f"%{kw_list[0]}%", f"%{kw_list[0]}%", *params, limit),
        )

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


def match_modules_by_interests(interests: str, limit: int = 5):
    """
    Findet die besten Module basierend auf Studenten-Interessen (1-3 Keywords).
    Sucht semantisch in Modulnamen, Beschreibungen, Lernzielen, Kompetenzen,
    Inhalten, SDG-Titeln und SDG-Beschreibungen.

    Args:
        interests: Komma-getrennte Interessen (z.B. "Solarenergie, Meeresschutz")
        limit: Maximale Anzahl Ergebnisse (Standard: 5)

    Returns:
        Liste der besten Matches mit Relevanz-Score
    """
    # Original-Keywords für Scoring (nur User-Eingabe)
    orig_kws = [k.strip() for k in interests.split(",") if k.strip()]
    if not orig_kws:
        orig_kws = [interests.strip()]

    # Erweiterte Keywords mit Stämmen für breiteres FILTERN
    stem_kws = []
    for kw in orig_kws:
        stem_kws.append(kw)
        lower = kw.lower()
        if lower.endswith('e'): stem_kws.append(kw[:-1])
        if lower.endswith('en'): stem_kws.append(kw[:-2])
        if lower.endswith('ern'): stem_kws.append(kw[:-3])
        if lower.endswith('s') and not lower.endswith('ss'): stem_kws.append(kw[:-1])
    stem_kws = list(dict.fromkeys(stem_kws))  # dedup

    with get_db_cursor() as cur:
        # Score NUR mit Original-Keywords (keine Stämme)
        score_parts = []
        match_parts = []  # WHERE nutzt Stämme
        params = []

        # Score mit allen Keywords (Original + Stämme), Filter blockt False Positives
        max_keywords = 5
        for kw in stem_kws[:max_keywords]:
            p = f"%{kw}%"
            score_parts.append("""
                (CASE WHEN m.module_name ILIKE %s THEN 5
                      WHEN s.title ILIKE %s THEN 4
                      WHEN COALESCE(md.abstract, '') ILIKE %s AND COALESCE(md.abstract, '') !~* '(spezifisch|wissenschaftlich|pazifisch|quartier|drittel|optimier)' THEN 3
                      WHEN COALESCE(array_to_string(md.competencies, ' '), '') ILIKE %s THEN 2
                      WHEN COALESCE(md.content_structure, '') ILIKE %s AND COALESCE(md.content_structure, '') !~* '(spezifisch|wissenschaftlich|pazifisch|quartier|drittel|optimier)' THEN 1
                      WHEN COALESCE(s.description, '') ILIKE %s THEN 1
                      ELSE 0 END)
            """)
            params.extend([p, p, p, p, p, p])

        for kw in stem_kws[:max_keywords]:
            p = f"%{kw}%"
            match_parts.append("""(
                m.module_name ILIKE %s OR
                s.title ILIKE %s OR
                (COALESCE(md.abstract, '') ILIKE %s AND COALESCE(md.abstract, '') !~* '(spezifisch|wissenschaftlich|pazifisch|spezifischen)') OR
                COALESCE(array_to_string(md.competencies, ' '), '') ILIKE %s OR
                (COALESCE(md.content_structure, '') ILIKE %s AND COALESCE(md.content_structure, '') !~* '(spezifisch|wissenschaftlich|pazifisch|spezifischen)') OR
                COALESCE(s.description, '') ILIKE %s
            )""")
            params.extend([p, p, p, p, p, p])

        score_expr = " + ".join(score_parts)
        where_expr = " OR ".join(match_parts)

        cur.execute(
            """
            SELECT DISTINCT m.module_code, m.module_name, m.ects_credits,
                   m.origin_university, m.course_type,
                   s.title AS sdg_name, s.id AS sdg_id,
                   (""" + score_expr + """) AS relevance_score
            FROM modules m
            LEFT JOIN module_details md ON m.id = md.module_id
            LEFT JOIN sdgs s ON m.sdg_id = s.id
            WHERE """ + where_expr + """
            ORDER BY relevance_score DESC, m.module_name
            LIMIT %s
            """,
            (*params, limit),
        )

        results = cur.fetchall()

        if not results:
            # Fallback: Nur wenn es WIRKLICH relevante Treffer gibt (höherer Threshold)
            cur.execute(
                """
                SELECT m.module_code, m.module_name, m.ects_credits,
                       m.origin_university, m.course_type,
                       s.title AS sdg_name, s.id AS sdg_id,
                       similarity(m.module_name, %s) AS relevance_score
                FROM modules m
                LEFT JOIN sdgs s ON m.sdg_id = s.id
                WHERE similarity(m.module_name, %s) > 0.25
                   OR COALESCE(s.title, '') ILIKE %s
                ORDER BY relevance_score DESC, m.module_name
                LIMIT %s
                """,
                (interests, interests, f"%{orig_kws[0]}%", limit),
            )
            results = cur.fetchall()

        return results
