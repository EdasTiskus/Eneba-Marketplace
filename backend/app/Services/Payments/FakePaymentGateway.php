<?php

namespace App\Services\Payments;

use Illuminate\Support\Str;

/**
 * Simulated payment provider. No real money, no network calls.
 * Test cards (same convention as Stripe's test mode):
 *   4242 4242 4242 4242  -> success
 *   4000 0000 0000 0002  -> declined
 *   anything else        -> declined as "unsupported test card"
 */
class FakePaymentGateway implements PaymentGateway
{
    public const SUCCESS_CARD = '4242424242424242';

    public const DECLINE_CARD = '4000000000000002';

    public function charge(int $amountCents, string $currency, PaymentCard $card, string $orderId): PaymentResult
    {
        return match ($card->number) {
            self::SUCCESS_CARD => PaymentResult::success('fake_ch_'.Str::lower(Str::random(16))),
            self::DECLINE_CARD => PaymentResult::failure('card_declined'),
            default => PaymentResult::failure('unsupported_test_card'),
        };
    }
}
