# Paymos Crypto Payments for Statamic

Official [Paymos](https://paymos.io) crypto payment gateway addon for **Statamic** (Laravel).

Accept 4 stablecoins (**USDT, USDC, USD1, DAI**) and **gold-backed XAUT** across **13 mainnet networks** for deposits (11 networks for withdrawals; NEAR and Sui are deposit-only) into a unified merchant balance per asset, with no forced conversion, no rolling reserves, and HMAC-SHA256 signed requests and webhooks.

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
PAYMOS_API_KEY=pk_live_...
PAYMOS_API_SECRET=...
PAYMOS_PROJECT_ID=prj_...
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
