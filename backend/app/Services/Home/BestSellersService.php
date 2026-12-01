<?php

namespace App\Services\Home;

use App\Enums\OrderStatus;
use App\Models\Product;
use App\Services\Catalog\ProductCatalog;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Best sellers block: in-stock products ranked by keys sold in PAID orders
 * over the last 30 days (real sales data).
 *
 * Honest fallback: a fresh demo shop has few sales, so when fewer products
 * have sales than there are slots, the rest is filled with the products whose
 * sellers sell the most overall (sum of completed_sales). Each product in the
 * response says how many units it sold, so the two kinds stay distinguishable.
 *
 * Caching: only the RANKING (product ids + units sold, plain integers) is
 * cached for 10 minutes, because it aggregates over all orders. Prices and
 * stock are loaded fresh on every request, so the block never shows an old
 * price or a product that sold out in the meantime. (Caching whole Eloquent
 * models also fails: Laravel restricts which classes may be unserialized
 * from the cache, a protection against object-injection attacks.)
 */
class BestSellersService
{
    public const WINDOW_DAYS = 30;

    public const CACHE_SECONDS = 600;

    public function __construct(private readonly ProductCatalog $catalog) {}

    /** @return Collection<int, Product> each with a units_sold attribute */
    public function bestSellers(int $limit = 8): Collection
    {
        // Cached: [product_id => units_sold], best first. Plain integers only.
        $ranking = Cache::remember(
            "home.best_sellers.ranking.{$limit}",
            self::CACHE_SECONDS,
            fn () => $this->ranking($limit),
        );

        // Fresh prices and stock for just these products (lookup by primary key).
        $products = Product::query()
            ->fromSub($this->catalog->pricedProducts(), 'products')
            ->with(['platform', 'region'])
            ->whereIn('id', array_keys($ranking))
            ->whereNotNull('price_cents')   // sold out since the ranking was cached -> drop it
            ->get()
            ->keyBy('id');

        // Back in ranking order, with the cached units attached.
        return new Collection(array_values(array_filter(array_map(function ($id) use ($products, $ranking) {
            $product = $products->get($id);
            $product?->setAttribute('units_sold', $ranking[$id]);

            return $product;
        }, array_keys($ranking)))));
    }

    /** @return array<int, int> product id => units sold in the window */
    private function ranking(int $limit): array
    {
        // Units sold per product in paid orders of the last 30 days.
        $sales = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', OrderStatus::Paid->value)
            ->where('orders.paid_at', '>=', now()->subDays(self::WINDOW_DAYS))
            ->groupBy('order_items.product_id')
            ->selectRaw('order_items.product_id, sum(order_items.quantity) as units_sold');

        // Fallback ranking: how much the product's sellers sell overall.
        $popularity = DB::table('offers')
            ->join('sellers', 'sellers.id', '=', 'offers.seller_id')
            ->where('offers.is_active', true)
            ->groupBy('offers.product_id')
            ->selectRaw('offers.product_id, sum(sellers.completed_sales) as popularity');

        return DB::query()
            ->fromSub($this->catalog->pricedProducts(), 'products')
            ->leftJoinSub($sales, 'sales', 'sales.product_id', '=', 'products.id')
            ->leftJoinSub($popularity, 'pop', 'pop.product_id', '=', 'products.id')
            ->whereNotNull('products.price_cents')   // only what can be bought now
            ->selectRaw('products.id, coalesce(sales.units_sold, 0) as units_sold')
            ->orderByDesc('units_sold')
            ->orderByRaw('coalesce(pop.popularity, 0) desc')
            ->orderBy('products.id')
            ->limit($limit)
            ->pluck('units_sold', 'id')
            ->map(fn ($units) => (int) $units)
            ->all();
    }
}
