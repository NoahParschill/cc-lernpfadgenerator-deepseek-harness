<?php
// chat.php — Moodle-Seite des Chatbots (deepseekHarness, klassisches Plugin-Muster)
// Gäste erlaubt (Setting local_ai_system/allowguest); eingeloggte Nutzer müssen
// die Capability local/ai_system:use besitzen.
require_once(__DIR__ . '/moodle_bootstrap.php');
require_once(__DIR__ . '/auth_helper.php');
require_once(__DIR__ . '/lib.php');

if (!function_exists('require_login')) {
    // Kein Moodle-Kontext (Dev/standalone): Env-Override oder 403.
    ai_system_require_access(false);
} else {
    if (isloggedin() && !isguestuser()) {
        $allowed = has_capability('local/ai_system:use', \core\context\system::instance());
        if (!$allowed && !ai_system_allow_guest()) {
            redirect(new moodle_url('/login/index.php'));
        }
    } else {
        if (!ai_system_allow_guest()) {
            redirect(new moodle_url('/login/index.php'));
        }
    }
}

$embed = optional_param('embed', 0, PARAM_INT) === 1;
echo local_ai_system_render_chat($embed);
