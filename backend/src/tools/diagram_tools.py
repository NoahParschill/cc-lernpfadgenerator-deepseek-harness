"""SVG-Diagramm-Generator für den SDG Campus Lernpfad.
Erzeugt ein visuelles Lernpfad-Diagramm als SVG-String.
"""

TOP_PAD = 20  # Platz nach oben für Antenne/Button-Rand


def generate_learning_path_diagram(
    cert_id: int,
    plan_module_ids: list = None,
    completed_module_ids: list = None,
) -> dict:
    """Erzeugt ein SVG-Lernpfad-Diagramm als String.

    Args:
        cert_id: Zertifikats-ID
        plan_module_ids: Nur diese Module anzeigen. Wenn None, alle.
        completed_module_ids: Liste abgeschlossener Modul-Codes (grün).

    Returns:
        dict mit svg, width, height, cert_name, completed_ects, required_ects
    """
    # Daten laden (gleiche Logik wie generate_plan_pdf)
    from tools.cert_tools import get_certificate_structure, list_certificates

    if completed_module_ids is None:
        completed_module_ids = []

    # Zertifikat-Infos
    certs = list_certificates()
    cert_info = None
    for c in certs:
        if c.get("id") == cert_id or c.get("cert_id") == cert_id:
            cert_info = c
            break
    if not cert_info:
        return {"error": f"Zertifikat mit ID {cert_id} nicht gefunden"}

    cert_name = cert_info.get("name", cert_info.get("title", "Unbekannt"))
    required_ects = float(cert_info.get("required_ects", cert_info.get("ects_credits", 0)))

    # Module des Zertifikats
    structure = get_certificate_structure(cert_id)
    modules = structure if isinstance(structure, list) else structure.get("modules", [])

    # completed_module_ids in Modul-Codes umwandeln falls numerische IDs übergeben
    if completed_module_ids and isinstance(completed_module_ids[0], (int, float)):
        from tools.module_tools import get_module_full_details

        code_ids = []
        for mid in completed_module_ids:
            details = get_module_full_details(mid)
            if details:
                code_ids.append(details.get("module_code", str(mid)))
        completed_module_ids = code_ids

    # Plan-Modul-IDs konvertieren falls numerisch
    if plan_module_ids and isinstance(plan_module_ids[0], (int, float)):
        from tools.module_tools import get_module_full_details

        plan_code_ids = []
        for mid in plan_module_ids:
            details = get_module_full_details(mid)
            if details:
                plan_code_ids.append(details.get("module_code", str(mid)))
        plan_module_ids = plan_code_ids

    # Module filtern + ECTS berechnen
    completed_ects = 0
    planned_ects = 0
    module_rows = []
    for m in modules:
        code = m.get("module_code", "")
        name = m.get("module_name", m.get("name", "Unbekannt"))
        uni = m.get("origin_university", "") or ""
        ects = float(m.get("ects_credits") or 0)
        # Fallback: wenn plan_module_ids fehlt aber completed_module_ids übergeben
        if plan_module_ids is None and completed_module_ids:
            plan_module_ids = completed_module_ids.copy()
        # Nur Module im Plan anzeigen (oder alle wenn kein Plan)
        if plan_module_ids and code not in plan_module_ids:
            continue
        done = code in (completed_module_ids or [])
        if done:
            completed_ects += ects
        planned_ects += ects
        module_rows.append((code, name, uni, ects, done))

    # Sortierung: erledigte zuerst
    module_rows.sort(key=lambda r: (not r[4], r[0]))

    missing_ects = max(0, required_ects - completed_ects)
    total_modules = len(module_rows)
    completed_count = len([r for r in module_rows if r[4]])

    # SVG bauen
    svg = _build_svg(cert_name, module_rows, completed_ects, required_ects, missing_ects)

    return {
        "svg": svg,
        "width": 600,
        "height": 200 + total_modules * 45 + TOP_PAD,
        "cert_name": cert_name,
        "completed_ects": completed_ects,
        "required_ects": required_ects,
        "missing_ects": missing_ects,
        "total_modules": total_modules,
        "completed_modules": completed_count,
    }


def _build_svg(
    cert_name: str,
    module_rows: list,
    completed_ects: float,
    required_ects: float,
    missing_ects: float,
) -> str:
    """Baut den SVG-String."""
    W = 600  # Breite
    x_center = W // 2

    pct = min(completed_ects / required_ects, 1.0) if required_ects > 0 else 0
    bar_w = 400
    bar_x = (W - bar_w) // 2
    bar_y = 70
    bar_fill = int(bar_w * pct)

    # Farben
    green = "#1B6B2E"
    red = "#B33A3A"
    light_green = "#E8F5E9"
    light_red = "#FFEBEE"
    blue = "#003F74"
    gray = "#666666"
    light_gray = "#F0F0F0"

    rows_svg = []
    # Jedes Modul als Box in der Mitte
    box_w = 260
    box_y_start = 120

    done_rows = [r for r in module_rows if r[4]]
    open_rows = [r for r in module_rows if not r[4]]

    y = box_y_start

    # Überschrift "Bereits erledigt"
    if done_rows:
        rows_svg.append(
            f'<text x="{x_center}" y="{y}" text-anchor="middle" '
            f'font-family="sans-serif" font-size="14" font-weight="bold" fill="{green}">'
            "✅ Bereits erledigt</text>"
        )
        y += 20

        for code, name, _, ects, _ in done_rows:
            cx = x_center
            box_x = cx - box_w // 2
            rows_svg.append(
                f'<rect x="{box_x}" y="{y}" width="{box_w}" height="36" rx="6" '
                f'fill="{light_green}" stroke="{green}" stroke-width="2"/>'
            )
            rows_svg.append(
                f'<text x="{box_x + 10}" y="{y + 14}" '
                f'font-family="sans-serif" font-size="11" font-weight="bold" fill="{green}">'
                f"{code}</text>"
            )
            rows_svg.append(
                f'<text x="{box_x + 10}" y="{y + 28}" '
                f'font-family="sans-serif" font-size="10" fill="#333">'
                f"{name[:30]}</text>"
            )
            rows_svg.append(
                f'<text x="{box_x + box_w - 10}" y="{y + 22}" text-anchor="end" '
                f'font-family="sans-serif" font-size="12" font-weight="bold" fill="{green}">'
                f"{ects} ECTS ✅</text>"
            )
            # Verbindungspfeil nach unten (von der Boxmitte)
            arrow_x = cx
            arrow_y1 = y + 36
            rows_svg.append(
                f'<line x1="{arrow_x}" y1="{arrow_y1}" x2="{arrow_x}" y2="{arrow_y1 + 10}" '
                f'stroke="{green}" stroke-width="1.5" marker-end="url(#arrowgreen)"/>'
            )
            y += 46

    # Überschrift "Noch offen"
    if open_rows:
        if done_rows:
            y += 10  # Abstand zwischen den Gruppen
        rows_svg.append(
            f'<text x="{x_center}" y="{y}" text-anchor="middle" '
            f'font-family="sans-serif" font-size="14" font-weight="bold" fill="{red}">'
            "❌ Noch offen</text>"
        )
        y += 20

        for code, name, _, ects, _ in open_rows:
            cx = x_center
            box_x = cx - box_w // 2
            rows_svg.append(
                f'<rect x="{box_x}" y="{y}" width="{box_w}" height="36" rx="6" '
                f'fill="{light_red}" stroke="{red}" stroke-width="2"/>'
            )
            rows_svg.append(
                f'<text x="{box_x + 10}" y="{y + 14}" '
                f'font-family="sans-serif" font-size="11" font-weight="bold" fill="{red}">'
                f"{code}</text>"
            )
            rows_svg.append(
                f'<text x="{box_x + 10}" y="{y + 28}" '
                f'font-family="sans-serif" font-size="10" fill="#333">'
                f"{name[:30]}</text>"
            )
            rows_svg.append(
                f'<text x="{box_x + box_w - 10}" y="{y + 22}" text-anchor="end" '
                f'font-family="sans-serif" font-size="12" font-weight="bold" fill="{red}">'
                f"{ects} ECTS ❌</text>"
            )
            # Verbindungspfeil
            arrow_x = cx
            arrow_y1 = y + 36
            rows_svg.append(
                f'<line x1="{arrow_x}" y1="{arrow_y1}" x2="{arrow_x}" y2="{arrow_y1 + 10}" '
                f'stroke="{red}" stroke-width="1.5" marker-end="url(#arrowred)"/>'
            )
            y += 46

    # Sammelpunkt / Pfeil-Bündelung vor dem Zertifikat
    y += 10
    if len(module_rows) > 1:
        # Linie von links und rechts zur Mitte
        rows_svg.append(
            f'<line x1="{x_center - 30}" y1="{y - 10}" x2="{x_center}" y2="{y}" '
            f'stroke="{blue}" stroke-width="1.5"/>'
        )
        rows_svg.append(
            f'<line x1="{x_center + 30}" y1="{y - 10}" x2="{x_center}" y2="{y}" '
            f'stroke="{blue}" stroke-width="1.5"/>'
        )

    # Pfeil zum Zertifikat
    rows_svg.append(
        f'<line x1="{x_center}" y1="{y}" x2="{x_center}" y2="{y + 20}" '
        f'stroke="{blue}" stroke-width="2" marker-end="url(#arrowblue)"/>'
    )
    y += 25

    # Zertifikats-Box
    cert_box_w = 350
    cert_box_x = x_center - cert_box_w // 2
    rows_svg.append(
        f'<rect x="{cert_box_x}" y="{y}" width="{cert_box_w}" height="50" rx="10" '
        f'fill="white" stroke="{blue}" stroke-width="3"/>'
    )
    rows_svg.append(
        f'<text x="{x_center}" y="{y + 20}" text-anchor="middle" '
        f'font-family="sans-serif" font-size="14" font-weight="bold" fill="{blue}">'
        f"🎓 {cert_name}</text>"
    )
    rows_svg.append(
        f'<text x="{x_center}" y="{y + 38}" text-anchor="middle" '
        f'font-family="sans-serif" font-size="12" fill="{gray}">'
        f"{completed_ects}/{required_ects} ECTS"
        + (" ✅" if missing_ects <= 0 else f" ({missing_ects} fehlen)")
        + "</text>"
    )

    # Kompletten SVG zusammenbauen
    TOP_PAD = 20
    svg_h = y + 70 + TOP_PAD
    svg_parts = [
        f'<svg xmlns="http://www.w3.org/2000/svg" width="{W}" height="{svg_h}" '
        f'viewBox="0 -{TOP_PAD} {W} {svg_h}" style="font-family:sans-serif;">',
        "<defs>",
        # Pfeil-Marker
        '<marker id="arrowgreen" viewBox="0 0 10 10" refX="5" refY="5" '
        'markerWidth="6" markerHeight="6" orient="auto-start-reverse">',
        f'<path d="M 0 0 L 10 5 L 0 10 z" fill="{green}"/>',
        "</marker>",
        '<marker id="arrowred" viewBox="0 0 10 10" refX="5" refY="5" '
        'markerWidth="6" markerHeight="6" orient="auto-start-reverse">',
        f'<path d="M 0 0 L 10 5 L 0 10 z" fill="{red}"/>',
        "</marker>",
        '<marker id="arrowblue" viewBox="0 0 10 10" refX="5" refY="5" '
        'markerWidth="6" markerHeight="6" orient="auto-start-reverse">',
        f'<path d="M 0 0 L 10 5 L 0 10 z" fill="{blue}"/>',
        "</marker>",
        "</defs>",
        # Hintergrund
        f'<rect width="{W}" height="{svg_h}" fill="white"/>',
        # Header
        f'<text x="{x_center}" y="30" text-anchor="middle" '
        f'font-family="sans-serif" font-size="20" font-weight="bold" fill="{blue}">'
        "SDG Campus — Mein Lernpfad</text>",
        # ECTS-Zusammenfassung unter Header
        f'<text x="{x_center}" y="52" text-anchor="middle" '
        f'font-family="sans-serif" font-size="13" fill="{gray}">'
        f"Fortschritt: {completed_ects}/{required_ects} ECTS"
        + (" — 🎉 Alle ECTS erreicht!" if missing_ects <= 0 else f" — Noch {missing_ects} ECTS offen")
        + "</text>",
        # Fortschrittsbalken
        f'<rect x="{bar_x}" y="{bar_y}" width="{bar_w}" height="14" rx="7" '
        f'fill="{light_gray}"/>',
        f'<rect x="{bar_x}" y="{bar_y}" width="{bar_fill}" height="14" rx="7" '
        f'fill="{green}" opacity="0.8"/>',
        f'<text x="{bar_x + bar_w // 2}" y="{bar_y + 11}" text-anchor="middle" '
        f'font-family="sans-serif" font-size="10" font-weight="bold" fill="white" '
        f'visibility="{">" if bar_fill > 30 else "hidden"}">'
        f"{int(pct * 100)}%</text>",
    ]

    svg_parts.extend(rows_svg)

    # Legende unten
    legend_y = y + 65
    svg_parts.append(
        f'<rect x="{10}" y="{legend_y - 5}" width="{W - 20}" height="30" rx="5" '
        f'fill="{light_gray}" opacity="0.5"/>'
    )
    svg_parts.append(
        f'<text x="{20}" y="{legend_y + 8}" '
        f'font-family="sans-serif" font-size="11" fill="{gray}">'
        "Legende: "
        f'<tspan fill="{green}">🟩 Grüne Boxen</tspan> = bereits erledigt | '
        f'<tspan fill="{red}">🟥 Rote Boxen</tspan> = noch offen | '
        "⬇ Pfeile = Weg zum Zertifikat"
        "</text>"
    )

    if len(module_rows) == 0:
        svg_parts.append(
            f'<text x="{x_center}" y="{box_y_start + 30}" text-anchor="middle" '
            f'font-family="sans-serif" font-size="14" fill="{gray}">'
            "Keine Module im Plan gefunden.</text>"
        )

    svg_parts.append("</svg>")

    return "\n".join(svg_parts)
