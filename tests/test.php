<?php
require __DIR__ . '/../php/TimiClient.php';
$ok = TimiClient::sign('s3cret', 'POST', '/api/v1/orders', '1795761909', 'abc', '{"a":1}') === 'fdf143c419b25f751e4bded6136e9175c4f2591d93b86265353e3b9018bdff71';
$now = (string) time();
$headers = ['x-timestamp' => $now, 'x-nonce' => 'n', 'x-signature' => TimiClient::sign('s3cret', 'POST', '/cb?a=1', $now, 'n', '{}')];
$ok = $ok && TimiClient::verifyCallback('s3cret', '/cb?a=1', '{}', $headers) && !TimiClient::verifyCallback('s3cret', '/cb?a=1', '{ }', $headers);
echo $ok ? "PHP ok\n" : "PHP FAILED\n";
exit($ok ? 0 : 1);
