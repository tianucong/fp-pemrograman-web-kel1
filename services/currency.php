<?php
const SUPPORTED_CURRENCIES = ['USD', 'EUR', 'SGD', 'JPY', 'MYR'];
const RATE_TTL_SECONDS     = 12 * 3600;   // cache 12 jam

function getExchangeRates(PDO $pdo): array
{
    $rows = $pdo->query(
        'SELECT currency, rate_to_idr, TIMESTAMPDIFF(SECOND, fetched_at, NOW()) AS age
         FROM exchange_rates'
    )->fetchAll(PDO::FETCH_ASSOC);

    $cached = [];
    $fresh  = count($rows) >= count(SUPPORTED_CURRENCIES);
    foreach ($rows as $r) {
        $cached[$r['currency']] = (float) $r['rate_to_idr'];
        if ((int) $r['age'] > RATE_TTL_SECONDS) $fresh = false;
    }
    if ($fresh) return $cached;

    $live = fetchRatesFromApi();
    if ($live === null) return $cached;           // fallback: cache lama (bisa kosong)

    $stmt = $pdo->prepare(
        'INSERT INTO exchange_rates (currency, rate_to_idr, fetched_at)
         VALUES (?, ?, NOW())
         ON DUPLICATE KEY UPDATE rate_to_idr = VALUES(rate_to_idr), fetched_at = VALUES(fetched_at)'
    );
    foreach ($live as $code => $rate) {
        $stmt->execute([$code, $rate]);
    }
    return $live;
}

function fetchRatesFromApi(): ?array
{
    $others = array_diff(SUPPORTED_CURRENCIES, ['USD']);
    $url = 'https://api.frankfurter.dev/v1/latest?base=USD&symbols=IDR,' . implode(',', $others);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_FOLLOWLOCATION => true,
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body === false || $code !== 200) return null;

    $json = json_decode($body, true);
    $r = $json['rates'] ?? null;
    if (!is_array($r) || empty($r['IDR'])) return null;

    $result = ['USD' => (float) $r['IDR']];
    foreach ($others as $c) {
        if (!empty($r[$c]) && $r[$c] > 0) {
            $result[$c] = (float) $r['IDR'] / (float) $r[$c];
        }
    }
    return $result;
}

function convertFromIdr(int $idr, string $currency, array $rates): ?float
{
    if (empty($rates[$currency]) || $rates[$currency] <= 0) return null;
    return $idr / $rates[$currency];
}

function formatForeign(float $amount, string $currency): string
{
    $decimals = $currency === 'JPY' ? 0 : 2;
    return $currency . ' ' . number_format($amount, $decimals, '.', ',');
}