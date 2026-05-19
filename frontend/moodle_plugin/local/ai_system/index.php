<?php
// Pfad: frontend/moodle_plugin/local/ai_system/index.php
require_once('api_client.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $userMessage = trim($_POST['message']);
    if (mb_strlen($userMessage) > 4000) {
        http_response_code(400);
        echo json_encode(['reply' => 'Fehler: Nachricht zu lang (max. 4000 Zeichen).']);
        exit;
    }
    try {
        $client = new api_client();
        $response = $client->send_to_ai($userMessage);
        echo json_encode(['reply' => $response]);
    } catch (\Exception $e) {
        error_log('AI API error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['reply' => 'Fehler: Der Assistent ist momentan nicht verfügbar.']);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDG Campus AI Assistant</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/dompurify@3.1.6/dist/purify.min.js"></script>
    <style>
        :root {
            --sidebar-bg: #202123;
            --sidebar-hover: #2a2b32;
            --main-bg: #f0f2f5;
            --primary-blue: #003f74;
            --sdg-header-bg: #ffffff;
            --text-main: #343541;
            --border-color: #d9d9e3;
        }

        body, html {
            margin: 0;
            padding: 0;
            height: 100%;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--main-bg);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        /* SDG CAMPUS HEADER */
        .sdg-header {
            width: 100%;
            height: 70px;
            background-color: var(--sdg-header-bg);
            display: flex;
            align-items: center;
            padding: 0 5%;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            z-index: 1000;
            box-sizing: border-box;
        }

        .sdg-header a {
            text-decoration: none;
            color: var(--primary-blue);
            font-weight: bold;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .page-content {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        /* CHAT-POPUP (60% Breite) */
        .app-container {
            display: flex;
            width: 60%;
            height: 85vh;
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
            overflow: hidden;
            border: 1px solid var(--border-color);
        }

        /* SIDEBAR */
        aside {
            width: 240px;
            background-color: var(--sidebar-bg);
            color: white;
            display: flex;
            flex-direction: column;
            padding: 15px;
            flex-shrink: 0;
        }

        .new-chat-btn {
            border: 1px solid #4d4d4f;
            border-radius: 6px;
            padding: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            transition: background 0.2s;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }

        .new-chat-btn:hover { background-color: var(--sidebar-hover); }

        .chat-history-list {
            flex: 1;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .history-item {
            padding: 10px;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.85rem;
            color: #ececf1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            position: relative;
        }

        .history-item:hover { background-color: var(--sidebar-hover); }
        .history-item.active { background-color: #343541; }

        .delete-chat {
            position: absolute;
            right: 8px;
            display: none;
            color: #8e8ea0;
        }

        .history-item:hover .delete-chat { display: block; }

        /* HAUPT-CHAT-BEREICH */
        main {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: #fff;
            position: relative;
        }

        #chat-box {
            flex: 1;
            overflow-y: auto;
            padding: 30px;
            display: flex;
            flex-direction: column;
            gap: 20px;
            background-color: #ffffff;
        }

        /* NACHRICHTEN & MARKDOWN STYLING */
        .message {
            display: flex;
            gap: 15px;
            padding: 20px;
            border-radius: 8px;
            width: 100%;
            box-sizing: border-box;
            border-bottom: 1px solid #f0f0f0;
        }

        .user-message { background-color: #ffffff; }
        .bot-message { background-color: #f8f9fa; border: 1px solid #e9ecef; }

        .avatar {
            width: 32px;
            height: 32px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 0.8rem;
        }

        .user-avatar { background-color: #5436da; color: white; }
        .bot-avatar { background-color: var(--primary-blue); color: white; }

        /* Inhalts-Styling für gerenderte Markdown-Elemente */
        .content { 
            line-height: 1.6; 
            font-size: 0.95rem; 
            word-wrap: break-word; 
            color: var(--text-main);
            width: 100%;
        }

        .content h1, .content h2, .content h3 { margin-top: 0; color: var(--primary-blue); }
        .content p { margin: 0 0 10px 0; }
        .content ul, .content ol { padding-left: 20px; margin-bottom: 10px; }
        .content code { 
            background: #e9ecef; 
            padding: 2px 5px; 
            border-radius: 4px; 
            font-family: monospace; 
        }
        .content pre { 
            background: #2d2d2d; 
            color: #f8f8f2; 
            padding: 15px; 
            border-radius: 8px; 
            overflow-x: auto; 
        }
        .content table { 
            border-collapse: collapse; 
            width: 100%; 
            margin-bottom: 10px; 
        }
        .content th, .content td { 
            border: 1px solid #dee2e6; 
            padding: 8px; 
            text-align: left; 
        }
        .content th { background-color: #f1f3f5; }

        /* INPUT AREA */
        .input-container {
            padding: 25px;
            border-top: 1px solid #eee;
            background: white;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            background: white;
            box-shadow: 0 2px 6px rgba(0,0,0,0.05);
        }

        #user-input {
            width: 100%;
            padding: 14px 50px 14px 16px;
            border: none;
            outline: none;
            font-size: 1rem;
            background: transparent;
        }

        #send-btn {
            position: absolute;
            right: 10px;
            background: var(--primary-blue);
            color: white;
            border: none;
            width: 34px;
            height: 34px;
            border-radius: 8px;
            cursor: pointer;
            transition: transform 0.1s;
        }

        #send-btn:active { transform: scale(0.95); }

        @media (max-width: 1200px) {
            .app-container { width: 95%; height: 90vh; }
        }
    </style>
</head>
<body>

    <header class="sdg-header">
        <a href="https://sdg-campus.de/" target="_blank">
            <i class="fa fa-graduation-cap"></i> SDG Campus
        </a>
    </header>

    <div class="page-content">
        <div class="app-container">
            <aside>
                <div class="new-chat-btn" onclick="startNewChat()">
                    <i class="fa fa-plus"></i> Neuer Chat
                </div>
                <div class="chat-history-list" id="history-list"></div>
            </aside>

            <main>
                <div id="chat-box"></div>
                
                <div class="input-container">
                    <form id="chat-form" class="input-wrapper">
                        <input type="text" id="user-input" placeholder="Stellen Sie eine Frage zum Studium..." autocomplete="off" required>
                        <button type="submit" id="send-btn"><i class="fa fa-paper-plane"></i></button>
                    </form>
                </div>
            </main>
        </div>
    </div>

<script>
    // --- Konfiguration ---
    marked.setOptions({ breaks: true, gfm: true });

    const chatForm = document.getElementById('chat-form');
    const userInput = document.getElementById('user-input');
    const chatBox = document.getElementById('chat-box');
    const historyList = document.getElementById('history-list');

    let currentChatId = null;
    let chats = JSON.parse(localStorage.getItem('ai_chats')) || [];
    const isLoggedIn = typeof M !== 'undefined' && M.cfg && M.cfg.userId > 0;

    // --- Moodle WS Helper ---
    async function moodleCall(method, args) {
        if (!isLoggedIn) return null;
        const sesskey = M.cfg.sesskey;
        const url = M.cfg.wwwroot + '/lib/ajax/service.php?sesskey=' + sesskey;
        try {
            const resp = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify([{ methodname: method, args: args }])
            });
            const data = await resp.json();
            if (data[0] && data[0].error) { console.error(method + ':', data[0].error); return null; }
            return data[0] ? data[0].data : null;
        } catch(e) { console.error(method + ' failed:', e); return null; }
    }

    // --- Init ---
    async function init() {
        if (isLoggedIn) {
            const dbData = await moodleCall('local_ai_system_load_chat_list', {});
            if (dbData && dbData.chats) {
                // Merge DB-Chats in localStorage (lokale Chats haben Vorrang)
                const localIds = new Set(chats.map(c => c.id));
                for (const dbChat of dbData.chats) {
                    if (!localIds.has(dbChat.id)) {
                        const dbHistory = await moodleCall('local_ai_system_load_chat_history', { session_id: dbChat.id });
                        const msgs = (dbHistory && dbHistory.messages) ? dbHistory.messages : [];
                        chats.push({ id: dbChat.id, title: dbChat.title, messages: msgs });
                    }
                }
                saveToStorage();
            }
        }
        renderHistory();
        if (chats.length > 0) {
            loadChat(chats[0].id);
        } else {
            startNewChat();
        }
    }

    function startNewChat() {
        currentChatId = 'chat_' + Date.now();
        const newChat = { id: currentChatId, title: 'Neuer Chat', messages: [] };
        chats.unshift(newChat);
        saveToStorage();
        renderHistory();
        chatBox.innerHTML = '';
        appendMessageHTML('assistant', 'Willkommen beim SDG Campus Assistenten! Wie kann ich Ihnen heute helfen?');
    }

    function saveToStorage() { localStorage.setItem('ai_chats', JSON.stringify(chats)); }

    function renderHistory() {
        historyList.innerHTML = '';
        chats.forEach(chat => {
            const item = document.createElement('div');
            item.className = 'history-item ' + (chat.id === currentChatId ? 'active' : '');
            item.innerHTML = '<i class="fa-regular fa-comment"></i><span>' + chat.title + '</span><i class="fa fa-trash delete-chat" onclick="deleteChat(event, \'' + chat.id + '\')"></i>';
            item.onclick = function() { loadChat(chat.id); };
            historyList.appendChild(item);
        });
    }

    function loadChat(id) {
        currentChatId = id;
        const chat = chats.find(c => c.id === id);
        chatBox.innerHTML = '';
        if (!chat || chat.messages.length === 0) {
            appendMessageHTML('assistant', 'Willkommen beim SDG Campus Assistenten!');
        } else {
            chat.messages.forEach(function(msg) { appendMessageHTML(msg.role, msg.content); });
        }
        renderHistory();
    }

    function deleteChat(event, id) {
        event.stopPropagation();
        chats = chats.filter(function(c) { return c.id !== id; });
        saveToStorage();
        // Bei eingeloggten Nutzern: auch aus Moodle-DB loeschen
        if (isLoggedIn) moodleCall('local_ai_system_delete_chat', { session_id: id });
        if (currentChatId === id) startNewChat();
        else renderHistory();
    }

    function appendMessageHTML(role, text) {
        const isBot = role === 'assistant';
        const msgDiv = document.createElement('div');
        msgDiv.className = 'message ' + (isBot ? 'bot-message' : 'user-message');
        const formattedContent = isBot ? DOMPurify.sanitize(marked.parse(text)) : text.replace(/\n/g, '<br>');
        msgDiv.innerHTML = '<div class="avatar ' + (isBot ? 'bot-avatar' : 'user-avatar') + '"><i class="fa ' + (isBot ? 'fa-robot' : 'fa-user') + '"></i></div><div class="content">' + formattedContent + '</div>';
        chatBox.appendChild(msgDiv);
        chatBox.scrollTop = chatBox.scrollHeight;
    }

    chatForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const message = userInput.value.trim();
        if (!message) return;

        appendMessageHTML('user', message);
        const chat = chats.find(function(c) { return c.id === currentChatId; });
        if (chat && chat.messages.length === 0) {
            chat.title = message.substring(0, 25) + (message.length > 25 ? '...' : '');
        }

        chat.messages.push({ role: 'user', content: message });
        userInput.value = '';
        saveToStorage();
        // Bei eingeloggten Nutzern: User-Nachricht sofort in DB speichern
        if (isLoggedIn) moodleCall('local_ai_system_save_message', { session_id: currentChatId, role: 'user', content: message });

        // Bot-Nachrichten-Container vorbereiten
        const botMsgDiv = document.createElement('div');
        botMsgDiv.className = 'message bot-message';
        botMsgDiv.innerHTML = '<div class="avatar bot-avatar"><i class="fa fa-robot"></i></div><div class="content"></div>';
        const contentDiv = botMsgDiv.querySelector('.content');
        chatBox.appendChild(botMsgDiv);

        let fullResponse = '';

        // SSE-Verbindung
        const eventSourceUrl = 'sse_endpoint.php?session_id=' + encodeURIComponent(currentChatId) + '&message=' + encodeURIComponent(message);
        const eventSource = new EventSource(eventSourceUrl);

        eventSource.onmessage = function(e) {
            if (e.data === '[DONE]') {
                eventSource.close();
                chat.messages.push({ role: 'assistant', content: fullResponse });
                saveToStorage();
                // Bei eingeloggten Nutzern: Assistant-Nachricht in DB speichern
                // (der SSE-Endpoint speichert bereits, aber zusaetzlich ueber WS fuer Redundanz)
                if (isLoggedIn && fullResponse) {
                    moodleCall('local_ai_system_save_message', { session_id: currentChatId, role: 'assistant', content: fullResponse });
                }
                renderHistory();
                return;
            }

            try {
                const data = JSON.parse(e.data);
                if (data.error) {
                    contentDiv.innerHTML = '<span style="color:red;">Fehler: ' + DOMPurify.sanitize(data.error) + '</span>';
                    eventSource.close();
                    return;
                }
                if (data.content) {
                    fullResponse += data.content;
                    contentDiv.innerHTML = DOMPurify.sanitize(marked.parse(fullResponse));
                    chatBox.scrollTop = chatBox.scrollHeight;
                }
            } catch (err) {
                console.error('Streaming-Fehler:', err);
            }
        };

        eventSource.onerror = function() {
            eventSource.close();
            if (!fullResponse) {
                contentDiv.innerHTML = 'Fehler: Verbindung zum Server fehlgeschlagen.';
            }
        };
    });

    init();
</script>

</body>
</html>