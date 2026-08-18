<?php
// auth_helper.php — Moodle-Auth für den Lernpfadgenerator (deepseekHarness)
//
// Klassisches Moodle-Muster:
//  - Bei aktivem Moodle-Kontext wird über Moodle-Session geprüft (isloggedin,
//    require_login-Semantik), Gäste werden über das Plugin-Setting
//    'local_ai_system/allowguest' zugelassen.
//  - Der Env-Schalter AI_ALLOW_GUEST gilt NUR noch als Dev-Override für lokale
//    Container (docker-compose) und wird im Live-Betrieb ignoriert, sobald ein
//    echter Moodle-Kontext vorliegt.

if (!defined('MOODLE_INTERNAL')) {
    $__ai_config = __DIR__ . '/../../config.php';
    if (file_exists($__ai_config)) {
        require_once($__ai_config);
    } else {
        define('MOODLE_INTERNAL', true);
    }
    unset($__ai_config);
}

require_once(__DIR__ . '/backend_config.php');

/**
 * Baut den Moodle-Kontext auf (config.php), falls möglich.
 * @return bool true wenn Moodle geladen ist (global $USER/$DB verfügbar)
 */
function ai_system_bootstrap_moodle(): bool {
    global $CFG, $USER, $DB;
    if (!empty($CFG) && function_exists('isloggedin')) {
        return true;
    }
    $configPath = __DIR__ . '/../../config.php';
    if (file_exists($configPath)) {
        try {
            require_once($configPath);
            return true;
        } catch (\Throwable $e) {
            error_log('ai_system: Moodle-Bootstrap fehlgeschlagen: ' . $e->getMessage());
        }
    }
    return false;
}

/**
 * Gibt zurück, ob der aktuelle Nutzer als Gast weiter darf.
 * Reihenfolge: Moodle-Setting > Env-Override (Dev) > Default AN.
 */
function ai_system_allow_guest(): bool {
    if (function_exists('get_config')) {
        $cfg = get_config('local_ai_system', 'allowguest');
        if ($cfg !== false) {
            return (bool)$cfg;
        }
    }
    $env = getenv('AI_ALLOW_GUEST');
    if ($env === '1' || $env === 'true') {
        return true; // Dev-Override
    }
    return true; // Default: Gäste erlaubt (Anforderung)
}

/**
 * Prüft den Zugriff für einen geschützten Endpunkt.
 * - Moodle geladen: eingeloggt ODER (Gast und allowguest) -> OK; sonst 403.
 * - Moodle nicht geladen (Dev, standalone): Env-Override AI_ALLOW_GUEST oder 403.
 * @param bool $redirect Wenn true und nicht erlaubt, zur Login-Seite weiterleiten (nur für Seiten).
 */
function ai_system_require_access(bool $redirect = false): void {
    if (ai_system_bootstrap_moodle()) {
        if (isloggedin()) {
            if (function_exists('require_capability') && has_capability('local/ai_system:use', \core\context\system::instance())) {
                return;
            }
            // Ohne Capability: nur falls Gast erlaubt und Nutzer de facto Gast ist,
            // sonst 403 (Seiten: redirect).
            if (!isguestuser() && !ai_system_allow_guest()) {
                ai_system_deny($redirect);
                return;
            }
            if (isguestuser()) {
                if (ai_system_allow_guest()) {
                    return;
                }
                ai_system_deny($redirect);
                return;
            }
            // Eingeloggt ohne Capability und kein Gast -> Zugriff verweigern.
            ai_system_deny($redirect);
            return;
        }
        // Nicht eingeloggt: Gäste erlaubt? Dann weiter (Guest-Session via Moodle).
        if (ai_system_allow_guest()) {
            return;
        }
        ai_system_deny($redirect);
        return;
    }
    // Kein Moodle-Kontext (Dev/standalone): nur mit Env-Override.
    $env = getenv('AI_ALLOW_GUEST');
    if ($env === '1' || $env === 'true') {
        return;
    }
    ai_system_deny($redirect);
}

function ai_system_deny(bool $redirect): void {
    if ($redirect) {
        redirect(new moodle_url('/login/index.php'));
    }
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Forbidden: Zugriff nicht erlaubt']);
    exit;
}

/**
 * Liefert eine stabile Client-Kennung fürs Backend-Rate-Limit:
 * eingeloggter User -> user id, sonst Session/remote addr (gesalzen).
 */
function ai_system_client_id(): string {
    global $USER;
    if (!empty($USER) && !empty($USER->id)) {
        return 'u' . (int)$USER->id;
    }
    $raw = (string)(session_id() ?: (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'anon'));
    return substr(preg_replace('/[^a-zA-Z0-9_-]/', '', 'g' . md5($raw)), 0, 60);
}

/**
 * Backward-Compat: bisherige Funktionsnamen (werden intern umgeleitet).
 */
function check_moodle_auth(): array {
    $moodle = ai_system_bootstrap_moodle();
    if (!$moodle) {
        $env = getenv('AI_ALLOW_GUEST');
        return ['logged_in' => ($env === '1' || $env === 'true'), 'user_id' => null, 'username' => null];
    }
    global $USER;
    return [
        'logged_in' => isloggedin() && !isguestuser(),
        'user_id' => !empty($USER->id) ? (int)$USER->id : null,
        'username' => !empty($USER->username) ? $USER->username : null,
    ];
}

function require_moodle_auth(): void {
    ai_system_require_access(false);
}

function add_auth_header_if_available(): void {
    $auth = check_moodle_auth();
    if ($auth['logged_in']) {
        header('X-Auth-User: ' . ($auth['username'] ?? 'unknown'));
        header('X-Auth-UserId: ' . ($auth['user_id'] ?? 0));
    } else {
        header('X-Auth-Status: guest');
    }
}
