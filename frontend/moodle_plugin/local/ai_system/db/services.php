<?php
defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_ai_system_send_message' => [
        'classname'   => 'local_ai_system\external\chatbot_api',
        'methodname'  => 'send_message',
        'classpath'   => 'local/ai_mcp_chatbot/classes/external/chatbot_api.php',
        'description' => 'Sendet eine Nachricht an das Python KI-Backend.',
        'type'        => 'write',
        'ajax'        => true,
        'loginrequired' => false, // Erlaubt den Zugriff für Gäste!
    ]
]