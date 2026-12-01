<?php

namespace Tests\Feature\Checkout;

use App\Models\Offer;
use App\Models\Platform;
use App\Models\Product;
use App\Models\ProductKey;
use App\Models\Region;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

// Shared fixtures for the checkout tests.
trait CheckoutTestHelpers
{
    public const SUCCESS_CARD = ['card_number' => '4242 4242 4242 4242', 'exp_month' => 12, 'exp_year' => 2030, 'cvc' => '123'];

    public const DECLINE_CARD = ['card_number' => '4000 0000 0000 0002', 'exp_month' => 12, 'exp_year' => 2030, 'cvc' => '123'];

    protected function buyer(string $email = 'buyer@example.com'): User
    {
        return User::create(['name' => 'Buyer', 'email' => $email, 'password' => 'password-123']);
    }

    /** An active offer with $keys available keys (codes TESTKEY-<offer>-<n>). */
    protected function offerWithKeys(int $price, int $keys, string $title = 'Elden Ring'): Offer
    {
        $platform = Platform::firstOrCreate(['slug' => 'steam'], ['name' => 'Steam']);
        $region = Region::firstOrCreate(['code' => 'global'], ['name' => 'Global']);
        $product = Product::create([
            'slug' => Str::slug($title).'-'.Str::random(5), 'title' => $title,
            'platform_id' => $platform->id, 'region_id' => $region->id,
            'type' => 'game', 'list_price_cents' => 5999,
        ]);
        $offer = Offer::create([
            'product_id' => $product->id,
            'seller_id' => Seller::create(['slug' => Str::random(8), 'name' => 'LootLane'])->id,
            'price_cents' => $price,
        ]);
        for ($i = 1; $i <= $keys; $i++) {
            ProductKey::create(['offer_id' => $offer->id, 'code' => "TESTKEY-{$offer->id}-{$i}"]);
        }

        return $offer;
    }

    /** @param  list<array{0: Offer, 1: int}>  $lines  [offer, quantity] pairs */
    protected function placeOrder(array $lines, ?string $idempotencyKey = null): TestResponse
    {
        return $this->withHeader('Idempotency-Key', $idempotencyKey ?? (string) Str::uuid())
            ->postJson('/api/orders', [
                'items' => array_map(fn ($l) => ['offer_id' => $l[0]->id, 'quantity' => $l[1]], $lines),
            ]);
    }

    protected function keyStatuses(Offer $offer): array
    {
        return ProductKey::where('offer_id', $offer->id)->orderBy('id')->pluck('status')->map->value->all();
    }
}
