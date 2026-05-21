"""PDF-Tools für den SDG Campus Lernpfadgenerator.
Erzeugt PDF-Lernpläne aus Zertifikats- und Moduldaten (ohne fpdf2-Import hier).
"""
import json
import os

def generate_plan_pdf(cert_id: int, completed_module_ids: list = None, plan_module_ids: list = None, email: str = "") -> dict:
    """Erzeugt einen PDF-Lernplan als Base64. Gibt dict mit base64 + metadata zurück.
    
    Args:
        cert_id: Zertifikats-ID
        completed_module_ids: Liste abgeschlossener Modul-IDs oder -Codes (grün)
        plan_module_ids: Nur diese Module anzeigen. Wenn None, werden alle angezeigt.
        email: Optional E-Mail-Adresse für Versand
    
    Returns:
        dict mit base64-PDF, filename, metadata
    """
    from fpdf import FPDF
    
    # Daten laden
    from tools.cert_tools import get_certificate_structure, list_certificates
    from tools.module_tools import get_module_full_details
    from tools.sdg_tools import get_modules_by_sdg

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
    if completed_module_ids and completed_module_ids[0] and isinstance(completed_module_ids[0], (int, float)):
        from tools.module_tools import get_module_full_details
        code_ids = []
        for mid in completed_module_ids:
            details = get_module_full_details(mid)
            if details:
                code_ids.append(details.get("module_code", str(mid)))
        completed_module_ids = code_ids

    # plan_module_ids ebenfalls konvertieren falls numerisch
    if plan_module_ids and plan_module_ids and isinstance(plan_module_ids[0], (int, float)):
        from tools.module_tools import get_module_full_details
        plan_code_ids = []
        for mid in plan_module_ids:
            details = get_module_full_details(mid)
            if details:
                plan_code_ids.append(details.get("module_code", str(mid)))
        plan_module_ids = plan_code_ids

    # ─── PDF bauen ───
    pdf = FPDF(orientation='P', unit='mm', format='A4')
    pdf.add_page()
    pdf.set_auto_page_break(auto=True, margin=20)
    
    # Unicode-Schriftart für Umlaute/Sonderzeichen
    FONT = "DejaVu"
    pdf.add_font(FONT, "", "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf", uni=True)
    pdf.add_font(FONT, "B", "/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf", uni=True)
    pdf.add_font(FONT, "I", "/usr/share/fonts/truetype/dejavu/DejaVuSans-Oblique.ttf", uni=True)

    # Farbpalette
    blue = (0, 63, 116)      # SDG-Campus Blau
    green = (27, 41, 21)     # SDG-Campus Grün
    gray = (100, 100, 100)
    light_gray = (240, 240, 240)

    # Titel
    pdf.set_font(FONT, "B", 22)
    pdf.set_text_color(*blue)
    pdf.cell(0, 14, "SDG Campus", new_x="LMARGIN", new_y="NEXT")
    pdf.set_font(FONT, "", 16)
    pdf.set_text_color(*green)
    pdf.cell(0, 10, "Mein Lernplan", new_x="LMARGIN", new_y="NEXT")

    pdf.ln(4)

    # Zertifikats-Info
    pdf.set_font(FONT, "B", 13)
    pdf.set_text_color(*blue)
    pdf.cell(0, 8, f"Zertifikat: {cert_name}", new_x="LMARGIN", new_y="NEXT")
    pdf.set_font(FONT, "", 11)
    pdf.set_text_color(0, 0, 0)
    completed_ects = 0
    planned_ects = 0
    module_rows = []
    for m in modules:
        code = m.get("module_code", "")
        name = m.get("module_name", m.get("name", "Unbekannt"))
        uni = m.get("origin_university", "") or ""
        ects = float(m.get("ects_credits") or 0)
        # Fallback: wenn plan_module_ids fehlt aber completed_module_ids übergeben wurde,
        # nimm completed_module_ids als Plan (alle geplanten Module = erledigt)
        if plan_module_ids is None and completed_module_ids:
            plan_module_ids = completed_module_ids.copy()
        # Nur Module anzeigen die im Plan sind (oder alle wenn kein Plan)
        if plan_module_ids and code not in plan_module_ids:
            continue
        done = code in (completed_module_ids or [])
        if done:
            completed_ects += ects
        planned_ects += ects
        module_rows.append((code, name, uni, ects, done))
    
    # Wenn ein Plan gesetzt ist, zählen nur geplante ECTS
    if plan_module_ids:
        required_ects = max(required_ects, planned_ects)
    
    missing_ects = max(0, required_ects - completed_ects)

    pdf.cell(0, 7, f"Erforderliche ECTS: {required_ects}", new_x="LMARGIN", new_y="NEXT")
    pdf.set_text_color(*green)
    pdf.cell(0, 7, f"Bereits erreicht: {completed_ects} ECTS", new_x="LMARGIN", new_y="NEXT")
    if missing_ects > 0:
        pdf.set_text_color(200, 100, 0)
        pdf.cell(0, 7, f"Noch offen: {missing_ects} ECTS", new_x="LMARGIN", new_y="NEXT")
    else:
        pdf.set_text_color(*green)
        pdf.set_font(FONT, "B", 13)
        pdf.cell(0, 10, "Gratulation! Alle ECTS erreicht!", new_x="LMARGIN", new_y="NEXT")

    pdf.set_text_color(0, 0, 0)
    pdf.ln(5)

    # Fortschrittsbalken
    if required_ects > 0:
        bar_w = 160
        pct = min(completed_ects / required_ects, 1.0)
        pdf.set_fill_color(*light_gray)
        pdf.rect(20, pdf.get_y(), bar_w, 8, style="F")
        pdf.set_fill_color(*green)
        pdf.rect(20, pdf.get_y(), int(bar_w * pct), 8, style="F")
        pdf.set_font(FONT, "", 8)
        pdf.set_text_color(255, 255, 255)
        pdf.set_xy(20 + int(bar_w * pct) - 15, pdf.get_y() + 1)
        pdf.cell(15, 6, f"{int(pct * 100)}%", align="C")
        pdf.set_xy(20, pdf.get_y() + 10)
        pdf.set_text_color(0, 0, 0)

    pdf.ln(10)

    # Modul-Tabelle
    # Sortiere: erledigte Module zuerst, dann offene
    module_rows.sort(key=lambda r: (not r[4], r[0]))
    
    pdf.set_font(FONT, "B", 11)
    pdf.set_fill_color(*blue)
    pdf.set_text_color(255, 255, 255)
    col_w = [30, 75, 35, 15, 15]  # Code, Name, Uni, ECTS, Status
    headers = ["Code", "Modul", "Hochschule", "ECTS", "Status"]
    for i, h in enumerate(headers):
        pdf.cell(col_w[i], 8, h, border=1, fill=True, align="C")
    pdf.ln()

    pdf.set_font(FONT, "", 9)
    
    # Section 1: Bereits erledigte Module (grün)
    done_rows = [r for r in module_rows if r[4]]
    if done_rows:
        pdf.set_fill_color(0, 120, 50)
        pdf.set_text_color(255, 255, 255)
        pdf.set_font(FONT, "B", 9)
        pdf.cell(sum(col_w), 6, "  ✅  Bereits erledigt", border=1, fill=True)
        pdf.ln()
        pdf.set_font(FONT, "", 9)
        for row in done_rows:
            code, name, uni, ects, done = row
            pdf.set_fill_color(220, 245, 220)
            pdf.set_text_color(0, 100, 0)
            pdf.cell(col_w[0], 7, code[:12], border=1, fill=True, align="C")
            pdf.cell(col_w[1], 7, name[:35], border=1, fill=True)
            pdf.cell(col_w[2], 7, uni[:18], border=1, fill=True)
            pdf.cell(col_w[3], 7, f"{ects}", border=1, fill=True, align="C")
            pdf.cell(col_w[4], 7, "✅ Erledigt", border=1, fill=True, align="C")
            pdf.ln()
        pdf.ln(3)
    
    # Section 2: Noch zu erledigende Module (rot)
    open_rows = [r for r in module_rows if not r[4]]
    if open_rows:
        pdf.set_fill_color(180, 30, 30)
        pdf.set_text_color(255, 255, 255)
        pdf.set_font(FONT, "B", 9)
        pdf.cell(sum(col_w), 6, "  ❌  Noch zu erledigen", border=1, fill=True)
        pdf.ln()
        pdf.set_font(FONT, "", 9)
        for row in open_rows:
            code, name, uni, ects, done = row
            pdf.set_fill_color(255, 235, 235)
            pdf.set_text_color(160, 30, 30)
            pdf.cell(col_w[0], 7, code[:12], border=1, fill=True, align="C")
            pdf.cell(col_w[1], 7, name[:35], border=1, fill=True)
            pdf.cell(col_w[2], 7, uni[:18], border=1, fill=True)
            pdf.cell(col_w[3], 7, f"{ects}", border=1, fill=True, align="C")
            pdf.cell(col_w[4], 7, "❌ Offen", border=1, fill=True, align="C")
            pdf.ln()

    pdf.ln(8)

    # Footer
    pdf.set_font(FONT, "I", 8)
    pdf.set_text_color(*gray)
    pdf.cell(0, 5, "Generiert von KI-Studienberater | SDG Campus", new_x="LMARGIN", new_y="NEXT")
    pdf.cell(0, 5, "https://sdg-campus.de", new_x="LMARGIN", new_y="NEXT")

    # ─── Zweite Seite: SVG-Lernpfad-Diagramm ───
    if plan_module_ids:
        from tools.diagram_tools import generate_learning_path_diagram
        diagram = generate_learning_path_diagram(cert_id, plan_module_ids, completed_module_ids)
        if "svg" in diagram and diagram["svg"]:
            pdf.add_page()
            try:
                import tempfile, os
                from cairosvg import svg2png
                # SVG in PNG konvertieren
                png_bytes = svg2png(
                    bytestring=diagram["svg"].encode("utf-8"),
                    scale=2.0,  # 2x für bessere Druckqualität
                )
                # Temporäre Datei für die PNG
                tmp = tempfile.NamedTemporaryFile(suffix=".png", delete=False)
                tmp.write(png_bytes)
                tmp_path = tmp.name
                tmp.close()
                # PNG in PDF einfügen (A4: 210x297mm, margin 10mm → 190mm breit)
                pdf.image(tmp_path, x=10, y=10, w=190)
                os.unlink(tmp_path)  # Temp-Datei löschen
            except Exception as e:
                # Fallback: SVG als Text notieren falls Einbettung fehlschlägt
                pdf.set_font(FONT, "", 10)
                pdf.cell(0, 10, f"Lernpfad-Diagramm: ({type(e).__name__}: {e})", new_x="LMARGIN", new_y="NEXT")

    # PDF als Base64
    pdf_bytes = pdf.output()
    import base64
    b64 = base64.b64encode(pdf_bytes).decode("ascii")

    result = {
        "base64": b64,
        "filename": f"lernplan_{cert_name[:20].replace(' ', '_')}.pdf",
        "cert_name": cert_name,
        "completed_ects": completed_ects,
        "required_ects": required_ects,
        "missing_ects": missing_ects,
        "total_modules": len(module_rows),
        "completed_modules": len([r for r in module_rows if r[4]]),
        "planned_ects": planned_ects,
        "message": f"PDF-Lernplan fuer '{cert_name}' erstellt. {completed_ects}/{required_ects} ECTS, {missing_ects} fehlen noch.",
        "download_url": f"/local/ai_system/download_plan.php?cert_id={cert_id}&codes={chr(124).join(str(c) for c in completed_module_ids)}"
    }

    # Optional: E-Mail-Versand (nur wenn email gesetzt)
    if email:
        result["email_sent"] = False
        result["email"] = email
        # Versuch E-Mail via send_message — scheitert wenn nicht konfiguriert
        try:
            from hermes_tools import send_message as hermes_send
        except ImportError:
            pass  # Kein Hermes-Kontext — E-Mail später versendbar

    return result
