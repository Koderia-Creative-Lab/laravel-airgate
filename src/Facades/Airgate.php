<?php

namespace Koderia\Airgate\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string getBaseUrl()
 * @method static \Koderia\Airgate\DTO\AirgatePaymentResponse initialize(array $payload, string $idempotencyKey)
 * @method static \Koderia\Airgate\DTO\AirgatePaymentResponse verify(string $paymentId)
 * @method static \Koderia\Airgate\DTO\AirgatePaymentResponse verifyByReference(string $reference)
 *
 * @see \Koderia\Airgate\AirgateClient
 */
class Airgate extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'airgate';
    }
}
