
marked.setOptions({breaks:true,gfm:true});

let currentChatId = null;
let currentCertId = null;
let currentCompletedIds = [];
let chats = [];
try {
  var raw = localStorage.getItem('ai_chats');
  if (raw) {
    var parsed = JSON.parse(raw);
    if (Array.isArray(parsed)) chats = parsed;
  }
} catch(e) {
  // Korrupte localStorage-Daten → zurücksetzen
  localStorage.removeItem('ai_chats');
  chats = [];
}
const chatBox = document.getElementById('chatBox');
const userInput = document.getElementById('userInput');

// ─── Lustige Sprüche für den FAB ───
var fabClicked = false;
var activeStream = null;
var activeStreamContent = '';
var activeStreamBotDiv = null;

function onFabClick() {
  if (document.getElementById('chatOverlay').classList.contains('open')) {
    closeChat();
    return;
  }
  fabClicked = true;
  openChat();
}

function renderChatList() {
  var list = document.getElementById('chatList');
  list.innerHTML = '';
  chats.forEach(function(chat) {
    var item = document.createElement('div');
    item.className = 'chat-item' + (chat.id === currentChatId ? ' active' : '');
    item.innerHTML = '<i class="fa-regular fa-comment"></i><span class="chat-title-text" ondblclick="renameChat(event,\'' + chat.id + '\')">' + DOMPurify.sanitize(chat.title) + '</span><i class="fa fa-pencil edit" onclick="renameChat(event,\'' + chat.id + '\')" title="Umbenennen"></i><i class="fa fa-trash del" onclick="deleteChat(event,\'' + chat.id + '\')" title="Löschen"></i>';
    item.onclick = function() { loadChat(chat.id); };
    list.appendChild(item);
  });
}

function loadChatMessages(id) {
  var chat = chats.find(function(c){return c.id===id;});
  chatBox.innerHTML = '';
  if (!chat || !Array.isArray(chat.messages)) {
    // Defekt — neuen Chat anlegen
    newChat();
    return;
  }
  if (chat.messages.length === 0) {
    // Altes Format (leerer Chat ohne Welcome) → Welcome nachrüsten
    chat.messages.push({role:'assistant', content:'Willkommen beim SDG Campus Assistenten! Wie kann ich Dir heute helfen?'});
    saveToStorage();
  }
  chat.messages.forEach(function(msg){addMsg(msg.role,msg.content,msg.label);});
  chatBox.scrollTop = chatBox.scrollHeight;
}

function loadChat(id) {
  currentChatId = id;
  localStorage.setItem('ai_current_chat', id);
  loadChatMessages(id);
  renderChatList();
}

function newChat() {
  currentChatId = 'chat_' + Date.now();
  localStorage.setItem('ai_current_chat', currentChatId);
  // Alten Stream abbrechen falls noch aktiv
  if (activeStream) { activeStream.close(); activeStream = null; hideTyping(); }
  // Kumulierte Diagramm-Daten beim neuen Chat zuruecksetzen
  currentCompletedIds = [];
  currentCertId = null;
  var chatNum = chats.length + 1;
  var welcomeMsg = 'Willkommen beim SDG Campus Assistenten! Wie kann ich Dir heute helfen?';
  var newChat = {id:currentChatId, title:'Chat ' + chatNum, messages:[
    {role:'assistant', content:welcomeMsg}
  ]};
  chats.unshift(newChat);
  saveToStorage();
  renderChatList();
  chatBox.innerHTML = '';
  addBotMsg(welcomeMsg);
}

function deleteChat(event,id) {
  event.stopPropagation();
  chats = chats.filter(function(c){return c.id!==id;});
  saveToStorage();
  if(currentChatId===id) newChat();
  else renderChatList();
}

function renameChat(event,id) {
  event.stopPropagation();
  var chat = chats.find(function(c){return c.id===id;});
  if(!chat) return;
  var newTitle = prompt('Chat umbenennen:', chat.title);
  if(newTitle && newTitle.trim()) {
    chat.title = newTitle.trim();
    saveToStorage();
    renderChatList();
  }
}

function saveToStorage() { localStorage.setItem('ai_chats', JSON.stringify(chats)); }

function toggleSidebar() {
  document.getElementById('chatSidebar').classList.toggle('open');
}

function openChat() {
  document.body.style.overflow = 'hidden';
  document.getElementById('chatOverlay').classList.add('open');
  var bd = document.getElementById('chatBackdrop');
  if (bd) bd.classList.add('open');
  document.getElementById('chatSidebar').classList.remove('open');
  localStorage.setItem('ai_chat_open', '1');
  if (activeStream) {
    chatBox.scrollTop = chatBox.scrollHeight;
    return;
  }
  if(chats.length===0) newChat();
  else if(!currentChatId) {
    var savedId = localStorage.getItem('ai_current_chat');
    var chat = savedId ? chats.find(function(c){return c.id===savedId;}) : null;
    if (chat) loadChat(savedId);
    else loadChat(chats[0].id);
  }
  else loadChatMessages(currentChatId);
}

function closeChat() {
  document.body.style.overflow = '';
  fabClicked = false;
  document.getElementById('chatOverlay').classList.remove('open');
  var bd = document.getElementById('chatBackdrop');
  if (bd) bd.classList.remove('open');
  document.getElementById('chatSidebar').classList.remove('open');
  localStorage.removeItem('ai_chat_open');
}

function addBotMsg(text) {
  // v20260602-1: radikales Tool-Call-Stripping
  var div = document.createElement('div');
  div.className = 'chat-msg bot';
  // Radikale Stripping: alles von [TOOL...] bis } und [OPTIONS]-Blöcke
  var cleanText = text.replace(/&amp;/g, '&').replace(/\[TOOL[^\]]*\]\s*\w+\{[^}]*\}/g, '');
  cleanText = cleanText.replace(/\[OPTIONS\][\s\S]*?\[\/OPTIONS\]/gi, '');
  // Fallback: [OPTIONS] ohne schließendes [/OPTIONS] — alles danach entfernen
  if (cleanText.indexOf('[OPTIONS]') > -1) {
    cleanText = cleanText.replace(/\[OPTIONS\][\s\S]*$/gi, '');
  }
  // Raw Optionszeilen entfernen (- Label|action)
  cleanText = cleanText.replace(/^[-*]\s+.+?\|(\w+\s*\{[^}]*\})\s*$/gm, '').trim();
  cleanText = cleanText.replace(/\[SELECT:\w+\|[^\]]+\]/gi, '');
  cleanText = cleanText.replace(/\[SDG_GRID\]/gi, '');
  cleanText = cleanText.replace(/\[TIMELINE:\d+\]/gi, '');
  // [DIAGRAM]-Tag komplett entfernen (mit oder ohne [/DIAGRAM], auch /DIAGRAM oder nur ])
  cleanText = cleanText.replace(/\[DIAGRAM\].*?(?:\[\/DIAGRAM\]|\]|\/DIAGRAM\]?)/gi, '');
  var isWelcome = cleanText.indexOf('Willkommen') > -1 && cleanText.indexOf('SDG Campus') > -1;
  var bubbleContent = DOMPurify.sanitize(marked.parse(cleanText));
  if (isWelcome) {
    bubbleContent = '<div class="welcome-card"><div class="welcome-card-icon">🎓</div><div class="welcome-card-text">' + bubbleContent + '</div></div>';
  }
  div.innerHTML = '<div class="avatar bot"><i class="fa fa-robot"></i></div><div class="bubble">' + bubbleContent + '</div>';
  chatBox.appendChild(div);
  if (isWelcome) renderWelcomeChips(div);
}

function renderWelcomeChips(parentEl) {
  var bubble = parentEl.querySelector('.bubble');
  if (!bubble) return;
  var chips = [
    { icon: '📚', label: 'Module finden', action: '[TOOL_CALLS]search_modules{"query":""}' },
    { icon: '🎓', label: 'Zertifikat erklärt', action: 'get_certificate_structure{"cert_id":1} — Erkläre ausführlich was das SDG Campus Zertifikat ist (10 ECTS nötig, Modul-Typen: Einführung/Grundlage/Vertiefung/Challenge, verschiedene Hochschulen). Nenne dann 4 Beispiel-Module (je eins pro Modul-Typ), die zusammen mindestens 10 ECTS ergeben — präsentiere sie als "- **Modulname** — X ECTS — Universität — Typ". Liste NICHT alle 37 Module, nur das Beispiel.' },
    { icon: '📅', label: 'Aktuelle Kurse', action: 'get_modules_by_semester{}' },
    { icon: '🎲', label: 'Überrasch mich', action: null },
  ];
  var wrap = document.createElement('div');
  wrap.className = 'starter-chips';
  chips.forEach(function(c) {
    var chip = document.createElement('div');
    chip.className = 'starter-chip';
    chip.innerHTML = '<span class="chip-icon">' + c.icon + '</span><span>' + DOMPurify.sanitize(c.label) + '</span>';
    chip.onclick = function() { 
      // Bei "Überrasch mich" Zufalls-ID generieren
      if (c.action === null) {
        var randomId = Math.floor(Math.random() * 37) + 1;
        var zufallsAction = 'Rufe [TOOL_CALLS]get_module_full_details{"module_id":' + randomId + '} auf. Präsentiere das Modul als "- **Modulname** — X ECTS — Universität", dann in 3-5 Sätzen eine begeisternde Empfehlung warum dieses Modul spannend ist. KEINE Auflistung mehrerer Module, kein Intro.';
        clickOption(zufallsAction, c.label); 
      } else {
        clickOption(c.action, c.label); 
      }
    };
    wrap.appendChild(chip);
  });
  bubble.appendChild(wrap);
  var hint = document.createElement('div');
  hint.className = 'chat-hint';
  hint.textContent = 'Tippe einfach auf einen Vorschlag oder stelle Deine eigene Frage →';
  bubble.appendChild(hint);
}

function addUserMsg(text) {
  var div = document.createElement('div');
  div.className = 'chat-msg user';
  // Für die Anzeige: [TOOL_CALLS]...{...}-Syntax ausblenden (würde wie ein Bug aussehen).
  // Die Tool-Syntax bleibt im Original-String für die Backend-Übertragung erhalten.
  var displayText = text.replace(/\[TOOL_?CALLS\][^\s]*\{[^}]*\}/g, '').replace(/\s{2,}/g, ' ').trim();
  // Auch bare tool_name{args} Patterns ausblenden (wenn kein [TOOL_CALLS]-Prefix)
  displayText = displayText.replace(/^\s*(?:\w+_\w+|\w+(?:_\w+)+)\s*\{[^}]*\}\s*$/gm, '').trim();
  if (!displayText) displayText = '(Tool-Aufruf)';
  div.innerHTML = '<div class="avatar user"><i class="fa fa-user"></i></div><div class="bubble">'+DOMPurify.sanitize(displayText.replace(/\n/g,'<br>'))+'</div>';
  chatBox.appendChild(div);
}

function addMsg(role,text,label) {
  if(role==='assistant') addBotMsg(text);
  else addUserMsg(label || text);
}

var typingBubble = null;
function showTyping() {
  hideTyping();
  var div = document.createElement('div');
  div.className = 'chat-msg bot';
  div.id = 'typingIndicator';
  div.innerHTML = '<div class="avatar bot"><i class="fa fa-robot"></i></div><div class="bubble"><div class="typing-indicator"><span>KI Studienberater schreibt</span><span class="typing-dots"><span></span><span></span><span></span></span></div></div>';
  chatBox.appendChild(div);
  chatBox.scrollTop = chatBox.scrollHeight;
  typingBubble = div;
}
function hideTyping() {
  if (typingBubble) { typingBubble.remove(); typingBubble = null; }
}

function sendMessage() {
  var msg = userInput.value.trim();
  if(!msg) return;
  // Alten Stream abbrechen falls noch aktiv
  if (activeStream) { activeStream.close(); activeStream = null; hideTyping(); }
  userInput.value = '';
  // displayLabel aus dataset holen (für Chip-Klicks: Label statt Action)
  var displayLabel = userInput.dataset.displayLabel || '';
  userInput.dataset.displayLabel = '';
  addUserMsg(displayLabel || msg);
  // showTyping() ist jetzt inline im botDiv

  var chat = chats.find(function(c){return c.id===currentChatId;});
  if(!chat) { newChat(); chat = chats.find(function(c){return c.id===currentChatId;}); }
  if(chat.messages.length===0) chat.title = (displayLabel || msg).substring(0,25)+((displayLabel || msg).length>25?'...':'');
  chat.messages.push({role:'user',content:msg,label:displayLabel||undefined});
  saveToStorage();
  renderChatList();

  var botDiv = document.createElement('div');
  botDiv.className = 'chat-msg bot';
  botDiv.innerHTML = '<div class="avatar bot"><i class="fa fa-robot"></i></div><div class="bubble"><div class="typing-indicator"><span>KI Studienberater schreibt</span><span class="typing-dots"><span></span><span></span><span></span></span></div></div>';
  chatBox.appendChild(botDiv);
  var contentDiv = botDiv.querySelector('.bubble');
  var fullResponse = '';
  chatBox.scrollTop = chatBox.scrollHeight;

  // History wird serverseitig aus PHP-Session geladen.
  // POST-Streaming mit sesskey-CSRF (Moodle) statt EventSource-GET (deepseekHarness).
  activeStream = { _closed:false, close:function(){ this._closed = true; } };
  (function(stream, sid, m){
    var sesskey = (window.AI_CHAT_CONFIG && AI_CHAT_CONFIG.sesskey) ? AI_CHAT_CONFIG.sesskey : '';
    fetch('sse_endpoint.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'session_id='+encodeURIComponent(sid)+'&message='+encodeURIComponent(m)+'&sesskey='+encodeURIComponent(sesskey)
    }).then(function(resp){
      if(!resp.ok || !resp.body){ throw new Error('HTTP '+resp.status); }
      var reader = resp.body.getReader();
      var dec = new TextDecoder();
      var buffer = '';
      function pump(){
        return reader.read().then(function(r){
          if(r.done){ return; }
          buffer += dec.decode(r.value, {stream:true});
          var parts = buffer.split('\n\n');
          buffer = parts.pop();
          parts.forEach(function(blk){
            blk.split('\n').forEach(function(ln){
              if(ln.indexOf('data: ')===0){
                var ev = ln.slice(6).trim();
                if(ev && stream.onmessage){ stream.onmessage({data: ev}); }
              }
            });
          });
          return pump();
        });
      }
      return pump();
    }).catch(function(err){
      if(stream.onmessage){ stream.onmessage({data: JSON.stringify({error:'Verbindungsfehler: '+(err&&err.message?err.message:'unbekannt')})}); }
    });
  })(activeStream, currentChatId, msg);
  activeStreamContent = '';
  activeStreamBotDiv = botDiv;
  activeStream.onmessage = function(e) {
    if(e.data==='[DONE]') {
      hideTyping();
      activeStream.close();
      activeStream = null;
      chat.messages.push({role:'assistant',content:fullResponse.replace(/\[TOOL[^\]]*\]\s*\w+\{[^}]*\}/g, '')});
      saveToStorage();
      // Tool-Ergebnis-Widgets rendern (nachdem der Stream vollständig ist)
      renderToolResultWidgets(fullResponse, botDiv);
      // Inline Select-Dropdowns rendern
      renderSelects(fullResponse, botDiv);
      // [SDG_GRID] rendern
      if (fullResponse.indexOf('[SDG_GRID]') > -1) renderSdgGrid(botDiv);
      // [TIMELINE:cert_id] rendern
      var tlMatchStream = fullResponse.match(/\[TIMELINE:(\d+)\]/i);
      if (tlMatchStream) renderTimeline(parseInt(tlMatchStream[1]), botDiv);
      // [DIAGRAM] rendern (live während SSE, nicht erst beim Neuladen)
      var diagMatchStream = fullResponse.replace(/&amp;/g, '&').match(/\[DIAGRAM\]cert_id=(\d+)(?:&plan=([^&\]\[]*))?(?:&done=([^&\]\[]*))?(?:\[\/DIAGRAM\]|\]|\/DIAGRAM\]?)/i);
      if (diagMatchStream) renderDiagramInChat(botDiv, diagMatchStream[1], diagMatchStream[2]||'', diagMatchStream[3]||'');
      return;
    }
    try {
      var d = JSON.parse(e.data);
      if(d.error) { hideTyping(); contentDiv.innerHTML='<span style="color:red;">Fehler: '+DOMPurify.sanitize(d.error)+'</span>'; activeStream.close(); activeStream = null; return; }
      if(d.content) {
        hideTyping();
        // Tool-Call-Buffer: wenn [TOOL_CALLS] oder [TOOLCALLS] im Stream auftaucht
        // aber noch kein } da ist → puffern und nicht rendern
        var inToolCall = /\[TOOL_?CALLS\][^}]*$/.test(fullResponse);
        if (inToolCall) {
          fullResponse+=d.content;
          activeStreamContent = fullResponse;
          return; // Noch im Tool-Call → nicht rendern
        }
        fullResponse+=d.content;
        activeStreamContent = fullResponse;
        // Zeige den Text ohne [OPTIONS]-Block
        var cleanHtml = fullResponse;
        // Radikale Stripping: alles von [TOOL...] bis } entfernen
        cleanHtml = cleanHtml.replace(/\[TOOL[^\]]*\]\s*\w+\{[^}]*\}/g, '');
        cleanHtml = cleanHtml.replace(/\[OPTIONS\][\s\S]*?\[\/OPTIONS\]/gi, '');
        // Auch rohe Optionszeilen entfernen
        cleanHtml = cleanHtml.replace(/^[-*]\s+.+?\|(\w+\s*\{[^}]*\})\s*$/gm, '');
        // Catch-all: Ganze Zeilen mit Tool-Calls oder OPTIONS-Tags entfernen
        cleanHtml = cleanHtml.replace(/^.*\[TOOL_?CALLS\].*$\n?/gm, '');
        cleanHtml = cleanHtml.replace(/\[SELECT:\w+\|[^\]]+\]/gi, '');
        cleanHtml = cleanHtml.replace(/\[OPTIONS\]|\[\/OPTIONS\]/gi, '');
        cleanHtml = cleanHtml.replace(/^.*\[OPTIONS\].*$\n?|^.*\[\/OPTIONS\].*$\n?/gm, '');
        cleanHtml = cleanHtml.replace(/\[SDG_GRID\]/gi, '');
        cleanHtml = cleanHtml.replace(/\[TIMELINE:\d+\]/gi, '');
        cleanHtml = cleanHtml.replace(/\[DIAGRAM\].*?(?:\[\/DIAGRAM\]|\]|\/DIAGRAM\]?)/gi, '');
        contentDiv.innerHTML=DOMPurify.sanitize(marked.parse(cleanHtml));
        // [OPTIONS]-Buttons rendern (einmalig, am Ende)
        if (fullResponse.indexOf('[/OPTIONS]') > -1 && !botDiv.querySelector('.chat-options')) {
          var o = fullResponse.match(/\[OPTIONS\]([\s\S]*?)\[\/OPTIONS\]/i);
          if (o) renderOptions(o[1], botDiv);
        }
        // PDF-Download-Button im Chat anzeigen wenn Tool-Ergebnis erkannt
        if (fullResponse.indexOf('Lernplan erstellt') > -1 || fullResponse.indexOf('PDF-Button') > -1) {
          if (!currentCertId) currentCertId = 1;
          renderPdfButtonInChat(botDiv, currentCertId, currentCompletedIds);
        }
        // Fallback: [TOOL_CALLS] im Streaming-Text als Buttons rendern
        if (fullResponse.indexOf('[/TOOL_CALLS]') < 0 && fullResponse.match(/\[TOOL_CALLS\]\w+\{[^}]*\}/)) {
          if (!botDiv.querySelector('.chat-options')) {
            renderOptionsFromStream(fullResponse, botDiv);
          }
        }
        chatBox.scrollTop=chatBox.scrollHeight;
      }
    } catch(e) { console.error('SSE err',e); }
  };
  activeStream.onerror = function() { 
    hideTyping();
    if (activeStream) { activeStream.close(); activeStream = null; }
    if(!fullResponse) contentDiv.textContent='Fehler: Verbindung zum Server fehlgeschlagen.'; 
  };
}

userInput.addEventListener('keydown',function(e){if(e.key==='Enter')sendMessage();});

// ─── Sprach-Eingabe (SpeechRecognition API) ───
var recognition = null;
function toggleVoice() {
  var btn = document.getElementById('voiceBtn');
  var SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
  if (!SpeechRecognition) { showToast('Dein Browser unterstützt keine Spracheingabe.'); return; }
  if (recognition) { recognition.stop(); recognition = null; btn.classList.remove('recording'); btn.textContent = '🎤'; return; }
  recognition = new SpeechRecognition();
  recognition.lang = 'de-DE';
  recognition.interimResults = false;
  recognition.onresult = function(e) { userInput.value = e.results[0][0].transcript; sendMessage(); };
  recognition.onend = function() { recognition = null; btn.classList.remove('recording'); btn.textContent = '🎤'; };
  recognition.onerror = function(e) { 
    recognition = null; 
    btn.classList.remove('recording'); 
    btn.textContent = '🎤';
    var msg = e.error === 'not-allowed' ? 'Mikrofon-Zugriff verweigert. Bitte erlauben.' :
              e.error === 'no-speech' ? 'Keine Sprache erkannt.' :
              'Spracherkennungs-Fehler: ' + e.error;
    showToast(msg);
  };
  recognition.start();
  btn.classList.add('recording');
  btn.textContent = '🔴';
}

// Voice-Button ausblenden wenn Browser SpeechRecognition nicht unterstützt
(function() {
  var SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
  if (!SpeechRecognition) {
    var btn = document.getElementById('voiceBtn');
    if (btn) btn.style.display = 'none';
  }
})();

// ─── Chat Export ───
function exportChat() {
  var chat = chats.find(function(c){return c.id===currentChatId;});
  if (!chat || chat.messages.length === 0) {
    showToast('Kein Chat zum Kopieren vorhanden.');
    return;
  }
  var lines = chat.messages.map(function(m) {
    var role = m.role === 'assistant' ? '🤖 KI Studienberater' : '👤 Du';
    return role + ':\n' + m.content;
  });
  var text = 'SDG Campus – KI Studienberater\n' + '='.repeat(30) + '\n\n' + lines.join('\n\n');
  navigator.clipboard.writeText(text).then(function() {
    showToast('✅ Chat kopiert!');
  }).catch(function() {
    showToast('❌ Kopieren fehlgeschlagen.');
  });
}

function showToast(msg) {
  var existing = document.querySelector('.chat-toast');
  if (existing) existing.remove();
  var toast = document.createElement('div');
  toast.className = 'chat-toast';
  toast.textContent = msg;
  document.body.appendChild(toast);
  setTimeout(function(){ toast.classList.add('show'); }, 10);
  setTimeout(function(){ toast.classList.remove('show'); setTimeout(function(){ toast.remove(); }, 300); }, 2500);
}

// ─── Dark Mode ───
function toggleDarkMode() {
  var overlay = document.getElementById('chatOverlay');
  var isDark = overlay.classList.toggle('dark');
  localStorage.setItem('ai_darkmode', isDark ? '1' : '0');
}

(function initDarkMode() {
  var stored = localStorage.getItem('ai_darkmode');
  var overlay = document.getElementById('chatOverlay');
  var isDark = false;
  if (stored === '1') {
    isDark = true;
  } else if (stored === null && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
    isDark = true;
  }
  if (isDark) {
    overlay.classList.add('dark');
  }
})();

// ─── PDF-Lernplan Download ───
function downloadPlanPdf() {
  if (!currentCertId) return;
  // Prüfe ob es String-Codes oder Zahlen-IDs sind
  var hasStringCodes = currentCompletedIds.some(function(id) { return typeof id === 'string' || id.toString().match(/[A-Z]/); });
  if (hasStringCodes) {
    var codes = currentCompletedIds.join('|');
    window.open('/local/ai_system/download_plan.php?cert_id='+currentCertId+'&codes='+encodeURIComponent(codes));
  } else {
    var ids = currentCompletedIds.join(',');
    window.open('/local/ai_system/download_plan.php?cert_id='+currentCertId+'&completed='+ids);
  }
}

function showPdfButton(certId, completedIds) {
  currentCertId = certId;
  if (completedIds && completedIds.length > 0) currentCompletedIds = completedIds;
  var lastBot = chatBox.querySelector('.chat-msg.bot:last-child');
  if (lastBot) renderPdfButtonInChat(lastBot, certId);
}

// ─── Clickable Chat Options ───
function renderOptions(optText, parentEl) {
  var lines = optText.split('\n');
  var bubble = parentEl.querySelector('.bubble');
  if (!bubble) return;
  if (bubble.querySelector('.chat-options')) return;
  var optDiv = document.createElement('div');
  optDiv.className = 'chat-options';
  var count = 0;
  lines.forEach(function(line) {
    var trimmed = line.trim().replace(/^[-*]\s*/, '');
    if (!trimmed) return;
    var sep = trimmed.indexOf('|');
    var label = sep > -1 ? trimmed.substring(0, sep).trim() : trimmed;
    // Markdown aus Button-Label entfernen (**text**, *text*, `code`, [link](url), ###)
    label = label.replace(/\*\*(.+?)\*\*/g, '$1')
                 .replace(/\*(.+?)\*/g, '$1')
                 .replace(/__(.+?)__/g, '$1')
                 .replace(/_(.+?)_/g, '$1')
                 .replace(/`(.+?)`/g, '$1')
                 .replace(/\[(.+?)\]\([^)]+\)/g, '$1')
                 .replace(/^#{1,6}\s+/gm, '')
                 .trim();
    var action = sep > -1 ? trimmed.substring(sep + 1).trim() : trimmed;
    if (count >= 4) return;
    var btn = document.createElement('div');
    btn.className = 'chat-option';
    btn.innerHTML = '<div class="opt-box"></div><span>' + DOMPurify.sanitize(label) + '</span>';
    btn.onclick = function() { clickOption(action, label); };
    optDiv.appendChild(btn);
    count++;
  });
  if (count > 0) bubble.appendChild(optDiv);
}

function renderPdfButtonInChat(parentEl, certId) {
  var bubble = parentEl.querySelector('.bubble');
  if (!bubble) return;
  if (bubble.querySelector('.chat-option.pdf-dl')) return;
  currentCertId = certId;
  var btn = document.createElement('div');
  btn.className = 'chat-option pdf-dl';
  btn.innerHTML = '<div class="opt-box" style="background:#FF643C;border-color:#FF643C;color:#fff;display:flex;align-items:center;justify-content:center;font-size:12px;">⬇</div><span><strong>Lernplan als PDF herunterladen</strong></span>';
  btn.onclick = function() { downloadPlanPdf(); };
  var wrap = document.createElement('div');
  wrap.className = 'chat-options';
  wrap.appendChild(btn);
  var firstOpt = bubble.querySelector('.chat-options');
  if (firstOpt) {
    bubble.insertBefore(wrap, firstOpt);
  } else {
    bubble.appendChild(wrap);
  }
  // Zusätzlich: Diagramm-Button (nur wenn completedIds vorhanden)
  if (currentCompletedIds && currentCompletedIds.length > 0) {
    var hasStringCodes = currentCompletedIds.some(function(id) {
      return typeof id === 'string' || id.toString().match(/[A-Z]/);
    });
    if (hasStringCodes) {
      var codes = currentCompletedIds.join('|');
      var btn2 = document.createElement('div');
      btn2.className = 'chat-option pdf-dl';
      btn2.innerHTML = '<div class="opt-box" style="background:#2E86AB;border-color:#2E86AB;">📊</div><span>Lernpfad-Diagramm</span>';
      btn2.onclick = function() {
        renderDiagramInChat(parentEl, currentCertId, currentCompletedIds.join('|'), '');
      };
      wrap.appendChild(btn2);
    }
  }
}

function renderDiagramInChat(parentEl, certId, plan, done) {
  var bubble = parentEl.querySelector('.bubble');
  if (!bubble || bubble.querySelector('.diagram-preview')) return;
  // currentCompletedIds kumulativ sammeln (nicht ueberschreiben)
  if (done) {
    var newDone = done.split(/[,|]/).map(function(s) { return s.trim(); }).filter(function(s) { return s !== ''; });
    // Merge: bestehende + neue IDs, Duplikate entfernen
    var merged = currentCompletedIds.slice();
    newDone.forEach(function(id) {
      if (merged.indexOf(id) === -1) merged.push(id);
    });
    currentCompletedIds = merged;
  }
  if (certId) currentCertId = parseInt(certId);
  var isDark = localStorage.getItem('ai_darkmode') === '1' ||
    (!localStorage.getItem('ai_darkmode') && window.matchMedia('(prefers-color-scheme: dark)').matches);
  var theme = isDark ? 'dark' : 'light';
  var allDone = currentCompletedIds.join(',');
  var url = '/local/ai_system/diagram_proxy.php?cert_id=' + (currentCertId || certId)
            + '&plan=' + encodeURIComponent(plan)
            + '&done=' + encodeURIComponent(allDone)
            + '&theme=' + theme
            + '&_=' + Date.now();
  var img = document.createElement('img');
  img.className = 'diagram-preview';
  img.src = url;
  img.style.cssText = 'max-width:100%;border-radius:8px;margin-top:8px;display:block;';
  img.alt = 'Lernpfad-Diagramm';
  bubble.appendChild(img);
}

function renderOptionsFromStream(text, parentEl) {
  var bubble = parentEl.querySelector('.bubble');
  if (!bubble) return;
  var regex = /\[TOOL_?CALLS\](\w+)\{[^}]*\}/g;
  var m, actions = [];
  while ((m = regex.exec(text)) !== null) {
    var full = m[0];
    var before = text.substring(0, m.index);
    var lines = before.split('\n');
    var lastLine = lines[lines.length-1].trim();
    var label = lastLine.replace(/^[-*\s→]+/, '').trim();
    // Markdown entfernen
    label = label.replace(/\*\*(.+?)\*\*/g, '$1')
                 .replace(/\*(.+?)\*/g, '$1')
                 .replace(/__(.+?)__/g, '$1')
                 .replace(/_(.+?)_/g, '$1')
                 .replace(/`(.+?)`/g, '$1')
                 .replace(/\[(.+?)\]\([^)]+\)/g, '$1')
                 .replace(/^#{1,6}\s+/gm, '')
                 .trim();
    if (label.length > 60) label = label.substring(0, 60) + '...';
    if (label && actions.length < 4) actions.push({label:label, action:full});
  }
  if (actions.length === 0) return;
  var optText = actions.map(function(a) { return '- ' + a.label + '|' + a.action; }).join('\n');
  renderOptions(optText, parentEl);
}

// ─── Inline Select Dropdowns ───
function renderSelects(text, parentEl) {
  if (!text || !parentEl) return;
  var bubble = parentEl.querySelector('.bubble');
  if (!bubble) return;
  if (bubble.querySelector('.chat-select-wrap')) return; // nur einmal
  var selectRegex = /\[SELECT:(\w+)\|([^\]]+)\]/gi;
  var m;
  var found = false;
  while ((m = selectRegex.exec(text)) !== null) {
    found = true;
    var name = m[1];
    var optionsRaw = m[2];
    var options = optionsRaw.split(',').map(function(s){ return s.trim(); }).filter(Boolean);
    if (options.length === 0) continue;
    var wrap = document.createElement('div');
    wrap.className = 'chat-select-wrap';
    var select = document.createElement('select');
    select.className = 'chat-select';
    select.setAttribute('data-select-name', name);
    var placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = 'Bitte wählen...';
    placeholder.disabled = true;
    placeholder.selected = true;
    select.appendChild(placeholder);
    options.forEach(function(opt) {
      var o = document.createElement('option');
      o.value = opt;
      o.textContent = opt;
      select.appendChild(o);
    });
    select.addEventListener('change', function() {
      var val = this.value;
      if (!val) return;
      this.disabled = true;
      this.parentElement.classList.add('chat-select-done');
      userInput.value = val;
      sendMessage();
    });
    wrap.appendChild(select);
    bubble.appendChild(wrap);
  }
}

function clickOption(action, label) {
  // generate_plan_pdf direkt ausführen statt in den Chat zu schicken
  if (action.indexOf('generate_plan_pdf') > -1) {
    var certMatch = action.match(/cert_id["\s:=]+(\d+)/i);
    if (certMatch) currentCertId = parseInt(certMatch[1]);
    // plan_module_ids aus JSON extrahieren (alle Modul-Codes im Plan)
    var planMatch = action.match(/"plan_module_ids"\s*:\s*\[([^\]]+)\]/i);
    if (planMatch) {
      var raw = planMatch[1];
      currentCompletedIds = raw.split(',').map(function(s) {
        s = s.trim().replace(/"/g, '');
        var num = Number(s);
        return isNaN(num) ? s : num;
      });
    } else {
      // Fallback: completed_module_ids
      var idsMatch = action.match(/"completed_module_ids"\s*:\s*\[([^\]]+)\]/i);
      if (idsMatch) {
        var raw = idsMatch[1];
        currentCompletedIds = raw.split(',').map(function(s) {
          s = s.trim().replace(/"/g, '');
          var num = Number(s);
          return isNaN(num) ? s : num;
        });
      } else {
        currentCompletedIds = [];
      }
    }
    downloadPlanPdf();
    return;
  }
  // Tool-Call-Action normalisieren: [TOOL_CALLS]name{args} -> name{args}
  // Der User sieht den Label-Text, ans Backend geht die Action
  var finalMsg = action || label || '';
  finalMsg = finalMsg.replace(/^\[TOOL_?CALLS\]\s*/i, '').trim();
  if (!finalMsg) return;
  userInput.value = finalMsg;
  // Bei Optionen den Label-Text in der User-Bubble anzeigen
  if (label && label !== action) {
    userInput.dataset.displayLabel = label;
  }
  sendMessage();
}

// Nachrichten auf Zertifikats-Referenzen scannen (nach jedem neuen Bot-Text)
var origAddBotMsg = addBotMsg;
addBotMsg = function(text) {
  // Willkommens-Nachricht: KEINE Override-Verarbeitung (keine Tags, kein SDG-Glow)
  if (text.indexOf('Willkommen') > -1 && text.indexOf('SDG Campus') > -1) {
    origAddBotMsg(text);
    return;
  }
  // ── Ambient SDG-Glow: SDG-Nummer aus Bot-Text erkennen ──
  var sdgMatch = text.match(/SDG\s*(\d+)/i);
  if (sdgMatch) {
    var sdgColors = {1:'#E5243B',2:'#DDA63A',3:'#4C9F38',4:'#C5192D',5:'#FF3A21',
      6:'#26BDE2',7:'#FCC30B',8:'#A21942',9:'#FD6925',10:'#DD1367',
      11:'#FD9D24',12:'#BF8B2E',13:'#3F7E44',14:'#0A97D9',15:'#56C02B',
      16:'#00689D',17:'#19486A'};
    var overlay = document.querySelector('.chat-overlay');
    if (overlay && sdgColors[sdgMatch[1]]) {
      overlay.style.setProperty('--sdg-glow', sdgColors[sdgMatch[1]]);
    }
  }
  // Zertifikats-ID aus Antwort extrahieren: "Zertifikat 1", "Zertifikat-ID: 1", "(Zertifikat 1)", etc.
  var m = text.match(/Zertifikat.*?ID\s*[:#]?\s*(\d+)|cert_id[=:]\s*(\d+)|\[CERT:(\d+)\]|Zertifikat\D*?(\d+)/i);
  if (m) {
    var id = parseInt(m[1] || m[2] || m[3] || m[4]);
    if (id > 0) showPdfButton(id, currentCompletedIds || []);
  }
  // PDF-Button nur anzeigen bei explizitem Tool-Ergebnis-Hinweis
  if (text.indexOf('download_url') > -1 || text.indexOf('PDF-Button') > -1 || 
      text.indexOf('Lernplan erstellt') > -1) {
    if (!currentCertId) currentCertId = 1;
    var lastBot = chatBox.querySelector('.chat-msg.bot:last-child');
    if (lastBot) renderPdfButtonInChat(lastBot, currentCertId);
  }
  origAddBotMsg(text);
  
  // [OPTIONS]-Block aus dem Bubble-Text entfernen (vor renderOptions)
  var optText = text;
  var optMatchFinal = optText.match(/\[OPTIONS\][\s\S]*?\[\/OPTIONS\]/i);
  if (optMatchFinal) optText = optText.replace(optMatchFinal[0], '');
  // Auch rohe Optionszeilen und DIAGRAM-Tags entfernen
  optText = optText.replace(/^[-*]\s+.+?\|(\w+\s*\{[^}]*\})\s*$/gm, '').trim();
  optText = optText.replace(/\[DIAGRAM\].*?(?:\[\/DIAGRAM\]|\]|\/DIAGRAM\]?)/gi, '');
  if (optText !== text) {
    var lastBot = chatBox.querySelector('.chat-msg.bot:last-child');
    if (lastBot) {
      var bubble = lastBot.querySelector('.bubble');
      if (bubble) bubble.innerHTML = DOMPurify.sanitize(marked.parse(optText));
    }
  }
  
  // [DIAGRAM]-Tag parsen (VOR Options, damit Diagramm über den Buttons erscheint)
  var diagMatch = text.replace(/&amp;/g, '&').match(/\[DIAGRAM\]cert_id=(\d+)(?:&plan=([^&\]\[]*))?(?:&done=([^&\]\[]*))?(?:\[\/DIAGRAM\]|\]|\/DIAGRAM\]?)/i);
  if (diagMatch) {
    var dCertId = diagMatch[1];
    var dPlan = diagMatch[2] || '';
    var dDone = diagMatch[3] || '';
    var lastBot = chatBox.querySelector('.chat-msg.bot:last-child');
    if (lastBot) renderDiagramInChat(lastBot, dCertId, dPlan, dDone);
  }
  // [OPTIONS]-Blöcke parsen (sowohl für Streaming als auch History)
  var optMatch = text.match(/\[OPTIONS\]([\s\S]*?)\[\/OPTIONS\]/i);
  if (optMatch) {
    var lastBot = chatBox.querySelector('.chat-msg.bot:last-child');
    if (lastBot) renderOptions(optMatch[1], lastBot);
  }
  // [SDG_GRID]-Tag parsen: zeigt 17 SDG-Kacheln
  if (text.indexOf('[SDG_GRID]') > -1) {
    var lastBot = chatBox.querySelector('.chat-msg.bot:last-child');
    if (lastBot) renderSdgGrid(lastBot);
  }
  // [TIMELINE:cert_id]-Tag parsen: zeigt Zertifikats-Timeline
  var tlMatch = text.match(/\[TIMELINE:(\d+)\]/i);
  if (tlMatch) {
    var tlCertId = parseInt(tlMatch[1]);
    var lastBot = chatBox.querySelector('.chat-msg.bot:last-child');
    if (lastBot) renderTimeline(tlCertId, lastBot);
  }
  // Fallback: [TOOL_CALLS] im Text automatisch als Buttons rendern
  var tcRegex = /\[TOOL_CALLS\](\w+)\{[^}]*\}/g;
  var tcMatch;
  var tcActions = [];
  while ((tcMatch = tcRegex.exec(text)) !== null) {
    var full = tcMatch[0];
    var funcName = tcMatch[1];
    // Nur wenn nicht schon als [OPTIONS] gerendert
    if (full.length > 20) continue; // Sicherheit
    // Aus dem Kontext davor einen Label extrahieren
    var before = text.substring(0, tcMatch.index);
    var lines = before.split('\n');
    var lastLine = lines[lines.length-1].trim();
    var label = lastLine.replace(/^[-*\s→]+/, '').trim();
    // Markdown entfernen
    label = label.replace(/\*\*(.+?)\*\*/g, '$1')
                 .replace(/\*(.+?)\*/g, '$1')
                 .replace(/__(.+?)__/g, '$1')
                 .replace(/_(.+?)_/g, '$1')
                 .replace(/`(.+?)`/g, '$1')
                 .replace(/\[(.+?)\]\([^)]+\)/g, '$1')
                 .replace(/^#{1,6}\s+/gm, '')
                 .trim();
    if (label.length > 60) label = label.substring(0, 60) + '...';
    if (label && tcActions.length < 4) {
      tcActions.push({label: label, action: full});
    }
  }
  if (tcActions.length > 0) {
    var lastBot = chatBox.querySelector('.chat-msg.bot:last-child');
    if (lastBot && !lastBot.querySelector('.chat-options')) {
      var optText = tcActions.map(function(a) { return '- ' + a.label + '|' + a.action; }).join('\n');
      renderOptions(optText, lastBot);
    }
  }
  // Letzter Fallback: Options ohne [OPTIONS]-Tags oder [TOOL_CALLS]-Prefix
  // Erkennt Zeilen wie: "- Label|search_modules{...}" oder "  - Label|get_modules_by_sdg{...}"
  var lineOptRegex = /^[-*]\s+(.+?)\|(\w+\s*\{[^}]*\})\s*$/gm;
  var lineMatch;
  var lineActions = [];
  while ((lineMatch = lineOptRegex.exec(text)) !== null) {
    var lineLabel = lineMatch[1].trim();
    var lineAction = '[TOOL_CALLS]' + lineMatch[2].trim();
    if (lineLabel && lineActions.length < 4) {
      lineActions.push({label: lineLabel, action: lineAction});
    }
  }
  if (lineActions.length > 0) {
    var lastBot = chatBox.querySelector('.chat-msg.bot:last-child');
    if (lastBot && !lastBot.querySelector('.chat-options')) {
      var optText = lineActions.map(function(a) { return '- ' + a.label + '|' + a.action; }).join('\n');
      renderOptions(optText, lastBot);
    }
  }
  // Auf Tool-Ergebnisse scannen und Widgets rendern
  renderToolResultWidgets(text, lastBot || chatBox.querySelector('.chat-msg.bot:last-child'));
  // Inline Select-Dropdowns rendern
  renderSelects(text, lastBot || chatBox.querySelector('.chat-msg.bot:last-child'));
};

// ─── Tool-Ergebnis-Widgets ────────────────────────────────────
function renderToolResultWidgets(text, parentEl) {
  if (!text || !parentEl) return;
  var bubble = parentEl.querySelector('.bubble');
  if (!bubble) return;

  // Tool-Ergebnis-JSON aus dem Text parsen: "## Tool-Ergebnis: tool_name\n[{...}]"
  var resultRegex = /## Tool-Ergebnis:\s*(\w+)\s*\n([\s\S]*?)(?=\n##|\n$|$)/g;
  var m;
  var results = [];
  while ((m = resultRegex.exec(text)) !== null) {
    var toolName = m[1];
    var jsonStr = m[2].trim();
    try {
      var data = JSON.parse(jsonStr);
      results.push({tool: toolName, data: data, raw: m[0]});
    } catch(e) { /* nicht-parsbares JSON ignorieren */ }
  }

  results.forEach(function(r) {
    var widget = null;
    if (r.tool === 'compare_modules' && Array.isArray(r.data)) {
      widget = renderCompareTable(r.data);
    } else if (r.tool === 'certificate_dashboard' && Array.isArray(r.data)) {
      widget = renderCertificateDashboard(r.data);
    } else if (r.tool === 'calculate_workload' && r.data && r.data.details) {
      widget = renderWorkloadWidget(r.data);
    } else if (r.tool === 'get_modules_by_semester' && Array.isArray(r.data)) {
      widget = renderSemesterList(r.data);
    } else if (r.tool === 'save_learning_path' && r.data && r.data.id) {
      widget = renderSaveConfirm(r.data);
    }

    if (widget) {
      bubble.appendChild(widget);
      // Roh-JSON im Bubble-Text ausblenden
      var rawText = bubble.innerHTML;
      bubble.innerHTML = rawText.replace(r.raw, '');
    }
  });
}

function renderCompareTable(modules) {
  var div = document.createElement('div');
  div.className = 'widget-compare';
  div.style.cssText = 'margin-top:12px;overflow-x:auto;background:#f8f9fa;border-radius:10px;padding:0;';
  var html = '<table style="width:100%;border-collapse:collapse;font-size:12px;">';
  html += '<tr style="background:#003f74;color:#fff;">';
  html += '<th style="padding:8px 10px;text-align:left;">Modul</th>';
  html += '<th style="padding:8px 10px;text-align:left;">Typ</th>';
  html += '<th style="padding:8px 10px;text-align:center;">ECTS</th>';
  html += '<th style="padding:8px 10px;text-align:left;">Uni</th>';
  html += '<th style="padding:8px 10px;text-align:center;">SDG</th>';
  html += '<th style="padding:8px 10px;text-align:left;">Prüfung</th>';
  html += '</tr>';
  modules.forEach(function(m) {
    html += '<tr style="border-bottom:1px solid #e9ecef;">';
    html += '<td style="padding:8px 10px;"><strong>' + DOMPurify.sanitize(m.module_name || '') + '</strong></td>';
    html += '<td style="padding:8px 10px;">' + DOMPurify.sanitize(m.course_type || '-') + '</td>';
    html += '<td style="padding:8px 10px;text-align:center;font-weight:bold;">' + (m.ects_credits || '-') + '</td>';
    html += '<td style="padding:8px 10px;font-size:11px;">' + DOMPurify.sanitize(m.origin_university || '-') + '</td>';
    html += '<td style="padding:8px 10px;text-align:center;">' + DOMPurify.sanitize((m.sdg_name || '').substring(0, 12)) + '</td>';
    html += '<td style="padding:8px 10px;font-size:11px;">' + DOMPurify.sanitize((m.exam_type || '-').substring(0, 25)) + '</td>';
    html += '</tr>';
  });
  html += '</table>';
  div.innerHTML = html;
  return div;
}

function renderCertificateDashboard(certs) {
  var div = document.createElement('div');
  div.className = 'widget-dashboard';
  div.style.cssText = 'margin-top:12px;display:flex;flex-direction:column;gap:10px;';
  certs.forEach(function(c) {
    var pct = c.progress_percent || 0;
    var barColor = pct >= 100 ? '#1B6B2E' : pct >= 50 ? '#FF8C00' : '#B33A3A';
    var card = document.createElement('div');
    card.style.cssText = 'background:#f8f9fa;border-radius:8px;padding:10px;';
    card.innerHTML = '<div style="display:flex;justify-content:space-between;margin-bottom:4px;">'
      + '<strong style="font-size:13px;">' + DOMPurify.sanitize(c.name) + '</strong>'
      + '<span style="font-size:12px;font-weight:bold;color:' + barColor + ';">' + c.completed_ects + '/' + c.required_ects + ' ECTS</span>'
      + '</div>'
      + '<div style="height:8px;background:#e9ecef;border-radius:4px;overflow:hidden;margin-bottom:2px;">'
      + '<div style="height:100%;width:' + pct + '%;background:' + barColor + ';border-radius:4px;transition:width .5s;"></div>'
      + '</div>'
      + '<div style="display:flex;justify-content:space-between;font-size:10px;color:#666;">'
      + '<span>' + (pct >= 100 ? '✅ Erreicht!' : '❌ Noch ' + c.missing_ects + ' ECTS fehlen') + '</span>'
      + '<span>' + pct + '%</span>'
      + '</div>';
    div.appendChild(card);
  });
  return div;
}

function renderWorkloadWidget(data) {
  var div = document.createElement('div');
  div.className = 'widget-workload';
  div.style.cssText = 'margin-top:12px;background:#f8f9fa;border-radius:10px;padding:12px;';
  var html = '<div style="display:flex;gap:12px;margin-bottom:10px;flex-wrap:wrap;">';
  html += '<div style="flex:1;min-width:80px;text-align:center;background:#fff;border-radius:8px;padding:8px;box-shadow:0 1px 3px rgba(0,0,0,.06);">';
  html += '<div style="font-size:20px;font-weight:bold;color:#003f74;">' + data.total_ects + '</div>';
  html += '<div style="font-size:10px;color:#666;">ECTS gesamt</div></div>';
  html += '<div style="flex:1;min-width:80px;text-align:center;background:#fff;border-radius:8px;padding:8px;box-shadow:0 1px 3px rgba(0,0,0,.06);">';
  html += '<div style="font-size:20px;font-weight:bold;color:#FF643C;">' + data.weekly_hours_avg + '</div>';
  html += '<div style="font-size:10px;color:#666;">h/Woche (' + data.weeks + ' Wo.)</div></div>';
  html += '</div>';
  if (data.details) {
    html += '<div style="font-size:11px;font-weight:bold;color:#555;margin-bottom:4px;">Aufschlüsselung:</div>';
    data.details.forEach(function(d) {
        html += '<div style="display:flex;justify-content:space-between;padding:4px 0;border-bottom:1px solid #eee;font-size:11px;">'
        + '<span>' + DOMPurify.sanitize((d.module_name||'').substring(0,50)) + '</span>'
        + '<span style="font-weight:bold;">' + d.weekly_hours + ' h/Wo</span>'
        + '</div>';
    });
  }
  html += '</div>';
  div.innerHTML = html;
  return div;
}

function renderSemesterList(modules) {
  var div = document.createElement('div');
  div.className = 'widget-semester';
  div.style.cssText = 'margin-top:12px;display:flex;flex-direction:column;gap:6px;';
  modules.forEach(function(m) {
    var typeColor = '#003f74';
    if (m.course_type === 'Challenge') typeColor = '#FF643C';
    else if (m.course_type === 'Grundlage') typeColor = '#1B6B2E';
    else if (m.course_type === 'Vertiefung') typeColor = '#2E86AB';
    var card = document.createElement('div');
    card.style.cssText = 'display:flex;align-items:center;gap:10px;background:#f8f9fa;border-radius:8px;padding:8px 10px;font-size:12px;';
    card.innerHTML = '<span style="background:' + typeColor + ';color:#fff;border-radius:4px;padding:2px 6px;font-size:9px;font-weight:bold;white-space:nowrap;">' + DOMPurify.sanitize(m.course_type || '') + '</span>'
      + '<strong>' + DOMPurify.sanitize((m.module_name||'').substring(0, 45)) + '</strong>'
      + '<span style="font-weight:bold;color:#003f74;">' + (m.ects_credits || '-') + ' ECTS</span>'
      + '<span style="color:#666;font-size:11px;">' + DOMPurify.sanitize(m.origin_university || '') + '</span>';
    div.appendChild(card);
  });
  return div;
}

function renderSaveConfirm(data) {
  var div = document.createElement('div');
  div.className = 'widget-save-confirm';
  div.style.cssText = 'margin-top:10px;background:#e8f5e9;border-radius:8px;padding:10px;display:flex;align-items:center;gap:8px;font-size:13px;';
  div.innerHTML = '<span style="font-size:18px;">✅</span> <span><strong>Lernpfad gespeichert!</strong> ID: ' + data.id + ' — ' + DOMPurify.sanitize(data.label || '') + '</span>';
  return div;
}

// ─── SDG-Landkarte (klickbare Kacheln) ───
var SDG_COLORS = {
  1:'#E5243B',2:'#DDA63A',3:'#4C9F38',4:'#C5192D',5:'#FF3A21',
  6:'#26BDE2',7:'#FCC30B',8:'#A21942',9:'#FD6925',10:'#DD1367',
  11:'#FD9D24',12:'#BF8B2E',13:'#3F7E44',14:'#0A97D9',15:'#56C02B',
  16:'#00689D',17:'#19486A'
};
var SDG_TITLES = {
  1:'Keine Armut',2:'Kein Hunger',3:'Gesundheit',4:'Hochwertige Bildung',
  5:'Geschlechtergleichheit',6:'Sauberes Wasser',7:'Bezahlbare Energie',
  8:'Menschenwürdige Arbeit',9:'Industrie & Innovation',10:'Weniger Ungleichheiten',
  11:'Nachhaltige Städte',12:'Verantwortungsvoller Konsum',13:'Klimaschutz',
  15:'Leben an Land',16:'Frieden & Gerechtigkeit',14:'Leben unter Wasser',
  17:'Partnerschaften'
};

function renderSdgGrid(parentEl) {
  var bubble = parentEl.querySelector('.bubble');
  if (!bubble || bubble.querySelector('.sdg-grid-chat')) return;
  var grid = document.createElement('div');
  grid.className = 'sdg-grid-chat';
  for (var i = 1; i <= 17; i++) {
    var tile = document.createElement('div');
    tile.className = 'sdg-tile';
    tile.style.background = SDG_COLORS[i];
    tile.innerHTML = '<span class="sdg-num">' + i + '</span><span class="sdg-label">' + (SDG_TITLES[i] || '') + '</span>';
    tile.setAttribute('data-sdg', i);
    tile.onclick = (function(sdgId) {
      return function() { clickOption('[TOOL_CALLS]get_modules_by_sdg{"sdg_id":' + sdgId + '}', 'SDG ' + sdgId); };
    })(i);
    grid.appendChild(tile);
  }
  bubble.appendChild(grid);
}

// ─── Semester-Timeline ───
function renderTimeline(certId, parentEl) {
  var bubble = parentEl.querySelector('.bubble');
  if (!bubble || bubble.querySelector('.timeline-wrap')) return;
  var wrap = document.createElement('div');
  wrap.className = 'timeline-wrap';
  wrap.innerHTML = '<div class="timeline-loading">Lade Zertifikats-Fortschritt...</div>';
  bubble.appendChild(wrap);

  // Zertifikatsstruktur laden
  var xhr = new XMLHttpRequest();
  xhr.open('POST', 'tool_proxy.php', true);
  xhr.setRequestHeader('Content-Type', 'application/json');
  xhr.onload = function() {
    if (xhr.status >= 200 && xhr.status < 300) {
      try {
        var data = JSON.parse(xhr.responseText);
        var modules = data.modules || data.data || [];
        renderTimelineSteps(wrap, certId, modules);
      } catch(e) {
        wrap.innerHTML = '<div class="timeline-error">Fehler beim Laden der Timeline.</div>';
      }
    } else {
      wrap.innerHTML = '<div class="timeline-error">Fehler beim Laden der Timeline.</div>';
    }
  };
  xhr.onerror = function() { wrap.innerHTML = '<div class="timeline-error">Verbindungsfehler.</div>'; };
  var sesskey2 = (window.AI_CHAT_CONFIG && AI_CHAT_CONFIG.sesskey) ? AI_CHAT_CONFIG.sesskey : '';
  xhr.send(JSON.stringify({function:'get_certificate_structure', arguments:{cert_id:certId}, sesskey: sesskey2}));
}

function renderTimelineSteps(wrap, certId, modules) {
  if (!modules || modules.length === 0) {
    wrap.innerHTML = '<div class="timeline-empty">Keine Module im Zertifikat gefunden.</div>';
    return;
  }
  // Gruppiere nach course_type
  var groups = {};
  var order = ['Einführung','Grundlage','Vertiefung','Challenge'];
  modules.forEach(function(m) {
    var t = m.course_type || 'Sonstige';
    if (!groups[t]) groups[t] = [];
    groups[t].push(m);
  });
  // Sortierte Schritte
  var steps = [];
  order.forEach(function(type) {
    if (groups[type]) {
      groups[type].forEach(function(m) { steps.push(m); });
    }
  });
  // Übrige
  Object.keys(groups).forEach(function(type) {
    if (order.indexOf(type) < 0) {
      groups[type].forEach(function(m) { steps.push(m); });
    }
  });

  var html = '<div class="timeline">';
  steps.forEach(function(m, idx) {
    var typeColor = '#003f74';
    if (m.course_type === 'Challenge') typeColor = '#FF643C';
    else if (m.course_type === 'Grundlage') typeColor = '#1B6B2E';
    else if (m.course_type === 'Vertiefung') typeColor = '#2E86AB';
    else if (m.course_type === 'Einführung') typeColor = '#888';
    var isLast = idx === steps.length - 1;
    html += '<div class="timeline-step">';
    html += '<div class="timeline-circle" style="border-color:' + typeColor + ';background:' + typeColor + '20;">';
    html += '<span style="color:' + typeColor + ';font-weight:bold;font-size:11px;">' + (idx + 1) + '</span>';
    html += '</div>';
    html += '<div class="timeline-info">';
    html += '<div class="timeline-code" style="color:' + typeColor + ';">' + DOMPurify.sanitize((m.module_name || '').substring(0, 40)) + '</div>';
    html += '<div class="timeline-ects">' + (m.ects_credits || '?') + ' ECTS</div>';
    html += '</div>';
    if (!isLast) html += '<div class="timeline-line"></div>';
    html += '</div>';
  });
  html += '</div>';
  html += '<div class="timeline-legend"><span class="tl-legend-item"><span class="tl-dot" style="background:#888;"></span> Einführung</span><span class="tl-legend-item"><span class="tl-dot" style="background:#1B6B2E;"></span> Grundlage</span><span class="tl-legend-item"><span class="tl-dot" style="background:#2E86AB;"></span> Vertiefung</span><span class="tl-legend-item"><span class="tl-dot" style="background:#FF643C;"></span> Challenge</span></div>';
  wrap.innerHTML = html;
}

// Auto-Open: Chat nach Reload wieder öffnen wenn vorher offen
// (nur im Standalone-Modus mit Backdrop — nicht im Embedded-Widget)
if (localStorage.getItem('ai_chat_open') === '1' && document.getElementById('chatBackdrop')) {
  openChat();
}

