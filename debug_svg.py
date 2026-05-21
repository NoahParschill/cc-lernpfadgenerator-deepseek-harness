"""Debug: Test SVG to PNG conversion and PDF embedding."""
import base64
import tempfile
import os

from cairosvg import svg2png

# Test SVG conversion directly
svg_content = '''<svg xmlns="http://www.w3.org/2000/svg" width="200" height="100">
  <rect width="200" height="100" fill="#003F74" rx="10"/>
  <text x="100" y="55" text-anchor="middle" font-family="sans-serif" font-size="16" fill="white">Test SVG</text>
</svg>'''

try:
    png_bytes = svg2png(bytestring=svg_content.encode("utf-8"), scale=2.0)
    print(f"PNG size: {len(png_bytes)} bytes")
except Exception as e:
    print(f"cairosvg error: {type(e).__name__}: {e}")

# Now test full flow
from tools.pdf_tools import generate_plan_pdf
import sys

# Force stderr to see warnings
result = generate_plan_pdf(1, plan_module_ids=["SDG7-CH-NAM","SDG4-CH-FLEX"], completed_module_ids=["SDG7-CH-NAM"])
if "error" in result:
    print(f"Error: {result['error']}")
else:
    pdf_bytes = base64.b64decode(result["base64"])
    print(f"PDF size: {len(pdf_bytes)} bytes")

# Try with trace
from tools.diagram_tools import generate_learning_path_diagram
diag = generate_learning_path_diagram(1, plan_module_ids=["SDG7-CH-NAM","SDG4-CH-FLEX"], completed_module_ids=["SDG7-CH-NAM"])
print(f"SVG present: {'svg' in diag}")
if "svg" in diag:
    print(f"SVG length: {len(diag['svg'])}")
    try:
        png_data = svg2png(bytestring=diag["svg"].encode("utf-8"), scale=2.0)
        print(f"Converted: {len(png_data)} bytes PNG")
    except Exception as e:
        print(f"SVG conversion failed: {type(e).__name__}: {e}")
        import traceback
        traceback.print_exc()
