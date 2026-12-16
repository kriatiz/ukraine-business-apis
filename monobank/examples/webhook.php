<?php
// monobank acquiring webhook endpoint with X-Sign (ECDSA, SHA-256) verification.
// Env: MONO_ACQ_TOKEN (used once to fetch the public key), MONO_PUBKEY_CACHE (optional file path).

declare(strict_types=1);

function mono_pubkey(bool $refresh = false): string
{
    $cache = getenv('MONO_PUBKEY_CACHE') ?: sys_get_temp_dir() . '/mono_pubkey.b64';
    if (!$refresh && is_readable($cache)) {
        return trim((string) file_get_contents($cache));
    }
    $ch = curl_init('https://api.monobank.ua/api/merchant/pubkey');
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => ['X-Token: ' . getenv('MONO_ACQ_TOKEN')],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
    ]);
    $raw = curl_exec($ch);
    $key = json_decode((string) $raw, true)['key'] ?? '';
    if ($key === '') {
        throw new RuntimeException('Cannot fetch monobank public key');
    }
    file_put_contents($cache, $key);
    return $key; // base64-encoded PEM (x.509 ECDSA public key)
}

function mono_verify(string $body, string $xSignBase64, string $pubKeyBase64): bool
{
    $publicKey = openssl_pkey_get_public(base64_decode($pubKeyBase64));
    if ($publicKey === false) {
        return false;
    }
    return openssl_verify($body, base64_decode($xSignBase64), $publicKey, OPENSSL_ALGO_SHA256) === 1;
}

$body = (string) file_get_contents('php://input'); // raw body, do not re-encode JSON
$xSign = $_SERVER['HTTP_X_SIGN'] ?? '';

// The key can be rotated by the bank: on failure refresh it once and retry.
$ok = $xSign !== '' && (mono_verify($body, $xSign, mono_pubkey()) || mono_verify($body, $xSign, mono_pubkey(true)));
if (!$ok) {
    http_response_code(400);
    exit('bad signature');
}

$event = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
// Webhooks are not guaranteed to arrive in order: compare modifiedDate with the stored one,
// or re-check the invoice with GET /api/merchant/invoice/status before changing the order.
$invoiceId = $event['invoiceId'] ?? '';
$status = $event['status'] ?? '';
$reference = $event['reference'] ?? '';
error_log("mono webhook: $invoiceId $status ref=$reference modified=" . ($event['modifiedDate'] ?? ''));

if ($status === 'success') {
    // mark_order_paid($reference, $event['finalAmount'] ?? $event['amount']);
}

http_response_code(200);
echo 'ok';
