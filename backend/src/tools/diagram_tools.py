"""SVG-Diagramm-Generator für den SDG Campus Lernpfad.
Erzeugt ein visuelles Lernpfad-Diagramm als SVG-String.
"""

from tools.utils import convert_ids_to_codes, filter_modules_and_calculate_ects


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
    svg = _build_svg(cert_name, module_rows, completed_ects, required_ects, missing_ects)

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
) -> str:
    """Baut ein Metro-Map-SVG: runde Stationen auf einer vertikalen Linie."""
    W = 640
    LINE_X = 90       # U-Bahn-Linie (vertikal)
    LABEL_X = 115     # Stationsname rechts neben der Linie
    ECTS_X = 545      # ECTS-Anzeige rechtsbündig (text-anchor=end)
    
    # Farben (werden via CSS custom properties an Dark/Light-Mode angepasst)
    green = "#1B6B2E"
    blue = "#003F74"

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
        f'font-family="sans-serif" font-size="13" fill="var(--tp)">'
        f"Fortschritt: {completed_ects}/{required_ects} ECTS"
        + ("" if missing_ects <= 0 else f" — Noch {missing_ects} ECTS offen")
        + "</text>"
    )
    # Progress bar
    if required_ects > 0:
        rows_svg.append(
            f'<rect x="{bar_x}" y="60" width="{bar_w}" height="8" rx="4" '
            f'fill="var(--lb)"/>'
        )
        if pct > 0:
            fill_w = int(bar_w * pct)
            rows_svg.append(
                f'<rect x="{bar_x}" y="60" width="{fill_w}" height="8" rx="4" '
                f'fill="{green}"/>'
            )
        rows_svg.append(
            f'<text x="{bar_x + bar_w + 8}" y="68" '
            f'font-family="sans-serif" font-size="11" fill="var(--tp)">'
            f"{int(pct * 100)}%</text>"
        )

    # ─── Metro-Linie (vertikaler Strang) ───
    def station_y(index):
        return y + index * 48
    
    total = len(module_rows)
    line_bottom = station_y(total) + 20  # Platz für letzten Node

    # Vertikale Linie ZEICHNEN (hinter den Nodes)
    rows_svg.append(
        f'<line x1="{LINE_X}" y1="{y - 5}" x2="{LINE_X}" y2="{line_bottom}" '
        f'stroke="var(--slb)" stroke-width="5" stroke-linecap="round"/>'
    )

    # ─── Module als Metro-Stationen ───
    # Zuerst: grüne Linien für Gruppen von erledigten Modulen
    i = 0
    while i < total:
        if module_rows[i][4]:  # done
            group_start = i
            while i < total and module_rows[i][4]:
                i += 1
            group_end = i - 1
            top = station_y(group_start) - 14
            bottom = station_y(group_end) + 14
            rows_svg.append(
                f'<line x1=\"' + str(LINE_X) + '\" y1=\"' + str(top) + '\" x2=\"' + str(LINE_X) + '\" y2=\"' + str(bottom) + '\" '
                f'stroke=\"{green}\" stroke-width="5" stroke-linecap="round"/>'
            )
        else:
            i += 1

    for i, (code, name, _, ects, done) in enumerate(module_rows):
        sy = station_y(i)
        color = green if done else "var(--tm)"
        bg = "#E8F5E9" if done else "white"
        stroke_w = 3 if done else 2
        dot_r = 9 if done else 7


        # Stations-Kreis
        if done:
            # Gefüllter grüner Kreis
            rows_svg.append(
                f'<circle cx="{LINE_X}" cy="{sy}" r="{dot_r}" '
                f'fill="{green}" stroke="{green}" stroke-width="2"/>'
            )
            # Weißer Check
            rows_svg.append(
                f'<text x="{LINE_X}" y="{sy + 3}" text-anchor="middle" '
                f'font-family="sans-serif" font-size="10" fill="white">✓</text>'
            )
        else:
            # Offener grauer Kreis
            rows_svg.append(
                f'<circle cx="{LINE_X}" cy="{sy}" r="{dot_r}" '
                f'fill="white" stroke="var(--tm)" stroke-width="2"/>'
            )

        # Trennlinie zum nächsten Node (nur bei offenen)
        if not done and i < total - 1:
            rows_svg.append(
                f'<line x1="{LINE_X - 8}" y1="{sy + 10}" x2="{LINE_X + 8}" y2="{sy + 10}" '
                f'stroke="var(--slb)" stroke-width="1" stroke-dasharray="3,3"/>'
            )

        # Code + Name rechts neben der Station
        rows_svg.append(
            f'<text x="{LABEL_X}" y="{sy - 4}" '
            f'font-family="sans-serif" font-size="10" font-weight="bold" fill="var(--tp)">'
            f"{code}</text>"
        )
        rows_svg.append(
            f'<text x="{LABEL_X}" y="{sy + 10}" '
            f'font-family="sans-serif" font-size="11" fill="var(--ts)">'
            f"{_truncate_word(name, 345)}</text>"
        )

        # ECTS + Status rechtsbündig
        status = "✅" if done else "❌"
        rows_svg.append(
            f'<text x="{ECTS_X}" y="{sy + 4}" text-anchor="end" '
            f'font-family="sans-serif" font-size="13" font-weight="bold" fill="{color}">'
            f"{ects} ECTS {status}</text>"
        )

    # ─── Pfeil zum Zertifikat ───
    arrow_y = line_bottom + 5
    rows_svg.append(
        f'<line x1="{LINE_X}" y1="{line_bottom}" x2="{LINE_X}" y2="{arrow_y + 15}" '
        f'stroke="{blue}" stroke-width="2" marker-end="url(#arrowblue)"/>'
    )

    # ─── Zertifikat als Endstation ───
    cert_y = arrow_y + 25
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
        f"{_truncate_word(cert_name, 320, 14)}</text>"
    )
    rows_svg.append(
        f'<text x="{cert_box_x + 50}" y="{cert_y + 40}" '
        f'font-family="sans-serif" font-size="12" fill="var(--tp)">'
        f"{completed_ects}/{required_ects} ECTS"
        + (" 🎉" if missing_ects <= 0 else f" ({missing_ects:.1f} fehlen)")
        + "</text>"
    )

    # ─── Legende (zentriert) ───
    legend_y = cert_y + 70
    cx = W // 2
    rows_svg.append(
        f'<text x="{cx}" y="{legend_y}" text-anchor="middle" '
        f'font-family="sans-serif" font-size="10" fill="var(--tp)">'
        f'<tspan>Legende: </tspan>'
        f'<tspan fill="{green}">●</tspan><tspan> Erledigt </tspan>'
        f'<tspan fill="var(--tm)">| </tspan>'
        f'<tspan>○ Offen </tspan>'
        f'<tspan fill="var(--tm)">| </tspan>'
        f'<tspan>⬇ Metro-Linie = Weg zum Zertifikat</tspan>'
        f'</text>'
    )

    # Höhe berechnen
    total_height = legend_y + 30

    svg_parts = [
        f'<svg xmlns="http://www.w3.org/2000/svg" width="{W}" height="{total_height}" '
        f'viewBox="0 0 {W} {total_height}" style="font-family:sans-serif;">',
        '<defs>',
        '<marker id="arrowblue" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">',
        f'<path d="M 0 0 L 10 5 L 0 10 z" fill="{blue}"/>',
        '</marker>',
        '</defs>',
        '<style>',
        '  :root { --tp:#1A1A1A; --ts:#333333; --tm:#555555; --lb:#E0E0E0; --slb:#E0E0E0; }',
        '  @media (prefers-color-scheme:dark) {',
        '    :root { --tp:#FFFFFF; --ts:#CCCCCC; --tm:#AAAAAA; --lb:#444444; --slb:#555555; }',
        '  }',
        '</style>',
    ]
    svg_parts.extend(rows_svg)
    svg_parts.append('</svg>')

    return "\n".join(svg_parts)
