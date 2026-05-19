<?php
defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_ai_system_send_message' => [
        'classname'   => 'local_ai_system\external\chatbot_api',
        'methodname'  => 'send_message',
        'classpath'   => 'local/ai_system/chatbot_api.php',
        'description' => 'Sendet eine Nachricht an das KI-Backend.',
        'type'        => 'write',
        'ajax'        => true,
        'loginrequired' => false,
    ],
    'local_ai_system_send_message_stream' => [
        'classname'   => 'local_ai_system\external\chatbot_api',
        'methodname'  => 'send_message_stream',
        'classpath'   => 'local/ai_system/chatbot_api.php',
        'description' => 'Sendet eine Nachricht mit SSE-Streaming.',
        'type'        => 'write',
        'ajax'        => false,
        'loginrequired' => false,
    ],
    'local_ai_system_load_chat_list' => [
        'classname'   => 'local_ai_system\external\chatbot_api',
        'methodname'  => 'load_chat_list',
        'classpath'   => 'local/ai_system/chatbot_api.php',
        'description' => 'Ladt die Chat-Liste des eingeloggten Nutzers.',
        'type'        => 'read',
        'ajax'        => true,
        'loginrequired' => true,
    ],
    'local_ai_system_load_chat_history' => [
        'classname'   => 'local_ai_system\external\chatbot_api',
        'methodname'  => 'load_chat_history',
        'classpath'   => 'local/ai_system/chatbot_api.php',
        'description' => 'Ladt den Chat-Verlauf einer Session.',
        'type'        => 'read',
        'ajax'        => true,
        'loginrequired' => true,
    ],
    'local_ai_system_save_message' => [
        'classname'   => 'local_ai_system\external\chatbot_api',
        'methodname'  => 'save_message',
        'classpath'   => 'local/ai_system/chatbot_api.php',
        'description' => 'Speichert eine Chat-Nachricht in der DB.',
        'type'        => 'write',
        'ajax'        => true,
        'loginrequired' => true,
    ],
    'local_ai_system_delete_chat' => [
        'classname'   => 'local_ai_system\external\chatbot_api',
        'methodname'  => 'delete_chat',
        'classpath'   => 'local/ai_system/chatbot_api.php',
        'description' => 'Loescht einen Chat-Verlauf aus der DB.',
        'type'        => 'write',
        'ajax'        => true,
        'loginrequired' => true,
    ],
];
