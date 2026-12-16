<?php
// KeyCRM outgoing webhook receiver ("Send HTTP request" automation action).
// KeyCRM does not sign webhooks. This example relies on a custom header you add in the
// automation settings (up to 20 custom headers are allowed), e.g. "X-Webhook-Secret: <random>".
// Env: KEYCRM_WEBHOOK_SECRET

declare(strict_types=1);

$expected = getenv('KEYCRM_WEBHOOK_SECRET') ?: '';
$got = $_SERVER['HTTP_X_WEBHOOK_SECRET'] ?? '';
if ($expected === '' || !hash_equals($expected, $got)) {
    http_response_code(403); // 4xx: KeyCRM will not retry
    exit;
}

$payload = json_decode((string) file_get_contents('php://input'), true) ?? [];
// Default body is JSON with "event" and "context". The timeout is 10 seconds:
// store the event and answer fast, do slow work (Nova Poshta, Checkbox) in a queue.
file_put_contents(
    sys_get_temp_dir() . '/keycrm_events.log',
    date('c') . ' ' . json_encode($payload, JSON_UNESCAPED_UNICODE) . PHP_EOL,
    FILE_APPEND | LOCK_EX
);

http_response_code(200);
echo 'ok';
