<?php

namespace Tests\Feature\Checkout;

use App\Models\Order;
use App\Models\ProductKey;
use App\Services\Payments\FakePaymentGateway;
use App\Services\Payments\PaymentCard;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\StripePaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Stripe test mode, without calling Stripe: Http::fake() intercepts Laravel's
 * HTTP client and returns canned Stripe responses (like a mocked HttpClient
 * in C#). So these tests need no Stripe account and no network.
 */
class StripePaymentGatewayTest extends TestCase
{
    use CheckoutTestHelpers;
    use RefreshDatabase;

    private const TEST_KEY = 'sk_test_fake_key_for_tests';

    public function test_a_successful_charge_creates_a_confirmed_payment_intent(): void
    {
        Http::fake(['api.stripe.com/*' => Http::response(['id' => 'pi_123', 'status' => 'succeeded'])]);

        $result = $this->gateway()->charge(1999, 'EUR', $this->card(FakePaymentGateway::SUCCESS_CARD), 'order-uuid');

        $this->assertTrue($result->succeeded);
        $this->assertSame('pi_123', $result->reference);

        /** @var Request $r */
        [$r] = Http::recorded()->first();
        $this->assertSame('https://api.stripe.com/v1/payment_intents', $r->url());
        $this->assertSame('POST', $r->method());
        $this->assertSame(['Bearer '.self::TEST_KEY], $r->header('Authorization'));
        $this->assertSame(['order-order-uuid'], $r->header('Idempotency-Key'));   // retry-safe: one charge per order
        $this->assertEquals(1999, $r['amount']);                                   // integer cents from our DB
        $this->assertSame('eur', $r['currency']);
        $this->assertSame('pm_card_visa', $r['payment_method']);                   // test card mapped...
        $this->assertStringNotContainsString(FakePaymentGateway::SUCCESS_CARD, $r->body());   // ...number never sent
        $this->assertSame('true', $r['confirm']);
    }

    public function test_a_decline_is_a_normal_failed_result(): void
    {
        Http::fake(['api.stripe.com/*' => Http::response(
            ['error' => ['type' => 'card_error', 'code' => 'card_declined', 'decline_code' => 'generic_decline']],
            402,
        )]);

        $result = $this->gateway()->charge(1999, 'EUR', $this->card(FakePaymentGateway::DECLINE_CARD), 'order-uuid');

        $this->assertFalse($result->succeeded);
        $this->assertSame('generic_decline', $result->failureReason);
        Http::assertSent(fn (Request $r) => $r['payment_method'] === 'pm_card_chargeDeclined');
    }

    public function test_an_unknown_card_is_declined_without_calling_stripe(): void
    {
        Http::fake();

        $result = $this->gateway()->charge(1999, 'EUR', $this->card('5555555555554444'), 'order-uuid');

        $this->assertSame('unsupported_test_card', $result->failureReason);
        Http::assertNothingSent();
    }

    public function test_a_stripe_outage_keeps_the_order_pending_and_its_keys_reserved(): void
    {
        $this->app->instance(PaymentGateway::class, $this->gateway());
        // First call: Stripe outage. Second call: Stripe is back.
        Http::fakeSequence('api.stripe.com/*')
            ->push(['error' => ['type' => 'api_error']], 500)
            ->push(['id' => 'pi_ok', 'status' => 'succeeded']);
        Sanctum::actingAs($this->buyer());
        $offer = $this->offerWithKeys(price: 1500, keys: 2);
        $orderId = $this->placeOrder([[$offer, 1]])->json('data.id');

        $this->postJson("/api/orders/{$orderId}/pay", self::SUCCESS_CARD)
            ->assertStatus(503)
            ->assertJsonPath('code', 'payment_provider_unavailable');

        // Nothing changed: the user can retry the same order.
        $this->assertSame('pending', Order::find($orderId)->status->value);
        $this->assertSame(['reserved', 'available'], $this->keyStatuses($offer));

        // Stripe is back: the retry pays the same order.
        $this->postJson("/api/orders/{$orderId}/pay", self::SUCCESS_CARD)
            ->assertOk()->assertJsonPath('data.status', 'paid');
        $this->assertSame(1, ProductKey::where('status', 'sold')->count());
    }

    public function test_stripe_is_only_used_with_a_test_key(): void
    {
        config(['services.payments.gateway' => 'stripe', 'services.stripe.secret' => self::TEST_KEY]);
        $this->assertInstanceOf(StripePaymentGateway::class, app(PaymentGateway::class));

        // A live key must never be used by this demo: fall back to the fake gateway.
        config(['services.stripe.secret' => 'sk_live_something']);
        $this->assertInstanceOf(FakePaymentGateway::class, app(PaymentGateway::class));

        config(['services.stripe.secret' => null]);
        $this->assertInstanceOf(FakePaymentGateway::class, app(PaymentGateway::class));

        config(['services.payments.gateway' => 'fake', 'services.stripe.secret' => self::TEST_KEY]);
        $this->assertInstanceOf(FakePaymentGateway::class, app(PaymentGateway::class));
        $this->getJson('/api/health')->assertJsonPath('payment_gateway', 'fake');
    }

    private function gateway(): StripePaymentGateway
    {
        return new StripePaymentGateway(self::TEST_KEY);
    }

    private function card(string $number): PaymentCard
    {
        return new PaymentCard($number, 12, 2030, '123');
    }
}
