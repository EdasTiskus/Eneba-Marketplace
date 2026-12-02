<?php

namespace Tests\Feature\Checkout;

use App\Models\Order;
use App\Models\ProductKey;
use App\Services\Checkout\CheckoutService;
use App\Services\Payments\FakePaymentGateway;
use App\Services\Payments\PaymentCard;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\PaymentResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Checkout rules: reservation, idempotency, all-or-nothing, payment, expiry,
 * ownership. (The real two-buyer race is in CheckoutConcurrencyTest.)
 */
class CheckoutTest extends TestCase
{
    use CheckoutTestHelpers;
    use RefreshDatabase;

    private int $charges = 0;

    protected function setUp(): void
    {
        parent::setUp();

        // Spy: the real fake gateway, wrapped to count how often a card is charged.
        $this->app->instance(PaymentGateway::class, new class($this->charges) implements PaymentGateway
        {
            public function __construct(private int &$count) {}

            public function charge(int $amountCents, string $currency, PaymentCard $card, string $orderId): PaymentResult
            {
                $this->count++;

                return (new FakePaymentGateway)->charge($amountCents, $currency, $card, $orderId);
            }
        });
    }

    public function test_creating_an_order_reserves_keys_at_database_prices(): void
    {
        Sanctum::actingAs($this->buyer());
        $offer = $this->offerWithKeys(price: 2999, keys: 3);

        $response = $this->withHeader('Idempotency-Key', (string) Str::uuid())->postJson('/api/orders', [
            'items' => [['offer_id' => $offer->id, 'quantity' => 2, 'price_cents' => 1]],   // tampered price: ignored
        ])->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.total_cents', 5998)
            ->assertJsonPath('data.items.0.unit_price_cents', 2999)
            ->assertJsonPath('data.items.0.keys', null);   // no keys before payment

        $this->assertSame(['reserved', 'reserved', 'available'], $this->keyStatuses($offer));
        $this->assertStringNotContainsString('TESTKEY', $response->getContent());
        $this->assertEqualsWithDelta(15, now()->diffInMinutes(Order::first()->reserved_until), 1);
    }

    public function test_the_same_idempotency_key_returns_the_same_order(): void
    {
        Sanctum::actingAs($this->buyer());
        $offer = $this->offerWithKeys(price: 1000, keys: 5);
        $key = (string) Str::uuid();

        $first = $this->placeOrder([[$offer, 2]], $key)->assertCreated();
        $second = $this->placeOrder([[$offer, 2]], $key)->assertOk();   // 200, not 201

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, Order::count());
        $this->assertSame(2, ProductKey::where('status', 'reserved')->count(), 'A retry must not reserve keys twice.');
    }

    public function test_an_order_is_all_or_nothing(): void
    {
        Sanctum::actingAs($this->buyer());
        $plenty = $this->offerWithKeys(price: 1000, keys: 5);
        $scarce = $this->offerWithKeys(price: 1000, keys: 1, title: 'Palworld');

        $this->placeOrder([[$plenty, 2], [$scarce, 3]])
            ->assertStatus(409)
            ->assertJsonPath('code', 'insufficient_stock')
            ->assertJsonPath('problems', [['offer_id' => $scarce->id, 'requested' => 3, 'available' => 1]]);

        $this->assertSame(0, Order::count());
        $this->assertSame(['available', 'available', 'available', 'available', 'available'], $this->keyStatuses($plenty), 'Nothing may stay reserved.');
    }

    public function test_successful_payment_sells_the_keys_and_returns_them(): void
    {
        Sanctum::actingAs($this->buyer());
        $offer = $this->offerWithKeys(price: 1500, keys: 3);
        $orderId = $this->placeOrder([[$offer, 2]])->json('data.id');

        $this->postJson("/api/orders/{$orderId}/pay", self::SUCCESS_CARD)
            ->assertOk()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.items.0.keys', ["TESTKEY-{$offer->id}-1", "TESTKEY-{$offer->id}-2"]);

        $this->assertSame(['sold', 'sold', 'available'], $this->keyStatuses($offer));
        $this->assertStringStartsWith('fake_ch_', Order::first()->payment_reference);
    }

    public function test_paying_twice_charges_once(): void
    {
        Sanctum::actingAs($this->buyer());
        $orderId = $this->placeOrder([[$this->offerWithKeys(price: 1500, keys: 1), 1]])->json('data.id');

        $this->postJson("/api/orders/{$orderId}/pay", self::SUCCESS_CARD)->assertOk();
        $this->postJson("/api/orders/{$orderId}/pay", self::SUCCESS_CARD)->assertOk()->assertJsonPath('data.status', 'paid');

        $this->assertSame(1, $this->charges, 'The card must be charged exactly once.');
    }

    public function test_declined_payment_releases_the_keys(): void
    {
        Sanctum::actingAs($this->buyer());
        $offer = $this->offerWithKeys(price: 1500, keys: 2);
        $orderId = $this->placeOrder([[$offer, 2]])->json('data.id');

        $this->postJson("/api/orders/{$orderId}/pay", self::DECLINE_CARD)
            ->assertOk()
            ->assertJsonPath('data.status', 'failed')
            ->assertJsonPath('data.failure_reason', 'card_declined')
            ->assertJsonPath('data.items.0.keys', null);

        $this->assertSame(['available', 'available'], $this->keyStatuses($offer));
        $this->assertSame(0, ProductKey::whereNotNull('order_item_id')->count());

        // A failed order can't be paid later; the buyer checks out again.
        $this->postJson("/api/orders/{$orderId}/pay", self::SUCCESS_CARD)->assertStatus(409)->assertJsonPath('code', 'payment_failed');
    }

    public function test_an_expired_reservation_cannot_be_paid_and_frees_the_keys(): void
    {
        Sanctum::actingAs($this->buyer());
        $offer = $this->offerWithKeys(price: 1500, keys: 1);
        $orderId = $this->placeOrder([[$offer, 1]])->json('data.id');

        $this->travel(16)->minutes();

        $this->getJson("/api/orders/{$orderId}")->assertJsonPath('data.status', 'expired');   // derived, no cron
        $this->postJson("/api/orders/{$orderId}/pay", self::SUCCESS_CARD)->assertStatus(409)->assertJsonPath('code', 'reservation_expired');

        $this->assertSame(['available'], $this->keyStatuses($offer));
        $this->assertSame(0, $this->charges, 'No charge for an expired reservation.');
    }

    public function test_an_expired_reservation_taken_by_another_buyer_stays_theirs(): void
    {
        $offer = $this->offerWithKeys(price: 1500, keys: 1);

        Sanctum::actingAs($slow = $this->buyer('slow@example.com'));
        $slowOrderId = $this->placeOrder([[$offer, 1]])->json('data.id');

        $this->travel(16)->minutes();   // slow buyer's reservation expires...

        Sanctum::actingAs($this->buyer('fast@example.com'));
        $fastOrderId = $this->placeOrder([[$offer, 1]])->assertCreated()->json('data.id');   // ...so the key is sellable again
        $fastItemId = Order::find($fastOrderId)->items()->value('id');
        $this->assertSame(['reserved'], $this->keyStatuses($offer), 'After the fast buyer\'s checkout.');

        Sanctum::actingAs($slow);
        $this->postJson("/api/orders/{$slowOrderId}/pay", self::SUCCESS_CARD)->assertStatus(409);

        $key = ProductKey::where('offer_id', $offer->id)->sole();   // this offer's key, nothing else
        $this->assertSame('reserved', $key->status->value, 'The fast buyer keeps the key.');
        $this->assertSame($fastItemId, $key->order_item_id, 'Still reserved for the fast buyer.');
    }

    public function test_orders_are_private_to_their_owner(): void
    {
        $offer = $this->offerWithKeys(price: 1500, keys: 1);
        Sanctum::actingAs($this->buyer('owner@example.com'));
        $orderId = $this->placeOrder([[$offer, 1]])->json('data.id');

        Sanctum::actingAs($this->buyer('other@example.com'));
        $this->getJson("/api/orders/{$orderId}")->assertNotFound();   // 404, not 403
        $this->postJson("/api/orders/{$orderId}/pay", self::SUCCESS_CARD)->assertNotFound();
        $this->getJson('/api/orders')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/orders/not-a-uuid')->assertNotFound();   // not a 500
    }

    public function test_guests_cannot_check_out(): void
    {
        $this->placeOrder([[$this->offerWithKeys(price: 1500, keys: 1), 1]])->assertUnauthorized();
    }

    public function test_order_history_lists_own_orders_without_keys(): void
    {
        Sanctum::actingAs($this->buyer());
        $offer = $this->offerWithKeys(price: 1500, keys: 3);
        $paidId = $this->placeOrder([[$offer, 1]])->json('data.id');
        $this->postJson("/api/orders/{$paidId}/pay", self::SUCCESS_CARD)->assertOk();
        $this->travel(1)->minutes();
        $this->placeOrder([[$offer, 1]])->assertCreated();

        $this->getJson('/api/orders')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.status', 'pending')    // newest first
            ->assertJsonPath('data.1.status', 'paid')
            ->assertJsonPath('data.1.items.0.keys', null);  // keys only on the detail page
    }

    public function test_a_user_can_hold_at_most_three_pending_orders(): void
    {
        $buyer = $this->buyer();
        Sanctum::actingAs($buyer);
        $offer = $this->offerWithKeys(price: 1000, keys: 10);

        $firstKey = (string) Str::uuid();
        $first = $this->placeOrder([[$offer, 1]], $firstKey)->assertCreated()->json('data.id');
        $this->placeOrder([[$offer, 1]])->assertCreated();
        $this->placeOrder([[$offer, 1]])->assertCreated();

        // A 4th unpaid order is refused, and reserves nothing.
        $this->placeOrder([[$offer, 1]])
            ->assertStatus(429)
            ->assertJsonPath('code', 'too_many_pending_orders');
        $this->assertSame(3, Order::count());
        $this->assertSame(3, ProductKey::where('status', 'reserved')->count());

        // A retry of an existing attempt is not a new order: still answered.
        $this->placeOrder([[$offer, 1]], $firstKey)->assertOk();

        // The limit is per user: someone else can still buy.
        Sanctum::actingAs($this->buyer('other@example.com'));
        $this->placeOrder([[$offer, 1]])->assertCreated();

        // Paying one order frees a slot...
        Sanctum::actingAs($buyer);
        $this->postJson("/api/orders/{$first}/pay", self::SUCCESS_CARD)->assertOk();
        $this->placeOrder([[$offer, 1]])->assertCreated();
        $this->placeOrder([[$offer, 1]])->assertStatus(429);

        // ...and so does expiry: expired reservations no longer hold keys.
        $this->travel(CheckoutService::RESERVATION_MINUTES + 1)->minutes();
        $this->placeOrder([[$offer, 1]])->assertCreated();
    }

    public function test_an_order_can_contain_at_most_ten_keys_in_total(): void
    {
        Sanctum::actingAs($this->buyer());
        $a = $this->offerWithKeys(price: 1000, keys: 10);
        $b = $this->offerWithKeys(price: 1000, keys: 10, title: 'Palworld');

        // Each line is within the per-line limit, but together they are 11.
        $this->placeOrder([[$a, 6], [$b, 5]])
            ->assertUnprocessable()
            ->assertJsonPath('errors.items.0', 'An order can contain at most 10 keys.');
        $this->assertSame(0, ProductKey::where('status', 'reserved')->count());

        $this->placeOrder([[$a, 5], [$b, 5]])->assertCreated();
    }

    public function test_validation(): void
    {
        Sanctum::actingAs($this->buyer());
        $offer = $this->offerWithKeys(price: 1500, keys: 1);

        $this->postJson('/api/orders', ['items' => [['offer_id' => $offer->id, 'quantity' => 1]]])
            ->assertUnprocessable()->assertJsonValidationErrors('idempotency_key');
        $this->placeOrder([])->assertUnprocessable()->assertJsonValidationErrors('items');

        $orderId = $this->placeOrder([[$offer, 1]])->json('data.id');
        $this->postJson("/api/orders/{$orderId}/pay", [...self::SUCCESS_CARD, 'card_number' => '4242'])
            ->assertUnprocessable()->assertJsonValidationErrors('card_number');
        // Fails the Luhn checksum: rejected as invalid, never sent to the gateway.
        $this->postJson("/api/orders/{$orderId}/pay", [...self::SUCCESS_CARD, 'card_number' => '1111 1111 1111 1111'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.card_number.0', 'Invalid card number. Please check the digits.');
        $this->getJson("/api/orders/{$orderId}")->assertJsonPath('data.status', 'pending');   // still payable
        $this->postJson("/api/orders/{$orderId}/pay", [...self::SUCCESS_CARD, 'exp_month' => 1, 'exp_year' => 2020])
            ->assertUnprocessable()->assertJsonValidationErrors('exp_month');
        $this->assertSame(0, $this->charges);
    }
}
