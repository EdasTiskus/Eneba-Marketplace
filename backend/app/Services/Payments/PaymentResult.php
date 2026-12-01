<?php

namespace App\Services\Payments;

// Outcome of a charge. Immutable value object (like a C# record).
final readonly class PaymentResult
{
    private function __construct(
        public bool $succeeded,
        public ?string $reference,      // provider's payment id, e.g. "fake_ch_..."
        public ?string $failureReason,  // e.g. "card_declined"
    ) {}

    public static function success(string $reference): self
    {
        return new self(true, $reference, null);
    }

    public static function failure(string $reason): self
    {
        return new self(false, null, $reason);
    }
}
