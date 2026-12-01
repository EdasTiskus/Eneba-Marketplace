<?php

namespace App\Services\Catalog;

use App\Enums\ProductType;
use App\Models\Offer;
use App\Models\Platform;
use App\Models\Product;
use App\Models\Region;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * All catalog read queries live here (controllers stay thin).
 *
 * Key rule: a product's displayed price is its CHEAPEST ACTIVE OFFER THAT HAS
 * SELLABLE KEYS. Out-of-stock offers never set the price, so buyers never see
 * a price they can't actually buy at. Filtering and sorting by price use the
 * same value. Products with no sellable offer have price_cents = null.
 */
class ProductCatalog
{
    public const SORTS = ['newest', 'price_asc', 'price_desc', 'discount', 'title'];

    public const DEFAULT_SORT = 'newest';

    /**
     * @param  array{platform?: list<string>, region?: list<string>, type?: list<string>,
     *               price_min?: int, price_max?: int, in_stock?: bool, sort?: string}  $filters
     */
    public function list(array $filters, int $perPage = 24): LengthAwarePaginator
    {
        // Outer query over the priced subquery, so price_cents can be used in
        // WHERE/ORDER BY like a normal column (Postgres can't filter on a
        // computed SELECT alias in the same query level).
        $query = Product::query()
            ->fromSub($this->productsWithPrices(), 'products')
            ->with(['platform', 'region']);   // eager load: avoids N+1 queries

        if (! empty($filters['platform'])) {
            $query->whereIn('platform_id', Platform::query()->whereIn('slug', $filters['platform'])->select('id'));
        }
        if (! empty($filters['region'])) {
            $query->whereIn('region_id', Region::query()->whereIn('code', $filters['region'])->select('id'));
        }
        if (! empty($filters['type'])) {
            $query->whereIn('type', $filters['type']);
        }
        if (! empty($filters['in_stock'])) {
            $query->whereNotNull('price_cents');
        }
        if (isset($filters['price_min'])) {
            $query->where('price_cents', '>=', $filters['price_min']);
        }
        if (isset($filters['price_max'])) {
            $query->where('price_cents', '<=', $filters['price_max']);
        }

        $this->applySort($query, $filters['sort'] ?? self::DEFAULT_SORT);

        return $query->paginate($perPage)->withQueryString();
    }

    /** One product with its active offers (cheapest in-stock first) and sellers. */
    public function findBySlug(string $slug): Product
    {
        $product = Product::query()
            ->with([
                'platform',
                'region',
                'offers' => fn ($q) => $q->active()
                    ->with('seller')
                    ->withCount(['keys as stock' => fn ($k) => $k->sellable()]),
            ])
            ->where('slug', $slug)
            ->firstOrFail();   // 404 if the slug doesn't exist

        // In-stock offers first, each group cheapest first.
        $offers = $product->offers
            ->sortBy([fn ($a, $b) => ($a->stock === 0) <=> ($b->stock === 0), ['price_cents', 'asc']])
            ->values();
        $product->setRelation('offers', $offers);

        // Same price rule as the list: cheapest offer that actually has stock.
        $product->setAttribute('price_cents', $offers->where('stock', '>', 0)->min('price_cents'));
        $product->setAttribute('offers_count', $offers->count());

        return $product;
    }

    /** Options for the Store page filters, with product counts. Nothing hardcoded in the frontend. */
    public function filters(): array
    {
        $prices = DB::query()
            ->fromSub($this->productsWithPrices(), 'p')
            ->selectRaw('min(price_cents) as min, max(price_cents) as max')
            ->first();

        $typeCounts = Product::query()
            ->selectRaw('type, count(*) as count')
            ->groupBy('type')
            ->pluck('count', 'type');

        return [
            'platforms' => Platform::query()->withCount('products')->orderBy('name')->get()
                ->map(fn (Platform $p) => ['slug' => $p->slug, 'name' => $p->name, 'count' => $p->products_count]),
            'regions' => Region::query()->withCount('products')->orderBy('name')->get()
                ->map(fn (Region $r) => ['code' => $r->code, 'name' => $r->name, 'count' => $r->products_count]),
            'types' => collect(ProductType::cases())
                ->map(fn (ProductType $t) => ['value' => $t->value, 'label' => $t->label(), 'count' => (int) ($typeCounts[$t->value] ?? 0)]),
            'price' => [
                'min_cents' => $prices->min !== null ? (int) $prices->min : null,
                'max_cents' => $prices->max !== null ? (int) $prices->max : null,
            ],
            'sorts' => self::SORTS,
        ];
    }

    /** products.* plus price_cents (cheapest sellable offer) and offers_count (active offers). */
    private function productsWithPrices(): Builder
    {
        // whereHas + the sellable() scope -> "EXISTS (select ... from product_keys ...)".
        // Reusing the scope keeps ONE definition of "sellable" (incl. expired reservations).
        $cheapestSellableOffer = Offer::query()
            ->selectRaw('min(offers.price_cents)')
            ->whereColumn('offers.product_id', 'products.id')
            ->active()
            ->whereHas('keys', fn ($k) => $k->sellable());

        return Product::query()
            ->select('products.*')
            ->addSelect(['price_cents' => $cheapestSellableOffer])
            ->withCount(['offers as offers_count' => fn ($q) => $q->where('is_active', true)]);
    }

    private function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'price_asc' => $query->orderByRaw('price_cents asc nulls last'),
            'price_desc' => $query->orderByRaw('price_cents desc nulls last'),
            // Biggest discount vs. list price first; products without stock last.
            'discount' => $query->orderByRaw('(list_price_cents - price_cents) * 1.0 / list_price_cents desc nulls last'),
            'title' => $query->orderBy('title'),
            default => $query->orderByRaw('release_date desc nulls last'),
        };

        // Tie-breaker: without a unique last sort key, rows with equal values can
        // jump between pages when paginating.
        $query->orderBy('id');
    }
}
