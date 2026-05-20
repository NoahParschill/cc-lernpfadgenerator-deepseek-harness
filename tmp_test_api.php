<?php
require '/var/www/html/local/ai_system/api_client.php';
$client = new api_client();
try {
    $result = $client->send_to_ai('Hallo, teste Verbindung', 'test123');
    echo "OK: " . mb_substr($result, 0, 500) . "\n";
} catch (Exception $e) {
    echo "EXCEPTION: " . $e->getMessage() . "\n";
}
