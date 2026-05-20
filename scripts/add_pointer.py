import re

p = r"C:\Users\pda-prakti\Desktop\cc-lernpfadgenerator\frontend\moodle_plugin\local\ai_system\index.php"
with open(p, "r", encoding="utf-8") as f:
    c = f.read()

# Add arrow CSS
old_css = "/* --- Floating AI Button --- */"
new_css = """/* --- Wilde Pfeil-Animation --- */
@keyframes wiggle { 0%,100% { transform: rotate(-10deg) scale(1); } 25% { transform: rotate(5deg) scale(1.1); } 50% { transform: rotate(-15deg) scale(.95); } 75% { transform: rotate(10deg) scale(1.05); } }
@keyframes bounce-arrow { 0%,100% { transform: translateY(0); opacity: 1; } 50% { transform: translateY(-12px); opacity: .7; } }
@keyframes floaty { 0%,100% { transform: translateY(0) rotate(-2deg); } 50% { transform: translateY(-8px) rotate(2deg); } }
@keyframes pop { 0% { transform: scale(0) rotate(-90deg); opacity:0; } 60% { transform: scale(1.2) rotate(10deg); } 100% { transform: scale(1) rotate(0deg); opacity:1; } }
.ai-pointer { position: fixed; bottom: 105px; right: 85px; z-index: 9998; display: flex; flex-direction: column; align-items: center; animation: pop .6s ease-out, floaty 3s ease-in-out infinite .6s; pointer-events: none; }
.ai-pointer-arrow { font-size: 2.8rem; line-height: 1; animation: bounce-arrow 1.2s ease-in-out infinite; text-shadow: 0 3px 10px rgba(0,0,0,.2); }
.ai-pointer-text { background: #fff; padding: 8px 18px; border-radius: 20px; font-size: .95rem; font-weight: 700; white-space: nowrap; box-shadow: 0 4px 20px rgba(0,0,0,.15); margin-bottom: 4px; border: 2px solid #e74c3c; }
.ai-pointer-text .sparkle { display: inline-block; animation: wiggle 1.5s ease-in-out infinite; }

/* --- Floating AI Button --- */"""
c = c.replace(old_css, new_css)

# Replace FAB HTML
old_html = """<div class="ai-fab" id="aiFab" onclick="openChat()">
  <div class="ai-fab-tooltip" id="aiFabTooltip">Fragen? Klick mich!</div>
  <button class="ai-fab-btn"><i class="fa fa-robot"></i></button>
</div>"""

new_html = """<div class="ai-pointer" id="aiPointer">
  <div class="ai-pointer-text"><span class="sparkle">&#x2728;</span> Hey! Klick mich! <span class="sparkle">&#x2728;</span></div>
  <div class="ai-pointer-arrow">&#x1F447;</div>
</div>

<div class="ai-fab" id="aiFab" onclick="openChat(); hidePointer();">
  <div class="ai-fab-tooltip" id="aiFabTooltip">Fragen? Klick mich!</div>
  <button class="ai-fab-btn"><i class="fa fa-robot"></i></button>
</div>"""
c = c.replace(old_html, new_html)

# Add hidePointer function
c = c.replace(
    "function openChat() {",
    "function hidePointer() { var p=document.getElementById('aiPointer'); if(p&&p.style){p.style.transition='opacity .5s,transform .5s';p.style.opacity='0';p.style.transform='scale(0) rotate(180deg)';} }\n\nfunction openChat() {"
)

with open(p, "w", encoding="utf-8") as f:
    f.write(c)
print("OK")
