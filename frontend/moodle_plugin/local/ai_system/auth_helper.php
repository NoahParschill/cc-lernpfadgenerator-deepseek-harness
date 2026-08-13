<?php
// auth_helper.php — Moodle-Login-Guard für alle Proxy-Endpunkte.
//
// Live-Betrieb: BLOCKIERT Anfragen ohne eingeloggten Moodle-User (403).
// Lokale Entwicklung: per AI_ALLOW_GUEST=1 kann der Login-Check
// übersprungen werden (in docker-compose nur für Dev setzen!).
//
// Nutzung in jedem öffentlichen Endpoint:
//   require_once(__DIR__ . '/auth_helper.php');
//   require_moodle_auth();

/**
 * Prüft ob ein Moodle-User eingeloggt ist.
 * @return array{logged_in: bool, user_id: int|null, username: string|null}
 */
function check_moodle_auth(): array {
    $result = ['logged_in' => false, 'user_id' => null, 'username' => null];

    // Dev-Modus: AI_ALLOW_GUEST=1 überspringt den Check
    $allowGuest = getenv('AI_ALLOW_GUEST');
    if ($allowGuest === '1' || $allowGuest === 'true') {
        $result['logged_in'] = true; // Dev: als Gast erlaubt
        return $result;
    }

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
 * Härtet einen Endpoint ab: ohne eingeloggten Moodle-User -> 403 + Exit.
 * (Im Dev-Modus mit AI_ALLOW_GUEST=1 wird durchgelassen.)
 */
function require_moodle_auth(): void {
    $auth = check_moodle_auth();
    if ($auth['logged_in']) {
        if ($auth['user_id'] !== null) {
            header('X-Auth-UserId: ' . $auth['user_id']);
        }
        return;
    }

    // Nicht eingeloggt (und nicht Dev-Modus) -> blockieren
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Forbidden: Moodle-Login erforderlich']);
    exit;
}

/**
 * Fügt optionalen User-Log-Header hinzu (für Debug/Monitoring).
 * Blockiert NIE — nur für Logging. Für echten Schutz require_moodle_auth().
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
