<?php
// moodle_bootstrap.php (deepseekHarness)
// Stellt MOODLE_INTERNAL sicher und lädt die Moodle-Umgebung, BEVOR Plugin-Helper
// (auth_helper/lib) eingebunden werden. Ohne Moodle (reine Dev-Skripte) wird
// MOODLE_INTERNAL lokal definiert.
if (!defined('MOODLE_INTERNAL')) {
    $__ai_config = __DIR__ . '/../../config.php';
    if (file_exists($__ai_config)) {
        require_once($__ai_config);
    } else {
        define('MOODLE_INTERNAL', true);
    }
    unset($__ai_config);
}
