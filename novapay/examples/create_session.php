<?php
// NovaPay acquiring: create a payment session with an RSA-signed request (x-sign header).
// Signature: RSA, SHA-256 over the exact request body bytes, base64.
// Defaults target the test server; test merchant_id and test key: https://novapay.readme.io/reference/authentication
// Usage: NOVAPAY_PRIVATE_KEY_FILE=merchant_key.pem NOVAPAY_MERCHANT_ID=2 php create_session.php

declare(strict_types=1);

function novapay_post(string $path, array $payload): array
{
    $api = getenv('NOVAPAY_API') ?: 'https://api-qecom.novapay.ua'; // test server
    // JSON_UNESCAPED_UNICODE matters: the docs warn about it when signing JSON in PHP.
    $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $keyFile = getenv('NOVAPAY_PRIVATE_KEY_FILE') ?: throw new RuntimeException('NOVAPAY_PRIVATE_KEY_FILE is not set');
    $key = openssl_pkey_get_private((string) file_get_contents($keyFile));
    if ($key === false || !openssl_sign($body, $sig, $key, OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('Cannot sign request');
    }
    $ch = curl_init($api . $path);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body, // send the same bytes that were signed
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-sign: ' . base64_encode($sig)],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
    ]);
    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($raw === false || $code >= 400) {
        throw new RuntimeException("NovaPay HTTP $code: " . ($raw ?: curl_error($ch)));
    }
    return json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
}

$session = novapay_post('/v1/session', [
    'merchant_id' => getenv('NOVAPAY_MERCHANT_ID') ?: '2', // required
    'client_phone' => '+380501112233',                      // required, with country code
    'client_first_name' => 'Тарас',
    'client_last_name' => 'Шевченко',
    'callback_url' => 'https://example.com/novapay/postback', // POST with session data after payment
    'success_url' => 'https://example.com/thank-you',
    'fail_url' => 'https://example.com/payment-failed',
    'metadata' => ['source_name' => 'my-shop'],              // returned in the postback
]);
echo 'session id: ', $session['id'] ?? '?', PHP_EOL;
// Next step: POST /v1/payment (Add payment), fields: https://novapay.readme.io/reference/add-payment
