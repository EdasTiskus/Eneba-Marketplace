<?php

namespace Tests\Feature;

use App\Models\Offer;
use App\Models\ProductKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Checkout\CheckoutTestHelpers;
use Tests\TestCase;

// php artisan demo:restock: keeps the demo shop buyable after test purchases.
class RestockTest extends TestCase
{
    use CheckoutTestHelpers;
    use RefreshDatabase;

    public function test_restock_tops_up_sold_out_offers_but_not_deliberately_empty_ones(): void
    {
        // A reviewer buys every key of an offer (through the real checkout:
        // the database only allows "sold" for keys that belong to an order).
        Sanctum::actingAs($this->buyer());
        $soldOut = $this->offerWithKeys(price: 1000, keys: 3);
        $inactive = $this->offerWithKeys(price: 1000, keys: 1);
        $orderId = $this->placeOrder([[$soldOut, 3], [$inactive, 1]])->assertCreated()->json('data.id');
        $this->postJson("/api/orders/{$orderId}/pay", self::SUCCESS_CARD)->assertOk();
        $inactive->update(['is_active' => false]);                    // delisted: left alone

        $low = $this->offerWithKeys(price: 1000, keys: 1);            // 1 left: below --min=2
        $fine = $this->offerWithKeys(price: 1000, keys: 4);           // enough: untouched
        $neverStocked = $this->offerWithKeys(price: 1000, keys: 0);   // the catalog's out-of-stock offer

        $this->artisan('demo:restock')->assertSuccessful();

        $this->assertSame(5, $this->sellable($soldOut));
        $this->assertSame(3, ProductKey::where('offer_id', $soldOut->id)->where('status', 'sold')->count(), 'Sold keys stay sold.');
        $this->assertSame(5, $this->sellable($low));
        $this->assertSame(4, $this->sellable($fine));
        $this->assertSame(0, $this->sellable($neverStocked));
        $this->assertSame(0, $this->sellable($inactive));

        // New keys are real keys: encrypted, unique fingerprint, demo format.
        $key = ProductKey::where('offer_id', $soldOut->id)->where('status', 'available')->first();
        $this->assertMatchesRegularExpression('/^DEMO-[A-Z2-9]{5}-[A-Z2-9]{5}-[A-Z2-9]{5}$/', $key->code);
        $this->assertSame(ProductKey::hashCode($key->code), $key->code_hash);

        // Running it again changes nothing (everything is at or above --min).
        $before = ProductKey::count();
        $this->artisan('demo:restock')->assertSuccessful();
        $this->assertSame($before, ProductKey::count());
    }

    private function sellable(Offer $offer): int
    {
        return ProductKey::query()->sellable()->where('offer_id', $offer->id)->count();
    }
}
