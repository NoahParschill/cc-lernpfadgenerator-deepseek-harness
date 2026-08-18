<?php
// db/access.php — Capabilities des Plugins (deepseekHarness)
// Klassisches Moodle-Muster: Berechtigungen werden über Rollen/Capabilities
// vergeben, nicht über Umgebungsvariablen.
defined('MOODLE_INTERNAL') || die();

$capabilities = [
    'local/ai_system:use' => [
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [
            'guest' => CAP_ALLOW,          // Gäste dürfen chatten (Setting allowguest entscheidet zusätzlich)
            'student' => CAP_ALLOW,
            'teacher' => CAP_ALLOW,
            'editingteacher' => CAP_ALLOW,
            'manager' => CAP_ALLOW,
        ],
    ],
    'local/ai_system:viewlogs' => [
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [
            'manager' => CAP_ALLOW,
        ],
    ],
];
