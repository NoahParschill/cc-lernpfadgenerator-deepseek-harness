<?php
// auth_helper.php — Optionaler Moodle-Login-Check für Proxy-Endpunkte
// Blockiert NIEMALS, loggt nur wenn verfügbar.

/**
 * Prüft optional ob ein Moodle-User eingeloggt ist.
 * @return array{logged_in: bool, user_id: int|null, username: string|null}
 */
function check_moodle_auth(): array {
    $result = ['logged_in' => false, 'user_id' => null, 'username' => null];

    // Versuche Moodle zu bootstrap-en (fehlertolerant)
    $moodleConfig = __DIR__ . '/../../config.php';
    if (!defined('MOODLE_INTERNAL') && file_exists($moodleConfig)) {
        try {
            @require_once($moodleConfig);
            if (function_exists('isloggedin') && @isloggedin()) {
                global $USER;
                $result['logged_in'] = true;
                $result['user_id'] = $USER->id ?? null;
                $result['username'] = $USER->username ?? null;
            }
        } catch (\Throwable $e) {
            // Moodle nicht vollständig geladen — ignorieren
            error_log('auth_helper: Moodle bootstrap fehlgeschlagen: ' . $e->getMessage());
        }
    }

    return $result;
}

/**
 * Fügt optionalen User-Log-Header hinzu (für Debug/Monitoring).
 * Ruft check_moodle_auth() auf, blockiert nie.
 */
function add_auth_header_if_available(): void {
    $auth = check_moodle_auth();
    if ($auth['logged_in']) {
        header('X-Auth-User: ' . ($auth['username'] ?? 'unknown'));
        header('X-Auth-UserId: ' . ($auth['user_id'] ?? 0));
    } else {
        header('X-Auth-Status: guest');
    }
}
