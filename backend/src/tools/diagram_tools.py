"""SVG-Diagramm-Generator für den SDG Campus Lernpfad.
Erzeugt ein visuelles Lernpfad-Diagramm als SVG-String.
"""

from tools.utils import convert_ids_to_codes, filter_modules_and_calculate_ects


def generate_learning_path_diagram(
    cert_id: int,
    plan_module_ids: list = None,
    completed_module_ids: list = None,
    theme: str = "light",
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
    from tools.module_tools import get_module_full_details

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

    # IDs zu Codes konvertieren
    completed_module_ids = convert_ids_to_codes(completed_module_ids, get_module_full_details)
    plan_module_ids = convert_ids_to_codes(plan_module_ids, get_module_full_details)

    # Module filtern und ECTS berechnen
    module_rows, completed_ects, planned_ects = filter_modules_and_calculate_ects(
        modules, plan_module_ids, completed_module_ids
    )

    # Sortierung: erledigte zuerst
    module_rows.sort(key=lambda r: (not r[4], r[0]))

    missing_ects = max(0, required_ects - completed_ects)
    total_modules = len(module_rows)
    completed_count = len([r for r in module_rows if r[4]])

    # SVG bauen
    svg = _build_svg(cert_name, module_rows, completed_ects, required_ects, missing_ects, theme)

    return {
        "svg": svg,
        "width": 600,
        "height": 200 + total_modules * 45 + 15,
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
    theme: str = "light",
) -> str:
    """Baut ein Lernpfad-SVG: Stationen mit Kreisen und Beschriftung."""
    W = 640
    LINE_X = 90       # U-Bahn-Linie (vertikal)
    LABEL_X = 115     # Stationsname rechts neben der Linie
    ECTS_X = 545      # ECTS-Anzeige rechtsbündig (text-anchor=end)
    
    text_color = "#FFFFFF" if theme == "dark" else "#1A1A1A"
    gray = "#AAAAAA" if theme == "dark" else "#999999"
    light_gray = "#555555" if theme == "dark" else "#E0E0E0"
    green = "#1B6B2E"
    blue = "#003F74"
    open_red = "#D32F2F"  # Dezentes Rot für offene Module

    def _truncate_word(text, max_px, font_size=11):
        """Kürzt Text an Wortgrenzen mit … (Pixel-basiert)."""
        avg_char = 6.5  # ~px pro Zeichen bei 11px sans-serif
        if font_size != 11:
            avg_char = avg_char * (font_size / 11)
        if len(text) * (avg_char) <= max_px:
            return text
        words = text.split(" ")
        result = ""
        for word in words:
            test = (result + " " + word).strip()
            if (len(test) + 1) * avg_char <= max_px:
                result = test
            else:
                break
        return result + "…" if result else text[:int(max_px / avg_char) - 1] + "…"

    def _xml_escape(s):
        return s.replace("&", "&amp;").replace("<", "&lt;").replace(">", "&gt;")

    pct = min(completed_ects / required_ects, 1.0) if required_ects > 0 else 0
    bar_w = 400
    bar_x = (W - bar_w) // 2
    bar_y = 85

    rows_svg = []
    y = 135

    # ─── Header: Fortschritt ───
    rows_svg.append(
        f'<text x="{W // 2}" y="30" text-anchor="middle" '
        f'font-family="sans-serif" font-size="20" font-weight="bold" fill="{blue}">'
        f"SDG Campus — Mein Lernpfad</text>"
    )
    rows_svg.append(
        f'<text x="{W // 2}" y="50" text-anchor="middle" '
        f'font-family="sans-serif" font-size="13" fill="{gray}">'
        f"Fortschritt: {completed_ects}/{required_ects} ECTS"
        + ("" if missing_ects <= 0 else f" — Noch {missing_ects} ECTS offen")
        + "</text>"
    )
    # Progress bar
    if required_ects > 0:
        rows_svg.append(
            f'<rect x="{bar_x}" y="60" width="{bar_w}" height="8" rx="4" '
            f'fill="{light_gray}" />'
        )
        if pct > 0:
            fill_w = int(bar_w * pct)
            rows_svg.append(
                f'<rect x="{bar_x}" y="60" width="{fill_w}" height="8" rx="4" '
                f'fill="{green}"/>'
            )
        rows_svg.append(
            f'<text x="{bar_x + bar_w + 8}" y="68" '
            f'font-family="sans-serif" font-size="11" fill="{gray}">'
            f"{int(pct * 100)}%</text>"
        )

    def station_y(index):
        return y + index * 48
    
    total = len(module_rows)
    line_bottom = station_y(total) + 20  # Platz für letzten Node

    # ─── Metro-Basislinie (grau) ───
    rows_svg.append(
        f'<line x1="{LINE_X}" y1="{y - 5}" x2="{LINE_X}" y2="{line_bottom}" '
        f'stroke="{light_gray}" stroke-width="4" stroke-linecap="round"/>'
    )

    for i, (code, name, _, ects, done) in enumerate(module_rows):
        sy = station_y(i)

        # Grünes Segment für erledigte Module
        if done:
            line_top = y - 5 if i == 0 else sy - 24
            rows_svg.append(
                f'<line x1="{LINE_X}" y1="{line_top}" x2="{LINE_X}" y2="{sy + 10}" '
                f'stroke="{green}" stroke-width="4" stroke-linecap="round"/>'
            )

        # Stations-Kreis
        if done:
            rows_svg.append(
                f'<circle cx="{LINE_X}" cy="{sy}" r="9" '
                f'fill="{green}" stroke="{green}" stroke-width="2"/>'
            )
            # Weißer Check
            rows_svg.append(
                f'<text x="{LINE_X}" y="{sy + 3}" text-anchor="middle" '
                f'font-family="sans-serif" font-size="10" fill="white">✓</text>'
            )
        else:
            rows_svg.append(
                f'<circle cx="{LINE_X}" cy="{sy}" r="7" '
                f'fill="white" stroke="{open_red}" stroke-width="2"/>'
            )

        # Modulname rechts neben der Station (Farbe wie Kreis: grün=erledigt, rot=offen)
        name_color = green if done else open_red
        rows_svg.append(
            f'<text x="{LABEL_X}" y="{sy + 4}" '
            f'font-family="sans-serif" font-size="12" font-weight="bold" fill="{name_color}">'
            f"{_truncate_word(_xml_escape(name), 345, 12)}</text>"
        )

        # ECTS rechtsbündig
        color = green if done else open_red
        rows_svg.append(
            f'<text x="{ECTS_X}" y="{sy + 4}" text-anchor="end" '
            f'font-family="sans-serif" font-size="13" font-weight="bold" fill="{color}">'
            f"{ects} ECTS</text>"
        )

        # Trennstrich zwischen offenen Modulen
        if not done and i < total - 1:
            rows_svg.append(
                f'<line x1="{LINE_X - 8}" y1="{sy + 10}" x2="{LINE_X + 8}" y2="{sy + 10}" '
                f'stroke="{light_gray}" stroke-width="1" stroke-dasharray="3,3"/>'
            )



    # ─── L-förmiger Pfeil zum Zertifikat ───
    # Vertikal bis zur Höhe des Kastens
    rows_svg.append(
        f'<line x1="{LINE_X}" y1="{line_bottom}" x2="{LINE_X}" y2="{cert_y}" '
        f'stroke="{blue}" stroke-width="2"/>'
    )
    # Horizontal mit Pfeilspitze auf den Kasten
    rows_svg.append(
        f'<line x1="{LINE_X}" y1="{cert_y}" x2="{cert_box_x + 50}" y2="{cert_y}" '
        f'stroke="{blue}" stroke-width="2" marker-end="url(#arrowblue)"/>'
    )

    # ─── Zertifikat als Endstation ───
    cert_y = line_bottom + 40
    cert_box_w = 400
    cert_box_x = (W - cert_box_w) // 2
    rows_svg.append(
        f'<rect x="{cert_box_x}" y="{cert_y}" width="{cert_box_w}" height="56" rx="12" '
        f'fill="white" stroke="{blue}" stroke-width="3"/>'
    )
    # 🏁 Terminal-Icon links
    rows_svg.append(
        f'<text x="{cert_box_x + 18}" y="{cert_y + 36}" '
        f'font-family="sans-serif" font-size="20">🏆</text>'
    )
    rows_svg.append(
        f'<text x="{cert_box_x + 50}" y="{cert_y + 22}" '
        f'font-family="sans-serif" font-size="14" font-weight="bold" fill="{blue}">'
        f"SDG Campus Zertifikat</text>"
    )
    rows_svg.append(
        f'<text x="{cert_box_x + 50}" y="{cert_y + 40}" '
        f'font-family="sans-serif" font-size="12" fill="{text_color}">'
        f"{completed_ects}/{required_ects} ECTS"
        + (" 🎉" if missing_ects <= 0 else f" ({missing_ects:.1f} fehlen)")
        + "</text>"
    )

    # ─── Legende (zentriert) ───
    legend_y = cert_y + 70
    cx = W // 2
    rows_svg.append(
        f'<text x="{cx}" y="{legend_y}" text-anchor="middle" '
        f'font-family="sans-serif" font-size="10" fill="{gray}">'
        f'<tspan fill="{green}">●</tspan><tspan> Erledigt </tspan>'
        f'<tspan fill="{open_red}">○</tspan><tspan> Offen </tspan>'
        f'<tspan> ⬇ Metro-Linie = Weg zum Zertifikat</tspan>'
        f'</text>'
    )

    # Höhe berechnen
    total_height = legend_y + 30

    svg_parts = [
        f'<svg xmlns="http://www.w3.org/2000/svg" width="{W}" height="{total_height}" '
        f'viewBox="0 0 {W} {total_height}" style="font-family:sans-serif;">',
        f'<rect width="100%" height="100%" fill="white"/>',
        '<defs>',
        f'<marker id="arrowblue" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse"><path d="M 0 0 L 10 5 L 0 10 z" fill="{blue}"/></marker>',
        '</defs>',
    ]
    svg_parts.extend(rows_svg)
    svg_parts.append('</svg>')

    return "\n".join(svg_parts)
