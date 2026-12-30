<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/PaymosGateway.php';

use Paymos\StatamicPaymos\PaymosGateway;

$passed = 0;
$failed = 0;

function assertTrue(bool $cond, string $name): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  PASS: {$name}\n";
    } else {
        $failed++;
        echo "  FAIL: {$name}\n";
    }
}

assertTrue(PaymosGateway::formatAmount('19.90') === '19.9', 'formats decimal amount');
assertTrue(PaymosGateway::formatAmount('0050.00') === '50', 'strips zeros');

// Canonical Paymos SDK conformance vectors (plugins/sdk-conformance/contract.json)
assertTrue(
    PaymosGateway::authorizationHeader(
        'pk_test_key',
        'sk_test_secret',
        '1700000000',
        'POST',
        '/v1/invoices',
        '',
        '{"amount":"10.00"}'
    ) === 'HMAC-SHA256 pk_test_key:AS+pbf8GlSGee9Oh5XhpasBpXB488AGEoqjDMx+dwak=',
    'matches canonical post_signing vector'
);
assertTrue(
    PaymosGateway::authorizationHeader(
        'pk_test_key',
        'sk_test_secret',
        '1700000000',
        'POST',
        '/v1/invoices/inv_74BPZFhr9qy9Uz2fbRkdJX/cancel',
        '',
        ''
    ) === 'HMAC-SHA256 pk_test_key:3vOr/bIyVDPQWapX33E1H5tdzAseP+orHIX0q/HNuR8=',
    'matches canonical post_empty_body_signing vector'
);
assertTrue(
    PaymosGateway::authorizationHeader(
        'pk_test_key',
        'sk_test_secret',
        '1700000000',
        'GET',
        '/v1/invoices',
        '?limit=50&project_id=prj%2Fa&status=paid&status=paid_over',
        ''
    ) === 'HMAC-SHA256 pk_test_key:O8M5GGSzzJAgj5w1jDViIWS4njJvohvnZi7+twuG+e0=',
    'matches canonical get_query_signing vector'
);

$captured = [];
$gw = new PaymosGateway(
    'pk_test_key',
    'sk_test_secret',
    'prj_statamic_1',
    'whsec_test_secret',
    'https://api.paymos.io',
    function (string $method, string $url, array $headers, string $body) use (&$captured): array {
        $captured = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => json_decode($body, true)];
        return [
            'invoice_id' => 'inv_st_123',
            'payment_url' => 'https://pay.paymos.io/i/inv_st_123',
            'status' => 'awaiting_client',
        ];
    }
);

$inv = $gw->createInvoice([
    'amount' => '19.90',
    'currency' => 'usdc',
    'external_order_id' => 'st-order-1',
    'network' => 'base',
]);
assertTrue($inv['invoice_id'] === 'inv_st_123', 'returns canonical invoice_id');
assertTrue($inv['payment_url'] === 'https://pay.paymos.io/i/inv_st_123', 'returns canonical payment_url');
assertTrue(($captured['body']['network'] ?? '') === 'BASE', 'normalizes network to BASE');
assertTrue(str_starts_with($captured['headers']['Authorization'] ?? '', 'HMAC-SHA256 pk_test_key:'), 'sends HMAC-SHA256 Authorization header');
assertTrue(ctype_digit((string) ($captured['headers']['X-Request-Timestamp'] ?? '')), 'sends X-Request-Timestamp header');

$vecBody = '{"event_id":"evt_123","event_type":"invoice.paid","version":1,"occurred_at":1700000000,"data":{"invoice_id":"inv_123"}}';
$vecHdr = 't=1700000000,v1=ffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffff,v1=8f62822925c2d12af1b822edcc1e9392ce064c20d003cbbc11f131485348005b';
assertTrue($gw->verifyWebhookSignature($vecBody, $vecHdr, 300, 1700000000), 'matches canonical dual-v1 webhook vector');
assertTrue(!$gw->verifyWebhookSignature($vecBody . 'x', $vecHdr, 300, 1700000000), 'rejects tampered body');
assertTrue(!$gw->verifyWebhookSignature($vecBody, $vecHdr, 300, 1700000600), 'rejects stale timestamp');

// R10-A4-11: Explicit 5-asset crypto list & omit network on fiat invoices
assertTrue(PaymosGateway::SUPPORTED_ASSETS === ['USDT', 'USDC', 'USD1', 'DAI', 'XAUT'], 'defines canonical 5 crypto assets');
$gw->createInvoice([
    'amount' => '49.00',
    'currency' => 'USD',
    'external_order_id' => 'st-order-fiat-usd',
    'network' => 'TRC20',
]);
assertTrue(!array_key_exists('network', $captured['body']), 'omits network on fiat USD invoice');

$gw->createInvoice([
    'amount' => '25.00',
    'currency' => 'EUR',
    'external_order_id' => 'st-order-fiat-eur',
    'network' => 'POLYGON',
]);
assertTrue(!array_key_exists('network', $captured['body']), 'omits network on fiat EUR invoice');

foreach (PaymosGateway::SUPPORTED_ASSETS as $cryptoAsset) {
    $gw->createInvoice([
        'amount' => '15.00',
        'currency' => $cryptoAsset,
        'external_order_id' => 'st-order-' . strtolower($cryptoAsset),
        'network' => 'ERC20',
    ]);
    assertTrue(($captured['body']['network'] ?? null) === 'ERC20', "preserves network for crypto asset {$cryptoAsset}");
}

// R10-A4-11: Root baseUrl validation (pre-trim path, redundant slashes, percent-encoding, userinfo, query, fragment)
$rootSlashGw = new PaymosGateway('pk_test_key', 'sk_test_secret', 'prj_statamic_1', 'whsec_test_secret', 'https://api.paymos.io/');
assertTrue($rootSlashGw instanceof PaymosGateway, 'accepts single trailing slash root baseUrl');
foreach ([
    'non-root path /proxy' => 'https://api.paymos.io/proxy',
    'redundant trailing slashes ///' => 'https://api.paymos.io///',
    'double slash //' => 'https://api.paymos.io//',
    'percent-encoded authority' => 'https://api.paymos.io%2f',
    'userinfo' => 'https://user:pass@api.paymos.io',
    'query string' => 'https://api.paymos.io?a=1',
    'fragment' => 'https://api.paymos.io#frag',
    'localhost' => 'https://localhost',
    'metadata IP' => 'https://169.254.169.254',
    'cleartext http' => 'http://api.paymos.io',
] as $urlLabel => $badBaseUrl) {
    $rejected = false;
    try {
        new PaymosGateway('pk_test_key', 'sk_test_secret', 'prj_statamic_1', 'whsec_test_secret', $badBaseUrl);
    } catch (InvalidArgumentException) {
        $rejected = true;
    }
    assertTrue($rejected, "rejects invalid baseUrl ({$urlLabel})");
}

// R10-A4-07: Constructor apiKey vs whsec_* prefix parity
foreach ([
    'pk_live_* with whsec_test_*' => ['pk_live_key', 'whsec_test_secret'],
    'rk_live_* with whsec_test_*' => ['rk_live_key', 'whsec_test_secret'],
    'pk_test_* with whsec_live_*' => ['pk_test_key', 'whsec_live_secret'],
    'rk_test_* with whsec_live_*' => ['rk_test_key', 'whsec_live_secret'],
] as $pairLabel => [$k, $s]) {
    $rejected = false;
    try {
        new PaymosGateway($k, 'sk_secret', 'prj_statamic_1', $s);
    } catch (InvalidArgumentException $e) {
        $rejected = str_contains($e->getMessage(), 'environment_mismatch');
    }
    assertTrue($rejected, "constructor rejects conflicting {$pairLabel}");
}

// R10-A4-07: parseWebhookEvent enforces strict boolean data.is_test === expectedIsTest (code 403 environment_mismatch)
$signWh = static fn (string $body, string $secret, int $ts = 1700000000): string =>
    't=' . $ts . ',v1=' . hash_hmac('sha256', "{$ts}.{$body}", $secret);

$liveGw = new PaymosGateway('pk_live_key', 'sk_live_secret', 'prj_statamic_live', 'whsec_live_secret');
$livePayload = '{"event_id":"evt_live_1","event_type":"invoice.paid","version":1,"occurred_at":1700000000,"data":{"invoice_id":"inv_1","is_test":false}}';
$parsedLive = $liveGw->parseWebhookEvent($livePayload, $signWh($livePayload, 'whsec_live_secret'), 300, 1700000000);
assertTrue(($parsedLive['event_id'] ?? '') === 'evt_live_1', 'parseWebhookEvent accepts matching live event (is_test=false)');

$sandboxPayload = '{"event_id":"evt_sbx_1","event_type":"invoice.paid","version":1,"occurred_at":1700000000,"data":{"invoice_id":"inv_2","is_test":true}}';
$parsedSbx = $gw->parseWebhookEvent($sandboxPayload, $signWh($sandboxPayload, 'whsec_test_secret'), 300, 1700000000);
assertTrue(($parsedSbx['event_id'] ?? '') === 'evt_sbx_1', 'parseWebhookEvent accepts matching sandbox event (is_test=true)');

foreach ([
    'sandbox true on live gateway' => $sandboxPayload,
    'missing is_test on live gateway' => $vecBody,
    'string "false" on live gateway' => '{"event_id":"evt_s1","event_type":"invoice.paid","version":1,"occurred_at":1700000000,"data":{"invoice_id":"inv_1","is_test":"false"}}',
    'integer 0 on live gateway' => '{"event_id":"evt_s2","event_type":"invoice.paid","version":1,"occurred_at":1700000000,"data":{"invoice_id":"inv_1","is_test":0}}',
    'null is_test on live gateway' => '{"event_id":"evt_s3","event_type":"invoice.paid","version":1,"occurred_at":1700000000,"data":{"invoice_id":"inv_1","is_test":null}}',
] as $caseLabel => $badBody) {
    $threw403 = false;
    try {
        $liveGw->parseWebhookEvent($badBody, $signWh($badBody, 'whsec_live_secret'), 300, 1700000000);
    } catch (RuntimeException $e) {
        $threw403 = $e->getCode() === 403 && str_contains($e->getMessage(), 'environment_mismatch');
    }
    assertTrue($threw403, "parseWebhookEvent rejects {$caseLabel} with code 403 environment_mismatch");
}

// Invalid signature throws 401; malformed JSON throws 400
$threw401 = false;
try {
    $liveGw->parseWebhookEvent($livePayload, 't=1700000000,v1=' . str_repeat('0', 64), 300, 1700000000);
} catch (RuntimeException $e) {
    $threw401 = $e->getCode() === 401;
}
assertTrue($threw401, 'parseWebhookEvent rejects invalid signature with code 401');

$threw400 = false;
try {
    $liveGw->parseWebhookEvent('[1,2,3]', $signWh('[1,2,3]', 'whsec_live_secret'), 300, 1700000000);
} catch (RuntimeException $e) {
    $threw400 = $e->getCode() === 400;
}
assertTrue($threw400, 'parseWebhookEvent rejects non-object JSON list with code 400');

echo "\nResults: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
