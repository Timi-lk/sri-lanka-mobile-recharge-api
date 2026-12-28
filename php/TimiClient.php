<?php
declare(strict_types=1);

final class TimiClient
{
    /** $prefix is "/sandbox" for the sandbox and "" for live orders. */
    public function __construct(private string $key, private string $secret, private string $prefix = '/sandbox')
    {
    }

    public static function fromEnv(): self
    {
        $prefix = getenv('TIMI_PREFIX');
        return new self((string) getenv('TIMI_API_KEY'), (string) getenv('TIMI_API_SECRET'), $prefix === false ? '/sandbox' : $prefix);
    }

    public static function sign(string $secret, string $method, string $pathAndQuery, string $timestamp, string $nonce, string $body): string
    {
        return hash_hmac('sha256', implode("\n", [strtoupper($method), $pathAndQuery, $timestamp, $nonce, hash('sha256', $body)]), $secret);
    }

    /** $path starts after /api/v1, for example "/balance". */
    public function request(string $method, string $path, ?array $payload = null): array
    {
        $pathAndQuery = $this->prefix . '/api/v1' . $path;
        $body = $payload === null ? '' : json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $timestamp = (string) time();
        $nonce = bin2hex(random_bytes(16));

        $options = [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json; charset=utf-8',
                'User-Agent: MyShop/1.0',
                'X-Api-Key: ' . $this->key,
                'X-Timestamp: ' . $timestamp,
                'X-Nonce: ' . $nonce,
                'X-Signature: ' . self::sign($this->secret, $method, $pathAndQuery, $timestamp, $nonce, $body),
            ],
        ];
        if ($body !== '') {
            $options[CURLOPT_POSTFIELDS] = $body;
        }
        $curl = curl_init('https://timi.lk' . $pathAndQuery);
        curl_setopt_array($curl, $options);
        $response = curl_exec($curl);
        if ($response === false) {
            throw new RuntimeException('Network error: ' . curl_error($curl));
        }
        return json_decode($response, true, 512, JSON_THROW_ON_ERROR);
    }

    /** $headers must have lower-case names. $pathAndQuery is that of your own callback URL. */
    public static function verifyCallback(string $secret, string $pathAndQuery, string $rawBody, array $headers): bool
    {
        $timestamp = $headers['x-timestamp'] ?? '';
        if (!ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 300) {
            return false;
        }
        $expected = self::sign($secret, 'POST', $pathAndQuery, $timestamp, $headers['x-nonce'] ?? '', $rawBody);
        return hash_equals($expected, $headers['x-signature'] ?? '');
    }
}
