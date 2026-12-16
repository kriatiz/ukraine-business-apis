<?php
// Nova Poshta API: list warehouses (branches and parcel lockers) in a city.
// Usage: NP_API_KEY=... php warehouses.php "Одеса"

declare(strict_types=1);

const NP_API_URL = 'https://api.novaposhta.ua/v2.0/json/';

function np_call(string $model, string $method, array $props): array
{
    $payload = [
        'apiKey' => getenv('NP_API_KEY') ?: throw new RuntimeException('NP_API_KEY is not set'),
        'modelName' => $model,
        'calledMethod' => $method,
        'methodProperties' => $props,
    ];
    $ch = curl_init(NP_API_URL);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
    ]);
    $raw = curl_exec($ch);
    if ($raw === false) {
        throw new RuntimeException('cURL error: ' . curl_error($ch));
    }
    $body = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    // The API answers HTTP 200 even on errors: always check "success" and "errors".
    if (empty($body['success'])) {
        throw new RuntimeException('Nova Poshta error: ' . json_encode($body['errors'] ?? [], JSON_UNESCAPED_UNICODE));
    }
    return $body['data'] ?? [];
}

$city = $argv[1] ?? 'Одеса';
// Response field names are listed in the official docs (developers.novaposhta.ua).
foreach (np_call('AddressGeneral', 'getWarehouses', ['CityName' => $city, 'Limit' => '50']) as $row) {
    echo json_encode($row, JSON_UNESCAPED_UNICODE), PHP_EOL;
}
