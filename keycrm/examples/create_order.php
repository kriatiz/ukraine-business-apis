<?php
// KeyCRM OpenAPI: create an order from a website or bot, then add a payment.
// Usage: KEYCRM_API_KEY=... KEYCRM_SOURCE_ID=1 php create_order.php

declare(strict_types=1);

function keycrm(string $method, string $path, ?array $body = null, array $query = []): array
{
    $url = 'https://openapi.keycrm.app/v1' . $path . ($query ? '?' . http_build_query($query) : '');
    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $ch = curl_init($url);
        $opts = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . (getenv('KEYCRM_API_KEY') ?: throw new RuntimeException('KEYCRM_API_KEY is not set')),
                'Accept: application/json',
                'Content-Type: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
        ];
        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE);
        }
        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($code === 429) { // limit: 20 requests per minute per API key
            sleep(10 * $attempt);
            continue;
        }
        if ($raw === false || $code >= 400) {
            throw new RuntimeException("KeyCRM HTTP $code: " . ($raw ?: curl_error($ch)));
        }
        return json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    }
    throw new RuntimeException('KeyCRM rate limit');
}

$order = keycrm('POST', '/order', [
    'source_id' => (int) (getenv('KEYCRM_SOURCE_ID') ?: 1), // required; GET /order/source lists sources
    'source_uuid' => 'site-1001', // order number in your system
    'buyer' => ['full_name' => 'Тарас Шевченко', 'phone' => '+380501112233', 'email' => 'buyer@example.com'], // required
    'products' => [['sku' => 'SKU-1', 'name' => 'Товар', 'price' => 150.0, 'quantity' => 1]],
    'shipping' => ['shipping_service' => 'Нова Пошта', 'shipping_address_city' => 'Одеса'],
    // All times in KeyCRM are UTC.
]);
echo 'order id: ', $order['id'] ?? '?', PHP_EOL;

$payment = keycrm('POST', "/order/{$order['id']}/payment", [
    'payment_method' => 'monobank',
    'amount' => 150.0,
    'status' => 'paid',
    'description' => 'invoice p2_...',
]);
echo 'payment: ', json_encode($payment, JSON_UNESCAPED_UNICODE), PHP_EOL;
