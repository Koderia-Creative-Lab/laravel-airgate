<?php

namespace Koderia\Airgate\Tests;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Koderia\Airgate\AirgateClient;
use Orchestra\Testbench\TestCase;

class AirgateTest extends TestCase
{
    private AirgateClient $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = new AirgateClient([
            'token' => 'test-token',
            'api_url' => 'https://pay-api.airgate.ng',
            'checkout_url' => 'https://checkout-v2.airgate.ng/pay',
            'timeout' => 5,
        ]);
    }

    public function test_initializes_payment_with_bearer_and_idempotency_headers(): void
    {
        Http::fake([
            'https://pay-api.airgate.ng/v1/payments' => Http::response([
                'responseCode' => '00',
                'responseMessage' => 'Successful',
                'data' => [
                    'id' => 'payment-id-123',
                    'reference' => 'order-1042',
                    'amount' => 1500000,
                    'currency' => 'NGN',
                    'status' => 'created',
                    'checkout' => ['accessCode' => 'access-code-123'],
                ],
            ], 201),
        ]);

        $response = $this->client->initialize([
            'amount' => 1500000,
            'currency' => 'NGN',
            'reference' => 'order-1042',
            'checkout' => ['returnUrl' => 'https://shop.example.test/return'],
        ], 'pay-order-1042');

        $this->assertTrue($response->isSuccessful());
        $this->assertFalse($response->isPaid());
        $this->assertSame('payment-id-123', $response->id);
        $this->assertSame('order-1042', $response->reference);
        $this->assertSame(1500000, $response->amount);
        $this->assertSame('https://checkout-v2.airgate.ng/pay/access-code-123', $response->getCheckoutUrl());
        $this->assertSame(201, $response->httpStatus);

        Http::assertSent(function (Request $request): bool {
            return $request->method() === 'POST'
                && $request->url() === 'https://pay-api.airgate.ng/v1/payments'
                && $request->hasHeader('Authorization', 'Bearer test-token')
                && $request->hasHeader('Idempotency-Key', 'pay-order-1042')
                && $request->data()['reference'] === 'order-1042';
        });
    }

    public function test_rejects_an_empty_idempotency_key_without_sending_a_request(): void
    {
        $response = $this->client->initialize(['amount' => 1000], '  ');

        $this->assertFalse($response->isSuccessful());
        $this->assertFalse($response->isPaid());
        $this->assertSame('An Idempotency-Key is required by Airgate.', $response->errorMessage);
        Http::assertNothingSent();
    }

    public function test_returns_airgate_error_details_for_duplicate_reference(): void
    {
        Http::fake([
            'https://pay-api.airgate.ng/v1/payments' => Http::response([
                'responseCode' => '409',
                'responseMessage' => 'duplicate_reference',
                'errors' => [['code' => 'duplicate_reference', 'field' => 'reference']],
            ], 409),
        ]);

        $response = $this->client->initialize([
            'amount' => 1000,
            'currency' => 'NGN',
            'reference' => 'already-used',
        ], 'retry-key');

        $this->assertFalse($response->isSuccessful());
        $this->assertSame('duplicate_reference', $response->errorMessage);
        $this->assertSame(409, $response->httpStatus);
    }

    public function test_verifies_payment_by_id_and_marks_succeeded_payment_as_paid(): void
    {
        Http::fake([
            'https://pay-api.airgate.ng/v1/payments/payment-id-123/verify' => Http::response([
                'id' => 'payment-id-123',
                'reference' => 'order-1042',
                'amount' => 1500000,
                'currency' => 'NGN',
                'status' => 'succeeded',
                'method' => 'card',
            ], 200),
        ]);

        $response = $this->client->verify('payment-id-123');

        $this->assertTrue($response->isSuccessful());
        $this->assertTrue($response->isPaid());
        $this->assertSame('succeeded', $response->status);
        $this->assertSame('NGN', $response->currency);
        $this->assertSame('card', $response->method);

        Http::assertSent(fn (Request $request): bool =>
            $request->method() === 'POST'
            && $request->url() === 'https://pay-api.airgate.ng/v1/payments/payment-id-123/verify'
            && $request->hasHeader('Authorization', 'Bearer test-token')
        );
    }

    public function test_pending_payment_is_a_successful_verification_but_is_not_paid(): void
    {
        Http::fake([
            'https://pay-api.airgate.ng/v1/payments/payment-id-123/verify' => Http::response([
                'id' => 'payment-id-123',
                'reference' => 'order-1042',
                'amount' => 1500000,
                'currency' => 'NGN',
                'status' => 'pending',
            ], 200),
        ]);

        $response = $this->client->verify('payment-id-123');

        $this->assertTrue($response->isSuccessful());
        $this->assertFalse($response->isPaid());
        $this->assertFalse($response->failed());
        $this->assertSame('pending', $response->status);
    }

    public function test_verifies_payment_by_reference(): void
    {
        Http::fake([
            'https://pay-api.airgate.ng/v1/payments/verify-by-reference' => Http::response([
                'data' => [
                    'id' => 'payment-id-456',
                    'reference' => 'order-2048',
                    'amount' => 4200,
                    'currency' => 'NGN',
                    'status' => 'succeeded',
                ],
            ], 200),
        ]);

        $response = $this->client->verifyByReference('order-2048');

        $this->assertTrue($response->isSuccessful());
        $this->assertTrue($response->isPaid());
        $this->assertSame('payment-id-456', $response->id);

        Http::assertSent(fn (Request $request): bool =>
            $request->method() === 'POST'
            && $request->url() === 'https://pay-api.airgate.ng/v1/payments/verify-by-reference'
            && $request->data() === ['reference' => 'order-2048']
        );
    }

    public function test_reports_non_successful_http_response(): void
    {
        Http::fake([
            'https://pay-api.airgate.ng/v1/payments/payment-id-123/verify' => Http::response([
                'responseMessage' => 'not_found',
            ], 404),
        ]);

        $response = $this->client->verify('payment-id-123');

        $this->assertFalse($response->isSuccessful());
        $this->assertFalse($response->isPaid());
        $this->assertSame(404, $response->httpStatus);
        $this->assertSame('not_found', $response->errorMessage);
    }
}
