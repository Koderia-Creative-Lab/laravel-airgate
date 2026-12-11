<?php

namespace Koderia\Airgate;

use Illuminate\Support\Facades\Http;
use Koderia\Airgate\DTO\AirgatePaymentResponse;
use Throwable;

class AirgateClient
{
    protected ?string $token;
    protected string $apiUrl;
    protected string $checkoutUrl;
    protected int $timeout;

    public function __construct(array $config = [])
    {
        $this->token = $config['token'] ?? null;
        $this->apiUrl = rtrim((string) ($config['api_url'] ?? 'https://pay-api.airgate.ng'), '/');
        $this->checkoutUrl = rtrim((string) ($config['checkout_url'] ?? 'https://checkout-v2.airgate.ng/pay'), '/');
        $this->timeout = max(1, (int) ($config['timeout'] ?? 30));
    }

    public function getBaseUrl(): string
    {
        return $this->apiUrl;
    }

    /**
     * Create a payment. Airgate requires a unique Idempotency-Key for every new payment.
     */
    public function initialize(array $payload, string $idempotencyKey): AirgatePaymentResponse
    {
        if (trim($idempotencyKey) === '') {
            return AirgatePaymentResponse::failure('An Idempotency-Key is required by Airgate.');
        }

        try {
            $response = Http::timeout($this->timeout)
                ->withToken((string) $this->token)
                ->acceptJson()
                ->asJson()
                ->withHeaders(['Idempotency-Key' => $idempotencyKey])
                ->post($this->apiUrl . '/v1/payments', $payload);

            $json = $response->json();
            $body = is_array($json) ? $json : [];

            return AirgatePaymentResponse::fromResponse(
                $body,
                $response->successful(),
                $this->checkoutUrl,
                $response->status()
            );
        } catch (Throwable $e) {
            return AirgatePaymentResponse::failure($e->getMessage());
        }
    }

    /** Verify a payment by the Airgate payment ID returned at initialization. */
    public function verify(string $paymentId): AirgatePaymentResponse
    {
        try {
            $response = Http::timeout($this->timeout)
                ->withToken((string) $this->token)
                ->acceptJson()
                ->post($this->apiUrl . '/v1/payments/' . rawurlencode($paymentId) . '/verify');

            $json = $response->json();
            $body = is_array($json) ? $json : [];

            return AirgatePaymentResponse::fromResponse($body, $response->successful(), null, $response->status());
        } catch (Throwable $e) {
            return AirgatePaymentResponse::failure($e->getMessage());
        }
    }

    /** Verify a payment using the merchant reference sent during initialization. */
    public function verifyByReference(string $reference): AirgatePaymentResponse
    {
        try {
            $response = Http::timeout($this->timeout)
                ->withToken((string) $this->token)
                ->acceptJson()
                ->asJson()
                ->post($this->apiUrl . '/v1/payments/verify-by-reference', [
                    'reference' => $reference,
                ]);

            $json = $response->json();
            $body = is_array($json) ? $json : [];

            return AirgatePaymentResponse::fromResponse($body, $response->successful(), null, $response->status());
        } catch (Throwable $e) {
            return AirgatePaymentResponse::failure($e->getMessage());
        }
    }
}
