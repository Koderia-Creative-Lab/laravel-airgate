# Laravel Airgate

A Laravel client for creating Airgate hosted-checkout payments and verifying payments by payment ID or merchant reference.

## Installation

```bash
composer require koderia-creative-lab/laravel-airgate
php artisan vendor:publish --tag=airgate-config
```

The service provider and `Airgate` facade are discovered by Laravel automatically.

## Configuration

```env
AIRGATE_TOKEN=your_bearer_token
AIRGATE_API_URL=https://pay-api.airgate.ng
AIRGATE_CHECKOUT_URL=https://checkout-v2.airgate.ng/pay
AIRGATE_TIMEOUT=30
```

The token is sent as `Authorization: Bearer <token>`. Configure a credential with `collections.payments.create` for creating payments and `collections.payments.read` for verification.

## Initialize a payment

Airgate requires a unique `Idempotency-Key` for the create request. Reuse the same key only when retrying the same request body.

```php
use Koderia\Airgate\Facades\Airgate;

$response = Airgate::initialize([
    'amount' => 1500000, // kobo
    'currency' => 'NGN',
    'reference' => 'order-1042',
    'customer' => [
        'email' => 'ada.obi@example.com',
        'name' => 'Ada Obi',
        'phone' => '+2348030000000',
    ],
    'checkout' => [
        'returnUrl' => 'https://shop.example.com/orders/1042/return',
    ],
    'metadata' => [
        ['name' => 'orderId', 'value' => '1042'],
    ],
], 'pay-order-1042');

if ($response->isSuccessful()) {
    // Persist $response->id and $response->reference against your order.
    return redirect($response->getCheckoutUrl());
}

throw new RuntimeException($response->errorMessage ?? 'Payment could not be created.');
```

The checkout URL is composed from the configured checkout base URL and the returned `data.checkout.accessCode`. The access code is available only in the initialization response.

## Verify a payment

Use the payment ID or the merchant reference you stored for the order. A payment is paid only when its status is `succeeded`; `created`, `pending`, and `held` should remain unpaid. Compare the returned amount, currency, and ID/reference with the order before giving value.

```php
$verification = Airgate::verify($paymentId);
// Or: Airgate::verifyByReference('order-1042');

if ($verification->isSuccessful() && $verification->isPaid()) {
    // Also check amount, currency, and id/reference against your order.
}
```

A payment can move from `failed` or `abandoned` to `succeeded` after a late bank transfer. Check its latest state before permanently closing an order.

## Testing

```bash
composer install
vendor/bin/phpunit
```

## API surface implemented

- `POST /v1/payments` with `Authorization`, JSON content type, and required `Idempotency-Key`.
- `POST /v1/payments/{id}/verify`.
- `POST /v1/payments/verify-by-reference` with `{ "reference": "..." }`.

Payment fields are passed through as provided by Airgate, including optional `checkout`, `metadata`, split, and payment-method fields. The client does not invent defaults for those fields.
