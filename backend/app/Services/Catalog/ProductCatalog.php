<?php

namespace App\Services\Catalog;

use App\Enums\ProductType;
use App\Models\Offer;
use App\Models\Platform;
use App\Models\Product;
use App\Models\Region;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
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
    public const SORTS = ['relevance', 'newest', 'price_asc', 'price_desc', 'discount', 'title'];

    public const DEFAULT_SORT = 'newest';

    /** Fills every row of the store grid (5, 4 or 2 columns). */
    public const DEFAULT_PER_PAGE = 20;

    /**
     * Minimum word_similarity for a typo to count as a match. Measured on the
     * catalog: real typos scored 0.40-0.81 ("rign"->ring 0.40, "pallworld" 0.73),
     * unrelated titles <= 0.20. 0.3 sits in the middle of that gap.
     * Locked in by tests/Feature/SearchTest.php.
     */
    public const SIMILARITY_THRESHOLD = 0.3;

    /** Words shorter than this only match the START of a word ("5" in "gta 5"). */
    private const MIN_FUZZY_WORD_LENGTH = 3;

    /**
     * @param  array{q?: string, platform?: list<string>, region?: list<string>, type?: list<string>,
     *               price_min?: int, price_max?: int, in_stock?: bool, sort?: string}  $filters
     */
    public function list(array $filters, int $perPage = self::DEFAULT_PER_PAGE): LengthAwarePaginator
    {
        // Outer query over the priced subquery, so price_cents can be used in
        // WHERE/ORDER BY like a normal column (Postgres can't filter on a
        // computed SELECT alias in the same query level).
        $query = $this->pricedQuery()->with(['platform', 'region']);   // eager load: avoids N+1 queries

        $searching = $this->applySearch($query, (string) ($filters['q'] ?? ''));
        $this->applyFilters($query, $filters);

        // With a search term, best matches first unless the user picked a sort.
        $sort = $filters['sort'] ?? ($searching ? 'relevance' : self::DEFAULT_SORT);
        if ($sort === 'relevance' && ! $searching) {
            $sort = self::DEFAULT_SORT;   // "relevance" means nothing without a query
        }
        $this->applySort($query, $sort);

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Outer query over the priced subquery, so price_cents can be used in
     * WHERE/ORDER BY like a normal column (Postgres can't filter on a computed
     * SELECT alias in the same query level).
     */
    private function pricedQuery(): Builder
    {
        return Product::query()->fromSub($this->pricedProducts(), 'products')->select('products.*');
    }

    /**
     * The Store filters. Values inside one group are OR ("Steam or Xbox"),
     * different groups are AND ("Steam and Europe").
     *
     * @param  string|null  $except  a group to leave out ('platform', 'region'
     *                               or 'type'), used for the filter counts
     */
    private function applyFilters(Builder $query, array $filters, ?string $except = null): void
    {
        if (! empty($filters['slugs'])) {
            $query->whereIn('slug', $filters['slugs']);
        }
        if (! empty($filters['platform']) && $except !== 'platform') {
            $query->whereIn('platform_id', Platform::query()->whereIn('slug', $filters['platform'])->select('id'));
        }
        if (! empty($filters['region']) && $except !== 'region') {
            $query->whereIn('region_id', Region::query()->whereIn('code', $filters['region'])->select('id'));
        }
        if (! empty($filters['type']) && $except !== 'type') {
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
    }

    /**
     * Typo-tolerant search on products.search_text (title + aliases, normalized).
     * EVERY word of the query must match the product (AND), each one by:
     *   - words under 3 characters: a whole word if numeric ("5" in "gta 5",
     *     but "20" not in "2077"), else the start of a word ("el" -> "elden");
     *   - words that occur exactly somewhere in the catalog: substring only
     *     ("witch" in "the witcher 3", "steam" only matches Steam);
     *   - other words (probably typos): substring OR trigram similarity
     *     >= threshold ("cyberpnk" ~ "cyberpunk", "rign" ~ "ring").
     * Why the exact-first rule: for short words a wrong word and a real typo
     * score the same ("game"~"gate" 0.40, "rign"~"ring" 0.40, "steam"~"store"
     * 0.33), so no single threshold separates them. Fuzzy is only a fallback.
     *
     * Adds a `relevance` column: similarity of the whole query, +1 when the exact
     * phrase occurs (so "elden ring" ranks the game above unrelated matches).
     *
     * @return bool whether a search was applied
     */
    private function applySearch(Builder $query, string $rawQuery): bool
    {
        $words = SearchNormalizer::words($rawQuery);
        if ($words === []) {
            return false;
        }

        // Query understanding: "elden ring steam" = search "elden ring" on Steam.
        // Platform/region names become filters instead of text to match, since
        // titles don't contain them ("Elden Ring" has no "steam" in it).
        $words = $this->extractPlatformAndRegionWords($query, $words);
        if ($words === []) {
            return false;   // e.g. just "steam": a pure filter, no text search left
        }

        $exactWords = $this->wordsFoundExactly($words);

        foreach ($words as $word) {
            if (mb_strlen($word) < self::MIN_FUZZY_WORD_LENGTH) {
                // Postgres regex: \m = start of a word, \M = end of a word.
                // Short numbers must match a whole word ("20" must not find "2077");
                // short letters match a word start ("el" while typing "elden").
                // $word is [a-z0-9] only (normalized), so it can't inject regex syntax.
                $pattern = ctype_digit($word) ? '\m'.$word.'\M' : '\m'.$word;
                $query->whereRaw('search_text ~ ?', [$pattern]);
            } elseif (in_array($word, $exactWords, true)) {
                $query->whereRaw('search_text like ?', ['%'.$word.'%']);
            } else {
                $query->where(fn (Builder $q) => $q
                    ->whereRaw('search_text like ?', ['%'.$word.'%'])
                    ->orWhereRaw('word_similarity(?, search_text) >= ?', [$word, self::SIMILARITY_THRESHOLD]));
            }
        }

        $phrase = implode(' ', $words);
        $query->selectRaw(
            'word_similarity(?, search_text) + (case when search_text like ? then 1 else 0 end) as relevance',
            [$phrase, '%'.$phrase.'%'],
        );

        return true;
    }

    /**
     * Removes words that name a platform or region and applies them as filters.
     * Single-word names only (steam, xbox, playstation, nintendo, global, europe):
     * that covers what people realistically type. One query for both tables.
     *
     * @param  list<string>  $words
     * @return list<string> the remaining words to search for
     */
    private function extractPlatformAndRegionWords(Builder $query, array $words): array
    {
        $rows = DB::select(
            "select 'platform' as kind, id, name from platforms
             union all
             select 'region' as kind, id, name from regions",
        );

        $byName = [];
        foreach ($rows as $row) {
            $byName[SearchNormalizer::normalize($row->name)][] = $row;
        }

        $platformIds = $regionIds = [];
        $remaining = [];
        foreach ($words as $word) {
            $matches = $byName[$word] ?? [];
            foreach ($matches as $row) {
                $row->kind === 'platform' ? $platformIds[] = $row->id : $regionIds[] = $row->id;
            }
            if ($matches === []) {
                $remaining[] = $word;
            }
        }

        // Several platform words ("steam xbox") mean either of them.
        if ($platformIds) {
            $query->whereIn('platform_id', $platformIds);
        }
        if ($regionIds) {
            $query->whereIn('region_id', $regionIds);
        }

        return $remaining;
    }

    /**
     * Which of the (normalized) words occur as a substring in at least one
     * product. One query for all words; uses the trigram index for LIKE.
     *
     * @param  list<string>  $words
     * @return list<string>
     */
    private function wordsFoundExactly(array $words): array
    {
        // Words are [a-z0-9] only after normalization, so the array literal is safe.
        $rows = DB::select(
            "select w from unnest(?::text[]) as w
             where exists (select 1 from products where search_text like '%' || w || '%')",
            ['{'.implode(',', $words).'}'],
        );

        return array_map(fn ($row) => $row->w, $rows);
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

    /**
     * Options for the Store page filters, with product counts. Nothing
     * hardcoded in the frontend.
     *
     * The counts follow the current search and filters, like eneba.com
     * ("faceted search"): each group is counted with every OTHER active filter
     * applied, but not its own. So after ticking "DLC", Platform shows how many
     * DLC each platform has, while Type still shows Game/Gift card counts:
     * the number you'd ADD by also ticking them (values in a group are OR).
     * Without that exception, every unticked type would show 0.
     *
     * @param  array  $filters  the same validated parameters as list()
     */
    public function filters(array $filters = []): array
    {
        // The price range hint stays catalog-wide: it describes what exists.
        $prices = DB::query()
            ->fromSub($this->pricedProducts(), 'p')
            ->selectRaw('min(price_cents) as min, max(price_cents) as max')
            ->first();

        $platformCounts = $this->countsBy($filters, 'platform', 'platform_id');
        $regionCounts = $this->countsBy($filters, 'region', 'region_id');
        $typeCounts = $this->countsBy($filters, 'type', 'type');

        return [
            'platforms' => Platform::query()->orderBy('name')->get()
                ->map(fn (Platform $p) => ['slug' => $p->slug, 'name' => $p->name, 'count' => (int) ($platformCounts[$p->id] ?? 0)]),
            'regions' => Region::query()->orderBy('name')->get()
                ->map(fn (Region $r) => ['code' => $r->code, 'name' => $r->name, 'count' => (int) ($regionCounts[$r->id] ?? 0)]),
            'types' => collect(ProductType::cases())
                ->map(fn (ProductType $t) => ['value' => $t->value, 'label' => $t->label(), 'count' => (int) ($typeCounts[$t->value] ?? 0)]),
            'price' => [
                'min_cents' => $prices->min !== null ? (int) $prices->min : null,
                'max_cents' => $prices->max !== null ? (int) $prices->max : null,
            ],
            'sorts' => self::SORTS,
        ];
    }

    /**
     * Product counts per value of one filter group ($column), with the search
     * and all other filters applied. One GROUP BY query per group.
     *
     * Note: a platform/region word in the search ("elden ring steam") is part
     * of the search, so it still narrows its own group; that keeps the counts
     * equal to what the results show.
     *
     * @return Collection<int|string, int> value => count
     */
    private function countsBy(array $filters, string $group, string $column): Collection
    {
        $query = $this->pricedQuery();
        $this->applySearch($query, (string) ($filters['q'] ?? ''));
        $this->applyFilters($query, $filters, except: $group);

        // $column is one of three fixed names from filters(), never user input.
        return DB::query()
            ->fromSub($query, 'filtered')
            ->selectRaw("{$column} as value, count(*) as count")
            ->groupBy($column)
            ->pluck('count', 'value');
    }

    /**
     * products.* plus price_cents (cheapest sellable offer) and offers_count
     * (active offers). Public so the homepage blocks (deals, best sellers) use
     * the exact same price rule as the store.
     */
    public function pricedProducts(): Builder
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
            // Best match first. Ties: the shorter title is the more specific match
            // (base game before its DLC), then in-stock and cheaper first.
            'relevance' => $query->orderByDesc('relevance')
                ->orderByRaw('length(search_text)')
                ->orderByRaw('price_cents asc nulls last'),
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
