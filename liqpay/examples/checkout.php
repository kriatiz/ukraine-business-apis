<?php
// LiqPay: checkout form (data + signature).
// Signature = base64(hash(private_key + data + private_key)).
// The docs text gives sha3-256; the official SDKs (github.com/liqpay/sdk-php, sdk-python) use sha1.
// Choose with LIQPAY_SIGN_ALGO=sha1|sha3-256 and check the result with sandbox keys.
// Env: LIQPAY_PUBLIC_KEY, LIQPAY_PRIVATE_KEY (sandbox_... for tests)

declare(strict_types=1);

require __DIR__ . '/liqpay_sign.php';

$params = [
    'version' => 7, // the parameter table gives 7; some examples still use 3
    'public_key' => getenv('LIQPAY_PUBLIC_KEY'),
    'action' => 'pay',
    'amount' => 150.00,
    'currency' => 'UAH',
    'description' => 'Замовлення 1001',
    'order_id' => '1001',
    'server_url' => 'https://example.com/liqpay/callback.php', // callback (POST data + signature)
    'result_url' => 'https://example.com/thank-you',             // where the buyer returns
];
$data = base64_encode(json_encode($params, JSON_UNESCAPED_UNICODE)); // no line breaks
$signature = liqpay_sign($data);
?>
<form method="POST" action="https://www.liqpay.ua/api/3/checkout" accept-charset="utf-8">
  <input type="hidden" name="data" value="<?= htmlspecialchars($data) ?>"/>
  <input type="hidden" name="signature" value="<?= htmlspecialchars($signature) ?>"/>
  <button type="submit">Оплатити</button>
</form>
