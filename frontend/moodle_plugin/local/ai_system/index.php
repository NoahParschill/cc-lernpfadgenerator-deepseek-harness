<?php
// Pfad: frontend/moodle_plugin/local/ai_system/index.php

// Binde den API-Client ein
require_once('api_client.php');

// PHP-Teil: Verarbeitet die Chat-Anfrage
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $userMessage = trim($_POST['message']);

    // KI über den api_client anfragen
    $client = new api_client();
    $response = $client->send_to_ai($userMessage);

    // Antwort als JSON an das Frontend zurückgeben
    echo json_encode(['reply' => $response]);
    exit;
}
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHP Chatbot Frontend</title>
    <style>
        :root {
            --primary-color: #007bff;
            --bg-color: #f4f7f6;
            --chat-bg: #ffffff;
            --user-msg: #007bff;
            --bot-msg: #e9e9eb;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg-color);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        #chat-container {
            width: 400px;
            max-width: 90%;
            height: 600px;
            background: var(--chat-bg);
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        #chat-header {
            background: var(--primary-color);
            color: white;
            padding: 20px;
            text-align: center;
            font-weight: bold;
            font-size: 1.2rem;
        }

        #chat-box {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .message {
            max-width: 80%;
            padding: 10px 15px;
            border-radius: 15px;
            font-size: 0.95rem;
            line-height: 1.4;
        }

        .user-message {
            align-self: flex-end;
            background-color: var(--user-msg);
            color: white;
            border-bottom-right-radius: 2px;
        }

        .bot-message {
            align-self: flex-start;
            background-color: var(--bot-msg);
            color: #333;
            border-bottom-left-radius: 2px;
        }

        #chat-input-area {
            display: flex;
            padding: 15px;
            border-top: 1px solid #eee;
            gap: 10px;
        }

        #user-input {
            flex: 1;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            outline: none;
        }

        #send-btn {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
        }

        #send-btn:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>

<div id="chat-container">
    <div id="chat-header">Gemma Assistant</div>
    <div id="chat-box">
        <div class="message bot-message">Hallo! Wie kann ich dir helfen?</div>
    </div>
    <form id="chat-input-area">
        <input type="text" id="user-input" placeholder="Schreibe eine Nachricht..." autocomplete="off" required>
        <button type="submit" id="send-btn">Senden</button>
    </form>
</div>

<script>
    const chatForm = document.getElementById('chat-input-area');
    const userInput = document.getElementById('user-input');
    const chatBox = document.getElementById('chat-box');

    chatForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const message = userInput.value.trim();
        if (!message) return;

        // User-Nachricht anzeigen
        appendMessage(message, 'user-message');
        userInput.value = '';

        // "Tippt..." Indikator anzeigen (Optional für besseres UX)
        const typingId = 'typing-' + Date.now();
        appendMessage('Gemma denkt nach...', 'bot-message', typingId);

        // Nachricht an PHP senden
        fetch('index.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'message=' + encodeURIComponent(message)
        })
        .then(response => response.json())
        .then(data => {
            // Tippt-Indikator entfernen
            const typingElement = document.getElementById(typingId);
            if(typingElement) typingElement.remove();

            // Bot-Antwort anzeigen
            appendMessage(data.reply, 'bot-message');
        })
        .catch(error => {
            console.error('Error:', error);
            const typingElement = document.getElementById(typingId);
            if(typingElement) typingElement.remove();
            
            appendMessage('Hoppla, da ist etwas schiefgelaufen. Läuft LM Studio?', 'bot-message');
        });
    });

    // Leicht modifizierte Funktion um IDs hinzuzufügen
    function appendMessage(text, className, id = null) {
        const msgDiv = document.createElement('div');
        msgDiv.classList.add('message', className);
        if (id) msgDiv.id = id;
        
        // Ersetzt Zeilenumbrüche durch <br> Tags für eine schönere Darstellung
        msgDiv.innerHTML = text.replace(/\n/g, '<br>');
        
        chatBox.appendChild(msgDiv);
        chatBox.scrollTop = chatBox.scrollHeight; // Auto-Scroll nach unten
    }
</script>

</body>
</html>