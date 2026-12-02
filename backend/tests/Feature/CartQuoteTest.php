<?php

namespace Tests\Feature;

use App\Models\Offer;
use App\Models\Platform;
use App\Models\Product;
use App\Models\ProductKey;
use App\Models\Region;
use App\Models\Seller;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * POST /api/cart/quote: prices a browser-side cart with current server data.
 */
class CartQuoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_prices_come_from_the_database_not_the_client(): void
    {
        $a = $this->offer(price: 2999, keys: 5);
        $b = $this->offer(price: 1499, keys: 5);

        $this->postJson('/api/cart/quote', ['items' => [
            // A tampered client sends its own price: it must be ignored.
            ['offer_id' => $a->id, 'quantity' => 2, 'price_cents' => 1],
            ['offer_id' => $b->id, 'quantity' => 1],
        ]])
            ->assertOk()
            ->assertJsonPath('data.items.0.price_cents', 2999)
            ->assertJsonPath('data.items.0.line_total_cents', 5998)
            ->assertJsonPath('data.items.1.line_total_cents', 1499)
            ->assertJsonPath('data.total_cents', 7497)
            ->assertJsonPath('data.has_problems', false)
            ->assertJsonPath('data.items.0.problem', null)
            // The region code lets the cart warn about keys for another region.
            ->assertJsonPath('data.items.0.product.region_code', 'global');
    }

    public function test_unavailable_offers_are_flagged_and_not_counted(): void
    {
        $inactive = $this->offer(price: 999, keys: 3, active: false);
        $soldOut = $this->offer(price: 999, keys: 0);

        $this->postJson('/api/cart/quote', ['items' => [
            ['offer_id' => $inactive->id, 'quantity' => 1],
            ['offer_id' => $soldOut->id, 'quantity' => 1],
            ['offer_id' => 999999, 'quantity' => 1],   // doesn't exist
        ]])
            ->assertOk()
            ->assertJsonPath('data.items.*.problem', ['unavailable', 'unavailable', 'unavailable'])
            ->assertJsonPath('data.items.2.product', null)
            ->assertJsonPath('data.total_cents', 0)
            ->assertJsonPath('data.has_problems', true);
    }

    public function test_quantity_above_stock_is_flagged_and_priced_at_what_is_available(): void
    {
        $offer = $this->offer(price: 1000, keys: 2);

        $this->postJson('/api/cart/quote', ['items' => [['offer_id' => $offer->id, 'quantity' => 5]]])
            ->assertOk()
            ->assertJsonPath('data.items.0.problem', 'insufficient_stock')
            ->assertJsonPath('data.items.0.stock', 2)
            ->assertJsonPath('data.items.0.line_total_cents', 2000)
            ->assertJsonPath('data.total_cents', 2000);
    }

    public function test_validation(): void
    {
        $offer = $this->offer(price: 1000, keys: 2);

        $this->postJson('/api/cart/quote', ['items' => [['offer_id' => $offer->id, 'quantity' => 0]]])
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.quantity');
        $this->postJson('/api/cart/quote', ['items' => [['offer_id' => $offer->id, 'quantity' => 11]]])
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.quantity');
        $this->postJson('/api/cart/quote', ['items' => [
            ['offer_id' => $offer->id, 'quantity' => 1],
            ['offer_id' => $offer->id, 'quantity' => 1],
        ]])->assertUnprocessable()->assertJsonValidationErrors('items.1.offer_id');
        $this->postJson('/api/cart/quote', [])->assertUnprocessable()->assertJsonValidationErrors('items');

        // An empty cart is valid.
        $this->postJson('/api/cart/quote', ['items' => []])->assertOk()->assertJsonPath('data.total_cents', 0);
    }

    private function offer(int $price, int $keys, bool $active = true): Offer
    {
        $platform = Platform::firstOrCreate(['slug' => 'steam'], ['name' => 'Steam']);
        $region = Region::firstOrCreate(['code' => 'global'], ['name' => 'Global']);
        $title = 'Game '.Str::random(6);
        $product = Product::create([
            'slug' => Str::slug($title), 'title' => $title, 'platform_id' => $platform->id,
            'region_id' => $region->id, 'type' => 'game', 'list_price_cents' => 5999,
        ]);
        $offer = Offer::create([
            'product_id' => $product->id,
            'seller_id' => Seller::create(['slug' => Str::random(8), 'name' => 'Seller'])->id,
            'price_cents' => $price,
            'is_active' => $active,
        ]);
        for ($i = 0; $i < $keys; $i++) {
            ProductKey::create(['offer_id' => $offer->id, 'code' => 'TESTKEY-'.Str::random(12)]);
        }

        return $offer;
    }
}
