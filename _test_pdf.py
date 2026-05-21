from tools.pdf_tools import generate_plan_pdf

# Test 1: No args
r1 = generate_plan_pdf(1)
assert r1["total_modules"] == 37, f"Test 1: expected 37, got {r1['total_modules']}"
print(f"Test 1 ✅ ({r1['total_modules']} Module, keine IDs)")

# Test 2: Only completed_module_ids
r2 = generate_plan_pdf(1, ["SDG7-CH-NAM","SDG4-CH-FLEX","SDG11-CH-CG","SDG11-V-UJC"])
assert r2["total_modules"] == 4, f"Test 2: expected 4, got {r2['total_modules']}"
print(f"Test 2 ✅ ({r2['total_modules']} Module, {r2['completed_modules']} grün)")

# Test 3: Both params
r3 = generate_plan_pdf(1, ["SDG7-CH-NAM","SDG4-CH-FLEX"], ["SDG7-CH-NAM","SDG4-CH-FLEX","SDG11-CH-CG","SDG11-V-UJC"])
assert r3["total_modules"] == 4 and r3["completed_modules"] == 2, f"Test 3 failed"
print(f"Test 3 ✅ ({r3['total_modules']} Module, {r3['completed_modules']} grün, {r3['total_modules']-r3['completed_modules']} rot)")

# Test 4: Empty lists
r4 = generate_plan_pdf(1, [], [])
assert r4["total_modules"] == 37, f"Test 4: expected 37, got {r4['total_modules']}"
print(f"Test 4 ✅ ({r4['total_modules']} Module, leere Listen)")
