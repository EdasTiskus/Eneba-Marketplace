<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Banner;
use App\Models\HomeSection;
use App\Models\Offer;
use App\Models\Order;
use App\Models\ProductKey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\Feature\Checkout\CheckoutTestHelpers;
use Tests\TestCase;

/**
 * Backend-driven homepage: layout + one endpoint per block.
 */
class HomeTest extends TestCase
{
    use CheckoutTestHelpers;   // offerWithKeys(): list price 5999, given offer price and stock
    use RefreshDatabase;

    public function test_layout_lists_active_sections_in_order_with_their_sources(): void
    {
        HomeSection::create(['type' => 'best_sellers', 'title' => 'Best sellers', 'position' => 30, 'config' => ['limit' => 6]]);
        HomeSection::create(['type' => 'banner', 'title' => 'Featured', 'position' => 10]);
        HomeSection::create(['type' => 'deals', 'title' => 'Hidden deals', 'position' => 20, 'is_active' => false]);

        $this->getJson('/api/home')
            ->assertOk()
            ->assertJsonPath('data.*.type', ['banner', 'best_sellers'])
            ->assertJsonPath('data.0.source', '/api/home/banners')
            ->assertJsonPath('data.1.source', '/api/home/best-sellers?limit=6')   // config -> query
            ->assertJsonPath('data.1.title', 'Best sellers');
    }

    public function test_banners_respect_their_time_window(): void
    {
        $this->banner('Always on', position: 20);
        $this->banner('First', position: 10);
        $this->banner('Expired', position: 1, to: now()->subDay());
        $this->banner('Not started yet', position: 2, from: now()->addDay());

        $this->getJson('/api/home/banners')
            ->assertOk()
            ->assertJsonPath('data.*.title', ['First', 'Always on']);
    }

    public function test_deals_are_in_stock_and_above_the_discount_threshold(): void
    {
        $this->offerWithKeys(price: 2999, keys: 1, title: 'Half price');        // 50% off
        $this->offerWithKeys(price: 1799, keys: 1, title: 'Huge deal');         // 70% off
        $this->offerWithKeys(price: 4199, keys: 1, title: 'Small discount');    // 30% off: below 40%
        $this->offerWithKeys(price: 999, keys: 0, title: 'Sold out bargain');   // 83% off, but no stock

        $this->getJson('/api/home/deals?min_discount_percent=40')
            ->assertOk()
            ->assertJsonPath('data.*.title', ['Huge deal', 'Half price'])   // biggest discount first
            ->assertJsonPath('data.0.discount_percent', 70);

        $this->getJson('/api/home/deals?min_discount_percent=40&limit=1')->assertJsonCount(1, 'data');
    }

    public function test_best_sellers_count_only_recent_paid_sales(): void
    {
        $popular = $this->offerWithKeys(price: 1000, keys: 5, title: 'Popular');
        $steady = $this->offerWithKeys(price: 1000, keys: 5, title: 'Steady');
        $failed = $this->offerWithKeys(price: 1000, keys: 5, title: 'Only failed orders');
        $old = $this->offerWithKeys(price: 1000, keys: 5, title: 'Sold long ago');

        $this->sale($popular, quantity: 3);
        $this->sale($steady, quantity: 1);
        $this->sale($failed, quantity: 9, status: OrderStatus::Failed);
        $this->sale($old, quantity: 9, paidAt: now()->subDays(31));

        $response = $this->getJson('/api/home/best-sellers?limit=2')->assertOk();

        $response->assertJsonPath('data.*.title', ['Popular', 'Steady'])
            ->assertJsonPath('data.0.units_sold_30d', 3)
            ->assertJsonPath('data.1.units_sold_30d', 1);
    }

    public function test_best_sellers_fill_empty_slots_with_popular_products_but_never_sold_out_ones(): void
    {
        $sold = $this->offerWithKeys(price: 1000, keys: 2, title: 'Has a sale');
        $this->sale($sold, quantity: 1);
        $this->offerWithKeys(price: 1000, keys: 1, title: 'No sales yet');
        $this->offerWithKeys(price: 1000, keys: 0, title: 'Sold out');

        $this->getJson('/api/home/best-sellers?limit=5')
            ->assertOk()
            ->assertJsonPath('data.*.title', ['Has a sale', 'No sales yet'])
            ->assertJsonPath('data.1.units_sold_30d', 0);   // fallback items are recognizable
    }

    /**
     * Regression: the first version cached whole Eloquent models. Tests used
     * the in-memory 'array' cache (no serialization), so they passed, while
     * production's serializing cache returned __PHP_Incomplete_Class -> 500.
     * This test uses the serializing 'file' store, and also checks that a
     * cached ranking still shows FRESH prices.
     */
    public function test_cached_best_sellers_survive_serialization_and_show_fresh_prices(): void
    {
        config(['cache.default' => 'file']);
        Cache::flush();

        $offer = $this->offerWithKeys(price: 2000, keys: 3, title: 'Cached seller');
        $this->sale($offer, quantity: 1);

        $this->getJson('/api/home/best-sellers?limit=3')->assertOk()->assertJsonPath('data.0.price_cents', 2000);

        $offer->update(['price_cents' => 1500]);   // price drops after the ranking was cached

        $this->getJson('/api/home/best-sellers?limit=3')   // served from the cache now
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Cached seller')
            ->assertJsonPath('data.0.units_sold_30d', 1)
            ->assertJsonPath('data.0.price_cents', 1500);   // fresh, not the cached 2000

        Cache::flush();
    }

    public function test_platform_shortcuts_list_platforms_with_products_most_first(): void
    {
        $this->offerWithKeys(price: 1000, keys: 1, title: 'A');   // all on steam (helper default)
        $this->offerWithKeys(price: 1000, keys: 1, title: 'B');
        \App\Models\Platform::create(['slug' => 'empty-platform', 'name' => 'Nobody']);

        $this->getJson('/api/home/platforms')
            ->assertOk()
            ->assertJsonPath('data', [['slug' => 'steam', 'name' => 'Steam', 'count' => 2]]);   // empty one hidden
    }

    public function test_seeder_adds_new_block_types_to_an_existing_layout_without_touching_it(): void
    {
        // An "old" production layout: no platforms block, and an edited title.
        HomeSection::create(['type' => 'banner', 'title' => 'Edited in the DB', 'position' => 10]);
        HomeSection::create(['type' => 'deals', 'title' => 'Hot deals', 'position' => 20]);

        $this->seed(\Database\Seeders\HomeSeeder::class);
        $this->seed(\Database\Seeders\HomeSeeder::class);   // idempotent

        $this->assertSame(4, HomeSection::count());
        $this->assertSame('Edited in the DB', HomeSection::where('type', 'banner')->value('title'));
        $this->getJson('/api/home')->assertJsonPath('data.*.type', ['banner', 'platforms', 'deals', 'best_sellers']);
    }

    public function test_block_parameters_are_bounded(): void
    {
        $this->getJson('/api/home/deals?limit=500')->assertUnprocessable();
        $this->getJson('/api/home/best-sellers?limit=0')->assertUnprocessable();
        $this->getJson('/api/home/deals?min_discount_percent=95')->assertUnprocessable();
    }

    // ------------------------------------------------------------- helpers

    private function banner(string $title, int $position, $from = null, $to = null): Banner
    {
        return Banner::create([
            'title' => $title, 'link_url' => '/store', 'position' => $position,
            'active_from' => $from, 'active_to' => $to,
        ]);
    }

    /** A finished order for $quantity keys of $offer (keys marked sold for paid orders). */
    private function sale(Offer $offer, int $quantity, OrderStatus $status = OrderStatus::Paid, $paidAt = null): void
    {
        $paid = $status === OrderStatus::Paid;
        $order = Order::create([
            'user_id' => User::create(['name' => 'B', 'email' => Str::random(10).'@example.com', 'password' => 'password-123'])->id,
            'status' => $status,
            'total_cents' => $offer->price_cents * $quantity,
            'idempotency_key' => (string) Str::uuid(),
            'reserved_until' => now(),
            'paid_at' => $paid ? ($paidAt ?? now()) : null,
            'payment_reference' => $paid ? 'fake_ch_test' : null,
        ]);
        $item = $order->items()->create([
            'offer_id' => $offer->id, 'product_id' => $offer->product_id, 'product_title' => 'x',
            'seller_name' => 'x', 'unit_price_cents' => $offer->price_cents, 'quantity' => $quantity,
        ]);
        if ($paid) {
            ProductKey::where('offer_id', $offer->id)->where('status', 'available')->limit($quantity)->get()
                ->each(fn ($k) => $k->update(['status' => 'sold', 'order_item_id' => $item->id]));
        }
    }
}
