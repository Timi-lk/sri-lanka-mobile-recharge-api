<?php
declare(strict_types=1);
require __DIR__ . '/TimiClient.php';

function check(array $response): array
{
    if ($response['code'] !== 'OK') {
        exit("{$response['code']}: {$response['message']} (request {$response['request_id']})\n");
    }
    return $response['data'];
}

$timi = TimiClient::fromEnv();
$balance = check($timi->request('GET', '/balance'));
echo "Available: LKR {$balance['wallets'][0]['available']}\n";

$bundles = array_filter(check($timi->request('GET', '/products?operator=dialog&type=data'))['products'], fn ($p) => $p['amount_mode'] === 'fixed');
$product = reset($bundles) ?: exit("No Dialog data bundle is on sale.\n");

// Save this ID before sending. After a timeout, retry with the same ID.
$id = 'DEMO-' . date('YmdHis') . '-' . bin2hex(random_bytes(3));
$order = check($timi->request('POST', '/orders', [
    'client_order_id' => $id,
    'product_code'    => $product['product_code'],
    'msisdn'          => '0771234561', // In the sandbox, a last digit of 1 succeeds.
]))['order'];
echo "Order {$order['order_no']}: {$product['name']} for LKR {$order['price']}\n";

for ($i = 0; $i < 30 && $order['status'] === 'PROCESSING'; $i++) {
    sleep(10);
    $order = check($timi->request('GET', '/orders?client_order_id=' . $id))['order'];
}
echo "Status: {$order['status']}\n";
