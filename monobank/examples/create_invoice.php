<?php
// monobank acquiring (plata by mono): create an invoice and print the payment page URL.
// Usage: MONO_ACQ_TOKEN=... MONO_WEBHOOK_URL=https://example.com/mono/webhook php create_invoice.php 1001 150.00

declare(strict_types=1);

const MONO_API = 'https://api.monobank.ua';

function mono_request(string $method, string $path, ?array $body = null): array
{
    $token = getenv('MONO_ACQ_TOKEN') ?: throw new RuntimeException('MONO_ACQ_TOKEN is not set');
    $ch = curl_init(MONO_API . $path);
    $opts = [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => ['X-Token: ' . $token, 'Content-Type: application/json'],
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
        throw new RuntimeException("monobank HTTP $code: " . ($raw ?: curl_error($ch)));
    }
    return json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
}

$orderId = $argv[1] ?? '1001';
$amountUah = $argv[2] ?? '1.00';

$invoice = mono_request('POST', '/api/merchant/invoice/create', [
    'amount' => (int) round(((float) $amountUah) * 100), // minimal units: kopecks
    'ccy' => 980, // UAH, ISO 4217
    'merchantPaymInfo' => [
        'reference' => $orderId,
        'destination' => "Оплата замовлення $orderId",
    ],
    'redirectUrl' => getenv('MONO_REDIRECT_URL') ?: 'https://example.com/thank-you',
    'webHookUrl' => getenv('MONO_WEBHOOK_URL') ?: throw new RuntimeException('MONO_WEBHOOK_URL is not set'),
    'validity' => 3600, // seconds; default is 24 hours
]);

echo 'invoiceId: ', $invoice['invoiceId'], PHP_EOL;
echo 'pay here: ', $invoice['pageUrl'], PHP_EOL;

$status = mono_request('GET', '/api/merchant/invoice/status?invoiceId=' . urlencode($invoice['invoiceId']));
echo 'status: ', $status['status'] ?? '?', PHP_EOL;
