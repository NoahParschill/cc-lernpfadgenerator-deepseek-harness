define(['jquery', 'core/ajax', 'core/templates', 'core/notification'], function($, Ajax, Templates, Notification) {
    return {
        init: function(sessionId) {
            var container = $('#ai-messages-container');
            var input = $('#ai-chat-input');
            var sendBtn = $('#ai-chat-send');
            var loadingIndicator = $('#ai-loading-indicator');

            var appendMessage = function(role, content) {
                var isUser = (role === 'user');
                // Ersetzt Zeilenumbrüche für die HTML-Anzeige
                var formattedContent = content.replace(/\n/g, '<br>');

                Templates.render('local_ai_system/chat_message', {
                    role: role,
                    content: formattedContent,
                    isuser: isUser
                }).then(function(html, js) {
                    Templates.appendNodeContents(container, html, js);
                    container.scrollTop(container[0].scrollHeight);
                }).catch(Notification.exception);
            };

            var sendMessageStream = function(message) {
                // Erstelle eine neue Nachricht für den Assistenten
                var assistantMessage = '';
                var messageElement = null;
                var isFirstChunk = true;

                // Zeige den Anfang der Assistenten-Nachricht an
                Templates.render('local_ai_system/chat_message', {
                    role: 'assistant',
                    content: '',
                    isuser: false
                }).then(function(html, js) {
                    messageElement = $(html);
                    Templates.appendNodeContents(container, messageElement, js);
                    container.scrollTop(container[0].scrollHeight);
                }).catch(Notification.exception);

                // Verwende Moodle Web Service für Streaming
                var wsToken = M.cfg.loggedin ? M.cfg.sessionkey : '';
                var eventSourceUrl = M.cfg.wwwroot + '/webservice/rest/server.php' +
                                    '?wstoken=' + wsToken +
                                    '&wsfunction=local_ai_system_send_message_stream' +
                                    '&moodlewsrestformat=json' +
                                    '&session_id=' + sessionId +
                                    '&message=' + encodeURIComponent(message);

                var eventSource = new EventSource(eventSourceUrl);

                eventSource.onmessage = function(e) {
                    try {
                        var data = JSON.parse(e.data);

                        if (data.error) {
                            eventSource.close();
                            input.prop('disabled', false).focus();
                            sendBtn.prop('disabled', false);
                            loadingIndicator.addClass('d-none');
                            Notification.exception({message: data.error});
                            return;
                        }

                        if (e.data === '[DONE]') {
                            eventSource.close();
                            input.prop('disabled', false).focus();
                            sendBtn.prop('disabled', false);
                            loadingIndicator.addClass('d-none');
                            return;
                        }

                        if (data.content) {
                            if (isFirstChunk) {
                                assistantMessage = data.content;
                                isFirstChunk = false;
                            } else {
                                assistantMessage += data.content;
                            }

                            // Aktualisiere die Nachricht schrittweise
                            if (messageElement) {
                                var formattedContent = assistantMessage.replace(/\n/g, '<br>');
                                messageElement.find('.chat-message-content').html(formattedContent);
                                container.scrollTop(container[0].scrollHeight);
                            }
                        }
                    } catch (error) {
                        console.error('Fehler beim Verarbeiten von SSE-Daten:', error);
                    }
                };

                eventSource.onerror = function() {
                    eventSource.close();
                    input.prop('disabled', false).focus();
                    sendBtn.prop('disabled', false);
                    loadingIndicator.addClass('d-none');

                    // Zeige eine Fehlermeldung an, falls die Nachricht noch leer ist
                    if (!assistantMessage || assistantMessage.trim() === '') {
                        appendMessage('assistant', 'Entschuldigung, es gab einen Fehler beim Empfangen der Antwort.');
                    }
                };
            };

            var sendMessage = function() {
                var message = input.val().trim();
                if (!message) return;

                // UI sperren & Nutzer-Nachricht anzeigen
                input.val('').prop('disabled', true);
                sendBtn.prop('disabled', true);
                loadingIndicator.removeClass('d-none');
                appendMessage('user', message);

                // Verwende Streaming für bessere Performance
                sendMessageStream(message);
            };

            sendBtn.on('click', sendMessage);
            input.on('keypress', function(e) {
                if (e.which === 13) sendMessage();
            });
        }
    };
});