<?php
// Put this at your HTTPS callback URL.
declare(strict_types=1);
require __DIR__ . '/TimiClient.php';

$rawBody = (string) file_get_contents('php://input');
$headers = [
    'x-timestamp' => $_SERVER['HTTP_X_TIMESTAMP'] ?? '',
    'x-nonce'     => $_SERVER['HTTP_X_NONCE'] ?? '',
    'x-signature' => $_SERVER['HTTP_X_SIGNATURE'] ?? '',
];
if (!TimiClient::verifyCallback((string) getenv('TIMI_API_SECRET'), $_SERVER['REQUEST_URI'], $rawBody, $headers)) {
    http_response_code(401);
    exit('Invalid signature');
}

$event = json_decode($rawBody, true);
if (($event['event'] ?? '') === 'order.finished') {
    // Update your own order here. The same callback can arrive more than once,
    // so do nothing if this client_order_id already has this status.
    error_log("TIMI order {$event['order']['client_order_id']}: {$event['order']['status']}");
}
echo 'OK';
