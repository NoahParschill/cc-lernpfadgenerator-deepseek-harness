<?php
require_once(__DIR__ . '/moodle_bootstrap.php');
require_once(__DIR__ . '/backend_config.php');
require_once(__DIR__ . '/auth_helper.php');
ai_system_require_access(false); // Eingeloggt oder Gast (Setting allowguest)

$url = ai_backend_url('/tools');

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'X-Backend-Secret: ' . (getenv('BACKEND_SECRET') ?: ''),
]);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$response = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($code !== 200 || $response === false) {
    http_response_code(502);
    echo json_encode(['error' => 'Tool-Schemata konnten nicht geladen werden']);
    exit;
}

header('Content-Type: application/json');
header('Cache-Control: public, max-age=300'); // 5 min Cache
echo $response;
