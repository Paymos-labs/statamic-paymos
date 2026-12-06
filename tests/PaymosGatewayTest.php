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

$captured = [];
$gw = new PaymosGateway(
    'pm_test_key',
    'pm_test_secret',
    'proj_statamic_1',
    'whsec_statamic_test',
    'https://api.paymos.io',
    function (string $method, string $url, array $headers, string $body) use (&$captured): array {
        $captured = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => json_decode($body, true)];
        return [
            'invoice_id' => 'inv_st_123',
            'payment_url' => 'https://checkout.paymos.io/inv_st_123',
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
assertTrue($inv['payment_url'] === 'https://checkout.paymos.io/inv_st_123', 'returns canonical payment_url');
assertTrue(($captured['body']['network'] ?? '') === 'BASE', 'normalizes network to BASE');

$ts = time();
$raw = json_encode(['event_id' => 'evt_st_1', 'event_type' => 'invoice.paid']);
$sig = hash_hmac('sha256', "{$ts}.{$raw}", 'whsec_statamic_test');
$hdr = "t={$ts},v1={$sig}";
assertTrue($gw->verifyWebhookSignature($raw, $hdr, 300, $ts), 'verifies valid X-Webhook-Signature');
assertTrue(!$gw->verifyWebhookSignature($raw . 'x', $hdr, 300, $ts), 'rejects tampered body');
assertTrue(!$gw->verifyWebhookSignature($raw, $hdr, 300, $ts + 600), 'rejects stale timestamp');

echo "\nResults: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
