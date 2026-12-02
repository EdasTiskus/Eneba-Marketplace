<?php

namespace App\Services\Payments;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Stripe in TEST MODE (a second PaymentGateway next to the fake one).
 * Chosen in AppServiceProvider only with a test key (sk_test_/rk_test_),
 * so this demo can never charge real money.
 *
 * One call creates AND confirms a PaymentIntent (Stripe's "one payment"
 * object). Laravel's HTTP client instead of the Stripe SDK: one REST call
 * doesn't justify another dependency.
 *
 * Card numbers: our checkout form sends the card to OUR server. Stripe
 * rejects raw card numbers by default (that would put us in PCI scope), so
 * the published test cards are mapped to Stripe's test payment methods.
 * A real integration uses Stripe Elements: the card goes from the browser
 * straight to Stripe, and our server only sees a payment method id.
 */
class StripePaymentGateway implements PaymentGateway
{
    private const API = 'https://api.stripe.com/v1/payment_intents';

    /** Our test cards => Stripe's test PaymentMethods (stripe.com/docs/testing). */
    private const TEST_PAYMENT_METHODS = [
        FakePaymentGateway::SUCCESS_CARD => 'pm_card_visa',
        FakePaymentGateway::DECLINE_CARD => 'pm_card_chargeDeclined',
    ];

    public function __construct(private readonly string $secretKey) {}

    public function charge(int $amountCents, string $currency, PaymentCard $card, string $orderId): PaymentResult
    {
        $paymentMethod = self::TEST_PAYMENT_METHODS[$card->number] ?? null;
        if ($paymentMethod === null) {
            return PaymentResult::failure('unsupported_test_card');   // same rule as the fake gateway
        }

        try {
            $response = Http::withToken($this->secretKey)
                ->asForm()   // Stripe's API takes form-encoded bodies, not JSON
                // Same order => same key: if a timeout makes us retry, Stripe
                // returns the first result instead of charging again.
                ->withHeaders(['Idempotency-Key' => "order-{$orderId}"])
                ->timeout(15)
                ->post(self::API, [
                    'amount' => $amountCents,                  // integer cents, like our DB
                    'currency' => strtolower($currency),
                    'payment_method' => $paymentMethod,
                    'confirm' => 'true',                       // create + charge in one call
                    'automatic_payment_methods' => ['enabled' => 'true', 'allow_redirects' => 'never'],
                    'description' => "Eneba Marketplace demo order {$orderId}",
                    'metadata' => ['order_id' => $orderId],
                ]);
        } catch (ConnectionException $e) {
            throw new PaymentProviderException('Could not reach Stripe.', previous: $e);
        }

        if ($response->successful()) {
            return $response->json('status') === 'succeeded'
                ? PaymentResult::success($response->json('id'))       // pi_... reference
                : PaymentResult::failure('authentication_required');  // e.g. 3-D Secure, not supported here
        }

        // 402 = the card was declined: an expected outcome, not an error.
        if ($response->status() === 402 && $response->json('error.type') === 'card_error') {
            return PaymentResult::failure($response->json('error.decline_code') ?? $response->json('error.code') ?? 'card_declined');
        }

        // Anything else (bad key, Stripe outage, idempotency conflict): we
        // don't know the card was charged correctly, so stop with an error;
        // the order stays pending and the user can simply retry.
        throw new PaymentProviderException('Stripe returned HTTP '.$response->status().': '.($response->json('error.code') ?? 'unknown'));
    }
}
