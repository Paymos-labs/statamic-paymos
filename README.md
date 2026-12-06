# Paymos Stablecoin Payments for Statamic

Official [Paymos](https://paymos.io) non-custodial stablecoin payment addon for **Statamic** (Laravel).

Accept **USDT, USDC, USD1, DAI, and gold-backed XAUT** across **13 blockchain networks** (TRON, Ethereum, Polygon, Arbitrum, Optimism, Base, BNB Smart Chain, Avalanche, Solana, TON, NEAR, Sui, Plasma) with 0% chargeback risk and HMAC-SHA256 verified webhooks.

- Website: [paymos.io](https://paymos.io)
- Documentation: [paymos.io/docs/overview](https://paymos.io/docs/overview)
- Server SDK Docs: [paymos.io/docs/server-sdks](https://paymos.io/docs/server-sdks)

## Installation

```bash
composer require paymos/statamic-paymos
php artisan vendor:publish --tag=paymos-config
```

## Configuration

Add your Paymos credentials to `.env`:

```env
PAYMOS_API_KEY=pm_live_...
PAYMOS_API_SECRET=...
PAYMOS_PROJECT_ID=...
PAYMOS_WEBHOOK_SECRET=whsec_...
```

## Usage

```php
use Paymos\StatamicPaymos\PaymosGateway;

$gateway = new PaymosGateway(
    config('paymos.api_key'),
    config('paymos.api_secret'),
    config('paymos.project_id'),
    config('paymos.webhook_secret')
);

$invoice = $gateway->createInvoice([
    'amount' => '49.50',
    'currency' => 'USDT',
    'external_order_id' => 'order-1001',
    'network' => 'TRC20',
]);
```

## License

MIT — © 2026 Paymos Labs
