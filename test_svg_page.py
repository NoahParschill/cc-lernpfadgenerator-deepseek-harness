"""Test: Check PDF size with and without SVG diagram page."""
import base64
from tools.pdf_tools import generate_plan_pdf
from tools.diagram_tools import generate_learning_path_diagram

# Test 1: With SVG
result1 = generate_plan_pdf(1, plan_module_ids=["SDG7-CH-NAM","SDG4-CH-FLEX"], completed_module_ids=["SDG7-CH-NAM"])
size1 = len(base64.b64decode(result1["base64"]))

# Test 2: Without SVG (no plan_module_ids)
result2 = generate_plan_pdf(1, completed_module_ids=["SDG7-CH-NAM","SDG4-CH-FLEX"])
size2 = len(base64.b64decode(result2["base64"]))

print(f"With SVG:    {size1} bytes")
print(f"Without SVG: {size2} bytes")
print(f"Difference:  {size1 - size2} bytes")

# Check SVG diagram content
diag = generate_learning_path_diagram(1, plan_module_ids=["SDG7-CH-NAM","SDG4-CH-FLEX"], completed_module_ids=["SDG7-CH-NAM"])
print(f"SVG returned: {'svg' in diag}")
if "svg" in diag:
    print(f"SVG length: {len(diag['svg'])} chars")
    print(f"SVG starts: {diag['svg'][:120]}")
