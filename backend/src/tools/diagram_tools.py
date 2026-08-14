"""SVG-Diagramm-Generator für den SDG Campus Lernpfad.
Erzeugt das 5-Stufen-Karten-Lernpfad-Diagramm (Template deepseekHarness, exakt
nach Nutzervorgabe) als SVG-String, befüllt mit den vom Bot ausgewählten Modulen.

Pipeline: Bot -> [DIAGRAM]cert_id=1&plan=CODE1|CODE2&done=...[/DIAGRAM]
          -> diagram_proxy.php -> GET /render-diagram -> diese Funktion.

Stufen-Zuordnung (fest laut Template):
  Stufe 1 (blau)     = Einführung      | Stufe 2 (grün) = Grundlage
  Stufe 3 (orange)   = Challenge       | Stufe 4 (violett) = Vertiefung
  Stufe 5 (Regenbogen) = Zertifikat (CBS, >= required_ects)
"""

from tools.utils import convert_ids_to_codes
from db_manager import get_db_cursor

# ─── Template-Konstanten (exakt aus der Nutzervorlage) ──────────────────
W = 1200
H = 640

STAGES = [
    {"stage": 1, "label": "STUFE 1", "type": "Einführung",
     "header": "#3b82f6", "badge": "#2563eb", "stroke": "#93c5fd",
     "icon_circle": "#eff6ff", "icon_color": "#2563eb", "x": 50},
    {"stage": 2, "label": "STUFE 2", "type": "Grundlage",
     "header": "#10b981", "badge": "#059669", "stroke": "#86efac",
     "icon_circle": "#ecfdf5", "icon_color": "#059669", "x": 275},
    {"stage": 3, "label": "STUFE 3", "type": "Challenge",
     "header": "#f97316", "badge": "#ea580c", "stroke": "#fdba74",
     "icon_circle": "#fff7ed", "icon_color": "#ea580c", "x": 500},
    {"stage": 4, "label": "STUFE 4", "type": "Vertiefung",
     "header": "#8b5cf6", "badge": "#7c3aed", "stroke": "#c4b5fd",
     "icon_circle": "#f5f3ff", "icon_color": "#7c3aed", "x": 725},
]

# Icons je Stufe (Pfade exakt aus der Vorlage)
ICONS = {
    1: (
        '<path d="M -15,-8 Q 0,-12 0,4 Q 0,-12 15,-8 L 15,10 Q 0,6 0,22 Q 0,6 -15,10 Z" fill="none" stroke="{c}" stroke-width="2.2" stroke-linejoin="round"/>'
        '<line x1="0" y1="4" x2="0" y2="22" stroke="{c}" stroke-width="2"/>'
    ),
    2: (
        '<path d="M -9,-6 C -9,-12 -5,-16 0,-16 C 5,-16 9,-12 9,-6 C 9,-1 6,2 5,5 L -5,5 C -6,2 -9,-1 -9,-6 Z" fill="none" stroke="{c}" stroke-width="2.2"/>'
        '<path d="M -5,9 L 5,9 M -3,13 L 3,13" stroke="{c}" stroke-width="2.2" stroke-linecap="round"/>'
        '<line x1="0" y1="-21" x2="0" y2="-19" stroke="{c}" stroke-width="2" stroke-linecap="round"/>'
        '<line x1="-15" y1="-15" x2="-13" y2="-13" stroke="{c}" stroke-width="2" stroke-linecap="round"/>'
        '<line x1="15" y1="-15" x2="13" y2="-13" stroke="{c}" stroke-width="2" stroke-linecap="round"/>'
    ),
    3: (
        '<circle cx="0" cy="-6" r="5" fill="none" stroke="{c}" stroke-width="2"/>'
        '<path d="M -9,8 C -9,2 -4,1 0,1 C 4,1 9,2 9,8" fill="none" stroke="{c}" stroke-width="2"/>'
        '<circle cx="-11" cy="-4" r="3.5" fill="none" stroke="{c}" stroke-width="1.5"/>'
        '<path d="M -17,7 C -17,3 -13,3 -10,3" fill="none" stroke="{c}" stroke-width="1.5"/>'
        '<circle cx="11" cy="-4" r="3.5" fill="none" stroke="{c}" stroke-width="1.5"/>'
        '<path d="M 10,3 C 13,3 17,3 17,7" fill="none" stroke="{c}" stroke-width="1.5"/>'
    ),
    4: (
        '<circle cx="0" cy="0" r="6" fill="none" stroke="{c}" stroke-width="2.2"/>'
        '<path d="M -2,-13 L 2,-13 L 3,-10 L 6,-8 L 9,-10 L 12,-7 L 10,-4 L 11,0 L 14,2 L 13,6 L 10,7 L 8,10 L 10,13 L 7,15 L 4,13 L 0,14 L -2,17 L -6,16 L -7,13 L -10,11 L -13,13 L -15,10 L -13,7 L -14,3 L -17,1 L -16,-3 L -13,-4 L -11,-7 L -13,-10 L -10,-13 L -7,-11 L -3,-12 Z" fill="none" stroke="{c}" stroke-width="1.8" stroke-linejoin="round"/>'
    ),
    5: (
        '<path d="M -12,-12 L 12,-12 L 12,-2 C 12,6 7,11 0,11 C -7,11 -12,6 -12,-2 Z" fill="none" stroke="#0f172a" stroke-width="2.2"/>'
        '<path d="M 0,11 L 0,17 M -7,17 L 7,17" stroke="#0f172a" stroke-width="2.2" stroke-linecap="round"/>'
        '<path d="M -12,-8 L -17,-8 C -17,-2 -14,2 -12,2 M 12,-8 L 17,-8 C 17,-2 14,2 12,2" fill="none" stroke="#0f172a" stroke-width="1.8" stroke-linecap="round"/>'
    ),
}

DEFS = """  <defs>
    <pattern id="bg-dots" x="0" y="0" width="24" height="24" patternUnits="userSpaceOnUse">
      <circle cx="2" cy="2" r="1.5" fill="#cbd5e1" fill-opacity="0.5"/>
    </pattern>
    <filter id="card-shadow" x="-10%" y="-8%" width="120%" height="125%" filterUnits="userSpaceOnUse">
      <feDropShadow dx="0" dy="12" stdDeviation="16" flood-color="#0f172a" flood-opacity="0.08"/>
      <feDropShadow dx="0" dy="3" stdDeviation="4" flood-color="#0f172a" flood-opacity="0.04"/>
    </filter>
    <filter id="badge-shadow" x="-20%" y="-20%" width="140%" height="140%">
      <feDropShadow dx="0" dy="2" stdDeviation="3" flood-color="#000000" flood-opacity="0.15"/>
    </filter>
    <linearGradient id="prog-grad" x1="0%" y1="0%" x2="100%" y2="0%">
      <stop offset="0%" stop-color="#0284c7"/>
      <stop offset="100%" stop-color="#0ea5e9"/>
    </linearGradient>
    <clipPath id="card-clip">
      <rect width="200" height="350" rx="16" ry="16"/>
    </clipPath>
  </defs>"""


def _xml(s):
    return (s or "").replace("&", "&amp;").replace("<", "&lt;").replace(">", "&gt;")


def _wrap(text, max_chars=28, max_lines=2):
    """Wickelt Text in bis zu max_lines Zeilen (Wortgrenzen, '…' wenn Wörter fehlen)."""
    words = text.split()
    lines = []
    cur = ""
    dropped = False
    for w in words:
        if not cur:
            cur = w
        elif len(cur) + 1 + len(w) <= max_chars:
            cur += " " + w
        else:
            if len(lines) < max_lines - 1:
                lines.append(cur)
                cur = w
            else:
                dropped = True
                break
    else:
        if cur:
            lines.append(cur)
        if not lines:
            lines.append(text[:max_chars].rstrip())
        return lines[:max_lines]
    # Wörter passten nicht mehr rein
    if cur and len(lines) < max_lines:
        lines.append(cur)
    if dropped:
        lines[-1] = lines[-1][: max_chars - 1].rstrip() + "…"
    return [l for l in lines if l][:max_lines]


def _ects_str(v):
    if v is None:
        return "–"
    if abs(v - round(v)) < 1e-6:
        return str(int(round(v)))
    return (f"{v:.1f}").replace(".", ",")


def _load_cert_modules(cert_id):
    """Alle Zertifikats-Module inkl. Typ/SDG laden."""
    with get_db_cursor() as cur:
        cur.execute(
            """
            SELECT m.module_code, m.module_name, m.ects_credits,
                   m.course_type, m.sdg_id, m.origin_university
            FROM certificates c
            JOIN certificate_modules cm ON c.id = cm.certificate_id
            JOIN modules m ON cm.module_id = m.id
            WHERE c.id = %s
            """,
            (cert_id,),
        )
        return cur.fetchall()


def generate_learning_path_diagram(
    cert_id: int,
    plan_module_ids: list = None,
    completed_module_ids: list = None,
    theme: str = "light",
) -> dict:
    """Erzeugt das 5-Stufen-Karten-SVG (Template deepseekHarness).

    Args:
        cert_id: Zertifikats-ID (Standard 1)
        plan_module_ids: Vom Bot ausgewählte Module (Codes/Namen) - nur diese anzeigen.
        completed_module_ids: Bereits abgeschlossene Module (Codes/Namen, grün).
    """
    from tools.cert_tools import list_certificates
    from tools.sdg_tools import list_all_sdgs

    if completed_module_ids is None:
        completed_module_ids = []

    certs = list_certificates()
    cert_info = None
    for c in certs:
        if c.get("id") == cert_id or c.get("cert_id") == cert_id:
            cert_info = c
            break
    if not cert_info:
        return {"error": f"Zertifikat mit ID {cert_id} nicht gefunden"}

    cert_name = cert_info.get("name", "Unbekannt")
    required_ects = float(cert_info.get("required_ects", 10) or 10)

    plan_codes = set(convert_ids_to_codes(plan_module_ids or [], None)) if plan_module_ids else None
    done_codes = set(convert_ids_to_codes(completed_module_ids, None))

    sdg_titles = {}
    try:
        for row in list_all_sdgs():
            if isinstance(row, dict):
                sdg_titles[row.get("id")] = row.get("title", "")
    except Exception:
        pass

    all_mods = _load_cert_modules(cert_id)
    rows = []
    completed_ects = 0.0
    planned_ects = 0.0
    for m in all_mods:
        code = m.get("module_code", "")
        if plan_codes is not None and code not in plan_codes:
            continue
        ects = float(m.get("ects_credits") or 0)
        done = code in done_codes
        if done:
            completed_ects += ects
        planned_ects += ects
        rows.append({
            "code": code,
            "name": m.get("module_name", ""),
            "ects": ects,
            "type": (m.get("course_type") or "").strip(),
            "sdg": m.get("sdg_id"),
            "uni": (m.get("origin_university") or "").strip(),
            "done": done,
        })

    if not rows:
        return {"error": "Keine Module für dieses Zertifikat ausgewählt (plan leer)"}

    missing_ects = max(0.0, required_ects - completed_ects)
    svg = _build_template_svg(cert_name, rows, completed_ects, planned_ects, required_ects, sdg_titles)

    return {
        "svg": svg,
        "width": W,
        "height": H,
        "cert_name": cert_name,
        "completed_ects": completed_ects,
        "planned_ects": planned_ects,
        "required_ects": required_ects,
        "missing_ects": missing_ects,
        "total_modules": len(rows),
        "completed_modules": sum(1 for r in rows if r["done"]),
    }


def _build_template_svg(cert_name, rows, completed_ects, planned_ects, required_ects, sdg_titles):
    """Baut das 5-Karten-Template exakt nach Nutzervorlage, befüllt mit Modulen."""
    # ─── Gruppierung nach Stufe ───
    by_type = {}
    for r in rows:
        by_type.setdefault(r["type"], []).append(r)

    sdg_ids = sorted({r["sdg"] for r in rows if r["sdg"]})
    if sdg_ids:
        t1 = sdg_titles.get(sdg_ids[0], "")
        if len(sdg_ids) == 1 and t1:
            topic = "LERNPFAD: " + t1.upper()
        else:
            topic = "LERNPFAD: NACHHALTIGKEIT & TECHNOLOGIE"
        sdg_sub = " + ".join(f"SDG {i}" for i in sdg_ids)
    else:
        topic = "LERNPFAD: NACHHALTIGKEIT & TECHNOLOGIE"
        sdg_sub = "SDG CAMPUS"
    header_sub = f"{sdg_sub} | {_ects_str(planned_ects)} ECTS"

    pct = min(completed_ects / required_ects, 1.0) if required_ects > 0 else 0.0
    pill_w = max(0, int(242 * pct))

    parts = [
        f'<svg viewBox="0 0 {W} {H}" width="100%" height="100%" xmlns="http://www.w3.org/2000/svg" font-family="system-ui, -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif">',
        DEFS,
        f'<rect width="{W}" height="{H}" fill="#f8fafc"/>',
        f'<rect width="{W}" height="{H}" fill="url(#bg-dots)"/>',
    ]

    # ─── Header ───
    parts.append(f'<g transform="translate(50, 42)">')
    parts.append(f'<rect x="0" y="2" width="6" height="48" rx="3" fill="#0284c7"/>')
    parts.append(
        f'<text x="22" y="26" fill="#0f172a" font-size="23" font-weight="800" letter-spacing="-0.5">{_xml(topic)}</text>'
    )
    parts.append(
        f'<text x="22" y="46" fill="#475569" font-size="13" font-weight="600" letter-spacing="0.5">{_xml(header_sub)}</text>'
    )
    parts.append(f'<g transform="translate(850, 10)">')
    parts.append(f'<rect width="250" height="28" rx="14" fill="#e2e8f0"/>')
    parts.append(f'<rect width="250" height="28" rx="14" fill="none" stroke="#cbd5e1" stroke-width="1"/>')
    if pill_w > 0:
        parts.append(f'<rect x="4" y="4" width="{pill_w}" height="20" rx="10" fill="url(#prog-grad)"/>')
    parts.append(f'<text x="236" y="19" fill="#475569" font-size="10" font-weight="700" text-anchor="end">{int(round(pct * 100))}%</text>')
    parts.append(f'</g>')
    parts.append(f'</g>')

    # ─── Timeline-Bar (exakt aus Vorlage) ───
    parts.append(f'<rect x="150" y="340" width="225" height="12" fill="#3b82f6"/>')
    parts.append(f'<rect x="375" y="340" width="225" height="12" fill="#10b981"/>')
    parts.append(f'<rect x="600" y="340" width="225" height="12" fill="#f97316"/>')
    parts.append(f'<rect x="825" y="340" width="225" height="12" fill="#8b5cf6"/>')

    # ─── Karten 1-4 ───
    for st in STAGES:
        mods = by_type.get(st["type"], [])
        x = st["x"]
        stage_ects = round(sum(m["ects"] for m in mods), 1)
        all_done = bool(mods) and all(m["done"] for m in mods)
        parts.append(_stage_card(st, mods, stage_ects, all_done, x))

    # ─── Karte 5: Zertifikat ───
    parts.append(_cert_card(completed_ects, required_ects))

    # ─── Footer ───
    unis = []
    for r in rows:
        if r["uni"] and r["uni"].upper() not in unis:
            unis.append(r["uni"].upper())
    uni_text = (", ".join(unis[:4]) + (" U.A." if len(unis) > 4 else "")) or "PARTNERHOCHSCHULEN"
    parts.append(f'<g transform="translate(50, 580)">')
    parts.append(f'<line x1="0" y1="0" x2="1100" y2="0" stroke="#cbd5e1" stroke-width="1"/>')
    parts.append(
        f'<text x="0" y="26" fill="#0f172a" font-size="11" font-weight="800" letter-spacing="0.4">PARTNER UNIVERSITÄTEN: '
        f'<tspan fill="#64748b" font-weight="500">{_xml(uni_text)} – SDG CAMPUS</tspan></text>'
    )
    parts.append(
        f'<text x="1100" y="26" fill="#475569" font-size="11" font-weight="600" text-anchor="end" letter-spacing="0.2">'
        f'GENERIERT DURCH SDG CAMPUS AI-LERNPFADGENERATOR</text>'
    )
    parts.append(f'</g>')

    parts.append("</svg>")
    return "\n".join(parts)


def _stage_card(st, mods, stage_ects, all_done, x):
    c = st["badge"]
    icon_circle = st["icon_circle"]
    icon = ICONS[st["stage"]].format(c=st["icon_color"])

    if mods:
        def _first_line(mname):
            lines = _wrap(mname.upper(), 28, 2)
            return lines[0] if lines else mname.upper()
        if len(mods) == 1:
            lines = _wrap(mods[0]["name"].upper(), 28, 2)
            line1 = lines[0] if lines else mods[0]["name"].upper()
            line2 = lines[1] if len(lines) > 1 else None
        else:
            line1 = _first_line(mods[0]["name"])
            line2 = _first_line(mods[1]["name"])
            if len(mods) > 2:
                line2 = f"+{len(mods) - 1} WEITERE"
        unis = sorted({m["uni"] for m in mods if m["uni"]})
        sub1 = " · ".join(unis[:2]) if unis else ""
        sds = sorted({m["sdg"] for m in mods if m["sdg"]})
        sub2 = ("SDG " + " + ".join(str(s) for s in sds)) if sds else ""
        subtitle = sub1 or sub2
    else:
        line1 = "—"
        line2 = None
        subtitle = "NICHT IM PLAN"
        all_done = False

    ects_badge = _ects_str(stage_ects) + " ECTS" if mods else "–"

    status_circle = (
        f'<circle cx="100" cy="298" r="16" fill="{c}" filter="url(#badge-shadow)"/>'
        f'<path d="M 94,298 L 98,302 L 107,293" fill="none" stroke="#ffffff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>'
        if all_done
        else f'<circle cx="100" cy="298" r="16" fill="#ffffff" stroke="{st["stroke"]}" stroke-width="2"/>'
    )

    p = [f'<g transform="translate({x}, 160)" filter="url(#card-shadow)">']
    p.append(f'<rect width="200" height="350" rx="16" fill="#ffffff" stroke="{st["stroke"]}" stroke-width="1.5"/>')
    p.append(f'<g clip-path="url(#card-clip)">')
    p.append(f'<rect x="0" y="0" width="200" height="68" fill="{st["header"]}"/>')
    p.append(f'<rect x="14" y="18" width="76" height="28" rx="14" fill="{c}"/>')
    p.append(f'<text x="52" y="36" fill="#ffffff" font-size="11" font-weight="800" text-anchor="middle" letter-spacing="0.5">{st["label"]}</text>')
    p.append(f'<rect x="126" y="18" width="60" height="28" rx="14" fill="{c}"/>')
    p.append(f'<text x="156" y="36" fill="#ffffff" font-size="11" font-weight="800" text-anchor="middle">{_xml(ects_badge)}</text>')
    p.append(f'</g>')
    p.append(f'<g transform="translate(100, 120)">')
    p.append(f'<circle cx="0" cy="0" r="28" fill="{icon_circle}"/>')
    p.append(icon)
    p.append(f'</g>')
    title_font = 13 if max(len(line1 or ""), len(line2 or "")) <= 20 else 11.5
    p.append(f'<text x="100" y="186" fill="#0f172a" font-size="{title_font}" font-weight="800" text-anchor="middle">{_xml(line1)}</text>')
    if line2:
        p.append(f'<text x="100" y="204" fill="#0f172a" font-size="{title_font}" font-weight="800" text-anchor="middle">{_xml(line2)}</text>')
    p.append(f'<text x="100" y="244" fill="#475569" font-size="10.5" font-weight="700" text-anchor="middle" letter-spacing="0.2">{_xml(subtitle)}</text>')
    p.append(status_circle)
    p.append(f'</g>')
    return "\n".join(p)


def _cert_card(completed_ects, required_ects):
    reached = completed_ects >= required_ects
    status_line = f"CBS ({_ects_str(completed_ects)}/{_ects_str(required_ects)} ECTS) " + ("ERREICHT" if reached else "OFFEN")
    status_circle = (
        f'<circle cx="100" cy="298" r="16" fill="#16a34a" filter="url(#badge-shadow)"/>'
        f'<path d="M 94,298 L 98,302 L 107,293" fill="none" stroke="#ffffff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>'
        if reached
        else f'<circle cx="100" cy="298" r="16" fill="#ffffff" stroke="#94a3b8" stroke-width="2"/>'
    )
    p = [f'<g transform="translate(950, 160)" filter="url(#card-shadow)">']
    p.append(f'<rect width="200" height="350" rx="16" fill="#ffffff" stroke="#cbd5e1" stroke-width="1.5"/>')
    p.append(f'<g clip-path="url(#card-clip)">')
    for i, col in enumerate(["#0284c7", "#10b981", "#f97316", "#8b5cf6", "#eab308"]):
        p.append(f'<rect x="{i * 40}" y="0" width="40" height="68" fill="{col}"/>')
    p.append(f'<rect x="12" y="18" width="60" height="28" rx="14" fill="#0f172a" fill-opacity="0.8"/>')
    p.append(f'<text x="42" y="36" fill="#ffffff" font-size="11" font-weight="800" text-anchor="middle" letter-spacing="0.5">STUFE</text>')
    p.append(f'<rect x="112" y="18" width="76" height="28" rx="14" fill="#0f172a" fill-opacity="0.8"/>')
    p.append(f'<text x="150" y="36" fill="#ffffff" font-size="11" font-weight="800" text-anchor="middle">ECTS {_ects_str(required_ects)}</text>')
    p.append(f'</g>')
    p.append(f'<g transform="translate(100, 120)">')
    p.append(f'<circle cx="0" cy="0" r="28" fill="#fefce8"/>')
    p.append(ICONS[5])
    p.append(f'</g>')
    p.append(f'<text x="100" y="186" fill="#0f172a" font-size="13" font-weight="800" text-anchor="middle">ZERTIFIKAT</text>')
    p.append(f'<text x="100" y="204" fill="#0f172a" font-size="13" font-weight="800" text-anchor="middle">MICRO-DEGREE</text>')
    p.append(f'<text x="100" y="244" fill="#475569" font-size="10.5" font-weight="700" text-anchor="middle" letter-spacing="0.2">{_xml(status_line)}</text>')
    p.append(status_circle)
    p.append(f'</g>')
    return "\n".join(p)
