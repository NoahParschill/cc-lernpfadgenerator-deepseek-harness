import re
from db_manager import get_db_cursor

# Deutsche Fachbegriffe → verwandte Suchbegriffe (semantisches Matching).
# Behebt "Solarenergie findet Solarkraftwerke nicht": zusammengesetzte deutsche
# Wörter werden auf ihren Bedeutungskern + Synonyme (DE/EN) erweitert.
_SYNONYMS = {
    "solar": ["solar", "sonne", "photovoltaik", "solarenergie", "solarkraft"],
    "solarenergie": ["solar", "sonne", "photovoltaik", "solarkraft"],
    "sonne": ["solar", "sonne", "photovoltaik"],
    "photovoltaik": ["solar", "photovoltaik", "sonne"],
    "wind": ["wind", "windkraft", "windenergie"],
    "windenergie": ["wind", "windkraft", "windenergie"],
    "windkraft": ["wind", "windkraft", "windenergie"],
    "wasserstoff": ["wasserstoff", "hydrogen"],
    "hydrogen": ["hydrogen", "wasserstoff"],
    "meer": ["meer", "marine", "ozean", "wasser", "meeresschutz"],
    "meeresschutz": ["meer", "marine", "ozean", "wasser", "meeresschutz"],
    "marine": ["marine", "meer", "ozean", "wasser"],
    "ozean": ["ozean", "meer", "marine", "wasser"],
    "wasser": ["wasser", "water", "meer", "ozean"],
    "energie": ["energie", "energy", "kraftwerk", "power", "strom"],
    "energy": ["energy", "energie", "kraftwerk", "power", "strom"],
    "kraftwerk": ["kraftwerk", "energie", "energy", "power"],
    "strom": ["strom", "energie", "energy", "power"],
    "müll": ["müll", "abfall", "recycling", "kreislauf", "muell"],
    "muell": ["muell", "müll", "abfall", "recycling"],
    "abfall": ["abfall", "müll", "recycling", "kreislauf", "muell"],
    "recycling": ["recycling", "abfall", "müll", "kreislauf"],
    "nachhaltigkeit": ["nachhaltigkeit", "sustainability", "nachhaltig"],
    "nachhaltig": ["nachhaltig", "nachhaltigkeit", "sustainability"],
    "sustainability": ["sustainability", "nachhaltigkeit", "nachhaltig"],
    "klima": ["klima", "climate", "klimaschutz"],
    "klimaschutz": ["klima", "climate", "klimaschutz"],
    "climate": ["climate", "klima", "klimaschutz"],
    "stadt": ["stadt", "urban", "city", "städte", "staedte"],
    "urban": ["urban", "stadt", "city", "städte"],
    "mobilität": ["mobilität", "mobility", "verkehr", "transport", "mobilitaet"],
    "mobilitaet": ["mobilitaet", "mobilität", "mobility", "verkehr", "transport"],
    "mobility": ["mobility", "mobilität", "verkehr", "transport"],
    "verkehr": ["verkehr", "mobilität", "mobility", "transport"],
    "transport": ["transport", "verkehr", "mobilität", "mobility"],
    "bildung": ["bildung", "education", "lernen"],
    "education": ["education", "bildung", "lernen"],
    "gesundheit": ["gesundheit", "health"],
    "health": ["health", "gesundheit"],
    "armut": ["armut", "poverty"],
    "poverty": ["poverty", "armut"],
    "ernährung": ["ernährung", "ernaehrung", "nutrition", "nahrung"],
    "nutrition": ["nutrition", "ernährung", "nahrung"],
    "landwirtschaft": ["landwirtschaft", "agriculture", "agrar"],
    "agriculture": ["agriculture", "landwirtschaft", "agrar"],
    "biomasse": ["biomasse", "biomass", "bioenergie"],
    "biomass": ["biomass", "biomasse", "bioenergie"],
    "tier": ["tier", "animal", "arten", "biodiversität", "biodiversitaet"],
    "animal": ["animal", "tier", "arten", "biodiversität"],
    "biodiversität": ["biodiversität", "biodiversity", "arten", "artenschutz", "biodiversitaet"],
    "biodiversity": ["biodiversity", "biodiversität", "arten", "artenschutz"],
    "artenschutz": ["artenschutz", "arten", "biodiversität", "tier"],
    "wald": ["wald", "forest", "forst"],
    "forest": ["forest", "wald", "forst"],
    "grün": ["grün", "green", "gruen"],
    "gruen": ["gruen", "grün", "green"],
    "green": ["green", "grün", "gruen"],
    "bauen": ["bauen", "bau", "architektur", "gebäude"],
    "architektur": ["architektur", "bau", "bauen", "gebäude"],
    "wohnen": ["wohnen", "wohn", "quartier", "stadt"],
}


def _expand_keywords(keywords):
    """Erweitert Suchbegriffe um Stämme und Synonyme (dedupliziert)."""
    expanded = []
    for kw in keywords:
        lower = kw.lower()
        expanded.append(kw)
        # Einfache Endungs-Reduktion (deutsch)
        if lower.endswith('e'):
            expanded.append(kw[:-1])
        if lower.endswith('en'):
            expanded.append(kw[:-2])
        if lower.endswith('ern'):
            expanded.append(kw[:-3])
        if lower.endswith('s') and not lower.endswith('ss'):
            expanded.append(kw[:-1])
        # Synonyme
        for syn in _SYNONYMS.get(lower, []):
            expanded.append(syn)
    seen = set()
    out = []
    for k in expanded:
        key = k.lower()
        if k and key not in seen:
            seen.add(key)
            out.append(k)
    return out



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
        # Sonderfall: query='*' (oder leer) => alle Module (für "zeig mir alle Module")
        if not query or query.strip() == "*":
            cur.execute(
                """
                SELECT m.module_code, m.module_name, m.ects_credits,
                       m.sdg_id, s.title AS sdg_name
                FROM modules m
                LEFT JOIN sdgs s ON m.sdg_id = s.id
                ORDER BY m.module_name
                LIMIT %s
                """,
                (limit,),
            )
            return cur.fetchall()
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
                   m.origin_university, m.course_type, m.delivery_format,
                   s.title AS sdg_name
            FROM modules m
            LEFT JOIN sdgs s ON m.sdg_id = s.id
            WHERE m.module_code = ANY(%s)
            ORDER BY m.module_name
            """,
            (resolved,),
        )
        return cur.fetchall()


def get_modules_by_semester(semester: str = ""):
    """Findet Module mit Termin-/Format-Infos.

    Hinweis: Die modules-Tabelle hat KEINE semester-Spalte (nur
    course_type + delivery_format). Das Tool liefert daher alle Module
    mit ihren Format-Infos; der semester-Parameter wird akzeptiert
    (Prompt-Kompatibilität), aber nicht als Filter verwendet.

    Args:
        semester: optional (wird nicht gefiltert — keine Semester-Spalte)
    """
    with get_db_cursor() as cur:
        cur.execute(
            """
            SELECT m.module_code, m.module_name, m.ects_credits,
                   m.origin_university, m.course_type,
                   COALESCE(m.delivery_format, '') AS format_info,
                   s.title AS sdg_name
            FROM modules m
            LEFT JOIN sdgs s ON m.sdg_id = s.id
            ORDER BY m.module_name
            """,
        )
        rows = cur.fetchall()
        # semester-Parameter bewusst nicht gefiltert (keine Spalte) —
        # aber Rückgabe enthält format_info für "aktuelle Kurse"-Fragen
        return rows


def calculate_workload(module_codes: list, weeks: int = 14):
    """Workload-Berechnung (Stunden + ECTS).

    Args:
        module_codes: Liste der Modul-Namen oder -Codes
        weeks: Anzahl Semesterwochen (Default 14) — für Stunden/Woche
    """
    if not module_codes:
        return {"error": "Keine Modul-Codes angegeben."}
    try:
        weeks = int(weeks)
        if weeks <= 0:
            weeks = 14
    except (TypeError, ValueError):
        weeks = 14
    # Modul-Namen (volle Titel) in Codes auflösen — die KI übergibt Namen
    resolved = resolve_module_identifiers(module_codes)
    with get_db_cursor() as cur:
        cur.execute(
            """
            SELECT module_code, module_name, ects_credits,
                   (ects_credits * 30) AS estimated_hours
            FROM modules
            WHERE module_code = ANY(%s)
            ORDER BY module_name
            """,
            (resolved,),
        )
        modules = cur.fetchall()
        total_ects = sum(m["ects_credits"] or 0 for m in modules)
        total_hours = total_ects * 30
        hours_per_week = round(total_hours / weeks, 1) if weeks else 0
        return {
            "modules": modules,
            "total_ects": total_ects,
            "total_estimated_hours": total_hours,
            "weeks": weeks,
            "estimated_hours_per_week": hours_per_week,
            "note": "1 ECTS ≈ 30 Stunden Workload (gemäß ECTS-Standard)",
        }


def get_recommendations_by_keywords(keywords: str, limit: int = 10):
    """Volltext-Suche über Beschreibung + SDG mit Ranking."""
    with get_db_cursor() as cur:
        kw_list = [k.strip() for k in keywords.split(",") if k.strip()]
        if not kw_list:
            kw_list = [keywords.strip()]
        kw_list = _expand_keywords(kw_list)

        max_keywords = 20
        where_clauses = []
        params = []
        for kw in kw_list[:max_keywords]:
            # WICHTIG: md.competencies + md.literature sind text[]-ARRAYs —
            # array_to_string macht sie ILIKE-fähig (sonst "malformed array
            # literal"-Fehler); echte Spalten: abstract, learning_outcomes,
            # content_structure, target_group (kein md.content!)
            clause = """(
                m.module_name ILIKE %s OR
                COALESCE(md.abstract, '') ILIKE %s OR
                COALESCE(array_to_string(md.competencies, ' '), '') ILIKE %s OR
                COALESCE(md.learning_outcomes, '') ILIKE %s OR
                COALESCE(md.content_structure, '') ILIKE %s OR
                COALESCE(s.title, '') ILIKE %s OR
                COALESCE(s.description, '') ILIKE %s
            )"""
            where_clauses.append(clause)
            p = f"%{kw}%"
            params.extend([p, p, p, p, p, p, p])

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

    # Erweiterte Keywords mit Stämmen + Synonymen für breiteres FILTERN
    stem_kws = _expand_keywords(orig_kws)

    with get_db_cursor() as cur:
        # Score NUR mit Original-Keywords (keine Stämme)
        score_parts = []
        match_parts = []  # WHERE nutzt Stämme
        params = []

        # Score mit allen Keywords (Original + Stämme + Synonyme)
        max_keywords = 20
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
