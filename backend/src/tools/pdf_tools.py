"""PDF-Tools für den SDG Campus Lernpfadgenerator.
Erzeugt moderne, korrekte PDF-Lernpläne (deepseekHarness Redesign 2026-08).

Seite 1: Kopfband, ECTS-Summen-Karten, Fortschritt, Lernpfad gruppiert nach Stufen.
Seite 2: Das 5-Stufen-Lernpfad-Diagramm als Bild.
"""
import base64
import os
import tempfile
from datetime import datetime

from fpdf import FPDF

from tools.utils import convert_ids_to_codes

# ─── Design-Palette (abgestimmt auf das 5-Karten-SVG-Template) ─────────
C_BLUE_DARK = (0, 63, 116)      # SDG-Blau (Kopfband)
C_TEXT = (15, 23, 42)           # fast schwarz (slate-900)
C_GRAY = (100, 116, 139)       # slate-500
C_LIGHT = (241, 245, 249)      # slate-100 (Hintergründe)
C_WHITE = (255, 255, 255)
C_GREEN = (16, 185, 129)       # erledigt
C_ORANGE = (249, 115, 22)      # offen

# Reihenfolge/Farben identisch zum 5-Karten-SVG-Template
STAGES = [
    {"key": "Einführung", "label": "STUFE 1 · EINFÜHRUNG", "c": (59, 130, 246), "light": (239, 246, 255)},
    {"key": "Grundlage",  "label": "STUFE 2 · GRUNDLAGE",   "c": (16, 185, 129), "light": (236, 253, 245)},
    {"key": "Challenge",  "label": "STUFE 3 · CHALLENGE",   "c": (249, 115, 22), "light": (255, 247, 237)},
    {"key": "Vertiefung", "label": "STUFE 4 · VERTIEFUNG",  "c": (139, 92, 246), "light": (245, 243, 255)},
]


def _ects(v):
    """ECTS ohne überflüssige Nachkommastellen: 1, 2, 2,5, 3."""
    v = float(v or 0)
    if abs(v - round(v)) < 1e-6:
        return str(int(round(v)))
    return ("%.1f" % v).replace(".", ",")


def _load_cert_modules(cert_id):
    """Alle Zertifikats-Module inkl. Typ/SDG/Uni laden (gleiche Quelle wie Diagramm)."""
    from db_manager import get_db_cursor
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


class _PlanPDF(FPDF):
    """FPDF mit Footer auf jeder Seite."""

    def footer(self):
        self.set_y(-14)
        self.set_draw_color(*C_LIGHT)
        self.set_line_width(0.3)
        self.line(12, self.get_y(), 198, self.get_y())
        self.set_font("DejaVu", "", 7)
        self.set_text_color(*C_GRAY)
        self.set_xy(12, self.get_y() + 1.5)
        self.cell(0, 4, "Generiert vom SDG Campus Lernpfadgenerator  ·  https://sdg-campus.de", new_x="LMARGIN", new_y="NEXT")


def _draw_check(pdf, x, y, color, s=3.2):
    """Vektor-Häkchen statt Emoji."""
    pdf.set_draw_color(*color)
    pdf.set_line_width(0.6)
    pdf.line(x, y + s * 0.55, x + s * 0.35, y + s * 0.95)
    pdf.line(x + s * 0.35, y + s * 0.95, x + s * 1.05, y + s * 0.05)


def generate_plan_pdf(cert_id: int, completed_module_ids: list = None, plan_module_ids: list = None, email: str = "") -> dict:
    """Erzeugt einen modernen PDF-Lernplan als Base64.

    Korrekte Logik:
      - required_ects = Zertifikatsschwelle (10), wird NICHT durch den Plan verändert
      - completed_ects = Summe der erledigten Module (innerhalb des Plans)
      - planned_ects   = Summe aller Module im Plan
      - missing_ects   = max(0, required - completed)
      - Keine Modul-Codes sichtbar, keine abgeschnittenen Namen, keine Emojis
    """
    from fpdf import FPDF
    from tools.cert_tools import list_certificates
    from tools.diagram_tools import generate_learning_path_diagram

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

    cert_name = cert_info.get("name", "Certificate of Basic Studies")
    required_ects = float(cert_info.get("required_ects", 10) or 10)

    plan_codes = set(convert_ids_to_codes(plan_module_ids or [], None)) if plan_module_ids else None
    done_codes = set(convert_ids_to_codes(completed_module_ids, None))

    all_mods = _load_cert_modules(cert_id)
    rows = []
    for m in all_mods:
        code = m.get("module_code", "")
        if plan_codes is not None and code not in plan_codes:
            continue
        rows.append({
            "code": code,
            "name": m.get("module_name", ""),
            "ects": float(m.get("ects_credits") or 0),
            "type": (m.get("course_type") or "").strip(),
            "sdg": m.get("sdg_id"),
            "uni": (m.get("origin_university") or "").strip(),
            "done": code in done_codes,
        })

    if not rows:
        return {"error": "Keine Module für dieses Zertifikat ausgewählt"}

    completed_ects = round(sum(r["ects"] for r in rows if r["done"]), 1)
    planned_ects = round(sum(r["ects"] for r in rows), 1)
    missing_ects = round(max(0.0, required_ects - completed_ects), 1)
    pct = min(completed_ects / required_ects, 1.0) if required_ects > 0 else 0.0

    pdf = _PlanPDF(orientation="P", unit="mm", format="A4")
    pdf.set_margins(12, 12, 12)
    pdf.set_auto_page_break(auto=True, margin=16)
    pdf.add_font("DejaVu", "", "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf", uni=True)
    pdf.add_font("DejaVu", "B", "/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf", uni=True)
    pdf.add_page()

    # ── Kopfband (full-bleed) ──
    pdf.set_fill_color(*C_BLUE_DARK)
    pdf.rect(0, 0, 210, 34, style="F")
    pdf.set_text_color(*C_WHITE)
    pdf.set_font("DejaVu", "B", 19)
    pdf.set_xy(12, 7)
    pdf.cell(120, 10, "SDG CAMPUS", new_x="LMARGIN", new_y="NEXT")
    pdf.set_font("DejaVu", "", 11)
    pdf.set_xy(12, 18)
    pdf.cell(120, 6, "Lernpfadgenerator  ·  Mein Lernplan", new_x="LMARGIN", new_y="NEXT")
    pdf.set_font("DejaVu", "B", 10)
    pdf.set_fill_color(255, 255, 255)
    pdf.set_text_color(*C_BLUE_DARK)
    pdf.rect(160, 9.5, 38, 11, style="F", round_corners=True, corner_radius=5.5)
    pdf.set_xy(160, 12.5)
    pdf.cell(38, 6, "LERNPLAN", align="C", new_x="LMARGIN", new_y="NEXT")

    # ── Zertifikatszeile ──
    pdf.set_text_color(*C_TEXT)
    pdf.set_font("DejaVu", "B", 12.5)
    pdf.set_xy(12, 41)
    pdf.cell(0, 7, cert_name, new_x="LMARGIN", new_y="NEXT")
    pdf.set_font("DejaVu", "", 9)
    pdf.set_text_color(*C_GRAY)
    pdf.set_xy(12, 48.5)
    pdf.cell(0, 5, "Zertifikatsschwelle: " + _ects(required_ects) + " ECTS  ·  Stand: " + datetime.now().strftime("%d.%m.%Y"), new_x="LMARGIN", new_y="NEXT")

    # ── Summen-Karten ──
    cards = [
        ("ERFORDERLICH", _ects(required_ects), C_BLUE_DARK, (239, 246, 255)),
        ("ERREICHT", _ects(completed_ects), C_GREEN, (236, 253, 245)),
        ("NOCH OFFEN", _ects(missing_ects), C_ORANGE, (255, 247, 237)),
    ]
    cx = 12
    for label, val, color, light in cards:
        pdf.set_fill_color(*light)
        pdf.rect(cx, 56, 59, 21, style="F", round_corners=True, corner_radius=3)
        pdf.set_fill_color(*color)
        pdf.rect(cx, 56, 2.2, 21, style="F", round_corners=True, corner_radius=1.1)
        pdf.set_text_color(*C_GRAY)
        pdf.set_font("DejaVu", "", 7.5)
        pdf.set_xy(cx + 6, 58.5)
        pdf.cell(50, 4, label, new_x="LMARGIN", new_y="NEXT")
        pdf.set_text_color(*C_TEXT)
        pdf.set_font("DejaVu", "B", 15)
        pdf.set_xy(cx + 6, 63.5)
        pdf.cell(50, 8, val, new_x="LMARGIN", new_y="NEXT")
        pdf.set_font("DejaVu", "", 8)
        pdf.set_text_color(*C_GRAY)
        pdf.set_xy(cx + 14, 67.5)
        pdf.cell(40, 6, "ECTS", new_x="LMARGIN", new_y="NEXT")
        cx += 62

    # ── Fortschrittsbalken ──
    py = 81
    pdf.set_font("DejaVu", "B", 8.5)
    pdf.set_text_color(*C_TEXT)
    pdf.set_xy(12, py)
    pdf.cell(150, 5, "FORTSCHRITT RICHTUNG ZERTIFIKAT", new_x="LMARGIN", new_y="NEXT")
    pdf.set_text_color(*C_GRAY)
    pdf.set_font("DejaVu", "", 8.5)
    pdf.set_xy(184, py)
    pdf.cell(14, 5, str(int(round(pct * 100))) + "%", align="R", new_x="LMARGIN", new_y="NEXT")
    pdf.set_fill_color(226, 232, 240)
    pdf.rect(12, py + 6, 186, 4.6, style="F", round_corners=True, corner_radius=2.3)
    if pct > 0:
        pdf.set_fill_color(*C_GREEN)
        pdf.rect(12, py + 6, max(4.6, 186 * pct), 4.6, style="F", round_corners=True, corner_radius=2.3)

    # ── Lernpfad-Abschnitt ──
    y = 100
    pdf.set_font("DejaVu", "B", 13)
    pdf.set_text_color(*C_TEXT)
    pdf.set_xy(12, y)
    pdf.cell(0, 7, "Dein Lernpfad", new_x="LMARGIN", new_y="NEXT")
    pdf.set_fill_color(*C_BLUE_DARK)
    pdf.rect(12, y + 7.5, 16, 1.2, style="F")
    y += 12

    by_type = {}
    stage_keys = [s["key"] for s in STAGES]
    for r in rows:
        key = r["type"] if r["type"] in stage_keys else "Weitere"
        by_type.setdefault(key, []).append(r)

    order = stage_keys + ["Weitere"]
    for key in order:
        stage_rows = by_type.get(key, [])
        if not stage_rows:
            continue
        st = next((s for s in STAGES if s["key"] == key), None)
        color = st["c"] if st else C_GRAY
        light = st["light"] if st else C_LIGHT
        stage_sum = round(sum(r["ects"] for r in stage_rows), 1)

        pdf.set_fill_color(*color)
        pdf.rect(12, y, 186, 8, style="F", round_corners=True, corner_radius=2)
        pdf.set_text_color(*C_WHITE)
        pdf.set_font("DejaVu", "B", 9)
        pdf.set_xy(15, y + 1.2)
        pdf.cell(120, 5.5, st["label"] if st else "WEITERE MODULE", new_x="LMARGIN", new_y="NEXT")
        pdf.set_font("DejaVu", "", 8.5)
        pdf.set_xy(168, y + 1.2)
        pdf.cell(27, 5.5, _ects(stage_sum) + " ECTS", align="R", new_x="LMARGIN", new_y="NEXT")
        y += 9.5

        for i, r in enumerate(stage_rows):
            bg = (255, 255, 255) if i % 2 == 0 else C_LIGHT
            pdf.set_font("DejaVu", "B", 9.5)
            name_w = 118
            width = pdf.get_string_width(r["name"])
            lines = max(1, int(width // name_w) + 1)
            row_h = max(11, lines * 4.6 + 7.5)
            if y + row_h > 281:
                pdf.add_page()
                y = 15
            pdf.set_fill_color(*bg)
            pdf.rect(12, y, 186, row_h, style="F", round_corners=True, corner_radius=2)
            pdf.set_draw_color(226, 232, 240)
            pdf.set_line_width(0.2)
            pdf.rect(12, y, 186, row_h, style="D", round_corners=True, corner_radius=2)

            pdf.set_text_color(*C_TEXT)
            pdf.set_font("DejaVu", "B", 9.5)
            pdf.set_xy(17, y + 2.2)
            pdf.multi_cell(name_w, 4.6, r["name"], new_x="LMARGIN", new_y="NEXT")

            uni_txt = r["uni"] or ""
            if r["sdg"]:
                uni_txt = uni_txt + ("  ·  " if uni_txt else "") + "SDG " + str(r["sdg"])
            pdf.set_text_color(*C_GRAY)
            pdf.set_font("DejaVu", "", 7.5)
            pdf.set_xy(17, y + 2.2 + lines * 4.6 + 0.4)
            pdf.cell(name_w, 4, uni_txt, new_x="LMARGIN", new_y="NEXT")

            bx, bw = 138, 26
            pdf.set_fill_color(*light)
            pdf.rect(bx, y + row_h / 2 - 4, bw, 8, style="F", round_corners=True, corner_radius=4)
            pdf.set_text_color(*color)
            pdf.set_font("DejaVu", "B", 8.5)
            pdf.set_xy(bx, y + row_h / 2 - 2.4)
            pdf.cell(bw, 5, _ects(r["ects"]) + " ECTS", align="C", new_x="LMARGIN", new_y="NEXT")

            if r["done"]:
                _draw_check(pdf, 172, y + row_h / 2 - 1.8, C_GREEN)
                pdf.set_text_color(*C_GREEN)
                pdf.set_font("DejaVu", "B", 7.5)
                pdf.set_xy(177, y + row_h / 2 - 1.6)
                pdf.cell(19, 4.5, "Erledigt", new_x="LMARGIN", new_y="NEXT")
            else:
                pdf.set_draw_color(*C_GRAY)
                pdf.set_line_width(0.4)
                pdf.circle(173.6, y + row_h / 2, 1.6)
                pdf.set_text_color(*C_GRAY)
                pdf.set_font("DejaVu", "", 7.5)
                pdf.set_xy(177, y + row_h / 2 - 1.6)
                pdf.cell(19, 4.5, "Offen", new_x="LMARGIN", new_y="NEXT")
            y += row_h + 2
        y += 1

    # ── Seite 2: Visueller Lernpfad ──
    pdf.add_page()
    pdf.set_font("DejaVu", "B", 13)
    pdf.set_text_color(*C_TEXT)
    pdf.set_xy(12, 12)
    pdf.cell(0, 7, "Visueller Lernpfad", new_x="LMARGIN", new_y="NEXT")
    pdf.set_font("DejaVu", "", 9)
    pdf.set_text_color(*C_GRAY)
    pdf.set_xy(12, 19)
    pdf.cell(0, 5, "Deine 5 Stufen vom Einstieg bis zum Zertifikat", new_x="LMARGIN", new_y="NEXT")

    diagram = generate_learning_path_diagram(cert_id, [r["code"] for r in rows], done_codes)
    if "svg" in diagram and diagram.get("svg"):
        try:
            from cairosvg import svg2png
            png_bytes = svg2png(bytestring=diagram["svg"].encode("utf-8"), scale=2.0)
            tmp = tempfile.NamedTemporaryFile(suffix=".png", delete=False)
            tmp.write(png_bytes)
            tmp_path = tmp.name
            tmp.close()
            img_h = 186 * 1280 / 2400
            pdf.set_draw_color(226, 232, 240)
            pdf.set_line_width(0.3)
            pdf.rect(11, 27.5, 188, img_h + 3, style="D", round_corners=True, corner_radius=3)
            pdf.image(tmp_path, x=12.5, y=29, w=185)
            os.unlink(tmp_path)
        except Exception as e:
            pdf.set_font("DejaVu", "", 9)
            pdf.set_text_color(*C_GRAY)
            pdf.set_xy(12, 30)
            pdf.multi_cell(0, 5, "Hinweis: Das Diagramm konnte nicht eingebettet werden (" + type(e).__name__ + ").", new_x="LMARGIN", new_y="NEXT")

    pdf_bytes = pdf.output()
    b64 = base64.b64encode(pdf_bytes).decode("ascii")
    done_list = sorted(done_codes)
    plan_list = [r["code"] for r in rows]

    result = {
        "base64": b64,
        "filename": "lernplan_sdg_campus.pdf",
        "cert_name": cert_name,
        "completed_ects": completed_ects,
        "required_ects": required_ects,
        "missing_ects": missing_ects,
        "total_modules": len(rows),
        "completed_modules": sum(1 for r in rows if r["done"]),
        "planned_ects": planned_ects,
        "message": "PDF-Lernplan erstellt: " + _ects(completed_ects) + "/" + _ects(required_ects) + " ECTS erreicht, " + _ects(missing_ects) + " ECTS noch offen.",
        "download_url": ("/local/ai_system/download_plan.php?cert_id=" + str(cert_id)
                         + "&plan=" + "|".join(plan_list)
                         + "&codes=" + "|".join(done_list)),
    }
    if email:
        result["email_sent"] = False
        result["email"] = email
    return result

