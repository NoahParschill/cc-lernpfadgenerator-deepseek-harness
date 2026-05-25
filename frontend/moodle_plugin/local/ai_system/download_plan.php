<?php
// download_plan.php — Lädt PDF-Lernplan vom Backend und serviert ihn dem Browser
require_once(__DIR__ . '/auth_helper.php');
@add_auth_header_if_available();
$cert_id = intval($_GET['cert_id'] ?? 0);
$completed = $_GET['completed'] ?? '';
$codes = $_GET['codes'] ?? '';
$done_codes = $_GET['done'] ?? '';

if ($cert_id <= 0) {
    header('HTTP/1.0 400 Bad Request');
    echo "Ungültige Zertifikats-ID";
    exit;
}

if ($codes) {
    if ($done_codes) {
        $url = "http://backend:5000/download-plan?cert_id=$cert_id&codes=" . urlencode($done_codes) . "&plan=" . urlencode($codes);
    } else {
        $url = "http://backend:5000/download-plan?cert_id=$cert_id&codes=" . urlencode($codes);
    }
} else {
    $url = "http://backend:5000/download-plan?cert_id=$cert_id&completed=" . urlencode($completed);
}

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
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
