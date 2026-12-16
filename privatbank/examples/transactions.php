<?php
// PrivatBank (Pryvat24 for business) API: account transactions for a date range, with paging.
// Usage: PRIVAT_TOKEN=... php transactions.php 01-12-2026 [16-12-2026] [UA...account]

declare(strict_types=1);

function privat_get(string $path, array $query): array
{
    $ch = curl_init('https://acp.privatbank.ua' . $path . '?' . http_build_query($query));
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => [
            'User-Agent: ' . (getenv('PRIVAT_APP_NAME') ?: 'my-crm'), // required: client application name
            'token: ' . (getenv('PRIVAT_TOKEN') ?: throw new RuntimeException('PRIVAT_TOKEN is not set')),
            'Content-Type: application/json;charset=utf8',
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_2, // TLS 1.0 and 1.1 are not supported
    ]);
    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($raw === false || $code >= 400) {
        throw new RuntimeException("PrivatBank HTTP $code: " . ($raw ?: curl_error($ch)));
    }
    $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    if (($data['status'] ?? '') !== 'SUCCESS') {
        throw new RuntimeException('PrivatBank error: ' . $raw);
    }
    return $data;
}

$query = ['startDate' => $argv[1] ?? '01-12-2026', 'limit' => 100]; // DD-MM-YYYY; default limit 20, max 500
if (!empty($argv[2])) {
    $query['endDate'] = $argv[2];
}
if (!empty($argv[3])) {
    $query['acc'] = $argv[3]; // without acc, all active accounts are returned
}

do {
    $page = privat_get('/api/statements/transactions', $query);
    foreach ($page['transactions'] ?? [] as $t) {
        // TRANTYPE: C = credit (incoming), D = debit. REF + REFN identify a payment uniquely.
        echo ($t['DATE_TIME_DAT_OD_TIM_P'] ?? ''), ' ', ($t['TRANTYPE'] ?? ''), ' ', ($t['SUM'] ?? ''), ' ',
            ($t['CCY'] ?? ''), ' ', ($t['OSND'] ?? ''), PHP_EOL;
    }
    $more = !empty($page['exist_next_page']);
    if ($more) {
        $query['followId'] = $page['next_page_id'];
        sleep(1); // the bank recommends not more than 1 request per second
    }
} while ($more);
