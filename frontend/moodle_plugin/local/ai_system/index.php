<?php
// index.php — Moodle-Seite des Chatbots (deepseekHarness)
// Klassischer Plugin-Einstieg: Moodle-Bootstrap, Zugriffspolitik, Rendering.
// Der fruehere eigenstaendige Landing-Page-Content und der POST-Handler wurden
// entfernt (Chat laeuft ueber sse_endpoint.php mit sesskey-CSRF).
require_once(__DIR__ . '/chat.php');
