<?php

namespace App\Services\Payments;

/**
 * Card details for ONE charge. Never stored, never logged.
 * (A real integration would use the provider's hosted form, e.g. Stripe
 * Elements, so card numbers never reach our server at all.)
 */
final readonly class PaymentCard
{
    public function __construct(
        public string $number,        // digits only
        public int $expiryMonth,
        public int $expiryYear,
        public string $cvc,
    ) {}

    public function last4(): string
    {
        return substr($this->number, -4);
    }
}
