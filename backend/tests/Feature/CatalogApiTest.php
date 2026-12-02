<?php

namespace Tests\Feature;

use App\Enums\KeyStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Models\Offer;
use App\Models\Platform;
use App\Models\Product;
use App\Models\ProductKey;
use App\Models\Region;
use App\Models\Seller;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Catalog API: GET /api/products, /api/products/{slug}, /api/filters.
 * Each test builds exactly the data it needs, so the expected result is
 * visible in the test itself.
 */
class CatalogApiTest extends TestCase
{
    use RefreshDatabase;   // fresh schema; each test runs in a rolled-back transaction

    private Platform $steam;

    private Platform $xbox;

    private Region $global;

    private Region $europe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->steam = Platform::create(['slug' => 'steam', 'name' => 'Steam']);
        $this->xbox = Platform::create(['slug' => 'xbox', 'name' => 'Xbox']);
        $this->global = Region::create(['code' => 'global', 'name' => 'Global']);
        $this->europe = Region::create(['code' => 'europe', 'name' => 'Europe']);
    }

    public function test_price_is_the_cheapest_active_offer_that_has_sellable_keys(): void
    {
        $product = $this->product('Elden Ring', listPrice: 5999);
        $this->offer($product, 1999, keys: 0);                           // cheapest, but no stock
        $this->offer($product, 2199, keys: 2, active: false);            // in stock, but inactive
        $this->offer($product, 2499, keys: 0, reservedUntil: '+10 minutes'); // only an ACTIVE reservation
        $this->offer($product, 2999, keys: 0, reservedUntil: '-1 minute');   // EXPIRED reservation = sellable
        $this->offer($product, 3499, keys: 5);

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonPath('data.0.price_cents', 2999)
            ->assertJsonPath('data.0.in_stock', true)
            ->assertJsonPath('data.0.discount_percent', 50)   // (5999 - 2999) / 5999 = 50.0%
            ->assertJsonPath('data.0.offers_count', 4);       // inactive offer not counted
    }

    public function test_out_of_stock_products_have_no_price_and_sort_last(): void
    {
        $this->offer($this->product('Sold Out'), 500, keys: 0);
        $this->offer($this->product('Cheap'), 1000, keys: 1);
        $this->offer($this->product('Expensive'), 4000, keys: 1);

        $this->getJson('/api/products?sort=price_asc')
            ->assertJsonPath('data.*.title', ['Cheap', 'Expensive', 'Sold Out'])
            ->assertJsonPath('data.2.price_cents', null)
            ->assertJsonPath('data.2.in_stock', false);

        $this->getJson('/api/products?sort=price_desc')
            ->assertJsonPath('data.*.title', ['Expensive', 'Cheap', 'Sold Out']);

        $this->getJson('/api/products?in_stock=1')
            ->assertJsonCount(2, 'data');
    }

    public function test_filters_by_platform_region_type_and_price(): void
    {
        $this->offer($this->product('Steam Global Game'), 1500, keys: 1);
        $this->offer($this->product('Steam Europe Game', region: $this->europe), 1500, keys: 1);
        $this->offer($this->product('Xbox Global Game', platform: $this->xbox), 1500, keys: 1);
        $this->offer($this->product('Steam Global Expensive'), 6000, keys: 1);
        $this->offer($this->product('Steam Global DLC', type: 'dlc'), 1500, keys: 1);

        $titles = fn (string $query) => collect($this->getJson('/api/products?sort=title&'.$query)->assertOk()->json('data'))
            ->pluck('title')->all();

        $this->assertSame(['Steam Europe Game'], $titles('region=europe'));
        $this->assertSame(['Xbox Global Game'], $titles('platform=xbox'));
        // Several values per filter (comma list) and several filters combined.
        $this->assertSame(['Steam Global Game', 'Xbox Global Game'], $titles('platform=steam,xbox&region=global&type=game&price_max=2000'));
        $this->assertSame(['Steam Global DLC'], $titles('type=dlc'));
        $this->assertSame(['Steam Global Expensive'], $titles('price_min=5000'));
        $this->assertSame(['Steam Europe Game', 'Steam Global Game', 'Xbox Global Game'], $titles('type=game&price_max=2000'));
    }

    public function test_products_can_be_requested_by_slug_for_the_wishlist(): void
    {
        $a = $this->product('Wished A');
        $b = $this->product('Wished B');
        $this->offer($a, 1000, keys: 1);
        $this->offer($b, 1000, keys: 0);   // out of stock: still returned, shown as such
        $this->offer($this->product('Not wished'), 1000, keys: 1);

        $this->getJson("/api/products?sort=title&slugs={$a->slug},{$b->slug},does-not-exist")
            ->assertOk()
            ->assertJsonPath('data.*.title', ['Wished A', 'Wished B'])
            ->assertJsonPath('data.1.in_stock', false);

        $tooMany = implode(',', array_map(fn ($i) => "slug-{$i}", range(1, 51)));
        $this->getJson("/api/products?slugs={$tooMany}")->assertUnprocessable()->assertJsonValidationErrors('slugs');
    }

    public function test_pagination_metadata(): void
    {
        foreach (range(1, 5) as $i) {
            $this->offer($this->product("Game {$i}"), 1000 + $i, keys: 1);
        }

        $this->getJson('/api/products?per_page=2&page=3&sort=title')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Game 5')
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.last_page', 3);
    }

    /**
     * N+1 guard: building the list needs a constant number of queries
     * (count, products with prices, platforms, regions), however many
     * products are on the page.
     */
    public function test_product_list_query_count_does_not_grow_with_page_size(): void
    {
        foreach (range(1, 12) as $i) {
            $platform = $i % 2 ? $this->steam : $this->xbox;
            $this->offer($this->product("Game {$i}", platform: $platform), 1000 + $i, keys: 1);
        }

        $countQueries = function (string $url): int {
            $count = 0;
            DB::listen(function () use (&$count) {
                $count++;
            });
            $this->getJson($url)->assertOk();

            return $count;
        };

        $small = $countQueries('/api/products?per_page=2');
        $large = $countQueries('/api/products?per_page=12');

        $this->assertSame(4, $small, 'Expected 4 queries for a page of 2 products.');
        $this->assertSame($small, $large, 'Query count must not grow with the number of products (N+1).');
    }

    public function test_invalid_query_parameters_return_422(): void
    {
        $this->getJson('/api/products?platform=stem')->assertUnprocessable()->assertJsonValidationErrors('platform.0');
        $this->getJson('/api/products?sort=cheapest')->assertUnprocessable()->assertJsonValidationErrors('sort');
        $this->getJson('/api/products?per_page=500')->assertUnprocessable()->assertJsonValidationErrors('per_page');
        $this->getJson('/api/products?type=console')->assertUnprocessable()->assertJsonValidationErrors('type.0');
    }

    public function test_product_page_lists_in_stock_offers_first_and_never_exposes_keys(): void
    {
        $product = $this->product('Elden Ring');
        $this->offer($product, 1999, keys: 0, seller: 'Cheap But Empty');
        $this->offer($product, 3499, keys: 1, seller: 'Pricey');
        $this->offer($product, 2999, keys: 3, seller: 'Best Deal');
        $this->offer($product, 999, keys: 3, seller: 'Inactive', active: false);

        $response = $this->getJson('/api/products/'.$product->slug)
            ->assertOk()
            ->assertJsonPath('data.price_cents', 2999)
            ->assertJsonPath('data.offers.*.seller.name', ['Best Deal', 'Pricey', 'Cheap But Empty'])
            ->assertJsonPath('data.offers.0.stock', 3)
            ->assertJsonPath('data.offers.2.in_stock', false);

        // The catalog exposes stock counts only, never key codes or their hashes.
        $this->assertStringNotContainsString('TESTKEY', $response->getContent());
        $this->assertStringNotContainsString('code_hash', $response->getContent());
    }

    public function test_unknown_product_returns_404(): void
    {
        $this->getJson('/api/products/does-not-exist')->assertNotFound();
    }

    public function test_filters_endpoint_returns_options_with_counts_and_price_range(): void
    {
        $this->offer($this->product('A'), 1500, keys: 1);
        $this->offer($this->product('B', platform: $this->xbox), 4500, keys: 1);
        $this->offer($this->product('C'), 100, keys: 0);   // out of stock: not part of the price range

        $this->getJson('/api/filters')
            ->assertOk()
            ->assertJsonPath('data.platforms', [
                ['slug' => 'steam', 'name' => 'Steam', 'count' => 2],
                ['slug' => 'xbox', 'name' => 'Xbox', 'count' => 1],
            ])
            ->assertJsonPath('data.types.0', ['value' => 'game', 'label' => 'Game', 'count' => 3])
            ->assertJsonPath('data.price', ['min_cents' => 1500, 'max_cents' => 4500]);
    }

    public function test_filter_counts_follow_the_other_active_filters_and_search(): void
    {
        $this->offer($this->product('Steam Game'), 1500, keys: 1);
        $this->offer($this->product('Steam DLC', type: 'dlc'), 1500, keys: 1);
        $this->offer($this->product('Xbox Game', platform: $this->xbox), 1500, keys: 1);
        $this->offer($this->product('Xbox DLC', platform: $this->xbox, region: $this->europe, type: 'dlc'), 1500, keys: 1);
        $this->offer($this->product('Steam Europe DLC', region: $this->europe, type: 'dlc'), 1500, keys: 0);

        $count = fn (array $data, string $group, string $key, string $value) => collect($data[$group])->firstWhere($key, $value)['count'];

        // Ticking DLC recounts the OTHER groups: only DLC per platform/region...
        $data = $this->getJson('/api/filters?type=dlc')->assertOk()->json('data');
        $this->assertSame(2, $count($data, 'platforms', 'slug', 'steam'));
        $this->assertSame(1, $count($data, 'platforms', 'slug', 'xbox'));
        $this->assertSame(1, $count($data, 'regions', 'code', 'global'));
        // ...but not its own group: Game still shows what ticking it would add.
        $this->assertSame(2, $count($data, 'types', 'value', 'game'));
        $this->assertSame(3, $count($data, 'types', 'value', 'dlc'));

        // Combined with another group and "only in stock".
        $data = $this->getJson('/api/filters?type=dlc&in_stock=1&region=europe')->assertOk()->json('data');
        $this->assertSame(0, $count($data, 'platforms', 'slug', 'steam'));   // its only Europe DLC has no keys
        $this->assertSame(1, $count($data, 'platforms', 'slug', 'xbox'));
        $this->assertSame(1, $count($data, 'regions', 'code', 'global'));    // own group ignored: Steam DLC

        // The search counts too.
        $data = $this->getJson('/api/filters?q=xbox+game')->assertOk()->json('data');
        $this->assertSame(1, $count($data, 'types', 'value', 'game'));
        $this->assertSame(0, $count($data, 'types', 'value', 'dlc'));

        // Same validation as /api/products.
        $this->getJson('/api/filters?platform=nope')->assertUnprocessable()->assertJsonValidationErrors('platform.0');
    }

    // ------------------------------------------------------------- helpers

    private function product(string $title, int $listPrice = 5999, ?Platform $platform = null, ?Region $region = null, string $type = 'game'): Product
    {
        $platform ??= $this->steam;
        $region ??= $this->global;

        return Product::create([
            'slug' => Str::slug("{$title} {$platform->slug} {$region->code}"),
            'title' => $title,
            'platform_id' => $platform->id,
            'region_id' => $region->id,
            'type' => $type,
            'list_price_cents' => $listPrice,
        ]);
    }

    /** An offer with $keys available keys, optionally one reserved key. */
    private function offer(Product $product, int $price, int $keys, bool $active = true, ?string $reservedUntil = null, ?string $seller = null): Offer
    {
        $seller ??= 'Seller '.Str::random(6);
        $offer = Offer::create([
            'product_id' => $product->id,
            'seller_id' => Seller::create(['slug' => Str::slug($seller).'-'.Str::random(4), 'name' => $seller])->id,
            'price_cents' => $price,
            'is_active' => $active,
        ]);

        // Plain for-loop on purpose: PHP's range(1, 0) returns [1, 0], not [].
        for ($i = 0; $i < $keys; $i++) {
            ProductKey::create(['offer_id' => $offer->id, 'code' => 'TESTKEY-'.Str::random(12)]);
        }

        if ($reservedUntil !== null) {
            // A reserved key must belong to a real order line (foreign key).
            $until = now()->modify($reservedUntil);
            $order = Order::create([
                'user_id' => User::create(['name' => 'B', 'email' => Str::random(10).'@example.com', 'password' => 'password-123'])->id,
                'status' => OrderStatus::Pending,
                'total_cents' => $price,
                'idempotency_key' => (string) Str::uuid(),
                'reserved_until' => $until,
            ]);
            $item = $order->items()->create([
                'offer_id' => $offer->id, 'product_id' => $product->id, 'product_title' => $product->title,
                'seller_name' => $seller, 'unit_price_cents' => $price, 'quantity' => 1,
            ]);
            ProductKey::create([
                'offer_id' => $offer->id,
                'code' => 'TESTKEY-'.Str::random(12),
                'status' => KeyStatus::Reserved,
                'reserved_until' => $until,
                'order_item_id' => $item->id,
            ]);
        }

        return $offer;
    }
}
