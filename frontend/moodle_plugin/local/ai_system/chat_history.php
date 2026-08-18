<?php
// Pfad: frontend/moodle_plugin/local/ai_system/chat_history.php
// Hilfsfunktionen für Moodle-DB-Speicherung (anonymisiert, nur session_id + messages)

/**
 * Lädt den Chat-Verlauf aus der Moodle-Datenbank.
 * @param string $session_id Die Chat-Session-ID (anonym)
 * @return array|null Array mit messages [{role, content}] oder null wenn Moodle-DB nicht verfügbar
 */
function load_chat_history($session_id) {
    $db = try_get_moodle_db();
    if (!$db) return null;

    // session_id validieren
    $session_id = substr(preg_replace('/[^a-zA-Z0-9_-]/', '', $session_id), 0, 100);
    if (empty($session_id)) return [];

    $records = $db->get_records('local_ai_mcp_messages', ['session_id' => $session_id], 'timecreated ASC');
    if (!$records) return [];

    $messages = [];
    foreach ($records as $r) {
        $messages[] = ['role' => $r->role, 'content' => $r->content];
    }
    return $messages;
}

/**
 * Speichert eine Nachricht in der Moodle-Datenbank.
 * @param string $session_id Chat-Session-ID (anonym)
 * @param string $role 'user' oder 'assistant'
 * @param string $content Nachrichtentext
 */
function save_message_db($session_id, $role, $content) {
    $db = try_get_moodle_db();
    if (!$db) return;

    // Input-Validierung
    if (!in_array($role, ['user', 'assistant'], true)) return;
    if (mb_strlen($content) > 4000) return;
    // KEIN htmlspecialchars hier — die Nachricht wird später im Frontend
    // per DOMPurify gerendert; doppeltes Escaping verfälscht den KI-Kontext.
    $session_id = substr(preg_replace('/[^a-zA-Z0-9_-]/', '', $session_id), 0, 100);
    if (empty($session_id)) return;

    $record = new stdClass();
    $record->session_id = $session_id;
    $record->role = $role;
    $record->content = $content;
    $record->timecreated = time();
    global $USER;
    $record->userid = (!empty($USER) && !empty($USER->id)) ? (int)$USER->id : 0;
    $db->insert_record('local_ai_mcp_messages', $record);
}

/**
 * Löscht den gesamten Chat-Verlauf einer Session aus der DB.
 * @param string $session_id Chat-Session-ID
 */
function delete_chat_history_db($session_id) {
    $db = try_get_moodle_db();
    if (!$db) return;
    $session_id = substr(preg_replace('/[^a-zA-Z0-9_-]/', '', $session_id), 0, 100);
    if (empty($session_id)) return;
    $db->delete_records('local_ai_mcp_messages', ['session_id' => $session_id]);
}

/**
 * Prüft, ob der aktuelle Nutzer in Moodle eingeloggt ist.
 * @return bool
 */
function is_moodle_user_logged_in() {
    $db = try_get_moodle_db();
    if (!$db) return false;
    global $USER;
    return isset($USER) && !empty($USER->id);
}

/**
 * Versucht, Moodle-Kontext einzubinden und $DB verfügbar zu machen.
 * @return object|null Moodle $DB oder null
 */
function try_get_moodle_db() {
    // Prüfe, ob Moodle bereits geladen ist
    if (class_exists('moodle_database') && isset($GLOBALS['DB'])) {
        return $GLOBALS['DB'];
    }

    // Versuche Moodle-Core einzubinden
    $configPath = __DIR__ . '/../../config.php';
    if (!file_exists($configPath)) return null;

    try {
        require_once($configPath);
        global $DB;
        if (isset($DB)) return $DB;
    } catch (\Exception $e) {
        error_log('chat_history: Moodle-Config konnte nicht geladen werden: ' . $e->getMessage());
    }

    return null;
}
