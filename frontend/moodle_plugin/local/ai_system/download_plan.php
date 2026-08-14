<?php
// download_plan.php — Lädt PDF-Lernplan vom Backend und serviert ihn dem Browser
require_once(__DIR__ . '/backend_config.php');
require_once(__DIR__ . '/auth_helper.php');
require_moodle_auth();  // Live: nur eingeloggte Moodle-User
@add_auth_header_if_available();
$cert_id = intval($_GET['cert_id'] ?? 0);
$completed = $_GET['completed'] ?? '';
$codes_raw = $_GET['codes'] ?? '';
// Nur SDG-Codes erlauben: SDG7-V1, SDG13-CH-FLEX etc.
// Frontend kann komma- ODER pipe-getrennt liefern (chat.js join('|')).
$codes = '';
if ($codes_raw) {
    $parts = preg_split('/[,|]/', $codes_raw);
    $valid = [];
    foreach ($parts as $p) {
        if (preg_match('/^SDG\d+-[A-Z0-9-]+$/i', trim($p))) {
            $valid[] = trim($p);
        }
    }
    $codes = implode('|', $valid);  // Backend /download-plan splittet auf '|'
}
$done_codes_raw = $_GET['done'] ?? '';
$done_codes = '';
if ($done_codes_raw) {
    $parts = preg_split('/[,|]/', $done_codes_raw);
    $valid = [];
    foreach ($parts as $p) {
        if (preg_match('/^SDG\d+-[A-Z0-9-]+$/i', trim($p))) {
            $valid[] = trim($p);
        }
    }
    $done_codes = implode('|', $valid);
}

if ($cert_id <= 0) {
    header('HTTP/1.0 400 Bad Request');
    echo "Ungültige Zertifikats-ID";
    exit;
}

if ($codes) {
    if ($done_codes) {
        $url = ai_backend_url('/download-plan') . "?cert_id=$cert_id&codes=" . urlencode($done_codes) . "&plan=" . urlencode($codes);
    } else {
        $url = ai_backend_url('/download-plan') . "?cert_id=$cert_id&codes=" . urlencode($codes);
    }
} else {
    $url = ai_backend_url('/download-plan') . "?cert_id=$cert_id&completed=" . urlencode($completed);
}

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'X-Backend-Secret: ' . (getenv('BACKEND_SECRET') ?: ''),
]);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
$pdf = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200 || $pdf === false) {
    header('HTTP/1.0 502 Bad Gateway');
    echo "PDF konnte nicht generiert werden.";
    exit;
}

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="lernplan_sdg_campus.pdf"');
header('Content-Length: ' . strlen($pdf));
echo $pdf;
