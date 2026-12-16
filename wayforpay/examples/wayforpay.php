<?php
// WayForPay: Purchase form, serviceUrl handler and refund. All signatures are HMAC_MD5 with the Merchant Secret Key.
// Env: WFP_MERCHANT_ACCOUNT, WFP_SECRET_KEY, WFP_DOMAIN
// Usage:
//   php wayforpay.php form             -> prints the HTML form
//   php wayforpay.php refund 1001 150.00
//   as a web endpoint (serviceUrl)     -> handles the POST callback

declare(strict_types=1);

function wfp_sign(array $fields): string
{
    $secret = getenv('WFP_SECRET_KEY') ?: throw new RuntimeException('WFP_SECRET_KEY is not set');
    return hash_hmac('md5', implode(';', $fields), $secret);
}

function wfp_form(string $orderRef, array $items, string $serviceUrl, string $returnUrl): string
{
    $account = getenv('WFP_MERCHANT_ACCOUNT');
    $domain = getenv('WFP_DOMAIN') ?: 'example.com';
    $orderDate = time();
    $amount = 0.0;
    foreach ($items as $i) {
        $amount += $i['price'] * $i['count'];
    }
    // Format amounts exactly the same in the signature string and in the form (e.g. "150" vs "150.00" breaks it).
    $amountStr = number_format($amount, 2, '.', '');
    $names = array_column($items, 'name');
    $counts = array_map('strval', array_column($items, 'count'));
    $prices = array_map(fn ($p) => number_format($p, 2, '.', ''), array_column($items, 'price'));

    // merchantAccount;merchantDomainName;orderReference;orderDate;amount;currency;productName...;productCount...;productPrice...
    $signature = wfp_sign(array_merge([$account, $domain, $orderRef, $orderDate, $amountStr, 'UAH'], $names, $counts, $prices));

    $h = fn ($v) => htmlspecialchars((string) $v);
    $html = '<form method="POST" action="https://secure.wayforpay.com/pay" accept-charset="utf-8">' . "\n";
    $fields = [
        'merchantAccount' => $account, 'merchantDomainName' => $domain, 'merchantTransactionSecureType' => 'AUTO',
        'merchantSignature' => $signature, 'orderReference' => $orderRef, 'orderDate' => $orderDate,
        'amount' => $amountStr, 'currency' => 'UAH', 'serviceUrl' => $serviceUrl, 'returnUrl' => $returnUrl,
    ];
    foreach ($fields as $k => $v) {
        $html .= "  <input type=\"hidden\" name=\"$k\" value=\"{$h($v)}\"/>\n";
    }
    foreach ($names as $idx => $name) {
        $html .= "  <input type=\"hidden\" name=\"productName[]\" value=\"{$h($name)}\"/>\n";
        $html .= "  <input type=\"hidden\" name=\"productPrice[]\" value=\"{$h($prices[$idx])}\"/>\n";
        $html .= "  <input type=\"hidden\" name=\"productCount[]\" value=\"{$h($counts[$idx])}\"/>\n";
    }
    return $html . "  <button type=\"submit\">Оплатити</button>\n</form>\n";
}

function wfp_service_url_handler(): void
{
    $body = json_decode((string) file_get_contents('php://input'), true) ?? [];
    $expected = wfp_sign([
        $body['merchantAccount'] ?? '', $body['orderReference'] ?? '', $body['amount'] ?? '', $body['currency'] ?? '',
        $body['authCode'] ?? '', $body['cardPan'] ?? '', $body['transactionStatus'] ?? '', $body['reasonCode'] ?? '',
    ]);
    if (!hash_equals($expected, (string) ($body['merchantSignature'] ?? ''))) {
        http_response_code(400);
        return;
    }
    // if ($body['transactionStatus'] === 'Approved') { mark_order_paid($body['orderReference'], $body['amount']); }

    // Without this exact answer WayForPay keeps resending the callback (up to 4 days).
    $time = time();
    header('Content-Type: application/json');
    echo json_encode([
        'orderReference' => $body['orderReference'] ?? '',
        'status' => 'accept',
        'time' => $time,
        'signature' => wfp_sign([$body['orderReference'] ?? '', 'accept', $time]),
    ]);
}

function wfp_refund(string $orderRef, string $amount, string $comment): array
{
    $account = getenv('WFP_MERCHANT_ACCOUNT');
    $req = [
        'transactionType' => 'REFUND',
        'merchantAccount' => $account,
        'orderReference' => $orderRef,
        'amount' => $amount,
        'currency' => 'UAH',
        'comment' => $comment,
        'merchantSignature' => wfp_sign([$account, $orderRef, $amount, 'UAH']),
        'apiVersion' => 1,
    ];
    $ch = curl_init('https://api.wayforpay.com/api');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($req, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
    ]);
    $raw = curl_exec($ch);
    return json_decode((string) $raw, true) ?? ['raw' => $raw];
}

if (PHP_SAPI === 'cli') {
    $cmd = $argv[1] ?? 'form';
    if ($cmd === 'refund') {
        print_r(wfp_refund($argv[2] ?? '1001', $argv[3] ?? '1.00', 'Повернення за замовленням'));
    } else {
        echo wfp_form('1001-' . time(), [['name' => 'Товар', 'price' => 150.0, 'count' => 1]],
            'https://example.com/wfp/service.php', 'https://example.com/thank-you');
    }
} else {
    wfp_service_url_handler();
}
