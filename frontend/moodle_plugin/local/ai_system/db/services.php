<?php
defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_ai_system_send_message' => [
        'classname'   => 'local_ai_system\external\chatbot_api',
        'methodname'  => 'send_message',
        'classpath'   => 'local/ai_system/chatbot_api.php',
        'description' => 'Sendet eine Nachricht an das Python KI-Backend.',
        'type'        => 'write',
        'ajax'        => true,
        'loginrequired' => false, // Erlaubt den Zugriff für Gäste!
    ],
    'local_ai_system_send_message_stream' => [
        'classname'   => 'local_ai_system\external\chatbot_api',
        'methodname'  => 'send_message_stream',
        'classpath'   => 'local/ai_system/chatbot_api.php',
        'description' => 'Sendet eine Nachricht an das Python KI-Backend mit SSE-Streaming.',
        'type'        => 'write',
        'ajax'        => false, // SSE verwendet keine AJAX
        'loginrequired' => false, // Erlaubt den Zugriff für Gäste!
    ]
]
