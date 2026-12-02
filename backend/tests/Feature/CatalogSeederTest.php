<?php

namespace Tests\Feature;

use App\Models\Offer;
use App\Models\Product;
use App\Models\ProductKey;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// The catalog seeder runs on every production start (SEED_DEMO_DATA=true), on a
// database that already has products and real orders. It must only ADD what's
// missing, never touch existing rows, and create the same data everywhere.
class CatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_only_adds_missing_products_and_is_deterministic(): void
    {
        $this->seed(CatalogSeeder::class);
        $products = Product::count();
        $offerIds = Offer::orderBy('id')->pluck('id')->all();
        $this->assertGreaterThanOrEqual(70, $products);

        // Second run: nothing new, existing rows untouched (same ids).
        $this->seed(CatalogSeeder::class);
        $this->assertSame($products, Product::count());
        $this->assertSame($offerIds, Offer::orderBy('id')->pluck('id')->all());

        // A product missing from this database (e.g. added to the list after
        // production was seeded) is created on the next run, with exactly the
        // same sellers, prices and stock as anywhere else (slug-seeded RNG).
        $product = Product::where('slug', 'palworld-steam-europe')->firstOrFail();
        $before = $this->offersOf($product);
        ProductKey::whereIn('offer_id', $product->offers()->select('id'))->delete();
        $product->offers()->delete();
        $product->delete();

        $this->seed(CatalogSeeder::class);
        $this->assertSame($products, Product::count());
        $this->assertSame($before, $this->offersOf(Product::where('slug', 'palworld-steam-europe')->firstOrFail()));
    }

    public function test_the_catalog_has_multiple_sellers_and_some_out_of_stock_offers(): void
    {
        $this->seed(CatalogSeeder::class);

        $offersPerProduct = Offer::query()->selectRaw('count(*) as c')->groupBy('product_id')->pluck('c');
        $this->assertGreaterThanOrEqual(2, $offersPerProduct->min(), 'Every product has at least 2 sellers.');

        $outOfStock = Offer::query()->whereDoesntHave('keys')->count();
        $this->assertGreaterThan(0, $outOfStock, 'Some offers start out of stock.');
        $this->assertLessThan(Offer::count() / 4, $outOfStock, 'But most are buyable.');
    }

    /** Seller, price and key count of each offer: what "the same data" means. */
    private function offersOf(Product $product): array
    {
        return $product->offers()->with('seller')->withCount('keys')->orderBy('seller_id')->get()
            ->map(fn (Offer $o) => [$o->seller->slug, $o->price_cents, $o->keys_count])->all();
    }
}
