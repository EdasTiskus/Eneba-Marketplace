<?php

namespace App\Services\Home;

use App\Models\Product;
use App\Services\Catalog\ProductCatalog;
use Illuminate\Database\Eloquent\Collection;

/**
 * Deals block: in-stock products whose best price is at least N% below the
 * list price, biggest discount first. Uses the store's price rule
 * (cheapest offer WITH stock), so a deal is never shown for a sold-out item.
 */
class DealsService
{
    public function __construct(private readonly ProductCatalog $catalog) {}

    /** @return Collection<int, Product> */
    public function deals(int $limit = 8, int $minDiscountPercent = 40): Collection
    {
        return Product::query()
            ->fromSub($this->catalog->pricedProducts(), 'products')
            ->with(['platform', 'region'])
            ->whereNotNull('price_cents')   // in stock
            // price <= list * (1 - d/100), written with integers: price * 100 <= list * (100 - d)
            ->whereRaw('price_cents * 100 <= list_price_cents * (100 - ?)', [$minDiscountPercent])
            ->orderByRaw('(list_price_cents - price_cents) * 1.0 / list_price_cents desc')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }
}
