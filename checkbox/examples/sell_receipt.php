<?php
// Checkbox PRRO API: cashier sign-in, open shift if needed, fiscal receipt for a card payment.
// Never test on a live cash register and live cashier: test receipts go to the tax service.
// Usage: CHECKBOX_LOGIN=... CHECKBOX_PASSWORD=... CHECKBOX_LICENSE_KEY=... php sell_receipt.php

declare(strict_types=1);

const CB_API = 'https://api.checkbox.ua';

function cb(string $method, string $path, ?array $body = null, ?string $token = null, bool $withLicense = false): array
{
    $headers = [
        'Content-Type: application/json',
        'X-Client-Name: ' . (getenv('CHECKBOX_CLIENT_NAME') ?: 'my-shop-integration'),
        'X-Client-Version: ' . (getenv('CHECKBOX_CLIENT_VERSION') ?: '1.0.0'),
    ];
    if ($token !== null) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }
    if ($withLicense) {
        $headers[] = 'X-License-Key: ' . getenv('CHECKBOX_LICENSE_KEY');
    }
    $ch = curl_init(CB_API . $path);
    $opts = [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
    ];
    if ($body !== null) {
        $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE);
    }
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($raw === false || $code >= 400) {
        throw new RuntimeException("Checkbox HTTP $code: " . ($raw ?: curl_error($ch)));
    }
    return $raw === '' || $raw === 'null' ? [] : json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
}

function uuid4(): string
{
    $b = random_bytes(16);
    $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
    $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
}

$token = cb('POST', '/api/v1/cashier/signin', [
    'login' => getenv('CHECKBOX_LOGIN'),
    'password' => getenv('CHECKBOX_PASSWORD'),
])['access_token'];

$shift = cb('GET', '/api/v1/cashier/shift', null, $token);
if (!$shift || in_array($shift['status'] ?? '', ['CLOSED', 'CLOSING'], true)) {
    cb('POST', '/api/v1/shifts', [], $token, true); // 202: opening is asynchronous
}
for ($i = 0; ($shift['status'] ?? '') !== 'OPENED'; $i++) {
    if ($i > 30) {
        throw new RuntimeException('shift was not opened');
    }
    sleep(2);
    $shift = cb('GET', '/api/v1/cashier/shift', null, $token);
}

$priceKop = 15000; // 150.00 UAH
$receiptId = uuid4(); // unique UUID per receipt (required by the spec); store it with the order
$body = [
    'id' => $receiptId,
    'order_id' => '1001',
    'goods' => [[
        'good' => ['code' => 'SKU-1001', 'name' => 'Товар з сайту', 'price' => $priceKop],
        'quantity' => 1000, // 1 pc = 1000
    ]],
    'payments' => [['type' => 'CASHLESS', 'value' => $priceKop]],
];
if ($email = getenv('BUYER_EMAIL')) {
    $body['delivery'] = ['emails' => [$email]];
}
cb('POST', '/api/v1/receipts/sell', $body, $token);

for ($i = 0; $i < 30; $i++) {
    $receipt = cb('GET', "/api/v1/receipts/$receiptId", null, $token);
    if (in_array($receipt['status'] ?? '', ['DONE', 'ERROR', 'CANCELLED'], true)) {
        break;
    }
    sleep(2);
}
echo ($receipt['status'] ?? '?'), ' ', ($receipt['fiscal_code'] ?? ''), ' ', ($receipt['tax_url'] ?? ''), PHP_EOL;
