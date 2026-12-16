<?php
// monobank personal API: account list and statement for the last 7 days.
// The personal token is for your own accounts only (including FOP accounts).
// Rate limit: client-info and statement, not more than once per 60 seconds.
// Usage: MONO_PERSONAL_TOKEN=... php personal_statement.php

declare(strict_types=1);

function mono_get(string $path): array
{
    $ch = curl_init('https://api.monobank.ua' . $path);
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => ['X-Token: ' . (getenv('MONO_PERSONAL_TOKEN') ?: throw new RuntimeException('MONO_PERSONAL_TOKEN is not set'))],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
    ]);
    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($raw === false || $code >= 400) {
        throw new RuntimeException("monobank HTTP $code: " . ($raw ?: curl_error($ch)));
    }
    return json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
}

$info = mono_get('/personal/client-info');
foreach ($info['accounts'] ?? [] as $acc) {
    echo 'account: ', json_encode($acc, JSON_UNESCAPED_UNICODE), PHP_EOL;
}

sleep(61); // respect the 60-second limit before the next personal call

$to = time();
$from = $to - 7 * 86400; // max period: 31 days + 1 hour
foreach (mono_get("/personal/statement/0/$from/$to") as $item) { // "0" = default account
    // amount is in minimal currency units (kopecks)
    echo $item['time'], ' ', $item['amount'], ' ', $item['description'] ?? '', PHP_EOL;
}
