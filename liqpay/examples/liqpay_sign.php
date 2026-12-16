<?php
// Shared LiqPay signature helper. Algorithm: LIQPAY_SIGN_ALGO=sha1 (official SDKs) or sha3-256 (docs text).

declare(strict_types=1);

function liqpay_sign(string $dataB64): string
{
    $private = getenv('LIQPAY_PRIVATE_KEY') ?: throw new RuntimeException('LIQPAY_PRIVATE_KEY is not set');
    $algo = getenv('LIQPAY_SIGN_ALGO') === 'sha3-256' ? 'sha3-256' : 'sha1';
    return base64_encode(hash($algo, $private . $dataB64 . $private, true));
}
