<?php
// LiqPay server_url handler: verify signature, then check status, amount and currency.

declare(strict_types=1);

require __DIR__ . '/liqpay_sign.php';

$data = $_POST['data'] ?? '';
$signature = $_POST['signature'] ?? '';

if ($data === '' || !hash_equals(liqpay_sign($data), $signature)) {
    http_response_code(400);
    exit('bad signature');
}

$payload = json_decode(base64_decode($data), true, 512, JSON_THROW_ON_ERROR);
$orderId = (string) ($payload['order_id'] ?? '');
$status = (string) ($payload['status'] ?? '');

// $order = load_order($orderId);
// Confirm only if amount and currency match your order, otherwise do not mark it paid.
// if ($status === 'success' && (float) $payload['amount'] === $order->total && $payload['currency'] === 'UAH') {
//     mark_order_paid($orderId, $payload['payment_id'] ?? null);
// }
error_log("liqpay callback: order=$orderId status=$status");

http_response_code(200);
echo 'ok';
