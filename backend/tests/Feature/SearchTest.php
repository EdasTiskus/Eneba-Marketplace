<?php

namespace Tests\Feature;

use App\Models\Offer;
use App\Models\Platform;
use App\Models\Product;
use App\Models\ProductKey;
use App\Models\Region;
use App\Models\Seller;
use Database\Seeders\SearchAliasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Typo-tolerant search (GET /api/products?q=...).
 *
 * The table below is how the similarity threshold and matching rules were
 * tuned: every row must hold. One test runs the whole table and reports ALL
 * failing rows at once, so a change to the rules shows its full impact.
 */
class SearchTest extends TestCase
{
    use RefreshDatabase;

    /** query => [expected first result, must also include, must NOT include] */
    private const CASES = [
        // Typos (fuzzy fallback)
        'eldn rign' => ['first' => 'Elden Ring'],
        'rign' => ['first' => 'Elden Ring'],
        'cyberpnk' => ['first' => 'Cyberpunk 2077'],
        'pallworld' => ['first' => 'Palworld'],
        'assasins creed' => ['first' => "Assassin's Creed Shadows"],
        'hogwarts legasy' => ['first' => 'Hogwarts Legacy'],
        'witchr' => ['first' => 'The Witcher 3: Wild Hunt'],
        // Partial names and punctuation
        'witch' => ['first' => 'The Witcher 3: Wild Hunt', 'includes' => ['The Witcher 3: Wild Hunt - Blood and Wine']],
        'cyber' => ['first' => 'Cyberpunk 2077'],
        "baldur's gate" => ['first' => "Baldur's Gate 3"],
        'baldurs gate 3' => ['first' => "Baldur's Gate 3"],
        'black myth wukong' => ['first' => 'Black Myth: Wukong'],
        'el' => ['first' => 'Elden Ring'],
        // Ranking: exact phrase and the base game before its DLC
        'elden ring' => ['first' => 'Elden Ring', 'includes' => ['Elden Ring: Shadow of the Erdtree']],
        // Aliases (letters alone can't get there)
        'gta 5' => ['first' => 'Grand Theft Auto V'],
        'fifa 25' => ['first' => 'EA Sports FC 25'],
        'bg3' => ['first' => "Baldur's Gate 3"],
        'diablo 4' => ['first' => 'Diablo IV'],
        // Platform/region words become filters
        'elden ring xbox' => ['only' => ['Elden Ring']],
        'steam 20' => ['only' => ['Steam Wallet Gift Card 20 EUR']],
        // Precision: an exact word must not fuzzy-match a similar one
        'game' => ['only' => ['Xbox Game Pass Ultimate 1 Month']],          // not "Baldur's Gate"
        'card' => ['excludes' => ['Stardew Valley']],
        'store' => ['only' => ['PlayStation Store Gift Card 20 EUR']],      // not Steam, not Stardew
        // No match at all
        'mario' => ['only' => []],
        'zelda' => ['only' => []],
        'xyz' => ['only' => []],
    ];

    public function test_search_table(): void
    {
        $this->seedSearchCatalog();

        $failures = [];
        foreach (self::CASES as $query => $expect) {
            $titles = collect($this->getJson('/api/products?per_page=48&q='.urlencode($query))->assertOk()->json('data'))
                ->pluck('title')->unique()->values()->all();
            $got = $titles === [] ? '(none)' : implode(' | ', $titles);

            if (isset($expect['first']) && ($titles[0] ?? null) !== $expect['first']) {
                $failures[] = "'{$query}': expected first '{$expect['first']}', got {$got}";
            }
            foreach ($expect['includes'] ?? [] as $title) {
                if (! in_array($title, $titles, true)) {
                    $failures[] = "'{$query}': expected to include '{$title}', got {$got}";
                }
            }
            foreach ($expect['excludes'] ?? [] as $title) {
                if (in_array($title, $titles, true)) {
                    $failures[] = "'{$query}': must not include '{$title}', got {$got}";
                }
            }
            if (array_key_exists('only', $expect) && $titles !== $expect['only']) {
                $failures[] = "'{$query}': expected exactly [".implode(', ', $expect['only'])."], got {$got}";
            }
        }

        $this->assertSame([], $failures, count($failures)." search case(s) failed:\n".implode("\n", $failures));
    }

    public function test_search_combines_with_filters_and_sorting(): void
    {
        $this->seedSearchCatalog();

        $this->getJson('/api/products?q=elden&platform=playstation')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.platform.slug', 'playstation');

        // An explicit sort overrides relevance.
        $titles = collect($this->getJson('/api/products?q=witcher&sort=price_desc')->json('data'))->pluck('title')->all();
        $this->assertSame(['The Witcher 3: Wild Hunt', 'The Witcher 3: Wild Hunt - Blood and Wine'], $titles);
    }

    public function test_empty_or_punctuation_only_query_returns_everything(): void
    {
        $this->seedSearchCatalog();
        $total = Product::count();

        $this->getJson('/api/products?q=')->assertOk()->assertJsonPath('meta.total', $total);
        $this->getJson('/api/products?q='.urlencode("  :'- "))->assertOk()->assertJsonPath('meta.total', $total);
    }

    public function test_overly_long_query_is_rejected(): void
    {
        $this->getJson('/api/products?q='.str_repeat('a', 101))->assertUnprocessable()->assertJsonValidationErrors('q');
    }

    // ------------------------------------------------------------- fixture

    /** A slice of the real catalog: the titles that exercise search edge cases. */
    private function seedSearchCatalog(): void
    {
        $platforms = collect(['steam' => 'Steam', 'xbox' => 'Xbox', 'playstation' => 'PlayStation', 'battle-net' => 'Battle.net', 'ea-app' => 'EA app', 'ubisoft-connect' => 'Ubisoft Connect'])
            ->map(fn ($name, $slug) => Platform::create(['slug' => $slug, 'name' => $name]));
        $regions = collect(['global' => 'Global', 'europe' => 'Europe'])
            ->map(fn ($name, $code) => Region::create(['code' => $code, 'name' => $name]));
        $seller = Seller::create(['slug' => 'seller', 'name' => 'Seller']);

        $products = [
            ['Elden Ring', 'steam', 'global', 'game', 5999],
            ['Elden Ring', 'xbox', 'global', 'game', 5999],
            ['Elden Ring', 'playstation', 'europe', 'game', 5999],
            ['Elden Ring: Shadow of the Erdtree', 'steam', 'global', 'dlc', 3999],
            ['Cyberpunk 2077', 'steam', 'global', 'game', 5999],
            ['Cyberpunk 2077: Phantom Liberty', 'steam', 'global', 'dlc', 2999],
            ['The Witcher 3: Wild Hunt', 'steam', 'global', 'game', 3999],
            ['The Witcher 3: Wild Hunt - Blood and Wine', 'steam', 'global', 'dlc', 1999],
            ["Baldur's Gate 3", 'steam', 'global', 'game', 5999],
            ["Assassin's Creed Shadows", 'ubisoft-connect', 'europe', 'game', 6999],
            ['Grand Theft Auto V', 'steam', 'global', 'game', 2999],
            ['Hogwarts Legacy', 'steam', 'europe', 'game', 5999],
            ['Diablo IV', 'battle-net', 'global', 'game', 6999],
            ['Black Myth: Wukong', 'steam', 'global', 'game', 5999],
            ['EA Sports FC 25', 'ea-app', 'global', 'game', 6999],
            ['Palworld', 'steam', 'europe', 'game', 2899],
            ['Stardew Valley', 'steam', 'global', 'game', 1399],
            ['Steam Wallet Gift Card 20 EUR', 'steam', 'europe', 'gift_card', 2000],
            ['Steam Wallet Gift Card 50 EUR', 'steam', 'europe', 'gift_card', 5000],
            ['PlayStation Store Gift Card 20 EUR', 'playstation', 'europe', 'gift_card', 2000],
            ['Xbox Game Pass Ultimate 1 Month', 'xbox', 'global', 'gift_card', 1799],
        ];

        foreach ($products as [$title, $platform, $region, $type, $listPrice]) {
            $product = Product::create([
                'slug' => Str::slug("{$title} {$platform} {$region}"),
                'title' => $title,
                'platform_id' => $platforms[$platform]->id,
                'region_id' => $regions[$region]->id,
                'type' => $type,
                'list_price_cents' => $listPrice,
            ]);
            // Price = half the list price, one key: every product is in stock.
            $offer = Offer::create(['product_id' => $product->id, 'seller_id' => $seller->id, 'price_cents' => intdiv($listPrice, 2)]);
            ProductKey::create(['offer_id' => $offer->id, 'code' => 'TESTKEY-'.Str::random(12)]);
        }

        // The real alias seeder, so the aliases under test are the ones deployed.
        $this->seed(SearchAliasSeeder::class);
    }
}
