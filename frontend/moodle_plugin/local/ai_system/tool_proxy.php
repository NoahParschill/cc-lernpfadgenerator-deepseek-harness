<?php
// tool_proxy.php — Proxy für Backend-Tool-Aufrufe vom Client
$data = json_decode(file_get_contents('php://input'), true);
if (!$data || empty($data['function'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing function']);
    exit;
}

// Stell sicher dass arguments ein Objekt ist (nicht leeres Array)
if (!isset($data['arguments']) || !is_array($data['arguments']) || empty($data['arguments'])) {
    $data['arguments'] = new stdClass();
}

$url = defined('AI_BACKEND_URL') ? AI_BACKEND_URL : 'http://backend:5000/execute';
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'X-Backend-Secret: ' . (getenv('BACKEND_SECRET') ?: ''),
]);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$response = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

http_response_code($code);
header('Content-Type: application/json');
echo $response;
