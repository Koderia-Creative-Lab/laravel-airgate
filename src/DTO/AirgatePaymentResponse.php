<?php

namespace Koderia\Airgate\DTO;

class AirgatePaymentResponse
{
    public function __construct(
        public readonly bool $successful,
        public readonly bool $paid,
        public readonly ?string $id = null,
        public readonly ?string $reference = null,
        public readonly ?int $amount = null,
        public readonly ?string $currency = null,
        public readonly ?string $status = null,
        public readonly ?string $accessCode = null,
        public readonly ?string $checkoutUrl = null,
        public readonly ?string $method = null,
        public readonly ?string $attemptStatus = null,
        public readonly array $payment = [],
        public readonly array $rawResponse = [],
        public readonly ?string $errorMessage = null,
        public readonly ?int $httpStatus = null,
    ) {}

    public static function fromResponse(array $response, bool $httpSuccessful, ?string $checkoutBaseUrl = null, ?int $httpStatus = null): self
    {
        $payment = isset($response['data']) && is_array($response['data'])
            ? $response['data']
            : $response;

        $checkout = isset($payment['checkout']) && is_array($payment['checkout'])
            ? $payment['checkout']
            : [];
        $accessCode = isset($checkout['accessCode']) ? (string) $checkout['accessCode'] : null;
        $checkoutUrl = $accessCode !== null && $checkoutBaseUrl !== null
            ? rtrim($checkoutBaseUrl, '/') . '/' . rawurlencode($accessCode)
            : null;
        $status = isset($payment['status']) ? (string) $payment['status'] : null;
        $envelopeSuccessful = !isset($response['responseCode']) || $response['responseCode'] === '00';
        $successful = $httpSuccessful && $envelopeSuccessful;
        $errorMessage = $successful
            ? null
            : self::extractError($response, $httpStatus);

        return new self(
            successful: $successful,
            paid: $successful && strtolower((string) $status) === 'succeeded',
            id: isset($payment['id']) ? (string) $payment['id'] : null,
            reference: isset($payment['reference']) ? (string) $payment['reference'] : null,
            amount: isset($payment['amount']) && is_numeric($payment['amount']) ? (int) $payment['amount'] : null,
            currency: isset($payment['currency']) ? (string) $payment['currency'] : null,
            status: $status,
            accessCode: $accessCode,
            checkoutUrl: $checkoutUrl,
            method: isset($payment['method']) ? (string) $payment['method'] : null,
            attemptStatus: isset($payment['attemptStatus']) ? (string) $payment['attemptStatus'] : null,
            payment: $payment,
            rawResponse: $response,
            errorMessage: $errorMessage,
            httpStatus: $httpStatus,
        );
    }

    public static function failure(string $message, array $rawResponse = [], ?int $httpStatus = null): self
    {
        return new self(
            successful: false,
            paid: false,
            rawResponse: $rawResponse,
            errorMessage: $message,
            httpStatus: $httpStatus,
        );
    }

    private static function extractError(array $response, ?int $httpStatus): string
    {
        if (isset($response['responseMessage']) && is_string($response['responseMessage'])) {
            return $response['responseMessage'];
        }

        if (isset($response['message']) && is_string($response['message'])) {
            return $response['message'];
        }

        if (isset($response['errors']) && is_array($response['errors']) && $response['errors'] !== []) {
            return json_encode($response['errors'], JSON_UNESCAPED_SLASHES) ?: 'Airgate request failed.';
        }

        return $httpStatus !== null
            ? "Airgate request failed with HTTP status {$httpStatus}."
            : 'Airgate request failed.';
    }

    public function isSuccessful(): bool
    {
        return $this->successful;
    }

    public function isPaid(): bool
    {
        return $this->paid;
    }

    public function failed(): bool
    {
        return !$this->successful;
    }

    public function getCheckoutUrl(): ?string
    {
        return $this->checkoutUrl;
    }

    public function toArray(): array
    {
        return [
            'successful' => $this->successful,
            'paid' => $this->paid,
            'id' => $this->id,
            'reference' => $this->reference,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'status' => $this->status,
            'access_code' => $this->accessCode,
            'checkout_url' => $this->checkoutUrl,
            'method' => $this->method,
            'attempt_status' => $this->attemptStatus,
            'payment' => $this->payment,
            'error_message' => $this->errorMessage,
            'http_status' => $this->httpStatus,
            'raw_response' => $this->rawResponse,
        ];
    }
}
