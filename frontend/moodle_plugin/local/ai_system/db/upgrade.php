<?php
// db/upgrade.php (deepseekHarness)
defined('MOODLE_INTERNAL') || die();

function xmldb_local_ai_system_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026081801) {
        $table = new xmldb_table('local_ai_mcp_messages');
        if (!$dbman->field_exists($table, 'userid')) {
            $field = new xmldb_field('userid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'timecreated');
            $dbman->add_field($table, $field);
        }
        $index = new xmldb_index('user_idx', XMLDB_INDEX_NOTUNIQUE, ['userid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
    }
    return true;
}
