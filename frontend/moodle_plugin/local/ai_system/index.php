<?php
/**
 * Hauptseite des SDG Campus AI Chatbots.
 * PUBLIC ACCESS - Jeder darf zugreifen.
 */

require_once(__DIR__ . '/../../config.php');
global $USER, $PAGE, $OUTPUT;

// Kontext auf Systemebene setzen (kein require_login() für öffentlichen Zugriff)
$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/ai_mcp_chatbot/index.php'));

// Titel und Layout
$PAGE->set_title('SDG Campus KI-Assistenz');
$PAGE->set_heading('SDG Campus Modulpfadgenerator');
$PAGE->set_pagelayout('standard');

// Session-ID generieren (auch für Gäste)
$userid = isset($USER->id) ? $USER->id : 0;
$session_id = session_id() . '_' . $userid;

// JavaScript initialisieren
$PAGE->requires->js_call_amd('local_ai_system/chatbot', 'init', [$session_id]);

echo $OUTPUT->header();

// Mustache-Template rendern
$templatedata = (object)[
    'userid' => $userid,
    'sessionid' => $session_id
];
echo $OUTPUT->render_from_template('local_ai_system/chatbot_widget', $templatedata);

echo $OUTPUT->footer();