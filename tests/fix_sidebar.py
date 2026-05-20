p = r"C:\Users\pda-prakti\Desktop\cc-lernpfadgenerator\frontend\moodle_plugin\local\ai_system\index.php"
with open(p, "r", encoding="utf-8") as f:
    c = f.read()

# 1. Restructure overlay HTML
old_html = """<div class="chat-overlay" id="chatOverlay">
  <div class="chat-sidebar" id="chatSidebar">
    <div class="chat-sidebar-header">
      <button class="new-chat-btn" onclick="newChat()"><i class="fa fa-plus"></i> Neuer Chat</button>
      <button class="close-sidebar-btn" onclick="toggleSidebar()">&times;</button>
    </div>
    <div class="chat-sidebar-list" id="chatList"></div>
  </div>

  <div class="chat-overlay-header">
    <button class="sidebar-toggle" onclick="toggleSidebar()"><i class="fa fa-bars"></i></button>
    <h2><i class="fa fa-robot"></i> KI Studienberater</h2>
    <button class="close-btn" onclick="closeChat()">&times;</button>
  </div>
  <div class="chat-overlay-body" id="chatBox"></div>
  <div class="chat-overlay-input">
    <input type="text" id="userInput" placeholder="Stelle eine Frage zum Studium..." autocomplete="off">
    <button onclick="sendMessage()"><i class="fa fa-paper-plane"></i></button>
  </div>
</div>"""

new_html = """<div class="chat-overlay" id="chatOverlay">
  <div class="chat-inner">
    <div class="chat-sidebar" id="chatSidebar">
      <div class="chat-sidebar-header">
        <button class="new-chat-btn" onclick="newChat()"><i class="fa fa-plus"></i> Neuer Chat</button>
        <button class="close-sidebar-btn" onclick="toggleSidebar()">&times;</button>
      </div>
      <div class="chat-sidebar-list" id="chatList"></div>
    </div>
    <div class="chat-main">
      <div class="chat-overlay-header">
        <button class="sidebar-toggle" onclick="toggleSidebar()"><i class="fa fa-bars"></i></button>
        <h2><i class="fa fa-robot"></i> KI Studienberater</h2>
        <button class="close-btn" onclick="closeChat()">&times;</button>
      </div>
      <div class="chat-overlay-body" id="chatBox"></div>
      <div class="chat-overlay-input">
        <input type="text" id="userInput" placeholder="Stelle eine Frage zum Studium..." autocomplete="off">
        <button onclick="sendMessage()"><i class="fa fa-paper-plane"></i></button>
      </div>
    </div>
  </div>
</div>"""

c = c.replace(old_html, new_html)

# 2. Overlay CSS: flex row
old_css = ".chat-overlay { position: fixed; top: 0; right: 0; width: 60vw; max-width: 900px; min-width: 380px; height: 100vh; background: #fff; z-index: 10000; box-shadow: -6px 0 30px rgba(0,0,0,.12); display: flex; flex-direction: column; transition: transform .35s cubic-bezier(.4,0,.2,1), visibility .35s; transform: translateX(calc(100% + 50px)); visibility: hidden; }"
new_css = ".chat-overlay { position: fixed; top: 0; right: 0; width: 60vw; max-width: 900px; min-width: 380px; height: 100vh; background: #fff; z-index: 10000; box-shadow: -6px 0 30px rgba(0,0,0,.12); transition: transform .35s cubic-bezier(.4,0,.2,1), visibility .35s; transform: translateX(calc(100% + 50px)); visibility: hidden; }\n.chat-inner { display: flex; height: 100%; width: 100%; overflow: hidden; }\n.chat-main { display: flex; flex-direction: column; flex: 1; min-width: 0; }"
c = c.replace(old_css, new_css)

# 3. Sidebar: width animation instead of transform/left
old_sidebar = ".chat-sidebar { position: absolute; top: 0; left: 0; width: 240px; height: 100%; background: #202123; color: #fff; z-index: -1; transition: transform .3s; display: flex; flex-direction: column; padding: 10px; transform: translateX(-100%); }\n.chat-sidebar.open { transform: translateX(0); }"
new_sidebar = ".chat-sidebar { width: 0; overflow: hidden; background: #202123; color: #fff; display: flex; flex-direction: column; padding: 0; transition: width .3s; flex-shrink: 0; }\n.chat-sidebar.open { width: 240px; padding: 10px; }"
c = c.replace(old_sidebar, new_sidebar)

# 4. Also update mobile sidebar
c = c.replace("  .chat-sidebar { width: 200px; }", "  .chat-sidebar.open { width: 200px; }")

with open(p, "w", encoding="utf-8") as f:
    f.write(c)
print("OK")
