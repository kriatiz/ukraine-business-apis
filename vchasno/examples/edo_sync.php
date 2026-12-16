<?php
// Vchasno EDO API: upload a PDF and poll document changes.
// Requires the "Integration" tariff (or the one-time 30-day trial) for the company.
// Usage:
//   VCHASNO_TOKEN=... php edo_sync.php upload 2893102110_3235608644_20261216_Act_A-001.pdf
//   VCHASNO_TOKEN=... php edo_sync.php changes 2026-12-16T09:00

declare(strict_types=1);

const VCHASNO_API = 'https://edo.vchasno.ua';

function vchasno(string $method, string $path, array $query = [], array|string|null $body = null, bool $json = false): array
{
    $url = VCHASNO_API . $path . ($query ? '?' . http_build_query($query) : '');
    $headers = ['Authorization: ' . (getenv('VCHASNO_TOKEN') ?: throw new RuntimeException('VCHASNO_TOKEN is not set'))]; // no "Bearer"
    if ($json) {
        $headers[] = 'Content-Type: application/json';
        $body = json_encode($body, JSON_UNESCAPED_UNICODE);
    }
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $ch = curl_init($url);
        $opts = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
        ];
        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = $body; // array with CURLFile => multipart/form-data
        }
        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($code === 429) { // limit: 10 requests per second per company
            sleep(1 + $attempt);
            continue;
        }
        if ($raw === false || $code >= 400) {
            throw new RuntimeException("Vchasno HTTP $code: " . ($raw ?: curl_error($ch)));
        }
        return json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    }
    throw new RuntimeException('rate limit: too many retries');
}

$cmd = $argv[1] ?? 'changes';

if ($cmd === 'upload') {
    // File name "<edrpou_owner>_<edrpou_recipient>_<YYYYMMDD>_<title>_<number>.pdf" fills metadata automatically.
    $file = $argv[2] ?? throw new InvalidArgumentException('file path required');
    $res = vchasno('POST', '/api/v2/documents',
        ['first_sign_by' => 'owner', 'expected_owner_signatures' => 1, 'expected_recipient_signatures' => 1],
        ['file' => new CURLFile($file, 'application/pdf', basename($file))]
    );
    echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), PHP_EOL;
    exit;
}

// Next sync window: start of the previous run minus ~5 minutes (index delay).
$query = ['changed_from' => $argv[2] ?? '2026-12-01'];
do {
    $page = vchasno('GET', '/api/v2/documents', $query);
    foreach ($page['documents'] ?? [] as $doc) {
        // 7008 = all expected signatures are present, 7006 = rejected by the counterparty
        echo $doc['id'], ' ', $doc['status'], ' ', $doc['title'] ?? '', PHP_EOL;
    }
    $query['cursor'] = $page['next_cursor'] ?? null;
} while (!empty($query['cursor']));
