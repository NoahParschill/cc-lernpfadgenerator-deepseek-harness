<?php
// settings.php — Plugin-Settings (deepseekHarness)
// Live-Steuerung über die Moodle-Oberfläche statt Umgebungsvariablen.
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_ai_system', get_string('pluginname', 'local_ai_system'));

    $settings->add(new admin_setting_configcheckbox(
        'local_ai_system/allowguest',
        get_string('allowguest', 'local_ai_system'),
        get_string('allowguest_desc', 'local_ai_system'),
        1 // Default AN: Gäste dürfen ohne Login chatten (Anforderung)
    ));

    $settings->add(new admin_setting_configtext(
        'local_ai_system/ratelimit_per_minute',
        get_string('ratelimit', 'local_ai_system'),
        get_string('ratelimit_desc', 'local_ai_system'),
        15,
        PARAM_INT,
        3
    ));

    $settings->add(new admin_setting_configtext(
        'local_ai_system/backendurl',
        get_string('backendurl', 'local_ai_system'),
        get_string('backendurl_desc', 'local_ai_system'),
        '',
        PARAM_URL,
        50
    ));

    $ADMIN->add('localplugins', $settings);
}
