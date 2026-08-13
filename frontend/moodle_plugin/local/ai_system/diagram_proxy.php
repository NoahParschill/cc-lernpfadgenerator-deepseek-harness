<?php
// diagram_proxy.php — Lädt SVG-Lernpfad-Diagramm vom Backend und serviert es als image/svg+xml
require_once(__DIR__ . '/backend_config.php');
require_once(__DIR__ . '/auth_helper.php');
require_moodle_auth();  // Live: nur eingeloggte Moodle-User
@add_auth_header_if_available();
$cert_id = intval($_GET['cert_id'] ?? 0);
$plan = preg_replace('/[^a-zA-Z0-9|_-]/', '', urldecode(str_replace(',', '|', $_GET['plan'] ?? '')));
$done = preg_replace('/[^a-zA-Z0-9|_-]/', '', urldecode(str_replace(',', '|', $_GET['done'] ?? '')));
$theme = in_array($_GET['theme'] ?? 'light', ['light', 'dark']) ? $_GET['theme'] : 'light';

if ($cert_id <= 0) {
    header('Content-Type: image/svg+xml');
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="50"><text x="10" y="30" font-family="sans-serif" font-size="14">Ungültige Zertifikats-ID</text></svg>';
    exit;
}

$url = ai_backend_url('/render-diagram') . "?cert_id=$cert_id"
     . "&plan=" . urlencode($plan)
     . "&done=" . urlencode($done)
     . "&theme=" . urlencode($theme);

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'X-Backend-Secret: ' . (getenv('BACKEND_SECRET') ?: ''),
]);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
$svg = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200 || $svg === false || empty($svg)) {
    header('Content-Type: image/svg+xml');
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="50"><text x="10" y="30" font-family="sans-serif" font-size="14">Diagramm konnte nicht geladen werden</text></svg>';
    exit;
}

header('Content-Type: image/svg+xml');
header('Cache-Control: no-cache, max-age=0');
echo $svg;
