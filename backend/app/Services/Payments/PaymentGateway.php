<?php

namespace App\Services\Payments;

/**
 * Abstraction over a payment provider (like an interface in C#/Java).
 * CheckoutService depends on this interface only; which implementation is
 * used is decided in AppServiceProvider (dependency injection).
 *
 * Today: FakePaymentGateway (test cards). Later: a StripePaymentGateway in
 * test mode can be added without touching the checkout logic.
 */
interface PaymentGateway
{
    /**
     * Charge an amount. Must never throw for a normal decline: return a
     * failed PaymentResult instead (a decline is an expected outcome).
     */
    public function charge(int $amountCents, string $currency, PaymentCard $card, string $orderId): PaymentResult;
}
