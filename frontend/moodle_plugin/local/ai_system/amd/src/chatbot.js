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

            var sendMessage = function() {
                var message = input.val().trim();
                if (!message) return;

                // UI sperren & Nutzer-Nachricht anzeigen
                input.val('').prop('disabled', true);
                sendBtn.prop('disabled', true);
                loadingIndicator.removeClass('d-none');
                appendMessage('user', message);

                // Moodle AJAX aufrufen
                Ajax.call([{
                    methodname: 'local_ai_system_send_message',
                    args: {
                        session_id: sessionId,
                        message: message
                    },
                    done: function(result) {
                        input.prop('disabled', false).focus();
                        sendBtn.prop('disabled', false);
                        loadingIndicator.addClass('d-none');
                        
                        appendMessage('assistant', result.message);
                    },
                    fail: function(ex) {
                        input.prop('disabled', false);
                        sendBtn.prop('disabled', false);
                        loadingIndicator.addClass('d-none');
                        Notification.exception(ex);
                    }
                }]);
            };

            sendBtn.on('click', sendMessage);
            input.on('keypress', function(e) {
                if (e.which === 13) sendMessage();
            });
        }
    };
});