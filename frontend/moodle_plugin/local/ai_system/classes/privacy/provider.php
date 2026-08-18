<?php
// classes/privacy/provider.php (deepseekHarness)
// Privacy-API: Chat-Nachrichten (local_ai_mcp_messages) werden je Moodle-User
// exportiert/gelöscht — klassischer Moodle-GDPR-Fluss.
namespace local_ai_system\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\writer;
use core_privacy\local\request\transform;

defined('MOODLE_INTERNAL') || die();

class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\plugin\provider {

    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(
            'local_ai_mcp_messages',
            [
                'session_id' => 'privacy:metadata:sessionid',
                'role' => 'privacy:metadata:role',
                'content' => 'privacy:metadata:content',
                'timecreated' => 'privacy:metadata:timecreated',
                'userid' => 'privacy:metadata:userid',
            ],
            'privacy:metadata:local_ai_mcp_messages'
        );
        return $collection;
    }

    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $contextlist = new contextlist();
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {local_ai_mcp_messages} m ON m.userid = :userid
                 WHERE ctx.contextlevel = :level";
        $params = ['userid' => $userid, 'level' => CONTEXT_USER];
        $contextlist->add_from_sql($sql, $params);
        return $contextlist;
    }

    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        $records = $DB->get_records('local_ai_mcp_messages', ['userid' => $userid], 'timecreated ASC');
        if (!$records) {
            return;
        }
        $messages = [];
        foreach ($records as $r) {
            $messages[] = [
                'session_id' => $r->session_id,
                'role' => $r->role,
                'content' => $r->content,
                'timecreated' => transform::datetime($r->timecreated),
            ];
        }
        writer::with_context(\context_user::instance($userid))
            ->export_data(['local_ai_system'], (object)['chat_messages' => $messages]);
    }

    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context->contextlevel != CONTEXT_USER) {
            return;
        }
        $DB->delete_records('local_ai_mcp_messages', ['userid' => $context->instanceid]);
    }

    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        $DB->delete_records('local_ai_mcp_messages', ['userid' => $userid]);
    }
}
